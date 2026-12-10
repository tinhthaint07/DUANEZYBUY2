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
}
