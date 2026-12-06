<?php
declare(strict_types=1);

/**
 * Exports the live database to sql/portfolio_crud.sql.
 *
 *   php tools/export_database.php
 *
 * Works against localhost or a hosted MySQL, because it reuses config.php.
 * The output is a portable dump: table structure plus data, no CREATE DATABASE,
 * so it imports into Aiven, RDS or a fresh local schema without edits.
 */

require __DIR__ . '/../lib/db.php';

$out = __DIR__ . '/../sql/portfolio_crud.sql';
@mkdir(dirname($out), 0775, true);

$pdo = db();
$pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
// Managed MySQL (Aiven) often runs with ANSI_QUOTES, which makes SHOW CREATE TABLE
// emit "identifier" instead of `identifier`. Clear it so the dump is portable.
$pdo->exec("SET SESSION sql_mode = ''");

$config = require __DIR__ . '/../config.php';
$sourceHost = $config['db']['host'];

$tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")
    ->fetchAll(PDO::FETCH_COLUMN);

sort($tables);

$sql  = "-- Portfolio Manager database export\n";
$sql .= '-- Generated: ' . date('Y-m-d H:i:s') . " UTC\n";
$sql .= "-- Source: " . $sourceHost . "\n";
$sql .= "-- Import: mysql -u USER -p DATABASE < sql/portfolio_crud.sql\n\n";
$sql .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

foreach ($tables as $table) {
    $create = $pdo->query('SHOW CREATE TABLE `' . str_replace('`', '', $table) . '`')
        ->fetch(PDO::FETCH_NUM);
    $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
    $sql .= $create[1] . ";\n\n";

    $rows = $pdo->query('SELECT * FROM `' . str_replace('`', '', $table) . '`')
        ->fetchAll(PDO::FETCH_ASSOC);

    if ($rows === []) {
        continue;
    }

    $columns = array_keys($rows[0]);
    $columnList = '`' . implode('`, `', $columns) . '`';

    foreach ($rows as $row) {
        $values = [];
        foreach ($columns as $column) {
            $value = $row[$column];
            $values[] = $value === null ? 'NULL' : $pdo->quote((string) $value);
        }
        $sql .= "INSERT INTO `{$table}` ({$columnList}) VALUES (" . implode(', ', $values) . ");\n";
    }
    $sql .= "\n";
}

$sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";

file_put_contents($out, $sql);
printf("Wrote %s (%d bytes, %d table(s))\n", $out, strlen($sql), count($tables));

