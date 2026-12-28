<?php
// CLI only. Copies PHP sources and table schemas; never writes to the live database.
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) {
    exit("Run: php tests/admin-vehicles.php --isolated [--browser]\n");
}
$browser = in_array('--browser', $argv, true);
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
    // Phase 47: every table, so the storefront menu and catalog filter can be checked for hidden models.
    $db->query('SET FOREIGN_KEY_CHECKS=0');
    foreach ($live->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetch_all() as [$table]) {
        $schema = $live->query('SHOW CREATE TABLE `' . $table . '`')->fetch_row()[1];
        $schema = preg_replace('/AUTO_INCREMENT=\d+/', 'AUTO_INCREMENT=1', $schema);
        $db->query($schema);
    }
    $db->query('SET FOREIGN_KEY_CHECKS=1');
    $db->query("INSERT INTO danh_muc (id,name) VALUES (1,'Test category'),(2,'Other')");
    $db->query("INSERT INTO nguoi_dung (id,fullname,email,password,role) VALUES (1,'Admin','admin@test.invalid','unused','admin'),(2,'Customer','customer@test.invalid','unused','customer')");
    mkdir($app, 0777, true);
    mkdir($app . '/assets/css', 0777, true);
    copy($root . '/scr/assets/css/style.css', $app . '/assets/css/style.css');
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        // Phase 47: --browser also needs the CSS / JS assets (Bootstrap, AdminLTE); shop photos are never copied.
        if (str_contains(str_replace('\\', '/', $file->getPathname()), '/assets/images/products/')) continue;
        if (!$browser && ($file->getExtension() !== 'php' || str_contains($file->getPathname(), 'adminlte'))) continue;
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
    $post('brands','Brand A','','','save','bad');check(!$rows('hang_xe'),'CSRF denied');
    foreach(['',str_repeat('a',101)] as $bad){$post('brands',$bad);check(!$rows('hang_xe'),'Name validation');}
    check($post('brands','Brand A')[0]===303,'Create PRG');$a=(int)$rows('hang_xe')[0]['id'];
    $post('brands','brand a');check(count($rows('hang_xe'))===1,'Brand duplicate collation');
    $post('brands','Brand B');$b=(int)$rows('hang_xe')[1]['id'];
    $post('brands','Brand A','',$b);check($rows('hang_xe')[1]['name']==='Brand B','Edit duplicate denied');
    $post('brands','Brand A','',$a);check(count($rows('hang_xe'))===2,'Unchanged name allowed');
    $post('models','Model',999999);check(!$rows('dong_xe'),'Parent existence');
    $post('models','Model',$a);$m=(int)$rows('dong_xe')[0]['id'];
    $post('models','model',$a);check(count($rows('dong_xe'))===1,'Duplicate model scoped');
    $post('models','Model',$b);$m2=(int)$rows('dong_xe')[1]['id'];check(count($rows('dong_xe'))===2,'Same name other brand allowed');
    $post('models','Model',$a,$m2);check((int)$rows('dong_xe')[1]['brand_id']===$b,'Changing parent duplicate rejected');
    // Phase 26: the "Đời xe" type is gone; models are the last vehicle level.
    check(request('admin/vehicles.php?type=years')[0]===404 && request('admin/vehicles.php?type=years&id=1')[0]===404,'Year page removed (404)');
    check($post('years','2020',$m)[0]===400 && $post('years','',$m,'1','delete')[0]===400,'Year writes rejected (400)');
    $html=request('admin/vehicles.php')[1];
    check(!str_contains($html,'type=years') && !str_contains($html,'Đời xe') && str_contains($html,'Hãng / Dòng xe') && str_contains($html,'type=models'),'Only brand/model tabs; sidebar "Hãng / Dòng xe"');
    $post('models','Model',999999,$m);check((int)$rows('dong_xe')[0]['brand_id']===$a,'Model edit to missing brand rejected');
    $post('models','Model X',$a,$m);check($rows('dong_xe')[0]['name']==='Model X','Edit model name');
    $post('models','Model',$b,$m);check((int)$rows('dong_xe')[0]['brand_id']===$a && $rows('dong_xe')[0]['name']==='Model X','Move to brand with same model name rejected');
    $post('models','Model',$a,$m);check($rows('dong_xe')[0]['name']==='Model','Rename back');
    $post('brands','<script>alert(1)</script>','',$b);
    $html=request('admin/vehicles.php?type=brands&q=script')[1];check(str_contains($html,'&lt;script&gt;')&&!str_contains($html,'<script>alert(1)</script>'),'Escape and search');
    check(request('admin/vehicles.php?type=models&id=999999')[0]===404,'Missing edit');
    check(request('admin/vehicles.php?type=unsafe')[0]===404,'Table allowlist');
    // Phase 59: Admin never deletes; "delete" is rejected server-side with a message pointing to "Ẩn".
    $post('brands','','',$a,'delete');check(count($rows('hang_xe'))===2 && str_contains(request('admin/vehicles.php?type=brands')[1],'Không được xóa hãng xe hoặc dòng xe. Hãy bấm &quot;Ẩn&quot; để không hiển thị ở trang bán hàng.'),'Brand delete rejected (phase 59): kept, message points to "Ẩn"');
    $db->query("INSERT INTO san_pham(id,category_id,name,price,stock) VALUES(1,1,'Fixture',10,1),(2,1,'Fixture 2',10,1)");
    $db->query("INSERT INTO xe_tuong_thich(product_id,vehicle_model_id) VALUES(1,$m),(2,$m)");
    $post('models','',$a,$m,'delete');$html=request('admin/vehicles.php?type=models')[1];
    check(count($rows('dong_xe'))===2 && count($db->query('SELECT id FROM xe_tuong_thich WHERE vehicle_model_id='.$m)->fetch_all())===2 && str_contains($html,'Không được xóa hãng xe hoặc dòng xe. Hãy bấm &quot;Ẩn&quot; để không hiển thị ở trang bán hàng.'),'Model in use: delete rejected (phase 59), links kept');
    check(!str_contains($html,'value="delete"') && !str_contains($html,'>Xóa</button>') && !str_contains($html,"confirm('Xóa bản ghi này?"),'No "Xóa" button or delete form in the list (phase 59)');
    // ---- Phase 47: hide / show a model.
    $hiddenOf=static fn($id)=>(int)$db->query('SELECT is_hidden FROM dong_xe WHERE id='.(int)$id)->fetch_row()[0];
    $links=static fn($model)=>$db->query('SELECT product_id FROM xe_tuong_thich WHERE vehicle_model_id='.(int)$model.' ORDER BY product_id')->fetch_all(MYSQLI_ASSOC);
    $op=static fn($operation,$id,$type='models',$csrf=null)=>request('admin/save-vehicle.php',['type'=>$type,'id'=>(string)$id,'operation'=>$operation,'csrf_token'=>$csrf??$token]);
    $dom=static function($html){$d=new DOMDocument();@$d->loadHTML('<?xml encoding="utf-8"?>'.$html);return new DOMXPath($d);};
    $rowButtons=static function($html,$id) use ($dom){$x=$dom($html);$pad=str_pad((string)$id,6,'0',STR_PAD_LEFT);$tr=$x->query('//tbody/tr[td[1][normalize-space()="DX'.$pad.'" or normalize-space()="HX'.$pad.'"]]')->item(0); // Mã column: DX000xxx (dòng xe) / HX000xxx (hãng xe), phase 61
        return $tr?['tr'=>$tr,'x'=>$x,'buttons'=>array_map(static fn($n)=>trim($n->textContent),iterator_to_array($x->query('.//td[last()]//a|.//td[last()]//button',$tr)))]:null;};
    $menu=static fn()=>request('pages/products.php')[1];
    // The other model gets a product too, so it shows as a link in the menu (models without products are dimmed text).
    $db->query("INSERT INTO xe_tuong_thich(product_id,vehicle_model_id) VALUES(2,$m2)");
    $linksBefore=$links($m);
    $page=$menu();check(str_contains($page,'vehicle_model='.$m.'"') && $hiddenOf($m)===0,'Visible model: in the storefront menu, is_hidden = 0');
    $r=$rowButtons(request('admin/vehicles.php?type=models')[1],$m);
    check($r && $r['buttons']===['Sửa','Ẩn'] && !str_contains($r['tr']->textContent,'Đang ẩn'),'Visible model row: buttons "Sửa", "Ẩn" in that order (no "Xóa"), no "Đang ẩn"');
    $hideForm=$r?$r['x']->query('.//form[.//button[normalize-space()="Ẩn"]]',$r['tr'])->item(0):null;
    check($hideForm && strtolower($hideForm->getAttribute('method'))==='post' && $hideForm->getAttribute('action')==='save-vehicle.php'
        && $r['x']->query('.//input[@name="csrf_token" and @value="'.$token.'"]',$hideForm)->length===1 && $r['x']->query('.//button[@name="operation" and @value="hide"]',$hideForm)->length===1
        && str_contains($r['x']->query('.//button',$hideForm)->item(0)->getAttribute('class'),'admin-btn-secondary'),'"Ẩn" is a POST form with the Admin CSRF token (admin-btn-secondary)');
    $op('hide',$m,'models','bad');check($hiddenOf($m)===0,'Hide without valid CSRF: rejected');
    request('test-session.php?id=2');check($op('hide',$m)[0]===403 && $hiddenOf($m)===0,'Customer hide: 403, unchanged');
    request('test-session.php?id=1');
    check($op('hide',$m)[0]===303 && $hiddenOf($m)===1 && $links($m)===$linksBefore,'Hide: is_hidden = 1, product links kept');
    $html=request('admin/vehicles.php?type=models')[1];check(str_contains($html,'Đã ẩn dòng xe &quot;Model&quot;.'),'Message "Đã ẩn dòng xe "Model"."');
    $r=$rowButtons($html,$m);$nameCell=$r?$r['x']->query('./td[2]',$r['tr'])->item(0):null;
    check($r && $r['buttons']===['Sửa','Hiện'] && $nameCell && $r['x']->query('.//span[contains(@class,"badge") and normalize-space()="Đang ẩn"]',$nameCell)->length===1
        && $r['x']->query('.//span[contains(@class,"text-body-secondary") and normalize-space()="Model"]',$nameCell)->length===1,'Hidden model row: "Đang ẩn" label, dimmed name, buttons "Sửa", "Hiện"');
    $page=$menu();check(!str_contains($page,'vehicle_model='.$m.'"') && str_contains($page,'vehicle_model='.$m2.'"'),'Hidden model gone from the storefront menu, other model kept');
    $filtered=request('pages/products.php?vehicle_brand='.$a.'&vehicle_model='.$m)[1];$missing=request('pages/products.php?vehicle_brand='.$a.'&vehicle_model=999999')[1];
    check(str_contains($filtered,'Dòng xe không thuộc hãng đã chọn.') && str_contains($missing,'Dòng xe không thuộc hãng đã chọn.') && !str_contains($filtered,'>Fixture<'),'Direct filter link to a hidden model: same as a missing model');
    $brandOnly=request('pages/products.php?vehicle_brand='.$a)[1];
    check(!str_contains($brandOnly,'Dòng xe không') && !str_contains($brandOnly,'>Fixture<'),'Brand filter counts visible models only');
    $all=request('pages/products.php')[1];[$detailStatus,$detail]=request('pages/product-detail.php?id=1');
    check(str_contains($all,'Fixture') && $detailStatus===200 && str_contains($detail,'Fixture'),'Products of a hidden model still show in the catalog and on their detail page');
    $form=request('admin/product-form.php?id=1')[1];$fx=$dom($form);
    $box=$fx->query('//input[@name="compatibility['.$a.'][]" and @value="'.$m.'"]')->item(0);
    check($box && $box->hasAttribute('checked') && str_contains(preg_replace('/\s+/u',' ',$box->parentNode->textContent),'Model (đang ẩn)'),'Admin product form: hidden model still listed and ticked, marked "(đang ẩn)"');
    $post('models','Model',$a,$m);check($hiddenOf($m)===1,'Editing a hidden model keeps it hidden');
    $op('archive',$m);check(str_contains(request('admin/vehicles.php?type=models')[1],'Thao tác không hợp lệ.'),'Unknown operation rejected');
    $op('show',999999);check(str_contains(request('admin/vehicles.php?type=models')[1],'Bản ghi không tồn tại.'),'Hide/show a missing model: "Bản ghi không tồn tại."');
    $op('show',$m,'models','bad');check($hiddenOf($m)===1,'Show without valid CSRF: rejected');
    $post('models','',$a,$m,'delete');check($hiddenOf($m)===1 && count($rows('dong_xe'))===2,'Hidden model: delete still rejected');
    check($op('show',$m)[0]===303 && $hiddenOf($m)===0 && $links($m)===$linksBefore,'Show: is_hidden = 0, links unchanged');
    $html=request('admin/vehicles.php?type=models')[1];$page=$menu();
    check(str_contains($html,'Đã hiện lại dòng xe &quot;Model&quot;.') && str_contains($page,'vehicle_model='.$m.'"') && !str_contains(request('pages/products.php?vehicle_brand='.$a.'&vehicle_model='.$m)[1],'Dòng xe không thuộc hãng đã chọn.'),'Message "Đã hiện lại dòng xe "Model"."; back in the menu and filter');
    // ---- Phase 59: hide / show a brand (hides all its models on the storefront; data and links kept).
    $brandHidden=static fn($id)=>(int)$db->query('SELECT is_hidden FROM hang_xe WHERE id='.(int)$id)->fetch_row()[0];
    $r=$rowButtons(request('admin/vehicles.php?type=brands')[1],$a);
    check($r && $r['buttons']===['Sửa','Ẩn'] && $brandHidden($a)===0,'Visible brand row: buttons "Sửa", "Ẩn" (no "Xóa"), is_hidden = 0');
    $op('hide',$a,'brands','bad');check($brandHidden($a)===0,'Brand hide without valid CSRF: rejected');
    request('test-session.php?id=2');check($op('hide',$a,'brands')[0]===403 && $brandHidden($a)===0,'Customer brand hide: 403, unchanged');
    request('test-session.php?id=1');
    check($op('hide',$a,'brands')[0]===303 && $brandHidden($a)===1 && $hiddenOf($m)===0 && $links($m)===$linksBefore && count($rows('dong_xe'))===2,'Brand hide: hang_xe.is_hidden = 1, models and product links untouched');
    $html=request('admin/vehicles.php?type=brands')[1];$r=$rowButtons($html,$a);$nameCell=$r?$r['x']->query('./td[2]',$r['tr'])->item(0):null;
    check(str_contains($html,'Đã ẩn hãng xe &quot;Brand A&quot;.') && $r && $r['buttons']===['Sửa','Hiện'] && $nameCell && $r['x']->query('.//span[contains(@class,"badge") and normalize-space()="Đang ẩn"]',$nameCell)->length===1,'Hidden brand: message "Đã ẩn hãng xe", "Đang ẩn" label, buttons "Sửa", "Hiện"');
    $r=$rowButtons(request('admin/vehicles.php?type=models')[1],$m);
    check($r && $r['x']->query('./td[3]//span[contains(@class,"badge") and normalize-space()="Hãng đang ẩn"]',$r['tr'])->length===1,'Models list: a model of a hidden brand is marked "Hãng đang ẩn"');
    $page=$menu();check(!str_contains($page,'vehicle_model='.$m.'"') && !str_contains($page,'vehicle_brand='.$a.'"') && str_contains($page,'vehicle_model='.$m2.'"'),'Hidden brand and its models gone from the storefront menu, other brand kept');
    check(str_contains(request('pages/products.php?vehicle_brand='.$a)[1],'Hãng xe không tồn tại.') && str_contains(request('pages/products.php?vehicle_brand='.$a.'&vehicle_model='.$m)[1],'Hãng xe không tồn tại.'),'Direct filter link to a hidden brand (with or without model): same as a missing brand');
    [$detailStatus,$detail]=request('pages/product-detail.php?id=1');check($detailStatus===200 && str_contains($detail,'Fixture'),'Products of a hidden brand still have their detail page');
    $fx=$dom(request('admin/product-form.php?id=1')[1]);$box=$fx->query('//input[@name="compatibility['.$a.'][]" and @value="'.$m.'"]')->item(0);
    $summary=$box?$fx->query('ancestor::details/summary',$box)->item(0):null;
    check($box && $box->hasAttribute('checked') && $summary && str_contains($summary->textContent,'(đang ẩn)'),'Admin product form: hidden brand still listed, its model ticked, brand marked "(đang ẩn)"');
    $post('brands','Brand A','',$a);check($brandHidden($a)===1,'Editing a hidden brand keeps it hidden');
    $op('show',999999,'brands');check(str_contains(request('admin/vehicles.php?type=brands')[1],'Bản ghi không tồn tại.'),'Hide/show a missing brand: "Bản ghi không tồn tại."');
    check($op('show',$a,'brands')[0]===303 && $brandHidden($a)===0 && str_contains(request('admin/vehicles.php?type=brands')[1],'Đã hiện lại hãng xe &quot;Brand A&quot;.') && str_contains($menu(),'vehicle_model='.$m.'"'),'Brand show: is_hidden = 0, message "Đã hiện lại hãng xe", back in the menu');
    $restrict=false;try{$db->query("DELETE FROM dong_xe WHERE id=$m");}catch(mysqli_sql_exception $e){$restrict=$e->getCode()===1451;}
    check($restrict,'Compatibility FK RESTRICT prevents model deletion');
    $before=$rows('dong_xe');$post('models','Model Z',$a,$m,'save','bad');check($rows('dong_xe')===$before,'Edit CSRF');
    $post('models','',$a,$m,'delete','bad');check($rows('dong_xe')===$before,'Delete CSRF');
    $db->query('DELETE FROM san_pham WHERE id=2');
    check((int)$db->query('SELECT COUNT(*) FROM xe_tuong_thich')->fetch_row()[0]===1,'Deleting a product cascades its compatibility');
    $db->query('DELETE FROM xe_tuong_thich');
    $op('hide',$m);$post('models','',$a,$m,'delete');check(count($rows('dong_xe'))===2 && $hiddenOf($m)===1,'Unused hidden model: delete rejected, still there (phase 59)');
    $post('brands','','',$b,'delete');check(count($rows('hang_xe'))===2,'Brand delete rejected even with no products (phase 59)');
    $op('show',$m);
    for($i=0;$i<11;$i++)$post('brands','Page '.$i);
    $html=request('admin/vehicles.php?type=brands&q=Page&page=99')[1];
    $dom=new DOMDocument();@$dom->loadHTML($html);$xp=new DOMXPath($dom);
    check($xp->query('//tbody/tr')->length===1 && str_contains($html,'q=Page'),'Pagination clamped and keyword kept');
    $html=request('admin/vehicles.php?type=models&parent='.$b)[1];check(str_contains($html,'Model'),'Parent filter');
    if ($browser) {
        // Phase 47 browser fixture: one hidden and one visible model, both linked to product 1.
        $post('brands','Honda Thử');$hb=(int)$db->query("SELECT id FROM hang_xe WHERE name='Honda Thử'")->fetch_row()[0];
        $post('models','Vision Thử',$hb);$vh=(int)$db->query("SELECT id FROM dong_xe WHERE name='Vision Thử'")->fetch_row()[0];
        $post('models','Wave Thử',$hb);$vv=(int)$db->query("SELECT id FROM dong_xe WHERE name='Wave Thử'")->fetch_row()[0];
        $db->query("INSERT INTO xe_tuong_thich(product_id,vehicle_model_id) VALUES(1,$vh),(1,$vv)");
        // Real products always have a photo; the fixture gets one too (an existing PNG, copied into the temporary copy only).
        copy($root . '/scr/assets/images/favicon/favicon-32.png', $app . '/assets/images/products/p47-anh-thu.png');
        $db->query("UPDATE san_pham SET image='p47-anh-thu.png'");
        $op('hide',$vh);$before=$db->query('SELECT product_id,vehicle_model_id FROM xe_tuong_thich ORDER BY product_id,vehicle_model_id')->fetch_all();
        check($hiddenOf($vh)===1 && $hiddenOf($vv)===0,'Browser fixture: "Vision Thử" hidden, "Wave Thử" visible');
        // Browser sign-in fixture (temporary copy only); the empty icon stops Edge asking for /favicon.ico outside the app.
        file_put_contents($app . '/p47-session.php', '<?php session_start(); $_SESSION["user"] = ["id" => (int) $_GET["id"]]; ?><!doctype html><html lang="vi"><head><meta charset="utf-8"><link rel="icon" href="data:,"><title>Đăng nhập thử</title></head><body></body></html>');
        putenv('MOTOPARTS_UI_BASE_URL=http://127.0.0.1:' . $port . '/' . $project . '/scr/');
        putenv('MOTOPARTS_P47_HIDDEN=' . $vh); putenv('MOTOPARTS_P47_VISIBLE=' . $vv); putenv('MOTOPARTS_P47_PRODUCT=1');
        passthru('node ' . escapeshellarg($root . '/tests/admin-vehicles-browser.mjs'), $exit);
        check($exit === 0, 'Browser checks (hide / show)');
        check($hiddenOf($vh)===1 && $hiddenOf($vv)===0 && $db->query('SELECT product_id,vehicle_model_id FROM xe_tuong_thich ORDER BY product_id,vehicle_model_id')->fetch_all()===$before,
            'After the browser run: "Wave Thử" hidden then shown again, links unchanged');
    }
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
