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

    public function saveGallery(int $productId, array $paths): void
    {
        $existing = $this->gallery($productId) ?: [];
        foreach ([1,2,3,4] as $slot) {
            if (!isset($paths[$slot]) && empty($existing["image_$slot"])) {
                $paths[$slot] = null;
            } elseif (!isset($paths[$slot])) {
                $paths[$slot] = $existing["image_$slot"];
            }
        }
        $values = [
            $productId,
            $paths[1] ?? null,
            $paths[2] ?? null,
            $paths[3] ?? null,
            $paths[4] ?? null,
        ];
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $this->db->prepare(
                'INSERT INTO product_images(product_id,image_1,image_2,image_3,image_4) VALUES(?,?,?,?,?) '
                . 'ON CONFLICT(product_id) DO UPDATE SET image_1=excluded.image_1,image_2=excluded.image_2,image_3=excluded.image_3,image_4=excluded.image_4'
            )->execute($values);
        } else {
            $this->db->prepare(
                'INSERT INTO product_images(product_id,image_1,image_2,image_3,image_4) VALUES(?,?,?,?,?) '
                . 'ON DUPLICATE KEY UPDATE image_1=VALUES(image_1),image_2=VALUES(image_2),image_3=VALUES(image_3),image_4=VALUES(image_4)'
            )->execute($values);
        }
    }

    public function gallery(int $productId): ?array
    {
        $statement = $this->db->prepare('SELECT image_1,image_2,image_3,image_4 FROM product_images WHERE product_id=?');
        $statement->execute([$productId]);
        $row = $statement->fetch();
        return $row ?: null;
    }
}
