<?php
if (PHP_SAPI !== 'cli' || !isset($app, $db, $testName) || !preg_match('/\Amotoparts_test_[a-f0-9]+\z/', $testName)) exit("Run isolated harness.\n");
$cartStart = $checks;
check($db->query('SELECT DATABASE()')->fetch_row()[0] === $testName, 'Cart fixtures use isolated DB');
$db->query("INSERT INTO danh_muc(name) VALUES ('Cart test')");
$cartCategory = $db->insert_id;
$stmt = $db->prepare('INSERT INTO san_pham(category_id,name,price,stock,image) VALUES (?, ?, ?, ?, ?)');
$cartIds = [];
foreach ([['Cart <script>X</script>', '123.45', 5], ['Other cart item','10.00',9], ['Empty stock','9.00',0]] as [$name,$price,$stock]) {
    $filename = 'cart-test.png';
    $stmt->bind_param('issis', $cartCategory, $name, $price, $stock, $filename);
    $stmt->execute();
    $cartIds[] = $db->insert_id;
}
[$cartA,$cartB,$cartZero] = $cartIds;
copy($png, $app . '/assets/images/products/cart-test.png');
file_put_contents($app . '/cart-state.php', '<?php session_start(); if (isset($_GET["reset"])) { $_SESSION=["cart"=>[], "csrf_token"=>"admin-marker"]; if (isset($_GET["customer"])) { $_SESSION["user"]=["id"=>2]; $_SESSION["cart_owner"]=2; } if (isset($_GET["guestcart"])) { $_SESSION["cart"]=[(int)$_GET["guestcart"]=>2]; } } if (isset($_GET["role"])) { $_SESSION["user"]=["id"=>1,"fullname"=>"Test admin","role"=>"admin"]; } echo json_encode(["cart"=>$_SESSION["cart"]??[], "has_cart"=>isset($_SESSION["cart"]), "user"=>isset($_SESSION["user"]), "admin_token"=>$_SESSION["csrf_token"]??null, "cart_token"=>$_SESSION["cart_csrf_token"]??null, "old"=>isset($_SESSION["checkout_old"]), "items"=>$_SESSION["checkout_items"]??null, "source"=>$_SESSION["checkout_source"]??null]);');
function cart_state(): array { return json_decode(request('cart-state.php')[1], true); }
function cart_token(int $id): string {
    return customer_test_dom(request('pages/product-detail.php?id=' . $id)[1])->query('//input[@name="csrf_token"]')->item(0)->getAttribute('value');
}
$cartOriginalCookie = $cookie;
$cookie = $temp . '/cart-tests-cookie.txt';
// Guests may browse but every cart page/action requires a signed-in customer.
request('cart-state.php?reset=1');
$guestToken = cart_token($cartA);
foreach (['add_cart.php'=>['product_id'=>$cartA,'quantity'=>2], 'update_cart.php'=>['quantities['.$cartA.']'=>1], 'remove_cart.php'=>['id'=>$cartA]] as $endpoint=>$payload) {
    [$status, , $headers] = request('actions/'.$endpoint, $payload + ['csrf_token'=>$guestToken]);
    check($status === 302 && preg_match('~Location: [^\r\n]*/pages/login\.php~i', $headers) && cart_state()['cart'] === [], 'Guest cart action redirected to login: '.$endpoint);
}
// Phase 34: "Mua ngay" (action=buy_now) from a guest is handled like "Thêm vào giỏ hàng".
[$status, , $headers] = request('actions/add_cart.php', ['product_id'=>$cartA,'quantity'=>2,'action'=>'buy_now','csrf_token'=>$guestToken]);
check($status === 302 && preg_match('~Location: [^\r\n]*/pages/login\.php~i', $headers) && cart_state()['cart'] === [], 'Guest "Mua ngay" redirected to login like add to cart');
foreach (['pages/cart.php','pages/checkout.php'] as $path) {
    [$status, , $headers] = request($path);
    check($status === 302 && preg_match('~Location: [^\r\n]*/pages/login\.php~i', $headers), 'Guest redirected to login: '.$path);
}
request('cart-state.php?reset=1&customer=1');
$cartToken = cart_token($cartA);
check(strlen($cartToken) === 64 && cart_state()['admin_token'] === 'admin-marker', 'Random cart token leaves Admin token unchanged');
$add = ['product_id'=>$cartA,'quantity'=>2,'csrf_token'=>$cartToken];
[$status, , $headers] = request('actions/add_cart.php', $add + ['price'=>'0','stock'=>'9999','return_to'=>'https://example.com']);
check($status === 303 && str_contains($headers,'Location: ../pages/cart.php') && cart_state()['cart'] == [$cartA=>2], 'Customer add uses fixed PRG and ignores forged price/stock/redirect');
$html = request('pages/cart.php')[1];
check(str_contains($html,'Đã thêm sản phẩm vào giỏ hàng.') && !str_contains(request('pages/cart.php')[1],'Đã thêm sản phẩm vào giỏ hàng.'), 'Success flash shown exactly once');
check(cart_state()['cart'] == [$cartA=>2], 'Refreshing GET does not repeat add');
request('actions/add_cart.php', $add);
check(cart_state()['cart'] == [$cartA=>4], 'Repeated add accumulates');
request('actions/add_cart.php', $add);
check(cart_state()['cart'] == [$cartA=>5] && str_contains(request('pages/cart.php')[1],'Số lượng vượt tồn kho'), 'Add caps combined quantity at stock with notice');
foreach (['0','-1','abc','1.5','2147483648','1 OR 1=1'] as $bad) {
    $before = cart_state()['cart'];
    request('actions/add_cart.php', array_replace($add,['product_id'=>$bad]));
    check(cart_state()['cart'] === $before, 'Invalid add ID leaves cart: ' . $bad);
    request('actions/add_cart.php', array_replace($add,['quantity'=>$bad]));
    check(cart_state()['cart'] === $before, 'Invalid add quantity leaves cart: ' . $bad);
}
foreach ([$cartZero,2147483647] as $bad) {
    $before = cart_state()['cart'];
    request('actions/add_cart.php', array_replace($add,['product_id'=>$bad]));
    check(cart_state()['cart'] === $before && str_contains(request('pages/cart.php')[1],$bad===$cartZero?'đã hết hàng':'không còn tồn tại'), 'Out-of-stock/missing add reports failure');
}
request('actions/add_cart.php', array_replace($add,['product_id'=>$cartB,'quantity'=>3]));
$before = cart_state()['cart'];
foreach (['add_cart.php'=>['product_id'=>$cartA,'quantity'=>1], 'update_cart.php'=>['quantities['.$cartA.']'=>1], 'remove_cart.php'=>['id'=>$cartA]] as $endpoint=>$payload) {
    foreach ([[],['csrf_token'=>'bad'],['csrf_token[]'=>'array']] as $csrf) {
        check(request('actions/'.$endpoint,$payload+$csrf)[0]===303 && cart_state()['cart']===$before, 'Missing/wrong/array CSRF denied: '.$endpoint);
    }
    check(request('actions/'.$endpoint.'?id='.$cartA)[0]===303 && cart_state()['cart']===$before, 'GET action cannot modify cart: '.$endpoint);
}
check(str_contains(request('pages/cart.php')[1], 'Phiên gửi biểu mẫu không hợp lệ'), 'CSRF rejection has clear flash');
$update = ['csrf_token'=>$cartToken,'quantities['.$cartA.']'=>2,'quantities['.$cartB.']'=>4];
request('actions/update_cart.php',$update);
check(cart_state()['cart']==[$cartA=>2,$cartB=>4], 'Valid bulk update');
foreach (['-1','10','1.5','bad'] as $bad) {
    $before = cart_state()['cart'];
    request('actions/update_cart.php',array_replace($update,['quantities['.$cartA.']'=>1,'quantities['.$cartB.']'=>$bad]));
    check(cart_state()['cart']===$before, 'Invalid bulk update is atomic: '.$bad);
}
foreach ([['quantities'=>'wrong'], ['quantities['.$cartZero.']'=>1], ['quantities[abc]'=>1], ['quantities['.$cartA.'][]'=>1]] as $bad) {
    $before = cart_state()['cart'];
    request('actions/update_cart.php',$bad+['csrf_token'=>$cartToken]);
    check(cart_state()['cart']===$before, 'Invalid update shape/membership rejected');
}
$html = request('pages/cart.php')[1];
$dom = customer_test_dom($html);
check($dom->query('//form//form')->length===0 && $dom->query('//input[@data-cart-quantity and not(@form)]')->length===2 && !str_contains($html,'Cập nhật giỏ hàng'), 'Cart forms do not nest; quantity boxes save themselves (no "Cập nhật giỏ hàng" button, phase 62.2)');
check($dom->query('//form[contains(@action,"remove_cart.php") and @method="post"]')->length===2 && !str_contains($html,'remove_cart.php?id='), 'Remove controls are POST forms');
check(str_contains($html,'Cart &lt;script&gt;X&lt;/script&gt;') && !str_contains($html,'<script>X</script>'), 'Cart name escaped');
check(trim($dom->query('//nav//span[contains(@class,"badge")]')->item(0)->textContent)==='6', 'Navbar counts total quantity');
check(request('assets/images/products/cart-test.png')[0]===200 && str_contains($html,'../assets/images/products/cart-test.png'), 'Cart image works');
check(str_contains($html,'action="../actions/cart-checkout.php"') && str_contains($html,'href="products.php"'), 'Cart checkout form (phase 62) and continue link retained');
request('actions/remove_cart.php',['id'=>'bad','csrf_token'=>$cartToken]);
check(cart_state()['cart']==[$cartA=>2,$cartB=>4], 'Invalid removal cannot damage cart');
request('actions/remove_cart.php',['id'=>$cartA,'csrf_token'=>$cartToken]);
check(cart_state()['cart']==[$cartB=>4], 'Remove affects selected item only');
request('actions/update_cart.php',['quantities['.$cartB.']'=>0,'csrf_token'=>$cartToken]);
check(cart_state()['cart']===[] && str_contains(request('pages/cart.php')[1],'Giỏ hàng của bạn đang trống.'), 'Zero quantity retains existing remove convention');
check(request('pages/checkout.php')[0]===303, 'Empty cart checkout redirects');
request('actions/add_cart.php',$add);
$db->query('UPDATE san_pham SET price=250.00,stock=1 WHERE id='.$cartA);
$html = request('pages/cart.php')[1];
check(cart_state()['cart']==[$cartA=>1] && str_contains($html,'250') && str_contains($html,'được điều chỉnh'), 'Cart refresh uses current DB price and clamps reduced stock');
check(!str_contains(request('pages/cart.php')[1],'được điều chỉnh'), 'Stock correction notice appears once');
request('actions/add_cart.php',array_replace($add,['product_id'=>$cartB,'quantity'=>2]));
$db->query('DELETE FROM san_pham WHERE id='.$cartB);
$html = request('pages/cart.php')[1];
check(cart_state()['cart']==[$cartA=>1] && str_contains($html,'được điều chỉnh'), 'Deleted product removed safely with notice');
$db->query('UPDATE san_pham SET stock=0 WHERE id='.$cartA);
request('pages/cart.php');
check(cart_state()['cart']===[], 'Zero-stock product removed during display');
$db->query('UPDATE san_pham SET stock=5 WHERE id='.$cartA);
request('actions/add_cart.php',$add);
$before = cart_state()['cart'];
$db->query('RENAME TABLE san_pham TO cart_products_unavailable');
try {
    [$status,$html]=request('pages/cart.php');
    check($status===503 && str_contains($html,'Không thể tải dữ liệu giỏ hàng') && str_contains($html,'navbar') && !str_contains($html,$testName), 'Cart DB failure gives safe layout 503');
    check(cart_state()['cart']===$before, 'DB read failure does not discard cart');
    request('actions/add_cart.php',$add);
    check(cart_state()['cart']===$before, 'DB mutation failure does not modify session');
} finally { $db->query('RENAME TABLE cart_products_unavailable TO san_pham'); }
check(str_contains(request('pages/cart.php')[1],'Không thể tải dữ liệu giỏ hàng'), 'DB error flash available after recovery');
// Actual login/logout against fixture accounts, without changing live users.
$hash = password_hash('Cart-test-secret', PASSWORD_DEFAULT);
$stmt=$db->prepare('UPDATE nguoi_dung SET password=? WHERE id=2');
$stmt->bind_param('s',$hash); $stmt->execute();
$email=$db->query('SELECT email FROM nguoi_dung WHERE id=2')->fetch_row()[0];
$cartLogin=static function() use ($email): void {
    $authHtml=request('pages/login.php')[1];
    $authToken=customer_test_dom($authHtml)->query('//input[@name="csrf_token"]')->item(0)->getAttribute('value');
    request('actions/login.php',['email'=>$email,'password'=>'Cart-test-secret','csrf_token'=>$authToken]);
};
// A leftover anonymous cart (e.g. from before login was required) must not leak into the account.
request('cart-state.php?reset=1&guestcart='.$cartA);
check(!cart_state()['user'] && cart_state()['cart']==[$cartA=>2], 'Fixture anonymous session holds leftover cart');
$cartLogin();
$state=cart_state();
check($state['user'] && $state['cart']===[] && $state['cart_token']===null, 'Actual login starts a fresh customer cart and token');
$cartToken=cart_token($cartA);
$add=['product_id'=>$cartA,'quantity'=>1,'csrf_token'=>$cartToken];
request('actions/add_cart.php',$add);
check(cart_state()['cart']==[$cartA=>1], 'Logged-in customer can add');
request('actions/add_cart.php',array_replace($add,['quantity'=>2]));
check(cart_state()['cart']==[$cartA=>3], 'Logged-in customer cart accumulates');
// Phase 34 / 62: "Mua ngay" shares the add-to-cart form (same quantity and CSRF, action=buy_now). Since phase 62 it
// does NOT touch the cart: it checks the stock of that product alone, replaces the checkout list
// ($_SESSION['checkout_items'], source 'buy_now') with this one product and goes to checkout. No order before "Đặt hàng".
$db->query("INSERT INTO san_pham(category_id,name,price,stock,image) VALUES ($cartCategory,'Direct purchase item','20.00',4,'cart-test.png')");
$buyId=(int)$db->insert_id;
$db->query("INSERT INTO san_pham(category_id,name,price,stock,image) VALUES ($cartCategory,'Second direct item','35.00',6,'cart-test.png')");
$buyId2=(int)$db->insert_id;
$detailDom=customer_test_dom(request('pages/product-detail.php?id='.$buyId)[1]);
$buyButtons=[];foreach($detailDom->query('//form[contains(@action,"add_cart.php") and @method="post"]//button[@type="submit"]') as $button)$buyButtons[]=[$button->getAttribute('name'),$button->getAttribute('value'),trim(preg_replace('/\s+/u',' ',$button->textContent))];
check($buyButtons===[['action','add_to_cart','Thêm vào giỏ hàng'],['action','buy_now','Mua ngay']] && $detailDom->query('//form[contains(@action,"add_cart.php")]')->length===1
    && $detailDom->query('//form[contains(@action,"add_cart.php")]//input[@name="quantity"]')->length===1 && $detailDom->query('//form[contains(@action,"add_cart.php")]//input[@name="csrf_token"]')->length===1,'Detail: one form; quantity and CSRF shared by "Thêm vào giỏ hàng" then "Mua ngay"');
// Phase 42.1: the "← Quay lại sản phẩm" link under the buttons was removed; no way back to products.php in the purchase block.
check($detailDom->query('//a[contains(@class,"back-link")]')->length===0 && !str_contains($detailDom->document->saveHTML(),'Quay lại sản phẩm')
    && $detailDom->query('//div[contains(@class,"product-copy")]//a[@href="products.php"]')->length===0,'Detail: no "Quay lại sản phẩm" link and no link to products.php in the purchase block');
$buy=['product_id'=>$buyId,'quantity'=>2,'csrf_token'=>$cartToken,'action'=>'buy_now'];
$buyOrders=(int)$db->query('SELECT COUNT(*) FROM don_hang')->fetch_row()[0];
$cartBefore=cart_state()['cart'];
[$status, , $headers]=request('actions/add_cart.php',$buy);
$state=cart_state();
check($status===303 && preg_match('~Location: \.\./pages/checkout\.php\r?\n~',$headers) && $state['cart']==$cartBefore && $state['items']==[$buyId=>2] && $state['source']==='buy_now',
    'Buy now: the cart is unchanged; the checkout list is only this product (quantity 2), redirect to checkout');
[$status,$html]=request('pages/checkout.php');
check($status===200 && str_contains($html,'Direct purchase item') && str_contains($html,'Số lượng: 2') && !str_contains($html,'Cart &lt;script&gt;X&lt;/script&gt;')
    && (int)$db->query('SELECT COUNT(*) FROM don_hang')->fetch_row()[0]===$buyOrders && (int)$db->query('SELECT stock FROM san_pham WHERE id='.$buyId)->fetch_row()[0]===4,
    'Buy now checkout shows only that product (not the cart), creates no order and does not touch stock');
check(str_contains($html,'href="product-detail.php?id='.$buyId.'" class="btn btn-outline-dark"') && str_contains($html,'Quay lại sản phẩm') && !str_contains($html,'Quay lại giỏ hàng'),
    'Buy now checkout: "Quay lại sản phẩm" goes back to that product page (integer ID)');
// The bug from the video: "Mua ngay" A, leave the checkout page, "Mua ngay" B -> the checkout shows only B.
request('pages/products.php');
[$status, , $headers]=request('actions/add_cart.php',array_replace($buy,['product_id'=>$buyId2,'quantity'=>1]));
$html=request('pages/checkout.php')[1]; $state=cart_state();
check($status===303 && str_contains($html,'Second direct item') && !str_contains($html,'Direct purchase item') && $state['items']==[$buyId2=>1] && $state['cart']==$cartBefore
    && !isset($state['cart'][$buyId]) && !isset($state['cart'][$buyId2]),'Buy now A, leave, buy now B: checkout shows ONLY B; the cart has neither A nor B');
// The stock check counts only the quantity asked, not what is already in the cart.
check(request('actions/add_cart.php',['product_id'=>$buyId,'quantity'=>1,'csrf_token'=>$cartToken,'action'=>'add_to_cart'])[2]!=='' && cart_state()['cart']==$cartBefore+[$buyId=>1] && str_contains(request('pages/cart.php')[1],'Đã thêm sản phẩm vào giỏ hàng.'),'action=add_to_cart keeps the old add-to-cart behaviour');
[$status, , $headers]=request('actions/add_cart.php',array_replace($buy,['quantity'=>4]));
check($status===303 && str_contains($headers,'checkout.php') && cart_state()['items']==[$buyId=>4] && cart_state()['cart']==$cartBefore+[$buyId=>1],'Buy now of the whole stock (4) is allowed although the cart already has 1 of it');
// Failures go back to the product page with the message (once); the cart and the checkout list are unchanged.
foreach ([[['quantity'=>5],$buyId,'Số lượng vượt tồn kho: chỉ còn 4 sản phẩm.'],[['quantity'=>'0'],$buyId,'Mã sản phẩm hoặc số lượng không hợp lệ.'],
    [['quantity'=>'-1'],$buyId,'Mã sản phẩm hoặc số lượng không hợp lệ.'],[['quantity'=>'abc'],$buyId,'Mã sản phẩm hoặc số lượng không hợp lệ.'],[['quantity'=>'1.5'],$buyId,'Mã sản phẩm hoặc số lượng không hợp lệ.'],
    [['product_id'=>2147483647],2147483647,'Sản phẩm không còn tồn tại.'],[['product_id'=>$cartZero],$cartZero,'Sản phẩm đã hết hàng.']] as [$change,$pageId,$message]) {
    $before=cart_state();
    [$status, , $headers]=request('actions/add_cart.php',array_replace($buy,$change));
    $first=request('pages/product-detail.php?id='.$pageId)[1];
    check($status===303 && preg_match('~Location: \.\./pages/product-detail\.php\?id='.$pageId.'\r?\n~',$headers) && !str_contains($headers,'checkout.php') && cart_state()['cart']===$before['cart'] && cart_state()['items']===$before['items']
        && str_contains($first,'role="alert">'.$message.'</div>') && !str_contains(request('pages/product-detail.php?id='.$pageId)[1],$message),'Buy now refused, back to the product page with the message once: '.json_encode($change));
}
$before=cart_state();
[$status, , $headers]=request('actions/add_cart.php',array_replace($buy,['product_id'=>'abc']));
check($status===303 && str_contains($headers,'Location: ../pages/cart.php') && cart_state()['cart']===$before['cart'] && cart_state()['items']===$before['items'] && str_contains(request('pages/cart.php')[1],'Mã sản phẩm hoặc số lượng không hợp lệ.'),'Buy now without a valid product ID: cart page message, like add to cart');
foreach ([[],['csrf_token'=>'bad'],['csrf_token[]'=>'array']] as $csrf) {
    $payload=array_replace($buy,['product_id'=>$buyId2]); unset($payload['csrf_token']);
    [$status, , $headers]=request('actions/add_cart.php',$payload+$csrf);
    check($status===303 && str_contains($headers,'Location: ../pages/cart.php') && cart_state()['cart']===$before['cart'] && cart_state()['items']===$before['items'],'Buy now with missing/wrong CSRF refused like add to cart: '.json_encode($csrf));
}
check(str_contains(request('pages/cart.php')[1],'Phiên gửi biểu mẫu không hợp lệ'),'Buy now CSRF refusal shows the add-to-cart message');
// Stock lowered after "Mua ngay": the checkout list is reconciled like the cart, back to the product page with a message.
request('actions/add_cart.php',array_replace($buy,['product_id'=>$buyId2,'quantity'=>3]));
$db->query('UPDATE san_pham SET stock=2 WHERE id='.$buyId2);
[$status, , $headers]=request('pages/checkout.php');
check($status===303 && str_contains($headers,'Location: ../pages/product-detail.php?id='.$buyId2) && cart_state()['items']==[$buyId2=>2] && str_contains(request('pages/product-detail.php?id='.$buyId2)[1],'Sản phẩm thanh toán đã thay đổi theo tồn kho'),
    'Buy now: stock lowered -> checkout list lowered to the stock, back to the product page with a message');
check(str_contains(request('pages/checkout.php')[1],'Số lượng: 2'),'Buy now: the reconciled checkout shows the new quantity');
// Placing the order after "Mua ngay" deducts that product's stock once; the cart stays exactly as it was.
request('actions/add_cart.php',$buy);
$buyCheckout=customer_test_dom(request('pages/checkout.php')[1]);
$buyData=['fullname'=>'Buy now tester','phone'=>'0901234567','address'=>'Test address','note'=>'Isolated only',
    'csrf_token'=>$buyCheckout->query('//input[@name="csrf_token"]')->item(0)->getAttribute('value'),
    'submit_token'=>$buyCheckout->query('//input[@name="submit_token"]')->item(0)->getAttribute('value')];
$stockA=(int)$db->query('SELECT stock FROM san_pham WHERE id='.$cartA)->fetch_row()[0];
$cartBefore=cart_state()['cart'];
request('actions/checkout.php',$buyData);
request('actions/checkout.php',$buyData);
$state=cart_state();
$placed=$db->query('SELECT id,total FROM don_hang ORDER BY id DESC LIMIT 1')->fetch_assoc();
check((int)$db->query('SELECT COUNT(*) FROM don_hang')->fetch_row()[0]===$buyOrders+1 && (int)$db->query('SELECT stock FROM san_pham WHERE id='.$buyId)->fetch_row()[0]===2
    && (int)$db->query('SELECT stock FROM san_pham WHERE id='.$cartA)->fetch_row()[0]===$stockA && $placed['total']==='40.00'
    && (int)$db->query('SELECT COUNT(*) FROM chi_tiet_don_hang WHERE order_id='.(int)$placed['id'])->fetch_row()[0]===1,'Order after "Mua ngay": only that product (2 x 20.00), stock deducted once, repeated submit adds no order');
check($state['cart']==$cartBefore && $state['items']===null && $state['source']===null,'Order after "Mua ngay": the cart stays as it was; the checkout list is cleared');
[$status, , $headers]=request('pages/checkout.php');
check($status===303 && str_contains($headers,'Location: ../pages/cart.php') && str_contains(request('pages/cart.php')[1],'Vui lòng chọn sản phẩm để thanh toán.'),'No checkout list -> cart page with "Vui lòng chọn sản phẩm để thanh toán."');
// ---- Phase 62: tick boxes in the cart; only the ticked lines go to checkout.
foreach (array_keys(cart_state()['cart']) as $line) request('actions/remove_cart.php',['id'=>$line,'csrf_token'=>$cartToken]);
$pick=[];
foreach ([['Pick A','100000.00',9],['Pick B','200000.00',9],['Pick C','300000.00',9]] as [$name,$price,$stock]) {
    $db->query("INSERT INTO san_pham(category_id,name,price,stock,image) VALUES ($cartCategory,'$name','$price',$stock,'cart-test.png')");
    $pick[$name]=(int)$db->insert_id;
}
foreach (['Pick A'=>2,'Pick B'=>1,'Pick C'=>3] as $name=>$quantity) request('actions/add_cart.php',['product_id'=>$pick[$name],'quantity'=>$quantity,'csrf_token'=>$cartToken]);
check(cart_state()['cart']==[$pick['Pick A']=>2,$pick['Pick B']=>1,$pick['Pick C']=>3],'Cart has A, B, C');
$html=request('pages/cart.php')[1]; $dom=customer_test_dom($html);
$boxes=[]; foreach ($dom->query('//tbody//input[@type="checkbox" and @name="selected[]"]') as $box) $boxes[]=[$box->getAttribute('value'),$box->getAttribute('form'),$box->hasAttribute('checked'),$box->getAttribute('data-subtotal')];
check($boxes===[[(string)$pick['Pick A'],'cart-checkout',false,'200000'],[(string)$pick['Pick B'],'cart-checkout',false,'200000'],[(string)$pick['Pick C'],'cart-checkout',false,'900000']],
    'Cart right after "Thêm vào giỏ hàng": one tick box per line (selected[], form cart-checkout, subtotal), NONE ticked (phase 62.1)');
check($dom->query('//input[@type="checkbox" and @checked]')->length===0 && $dom->query('//input[@type="checkbox" and @autocomplete="off"]')->length===4
    && $dom->query('//button[@data-cart-checkout and @disabled]')->length===1 && str_contains($html,\MotoParts\App\Core\Money::format(0))
    && $dom->query('//p[@id="cart-select-hint" and @data-cart-hint and not(@hidden) and normalize-space()="Chọn sản phẩm bạn muốn mua để thanh toán."]')->length===1
    && $dom->query('//button[@data-cart-checkout and @aria-describedby="cart-select-hint"]')->length===1,
    'Nothing ticked: no checkbox checked (autocomplete off), "Tổng cộng" 0 ₫, "Tiến hành thanh toán" disabled, hint "Chọn sản phẩm bạn muốn mua để thanh toán." shown');
check($dom->query('//thead//input[@type="checkbox" and @id="cart-select-all" and not(@checked)]')->length===1 && $dom->query('//label[@for="cart-select-all" and normalize-space()="Chọn tất cả"]')->length===1
    && $dom->query('//form[@id="cart-checkout" and @method="post" and contains(@action,"cart-checkout.php")]/input[@name="csrf_token"]')->length===1
    && $dom->query('//button[@type="submit" and @form="cart-checkout" and @data-cart-checkout and normalize-space()="Tiến hành thanh toán"]')->length===1
    && !str_contains($html,'href="checkout.php"') && $dom->query('//*[@data-cart-total]')->length===1 && str_contains($html,'assets/js/cart-select.js?v=') && str_contains($html,'assets/js/money.js?v='),
    'Cart: "Chọn tất cả", POST form with CSRF to cart-checkout.php, submit button, live total and cart-select.js');
check($dom->query('//form//form')->length===0 && $dom->query('//input[@data-cart-quantity]')->length===3 && $dom->query('//form[contains(@action,"remove_cart.php")]')->length===3,'Cart: quantity boxes and "Xóa" kept, forms not nested');
$script=(string)file_get_contents($root.'/scr/assets/js/cart-select.js');
check(str_contains($script,'MotoPartsMoney.format') && str_contains($script,'button.disabled = ticked.length === 0') && str_contains($script,'indeterminate')
    && str_contains($script,'hint.hidden = ticked.length > 0') && str_contains($script,"input.name = 'keep[]'") && str_contains($script,'form[action$="remove_cart.php"]'),'cart-select.js: total of the ticked lines, button disabled when nothing is ticked, "Chọn tất cả" state');
// Phase 62.1: "Xóa" (and the older update_cart.php endpoint, no longer a button since phase 62.2) post the ticked IDs (keep[]);
// the next cart page ticks only integer IDs still in the cart.
$ticked=static function(string $html): array { $ids=[]; foreach (customer_test_dom($html)->query('//tbody//input[@name="selected[]" and @checked]') as $box) $ids[]=(int)$box->getAttribute('value'); return $ids; };
$keepUpdate=['quantities['.$pick['Pick A'].']'=>2,'quantities['.$pick['Pick B'].']'=>1,'quantities['.$pick['Pick C'].']'=>3,'csrf_token'=>$cartToken];
request('actions/update_cart.php',$keepUpdate+['keep[0]'=>(string)$pick['Pick A'],'keep[1]'=>(string)$pick['Pick C'],'keep[2]'=>(string)$buyId,'keep[3]'=>'abc','keep[4]'=>'1.5','keep[5]'=>'-1']);
$html=request('pages/cart.php')[1]; $dom=customer_test_dom($html);
check($ticked($html)===[$pick['Pick A'],$pick['Pick C']] && $dom->query('//button[@data-cart-checkout and @disabled]')->length===0 && $dom->query('//p[@data-cart-hint and @hidden]')->length===1
    && trim($dom->query('//*[@data-cart-total]')->item(0)->textContent)===\MotoParts\App\Core\Money::format('1100000.00') && $dom->query('//input[@id="cart-select-all" and @checked]')->length===0,
    'update_cart.php keeps A and C ticked (an ID not in the cart, "abc", "1.5", "-1" ignored); total A + C, button enabled, hint hidden');
check($ticked(request('pages/cart.php')[1])===[] ,'The kept ticks are used once: the next visit has nothing ticked');
request('actions/update_cart.php',array_replace($keepUpdate,['quantities['.$pick['Pick A'].']'=>3])+['keep[0]'=>(string)$pick['Pick A']]);
$html=request('pages/cart.php')[1];
check($ticked($html)===[$pick['Pick A']] && cart_state()['cart'][$pick['Pick A']]===3 && trim(customer_test_dom($html)->query('//*[@data-cart-total]')->item(0)->textContent)===\MotoParts\App\Core\Money::format('300000.00'),
    'Changing a quantity keeps the ticked line; the total uses the new quantity');
request('actions/update_cart.php',$keepUpdate+['keep[0]'=>(string)$pick['Pick A'],'keep[1]'=>(string)$pick['Pick B'],'keep[2]'=>(string)$pick['Pick C']]);
check($ticked($html=request('pages/cart.php')[1])===[$pick['Pick A'],$pick['Pick B'],$pick['Pick C']] && customer_test_dom($html)->query('//input[@id="cart-select-all" and @checked]')->length===1,'Every line kept: "Chọn tất cả" is ticked too');
request('actions/remove_cart.php',['id'=>$pick['Pick B'],'csrf_token'=>$cartToken,'keep[0]'=>(string)$pick['Pick A'],'keep[1]'=>(string)$pick['Pick B']]);
check($ticked(request('pages/cart.php')[1])===[$pick['Pick A']] && !isset(cart_state()['cart'][$pick['Pick B']]),'"Xóa" keeps the other ticked lines (the removed one is gone)');
request('actions/update_cart.php',['quantities['.$pick['Pick A'].']'=>2,'csrf_token'=>'bad','keep[0]'=>(string)$pick['Pick A']]);
check($ticked(request('pages/cart.php')[1])===[],'Update with a wrong CSRF keeps no ticks');
request('actions/add_cart.php',['product_id'=>$pick['Pick B'],'quantity'=>1,'csrf_token'=>$cartToken]);
check($ticked(request('pages/cart.php')[1])===[] && cart_state()['cart']==[$pick['Pick A']=>2,$pick['Pick C']=>3,$pick['Pick B']=>1],'After "Thêm vào giỏ hàng" nothing is ticked');
// ---- Phase 62.2: the quantity box saves itself (fetch POST + cart CSRF to cart-quantity.php, JSON answer).
$html=request('pages/cart.php')[1]; $dom=customer_test_dom($html);
$qtyA=$dom->query('//input[@data-cart-quantity and @data-id="'.$pick['Pick A'].'"]')->item(0);
check($qtyA && $qtyA->getAttribute('autocomplete')==='off' && $qtyA->getAttribute('min')==='1' && $qtyA->getAttribute('data-price')==='100000' && $qtyA->getAttribute('value')==='2'
    && $dom->query('//table[@data-cart-quantity-url="../actions/cart-quantity.php"]')->length===1 && $dom->query('//*[@data-cart-subtotal="'.$pick['Pick A'].'"]')->length===1
    && $dom->query('//*[@id="cart-quantity-error-'.$pick['Pick A'].'" and @data-cart-quantity-error]')->length===1,
    'Cart quantity box: autocomplete off, min 1, unit price in whole đồng (data-price), save URL, line subtotal cell and error line');
check(!str_contains($html,'Cập nhật giỏ hàng') && !str_contains($html,'id="cart-update"') && !str_contains($html,'Nhập số lượng 0') && str_contains($html,'số lượng được lưu ngay khi bạn thay đổi'),
    'Cart: no "Cập nhật giỏ hàng" button or form; the intro no longer says quantity 0 removes');
$qty=static function(array $data): array { [$status,$body,$headers]=request('actions/cart-quantity.php',$data); return [$status,json_decode($body,true),$headers]; };
$cartBefore=cart_state()['cart'];
foreach ([[[], 403, 'no CSRF'], [['csrf_token'=>'bad'], 403, 'wrong CSRF'], [['csrf_token[]'=>'array'], 403, 'array CSRF']] as [$csrf,$code,$label]) {
    [$status,$json]=$qty(['id'=>(string)$pick['Pick A'],'quantity'=>'1']+$csrf);
    check($status===$code && $json['ok']===false && cart_state()['cart']==$cartBefore,'Quantity save refused ('.$label.'): '.$code.', cart unchanged');
}
check(request('actions/cart-quantity.php')[0]===405 && cart_state()['cart']==$cartBefore,'Quantity save: GET refused (405)');
foreach ([[['id'=>'abc','quantity'=>'1'],422,'Mã sản phẩm không hợp lệ.'],[['id'=>(string)$buyId,'quantity'=>'1'],404,'Sản phẩm không có trong giỏ hàng.'],
    [['id'=>(string)$pick['Pick A'],'quantity'=>''],422,'Số lượng phải là số nguyên từ 1 trở lên.'],[['id'=>(string)$pick['Pick A'],'quantity'=>'abc'],422,'Số lượng phải là số nguyên từ 1 trở lên.'],
    [['id'=>(string)$pick['Pick A'],'quantity'=>'0'],422,'Số lượng phải là số nguyên từ 1 trở lên.'],[['id'=>(string)$pick['Pick A'],'quantity'=>'-1'],422,'Số lượng phải là số nguyên từ 1 trở lên.'],
    [['id'=>(string)$pick['Pick A'],'quantity'=>'1.5'],422,'Số lượng phải là số nguyên từ 1 trở lên.']] as [$data,$code,$message]) {
    [$status,$json,$headers]=$qty($data+['csrf_token'=>$cartToken]);
    check($status===$code && $json['ok']===false && $json['message']===$message && cart_state()['cart']==$cartBefore && str_contains(strtolower($headers),'content-type: application/json')
        && (!isset($data['quantity']) || $data['id']!==(string)$pick['Pick A'] || $json['quantity']===2),'Quantity save refused: '.json_encode($data).' -> '.$message.' (cart unchanged, old quantity returned)');
}
[$status,$json]=$qty(['csrf_token'=>$cartToken,'id'=>(string)$pick['Pick A'],'quantity'=>'1']);
check($status===200 && $json==['ok'=>true,'quantity'=>1,'subtotal'=>100000,'subtotal_text'=>\MotoParts\App\Core\Money::format('100000.00'),'cart_count'=>5,'message'=>''] && cart_state()['cart'][$pick['Pick A']]===1,
    'Quantity 2 -> 1 saved: JSON {ok, quantity 1, subtotal_text 100.000 ₫, cart_count 5}');
check(str_contains(request('pages/cart.php')[1],'value="1"'),'After the save the cart page shows quantity 1');
[$status,$json]=$qty(['csrf_token'=>$cartToken,'id'=>(string)$pick['Pick A'],'quantity'=>'50']);
check($status===200 && $json['ok']===true && $json['quantity']===9 && $json['message']==='Chỉ còn 9 sản phẩm' && cart_state()['cart'][$pick['Pick A']]===9,'Over the stock: saved as the stock (9) with "Chỉ còn 9 sản phẩm"');
// Checkout reads the saved quantity.
$qty(['csrf_token'=>$cartToken,'id'=>(string)$pick['Pick A'],'quantity'=>'1']);
request('actions/cart-checkout.php',['csrf_token'=>$cartToken,'selected[0]'=>(string)$pick['Pick A']]);
$html=request('pages/checkout.php')[1];
check(str_contains($html,'Pick A') && str_contains($html,'Số lượng: 1') && str_contains($html,\MotoParts\App\Core\Money::format('100000.00')) && !str_contains($html,'Pick C'),'Checkout after the save uses quantity 1');
$qty(['csrf_token'=>$cartToken,'id'=>(string)$pick['Pick A'],'quantity'=>'2']);
check(cart_state()['cart']==[$pick['Pick A']=>2,$pick['Pick C']=>3,$pick['Pick B']=>1],'Quantity restored to 2 for the next checks');
// Not signed in: JSON 401, no redirect, nothing saved.
$qtyCookie=$cookie; $cookie=$temp.'/cart-quantity-guest.txt';
[$status,$json,$headers]=$qty(['csrf_token'=>$cartToken,'id'=>(string)$pick['Pick A'],'quantity'=>'1']);
$cookie=$qtyCookie;
check($status===401 && $json['ok']===false && ($json['login']??false)===true && !preg_match('/^Location:/mi',$headers) && cart_state()['cart'][$pick['Pick A']]===2,'Quantity save when not signed in: JSON 401, nothing saved');
check(strlen((string)file_get_contents($app.'/actions/cart-quantity.php'))<400 && str_contains((string)file_get_contents($app.'/actions/cart-quantity.php'),'CartController(true))->quantity()'),'Thin entry: actions/cart-quantity.php');
// Refused selections: nothing ticked, an ID not in the cart, not a number, no CSRF, GET (the checkout list is unchanged).
$itemsBefore=cart_state()['items'];
foreach ([[[], 'Vui lòng chọn ít nhất một sản phẩm.', 'nothing ticked'], [['selected'=>''], 'Vui lòng chọn ít nhất một sản phẩm.', 'selected empty'],
    [['selected[0]'=>(string)$buyId], 'Sản phẩm không có trong giỏ hàng.', 'ID not in the cart'], [['selected[0]'=>'abc'], 'Mã sản phẩm không hợp lệ.', 'not a number'],
    [['selected[0]'=>'1.5'], 'Mã sản phẩm không hợp lệ.', 'decimal'], [['selected[0]'=>'-1'], 'Mã sản phẩm không hợp lệ.', 'negative'],
    [['selected[0][0]'=>'nested'], 'Mã sản phẩm không hợp lệ.', 'nested array']] as [$payload,$message,$label]) {
    [$status, , $headers]=request('actions/cart-checkout.php',$payload+['csrf_token'=>$cartToken]);
    check($status===303 && str_contains($headers,'Location: ../pages/cart.php') && cart_state()['items']===$itemsBefore && str_contains(request('pages/cart.php')[1],$message),'Cart checkout refused ('.$label.'): '.$message);
}
foreach ([[],['csrf_token'=>'bad'],['csrf_token[]'=>'array']] as $csrf) {
    [$status, , $headers]=request('actions/cart-checkout.php',['selected[0]'=>(string)$pick['Pick A']]+$csrf);
    check($status===303 && str_contains($headers,'Location: ../pages/cart.php') && cart_state()['items']===$itemsBefore,'Cart checkout without a valid CSRF refused: '.json_encode($csrf));
}
check(str_contains(request('pages/cart.php')[1],'Phiên gửi biểu mẫu không hợp lệ'),'Cart checkout CSRF refusal message');
check(request('actions/cart-checkout.php?selected[]='.$pick['Pick A'])[0]===303 && cart_state()['items']===$itemsBefore,'GET cannot set the checkout list');
// Tick A and C: checkout shows only A and C (quantities from the cart, not the request); after the order the cart keeps B.
[$status, , $headers]=request('actions/cart-checkout.php',['csrf_token'=>$cartToken,'selected[0]'=>(string)$pick['Pick A'],'selected[1]'=>(string)$pick['Pick C'],'quantities['.$pick['Pick A'].']'=>9]);
$state=cart_state();
check($status===303 && preg_match('~Location: \.\./pages/checkout\.php\r?\n~',$headers) && $state['items']==[$pick['Pick A']=>2,$pick['Pick C']=>3] && $state['source']==='cart','Tick A and C: checkout list = A x2, C x3 (from the cart), source cart');
$html=request('pages/checkout.php')[1];
check(str_contains($html,'Pick A') && str_contains($html,'Pick C') && !str_contains($html,'Pick B') && str_contains($html,\MotoParts\App\Core\Money::format('1100000.00'))
    && str_contains($html,'href="cart.php" class="btn btn-outline-dark"') && str_contains($html,'Quay lại giỏ hàng'),'Checkout shows only A and C, total 1.100.000 ₫, "Quay lại giỏ hàng"');
$pickDom=customer_test_dom($html);
$pickData=['fullname'=>'Pick tester','phone'=>'0901234567','address'=>'Test address','note'=>'',
    'csrf_token'=>$pickDom->query('//input[@name="csrf_token"]')->item(0)->getAttribute('value'),
    'submit_token'=>$pickDom->query('//input[@name="submit_token"]')->item(0)->getAttribute('value')];
request('actions/checkout.php',$pickData);
$placed=$db->query('SELECT id,total FROM don_hang ORDER BY id DESC LIMIT 1')->fetch_assoc(); $state=cart_state();
$lines=[]; foreach ($db->query('SELECT product_id,quantity FROM chi_tiet_don_hang WHERE order_id='.(int)$placed['id'].' ORDER BY product_id')->fetch_all() as [$p,$q]) $lines[(int)$p]=(int)$q;
check($placed['total']==='1100000.00' && $lines===[$pick['Pick A']=>2,$pick['Pick C']=>3]
    && (int)$db->query('SELECT stock FROM san_pham WHERE id='.$pick['Pick A'])->fetch_row()[0]===7 && (int)$db->query('SELECT stock FROM san_pham WHERE id='.$pick['Pick B'])->fetch_row()[0]===9
    && (int)$db->query('SELECT stock FROM san_pham WHERE id='.$pick['Pick C'])->fetch_row()[0]===6,'Order from the cart: only A and C ordered, their stock deducted, B untouched');
check($state['cart']==[$pick['Pick B']=>1] && $state['items']===null && $state['source']===null,'After the cart order the cart still has B (not ticked); the checkout list is cleared');
// "Mua ngay" while the cart holds other products: after the order the cart is unchanged.
request('actions/add_cart.php',['product_id'=>$pick['Pick C'],'quantity'=>1,'csrf_token'=>$cartToken,'action'=>'buy_now']);
$html=request('pages/checkout.php')[1]; $pickDom=customer_test_dom($html);
check(str_contains($html,'Pick C') && !str_contains($html,'Pick B'),'Buy now with B in the cart: checkout shows only the bought product');
request('actions/checkout.php',array_replace($pickData,['csrf_token'=>$pickDom->query('//input[@name="csrf_token"]')->item(0)->getAttribute('value'),'submit_token'=>$pickDom->query('//input[@name="submit_token"]')->item(0)->getAttribute('value')]));
check(cart_state()['cart']==[$pick['Pick B']=>1] && $db->query('SELECT total FROM don_hang ORDER BY id DESC LIMIT 1')->fetch_row()[0]==='300000.00','Buy now with other products in the cart: order placed, the cart is unchanged');
// Stock lowered after ticking: the checkout list is reconciled and the customer goes back to the cart.
request('actions/cart-checkout.php',['csrf_token'=>$cartToken,'selected[0]'=>(string)$pick['Pick B']]);
$db->query('UPDATE san_pham SET stock=0 WHERE id='.$pick['Pick B']);
[$status, , $headers]=request('pages/checkout.php');
check($status===303 && str_contains($headers,'Location: ../pages/cart.php') && cart_state()['items']===null && str_contains(request('pages/cart.php')[1],'Sản phẩm thanh toán đã thay đổi theo tồn kho'),'Cart checkout: product sold out -> checkout list dropped, back to the cart with a message');
request('cart-state.php?role=admin');
check(request('pages/cart.php')[0]===403 && cart_state()['cart']===[], 'Admin cannot use storefront cart; purchase state cleared');
[$status]=request('actions/add_cart.php',['product_id'=>$cartA,'quantity'=>1,'csrf_token'=>$cartToken,'action'=>'buy_now']);
check($status===403 && cart_state()['cart']===[],'Admin "Mua ngay" refused like add to cart');
$internal=['backend/Models/CartProduct.php','backend/Services/CartService.php','backend/Core/CartCsrf.php','backend/Controllers/Storefront/CartController.php','frontend/Views/storefront/cart/index.php'];
foreach ($internal as $path) check(request($path)[0]===403,'Internal cart file denied: '.$path);
$authHtml=request('pages/products.php')[1];
$authToken=customer_test_dom($authHtml)->query('//form[contains(@action,"logout.php")]/input[@name="auth_csrf_token"]')->item(0)->getAttribute('value');
request('actions/logout.php',['auth_csrf_token'=>$authToken]);
$state=cart_state();
check(!$state['user'] && !$state['has_cart'] && $state['admin_token']===null && $state['cart_token']===null && !$state['old'], 'Logout clears auth, cart and tokens');
check(request('admin/index.php')[0]===302, 'Logged-out cart owner cannot access Admin');
$newToken=cart_token($cartA);
check($newToken!==$cartToken, 'Logout renews cart CSRF token');
check(request('actions/remove_cart.php',['id'=>$cartA,'csrf_token'=>$cartToken])[0]===302 && cart_state()['cart']===[], 'Logged-out guest cannot use pre-logout cart token');
$cartLogin();
request('actions/add_cart.php',array_replace($add,['quantity'=>3]));
check(cart_state()['cart']===[], 'Old pre-logout token rejected after next login');
$cartToken=cart_token($cartA);
request('actions/add_cart.php',['product_id'=>$cartA,'quantity'=>3,'csrf_token'=>$cartToken]);
check(cart_state()['cart']==[$cartA=>3], 'Customer rebuilds cart with fresh token');
request('actions/cart-checkout.php',['csrf_token'=>$cartToken,'selected[0]'=>(string)$cartA]);
$checkout=request('pages/checkout.php')[1];
check(str_contains($checkout,'Số lượng: 3') && str_contains($checkout,'750'), 'Legacy checkout reads unchanged cart and DB prices');
$orderCount=(int)$db->query('SELECT COUNT(*) FROM don_hang')->fetch_row()[0];
$checkoutDom=customer_test_dom($checkout);
$checkoutData=['fullname'=>'Isolated cart tester','phone'=>'0901234567','address'=>'Test address','note'=>'Isolated only',
    'csrf_token'=>$checkoutDom->query('//input[@name="csrf_token"]')->item(0)->getAttribute('value'),
    'submit_token'=>$checkoutDom->query('//input[@name="submit_token"]')->item(0)->getAttribute('value')];
$db->query('UPDATE san_pham SET stock=2 WHERE id='.$cartA);
request('actions/checkout.php',$checkoutData);
check((int)$db->query('SELECT COUNT(*) FROM don_hang')->fetch_row()[0]===$orderCount && (int)$db->query('SELECT stock FROM san_pham WHERE id='.$cartA)->fetch_row()[0]===2, 'Legacy checkout refuses stale stock without creating order');
request('pages/cart.php');
check(cart_state()['cart']==[$cartA=>2], 'Display reconciles stale checkout cart');
// Phase 62: the customer ticks the line again; the new checkout list takes the reconciled quantity from the cart.
request('actions/cart-checkout.php',['csrf_token'=>$cartToken,'selected[0]'=>(string)$cartA]);
request('actions/checkout.php',$checkoutData);
$placed=$db->query('SELECT id,total FROM don_hang ORDER BY id DESC LIMIT 1')->fetch_assoc();
check((int)$db->query('SELECT COUNT(*) FROM don_hang')->fetch_row()[0]===$orderCount+1 && $placed['total']==='500.00', 'Isolated legacy checkout uses database total');
check(cart_state()['cart']===[] && cart_state()['items']===null && (int)$db->query('SELECT stock FROM san_pham WHERE id='.$cartA)->fetch_row()[0]===0, 'Successful isolated checkout clears cart and deducts stock');
check($db->query('SELECT price FROM chi_tiet_don_hang WHERE order_id='.(int)$placed['id'])->fetch_row()[0]==='250.00','Checkout preserves historical price');
foreach (['pages/cart.php','actions/add_cart.php','actions/update_cart.php','actions/remove_cart.php','actions/cart-checkout.php'] as $entry) {
    $source=file_get_contents($app.'/'.$entry);
    check(strlen($source)<250 && str_contains($source,'CartController'),'Thin cart entry: '.$entry);
}
check(!preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b/',file_get_contents($app.'/backend/Controllers/Storefront/CartController.php')),'Cart controller has no SQL');
check(!preg_match('/\$_(GET|POST|SESSION)/',file_get_contents($app.'/backend/Models/CartProduct.php')),'Cart model has no request/session');
check(!preg_match('/\b(SELECT|INSERT|UPDATE|DELETE)\b/',file_get_contents($app.'/backend/Services/CartService.php')),'Cart service has no SQL');
check(!preg_match('/\b(SELECT|mysqli)\b|\$_(GET|POST)/',file_get_contents($app.'/frontend/Views/storefront/cart/index.php')),'Cart view has no SQL/request');
$cookie=$cartOriginalCookie;
echo 'Cart MVC checks completed: '.($checks-$cartStart).PHP_EOL;
