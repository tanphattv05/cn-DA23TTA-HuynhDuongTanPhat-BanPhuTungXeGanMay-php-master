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
    foreach (['danh_muc', 'san_pham', 'nguoi_dung', 'hang_xe', 'dong_xe', 'xe_tuong_thich'] as $table) {
        $schema = $live->query('SHOW CREATE TABLE ' . $table)->fetch_row()[1];
        $schema = preg_replace('/AUTO_INCREMENT=\d+/', 'AUTO_INCREMENT=1', $schema);
        $db->query($schema);
    }
    $db->query("INSERT INTO danh_muc (id,name) VALUES (1,'Test category'),(2,'Other')");
    $db->query("INSERT INTO nguoi_dung (id,fullname,email,password,role) VALUES (1,'Admin','admin@test.invalid','unused','admin'),(2,'Customer','customer@test.invalid','unused','customer')");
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
    foreach (['money.js','catalog-price-range.js','navbar-menu.js','main.js'] as $asset) copy($root.'/scr/assets/js/'.$asset,$app.'/assets/js/'.$asset);
    // Bootstrap is served locally (phase 25.2): the browser checks need the vendor files in the copy.
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/scr/assets/vendor',FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::SELF_FIRST) as $vendorItem) {
        $target=$app.'/assets/vendor/'.substr($vendorItem->getPathname(),strlen($root.'/scr/assets/vendor/'));
        $vendorItem->isDir() ? (is_dir($target) || mkdir($target,0777,true)) : (is_dir(dirname($target)) || mkdir(dirname($target),0777,true)) && copy($vendorItem->getPathname(),$target);
    }
    // Phase 26.1: the "Tìm phụ tùng theo xe" box, its script and JSON endpoint are removed; the navbar
    // menu links (vehicle_brand / vehicle_model / category in the URL) filter the catalog.
    check(request('pages/vehicle-options.php?vehicle_brand=1')[0]===404 && !is_file($root.'/scr/pages/vehicle-options.php') && !is_file($root.'/scr/backend/Controllers/Storefront/VehicleSelectorController.php'),'Selector JSON endpoint and controller removed');
    check(!is_file($root.'/scr/assets/js/vehicle-selector.js'),'Selector script removed');
    $db->query("INSERT INTO hang_xe(id,name) VALUES(1,'Brand A'),(2,'Brand B'),(3,'Empty')");
    $db->query("INSERT INTO dong_xe(id,brand_id,name) VALUES(1,1,'Model A'),(2,2,'Model B')");
    $db->query("INSERT INTO san_pham(id,category_id,name,price,stock) VALUES(1,1,'Fixture',10,2)");
    // Phase 32.1: catalog heading = [eyebrow, h1, description, <title>, "Bỏ lọc xe" anywhere in the page].
    // Phase 32.6 removed the "× Bỏ lọc xe" link (#vehicle-filter-clear): the last item must stay false.
    // Without a valid vehicle it is the default heading below.
    $heading=static function(string $html):array{
        $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);$xp=new DOMXPath($doc);
        $clean=static fn(string $value):string=>trim(preg_replace('/\s+/u',' ',$value));
        $one=static fn(string $query)=>($node=$xp->query($query)->item(0))?$clean($node->textContent):null;
        $clear=$xp->query('//*[@id="vehicle-filter-clear"]')->length>0 || str_contains($html,'Bỏ lọc xe') || str_contains($html,'Bỏ lọc theo xe');
        return [$one('//p[contains(@class,"eyebrow")]'),$one('//h1'),$one('//p[@id="catalog-description"]'),$one('//title'),$clear];
    };
    $default=['DANH MỤC SẢN PHẨM / MOTOPARTS','SẢN PHẨM PHỤ TÙNG XE GẮN MÁY','Các sản phẩm phụ tùng chất lượng dành cho xe gắn máy','MotoParts - Phụ tùng xe gắn máy',false];
    $vehicleHeading=static fn(string $vehicle):array=>['DANH MỤC SẢN PHẨM / MOTOPARTS','Phụ tùng cho '.$vehicle,'Các phụ tùng lắp được cho xe '.$vehicle,'Phụ tùng cho '.$vehicle.' | MotoParts',false];
    $html=request('pages/products.php?vehicle_brand=1&vehicle_model=1')[1];
    check(str_contains($html,'data-total="0"') && $heading($html)===$vehicleHeading('Brand A Model A'),'Unlinked product excluded; heading "Phụ tùng cho Brand A Model A", no "Bỏ lọc xe"');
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
        $ids=[];foreach($xp->query('//a[contains(@class,"product-card-name-link") and starts-with(@href,"product-detail.php?id=")]') as $a)$ids[]=(int)substr($a->getAttribute('href'),22);
        return [$summary?(int)$summary->getAttribute('data-total'):null,$ids,$html,$xp];
    };
    for($i=2;$i<=15;$i++) {
        $category=$i%2?2:1;$stock=$i===2?0:5;$price=$i*100;
        $db->query("INSERT INTO san_pham(id,category_id,name,price,stock) VALUES($i,$category,'Compatible $i',$price,$stock)");
        $db->query("INSERT INTO xe_tuong_thich(product_id,vehicle_model_id) VALUES($i,1)");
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
        $result=$fetch(['vehicle_brand'=>$bad]);check(!$result[1] && str_contains($result[2],'Vui lòng kiểm tra') && $heading($result[2])===$default,'Invalid brand input blocked, default heading');
    }
    // Phase 26: a brand alone filters by every model of that brand.
    [$total,$ids,$html,$xp]=$fetch(['vehicle_brand'=>'1']);
    check($total===14 && !in_array(1,$ids) && $heading($html)===$vehicleHeading('Brand A'),'Brand-only link filters by the brand, heading "Phụ tùng cho Brand A", <title>, no "Bỏ lọc xe"');
    check($fetch(['vehicle_brand'=>'2'])[0]===0 && $fetch(['vehicle_brand'=>'3'])[0]===0,'Brand-only filter for brands without compatible products');
    // Old links with vehicle_year: the parameter is ignored, never an error.
    [$total,$ids,$html]=$fetch($vehicle+['vehicle_year'=>'999999']);
    check($total===14 && !str_contains($html,'Vui lòng kiểm tra'),'Legacy vehicle_year ignored in catalog');
    check($fetch(['vehicle_year'=>'1'])[0]===15 && $fetch(['vehicle_year'=>['1']])[0]===15 && $fetch(['vehicle_year'=>'1 OR 1=1'])[0]===15,'Legacy vehicle_year alone shows the full catalog');
    // Brand-level filter with several linked models must not duplicate products.
    $db->query("INSERT INTO dong_xe(id,brand_id,name) VALUES(5,1,'Model A2')");
    for($i=2;$i<=15;$i++) $db->query("INSERT INTO xe_tuong_thich(product_id,vehicle_model_id) VALUES($i,5)");
    [$total,$ids]=$fetch(['vehicle_brand'=>'1']);
    check($total===14 && count(array_unique($ids))===12 && count($ids)===12,'Multiple compatibility links never duplicate cards');
    $duplicate=false;try{$db->query("INSERT INTO xe_tuong_thich(product_id,vehicle_model_id) VALUES(2,1)");}catch(mysqli_sql_exception $e){$duplicate=$e->getCode()===1062;}
    check($duplicate,'One link per (product, model) enforced by UNIQUE');
    $dom=$fetch($vehicle)[3];check($dom->query('//form[@id="catalog-filters"]//input[@name="vehicle_model" and @value="1"]')->length===1 && $dom->query('//form[@id="catalog-filters"]//input[@name="vehicle_year"]')->length===0,'Advanced filters preserve vehicle');
    // 23.5 completion: "Xóa bộ lọc" keeping the vehicle (the "Bỏ lọc xe" link was removed in phase 32.6).
    $attr=static fn($xp,$query,$name)=>($node=$xp->query($query)->item(0))?$node->getAttribute($name):null;
    [, , $html, $xp]=$fetch($vehicle+['q'=>'Compatible','category'=>'1','stock'=>'in_stock','sort'=>'price_asc','min_price'=>'1','max_price'=>'9000','page'=>'2']);
    check($heading($html)===$vehicleHeading('Brand A Model A'),'Vehicle heading with other filters: title, description, <title>; no "× Bỏ lọc xe" link');
    check(!str_contains($html,'Đang lọc theo xe') && $xp->query('//*[@id="vehicle-active"]')->length===0 && $xp->query('//*[contains(@class,"alert-secondary")]')->length===0
        && $xp->query('//*[@id="vehicle-filter-clear"]')->length===0 && $xp->query('//p[@id="catalog-description"]/*')->length===0 && !str_contains($html,'Bỏ lọc xe'),'No "Đang lọc theo xe" bar and no "× Bỏ lọc xe" link: the description is plain text');
    check($attr($xp,'//form[@id="catalog-filters"]//div[contains(@class,"catalog-filter-actions")]/a','href')==='products.php?vehicle_brand=1&vehicle_model=1','Clear filters keeps selected vehicle');
    [, , $html, $xp]=$fetch();
    check($heading($html)===$default && !str_contains($html,'Đang lọc theo xe') && $attr($xp,'//form[@id="catalog-filters"]//div[contains(@class,"catalog-filter-actions")]/a','href')==='products.php','No vehicle: default heading (3 lines unchanged), no "Bỏ lọc xe", bare clear URL');
    check($attr($fetch(['vehicle_brand'=>'1','q'=>'Compatible'])[3],'//form[@id="catalog-filters"]//div[contains(@class,"catalog-filter-actions")]/a','href')==='products.php?vehicle_brand=1','Brand-only: clear filters keeps the brand');
    $html=$fetch(['vehicle_brand'=>'1','vehicle_model'=>'999999'])[2];
    check($heading($html)===$default && str_contains($html,'Dòng xe không thuộc hãng đã chọn.'),'Invalid vehicle: default heading and <title>, error message kept');
    $db->query("INSERT INTO hang_xe(id,name) VALUES(4,'<script>alert(1)</script>')");
    $db->query("INSERT INTO dong_xe(id,brand_id,name) VALUES(4,4,'M&M')");
    $db->query("INSERT INTO xe_tuong_thich(product_id,vehicle_model_id) VALUES(3,2),(3,4)");
    $html=$fetch(['vehicle_brand'=>'4','vehicle_model'=>'4'])[2];
    check($heading($html)===$vehicleHeading('<script>alert(1)</script> M&M') && str_contains($html,'<title>Phụ tùng cho &lt;script&gt;alert(1)&lt;/script&gt; M&amp;M | MotoParts</title>')
        && str_contains($html,'<h1 class="fw-bold">Phụ tùng cho &lt;script&gt;alert(1)&lt;/script&gt; M&amp;M</h1>') && !str_contains($html,'<script>alert(1)</script>'),'Vehicle heading and <title> escaped (<script>, M&M), no "Bỏ lọc xe"');
    // Phase 25/26: step 3 "Loại phụ tùng", category counts per vehicle, no-JS selector form.
    $db->query("INSERT INTO danh_muc (id,name) VALUES (3,'Empty cat'),(4,'<b>Phanh</b>')");
    $db->query("INSERT INTO san_pham(id,category_id,name,price,stock) VALUES(16,4,'Brake 16',50,3)");
    $db->query("INSERT INTO xe_tuong_thich(product_id,vehicle_model_id) VALUES(16,4)");
    // Category counts per brand/model (formerly the JSON step 3) are checked in the navbar menu below.
    $page=static function(array $query) {
        $html=request('pages/products.php?'.http_build_query($query))[1];
        $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);$xp=new DOMXPath($doc);
        $summary=$xp->query('//*[@id="catalog-results"]')->item(0);
        $ids=[];foreach($xp->query('//a[contains(@class,"product-card-name-link") and starts-with(@href,"product-detail.php?id=")]') as $a)$ids[]=(int)substr($a->getAttribute('href'),22);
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
    // Phase 32: "Sản phẩm" menu = brand tabs over a grid of models; part types moved to chips on the catalog.
    $bar='//div[@id="navbar-products-menu"]';
    $list=static function(DOMXPath $xp,string $query) use ($text,$href):array{$out=[];foreach($xp->query($query) as $a)$out[]=$text($a).' '.$href($a);return $out;};
    $texts=static function(DOMXPath $xp,string $query) use ($text):array{$out=[];foreach($xp->query($query) as $n)$out[]=$text($n);return $out;};
    $menu=static function(string $path) {
        [$status,$html]=request($path);
        $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);
        return [$status,$html,new DOMXPath($doc)];
    };
    $db->query("INSERT INTO dong_xe(id,brand_id,name) VALUES(6,2,'Model Zero')");
    // Menu data: brand → models with the number of compatible products, equal to an independent query.
    require_once $root.'/scr/backend/bootstrap.php';
    $tree=(new \MotoParts\App\Models\StorefrontProduct($db))->vehicleMenu();
    $modelCounts=[];foreach($tree as $b)foreach($b['models'] as $m)$modelCounts[$m['id']]=$m['count'];
    $distinct=array_map('intval',array_column($db->query('SELECT m.id,COUNT(DISTINCT pvc.product_id) c FROM dong_xe m LEFT JOIN xe_tuong_thich pvc ON pvc.vehicle_model_id=m.id GROUP BY m.id')->fetch_all(MYSQLI_ASSOC),'c','id'));
    ksort($modelCounts);ksort($distinct);
    check($modelCounts===$distinct && $modelCounts[6]===0 && array_column($tree,'name')===['<script>alert(1)</script>','Brand A','Brand B','Empty'] && !array_filter($tree,static fn($b)=>isset($b['count'])||array_filter($b['models'],static fn($m)=>isset($m['categories']))),'Menu data: brands → models with counts matching the database, no per-model part types');
    // No N+1: the menu data takes 1 query, whatever the number of models.
    $counter=new class($host,$username,$password,$testName) extends mysqli { public int $queries=0;
        public function prepare(string $query): mysqli_stmt|false { $this->queries++; return parent::prepare($query); }
        public function query(string $query, int $result_mode=MYSQLI_STORE_RESULT): mysqli_result|bool { $this->queries++; return parent::query($query,$result_mode); } };
    (new \MotoParts\App\Models\StorefrontProduct($counter))->vehicleMenu();$small=$counter->queries;
    for($i=100;$i<120;$i++){$db->query("INSERT INTO dong_xe(id,brand_id,name) VALUES($i,2,'Bulk $i')");$db->query("INSERT INTO xe_tuong_thich(product_id,vehicle_model_id) VALUES(".(2+$i%14).",$i)");}
    $counter->queries=0;$bulk=(new \MotoParts\App\Models\StorefrontProduct($counter))->vehicleMenu();
    $db->query('DELETE FROM xe_tuong_thich WHERE vehicle_model_id>=100');$db->query('DELETE FROM dong_xe WHERE id>=100');$counter->close();
    check($small===1 && $counter->queries===1 && count($bulk[2]['models'])===22,'Menu data: 1 query for 4 or 24 models (no query per model)');
    $noDb='/mysqli|->query\(|->prepare\(|\bSELECT\b|StorefrontProduct|\$_(GET|POST)/';
    check(!preg_match($noDb,file_get_contents($root.'/scr/frontend/includes/storefront/navbar.php')) && !preg_match($noDb,file_get_contents($root.'/scr/frontend/Views/storefront/products/index.php'))
        && str_contains(file_get_contents($root.'/scr/backend/Core/View.php'),'StorefrontProduct::navbarMenu()'),'Navbar and catalog views have no DB access; data comes from Controller/View::storefront → Model');
    // Structure and accessibility.
    [$status,$html,$xp]=$menu('pages/products.php');
    check($xp->query('//nav[contains(@class,"navbar-categories")]')->length===0 && !str_contains($html,'navbar-category-links'),'Old horizontal category bar removed');
    $toggle=$xp->query('//a[@id="navbar-products-toggle"]')->item(0);
    check($toggle && $toggle->getAttribute('data-bs-toggle')==='dropdown' && $toggle->getAttribute('data-bs-auto-close')==='outside' && $toggle->getAttribute('role')==='button' && $toggle->getAttribute('aria-controls')==='navbar-products-menu' && $toggle->getAttribute('aria-expanded')==='false' && str_ends_with($toggle->getAttribute('href'),'/pages/products.php') && trim($toggle->textContent)==='Sản phẩm','Dropdown toggle accessible and links to products.php without JS');
    check(!str_contains($html,'Theo loại phụ tùng') && !str_contains($html,'Loại phụ tùng</h2>') && !preg_match('/pm-steps?\b|pm-pane\b|pm-track|pm-parts|pm-crumb|pm-mark|pm-badge|pm-hint|pm-back|pm-item|data-pm-|mega-|navbar-submenu/',$html),'No step bar, part type column, breadcrumb, initial marks or old menu markup');
    $menuText=$text($xp->query($bar)->item(0)) ?? '';
    check($menuText!=='' && $xp->query($bar.'//*[contains(@class,"badge")]')->length===0 && !preg_match('/\d+\s*sản phẩm/u',$menuText),'Menu shows names only: no count badge, no "<n> sản phẩm" text');
    $tabs=$xp->query($bar.'/div[@role="tablist" and @aria-label="Hãng xe"]/a[@role="tab"]');
    $pairs=true;foreach($tabs as $tab){$panel=$xp->query('//*[@id="'.$tab->getAttribute('aria-controls').'"]')->item(0);$pairs=$pairs && $panel && $panel->getAttribute('role')==='tabpanel' && $panel->getAttribute('aria-labelledby')===$tab->getAttribute('id');}
    check($list($xp,$bar.'//a[@role="tab"]')===['<script>alert(1)</script> products.php?vehicle_brand=4','Brand A products.php?vehicle_brand=1','Brand B products.php?vehicle_brand=2','Empty products.php?vehicle_brand=3'] && $tabs->length===4 && $pairs
        && str_contains($html,'&lt;script&gt;alert(1)&lt;/script&gt;</a>') && !str_contains($html,'<script>alert(1)</script>'),'Brand tabs (tablist/tab/tabpanel), escaped, each a brand filter link (works without JS)');
    $selected=static fn(DOMXPath $xp):array=>[$texts($xp,'//a[@role="tab" and @aria-selected="true"]'),$texts($xp,'//a[@role="tab" and @aria-selected="false"]'),array_map(static fn($n)=>$n->getAttribute('id'),iterator_to_array($xp->query('//div[@role="tabpanel" and not(@hidden)]')))];
    check($selected($xp)===[['<script>alert(1)</script>'],['Brand A','Brand B','Empty'],['pm-panel-4']],'Unfiltered: first brand tab selected, only its panel shown');
    check($list($xp,'//div[@id="pm-panel-1"]//a')===['Model A products.php?vehicle_brand=1&vehicle_model=1','Model A2 products.php?vehicle_brand=1&vehicle_model=5'] && $texts($xp,'//div[@id="pm-panel-4"]//li')===['M&M'] && str_contains($html,'>M&amp;M</a>'),'Model grid: each model links to brand + model, names escaped');
    check($xp->query('//div[@id="pm-panel-2"]//span[contains(@class,"pm-model") and contains(@class,"is-disabled") and @aria-disabled="true" and contains(.,"Model Zero")]')->length===1 && $xp->query($bar.'//a[contains(@href,"vehicle_model=6")]')->length===0,'Model without products dimmed, aria-disabled, not a link');
    check(str_contains($html,'/assets/js/navbar-menu.js?v=') && $xp->query('//header//nav//a[@aria-current="page"]')->length===1 && $xp->query($bar.'//*[contains(@class,"is-current")]')->length===0
        && $xp->query($bar.'//a[@id="category-all-products" and contains(@class,"is-active") and @aria-current="true"]')->length===1 && $xp->query('//a[@id="navbar-products-toggle" and @aria-current="page"]')->length===1 && $text($xp->query('//a[@id="category-all-products"]')->item(0))==='Xem tất cả sản phẩm→' && str_ends_with((string)$xp->query('//a[@id="category-all-products"]')->item(0)?->getAttribute('href'),'/pages/products.php') && $xp->query('//a[@id="category-all-products"]/span[@class="pm-all-arrow" and @aria-hidden="true" and .="→"]')->length===1,'Unfiltered catalog: no model current, "Sản phẩm" is the page item, "Xem tất cả sản phẩm" current in the menu, links to products.php, arrow hidden from screen readers; menu script loaded');
    // Current filter: the tab of the filtered brand, a single current model (the one in the URL).
    [, , $xp]=$menu('pages/products.php?vehicle_brand=1');
    check($selected($xp)[0]===['Brand A'] && $selected($xp)[2]===['pm-panel-1'] && $xp->query($bar.'//*[contains(@class,"is-current") or @aria-current]')->length===0,'Brand filter: its tab selected, no model current');
    foreach (['vehicle_brand=1&vehicle_model=5'=>['Model A2','1'],'vehicle_brand=1&vehicle_model=5&category=2'=>['Model A2','1'],'vehicle_brand=2&vehicle_model=2'=>['Model B','2']] as $query=>[$currentModel,$brandId]) {
        [, , $xp]=$menu('pages/products.php?'.$query);
        check($texts($xp,$bar.'//a[contains(@class,"is-current") and @aria-current="true"]')===[$currentModel] && $xp->query($bar.'//*[contains(@class,"is-current") or @aria-current]')->length===1 && $selected($xp)[2]===['pm-panel-'.$brandId],'Only the model in the URL is current, its brand tab selected ('.$query.')');
    }
    foreach (['pages/products.php?category=2'=>true,'index.php'=>false,'pages/login.php'=>false,'pages/product-detail.php?id=2'=>true] as $path=>$productsActive) {
        [$status,$html,$xp]=$menu($path);
        check($status===200 && $xp->query($bar.'//*[@aria-current]')->length===0 && $selected($xp)[2]===['pm-panel-4'] && $xp->query('//a[@id="navbar-products-toggle" and contains(@class,"active")]')->length===($productsActive?1:0) && !str_contains($html,'<script>alert(1)</script>'),'Menu on '.$path.' (first tab, nothing current)');
    }
    $db->query('DELETE FROM dong_xe WHERE id=6');
    // A model link filters to exactly the compatible products of an independent query.
    [, , $xp]=$menu('pages/products.php');
    parse_str((string) parse_url($href($xp->query('//div[@id="pm-panel-2"]//a')->item(0)),PHP_URL_QUERY),$query);
    $expectedIds=array_map('intval',array_column($db->query('SELECT p.id FROM san_pham p JOIN xe_tuong_thich pvc ON pvc.product_id=p.id WHERE pvc.vehicle_model_id=2 ORDER BY p.id')->fetch_all(),0));
    [$total,$ids]=$page($query);sort($ids);
    check($query===['vehicle_brand'=>'2','vehicle_model'=>'2'] && $total===count($expectedIds) && $ids===$expectedIds,'Model link lists exactly the compatible products ('.count($expectedIds).')');
    // A model of another brand is refused, as before (also with a category); no chips then.
    [$total,$ids,$html,$xp]=$page(['vehicle_brand'=>'2','vehicle_model'=>'1','category'=>'2']);
    check(!$ids && str_contains($html,'Dòng xe không thuộc hãng đã chọn.') && $xp->query('//*[@id="category-chips"]')->length===0,'Model of another brand refused with 3 parameters, no chips');
    // Catalog chips: "Tất cả" + part types with compatible products (independent query), names only.
    $chipQuery=static fn(string $where)=>array_merge(['Tất cả'],array_column($db->query('SELECT c.name FROM danh_muc c JOIN san_pham p ON p.category_id=c.id'.$where.' GROUP BY c.id,c.name ORDER BY c.name,c.id')->fetch_all(),0));
    $chips=static fn(DOMXPath $xp):array=>$texts($xp,'//nav[@id="category-chips" and @aria-label="Loại phụ tùng"]//a[contains(@class,"category-chip")]');
    $current=static fn(DOMXPath $xp):array=>$texts($xp,'//nav[@id="category-chips"]//a[contains(@class,"is-current") and @aria-current="true"]');
    $xp=$page($modelA)[3];
    check($chips($xp)===$chipQuery(' JOIN xe_tuong_thich pvc ON pvc.product_id=p.id WHERE pvc.vehicle_model_id=1') && $chips($xp)===['Tất cả','Other','Test category'] && $current($xp)===['Tất cả'],'Chips for a model: only part types with compatible products, "Tất cả" current');
    [, , $html, $xp]=$page(['vehicle_brand'=>'4','vehicle_model'=>'4']);
    check($chips($xp)===['Tất cả','<b>Phanh</b>','Other'] && str_contains($html,'&lt;b&gt;Phanh&lt;/b&gt;</a>') && !str_contains($html,'<b>Phanh</b>') && !preg_match('/\d+\s*sản phẩm/u',$text($xp->query('//nav[@id="category-chips"]')->item(0))),'Chips for another model, names escaped, no counts');
    check($chips($page(['vehicle_brand'=>'1'])[3])===$chipQuery(' JOIN xe_tuong_thich pvc ON pvc.product_id=p.id JOIN dong_xe vm ON vm.id=pvc.vehicle_model_id WHERE vm.brand_id=1'),'Chips for a brand: part types fitting any model of the brand');
    $xp=$page([])[3];
    check($chips($xp)===$chipQuery('') && !in_array('Empty cat',$chips($xp),true) && $current($xp)===['Tất cả'],'No vehicle: every part type that has products (empty ones hidden)');
    $xp=$page($modelA+['q'=>'Compatible','sort'=>'price_asc','min_price'=>'1','stock'=>'in_stock','category'=>'1','page'=>'2'])[3];
    $chipHref=static fn(DOMXPath $xp,string $name)=>$href($xp->query('//nav[@id="category-chips"]//a[normalize-space()="'.$name.'"]')->item(0));
    check($chipHref($xp,'Other')==='products.php?q=Compatible&category=2&min_price=1&stock=in_stock&sort=price_asc&vehicle_brand=1&vehicle_model=1' && $chipHref($xp,'Tất cả')==='products.php?q=Compatible&min_price=1&stock=in_stock&sort=price_asc&vehicle_brand=1&vehicle_model=1','Chip links keep q, price, stock, sort and vehicle, change only the category, drop the page');
    check($current($xp)===['Test category'] && $xp->query('//form[@id="catalog-filters"]//input[@name="category" and @value="1"]')->length===1,'Selected chip current (aria-current); the filter form carries the same category');
    // A chip link with 3 parameters lists exactly the products of an independent query.
    parse_str((string) parse_url($chipHref($page($modelA)[3],'Other'),PHP_URL_QUERY),$query);
    $expectedIds=array_map('intval',array_column($db->query('SELECT p.id FROM san_pham p JOIN xe_tuong_thich pvc ON pvc.product_id=p.id WHERE pvc.vehicle_model_id=1 AND p.category_id=2 ORDER BY p.id')->fetch_all(),0));
    $all=[];foreach([1,2] as $pageNo){[,$ids]=$page($query+['page'=>(string)$pageNo]);$all=array_merge($all,$ids);}
    [$total]=$page($query);sort($all);
    check($query===['category'=>'2','vehicle_brand'=>'1','vehicle_model'=>'1'] && $total===count($expectedIds) && array_values(array_unique($all))===$expectedIds,'Chip link (brand + model + category) lists exactly the compatible products of that type ('.count($expectedIds).')');
    [$total,$ids]=$page(['category'=>'4']);
    check($total===(int)$db->query('SELECT COUNT(*) FROM san_pham WHERE category_id=4')->fetch_row()[0] && $total>0,'Category-only chip filters without a vehicle');
    // DB failures: the page works and the menu keeps only "Tất cả sản phẩm".
    $onlyAll=static fn(DOMXPath $xp):bool=>$xp->query($bar.'/*')->length===1 && trim($xp->query($bar.'/a[@id="category-all-products"]')->item(0)?->textContent ?? '')==='Tất cả sản phẩm';
    $db->query('RENAME TABLE danh_muc TO categories_offline');
    try {
        [$status,$html,$xp]=$menu('pages/login.php');
        // Phase 59: the menu counts only products of visible categories, so it reads danh_muc again; on failure
        // it falls back like the product table case below.
        check($status===200 && $onlyAll($xp),'Category table failure: page works, menu only "Tất cả sản phẩm"');
    } finally { $db->query('RENAME TABLE categories_offline TO danh_muc'); }
    $db->query('RENAME TABLE san_pham TO products_offline');
    try {
        [$status,$html,$xp]=$menu('pages/login.php');
        check($status===200 && $onlyAll($xp),'Product table failure: page works, menu only "Tất cả sản phẩm"');
    } finally { $db->query('RENAME TABLE products_offline TO san_pham'); }
    $db->query('RENAME TABLE dong_xe TO vehicle_models_offline');
    try {
        foreach (['pages/login.php','pages/products.php'] as $path) {
            [$status,$html,$xp]=$menu($path);
            check($status===200 && $onlyAll($xp),'Vehicle query failure: page works, menu only "Tất cả sản phẩm": '.$path);
        }
    } finally { $db->query('RENAME TABLE vehicle_models_offline TO dong_xe'); }
    // Phase 26.1: filtering is driven by URL only (navbar links); phase 32.1: the heading names the vehicle.
    [$total,$ids,$html,$xp]=$page($modelA+['category'=>'2']);
    check($total===7 && $ids && !array_filter($ids,static fn($id)=>$id%2===0) && $heading($html)[1]==='Phụ tùng cho Brand A Model A','Menu link brand + model + category filters, heading names the vehicle');
    check($heading($html)===$vehicleHeading('Brand A Model A') && $xp->query('//*[@id="vehicle-filter-clear"]')->length===0 && !str_contains($html,'Bỏ lọc xe'),'Brand + model + category: vehicle heading, no "× Bỏ lọc xe" link');
    $db->query("INSERT INTO san_pham(id,category_id,name,price,stock) VALUES(17,2,'Unlinked 17',70,1)");
    [$total,$ids,$html,$xp]=$page(['category'=>'2']);
    check($total===8 && in_array(17,$ids,true) && $heading($html)===$default,'Category only (no vehicle): default heading');
    [$total,,$html,$xp]=$page(['vehicle_brand'=>'1','q'=>'Compatible','sort'=>'price_asc']);
    check($total===14 && !str_contains($html,'Vui lòng kiểm tra') && $heading($html)===$vehicleHeading('Brand A'),'Brand-only link with other filters: heading "Phụ tùng cho Brand A", no "Bỏ lọc xe"');
    $pageLinks=[];foreach($xp->query('//nav[@aria-label="Phân trang sản phẩm"]//a') as $a)$pageLinks[]=$a->getAttribute('href');
    check($pageLinks && !array_filter($pageLinks,static fn($u)=>!str_contains($u,'vehicle_brand=1') || str_contains($u,'vehicle_model') || str_contains($u,'vehicle_year')),'Brand-only selection kept in pagination links');
    check($page($modelA+['vehicle_step'=>'1'])[0]===14 && $page($modelA+['vehicle_year'=>'1','vehicle_step'=>'1'])[0]===14,'Legacy step/year markers do not change the vehicle filter');
    [$total,$ids,$html,$xp]=$page($modelB+['category'=>'1']);
    check($total===0 && $heading($html)[1]==='Phụ tùng cho Brand B Model B' && str_contains($html,'Chưa có sản phẩm nào!') && $current($xp)===['Test category'],'Old link with 0-match category: empty result, vehicle heading still shown, its chip kept selected');
    [$total,$ids,$html,$xp]=$page(['vehicle_brand'=>'1','vehicle_model'=>'999999']);
    check(!$ids && str_contains($html,'Vui lòng kiểm tra') && str_contains($html,'Dòng xe không thuộc hãng đã chọn.') && $heading($html)===$default && $xp->query('//*[@id="category-chips"]')->length===0,'Invalid vehicle URL: clear error, default heading, no chips');
    // Phase 32.5: the product detail no longer shows a "Xe tương thích" block (with or without compatible
    // vehicles, including the "Chưa có thông tin…" line); the compatibility data and the vehicle filter stay.
    $detail=static function($id) {
        [$status,$html]=request('pages/product-detail.php?id='.$id);
        $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);
        return [$status,$html,new DOMXPath($doc)];
    };
    $noBlock=static fn(string $html,DOMXPath $xp):bool=>!str_contains($html,'compatible-vehicles') && !str_contains($html,'Xe tương thích') && !str_contains($html,'Chưa có thông tin xe tương thích')
        && $xp->query('//main//a[contains(@href,"vehicle_brand=")]')->length===0;
    foreach ([2=>'Compatible 2 (2 compatible models)',3=>'Compatible 3 (models of 3 brands, <script> and M&M names)',1=>'Fixture (no compatible model)'] as $id=>$label) {
        [$status,$html,$xp]=$detail($id);
        check($status===200 && $xp->query('//main//h1')->length===1 && $noBlock($html,$xp) && !str_contains($html,'<script>alert(1)</script>'),'Detail without "Xe tương thích" block: '.$label);
    }
    check(!str_contains(file_get_contents($root.'/scr/backend/Controllers/Storefront/ProductController.php'),'compatibleVehicles') && !str_contains(file_get_contents($root.'/scr/backend/Models/StorefrontProduct.php'),'compatibleVehicles')
        && (int)$db->query('SELECT COUNT(DISTINCT product_id) FROM xe_tuong_thich WHERE product_id IN (2,3)')->fetch_row()[0]===2 && $page($modelA)[0]===14,'Detail-only compatibleVehicles() removed; compatibility data and the vehicle filter unchanged');
    $before=$db->query('SELECT COUNT(*) FROM xe_tuong_thich')->fetch_row()[0];
    $detail(2);check($db->query('SELECT COUNT(*) FROM xe_tuong_thich')->fetch_row()[0]===$before,'Detail is read-only');
    if (in_array('--browser',$argv,true)) {
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:'.$port.'/'.$project.'/scr/');
        passthru('node '.escapeshellarg($root.'/tests/storefront-vehicle-selector-browser.mjs'),$exit);
        check($exit===0,'Focused browser checks');
    }
    $db->query('DROP TABLE xe_tuong_thich');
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
