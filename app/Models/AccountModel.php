<?php

final class AccountModel
{
    public function __construct(private PDO $db)
    {
    }

    public function recentOrdersForUser(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT id,total,subtotal,shipping_method,shipping_fee,coupon_code,discount,invoice_requested,'
            . 'invoice_company,invoice_tax_code,invoice_address,address,customer_name,phone,status,'
            . 'payment_method,payment_status,created FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 50'
        );
        $statement->execute([$userId]);

        return $statement->fetchAll();
    }

    public function itemsForOrders(array $orders): array
    {
        if (!$orders) {
            return [];
        }

        $orderIds = array_map(static function (array $order): int {
            return (int)$order['id'];
        }, $orders);
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $statement = $this->db->prepare(
            'SELECT order_items.order_id,order_items.product_id,order_items.qty,order_items.price,'
            . 'products.name AS product_name FROM order_items '
            . 'LEFT JOIN products ON products.id = order_items.product_id '
            . "WHERE order_items.order_id IN ($placeholders) "
            . 'ORDER BY order_items.order_id DESC, order_items.product_id'
        );
        $statement->execute($orderIds);

        $itemsByOrder = [];
        foreach ($statement->fetchAll() as $item) {
            $itemsByOrder[(int)$item['order_id']][] = $item;
        }

        return $itemsByOrder;
    }

    public function addressesForUser(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT id, recipient_name, phone, province, district, ward, address_line, is_default '
            . 'FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC'
        );
        $statement->execute([$userId]);
        return $statement->fetchAll();
    }

    public function favoritesForUser(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT p.* FROM user_favorites f JOIN products p ON p.id=f.product_id '
            . 'WHERE f.user_id=? ORDER BY f.created DESC'
        );
        $statement->execute([$userId]);
        return array_map('product_apply_sale_expiry', $statement->fetchAll());
    }

    public function updateProfile(int $userId, string $name, string $email): bool
    {
        $statement = $this->db->prepare('UPDATE users SET name=?,email=? WHERE id=?');
        try {
            $statement->execute([$name, $email, $userId]);
            return true;
        } catch (PDOException $exception) {
            return false;
        }
    }

    public function createAddress(int $userId, array $address): void
    {
        if ((int)$address['is_default'] === 1) {
            $this->db->prepare('UPDATE user_addresses SET is_default=0 WHERE user_id=?')->execute([$userId]);
        }
        $statement = $this->db->prepare(
            'INSERT INTO user_addresses(user_id,recipient_name,phone,address_line,province,district,ward,label,is_default) '
            . 'VALUES(?,?,?,?,?,?,?,?,?)'
        );
        $statement->execute([
            $userId,
            $address['recipient_name'],
            $address['phone'],
            $address['address_line'],
            $address['province'],
            $address['district'],
            $address['ward'],
            $address['label'],
            $address['is_default'],
        ]);
    }

    public function updateAddress(int $addressId, int $userId, array $address): void
    {
        if ((int)$address['is_default'] === 1) {
            $this->db->prepare('UPDATE user_addresses SET is_default=0 WHERE user_id=?')->execute([$userId]);
        }
        $statement = $this->db->prepare(
            'UPDATE user_addresses SET recipient_name=?,phone=?,address_line=?,province=?,district=?,ward=?,label=?,is_default=? '
            . 'WHERE id=? AND user_id=?'
        );
        $statement->execute([
            $address['recipient_name'],
            $address['phone'],
            $address['address_line'],
            $address['province'],
            $address['district'],
            $address['ward'],
            $address['label'],
            $address['is_default'],
            $addressId,
            $userId,
        ]);
    }

    public function deleteAddress(int $addressId, int $userId): void
    {
        $this->db->prepare('DELETE FROM user_addresses WHERE id=? AND user_id=?')->execute([$addressId, $userId]);
    }

    public function setDefaultAddress(int $addressId, int $userId): void
    {
        $this->db->prepare('UPDATE user_addresses SET is_default=0 WHERE user_id=?')->execute([$userId]);
        $this->db->prepare('UPDATE user_addresses SET is_default=1 WHERE id=? AND user_id=?')->execute([$addressId, $userId]);
    }
}
