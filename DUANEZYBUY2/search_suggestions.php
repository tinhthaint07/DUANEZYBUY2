<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

$query = trim($_GET['q'] ?? '');
$category = trim($_GET['cat'] ?? '');

if (strlen($query) > 300) {
    echo json_encode(['items' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$items = [];
$fallback = false;
$queryLength = function_exists('mb_strlen') ? mb_strlen($query, 'UTF-8') : strlen($query);
if ($queryLength >= 2) {
    $sql = 'SELECT id, name, category, price FROM products WHERE name LIKE ?';
    $args = ['%' . $query . '%'];

    if ($category !== '') {
        $sql .= ' AND category = ?';
        $args[] = $category;
    }

    $sql .= ' ORDER BY sold DESC, id DESC LIMIT 8';
    $statement = $db->prepare($sql);
    $statement->execute($args);
    $items = $statement->fetchAll(PDO::FETCH_ASSOC);

    if (!$items && $category !== '') {
        $statement = $db->prepare('SELECT id, name, category, price FROM products WHERE name LIKE ? ORDER BY sold DESC, id DESC LIMIT 8');
        $statement->execute(['%' . $query . '%']);
        $items = $statement->fetchAll(PDO::FETCH_ASSOC);
        $fallback = (bool)$items;
    }
}

echo json_encode(['items' => $items, 'fallback' => $fallback], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
