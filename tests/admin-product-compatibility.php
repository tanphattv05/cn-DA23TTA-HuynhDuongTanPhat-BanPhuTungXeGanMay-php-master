<?php
// CLI only. Copies PHP sources and table schemas; never writes to the live database.
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/admin-product-compatibility.php --isolated\n");
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$root = dirname(__DIR__);
define('MOTOPARTS_MVC_ENTRY', true); require $root . '/scr/backend/config/database.php';
$live = $conn;
$testName = 'motoparts_test_' . bin2hex(random_bytes(6));
$temp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $testName;
$project = 'cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master';
$app = $temp . '/' . $project . '/scr';
$server = null;
$created = false;
$checks = 0;
function check($condition, $label) {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    $checks++;
    echo "PASS: $label\n";
}
function request($path, $data = null) {
    global $port, $project, $cookie;
    $ch = curl_init('http://127.0.0.1:' . $port . '/' . $project . '/scr/' . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
        CURLOPT_COOKIEFILE => $cookie, CURLOPT_COOKIEJAR => $cookie, CURLOPT_TIMEOUT => 10]);
    if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    $raw = curl_exec($ch);
    if ($raw === false) throw new RuntimeException(curl_error($ch));
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [$status, substr($raw, $headerSize), substr($raw, 0, $headerSize)];
}
try {
    $live->query("CREATE DATABASE `$testName` CHARACTER SET utf8mb4");
    $created = true;
    $db = new mysqli($host, $username, $password, $testName);
    $db->set_charset('utf8mb4');
    foreach (['categories', 'products', 'users', 'vehicle_brands', 'vehicle_models', 'product_vehicle_compatibility'] as $table) {
        $schema = $live->query('SHOW CREATE TABLE ' . $table)->fetch_row()[1];
        $schema = preg_replace('/AUTO_INCREMENT=\d+/', 'AUTO_INCREMENT=1', $schema);
        $db->query($schema);
    }
    $db->query("INSERT INTO categories (id,name) VALUES (1,'Test category'),(2,'Other')");
    $db->query("INSERT INTO users (id,fullname,email,password,role) VALUES (1,'Admin','admin@test.invalid','unused','admin'),(2,'Customer','customer@test.invalid','unused','customer')");
    mkdir($app, 0777, true);
    mkdir($app . '/assets/css', 0777, true);
    copy($root . '/scr/assets/css/style.css', $app . '/assets/css/style.css');
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->getExtension() !== 'php' || str_contains($file->getPathname(), 'adminlte')) continue;
        $relative = substr($file->getPathname(), strlen($root . '/scr') + 1);
        $target = $app . '/' . $relative;
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0777, true);
        copy($file->getPathname(), $target);
    }
    mkdir($app . '/assets/images/products', 0777, true);
    $config = "<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); \$conn = new mysqli("
        . var_export($host, true) . ',' . var_export($username, true) . ',' . var_export($password, true)
        . ',' . var_export($testName, true) . "); \$conn->set_charset('utf8mb4');";
    file_put_contents($app . '/backend/config/database.php', $config);
    // This fixture exists only in the temporary copy.
    file_put_contents($app . '/test-session.php', '<?php session_start(); $_SESSION["user"] = ["id" => (int) $_GET["id"]];');
    $cookie = $temp . '/cookies.txt';
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $address = stream_socket_get_name($socket, false);
    $port = (int) substr(strrchr($address, ':'), 1);
    fclose($socket);
    $server = proc_open([PHP_BINARY, '-d', 'upload_max_filesize=4M', '-d', 'post_max_size=8M', '-S', '127.0.0.1:' . $port, '-t', $temp],
        [0 => ['pipe','r'], 1 => ['file',$temp . '/server.log','a'], 2 => ['file',$temp . '/server.log','a']], $pipes);
    if (!is_resource($server)) throw new RuntimeException('Cannot start isolated PHP server.');
    fclose($pipes[0]);
    for ($attempt = 0; $attempt < 40; $attempt++) {
        $probe = @fsockopen('127.0.0.1', $port);
        if ($probe) { fclose($probe); break; }
        usleep(100000);
    }
    check(request('admin/product-form.php')[0]===302,'Guest denied');
    check(request('admin/save-product.php',[])[0]===302,'Guest POST denied');
    request('test-session.php?id=2');
    check(request('admin/product-form.php')[0]===403 && request('admin/save-product.php',[])[0]===403,'Customer denied');
    request('test-session.php?id=1');
    $db->query("INSERT INTO vehicle_brands(id,name) VALUES(1,'Brand A'),(2,'Brand B')");
    // Phase 26: compatibility is per model (no year level).
    $db->query("INSERT INTO vehicle_models(id,brand_id,name) VALUES(1,1,'Model A'),(2,2,'Model B'),(3,1,'Model A2')");
    $html=request('admin/product-form.php')[1];
    preg_match('/name="csrf_token" value="([^"]+)"/',$html,$match);$token=$match[1];
    $base=['id'=>'','name'=>'Test product','category_id'=>'1','price'=>'123.45','brand'=>'Fixture','stock'=>'5','description'=>'Test','csrf_token'=>$token];
    $post=static fn($extra=[])=>request('admin/save-product.php',array_replace($base,$extra));
    $count=static fn()=> (int)$db->query('SELECT COUNT(*) FROM products')->fetch_row()[0];
    $links=static fn($id)=>array_map('intval',array_column($db->query('SELECT vehicle_model_id FROM product_vehicle_compatibility WHERE product_id='.(int)$id.' ORDER BY vehicle_model_id')->fetch_all(MYSQLI_ASSOC),'vehicle_model_id'));
    check($post()[0]===303 && $count()===1 && !$links(1),'Create without compatibility');
    $selection=[1=>['1','3'],2=>['2']];
    $post(['compatibility'=>$selection]);
    check($count()===2 && $links(2)===[1,2,3],'Create multiple brands and models');
    $html=request('admin/product-form.php?id=2')[1];
    $dom=new DOMDocument();@$dom->loadHTML('<?xml encoding="UTF-8">'.$html);$xp=new DOMXPath($dom);
    check($xp->query('//input[contains(@class,"compatibility-model") and @checked]')->length===3 && $xp->query('//input[contains(@class,"compatibility-all") and @name="compatibility_all[]" and @checked]')->length===2 && str_contains($html,'Brand A Model A2') && !str_contains($html,'Đời xe') && !str_contains($html,'đời xe'),'Edit preselection grouped by brand, labels, no year');
    check($xp->query('//details[contains(@class,"compatibility-brand")]')->length===2 && $xp->query('//input[@name="compatibility[1][]" and @value="3"]')->length===1,'One group per brand, model checkboxes compatibility[brand][]');
    $post(['id'=>'2','compatibility'=>[2=>['2','2']]]);
    check($links(2)===[2],'Replace and deduplicate');
    $post(['id'=>'2','compatibility'=>[]]);check(!$links(2),'Remove all links');
    foreach (['bad',[1=>['0']],[1=>['999999']],[1=>['2']],[2=>['1']],[1=>['1 OR 1=1']],[1=>[1=>['1']]]] as $bad) {
        $post(['name'=>'Must rollback','compatibility'=>$bad]);
        check($count()===2,'Invalid ID or hierarchy rejected without creating product');
    }
    // "Chọn cả hãng": every current model of the brand; it wins over a partial model selection.
    $post(['id'=>'2','compatibility_all'=>['1']]);check($links(2)===[1,3],'Choose whole brand assigns all its models');
    $post(['id'=>'2','compatibility'=>[1=>['1'],2=>['2']],'compatibility_all'=>['1']]);check($links(2)===[1,2,3],'Whole brand combined with a model of another brand');
    foreach (['bad',['999999'],['0'],[['1']]] as $bad) {
        $post(['name'=>'Must rollback','compatibility_all'=>$bad]);
        check($count()===2,'Invalid "chọn cả hãng" value rejected without creating product');
    }
    $post(['id'=>'2','compatibility'=>$selection]);
    $before=$links(2);
    $post(['id'=>'2','name'=>'Must rollback','compatibility'=>[1=>['2']]]);
    check($links(2)===$before && $db->query('SELECT name FROM products WHERE id=2')->fetch_row()[0]==='Test product','Invalid edit rollback');
    $html=request('admin/product-form.php?id=2')[1];check(str_contains($html,'Must rollback'),'Form values retained on error');
    $post(['csrf_token'=>'bad','compatibility'=>$selection]);check($count()===2,'CSRF rejected');
    check(request('admin/save-product.php')[0]===405,'GET write rejected');
    $db->query("CREATE TRIGGER fail_compat BEFORE INSERT ON product_vehicle_compatibility FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Isolated failure'");
    $post(['compatibility'=>$selection]);check($count()===2,'Insert failure rolls back new product');
    $post(['id'=>'2','name'=>'Must rollback','compatibility'=>[1=>['1']]]);
    check($links(2)===$before && $db->query('SELECT name FROM products WHERE id=2')->fetch_row()[0]==='Test product','Insert failure restores existing product and links');
    $db->query('DROP TRIGGER fail_compat');
    $db->query("UPDATE products SET image='existing.png' WHERE id=2");
    $post(['id'=>'2','compatibility'=>[1=>['3']]]);
    check($db->query('SELECT image FROM products WHERE id=2')->fetch_row()[0]==='existing.png','Existing image retained');
    $db->query("UPDATE vehicle_brands SET name='<script>alert(1)</script>' WHERE id=1");
    $html=request('admin/product-form.php?id=2')[1];check(str_contains($html,'&lt;script&gt;')&&!str_contains($html,'<script>alert(1)</script>'),'Vehicle labels escaped');
    echo "Completed $checks compatibility checks. Live database untouched.\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if ($created) $live->query("DROP DATABASE `$testName`");
    // Only remove the random temporary directory created by this process.
    $resolved = realpath($temp);
    $tempRoot = realpath(sys_get_temp_dir());
    if ($resolved && dirname($resolved) === $tempRoot && basename($resolved) === $testName) {
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resolved, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) { $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname()); }
        rmdir($resolved);
    }
}
