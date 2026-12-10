<?php

final class CartModel
{
    public function __construct(private PDO $db)
    {
    }

    public function normalize(array $cart): array
    {
        $normalized = [];
        $statement = $this->db->prepare('SELECT 1 FROM products WHERE id = ?');

        foreach ($cart as $id => $quantity) {
            $validId = filter_var((string)$id, FILTER_VALIDATE_INT);
            $validQuantity = is_scalar($quantity)
                ? filter_var((string)$quantity, FILTER_VALIDATE_INT)
                : false;
            if ($validId === false || $validId < 1 || $validQuantity === false || $validQuantity < 1 || $validQuantity > 99) {
                continue;
            }

            $statement->execute([$validId]);
            if ($statement->fetchColumn()) {
                $normalized[$validId] = $validQuantity;
            }
        }

        return $normalized;
    }

    public function productExists(int $id): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM products WHERE id = ?');
        $statement->execute([$id]);

        return (bool)$statement->fetchColumn();
    }

    public function loadItems(array $cart): array
    {
        $items = [];
        $total = 0;
        $statement = $this->db->prepare('SELECT * FROM products WHERE id = ?');

        foreach ($cart as $id => $quantity) {
            $statement->execute([$id]);
            $product = $statement->fetch();
            if ($product) {
                $product = product_apply_sale_expiry($product);
                $product['qty'] = $quantity;
                $items[] = $product;
                $total += $product['price'] * $quantity;
            }
        }

        return [$items, $total];
    }

    public function selectionSummary(array $cart, array $selected): array
    {
        if (!$selected) {
            return ['count' => 0, 'total' => 0];
        }

        $ids = array_keys($selected);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = $this->db->prepare(
            "SELECT id,price,old_price,sale_ends_at FROM products WHERE id IN ($placeholders)"
        );
        $statement->execute($ids);

        $total = 0;
        $count = 0;
        foreach (array_map('product_apply_sale_expiry', $statement->fetchAll()) as $product) {
            $id = (int)$product['id'];
            if (!array_key_exists($id, $cart)) {
                continue;
            }
            $total += (int)$product['price'] * $cart[$id];
            $count++;
        }

        return ['count' => $count, 'total' => $total];
    }
}
