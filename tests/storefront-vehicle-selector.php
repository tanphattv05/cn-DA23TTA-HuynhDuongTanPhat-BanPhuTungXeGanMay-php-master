<?php
// CLI only. Copies PHP sources and table schemas; never writes to the live database.
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/storefront-vehicle-selector.php --isolated\n");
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
    foreach (['categories', 'products', 'users', 'vehicle_brands', 'vehicle_models', 'vehicle_years', 'product_vehicle_compatibility'] as $table) {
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
    mkdir($app . '/assets/js',0777,true);
    foreach (['vehicle-selector.js','catalog-price-range.js'] as $asset) copy($root.'/scr/assets/js/'.$asset,$app.'/assets/js/'.$asset);
    $json=static fn($query='')=>request('pages/vehicle-options.php'.$query);
    check($json()[0]===200 && json_decode($json()[1],true)['brands']===[],'Empty vehicle data');
    check(request('pages/vehicle-options.php',[])[0]===405,'Endpoint GET only');
    $db->query("INSERT INTO vehicle_brands(id,name) VALUES(1,'Brand A'),(2,'Brand B'),(3,'Empty')");
    $db->query("INSERT INTO vehicle_models(id,brand_id,name) VALUES(1,1,'Model A'),(2,2,'Model B')");
    $db->query("INSERT INTO vehicle_years(id,model_id,year) VALUES(1,1,2020),(2,1,2021),(3,2,2022)");
    $data=json_decode($json()[1],true);check(count($data['brands'])===3 && !$data['models'] && !$data['years'],'Initial brands only');
    $data=json_decode($json('?vehicle_brand=1')[1],true);check(count($data['models'])===1 && (int)$data['models'][0]['id']===1 && !$data['years'],'Models scoped to brand');
    $data=json_decode($json('?vehicle_brand=1&vehicle_model=1&vehicle_year=2')[1],true);check(count($data['years'])===2 && $data['year']===2,'Years scoped and selection restored');
    foreach (['vehicle_brand=0','vehicle_brand[]=1','vehicle_brand=1%20OR%201=1','vehicle_brand=999999','vehicle_model=1','vehicle_brand=2&vehicle_model=1','vehicle_brand=1&vehicle_model=1&vehicle_year=3','vehicle_year=1','vehicle_brand=2147483648'] as $bad) {
        $response=$json('?'.$bad);check($response[0]===400 && isset(json_decode($response[1],true)['error']),'Invalid ID/hierarchy rejected');
    }
    $data=json_decode($json('?vehicle_brand=3')[1],true);check($data['models']===[],'Brand without models');
    $db->query("INSERT INTO products(id,category_id,name,price,stock) VALUES(1,1,'Fixture',10,2)");
    $html=request('pages/products.php?vehicle_brand=1&vehicle_model=1&vehicle_year=2')[1];
    check(str_contains($html,'Tìm phụ tùng theo xe') && str_contains($html,'data-total="0"'),'Unlinked product excluded');
    check(str_contains(request('pages/products.php?q=Missing')[1],'data-total="0"'),'Keyword filter unchanged');
    $vehicle=['vehicle_brand'=>'1','vehicle_model'=>'1','vehicle_year'=>'1'];
    $fetch=static function($query=[]) {
        $html=request('pages/products.php?'.http_build_query($query))[1];
        $doc=new DOMDocument();@$doc->loadHTML($html);$xp=new DOMXPath($doc);
        $summary=$xp->query('//*[@id="catalog-results"]')->item(0);
        $ids=[];foreach($xp->query('//a[starts-with(@href,"product-detail.php?id=")]') as $a)$ids[]=(int)substr($a->getAttribute('href'),22);
        return [$summary?(int)$summary->getAttribute('data-total'):null,$ids,$html,$xp];
    };
    for($i=2;$i<=15;$i++) {
        $category=$i%2?2:1;$stock=$i===2?0:5;$price=$i*100;
        $db->query("INSERT INTO products(id,category_id,name,price,stock) VALUES($i,$category,'Compatible $i',$price,$stock)");
        $db->query("INSERT INTO product_vehicle_compatibility(product_id,vehicle_year_id) VALUES($i,1),($i,2)");
    }
    [$total,$ids,$html]=$fetch($vehicle);check($total===14 && count($ids)===12 && !in_array(1,$ids),'Vehicle total and first page excludes unrelated');
    [$total,$ids,$html]=$fetch($vehicle+['page'=>'99']);check($total===14 && count($ids)===2 && str_contains($html,'data-page="2"'),'Vehicle page clamp and count');
    check(str_contains($html,'vehicle_year=1') && str_contains($html,'vehicle_model=1'),'Pagination keeps vehicle');
    check($fetch()[0]===15,'No vehicle catalog unchanged');
    check($fetch($vehicle+['q'=>'Compatible 15'])[0]===1,'Vehicle keyword combined');
    check($fetch($vehicle+['category'=>'1','min_price'=>'300','max_price'=>'800'])[0]===3,'Vehicle category and price combined');
    check($fetch($vehicle+['stock'=>'out_of_stock'])[0]===1,'Vehicle stock combined');
    check($fetch($vehicle+['sort'=>'price_asc'])[1][0]===2,'Vehicle sort');
    check($fetch(['vehicle_brand'=>'2','vehicle_model'=>'2','vehicle_year'=>'3'])[0]===0,'No compatible results');
    foreach (['vehicle_year'=> '999999','vehicle_model'=>'2','vehicle_brand'=>'2'] as $key=>$value) {
        $result=$fetch(array_replace($vehicle,[$key=>$value]));check(!$result[1] && str_contains($result[2],'Vui lòng kiểm tra'),'Invalid relationship blocked');
    }
    foreach (['0','1 OR 1=1',['1']] as $bad) check(!$fetch(array_replace($vehicle,['vehicle_year'=>$bad]))[1],'Invalid vehicle input blocked');
    check(!$fetch(['vehicle_brand'=>'1'])[1],'Incomplete selection rejected');
    check(count(array_unique($fetch($vehicle)[1]))===12,'Multiple compatibility links never duplicate cards');
    $dom=$fetch($vehicle)[3];check($dom->query('//form[@id="catalog-filters"]//input[@name="vehicle_year" and @value="1"]')->length===1,'Advanced filters preserve vehicle');
    // 23.5 completion: active vehicle line, "Bỏ lọc xe" and "Xóa bộ lọc" keeping the vehicle.
    $attr=static fn($xp,$query,$name)=>($node=$xp->query($query)->item(0))?$node->getAttribute($name):null;
    $xp=$fetch($vehicle+['q'=>'Compatible','category'=>'1','stock'=>'in_stock','sort'=>'price_asc','page'=>'2'])[3];
    check(trim($xp->query('//*[@id="vehicle-active"]//strong')->item(0)->textContent ?? '')==='Brand A / Model A / 2020','Active vehicle label shown');
    check($attr($xp,'//a[@id="vehicle-filter-clear"]','href')==='products.php?q=Compatible&category=1&stock=in_stock&sort=price_asc','Remove vehicle keeps other filters and resets page');
    check($attr($xp,'//form[@id="catalog-filters"]//div[contains(@class,"catalog-filter-actions")]/a','href')==='products.php?vehicle_brand=1&vehicle_model=1&vehicle_year=1','Clear filters keeps selected vehicle');
    $xp=$fetch()[3];
    check($xp->query('//*[@id="vehicle-active"]')->length===0 && $attr($xp,'//form[@id="catalog-filters"]//div[contains(@class,"catalog-filter-actions")]/a','href')==='products.php','No vehicle: no active line and bare clear URL');
    check($fetch(['vehicle_brand'=>'1'])[3]->query('//*[@id="vehicle-active"]')->length===0,'Incomplete vehicle has no active line');
    check($fetch(['vehicle_brand'=>'1','vehicle_model'=>'1','vehicle_year'=>'999999'])[3]->query('//*[@id="vehicle-active"]')->length===0,'Invalid vehicle has no active line');
    $db->query("INSERT INTO vehicle_brands(id,name) VALUES(4,'<script>alert(1)</script>')");
    $db->query("INSERT INTO vehicle_models(id,brand_id,name) VALUES(4,4,'M&M')");
    $db->query("INSERT INTO vehicle_years(id,model_id,year) VALUES(4,4,2019)");
    $db->query("INSERT INTO product_vehicle_compatibility(product_id,vehicle_year_id) VALUES(3,3),(3,4)");
    $html=$fetch(['vehicle_brand'=>'4','vehicle_model'=>'4','vehicle_year'=>'4'])[2];
    check(str_contains($html,'&lt;script&gt;alert(1)&lt;/script&gt; / M&amp;M / 2019') && !str_contains($html,'<script>alert(1)</script>'),'Active vehicle label escaped');
    // Product detail lists compatible vehicles grouped by brand/model with catalog links.
    $detail=static function($id) {
        [$status,$html]=request('pages/product-detail.php?id='.$id);
        $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);
        return [$status,$html,new DOMXPath($doc)];
    };
    [$status,$html,$xp]=$detail(2);
    $items=[];foreach($xp->query('//*[@id="compatible-vehicles"]//li') as $li)$items[]=preg_replace('/\s+/',' ',trim($li->textContent));
    check($status===200 && $items===['Brand A Model A: 2020 2021'],'Detail lists compatible years grouped');
    check($attr($xp,'//*[@id="compatible-vehicles"]//a[normalize-space()="2020"]','href')==='products.php?vehicle_brand=1&vehicle_model=1&vehicle_year=1','Detail year links to vehicle catalog');
    [$status,$html,$xp]=$detail(3);
    $items=[];foreach($xp->query('//*[@id="compatible-vehicles"]//li') as $li)$items[]=preg_replace('/\s+/',' ',trim($li->textContent));
    check($items===['<script>alert(1)</script> M&M: 2019','Brand A Model A: 2020 2021','Brand B Model B: 2022'] && !str_contains($html,'<script>alert(1)</script>'),'Detail groups several brands and escapes names');
    [$status,$html]=$detail(1);
    check($status===200 && str_contains($html,'Xe tương thích') && str_contains($html,'Chưa có thông tin xe tương thích'),'Detail without compatibility shows message');
    $before=$db->query('SELECT COUNT(*) FROM product_vehicle_compatibility')->fetch_row()[0];
    $detail(2);check($db->query('SELECT COUNT(*) FROM product_vehicle_compatibility')->fetch_row()[0]===$before,'Detail is read-only');
    $db->query('DROP TABLE product_vehicle_compatibility');
    [$status,$html]=$detail(2);
    check($status===200 && str_contains($html,'Compatible 2') && !str_contains($html,'id="compatible-vehicles"'),'Detail still renders before vehicle migration');
    if (in_array('--browser',$argv,true)) {
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:'.$port.'/'.$project.'/scr/');
        passthru('node '.escapeshellarg($root.'/tests/storefront-vehicle-selector-browser.mjs'),$exit);
        check($exit===0,'Focused browser checks');
    }
    echo "Completed $checks vehicle selector checks. Live database untouched.\n";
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
