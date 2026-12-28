<?php
// CLI only (phase 33: approximate product search). Copies PHP sources and table schemas; never writes to the live database.
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/storefront-search.php --isolated\n");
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
    // Phase 33: approximate product search (q on products.php). Fixture names follow the live catalog.
    $db->query("DELETE FROM danh_muc");
    $db->query("INSERT INTO danh_muc (id,name) VALUES (1,'Bugi'),(2,'Nhớt xe'),(3,'Đèn xe'),(4,'Bình ắc quy'),(5,'Lốp xe')");
    $db->query("INSERT INTO san_pham (id,category_id,name,brand,price,stock) VALUES
        (1,1,'Bugi NGK','NGK',50000,5),(2,1,'Bugi Denso U22','Denso',60000,5),(3,2,'Nhớt Motul 3100','Motul',120000,5),
        (4,2,'Nhớt Castrol Power1','Castrol',110000,0),(5,3,'Bóng đèn LED M5','Osram',40000,5),(6,4,'Ắc quy GS GTZ5S','GS',400000,5),
        (7,5,'Lốp Michelin City','Michelin',700000,5),(8,5,'Phụ kiện 100% chính hãng_x','O''Neil',10000,5)");
    $db->query("INSERT INTO hang_xe (id,name) VALUES (1,'Honda')");
    $db->query("INSERT INTO dong_xe (id,brand_id,name) VALUES (1,1,'Vision')");
    $db->query("INSERT INTO xe_tuong_thich (product_id,vehicle_model_id) VALUES (1,1),(3,1),(7,1)");
    $search=static function(string $q,array $extra=[]):array {
        [$status,$html]=request('pages/products.php?'.http_build_query(['q'=>$q]+$extra));
        $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);$xp=new DOMXPath($doc);
        $ids=[];foreach($xp->query('//a[contains(@class,"product-card-name-link") and starts-with(@href,"product-detail.php?id=")]') as $a)$ids[]=(int)substr($a->getAttribute('href'),22);
        sort($ids);
        $summary=$xp->query('//*[@id="catalog-results"]')->item(0);
        return [$summary?(int)$summary->getAttribute('data-total'):null,$ids,$html,$xp,$status];
    };
    // Step and query count from the Model itself (count() then page(), as the Controller does).
    require_once $root.'/scr/backend/bootstrap.php';
    $counter=new class($host,$username,$password,$testName) extends mysqli { public int $queries=0;
        public function prepare(string $query): mysqli_stmt|false { $this->queries++; return parent::prepare($query); }
        public function query(string $query, int $result_mode=MYSQLI_STORE_RESULT): mysqli_result|bool { $this->queries++; return parent::query($query,$result_mode); } };
    $counter->set_charset('utf8mb4');
    $base=['q'=>'','category'=>'','min_price'=>'','max_price'=>'','stock'=>'all','sort'=>'newest','vehicle_brand'=>'','vehicle_model'=>''];
    $run=static function(string $q,array $extra=[]) use ($counter,$base):array {
        $model=new \MotoParts\App\Models\StorefrontProduct($counter);$filters=array_replace($base,['q'=>$q],$extra);
        $counter->queries=0;$total=$model->count($filters);$ids=array_map('intval',array_column($model->page($filters,0),'id'));sort($ids);
        $step=(new ReflectionProperty($model,'prefixSearchFor'))->getValue($model)===null?1:2;
        return ['total'=>$total,'ids'=>$ids,'step'=>$step,'queries'=>$counter->queries];
    };
    // Step 1: phrase, phrase without spaces, every word anywhere; case and accents ignored, đ = d.
    foreach (['bugi'=>[1,2],'BUGI'=>[1,2],'bu gi'=>[1,2],'  Bu   Gi  '=>[1,2],'bugi ngk'=>[1],'ngk bugi'=>[1],'nhot'=>[3,4],'NHOT motul'=>[3],'den'=>[2,5],'đèn'=>[2,5],'ac quy'=>[6],'binh ac quy'=>[6],'lop xe'=>[7,8]] as $q=>$expected) {
        [$total,$ids,$html,,$status]=$search($q);$r=$run($q);
        check($status===200 && $total===count($expected) && $ids===$expected && $r['ids']===$expected && $r['step']===1 && $r['queries']===2,'Step 1 '.json_encode($q,JSON_UNESCAPED_UNICODE).' → '.implode(',',$expected).' (2 queries, no step 2)');
    }
    // Step 2 (only after 0 in step 1): every 2-character prefix starts a word of name/brand/category.
    foreach (['buri'=>[1,2],'bu ri'=>[1,2],'buzi'=>[1,2],'bugj'=>[1,2],'BUZI'=>[1,2],'nhoot'=>[3,4],'mishelin'=>[7]] as $q=>$expected) {
        [$total,$ids,$html,,$status]=$search($q);$r=$run($q);
        check($status===200 && $total===count($expected) && $ids===$expected && $r['ids']===$expected && $r['step']===2 && $r['queries']===3 && !str_contains($html,'Có phải bạn muốn tìm'),'Step 2 '.json_encode($q,JSON_UNESCAPED_UNICODE).' → '.implode(',',$expected).' (1 extra query, no suggestion line)');
    }
    // "nhớ xe": every word already appears in step 1 ("nhớ" in "Nhớt", "xe" in "Nhớt xe"), so step 2 is not needed.
    $r=$run('nhớ xe');
    check($search('nhớ xe')[1]===[3,4] && $r['ids']===[3,4] && $r['step']===1,'"nhớ xe" → Nhớt xe (found in step 1 by the word rule)');
    // Nothing found: the empty state, no error, no suggestion; 1-character keywords keep the old literal match only.
    foreach (['zzzz','xyz qwv'] as $q) {
        [$total,$ids,$html,,$status]=$search($q);$r=$run($q);
        check($status===200 && $total===0 && !$ids && str_contains($html,'Chưa có sản phẩm nào!') && !str_contains($html,'Có phải bạn muốn tìm') && $r['step']===2 && $r['queries']===3,'No match '.json_encode($q).': empty state after step 2, no suggestion');
    }
    $r=$run('q');
    check($search('q')[1]===[6] && $r['ids']===[6] && $r['step']===1 && $r['queries']===2 && $search('j')[0]===0,'1-character keyword: literal match only (as before), never step 2');
    // Wildcards, quotes and HTML stay literal, never match everything, and are escaped in the search box.
    foreach (['%'=>[8],'_'=>[8],'100%'=>[8],'%_'=>[],"'"=>[8],"o'neil"=>[8],'<script>'=>[],"%' OR 1=1 --"=>[],'\\'=>[],'!'=>[]] as $q=>$expected) {
        [$total,$ids,$html,$xp,$status]=$search($q);
        $box=$xp->query('//input[@id="navbar-search-q"]')->item(0)?->getAttribute('value');
        check($status===200 && $total===count($expected) && $ids===$expected && $box===$q && !str_contains($html,'value="<script>') && !str_contains($html,'Vui lòng kiểm tra'),'Literal '.json_encode($q).' → '.(implode(',',$expected)?:'0').', escaped in the search box');
    }
    // Combined with vehicle, category, price, stock; sort and pagination kept.
    $vision=['vehicle_brand'=>'1','vehicle_model'=>'1'];
    check($search('bugi',$vision)[1]===[1] && $search('bugi',$vision+['category'=>'1'])[1]===[1] && $search('bugi',$vision+['category'=>'2'])[0]===0,'Search + vehicle (+ category)');
    $r=$run('buri',$vision);
    check($search('buri',$vision)[1]===[1] && $r['ids']===[1] && $r['step']===2,'Step 2 also restricted by the vehicle');
    check($search('nhot',['stock'=>'in_stock'])[1]===[3] && $search('bugi',['max_price'=>'55000'])[1]===[1] && $search('nhot',['category'=>'1'])[0]===0 && $run('nhot',['category'=>'1'])['total']===0,'Search + stock, price, category (step 2 too)');
    $insert=$db->prepare("INSERT INTO san_pham (category_id,name,brand,price,stock) VALUES (1,?,'Torch',?,5)");
    for($n=1;$n<=13;$n++){$name='Bugi Torch '.$n;$price=1000*$n;$insert->bind_param('si',$name,$price);$insert->execute();}
    $insert->close();
    [$total,$ids,$html,$xp]=$search('buzi',['sort'=>'price_asc','page'=>'2']);
    $first=$search('buzi',['sort'=>'price_asc'])[3]->query('//a[contains(@class,"product-card-name-link") and starts-with(@href,"product-detail.php?id=")]')->item(0)?->getAttribute('href');
    $links=[];foreach($xp->query('//nav[@aria-label="Phân trang sản phẩm"]//a') as $a)$links[]=$a->getAttribute('href');
    check($total===15 && count($ids)===3 && $first==='product-detail.php?id=9' && $links && !array_filter($links,static fn($u)=>!str_contains($u,'q=buzi') || !str_contains($u,'sort=price_asc')),'Step 2 results keep sort and pagination (15 results, page 2 has 3)');
    // Logic stays in the Model; the views do not query the database.
    $noDb='/mysqli|->query\(|->prepare\(|\bSELECT\b|\$_(GET|POST)/';
    check(!preg_match($noDb,file_get_contents($root.'/scr/frontend/Views/storefront/products/index.php')) && !preg_match($noDb,file_get_contents($root.'/scr/frontend/includes/storefront/navbar.php'))
        && str_contains(file_get_contents($root.'/scr/backend/Models/StorefrontProduct.php'),'function searchCondition') && !str_contains(file_get_contents($root.'/scr/backend/Controllers/Storefront/ProductController.php'),'LIKE'),'Search logic in the Model only; views without DB access');
    echo "Completed $checks search checks. Live database untouched.\n";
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
