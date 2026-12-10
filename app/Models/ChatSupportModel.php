<?php

final class ChatSupportModel
{
    public function __construct(private PDO $db)
    {
    }

    public function discountedProducts(int $limit = 4): array
    {
        $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d H:i:s');

        return $this->fetchProducts(
            'SELECT * FROM products WHERE old_price > price '
            . 'AND (sale_ends_at IS NULL OR sale_ends_at > ?) '
            . 'ORDER BY (old_price-price)*100.0/old_price DESC',
            $limit,
            [$now]
        );
    }

    public function bestSellingProducts(int $limit = 4): array
    {
        return $this->fetchProducts('SELECT * FROM products ORDER BY sold DESC', $limit);
    }

    public function newestProducts(int $limit = 4): array
    {
        return $this->fetchProducts('SELECT * FROM products ORDER BY id DESC', $limit);
    }

    public function orderForUser(int $orderId, int $userId): array|false
    {
        $statement = $this->db->prepare(
            'SELECT id,total,address,status,payment_method,payment_status,created '
            . 'FROM orders WHERE id=? AND user_id=?'
        );
        $statement->execute([$orderId, $userId]);

        return $statement->fetch();
    }

    public function recentOrdersForUser(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT id,total,status,payment_status,created FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 5'
        );
        $statement->execute([$userId]);

        return $statement->fetchAll();
    }

    public function searchableProducts(): array
    {
        return array_map(
            'product_apply_sale_expiry',
            $this->db->query('SELECT * FROM products')->fetchAll()
        );
    }

    private function fetchProducts(string $sql, int $limit, array $parameters = []): array
    {
        $sql .= ' LIMIT ' . max(1, min(10, $limit));
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);

        $products = array_map('product_apply_sale_expiry', $statement->fetchAll());

        return array_map(static function (array $product): array {
            return [
                'id' => (int)$product['id'],
                'name' => $product['name'],
                'price' => (int)$product['price'],
            ];
        }, $products);
    }
}
