<?php

require_once __DIR__ . '/../app/Models/Database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$db = Database::connect();
if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
    throw new RuntimeException('This migration requires the MySQL database driver.');
}

$column = $db->query("SHOW COLUMNS FROM products LIKE 'sale_ends_at'")->fetch();
if ($column) {
    fwrite(STDOUT, "Product sale deadlines are already enabled.\n");
    exit;
}

$db->exec('ALTER TABLE products ADD COLUMN sale_ends_at DATETIME NULL AFTER old_price');
fwrite(STDOUT, "Added products.sale_ends_at.\n");
