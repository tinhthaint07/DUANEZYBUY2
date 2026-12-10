<?php

final class AdminModel
{
    public function __construct(private PDO $db)
    {
    }

    public function deleteProduct(int $id): void
    {
        $this->db->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
    }

    public function createCoupon(array $coupon): void
    {
        $this->db->prepare(
            'INSERT INTO coupons(code,discount_type,discount_value,min_subtotal,max_discount,starts_at,expires_at) '
            . 'VALUES(?,?,?,?,?,?,?)'
        )->execute([
            $coupon['code'],
            $coupon['discount_type'],
            $coupon['discount_value'],
            $coupon['min_subtotal'],
            $coupon['max_discount'],
            $coupon['starts_at'],
            $coupon['expires_at'],
        ]);
    }

    public function toggleCoupon(int $id): void
    {
        $this->db->prepare(
            'UPDATE coupons SET active = CASE WHEN active = 1 THEN 0 ELSE 1 END WHERE id = ?'
        )->execute([$id]);
    }

    public function deleteCoupon(int $id): void
    {
        $this->db->prepare('DELETE FROM coupons WHERE id = ?')->execute([$id]);
    }

    public function updateOrderStatus(int $id, string $status): void
    {
        $this->db->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
    }

    public function createProduct(array $product): void
    {
        $this->db->prepare(
            'INSERT INTO products(name,category,price,old_price,sale_ends_at,icon,description,rating,sold,image) '
            . 'VALUES(?,?,?,?,?,?,?,?,?,NULL)'
        )->execute([
            $product['name'],
            $product['category'],
            $product['price'],
            $product['old_price'],
            $product['sale_ends_at'],
            $product['icon'],
            $product['description'],
            $product['rating'],
            $product['sold'],
        ]);
    }

    public function updateProduct(int $id, array $product): void
    {
        $this->db->prepare(
            'UPDATE products SET name=?,category=?,price=?,old_price=?,sale_ends_at=?,icon=?,description=?,rating=?,sold=? WHERE id=?'
        )->execute([
            $product['name'],
            $product['category'],
            $product['price'],
            $product['old_price'],
            $product['sale_ends_at'],
            $product['icon'],
            $product['description'],
            $product['rating'],
            $product['sold'],
            $id,
        ]);
    }

    public function findProduct(int $id): array|false
    {
        $statement = $this->db->prepare('SELECT * FROM products WHERE id = ?');
        $statement->execute([$id]);
        $product = $statement->fetch();

        return $product ? product_apply_sale_expiry($product) : false;
    }

    public function products(): array
    {
        $products = $this->db->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();

        return array_map('product_apply_sale_expiry', $products);
    }

    public function recentOrders(): array
    {
        return $this->db->query('SELECT * FROM orders ORDER BY id DESC LIMIT 50')->fetchAll();
    }

    public function coupons(): array
    {
        return $this->db->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll();
    }

    public function statistics(): array|false
    {
        return $this->db->query(
            "SELECT
                (SELECT COUNT(*) FROM products) AS product_count,
                (SELECT COUNT(*) FROM orders) AS order_count,
                (SELECT COALESCE(SUM(total), 0) FROM orders WHERE status != 'Đã hủy') AS revenue"
        )->fetch();
    }
}
