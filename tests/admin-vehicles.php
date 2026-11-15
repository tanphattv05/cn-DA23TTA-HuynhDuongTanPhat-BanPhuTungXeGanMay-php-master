<?php
// CLI only. Copies PHP sources and table schemas; never writes to the live database.
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/admin-vehicles.php --isolated\n");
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
    check(request('admin/vehicles.php')[0]===302,'Guest page denied');
    check(request('admin/save-vehicle.php',['type'=>'brands'])[0]===302,'Guest POST denied');
    request('test-session.php?id=2');
    check(request('admin/vehicles.php')[0]===403 && request('admin/save-vehicle.php',['type'=>'brands'])[0]===403,'Customer denied');
    request('test-session.php?id=1');
    $html=request('admin/vehicles.php')[1]; preg_match('/name="csrf_token" value="([^"]+)"/',$html,$match);$token=$match[1];
    check(request('admin/save-vehicle.php')[0]===405,'GET write denied');
    $post=static fn($type,$value,$parent='',$id='',$operation='save',$csrf=null)=>request('admin/save-vehicle.php',['type'=>$type,'value'=>$value,'parent'=>(string)$parent,'id'=>(string)$id,'operation'=>$operation,'csrf_token'=>$csrf??$token]);
    $rows=static fn($table)=>$db->query('SELECT * FROM '.$table.' ORDER BY id')->fetch_all(MYSQLI_ASSOC);
    $post('brands','Brand A','','','save','bad');check(!$rows('vehicle_brands'),'CSRF denied');
    foreach(['',str_repeat('a',101)] as $bad){$post('brands',$bad);check(!$rows('vehicle_brands'),'Name validation');}
    check($post('brands','Brand A')[0]===303,'Create PRG');$a=(int)$rows('vehicle_brands')[0]['id'];
    $post('brands','brand a');check(count($rows('vehicle_brands'))===1,'Brand duplicate collation');
    $post('brands','Brand B');$b=(int)$rows('vehicle_brands')[1]['id'];
    $post('brands','Brand A','',$b);check($rows('vehicle_brands')[1]['name']==='Brand B','Edit duplicate denied');
    $post('brands','Brand A','',$a);check(count($rows('vehicle_brands'))===2,'Unchanged name allowed');
    $post('models','Model',999999);check(!$rows('vehicle_models'),'Parent existence');
    $post('models','Model',$a);$m=(int)$rows('vehicle_models')[0]['id'];
    $post('models','model',$a);check(count($rows('vehicle_models'))===1,'Duplicate model scoped');
    $post('models','Model',$b);$m2=(int)$rows('vehicle_models')[1]['id'];check(count($rows('vehicle_models'))===2,'Same name other brand allowed');
    $post('models','Model',$a,$m2);check((int)$rows('vehicle_models')[1]['brand_id']===$b,'Changing parent duplicate rejected');
    // Phase 26: the "Đời xe" type is gone; models are the last vehicle level.
    check(request('admin/vehicles.php?type=years')[0]===404 && request('admin/vehicles.php?type=years&id=1')[0]===404,'Year page removed (404)');
    check($post('years','2020',$m)[0]===400 && $post('years','',$m,'1','delete')[0]===400,'Year writes rejected (400)');
    $html=request('admin/vehicles.php')[1];
    check(!str_contains($html,'type=years') && !str_contains($html,'Đời xe') && str_contains($html,'Hãng / Dòng xe') && str_contains($html,'type=models'),'Only brand/model tabs; sidebar "Hãng / Dòng xe"');
    $post('models','Model',999999,$m);check((int)$rows('vehicle_models')[0]['brand_id']===$a,'Model edit to missing brand rejected');
    $post('models','Model X',$a,$m);check($rows('vehicle_models')[0]['name']==='Model X','Edit model name');
    $post('models','Model',$b,$m);check((int)$rows('vehicle_models')[0]['brand_id']===$a && $rows('vehicle_models')[0]['name']==='Model X','Move to brand with same model name rejected');
    $post('models','Model',$a,$m);check($rows('vehicle_models')[0]['name']==='Model','Rename back');
    $post('brands','<script>alert(1)</script>','',$b);
    $html=request('admin/vehicles.php?type=brands&q=script')[1];check(str_contains($html,'&lt;script&gt;')&&!str_contains($html,'<script>alert(1)</script>'),'Escape and search');
    check(request('admin/vehicles.php?type=models&id=999999')[0]===404,'Missing edit');
    check(request('admin/vehicles.php?type=unsafe')[0]===404,'Table allowlist');
    $post('brands','','',$a,'delete');check(count($rows('vehicle_brands'))===2,'Brand dependency restrict');
    $db->query("INSERT INTO products(id,category_id,name,price,stock) VALUES(1,1,'Fixture',10,1),(2,1,'Fixture 2',10,1)");
    $db->query("INSERT INTO product_vehicle_compatibility(product_id,vehicle_model_id) VALUES(1,$m),(2,$m)");
    $post('models','',$a,$m,'delete');$html=request('admin/vehicles.php?type=models')[1];
    check(count($rows('vehicle_models'))===2 && str_contains($html,'Không thể xóa dòng xe &quot;Model&quot;: đang có 2 sản phẩm được gán.'),'Model in use: delete blocked, message names the product count');
    $restrict=false;try{$db->query("DELETE FROM vehicle_models WHERE id=$m");}catch(mysqli_sql_exception $e){$restrict=$e->getCode()===1451;}
    check($restrict,'Compatibility FK RESTRICT prevents model deletion');
    $before=$rows('vehicle_models');$post('models','Model Z',$a,$m,'save','bad');check($rows('vehicle_models')===$before,'Edit CSRF');
    $post('models','',$a,$m,'delete','bad');check($rows('vehicle_models')===$before,'Delete CSRF');
    $db->query('DELETE FROM products WHERE id=2');
    check((int)$db->query('SELECT COUNT(*) FROM product_vehicle_compatibility')->fetch_row()[0]===1,'Deleting a product cascades its compatibility');
    $db->query('DELETE FROM product_vehicle_compatibility');
    $post('models','',$a,$m,'delete');check(count($rows('vehicle_models'))===1,'Delete unused model');
    $post('brands','','',$a,'delete');check(count($rows('vehicle_brands'))===1,'Delete unused brand');
    for($i=0;$i<11;$i++)$post('brands','Page '.$i);
    $html=request('admin/vehicles.php?type=brands&q=Page&page=99')[1];
    $dom=new DOMDocument();@$dom->loadHTML($html);$xp=new DOMXPath($dom);
    check($xp->query('//tbody/tr')->length===1 && str_contains($html,'q=Page'),'Pagination clamped and keyword kept');
    $html=request('admin/vehicles.php?type=models&parent='.$b)[1];check(str_contains($html,'Model'),'Parent filter');
    echo "Completed $checks vehicle checks. Live database untouched.\n";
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
