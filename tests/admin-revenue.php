<?php
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) exit("Use --isolated\n");
define('MOTOPARTS_MVC_ENTRY', true);
require dirname(__DIR__).'/scr/backend/bootstrap.php';
require dirname(__DIR__).'/scr/backend/config/database.php';
$live=$conn; $name='motoparts_test_'.bin2hex(random_bytes(6)); $created=false; $checks=0;
function revenueCheck($ok) { global $checks; if (!$ok) throw new RuntimeException('Check '.($checks+1)); $checks++; }
try {
    $live->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4"); $created=true;
    $db=new mysqli($host,$username,$password,$name);
    foreach(['nguoi_dung','don_hang'] as $table) $db->query($live->query('SHOW CREATE TABLE '.$table)->fetch_row()[1]);
    $model=new \MotoParts\App\Models\Dashboard($db);
    $report=$model->revenueReport('2025-01-01','2026-12-31','day');
    revenueCheck(!$report['rows'] && (int)$report['totals']['order_count']===0 && (float)$report['totals']['revenue']===0.0);
    $stmt=$db->prepare("INSERT INTO don_hang(fullname,phone,address,total,status,created_at) VALUES('Fixture','0900000000','Fixture',?,?,?)");
    foreach ([['10.10','completed','2025-01-01 00:00:00'],['20.20','completed','2025-01-01 23:59:59'],['0.00','completed','2025-02-01 00:00:00'],['100.00','completed','2026-01-01 00:00:00'],['999.00','pending','2025-01-01 10:00:00'],['888.00','cancelled','2025-01-01 12:00:00']] as [$money,$status,$date]) { $stmt->bind_param('sss',$money,$status,$date); $stmt->execute(); }
    $r=$model->revenueReport('2025-01-01','2026-12-31','day');
    revenueCheck($r['totals']['revenue']==='130.30' && (int)$r['totals']['order_count']===4);
    revenueCheck(count($r['rows'])===3 && $r['rows'][0]['revenue']==='30.30' && (int)$r['rows'][0]['order_count']===2);
    $r=$model->revenueReport('2025-01-01','2025-01-01','day'); revenueCheck($r['totals']['revenue']==='30.30');
    $r=$model->revenueReport('2025-01-02','2025-01-31','day'); revenueCheck(!$r['rows'] && (int)$r['totals']['order_count']===0);
    $r=$model->revenueReport('2025-02-01','2025-02-01','day'); revenueCheck(count($r['rows'])===1 && $r['totals']['revenue']==='0.00' && (int)$r['totals']['order_count']===1);
    $r=$model->revenueReport('2025-01-01','2026-12-31','month'); revenueCheck(array_column($r['rows'],'period')===['2025-01','2025-02','2026-01']);
    $r=$model->revenueReport('2025-01-01','2026-12-31','year'); revenueCheck(count($r['rows'])===2 && $r['rows'][0]['revenue']==='30.30' && (int)$r['rows'][0]['order_count']===3);
    foreach ([['from'=>'2025-02-29'],['from'=>''],['to'=>['bad']],['from'=>'2026-12-31','to'=>'2025-01-01'],['period'=>'bad'],['from'=>"' OR 1=1"]] as $bad) {
        [, $error]=\MotoParts\App\Controllers\Admin\DashboardController::revenueFilters($bad); revenueCheck($error!=='');
    }
    [, $error]=\MotoParts\App\Controllers\Admin\DashboardController::revenueFilters(['from'=>'2024-02-29','to'=>'2024-02-29','period'=>'month']); revenueCheck($error==='');
    echo "$checks/$checks isolated revenue checks PASS\n";
} finally { if($created) $live->query("DROP DATABASE `$name`"); }
