<?php
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) exit("Use --isolated\n");
define('MOTOPARTS_MVC_ENTRY', true);
require dirname(__DIR__).'/scr/backend/bootstrap.php';
try { require dirname(__DIR__).'/scr/backend/config/database.php'; }
catch (\Throwable $e) { fwrite(STDERR, "Cannot connect to MySQL; start XAMPP MySQL and rerun. No checks executed.\n"); exit(1); }
$live=$conn; $name='motoparts_test_'.bin2hex(random_bytes(6)); $created=false; $checks=0;
function bestCheck($ok) { global $checks; if(!$ok) throw new RuntimeException('Check '.($checks+1)); $checks++; }
try {
    $live->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4"); $created=true;
    $db=new mysqli($host,$username,$password,$name); $db->set_charset('utf8mb4');
    foreach(['danh_muc','san_pham','nguoi_dung','don_hang','chi_tiet_don_hang'] as $table) $db->query($live->query('SHOW CREATE TABLE '.$table)->fetch_row()[1]);
    $model=new \MotoParts\App\Models\Dashboard($db);
    bestCheck($model->bestSelling('2025-01-01','2025-01-31')===[]);
    $db->query("INSERT INTO danh_muc(id,name) VALUES(1,'Fixture')");
    for($i=1;$i<=12;$i++) $db->query("INSERT INTO san_pham(id,category_id,name,price,stock) VALUES($i,1,'Same name',999999,10)");
    $db->query("INSERT INTO don_hang(id,fullname,phone,address,total,status,created_at) VALUES
        (1,'Fixture','0900000000','Fixture',1,'completed','2025-01-01 00:00:00'),
        (2,'Fixture','0900000000','Fixture',1,'completed','2025-01-31 23:59:59'),
        (3,'Fixture','0900000000','Fixture',1,'pending','2025-01-10 12:00:00'),
        (4,'Fixture','0900000000','Fixture',1,'cancelled','2025-01-10 12:00:00'),
        (5,'Fixture','0900000000','Fixture',1,'completed','2025-02-01 00:00:00')");
    $db->query('INSERT INTO chi_tiet_don_hang(order_id,product_id,quantity,price) VALUES (1,1,2,10.10),(2,1,3,20.20),(1,2,5,30.00),(1,3,6,0),(3,4,999,999),(4,4,999,999),(5,4,999,999)');
    for($i=4;$i<=12;$i++) $db->query("INSERT INTO chi_tiet_don_hang(order_id,product_id,quantity,price) VALUES(1,$i,1,1)");
    $rows=$model->bestSelling('2025-01-01','2025-01-31');
    bestCheck(count($rows)===10);
    bestCheck(array_map('intval',array_column($rows,'product_id'))===[3,2,1,4,5,6,7,8,9,10]);
    bestCheck((int)$rows[2]['sold']===5 && $rows[2]['revenue']==='80.80');
    bestCheck($rows[1]['revenue']==='150.00' && (int)$rows[0]['sold']===6);
    bestCheck($rows[3]['revenue']==='1.00' && (int)$rows[3]['sold']===1);
    $db->query('UPDATE san_pham SET price=123 WHERE id=1');
    bestCheck($model->bestSelling('2025-01-01','2025-01-31')===$rows);
    bestCheck(count($model->bestSelling('2025-01-31','2025-01-31'))===1);
    bestCheck($model->bestSelling('2025-01-02','2025-01-30')===[]);
    bestCheck((int)$model->bestSelling('2025-02-01','2025-02-01')[0]['sold']===999);
    foreach(['day','month','year'] as $period) {
        [$filters,$error]=\MotoParts\App\Controllers\Admin\DashboardController::revenueFilters(['from'=>'2025-01-01','to'=>'2025-01-31','period'=>$period]);
        bestCheck($error==='' && $model->bestSelling($filters['from'],$filters['to'])===$rows);
    }
    echo "$checks/$checks isolated best-selling checks PASS\n";
} finally { if($created) $live->query("DROP DATABASE `$name`"); }
