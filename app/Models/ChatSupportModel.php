<?php

final class ChatSupportModel
{
    public function __construct(private PDO $db)
    {
    }

    public function discountedProducts(int $limit = 4): array
    {
        return $this->fetchProducts(
            'SELECT id,name,price FROM products WHERE old_price > 0 '
            . 'ORDER BY (old_price-price)*100.0/old_price DESC',
            $limit
        );
    }

    public function bestSellingProducts(int $limit = 4): array
    {
        return $this->fetchProducts('SELECT id,name,price FROM products ORDER BY sold DESC', $limit);
    }

    public function newestProducts(int $limit = 4): array
    {
        return $this->fetchProducts('SELECT id,name,price FROM products ORDER BY id DESC', $limit);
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
        return $this->db->query(
            'SELECT id,name,category,price,old_price,description,sold FROM products'
        )->fetchAll();
    }

    private function fetchProducts(string $sql, int $limit): array
    {
        $sql .= ' LIMIT ' . max(1, min(10, $limit));
        $statement = $this->db->prepare($sql);
        $statement->execute();

        return $statement->fetchAll();
    }
}
