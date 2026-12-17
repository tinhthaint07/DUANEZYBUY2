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

    public function updateOrder(int $id, string $status, string $paymentStatus): void
    {
        $this->db->prepare('UPDATE orders SET status = ?, payment_status = ? WHERE id = ?')
            ->execute([$status, $paymentStatus, $id]);
    }

    public function createProduct(array $product): int
    {
        $categoryId = $this->categoryIdByName($product['category']);
        $statement = $this->db->prepare(
            'INSERT INTO products(name,category_id,category,shop_name,price,old_price,sale_ends_at,icon,description,rating,sold,image) '
            . 'VALUES(?,?,?,?,?,?,?,?,?,?,?,NULL)'
        );
        $statement->execute([
            $product['name'],
            $categoryId,
            $product['category'],
            $product['shop_name'],
            $product['price'],
            $product['old_price'],
            $product['sale_ends_at'],
            $product['icon'],
            $product['description'],
            $product['rating'],
            $product['sold'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateProduct(int $id, array $product): void
    {
        $categoryId = $this->categoryIdByName($product['category']);
        $this->db->prepare(
            'UPDATE products SET name=?,category_id=?,category=?,shop_name=?,price=?,old_price=?,sale_ends_at=?,icon=?,description=?,rating=?,sold=? WHERE id=?'
        )->execute([
            $product['name'],
            $categoryId,
            $product['category'],
            $product['shop_name'],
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

    public function categoriesWithCounts(): array
    {
        return $this->db->query(
            'SELECT c.id, c.name, c.slug, c.icon, c.sort_order, '
            . '(SELECT COUNT(*) FROM products p WHERE p.category_id = c.id OR (p.category_id IS NULL AND p.category = c.name)) AS product_count '
            . 'FROM categories c ORDER BY c.sort_order ASC, c.id ASC'
        )->fetchAll();
    }

    public function findCategory(int $id): array|false
    {
        $statement = $this->db->prepare('SELECT * FROM categories WHERE id = ?');
        $statement->execute([$id]);

        return $statement->fetch();
    }

    public function createCategory(string $name, string $slug, string $icon, int $sortOrder): void
    {
        $this->db->prepare('INSERT INTO categories(name, slug, icon, sort_order) VALUES(?, ?, ?, ?)')
            ->execute([$name, $slug, $icon, $sortOrder]);
    }

    public function updateCategory(int $id, string $name, string $slug, string $icon, int $sortOrder): void
    {
        $existing = $this->findCategory($id);
        if (!$existing) {
            throw new RuntimeException('Không tìm thấy danh mục cần cập nhật.');
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE categories SET name = ?, slug = ?, icon = ?, sort_order = ? WHERE id = ?')
                ->execute([$name, $slug, $icon, $sortOrder, $id]);
            $this->db->prepare('UPDATE products SET category = ?, category_id = ? WHERE category_id = ? OR category = ?')
                ->execute([$name, $id, $id, $existing['name']]);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function deleteCategory(int $id): bool
    {
        $category = $this->findCategory($id);
        if (!$category) {
            return false;
        }

        $countStmt = $this->db->prepare(
            'SELECT COUNT(*) FROM products WHERE category_id = ? OR category = ?'
        );
        $countStmt->execute([$id, $category['name']]);
        if ((int)$countStmt->fetchColumn() > 0) {
            return false;
        }

        $this->db->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        return true;
    }

    public function recentOrders(): array
    {
        return $this->db->query('SELECT * FROM orders ORDER BY id DESC LIMIT 50')->fetchAll();
    }

    public function orderItemsForOrders(array $orders): array
    {
        if (!$orders) {
            return [];
        }

        $orderIds = array_map(static fn(array $order): int => (int)$order['id'], $orders);
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $statement = $this->db->prepare(
            'SELECT oi.order_id, oi.product_id, oi.qty, oi.price, p.name AS product_name '
            . 'FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id '
            . "WHERE oi.order_id IN ($placeholders) ORDER BY oi.order_id DESC, oi.product_id ASC"
        );
        $statement->execute($orderIds);

        $grouped = [];
        foreach ($statement->fetchAll() as $row) {
            $grouped[(int)$row['order_id']][] = $row;
        }
        return $grouped;
    }

    public function coupons(): array
    {
        return $this->db->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll();
    }

    public function usersWithStats(): array
    {
        return $this->db->query(
            'SELECT u.id, u.name, u.email, u.role, u.status, u.created, u.staff_application_status, '
            . '(SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count '
            . 'FROM users u ORDER BY u.id DESC'
        )->fetchAll();
    }

    public function profileApplications(): array
    {
        return $this->db->query(
            'SELECT sa.id,sa.user_id,sa.shop_name,sa.phone,sa.address,sa.status,sa.created,'
            . 'u.name,u.email,u.role,u.status AS account_status '
            . 'FROM seller_applications sa JOIN users u ON u.id=sa.user_id ORDER BY sa.created DESC'
        )->fetchAll();
    }

    public function customerProfiles(): array
    {
        return $this->db->query(
            'SELECT u.id,u.name,u.email,u.role,u.status,u.created,u.staff_application_status,'
            . '(SELECT COUNT(*) FROM orders o WHERE o.user_id=u.id) AS order_count '
            . 'FROM users u ORDER BY u.created DESC,u.id DESC'
        )->fetchAll();
    }

    public function addressesForProfiles(array $userIds): array
    {
        if (!$userIds) return [];
        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $statement = $this->db->prepare(
            'SELECT user_id,recipient_name,phone,address_line,province,ward,is_default '
            . "FROM user_addresses WHERE user_id IN ($placeholders) ORDER BY user_id,is_default DESC,id DESC"
        );
        $statement->execute($userIds);
        $result = [];
        foreach ($statement->fetchAll() as $address) $result[(int)$address['user_id']][] = $address;
        return $result;
    }

    public function findUser(int $id): array|false
    {
        $statement = $this->db->prepare('SELECT id, name, email, role, status, created FROM users WHERE id = ?');
        $statement->execute([$id]);

        return $statement->fetch();
    }

    public function createUserByAdmin(string $name, string $email, string $passwordHash, string $role): int
    {
        $this->db->prepare(
            'INSERT INTO users(name, email, password, role, status) VALUES(?, ?, ?, ?, 1)'
        )->execute([$name, $email, $passwordHash, $role]);
        return (int)$this->db->lastInsertId();
    }

    public function assignStaffPermissions(int $userId, array $categoryIds, array $productIds): void
    {
        $this->db->prepare('DELETE FROM staff_category_permissions WHERE user_id = ?')->execute([$userId]);
        $this->db->prepare('DELETE FROM staff_product_permissions WHERE user_id = ?')->execute([$userId]);
        $categoryStmt = $this->db->prepare('INSERT IGNORE INTO staff_category_permissions(user_id,category_id) VALUES(?,?)');
        foreach ($categoryIds as $categoryId) $categoryStmt->execute([$userId, (int)$categoryId]);
        $productStmt = $this->db->prepare('INSERT IGNORE INTO staff_product_permissions(user_id,product_id) VALUES(?,?)');
        foreach ($productIds as $productId) $productStmt->execute([$userId, (int)$productId]);
    }

    public function staffCategoryIds(int $userId): array
    {
        $statement = $this->db->prepare('SELECT category_id FROM staff_category_permissions WHERE user_id = ?');
        $statement->execute([$userId]);
        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function staffProductIds(int $userId): array
    {
        $statement = $this->db->prepare('SELECT product_id FROM staff_product_permissions WHERE user_id = ?');
        $statement->execute([$userId]);
        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function approveStaffApplication(int $userId): void
    {
        $this->db->prepare("UPDATE users SET role='seller', staff_application_status='approved', status=1 WHERE id=?")->execute([$userId]);
        $this->db->prepare("UPDATE seller_applications SET status='approved' WHERE user_id=?")->execute([$userId]);
    }

    public function rejectStaffApplication(int $userId): void
    {
        $this->db->prepare("UPDATE users SET staff_application_status='rejected' WHERE id=?")->execute([$userId]);
        $this->db->prepare("UPDATE seller_applications SET status='rejected' WHERE user_id=?")->execute([$userId]);
    }

    public function markProductOwner(int $productId, int $userId): void
    {
        $this->db->prepare('UPDATE products SET owner_user_id=? WHERE id=?')->execute([$userId, $productId]);
    }

    public function staffAssignedProducts(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT p.* FROM staff_product_permissions s '
            . 'JOIN products p ON p.id=s.product_id WHERE s.user_id=? ORDER BY p.id DESC'
        );
        $statement->execute([$userId]);
        return array_map('product_apply_sale_expiry', $statement->fetchAll());
    }

    public function updateUserRoleAndStatus(int $id, string $role, int $status): void
    {
        $this->db->prepare('UPDATE users SET role = ?, status = ? WHERE id = ?')
            ->execute([$role, $status, $id]);
    }

    public function deleteUser(int $id): bool
    {
        $countStmt = $this->db->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
        $countStmt->execute([$id]);
        if ((int)$countStmt->fetchColumn() > 0) {
            return false;
        }

        $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        return true;
    }

    public function activeAdminCount(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 1")->fetchColumn();
    }

    public function statistics(): array|false
    {
        return $this->db->query(
            "SELECT
                (SELECT COUNT(*) FROM products) AS product_count,
                (SELECT COUNT(*) FROM categories) AS category_count,
                (SELECT COUNT(*) FROM users) AS user_count,
                (SELECT COUNT(*) FROM orders) AS order_count,
                (SELECT COALESCE(SUM(total), 0) FROM orders WHERE status != 'Đã hủy') AS revenue,
                (SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = 'Hoàn thành') AS completed_revenue"
        )->fetch();
    }

    public function ordersByStatus(): array
    {
        return $this->db->query(
            'SELECT status, COUNT(*) AS order_count, COALESCE(SUM(total), 0) AS total_amount '
            . 'FROM orders GROUP BY status ORDER BY order_count DESC'
        )->fetchAll();
    }

    public function topProducts(int $limit = 5): array
    {
        $limit = max(1, min(10, $limit));
        return $this->db->query(
            "SELECT id, name, category, price, sold FROM products ORDER BY sold DESC, id DESC LIMIT $limit"
        )->fetchAll();
    }

    private function categoryIdByName(string $name): ?int
    {
        $statement = $this->db->prepare('SELECT id FROM categories WHERE name = ?');
        $statement->execute([$name]);
        $id = $statement->fetchColumn();

        return $id ? (int)$id : null;
    }
}
