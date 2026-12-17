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

        return $product ? product_apply_sale_expiry($product) : null;
    }

    public function findRelated(string $category, int $excludeId): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM products WHERE category = ? AND id != ? ORDER BY sold DESC LIMIT 4'
        );
        $statement->execute([$category, $excludeId]);

        return array_map('product_apply_sale_expiry', $statement->fetchAll());
    }

    public function saveReview(int $productId, int $userId, int $rating, string $comment): void
    {
        $existing = $this->db->prepare('SELECT id FROM product_reviews WHERE product_id = ? AND user_id = ?');
        $existing->execute([$productId, $userId]);
        if ($existing->fetchColumn()) {
            $statement = $this->db->prepare(
                'UPDATE product_reviews SET rating = ?, comment = ?, created = CURRENT_TIMESTAMP WHERE product_id = ? AND user_id = ?'
            );
            $statement->execute([$rating, $comment !== '' ? $comment : null, $productId, $userId]);
        } else {
            $statement = $this->db->prepare(
                'INSERT INTO product_reviews(product_id,user_id,rating,comment) VALUES(?,?,?,?)'
            );
            $statement->execute([$productId, $userId, $rating, $comment !== '' ? $comment : null]);
        }

        $summary = $this->reviewSummary($productId);
        $statement = $this->db->prepare('UPDATE products SET rating = ? WHERE id = ?');
        $statement->execute([$summary['average'], $productId]);
    }

    public function reviews(int $productId): array
    {
        $statement = $this->db->prepare(
            'SELECT r.rating, r.comment, r.created, u.name FROM product_reviews r '
            . 'JOIN users u ON u.id = r.user_id WHERE r.product_id = ? ORDER BY r.created DESC, r.id DESC LIMIT 20'
        );
        $statement->execute([$productId]);
        return $statement->fetchAll();
    }

    public function reviewSummary(int $productId): array
    {
        $statement = $this->db->prepare(
            'SELECT COALESCE(AVG(rating),0) AS average, COUNT(*) AS review_count FROM product_reviews WHERE product_id = ?'
        );
        $statement->execute([$productId]);
        $row = $statement->fetch() ?: [];
        return [
            'average' => round((float)($row['average'] ?? 0), 1),
            'count' => (int)($row['review_count'] ?? 0),
        ];
    }

    public function findUserReview(int $productId, int $userId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT rating, comment FROM product_reviews WHERE product_id = ? AND user_id = ?'
        );
        $statement->execute([$productId, $userId]);
        $review = $statement->fetch();
        return $review ?: null;
    }

    public function searchSuggestions(string $query, string $category): array
    {
        $sql = 'SELECT id, name, category, price, old_price, sale_ends_at FROM products WHERE name LIKE ?';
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
                'SELECT id, name, category, price, old_price, sale_ends_at FROM products '
                . 'WHERE name LIKE ? ORDER BY sold DESC, id DESC LIMIT 8'
            );
            $statement->execute(['%' . $query . '%']);
            $items = $statement->fetchAll();
            $fallback = (bool)$items;
        }

        $items = array_map(static function (array $product): array {
            $product = product_apply_sale_expiry($product);

            return [
                'id' => (int)$product['id'],
                'name' => $product['name'],
                'category' => $product['category'],
                'price' => (int)$product['price'],
            ];
        }, $items);

        return ['items' => $items, 'fallback' => $fallback];
    }
}
