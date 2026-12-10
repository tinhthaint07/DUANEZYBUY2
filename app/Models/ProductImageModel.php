<?php

final class ProductImageModel
{
    public function __construct(private PDO $db)
    {
    }

    public function productsInCategory(string $category): array
    {
        $conditions = [];
        $parameters = [];
        if ($category !== '') {
            $conditions[] = 'category = ?';
            $parameters[] = $category;
        }

        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $statement = $this->db->prepare('SELECT * FROM products' . $where . ' ORDER BY category, id');
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function updateProductImage(string $path, int $productId): void
    {
        $this->db->prepare('UPDATE products SET image = ? WHERE id = ?')->execute([$path, $productId]);
    }
}
