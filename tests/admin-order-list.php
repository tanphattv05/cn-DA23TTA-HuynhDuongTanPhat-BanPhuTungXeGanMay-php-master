<?php
if (PHP_SAPI !== 'cli' || !isset($db, $app)) exit("Run isolated harness.\n");
$listChecksStart = $checks;
function list_fixture(string $name, string $phone, string $status, string $date): int {
    global $db;
    $stmt = $db->prepare("INSERT INTO don_hang(fullname,phone,address,total,status,created_at) VALUES (?,?,'Test only',10,?,?)");
    $stmt->bind_param('ssss',$name,$phone,$status,$date);
    $stmt->execute();
    return $db->insert_id;
}
function list_result(array $query): array {
    [$status,$html,$headers] = request('admin/orders.php?' . http_build_query($query));
    $ids = [];
    foreach (customer_test_dom($html)->query('//tbody/tr/td[1]/a') as $link) {
        parse_str(parse_url($link->getAttribute('href'),PHP_URL_QUERY),$params);
        $ids[] = (int)$params['id'];
    }
    preg_match('/([0-9]+) đơn hàng — Trang ([0-9]+)\/([0-9]+)/u',$html,$match);
    return [$status,$html,$ids,$match ? (int)$match[1] : null,$match ? (int)$match[2] : null,$match ? (int)$match[3] : null];
}
$batch = [];
for ($i=0;$i<23;$i++) $batch[] = list_fixture('Filter batch','090-765-4321','pending','2026-05-10 12:00:00');
$states = [];
foreach (['pending','confirmed','shipping','completed','cancelled'] as $state) {
    $states[$state] = list_fixture('State fixture','080-123',$state,'2026-05-11 10:00:00');
}
$boundary = [];
foreach (['2026-05-09 23:59:59','2026-05-10 00:00:00','2026-05-10 23:59:59','2026-05-11 00:00:00'] as $date) {
    $boundary[] = list_fixture('Date boundary','080-999','pending',$date);
}
$numericPhone = list_fixture('Numeric phone','0901234567','pending','2026-05-10 12:00:00');
// Phase 35.2 fixtures (phone with dates, last-day 23:30, accented name).
$phoneIn=list_fixture('Phone range','0394340411','pending','2026-11-21 22:05:00');
$phoneLate=list_fixture('Phone range','0394340411','pending','2026-11-24 23:30:00');
$phoneOut=list_fixture('Phone range','0394340411','pending','2026-11-10 09:00:00');
$phoneAfter=list_fixture('Phone range','0394340411','pending','2026-11-25 00:00:00');
$accented=list_fixture('Nguyễn Văn Lâm','0977000111','pending','2026-11-20 08:00:00');
$snapshot = $db->query('SELECT id,status,total FROM don_hang ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$stockBefore = order_test_stock();
// Phase 35.2: "#id" is exactly that order; plain digits are the order ID OR a phone containing them.
$r=list_result(['q'=>'#'.$batch[0]]);
check($r[0]===200 && $r[2]===[$batch[0]] && $r[3]===1, 'Exact order ID search: #'.$batch[0]);
// Order code DH000xxx (display code): "DH000xxx", "dhxxx", "DH xxx" find exactly that order; the list shows the code.
$code='DH'.str_pad((string)$batch[0],6,'0',STR_PAD_LEFT);
foreach ([$code, 'dh'.$batch[0], 'DH '.$batch[0], strtolower($code)] as $typed) { $r=list_result(['q'=>$typed]); check($r[0]===200 && $r[2]===[$batch[0]] && $r[3]===1, 'Order code search: '.$typed); }
check(list_result(['q'=>'DH999999'])[3]===0 && list_result(['q'=>'DH9999999999999'])[3]===0 && list_result(['q'=>'DH'])[0]===200, 'Unknown or oversized order code finds nothing');
$codeList=request('admin/orders.php?q='.urlencode($code))[1];
check(str_contains($codeList,'<td>'.$code.'<br>') && str_contains($codeList,'cho đơn '.$code.'"') && !str_contains($codeList,'<td>#'.$batch[0]), 'Order list shows the DH code (cell and select label), no #id');
$phoneMatches=static function(string $digits) use ($db): array {
    $ids=[];foreach($db->query("SELECT id FROM don_hang WHERE REPLACE(REPLACE(REPLACE(phone,' ',''),'.',''),'-','') LIKE '%".$db->real_escape_string($digits)."%'")->fetch_all() as [$id])$ids[]=(int)$id;
    return $ids;
};
foreach ([(string)$batch[0], '000'.$batch[0]] as $q) {
    $expected=array_values(array_unique(array_merge([$batch[0]],$phoneMatches($q))));
    $r=list_result(['q'=>$q]);
    check($r[0]===200 && $r[3]===count($expected) && in_array($batch[0],$r[2],true) && !array_diff($r[2],$expected), 'Digits search: order ID '.$batch[0].' or a phone containing "'.$q.'" ('.count($expected).')');
}
$r=list_result(['q'=>'0901234567']);
check($r[3]===count($phoneMatches('0901234567')) && $r[3]>=1 && in_array($numericPhone,$r[2],true), 'Digits that are a phone number find every order with that phone (no longer read only as an order ID)');
check(list_result(['q'=>'#9999999999999999999999'])[3]===0, 'Oversized numeric ID produces no matches');
check(list_result(['q'=>'Filter batch'])[3]===23, 'Recipient name search');
check(list_result(['q'=>'-765-'])[3]===23, 'Recipient phone string search');
foreach ($states as $state=>$id) {
    check(list_result(['q'=>'State fixture','status'=>$state])[2]===[$id], 'Status filter: '.$state);
}
check(list_result(['q'=>'Date boundary','from'=>'2026-05-10','to'=>'2026-05-10'])[2]===[$boundary[2],$boundary[1]], 'Inclusive start and complete end day');
check(list_result(['q'=>'Date boundary','from'=>'2026-05-10'])[3]===3, 'From-only date filter');
check(list_result(['q'=>'Date boundary','to'=>'2026-05-10'])[3]===3, 'To-only date filter');
check(list_result(['q'=>'Date boundary','from'=>'10/05/2026','to'=>'10/05/2026'])[2]===[$boundary[2],$boundary[1]] && list_result(['q'=>'Date boundary','from'=>'10/5/2026','to'=>'10/5/2026'])[2]===[$boundary[2],$boundary[1]], 'dd/mm/yyyy (and d/m/yyyy) dates: same inclusive day as the old yyyy-mm-dd link');
// Phase 36: links and pagination carry dates as dd/mm/yyyy (what the date box shows and submits).
$context=['q'=>'Filter batch','status'=>'pending','from'=>'10/05/2026','to'=>'11/05/2026'];
$seen=[];
foreach ([1,2,3] as $page) {
    $r=list_result($context+['page'=>(string)$page]);
    check($r[0]===200 && $r[3]===23 && $r[5]===3 && count($r[2])===($page===3?3:10), 'Combined COUNT and pagination: '.$page);
    $seen=array_merge($seen,$r[2]);
    foreach (customer_test_dom($r[1])->query('//nav[@aria-label="Phân trang"]//a') as $link) {
        parse_str(parse_url($link->getAttribute('href'),PHP_URL_QUERY),$query);
        check(array_intersect_key($query,$context)===$context, 'Pagination preserves every filter');
    }
}
check($seen===array_reverse($batch), 'Stable id DESC without duplicate or missing rows');
check(list_result($context+['page'=>'999'])[4]===3, 'Out-of-range page clamps to last');
foreach (['abc','-1','0','1.5','999999999999999999999', ['2']] as $page) {
    check(list_result($context+['page'=>$page])[4]===1, 'Invalid page defaults to first');
}
foreach ([
    ['from'=>'2026-02-30'], ['to'=>'2026-13-01'], ['from'=>'2026-5-01'],
    ['from'=>'2026-05-11','to'=>'2026-05-10'], ['status'=>'unknown'],
    ['q'=>str_repeat('á',101)], ['status'=>['pending']], ['from'=>['2026-05-10']], ['q'=>['x']],
    ['to'=>'2026-05-10 OR 1=1']
] as $invalid) {
    $r=list_result($invalid);
    check($r[0]===400 && str_contains($r[1],'alert-danger') && $r[2]===[], 'Invalid filters return explicit error without querying results');
}
check(list_result(['q'=>str_repeat('á',100)])[0]===200, '100-character search allowed');
check(list_result(['from'=>'2024-02-29','to'=>'2024-02-29'])[0]===200, 'Leap day accepted');
check(list_result(['from'=>'2025-02-29'])[0]===400, 'Invalid leap day rejected');
check(list_result(['q'=>"%' OR 1=1 --"])[3]===0, 'SQL-like input remains literal');
// Phase 36: date boxes dd/mm/yyyy, old yyyy-mm-dd links, errors, redisplay and pagination.
$dates=['from'=>'19/11/2026','to'=>'24/11/2026'];
check(list_result(['q'=>'0394340411']+$dates)[2]===[$phoneLate,$phoneIn], 'from=19/11/2026 to=24/11/2026: the 21/11 order and the 23:30 order of 24/11');
$r=list_result(['q'=>'0394340411','from'=>'2026-11-19','to'=>'2026-11-24']);
$box=static fn(string $html,string $id)=>customer_test_dom($html)->query('//input[@id="'.$id.'"]')->item(0);
check($r[2]===[$phoneLate,$phoneIn] && $box($r[1],'from')?->getAttribute('value')==='19/11/2026' && $box($r[1],'to')?->getAttribute('value')==='24/11/2026', 'Old link ?from=2026-11-19 still works; the boxes show 19/11/2026 and 24/11/2026');
$r=list_result(['q'=>'0394340411','from'=>'24/11/2026','to'=>'19/11/2026']);
check($r[0]===400 && str_contains($r[1],'Từ ngày không được lớn hơn đến ngày.') && $r[2]===[], 'from > to (dd/mm/yyyy) is refused with a clear message');
foreach (['31/02/2026','21-11-2026','11/21/2026','abc'] as $bad) {
    $r=list_result(['from'=>$bad]);
    check($r[0]===400 && str_contains($r[1],'Từ ngày không hợp lệ, nhập theo dạng dd/mm/yyyy.') && $box($r[1],'from')?->getAttribute('value')===$bad, 'Invalid date '.json_encode($bad).': Vietnamese message, the typed text stays in the box');
}
$r=list_result(['q'=>'Filter batch','from'=>'2026-05-10','to'=>'2026-05-11']);
$pageLinks=[];foreach(customer_test_dom($r[1])->query('//nav[@aria-label="Phân trang"]//a') as $link){parse_str(parse_url($link->getAttribute('href'),PHP_URL_QUERY),$query);$pageLinks[]=$query;}
check($pageLinks && !array_filter($pageLinks,static fn($q)=>($q['from']??'')!=='10/05/2026'||($q['to']??'')!=='11/05/2026'), 'Pagination after an old link carries the dates as dd/mm/yyyy');
$form=customer_test_dom(request('admin/orders.php')[1]);
$text=$form->query('//input[@id="from"]')->item(0);
check($text && $text->getAttribute('type')==='text' && $text->getAttribute('placeholder')==='dd/mm/yyyy' && $text->getAttribute('inputmode')==='numeric' && $text->getAttribute('maxlength')==='10'
    && $form->query('//div[@data-date-field]//button[@aria-label="Chọn ngày"]/i[contains(@class,"bi-calendar3")]')->length===2 && $form->query('//div[@data-date-field]/input[@type="date" and @data-date-native and @aria-hidden="true" and @tabindex="-1"]')->length===2
    && $form->query('//input[@type="date" and not(@data-date-native)]')->length===0, 'Order filter date boxes: text dd/mm/yyyy + calendar button + hidden native picker, no visible date input');
$dateScan=static function(string $html): bool {
    $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);
    foreach(iterator_to_array($doc->getElementsByTagName('script')) as $node)$node->parentNode->removeChild($node);
    $text=$doc->textContent;
    if(preg_match('/\b\d{4}-\d{2}-\d{2}\b|\b\d{4}\/\d{2}\/\d{2}\b/',$text))return false;
    preg_match_all('/\b(\d{2})\/(\d{2})\/(\d{4})\b/',$text,$m,PREG_SET_ORDER);
    foreach($m as $d)if((int)$d[2]>12||(int)$d[1]>31)return false;
    $xp=new DOMXPath($doc);
    return $xp->query('//input[@type="date" and not(@data-date-native)]')->length===0;
};
check($dateScan(list_result(['q'=>'0394340411']+$dates)[1]) && $dateScan(request('admin/order-detail.php?id='.$phoneIn)[1]), 'Admin order list and detail: dates only as dd/mm/yyyy (HH:mm)');
// Phase 35.2: phone search with dates (the "Đến ngày" day is complete: 23:30 still counts), phone formats,
// "#id", plain digits, names with or without accents, special characters.
$range=['from'=>'2026-11-19','to'=>'2026-11-24'];
check(list_result(['q'=>'0394340411']+$range)[2]===[$phoneLate,$phoneIn], 'Phone 0394340411 in 19–24/11: the orders of that phone in range, 23:30 on the last day included');
check(list_result(['q'=>'0394340411'])[2]===[$phoneAfter,$phoneOut,$phoneLate,$phoneIn], 'Phone without dates: every order of that phone');
foreach (['0394 340 411','0394-340-411','0394.340.411','+84394340411','84394340411','+84 394 340 411',' 0394340411 '] as $q) {
    check(list_result(['q'=>$q]+$range)[2]===[$phoneLate,$phoneIn], 'Phone format '.json_encode($q).' gives the same orders');
}
check(list_result(['q'=>'0394340411','status'=>'cancelled']+$range)[3]===0, 'Phone search combined with status (AND)');
check(list_result(['q'=>'#'.$phoneIn])[2]===[$phoneIn] && list_result(['q'=>'#99999'])[3]===0 && list_result(['q'=>'#'])[0]===200, '#id is exactly that order; #99999 finds nothing');
$expected22=array_values(array_unique(array_merge($db->query('SELECT COUNT(*) FROM don_hang WHERE id=22')->fetch_row()[0]?[22]:[],$phoneMatches('22'))));
$all22=[];$r=list_result(['q'=>'22']);foreach(range(1,max(1,(int)$r[5])) as $page)$all22=array_merge($all22,list_result(['q'=>'22','page'=>(string)$page])[2]);
sort($all22);sort($expected22);
check($r[3]===count($expected22) && $all22===$expected22, '"22": order #22 and every order whose phone contains "22" ('.count($expected22).')');
check(list_result(['q'=>'Nguyễn Văn Lâm'])[2]===[$accented] && list_result(['q'=>'nguyen van lam'])[2]===[$accented], 'Recipient name with or without accents');
foreach (['%','_',"'",'!','<script>'] as $q) {
    $r=list_result(['q'=>$q]);
    $literal=0;$allOrders=0;foreach($db->query('SELECT fullname,phone FROM don_hang')->fetch_all() as [$name,$phone]){$allOrders++;if(str_contains($name,$q)||str_contains($phone,$q))$literal++;}
    check($r[0]===200 && $r[3]===$literal && $r[3]<$allOrders && str_contains($r[1],'value="'.htmlspecialchars($q,ENT_QUOTES).'"'), 'Special keyword '.json_encode($q).': literal match only ('.$literal.' of '.$allOrders.'), no SQL error, escaped in the box');
}
check(str_contains(request('admin/orders.php')[1],'Nhập mã đơn (VD: DH000082) để tìm đúng đơn; nhập số để tìm theo mã đơn hoặc số điện thoại; nhập chữ để tìm theo tên người nhận.'), 'New search hint under the box');
$r=list_result(['q'=>'<script>alert(1)</script>']);
check(!str_contains($r[1],'<script>alert(1)</script>') && str_contains($r[1],'&lt;script&gt;'), 'Search value escaped');
$r=list_result(['q'=>'No such fixture']);
check($r[3]===0 && str_contains($r[1],'Không tìm thấy đơn hàng phù hợp.'), 'Empty result clearly shown');
check($snapshot===$db->query('SELECT id,status,total FROM don_hang ORDER BY id')->fetch_all(MYSQLI_ASSOC) && $stockBefore===order_test_stock(), 'Filtering GETs do not mutate orders or stock');
$anonymousCookie=$cookie;
$cookie=$temp.'/anonymous-list-filters.txt';
check(request('admin/orders.php?status=pending')[0]===302, 'Anonymous list denied');
$cookie=$anonymousCookie;
request('test-session.php?id=2');
check(request('admin/orders.php?status=pending')[0]===403, 'Customer list denied');
check(request('backend/Support/Admin/order-filters.php')[0]===403, 'Customer filter helper denied');
request('test-session.php?id=1');
$r=list_result($context+['page'=>'3']);
check(substr_count($r[1],'class="nav-link active"')===1 && str_contains($r[1],'table-responsive'), 'Sidebar and responsive table preserved');
$forms=customer_test_dom($r[1])->query('//form[@action="update-order.php"]');
$form=$forms->item(0);
$post=[];
foreach(customer_test_dom($r[1])->query('//form[@action="update-order.php"][1]//input') as $input) {
    $post[$input->getAttribute('name')]=$input->getAttribute('value');
}
// First form context; all forms on this page share the same validated filters.
check($forms->length===3 && $post['return_to']==='list' && $post['list_context[page]']==='3', 'Update forms carry current page and filters');
foreach($context as $key=>$value) check($post['list_context['.$key.']']===$value, 'Form retains '.$key);
$post['status']='confirmed';
[$status,,$headers]=request('admin/update-order.php',array_replace($post,['csrf_token'=>'bad']));
preg_match('/Location: ([^\r\n]+)/',$headers,$location);
parse_str(parse_url($location[1],PHP_URL_QUERY),$returned);
check($status===303 && $returned===$context+['page'=>'3'] && order_test_status((int)$post['order_id'])==='pending', 'CSRF failure preserves context without mutation');
$r=list_result($returned);
check(str_contains($r[1],'Yêu cầu không hợp lệ'), 'CSRF error displayed on filtered list');
[$status,,$headers]=request('admin/update-order.php',$post);
preg_match('/Location: ([^\r\n]+)/',$headers,$location);
parse_str(parse_url($location[1],PHP_URL_QUERY),$returned);
check($status===303 && $returned===$context+['page'=>'3'] && order_test_status((int)$post['order_id'])==='confirmed', 'Successful update restores exact filter context');
$r=list_result($returned);
check($r[3]===22 && $r[4]===3 && str_contains($r[1],'Đã cập nhật đơn hàng'), 'Updated order leaves old status filter and success remains visible');
check($stockBefore===order_test_stock(), 'Confirmation does not affect stock');
$shrunk=[];
for($i=0;$i<11;$i++) $shrunk[]=list_fixture('Shrink batch','070-0','pending','2026-05-10 12:00:00');
request('admin/update-order.php',[
    'csrf_token'=>$token,'order_id'=>(string)$shrunk[0],'status'=>'confirmed','return_to'=>'list',
    'list_context[q]'=>'Shrink batch','list_context[status]'=>'pending','list_context[page]'=>'2'
]);
$r=list_result(['q'=>'Shrink batch','status'=>'pending','page'=>'2']);
check($r[3]===10 && $r[4]===1 && count($r[2])===10, 'Page shrinks safely after result set loses last row');
foreach ([
    ['list_context'=>'https://example.com'],
    ['list_context[status]'=>'invalid'],
    ['list_context[from]'=>'bad'],
] as $badContext) {
    [$status,,$headers]=request('admin/update-order.php',array_merge([
        'csrf_token'=>'bad','order_id'=>(string)$batch[0],'status'=>'confirmed','return_to'=>'list'
    ],$badContext));
    check($status===303 && preg_match('~Location: [^\r\n]+/scr/admin/orders\.php\r?\n~',$headers), 'Invalid return context falls back to controlled list');
}
[$status,,$headers]=request('admin/update-order.php',[
    'csrf_token'=>'bad','order_id'=>(string)$batch[0],'status'=>'confirmed','return_to'=>'list',
    'list_context[q]'=>"https://example.com/\r\nX-Test:evil", 'list_context[url]'=>'https://example.com'
]);
check($status===303 && preg_match('~Location: [^\r\n]+/scr/admin/orders\.php\?~',$headers) && !str_contains($headers,"\r\nX-Test:"), 'Return keyword encoded; unknown URL field ignored');
echo 'Order list checks completed: '.($checks-$listChecksStart).PHP_EOL;
