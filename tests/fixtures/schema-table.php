<?php
// Test helper (CLI only): returns one CREATE TABLE statement from database/database-schema.sql, the schema snapshot that
// matches SHOW CREATE TABLE of the live database. Tests use it to add a table to their temporary database.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

function schema_table_sql(string $root, string $table): string
{
    $schema = (string) file_get_contents($root . '/database/database-schema.sql');
    if (preg_match('/CREATE TABLE `' . preg_quote($table, '/') . '` \([\s\S]*?\) ENGINE=InnoDB[^;]*;/', $schema, $match) !== 1) {
        throw new RuntimeException('database/database-schema.sql has no table ' . $table);
    }
    return $match[0];
}
