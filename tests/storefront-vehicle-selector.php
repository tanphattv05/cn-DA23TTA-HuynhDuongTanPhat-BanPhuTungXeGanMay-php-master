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
    mkdir($app . '/assets/js',0777,true);
    foreach (['catalog-price-range.js','navbar-menu.js'] as $asset) copy($root.'/scr/assets/js/'.$asset,$app.'/assets/js/'.$asset);
    // Bootstrap is served locally (phase 25.2): the browser checks need the vendor files in the copy.
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/scr/assets/vendor',FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::SELF_FIRST) as $vendorItem) {
        $target=$app.'/assets/vendor/'.substr($vendorItem->getPathname(),strlen($root.'/scr/assets/vendor/'));
        $vendorItem->isDir() ? (is_dir($target) || mkdir($target,0777,true)) : (is_dir(dirname($target)) || mkdir(dirname($target),0777,true)) && copy($vendorItem->getPathname(),$target);
    }
    // Phase 26.1: the "Tìm phụ tùng theo xe" box, its script and JSON endpoint are removed; the navbar
    // menu links (vehicle_brand / vehicle_model / category in the URL) filter the catalog.
    check(request('pages/vehicle-options.php?vehicle_brand=1')[0]===404 && !is_file($root.'/scr/pages/vehicle-options.php') && !is_file($root.'/scr/backend/Controllers/Storefront/VehicleSelectorController.php'),'Selector JSON endpoint and controller removed');
    check(!is_file($root.'/scr/assets/js/vehicle-selector.js'),'Selector script removed');
    $db->query("INSERT INTO vehicle_brands(id,name) VALUES(1,'Brand A'),(2,'Brand B'),(3,'Empty')");
    $db->query("INSERT INTO vehicle_models(id,brand_id,name) VALUES(1,1,'Model A'),(2,2,'Model B')");
    $db->query("INSERT INTO products(id,category_id,name,price,stock) VALUES(1,1,'Fixture',10,2)");
    $html=request('pages/products.php?vehicle_brand=1&vehicle_model=1')[1];
    check(str_contains($html,'data-total="0"') && str_contains($html,'id="vehicle-active"'),'Unlinked product excluded');
    $noBox=static fn($html)=>!str_contains($html,'Tìm phụ tùng theo xe') && !str_contains($html,'id="vehicle-selector"') && !str_contains($html,'id="vehicle-form"')
        && !str_contains($html,'vehicle-selector.js') && !str_contains($html,'vehicle-options.php') && !preg_match('/id="vehicle-(brand|model|category|search|clear|status)"/',$html);
    foreach (['','?vehicle_brand=1','?vehicle_brand=1&vehicle_model=1&category=1','?vehicle_brand=1&vehicle_model=999999'] as $query) {
        check($noBox(request('pages/products.php'.$query)[1]),'Products page has no vehicle selector box: '.($query?:'(none)'));
    }
    check(str_contains(request('pages/products.php?q=Missing')[1],'data-total="0"'),'Keyword filter unchanged');
    $vehicle=['vehicle_brand'=>'1','vehicle_model'=>'1'];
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
        $db->query("INSERT INTO product_vehicle_compatibility(product_id,vehicle_model_id) VALUES($i,1)");
    }
    [$total,$ids,$html]=$fetch($vehicle);check($total===14 && count($ids)===12 && !in_array(1,$ids),'Vehicle total and first page excludes unrelated');
    [$total,$ids,$html]=$fetch($vehicle+['page'=>'99']);check($total===14 && count($ids)===2 && str_contains($html,'data-page="2"'),'Vehicle page clamp and count');
    check(str_contains($html,'vehicle_brand=1') && str_contains($html,'vehicle_model=1') && !str_contains($html,'vehicle_year'),'Pagination keeps vehicle (brand + model only)');
    check($fetch()[0]===15,'No vehicle catalog unchanged');
    check($fetch($vehicle+['q'=>'Compatible 15'])[0]===1,'Vehicle keyword combined');
    check($fetch($vehicle+['category'=>'1','min_price'=>'300','max_price'=>'800'])[0]===3,'Vehicle category and price combined');
    check($fetch($vehicle+['stock'=>'out_of_stock'])[0]===1,'Vehicle stock combined');
    check($fetch($vehicle+['sort'=>'price_asc'])[1][0]===2,'Vehicle sort');
    check($fetch(['vehicle_brand'=>'2','vehicle_model'=>'2'])[0]===0,'No compatible results');
    foreach ([['vehicle_model'=>'999999'],['vehicle_model'=>'2'],['vehicle_brand'=>'2'],['vehicle_brand'=>'']] as $change) {
        $result=$fetch(array_replace($vehicle,$change));check(!$result[1] && str_contains($result[2],'Vui lòng kiểm tra'),'Invalid relationship blocked');
    }
    foreach (['0','1 OR 1=1',['1']] as $bad) check(!$fetch(array_replace($vehicle,['vehicle_model'=>$bad]))[1],'Invalid vehicle input blocked');
    foreach (['0',['1'],'1 OR 1=1','999999','2147483648'] as $bad) {
        $result=$fetch(['vehicle_brand'=>$bad]);check(!$result[1] && str_contains($result[2],'Vui lòng kiểm tra') && !str_contains($result[2],'id="vehicle-active"'),'Invalid brand input blocked');
    }
    // Phase 26: a brand alone filters by every model of that brand.
    [$total,$ids,$html,$xp]=$fetch(['vehicle_brand'=>'1']);
    check($total===14 && !in_array(1,$ids) && trim($xp->query('//*[@id="vehicle-active"]//strong')->item(0)->textContent ?? '')==='Brand A','Brand-only link filters by the brand, label "Brand A"');
    check($fetch(['vehicle_brand'=>'2'])[0]===0 && $fetch(['vehicle_brand'=>'3'])[0]===0,'Brand-only filter for brands without compatible products');
    // Old links with vehicle_year: the parameter is ignored, never an error.
    [$total,$ids,$html]=$fetch($vehicle+['vehicle_year'=>'999999']);
    check($total===14 && !str_contains($html,'Vui lòng kiểm tra'),'Legacy vehicle_year ignored in catalog');
    check($fetch(['vehicle_year'=>'1'])[0]===15 && $fetch(['vehicle_year'=>['1']])[0]===15 && $fetch(['vehicle_year'=>'1 OR 1=1'])[0]===15,'Legacy vehicle_year alone shows the full catalog');
    // Brand-level filter with several linked models must not duplicate products.
    $db->query("INSERT INTO vehicle_models(id,brand_id,name) VALUES(5,1,'Model A2')");
    for($i=2;$i<=15;$i++) $db->query("INSERT INTO product_vehicle_compatibility(product_id,vehicle_model_id) VALUES($i,5)");
    [$total,$ids]=$fetch(['vehicle_brand'=>'1']);
    check($total===14 && count(array_unique($ids))===12 && count($ids)===12,'Multiple compatibility links never duplicate cards');
    $duplicate=false;try{$db->query("INSERT INTO product_vehicle_compatibility(product_id,vehicle_model_id) VALUES(2,1)");}catch(mysqli_sql_exception $e){$duplicate=$e->getCode()===1062;}
    check($duplicate,'One link per (product, model) enforced by UNIQUE');
    $dom=$fetch($vehicle)[3];check($dom->query('//form[@id="catalog-filters"]//input[@name="vehicle_model" and @value="1"]')->length===1 && $dom->query('//form[@id="catalog-filters"]//input[@name="vehicle_year"]')->length===0,'Advanced filters preserve vehicle');
    // 23.5 completion: active vehicle line, "Bỏ lọc xe" and "Xóa bộ lọc" keeping the vehicle.
    $attr=static fn($xp,$query,$name)=>($node=$xp->query($query)->item(0))?$node->getAttribute($name):null;
    $xp=$fetch($vehicle+['q'=>'Compatible','category'=>'1','stock'=>'in_stock','sort'=>'price_asc','page'=>'2'])[3];
    check(trim($xp->query('//*[@id="vehicle-active"]//strong')->item(0)->textContent ?? '')==='Brand A / Model A','Active vehicle label shown');
    check($attr($xp,'//a[@id="vehicle-filter-clear"]','href')==='products.php?q=Compatible&category=1&stock=in_stock&sort=price_asc','Remove vehicle keeps other filters and resets page');
    check($attr($xp,'//form[@id="catalog-filters"]//div[contains(@class,"catalog-filter-actions")]/a','href')==='products.php?vehicle_brand=1&vehicle_model=1','Clear filters keeps selected vehicle');
    $xp=$fetch()[3];
    check($xp->query('//*[@id="vehicle-active"]')->length===0 && $attr($xp,'//form[@id="catalog-filters"]//div[contains(@class,"catalog-filter-actions")]/a','href')==='products.php','No vehicle: no active line and bare clear URL');
    check($attr($fetch(['vehicle_brand'=>'1','q'=>'Compatible'])[3],'//form[@id="catalog-filters"]//div[contains(@class,"catalog-filter-actions")]/a','href')==='products.php?vehicle_brand=1','Brand-only: clear filters keeps the brand');
    check($fetch(['vehicle_brand'=>'1','vehicle_model'=>'999999'])[3]->query('//*[@id="vehicle-active"]')->length===0,'Invalid vehicle has no active line');
    $db->query("INSERT INTO vehicle_brands(id,name) VALUES(4,'<script>alert(1)</script>')");
    $db->query("INSERT INTO vehicle_models(id,brand_id,name) VALUES(4,4,'M&M')");
    $db->query("INSERT INTO product_vehicle_compatibility(product_id,vehicle_model_id) VALUES(3,2),(3,4)");
    $html=$fetch(['vehicle_brand'=>'4','vehicle_model'=>'4'])[2];
    check(str_contains($html,'&lt;script&gt;alert(1)&lt;/script&gt; / M&amp;M') && !str_contains($html,'<script>alert(1)</script>'),'Active vehicle label escaped');
    // Phase 25/26: step 3 "Loại phụ tùng", category counts per vehicle, no-JS selector form.
    $db->query("INSERT INTO categories (id,name) VALUES (3,'Empty cat'),(4,'<b>Phanh</b>')");
    $db->query("INSERT INTO products(id,category_id,name,price,stock) VALUES(16,4,'Brake 16',50,3)");
    $db->query("INSERT INTO product_vehicle_compatibility(product_id,vehicle_model_id) VALUES(16,4)");
    // Category counts per brand/model (formerly the JSON step 3) are checked in the navbar menu below.
    $page=static function(array $query) {
        $html=request('pages/products.php?'.http_build_query($query))[1];
        $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);$xp=new DOMXPath($doc);
        $summary=$xp->query('//*[@id="catalog-results"]')->item(0);
        $ids=[];foreach($xp->query('//a[starts-with(@href,"product-detail.php?id=")]') as $a)$ids[]=(int)substr($a->getAttribute('href'),22);
        return [$summary?(int)$summary->getAttribute('data-total'):null,$ids,$html,$xp];
    };
    $href=static fn($node)=>$node?substr($node->getAttribute('href'),(int)strpos($node->getAttribute('href'),'products.php')):null;
    $text=static fn($node)=>$node?preg_replace('/\s+/u',' ',trim($node->textContent)):null;
    $modelA=['vehicle_brand'=>'1','vehicle_model'=>'1'];
    $modelB=['vehicle_brand'=>'2','vehicle_model'=>'2'];
    [$total,$ids]=$page($modelA+['category'=>'1']);
    check($total===7 && !array_filter($ids,static fn($id)=>$id%2),'Vehicle + category gives the right products');
    check($page($modelB+['category'=>'2'])[1]===[3] && $page($modelB+['category'=>'1'])[0]===0,'Vehicle + category for another model');
    $xp=$page($modelA+['q'=>'Compatible','sort'=>'price_asc','min_price'=>'1','stock'=>'in_stock'])[3];
    // Phase 25.1/26: the category list lives in the "Theo loại phụ tùng" level of the "Sản phẩm" menu.
    $bar='//ul[@id="navbar-products-menu"]';
    $cats='//ul[@id="navbar-sub-categories"]';
    check($text($xp->query($cats.'//a[@id="category-all-vehicle"]')->item(0))==='Tất cả phụ tùng Brand A / Model A (14)' && $href($xp->query($cats.'//a[@id="category-all-vehicle"]')->item(0))==='products.php?vehicle_brand=1&vehicle_model=1','Bar "Tất cả phụ tùng" keeps only the vehicle');
    check($xp->query($cats.'//a[@id="category-all-vehicle" and contains(@class,"active") and @aria-current="page"]')->length===1,'Bar "Tất cả" active without category');
    $other=$xp->query($cats.'//a[contains(@href,"category=2")]')->item(0);
    check($text($other)==='Other (7)' && $href($other)==='products.php?vehicle_brand=1&vehicle_model=1&category=2','Bar link keeps vehicle, drops keyword/price/stock/sort, shows count');
    check($xp->query($cats.'//*[contains(@class,"navbar-category-empty")]')->length===2 && $xp->query($cats.'//span[contains(@class,"navbar-category-empty") and @aria-disabled="true" and contains(.,"0 sản phẩm phù hợp")]')->length===2 && $xp->query($cats.'//a[contains(@href,"category=3")]')->length===0,'Bar dims 0-count categories, not clickable, screen-reader text');
    $xp=$page(['vehicle_brand'=>'1'])[3];
    check($text($xp->query($cats.'//a[@id="category-all-vehicle"]')->item(0))==='Tất cả phụ tùng Brand A (14)' && $href($xp->query($cats.'//a[contains(@href,"category=2")]')->item(0))==='products.php?vehicle_brand=1&category=2','Brand-only: category level counts for the brand');
    $xp=$page($modelB+['category'=>'1'])[3];
    check($xp->query($cats.'//a[contains(@href,"category=1") and contains(@class,"active") and contains(@class,"navbar-category-empty") and @aria-current="page"]')->length===1 && $xp->query($cats.'//a[@id="category-all-vehicle" and contains(@class,"active")]')->length===0,'Active 0-count category stays visible as current');
    $xp=$page([])[3];
    $plain=[];foreach($xp->query($cats.'//a') as $a)$plain[]=$href($a);
    check($plain===['products.php?category=4','products.php?category=3','products.php?category=2','products.php?category=1'] && $xp->query($bar.'//*[@id="category-all-vehicle"]')->length===0 && !str_contains($text($xp->query($cats)->item(0)),'('),'No vehicle: plain category links (as before), first "Tất cả sản phẩm"');
    [, , $html]=$page(['vehicle_brand'=>'4','vehicle_model'=>'4']);
    check(substr_count($html,'&lt;b&gt;Phanh&lt;/b&gt; <span class="navbar-category-count">(1)</span>')===2 && !str_contains($html,'<b>Phanh</b>'),'Category names escaped in both menu levels');
    // Phase 25.1/26: dropdown structure, other pages, active state, spacing, DB failure.
    $menu=static function(string $path) {
        [$status,$html]=request($path);
        $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);
        return [$status,$html,new DOMXPath($doc)];
    };
    [$status,$html,$xp]=$menu('pages/products.php');
    check($xp->query('//nav[contains(@class,"navbar-categories")]')->length===0 && !str_contains($html,'navbar-category-links'),'Old horizontal category bar removed');
    $toggle=$xp->query('//a[@id="navbar-products-toggle"]')->item(0);
    check($toggle && $toggle->getAttribute('data-bs-toggle')==='dropdown' && $toggle->getAttribute('data-bs-auto-close')==='outside' && $toggle->getAttribute('role')==='button' && $toggle->getAttribute('aria-controls')==='navbar-products-menu' && $toggle->getAttribute('aria-expanded')==='false' && str_ends_with($toggle->getAttribute('href'),'/pages/products.php') && trim($toggle->textContent)==='Sản phẩm','Dropdown toggle accessible and links to products.php without JS');
    $top=[];foreach($xp->query($bar.'[@aria-labelledby="navbar-products-toggle"]/li/a') as $a)$top[]=$text($a);
    check($top===['Tất cả sản phẩm','Theo hãng xe','Theo loại phụ tùng'] && $xp->query($bar.'/li[1]/a[@id="category-all-products"]')->length===1,'Menu: "Tất cả sản phẩm", "Theo hãng xe", "Theo loại phụ tùng"');
    check($xp->query('//a[@id="navbar-products-toggle" and contains(@class,"active") and not(@aria-current)]')->length===1 && $xp->query($bar.'//a[@aria-current="page"]')->length===1 && $xp->query($bar.'//a[@id="category-all-products" and contains(@class,"active") and @aria-current="page"]')->length===1,'Catalog without category: "Tất cả sản phẩm" current');
    // Every nested level: real link without JS, aria-haspopup/expanded/controls, panel labelled by its toggle.
    $nestedOk=true;$nested=0;
    foreach($xp->query($bar.'//a[contains(@class,"navbar-submenu-toggle")]') as $a){
        $panel=$xp->query('//ul[@id="'.$a->getAttribute('aria-controls').'"]')->item(0);$nested++;
        $nestedOk=$nestedOk && $panel && $a->getAttribute('aria-haspopup')==='true' && $a->getAttribute('aria-expanded')==='false'
            && $panel->getAttribute('aria-labelledby')===$a->getAttribute('id') && $panel->parentNode->isSameNode($a->parentNode) && str_contains($a->getAttribute('href'),'/pages/products.php');
    }
    check($nestedOk && $nested===2+4+4,'Nested levels: links without JS, aria-haspopup/expanded/controls, labelled panels');
    $brands=[];foreach($xp->query('//ul[@id="navbar-sub-vehicles"]/li/a') as $a)$brands[]=$text($a).' '.$href($a);
    check($brands===['<script>alert(1)</script> products.php?vehicle_brand=4','Brand A products.php?vehicle_brand=1','Brand B products.php?vehicle_brand=2','Empty products.php?vehicle_brand=3'] && str_contains($html,'&lt;script&gt;alert(1)&lt;/script&gt;</a>') && !str_contains($html,'<script>alert(1)</script>'),'Theo hãng xe: every brand, escaped, links filter by brand');
    $levelA=[];foreach($xp->query('//ul[@id="navbar-sub-brand-1"]/li/a') as $a)$levelA[]=$text($a).' '.$href($a);
    check($levelA===['Tất cả phụ tùng Brand A (14) products.php?vehicle_brand=1','Model A products.php?vehicle_brand=1&vehicle_model=1','Model A2 products.php?vehicle_brand=1&vehicle_model=5'],'Brand level: "Tất cả phụ tùng" for the brand, then its models');
    $leaf=[];foreach($xp->query('//ul[@id="navbar-sub-model-1"]/li/a') as $a)$leaf[]=$text($a).' '.$href($a);
    check($leaf===['Tất cả phụ tùng Model A (14) products.php?vehicle_brand=1&vehicle_model=1','Other (7) products.php?vehicle_brand=1&vehicle_model=1&category=2','Test category (7) products.php?vehicle_brand=1&vehicle_model=1&category=1'],'Model level: only categories with compatible products, with counts');
    $leaf=[];foreach($xp->query('//ul[@id="navbar-sub-model-4"]/li/a') as $a)$leaf[]=$text($a);
    check($leaf===['Tất cả phụ tùng M&M (2)','<b>Phanh</b> (1)','Other (1)'] && $xp->query('//ul[@id="navbar-sub-brand-3"]/li')->length===1 && $text($xp->query('//ul[@id="navbar-sub-brand-3"]/li/a')->item(0))==='Tất cả phụ tùng Empty (0)','Out-of-stock counted; brand without models only shows its "Tất cả" link');
    check($xp->query($bar.'//ul[contains(@class,"navbar-submenu-leaf")]')->length===4+1 && str_contains($html,'/assets/js/navbar-menu.js?v='),'Last levels marked scrollable; menu script loaded');
    [, , $xp]=$menu('pages/products.php?vehicle_brand=1&vehicle_model=1&category=2');
    check($xp->query('//nav//a[@aria-current="page"]')->length===1 && $xp->query('//ul[@id="navbar-sub-model-1"]/li/a[contains(@href,"category=2") and contains(@class,"active") and not(@aria-current)]')->length===1 && $xp->query('//a[@id="navbar-sub-model-1-toggle" and contains(@class,"navbar-submenu-current")]')->length===1 && $xp->query('//a[@id="navbar-sub-brand-1-toggle" and contains(@class,"navbar-submenu-current")]')->length===1,'Vehicle tree highlights the current vehicle; one aria-current link only');
    [, , $xp]=$menu('pages/products.php?category=2');
    check($xp->query('//nav//a[@aria-current="page"]')->length===1 && $xp->query($cats.'//a[contains(@href,"category=2") and contains(@class,"active") and @aria-current="page"]')->length===1,'Selected category marked active + aria-current (single current link)');
    foreach (['index.php'=>false,'pages/login.php'=>false,'pages/product-detail.php?id=2'=>true] as $path=>$productsActive) {
        [$status,$html,$xp]=$menu($path);
        $links=[];foreach($xp->query($cats.'//a') as $a)$links[]=$href($a);
        check($status===200 && $links===['products.php?category=4','products.php?category=3','products.php?category=2','products.php?category=1'] && $xp->query('//ul[@id="navbar-sub-brand-1"]/li')->length===4 && $xp->query($bar.'//*[@aria-current]')->length===0 && $xp->query('//a[@id="navbar-products-toggle" and contains(@class,"active")]')->length===($productsActive?1:0) && !str_contains($html,'<b>Phanh</b>'),'Menu with brands and categories on '.$path);
    }
    [, $html]=$menu('pages/products.php?'.http_build_query($modelA));
    check(str_contains($html,'Empty cat <span class="navbar-category-count" aria-hidden="true">(0)</span>') && str_contains($html,'Other <span class="navbar-category-count">(7)</span>'),'Space before count for empty and non-empty categories');
    $db->query('RENAME TABLE categories TO categories_offline');
    try {
        [$status,$html,$xp]=$menu('pages/login.php');
        check($status===200 && $xp->query($bar.'/li')->length===1 && $xp->query($bar.'//a[@id="category-all-products"]')->length===1 && $xp->query($bar.'//hr')->length===0,'Category query failure: page works, dropdown only "Tất cả sản phẩm"');
    } finally { $db->query('RENAME TABLE categories_offline TO categories'); }
    $db->query('RENAME TABLE vehicle_models TO vehicle_models_offline');
    try {
        foreach (['pages/login.php','pages/products.php'] as $path) {
            [$status,$html,$xp]=$menu($path);
            check($status===200 && $xp->query($bar.'/li')->length===1 && $xp->query($bar.'//a[@id="category-all-products"]')->length===1,'Vehicle query failure: page works, menu only "Tất cả sản phẩm": '.$path);
        }
    } finally { $db->query('RENAME TABLE vehicle_models_offline TO vehicle_models'); }
    // Phase 26.1: filtering is driven by URL only (navbar links); the active bar and "Bỏ lọc xe" remain.
    [$total,$ids,$html,$xp]=$page($modelA+['category'=>'2']);
    check($total===7 && $ids && !array_filter($ids,static fn($id)=>$id%2===0) && $text($xp->query('//*[@id="vehicle-active"]//strong')->item(0))==='Brand A / Model A','Menu link brand + model + category filters and shows "Đang lọc theo xe"');
    $clear=$xp->query('//a[@id="vehicle-filter-clear"]')->item(0);
    check($clear && $text($clear)==='Bỏ lọc xe' && $href($clear)==='products.php?category=2','"Bỏ lọc xe" keeps the category, drops the vehicle');
    $db->query("INSERT INTO products(id,category_id,name,price,stock) VALUES(17,2,'Unlinked 17',70,1)");
    [$total,$ids,$html,$xp]=$page(['category'=>'2']);
    check($total===8 && in_array(17,$ids,true) && $xp->query('//*[@id="vehicle-active"]')->length===0,'Following "Bỏ lọc xe": category only, no active vehicle bar');
    [$total,,$html,$xp]=$page(['vehicle_brand'=>'1','q'=>'Compatible','sort'=>'price_asc']);
    check($total===14 && !str_contains($html,'Vui lòng kiểm tra') && $text($xp->query('//*[@id="vehicle-active"]//strong')->item(0))==='Brand A' && $href($xp->query('//a[@id="vehicle-filter-clear"]')->item(0))==='products.php?q=Compatible&sort=price_asc','Brand-only link: active bar "Brand A", "Bỏ lọc xe" keeps other filters');
    $pageLinks=[];foreach($xp->query('//nav[@aria-label="Phân trang sản phẩm"]//a') as $a)$pageLinks[]=$a->getAttribute('href');
    check($pageLinks && !array_filter($pageLinks,static fn($u)=>!str_contains($u,'vehicle_brand=1') || str_contains($u,'vehicle_model') || str_contains($u,'vehicle_year')),'Brand-only selection kept in pagination links');
    check($page($modelA+['vehicle_step'=>'1'])[0]===14 && $page($modelA+['vehicle_year'=>'1','vehicle_step'=>'1'])[0]===14,'Legacy step/year markers do not change the vehicle filter');
    [$total,$ids,$html,$xp]=$page($modelB+['category'=>'1']);
    check($total===0 && $xp->query('//*[@id="vehicle-active"]')->length===1 && str_contains($html,'Chưa có sản phẩm nào!'),'Old link with 0-match category: empty result, vehicle bar still shown');
    [$total,$ids,$html,$xp]=$page(['vehicle_brand'=>'1','vehicle_model'=>'999999']);
    check(!$ids && str_contains($html,'Vui lòng kiểm tra') && str_contains($html,'Dòng xe không thuộc hãng đã chọn.') && $xp->query('//*[@id="vehicle-active"]')->length===0,'Invalid vehicle URL: clear error, no active bar');
    // Product detail lists compatible vehicles as "Hãng: dòng, dòng" with catalog links.
    $detail=static function($id) {
        [$status,$html]=request('pages/product-detail.php?id='.$id);
        $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);
        return [$status,$html,new DOMXPath($doc)];
    };
    [$status,$html,$xp]=$detail(2);
    $items=[];foreach($xp->query('//*[@id="compatible-vehicles"]//li') as $li)$items[]=preg_replace('/\s+/',' ',trim($li->textContent));
    check($status===200 && $items===['Brand A: Model A, Model A2'],'Detail lists compatible models grouped by brand');
    check($attr($xp,'//*[@id="compatible-vehicles"]//a[normalize-space()="Model A"]','href')==='products.php?vehicle_brand=1&vehicle_model=1' && $attr($xp,'//*[@id="compatible-vehicles"]//a[normalize-space()="Brand A"]','href')==='products.php?vehicle_brand=1','Detail model and brand link to the vehicle catalog');
    [$status,$html,$xp]=$detail(3);
    $items=[];foreach($xp->query('//*[@id="compatible-vehicles"]//li') as $li)$items[]=preg_replace('/\s+/',' ',trim($li->textContent));
    check($items===['<script>alert(1)</script>: M&M','Brand A: Model A, Model A2','Brand B: Model B'] && !str_contains($html,'<script>alert(1)</script>'),'Detail groups several brands and escapes names');
    [$status,$html]=$detail(1);
    check($status===200 && str_contains($html,'Xe tương thích') && str_contains($html,'Chưa có thông tin xe tương thích'),'Detail without compatibility shows message');
    $before=$db->query('SELECT COUNT(*) FROM product_vehicle_compatibility')->fetch_row()[0];
    $detail(2);check($db->query('SELECT COUNT(*) FROM product_vehicle_compatibility')->fetch_row()[0]===$before,'Detail is read-only');
    if (in_array('--browser',$argv,true)) {
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:'.$port.'/'.$project.'/scr/');
        passthru('node '.escapeshellarg($root.'/tests/storefront-vehicle-selector-browser.mjs'),$exit);
        check($exit===0,'Focused browser checks');
    }
    $db->query('DROP TABLE product_vehicle_compatibility');
    [$status,$html]=$detail(2);
    check($status===200 && str_contains($html,'Compatible 2') && !str_contains($html,'id="compatible-vehicles"'),'Detail still renders before vehicle migration');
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
