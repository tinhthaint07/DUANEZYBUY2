<?php

final class ProductModel
{
    public function __construct(private PDO $db)
    {
    }

    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM products WHERE id = ?');
        $statement->execute([$id]);
        $product = $statement->fetch();

        return $product ?: null;
    }

    public function findRelated(string $category, int $excludeId): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM products WHERE category = ? AND id != ? ORDER BY sold DESC LIMIT 4'
        );
        $statement->execute([$category, $excludeId]);

        return $statement->fetchAll();
    }

    public function searchSuggestions(string $query, string $category): array
    {
        $sql = 'SELECT id, name, category, price FROM products WHERE name LIKE ?';
        $parameters = ['%' . $query . '%'];

        if ($category !== '') {
            $sql .= ' AND category = ?';
            $parameters[] = $category;
        }

        $sql .= ' ORDER BY sold DESC, id DESC LIMIT 8';
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);
        $items = $statement->fetchAll();
        $fallback = false;

        if (!$items && $category !== '') {
            $statement = $this->db->prepare(
                'SELECT id, name, category, price FROM products WHERE name LIKE ? ORDER BY sold DESC, id DESC LIMIT 8'
            );
            $statement->execute(['%' . $query . '%']);
            $items = $statement->fetchAll();
            $fallback = (bool)$items;
        }

        return ['items' => $items, 'fallback' => $fallback];
    }
}
