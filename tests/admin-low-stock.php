<?php
if (PHP_SAPI !== 'cli' || !in_array('--isolated', $argv, true)) exit("Use --isolated\n");
define('MOTOPARTS_MVC_ENTRY', true);
require dirname(__DIR__).'/scr/backend/bootstrap.php';
require dirname(__DIR__).'/scr/backend/config/database.php';
$live=$conn; $name='motoparts_test_'.bin2hex(random_bytes(6)); $created=false; $checks=0;
function checkStock($ok) { global $checks; if(!$ok) throw new RuntimeException('Stock check failed: '.($checks+1)); $checks++; }
try {
    $live->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4"); $created=true;
    $db=new mysqli($host,$username,$password,$name); $db->set_charset('utf8mb4');
    foreach(['categories','products','users','orders'] as $table) $db->query($live->query('SHOW CREATE TABLE '.$table)->fetch_row()[1]);
    $model=new \MotoParts\App\Models\Dashboard($db);
    $stats=$model->statistics();
    checkStock((int)$stats['out_of_stock_count']===0 && (int)$stats['low_stock_count']===0 && !$model->restockProducts());
    $db->query("INSERT INTO categories(id,name) VALUES(1,'Fixture')");
    $insert=$db->prepare('INSERT INTO products(category_id,name,price,stock) VALUES(1,?,10,?)');
    foreach([6,5,1,0,0,2,3,4,1,5,2,0,6] as $i=>$stock) { $label='Fixture '.$i; $insert->bind_param('si',$label,$stock); $insert->execute(); }
    $stats=$model->statistics();
    checkStock((int)$stats['out_of_stock_count']===3);
    checkStock((int)$stats['low_stock_count']===8);
    $rows=$model->restockProducts(); checkStock(count($rows)===10);
    checkStock(array_map('intval',array_column($rows,'stock'))===[0,0,0,1,1,2,2,3,4,5]);
    $expected=$db->query('SELECT id FROM products WHERE stock BETWEEN 0 AND 5 ORDER BY stock,id LIMIT 10')->fetch_all(MYSQLI_ASSOC);
    checkStock(array_map('intval',array_column($rows,'id'))===array_map('intval',array_column($expected,'id')));
    foreach([0=>'bg-danger',1=>'bg-warning text-dark',5=>'bg-warning text-dark',6=>'bg-success'] as $stock=>$class) checkStock(\MotoParts\App\Models\Product::stockBadge($stock)[1]===$class);
    checkStock(\MotoParts\App\Models\Product::stockBadge(null)[1]==='bg-secondary');
    checkStock((string)$stats['revenue']==='0.00' || (string)$stats['revenue']==='0');
    echo "$checks/$checks isolated low-stock checks PASS\n";
} finally { if($created) $live->query("DROP DATABASE `$name`"); }
