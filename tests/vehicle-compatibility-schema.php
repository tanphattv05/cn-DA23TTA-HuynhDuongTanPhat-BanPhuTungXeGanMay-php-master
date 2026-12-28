<?php
// Vehicle compatibility schema (phases 23, 26, 47, 51, 59), checked in database/database-schema.sql: the migration files
// were removed after phase 59, the schema snapshot (= SHOW CREATE TABLE of the live database) is the reference.
// No database touched.
$root = dirname(__DIR__);
$schema = (string) file_get_contents($root . '/database/database-schema.sql');
$table = static function (string $name) use ($schema): string {
    return preg_match('/CREATE TABLE `' . $name . '` \([\s\S]*?\) ENGINE=InnoDB[^;]*;/', $schema, $m) === 1 ? $m[0] : '';
};
$brands = $table('hang_xe');
$models = $table('dong_xe');
$links = $table('xe_tuong_thich');
$checks = [
    'creates vehicle brands (hang_xe)' => $brands !== '',
    'creates vehicle models (dong_xe)' => $models !== '',
    'creates product compatibility (xe_tuong_thich)' => $links !== '',
    'unique brand name' => str_contains($brands, 'UNIQUE KEY `uq_vehicle_brands_name` (`name`)'),
    'unique model per brand' => str_contains($models, 'UNIQUE KEY `uq_vehicle_models_brand_name` (`brand_id`,`name`)'),
    'model belongs to a brand, brand delete restricted' => preg_match('/FOREIGN KEY \(`brand_id`\) REFERENCES `hang_xe` \(`id`\) ON UPDATE CASCADE\r?\n/', $models) === 1,
    'phase 26: no vehicle years table' => !str_contains($schema, 'vehicle_years') && !str_contains($schema, 'nam_xe'),
    'phase 26: one link per (product, model)' => str_contains($links, 'UNIQUE KEY `uq_product_vehicle_model` (`product_id`,`vehicle_model_id`)'),
    'phase 26: product FK cascades' => str_contains($links, 'FOREIGN KEY (`product_id`) REFERENCES `san_pham` (`id`) ON DELETE CASCADE ON UPDATE CASCADE'),
    'phase 26: model FK restricts delete' => preg_match('/FOREIGN KEY \(`vehicle_model_id`\) REFERENCES `dong_xe` \(`id`\) ON UPDATE CASCADE\r?\n/', $links) === 1,
    'phase 47: models can be hidden' => str_contains($models, '`is_hidden` tinyint(1) NOT NULL DEFAULT 0,'),
    'phase 59: brands can be hidden' => str_contains($brands, '`is_hidden` tinyint(1) NOT NULL DEFAULT 0,'),
    'product brand column kept separate from vehicle brands' => preg_match('/CREATE TABLE `san_pham` \([^;]*`brand` varchar/s', $schema) === 1
        && !preg_match('/CREATE TABLE `san_pham` \([^;]*REFERENCES `hang_xe`/s', $schema),
    'schema file has DDL only (no data or destructive statements)' => preg_match('/^\s*(INSERT|UPDATE|DELETE|DROP|TRUNCATE|ALTER|REPLACE)\b/im', preg_replace('/^--.*$/m', '', $schema)) !== 1,
];
$failed = 0;
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS' : 'FAIL') . ' ' . $label . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($checks) . ' schema checks, ' . $failed . ' failed' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
