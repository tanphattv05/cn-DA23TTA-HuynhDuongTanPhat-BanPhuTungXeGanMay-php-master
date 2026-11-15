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
// Phase 26 migration: years removed, compatibility per (product, model).
$v26 = file_get_contents($root . '/docs/migrations/phase-26-remove-vehicle-years.sql');
$checks += [
    'phase 26: new table keyed by product and model' => str_contains($v26, 'UNIQUE KEY `uq_product_vehicle_model` (`product_id`,`vehicle_model_id`)'),
    'phase 26: product FK cascades' => str_contains($v26, 'FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE'),
    'phase 26: model FK restricts delete' => preg_match('/FOREIGN KEY \(`vehicle_model_id`\) REFERENCES `vehicle_models` \(`id`\) ON UPDATE CASCADE\r?\n/', $v26) === 1,
    'phase 26: one link per distinct (product, model)' => str_contains($v26, 'GROUP BY c.product_id, y.model_id'),
    'phase 26: guard stops a second run' => str_contains($v26, "TABLE_NAME = 'vehicle_years'") && str_contains($v26, 'SIGNAL SQLSTATE'),
    'phase 26: copy verified, rollback on mismatch' => str_contains($v26, 'copied <> @before_pairs') && str_contains($v26, 'ROLLBACK;'),
    'phase 26: atomic table swap before drops' => strpos($v26, 'RENAME TABLE product_vehicle_compatibility TO') < strpos($v26, 'DROP TABLE vehicle_years'),
    'phase 26: drops only the old link table and vehicle_years' => preg_match_all('/^DROP TABLE (\w+)/m', $v26, $drops) === 2 && $drops[1] === ['product_vehicle_compatibility_old_years', 'vehicle_years'],
    'phase 26: no other data deleted' => preg_match('/\b(DELETE\s+FROM|TRUNCATE|UPDATE\s+`?\w+`?\s+SET)\b/i', preg_replace('/^--.*$/m', '', $v26)) !== 1,
    'phase 26: prints counts before and after' => str_contains($v26, 'truoc_lien_ket_theo_doi') && str_contains($v26, 'sau_lien_ket_theo_dong'),
];
$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' ' . $label . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' schema checks, ' . $failed . ' failed' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
