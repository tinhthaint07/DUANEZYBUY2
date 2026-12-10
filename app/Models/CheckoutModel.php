<?php

final class CheckoutModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function loadItems(array $cart): array
    {
        $items = [];
        $total = 0;
        $statement = $this->db->prepare('SELECT * FROM products WHERE id = ?');

        foreach ($cart as $id => $quantity) {
            $statement->execute([(int)$id]);
            $product = $statement->fetch();
            if ($product) {
                $product = product_apply_sale_expiry($product);
                $product['qty'] = max(1, (int)$quantity);
                $items[] = $product;
                $total += $product['price'] * $product['qty'];
            }
        }

        return [$items, $total];
    }

    public function addressesForUser(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC,id DESC'
        );
        $statement->execute([$userId]);

        return $statement->fetchAll();
    }

    public function couponResult($code, int $subtotal): array
    {
        if (!is_string($code)) {
            return ['valid' => false, 'discount' => 0, 'code' => '', 'message' => 'Mã voucher không hợp lệ.'];
        }

        $code = strtoupper(trim($code));
        if ($code === '') {
            return ['valid' => false, 'discount' => 0, 'code' => '', 'message' => ''];
        }
        if (!preg_match('/\A[A-Z0-9][A-Z0-9_-]{2,31}\z/', $code)) {
            return ['valid' => false, 'discount' => 0, 'code' => $code, 'message' => 'Mã voucher không đúng định dạng.'];
        }

        $statement = $this->db->prepare('SELECT * FROM coupons WHERE code = ? AND active = 1');
        $statement->execute([$code]);
        $coupon = $statement->fetch();
        if (!$coupon) {
            return [
                'valid' => false,
                'discount' => 0,
                'code' => $code,
                'message' => 'Mã voucher không tồn tại hoặc đã ngừng áp dụng.',
            ];
        }

        $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d H:i:s');
        if ($coupon['starts_at'] !== null && $coupon['starts_at'] > $now) {
            return ['valid' => false, 'discount' => 0, 'code' => $code, 'message' => 'Voucher chưa đến thời gian áp dụng.'];
        }
        if ($coupon['expires_at'] !== null && $coupon['expires_at'] < $now) {
            return ['valid' => false, 'discount' => 0, 'code' => $code, 'message' => 'Voucher đã hết hạn.'];
        }
        if ($subtotal < (int)$coupon['min_subtotal']) {
            return [
                'valid' => false,
                'discount' => 0,
                'code' => $code,
                'message' => 'Đơn hàng chưa đạt giá trị tối thiểu của voucher.',
            ];
        }

        if ($coupon['discount_type'] === 'percent') {
            $discount = (int)floor($subtotal * (int)$coupon['discount_value'] / 100);
            if ($coupon['max_discount'] !== null) {
                $discount = min($discount, (int)$coupon['max_discount']);
            }
        } else {
            $discount = (int)$coupon['discount_value'];
        }
        $discount = min($subtotal, max(0, $discount));

        return ['valid' => true, 'discount' => $discount, 'code' => $code, 'message' => 'Đã áp dụng voucher.'];
    }

    public function saveAddress(
        int $userId,
        int $addressId,
        array $address,
        bool $makeDefault
    ): int {
        if ($addressId > 0) {
            $existingAddress = $this->db->prepare('SELECT id FROM user_addresses WHERE id = ? AND user_id = ?');
            $existingAddress->execute([$addressId, $userId]);
            if (!$existingAddress->fetchColumn()) {
                throw new RuntimeException('Address does not belong to the current user.');
            }
        }

        $this->db->beginTransaction();
        try {
            if ($makeDefault) {
                $this->db->prepare('UPDATE user_addresses SET is_default = 0 WHERE user_id = ?')
                    ->execute([$userId]);
            }

            if ($addressId > 0) {
                $this->db->prepare(
                    'UPDATE user_addresses SET recipient_name=?,phone=?,address_line=?,province=?,ward=?,label=?,is_default=? '
                    . 'WHERE id=? AND user_id=?'
                )->execute([
                    $address['name'],
                    $address['phone'],
                    $address['address_line'],
                    $address['province'],
                    $address['ward'],
                    $address['label'],
                    $makeDefault ? 1 : 0,
                    $addressId,
                    $userId,
                ]);

                $savedAddressId = $addressId;
            } else {
                $this->db->prepare(
                    'INSERT INTO user_addresses(user_id,recipient_name,phone,address_line,province,ward,label,is_default) '
                    . 'VALUES(?,?,?,?,?,?,?,?)'
                )->execute([
                    $userId,
                    $address['name'],
                    $address['phone'],
                    $address['address_line'],
                    $address['province'],
                    $address['ward'],
                    $address['label'],
                    $makeDefault ? 1 : 0,
                ]);

                $savedAddressId = (int)$this->db->lastInsertId();
            }

            $this->db->commit();
            return $savedAddressId;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function findAddressForUser(int $addressId, int $userId)
    {
        $statement = $this->db->prepare('SELECT * FROM user_addresses WHERE id = ? AND user_id = ?');
        $statement->execute([$addressId, $userId]);

        return $statement->fetch();
    }

    public function createOrder(array $order, array $items): int
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare(
                "INSERT INTO orders(user_id,total,address,customer_name,phone,status,payment_method,payment_status,"
                . "subtotal,shipping_method,shipping_fee,coupon_code,discount,invoice_requested,invoice_company,invoice_tax_code,invoice_address) "
                . "VALUES(?,?,?,?,?,'Mới',?,?,?,?,?,?,?,?,?,?,?)"
            );
            $statement->execute([
                $order['user_id'],
                $order['total'],
                $order['address'],
                $order['customer_name'],
                $order['phone'],
                $order['payment_method'],
                $order['payment_status'],
                $order['subtotal'],
                $order['shipping_method'],
                $order['shipping_fee'],
                $order['coupon_code'],
                $order['discount'],
                $order['invoice_requested'],
                $order['invoice_company'],
                $order['invoice_tax_code'],
                $order['invoice_address'],
            ]);

            $orderId = (int)$this->db->lastInsertId();
            $itemStatement = $this->db->prepare('INSERT INTO order_items(order_id,product_id,qty,price) VALUES(?,?,?,?)');
            foreach ($items as $item) {
                $itemStatement->execute([$orderId, $item['id'], $item['qty'], $item['price']]);
            }

            $this->db->commit();
            return $orderId;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function orderSummary(int $orderId)
    {
        $statement = $this->db->prepare(
            'SELECT total,payment_method,payment_status,shipping_fee,discount FROM orders WHERE id = ?'
        );
        $statement->execute([$orderId]);

        return $statement->fetch();
    }
}
