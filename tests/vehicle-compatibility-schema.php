<?php
$root = dirname(__DIR__);
$sql = file_get_contents($root . '/docs/migrations/phase-23-vehicle-compatibility.sql');
$checks = [
    'creates vehicle brands' => preg_match('/CREATE TABLE IF NOT EXISTS `vehicle_brands`/i', $sql) === 1,
    'creates vehicle models' => preg_match('/CREATE TABLE IF NOT EXISTS `vehicle_models`/i', $sql) === 1,
    'creates vehicle years' => preg_match('/CREATE TABLE IF NOT EXISTS `vehicle_years`/i', $sql) === 1,
    'creates product compatibility' => preg_match('/CREATE TABLE IF NOT EXISTS `product_vehicle_compatibility`/i', $sql) === 1,
    'unique brand name' => str_contains($sql, 'UNIQUE KEY `uq_vehicle_brands_name` (`name`)'),
    'unique model per brand' => str_contains($sql, 'UNIQUE KEY `uq_vehicle_models_brand_name` (`brand_id`, `name`)'),
    'unique year per model' => str_contains($sql, 'UNIQUE KEY `uq_vehicle_years_model_year` (`model_id`, `year`)'),
    'unique product compatibility' => str_contains($sql, 'UNIQUE KEY `uq_product_vehicle_year` (`product_id`, `vehicle_year_id`)'),
    'product foreign key' => str_contains($sql, 'REFERENCES `products` (`id`)'),
    'no destructive statements' => preg_match('/\b(DROP|TRUNCATE|DELETE|ALTER)\s+TABLE\b/i', $sql) !== 1,
    'does not repurpose product brand' => !preg_match('/ALTER\s+TABLE\s+`?products`?.*\bbrand\b/is', $sql),
];
$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' ' . $label . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' schema checks, ' . $failed . ' failed' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
