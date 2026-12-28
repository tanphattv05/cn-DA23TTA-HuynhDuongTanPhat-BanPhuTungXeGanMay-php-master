<?php
if (PHP_SAPI !== 'cli' || !isset($app, $db, $root)) exit("Run isolated harness.\n");
$productMvcStart = $checks;
$paths = ['backend/Models/Product.php','backend/Controllers/Admin/ProductController.php','frontend/Views/admin/products/index.php','frontend/Views/admin/products/form.php'];
foreach ($paths as $path) check(request($path)[0] === 403, 'Product MVC internal URL denied to admin: '.$path);
$adminCookie = $cookie;
$cookie = $temp . '/anonymous-product-mvc.txt';
foreach ($paths as $path) check(request($path)[0] === 403, 'Product MVC internal URL denied anonymously: '.$path);
foreach (['products.php','product-form.php','save-product.php'] as $entry) {
    check(request('admin/'.$entry)[0] === 302, 'Legacy product URL still requires login: '.$entry);
}
$cookie = $adminCookie;
foreach (['index','form'] as $template) {
    $source = file_get_contents($app.'/frontend/Views/admin/products/'.$template.'.php');
    check(!preg_match('/\b(SELECT|INSERT|UPDATE|DELETE|mysqli)\b|\$_POST/', $source), 'Product view has no SQL/POST: '.$template);
}
$model = file_get_contents($app.'/backend/Models/Product.php');
check(!preg_match('/\$_(GET|POST|SESSION|FILES)|header\s*\(/', $model), 'Product model has no request/session/upload behavior');
$controller = file_get_contents($app.'/backend/Controllers/Admin/ProductController.php');
check(!preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b/', $controller), 'Product controller contains no SQL');
$form = request('admin/product-form.php?id=1')[1];
check(str_contains($form,'<script src="assets/product-form.js"></script>') && str_contains($form,'id="image-preview"'), 'Preview script and target stay at legacy URL');
if (!is_dir($app.'/admin/assets')) mkdir($app.'/admin/assets',0777,true);
copy($root.'/scr/admin/assets/product-form.js',$app.'/admin/assets/product-form.js');
[$status,$script] = request('admin/assets/product-form.js');
check($status === 200 && $script === file_get_contents($root.'/scr/admin/assets/product-form.js'), 'JavaScript URL serves original preview script');
$image = $db->query('SELECT image FROM san_pham WHERE id=1')->fetch_row()[0];
$expectedImage = '/'.$project.'/scr/assets/images/products/'.rawurlencode(basename($image));
check(str_contains($form, 'src="'.$expectedImage.'"'), 'Admin image stays under scr/assets/images/products');
$imageProductName = $db->query('SELECT name FROM san_pham WHERE id=1')->fetch_row()[0];
$storefront = request('pages/products.php?' . http_build_query(['q'=>$imageProductName]))[1];
check(str_contains($storefront,'../assets/images/products/'.$image), 'Storefront points to same image directory');
[$status,$bytes] = request('assets/images/products/'.rawurlencode($image));
check($status === 200 && $bytes === file_get_contents($app.'/assets/images/products/'.$image), 'Product image URL returns uploaded bytes');
$data = ['csrf_token'=>$token,'id'=>'','name'=>'MVC no image','category_id'=>'1','price'=>'42.500','stock'=>'2','brand'=>'MVC','description'=>''];
[$status,,$headers] = request('admin/save-product.php',$data);
$new = $db->query("SELECT id,image,name FROM san_pham WHERE name='MVC no image'")->fetch_assoc();
check($status === 303 && str_contains($headers,'/scr/admin/products.php') && $new && $new['image'] === '', 'MVC create without image succeeds');
$data['id'] = (string)$new['id'];
$data['name'] = 'MVC no image edited';
request('admin/save-product.php',$data);
check($db->query('SELECT name FROM san_pham WHERE id='.(int)$new['id'])->fetch_row()[0] === $data['name'], 'MVC edit without image succeeds');
// Phase 61: the list shows an SP code column and the search box finds a product by its SP code.
$spCode = 'SP'.str_pad((string)$new['id'],6,'0',STR_PAD_LEFT);
$list = request('admin/products.php')[1];
check(str_contains($list,'<th>Mã</th><th>Ảnh</th>') && str_contains($list,'Mã sản phẩm (VD: SP000012), tên hoặc thương hiệu'), 'Product list has a Mã column and the search label mentions the SP code');
foreach ([$spCode, 'sp'.$new['id'], 'SP '.$new['id']] as $typed) {
    $found = request('admin/products.php?q='.urlencode($typed))[1];
    check(str_contains($found,'<td>'.$spCode.'</td>') && str_contains($found,'MVC no image edited') && substr_count($found,'<td>SP') === 1, 'Product code search finds exactly that product: '.$typed);
}
$none = request('admin/products.php?q=SP999999')[1];
check(substr_count($none,'<td>SP') === 0 && str_contains($none,'<td colspan="8">Không tìm thấy sản phẩm.</td>'), 'Unknown SP code finds nothing');
$before = $db->query('SELECT * FROM san_pham WHERE id=1')->fetch_assoc();
$beforeFiles = glob($app.'/assets/images/products/*');
$data['id']='1';
$db->query("CREATE TRIGGER mvc_update_failure BEFORE UPDATE ON san_pham FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='private fixture error'");
try {
    request('admin/save-product.php',$data+['image'=>new CURLFile($png,'image/png','image.png')]);
    check($before === $db->query('SELECT * FROM san_pham WHERE id=1')->fetch_assoc(), 'Failed MVC update rolls back product');
    check($beforeFiles === glob($app.'/assets/images/products/*'), 'Failed MVC update cleans only newly uploaded image');
    check(is_file($app.'/assets/images/products/'.$before['image']), 'Failed MVC update retains previous image');
    $html=request('admin/product-form.php?id=1')[1];
    check(str_contains($html,'Không thể lưu sản phẩm') && !str_contains($html,'private fixture error'), 'MVC update DB error remains private');
} finally {
    $db->query('DROP TRIGGER mvc_update_failure');
}
foreach (['products.php','product-form.php','product-form.php?id=1'] as $entry) {
    check(substr_count(request('admin/'.$entry)[1],'class="nav-link active"') === 1, 'Product MVC sidebar active: '.$entry);
}
check(!preg_match('/(?:require|include)[^;]*(?:tests|docs)/',file_get_contents($app.'/backend/Controllers/Admin/ProductController.php')), 'Product runtime does not depend on repository tests/docs');
echo 'Product MVC checks completed: '.($checks-$productMvcStart).PHP_EOL;
