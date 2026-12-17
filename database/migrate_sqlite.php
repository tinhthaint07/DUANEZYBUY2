<?php

require_once __DIR__ . '/../app/Models/Database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$sqlitePath = __DIR__ . '/../ezybuy.db';
if (!is_file($sqlitePath)) {
    throw new RuntimeException('SQLite source database was not found: ' . $sqlitePath);
}

$source = new PDO('sqlite:' . $sqlitePath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$target = Database::connect();
$tables = ['users', 'categories', 'products', 'orders', 'order_items', 'coupons', 'user_addresses'];
$target->beginTransaction();

try {
    foreach ($tables as $table) {
        $hasSourceTable = (bool)$source->query(
            "SELECT 1 FROM sqlite_master WHERE type='table' AND name=" . $source->quote($table)
        )->fetchColumn();
        if (!$hasSourceTable) {
            continue;
        }
        $sourceColumns = $source->query('PRAGMA table_info(`' . $table . '`)')->fetchAll(PDO::FETCH_COLUMN, 1);
        $targetColumns = $target->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll(PDO::FETCH_COLUMN);
        $columns = array_values(array_intersect($sourceColumns, $targetColumns));
        if (!$columns) {
            throw new RuntimeException('No shared columns found for table ' . $table . '.');
        }

        $quotedColumns = implode(', ', array_map(static function ($column) {
            return '`' . str_replace('`', '``', $column) . '`';
        }, $columns));
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $insert = $target->prepare(
            'INSERT IGNORE INTO `' . $table . '` (' . $quotedColumns . ') VALUES (' . $placeholders . ')'
        );
        $rows = $source->query('SELECT * FROM `' . $table . '`');
        $count = 0;
        while ($row = $rows->fetch()) {
            $insert->execute(array_map(static function ($column) use ($row) {
                return $row[$column];
            }, $columns));
            $count++;
        }
        fwrite(STDOUT, $table . ': ' . $count . " rows imported\n");
    }

    $target->commit();
} catch (Throwable $exception) {
    if ($target->inTransaction()) {
        $target->rollBack();
    }
    throw $exception;
}
