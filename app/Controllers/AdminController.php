<?php

require_once dirname(__DIR__) . '/Models/AdminModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class AdminController
{
    private array $orderStatuses = ['Mới', 'Đang xử lý', 'Đang giao', 'Hoàn thành', 'Đã hủy'];

    public function index(): void
    {
        if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) {
            http_response_code(403);
            exit('Trang quản trị chỉ dùng trên máy local.');
        }

        $model = new AdminModel($GLOBALS['db']);
        $msg = '';
        $error = '';
        $edit = null;
        $action = $_POST['action'] ?? $_GET['action'] ?? '';
        $orderStatuses = $this->orderStatuses;
        $categories = $GLOBALS['CATS'];
        $vietnamTimezone = new DateTimeZone('Asia/Ho_Chi_Minh');
        $saleMinDate = (new DateTimeImmutable('now', $vietnamTimezone))->format('Y-m-d\TH:i');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            try {
                if ($action === 'delete' && $id > 0) {
                    $model->deleteProduct($id);
                    $msg = "Đã xóa sản phẩm #$id.";
                } elseif ($action === 'create_coupon') {
                    $codeInput = $_POST['code'] ?? '';
                    $code = is_string($codeInput) ? strtoupper(trim($codeInput)) : '';
                    $discountType = $_POST['discount_type'] ?? '';
                    $discountValueInput = $_POST['discount_value'] ?? null;
                    $discountValue = is_string($discountValueInput)
                        ? filter_var($discountValueInput, FILTER_VALIDATE_INT)
                        : false;
                    $minSubtotalInput = $_POST['min_subtotal'] ?? '0';
                    $minSubtotal = is_string($minSubtotalInput)
                        ? filter_var($minSubtotalInput, FILTER_VALIDATE_INT)
                        : false;
                    $maxDiscountInput = $_POST['max_discount'] ?? '';
                    $maxDiscount = $maxDiscountInput === ''
                        ? null
                        : (is_string($maxDiscountInput)
                            ? filter_var($maxDiscountInput, FILTER_VALIDATE_INT)
                            : false);
                    $startsAt = $this->couponDateTime($_POST['starts_at'] ?? '');
                    $expiresAt = $this->couponDateTime($_POST['expires_at'] ?? '');
                    if (!preg_match('/\A[A-Z0-9][A-Z0-9_-]{2,31}\z/', $code)
                        || !in_array($discountType, ['percent', 'fixed'], true)
                        || $discountValue === false || $discountValue < 1
                        || ($discountType === 'percent' && $discountValue > 100)
                        || $minSubtotal === false || $minSubtotal < 0
                        || ($maxDiscount !== null && ($maxDiscount === false || $maxDiscount < 1))
                        || ($discountType === 'fixed' && $maxDiscount !== null)
                        || $startsAt === false || $expiresAt === false
                        || ($startsAt !== null && $expiresAt !== null && $startsAt >= $expiresAt)) {
                        $error = 'Vui lòng nhập thông tin voucher hợp lệ.';
                    } else {
                        $model->createCoupon([
                            'code' => $code,
                            'discount_type' => $discountType,
                            'discount_value' => $discountValue,
                            'min_subtotal' => $minSubtotal,
                            'max_discount' => $maxDiscount,
                            'starts_at' => $startsAt,
                            'expires_at' => $expiresAt,
                        ]);
                        $msg = "Đã tạo voucher $code.";
                    }
                } elseif ($action === 'toggle_coupon' && $id > 0) {
                    $model->toggleCoupon($id);
                    $msg = "Đã cập nhật trạng thái voucher #$id.";
                } elseif ($action === 'delete_coupon' && $id > 0) {
                    $model->deleteCoupon($id);
                    $msg = "Đã xóa voucher #$id.";
                } elseif ($action === 'update_order' && $id > 0) {
                    $status = $_POST['status'] ?? '';
                    if (!in_array($status, $orderStatuses, true)) {
                        $error = 'Trạng thái đơn hàng không hợp lệ.';
                    } else {
                        $model->updateOrderStatus($id, $status);
                        $msg = "Đã cập nhật trạng thái đơn hàng #$id.";
                    }
                } elseif (in_array($action, ['create', 'update'], true)) {
                    $saleEndsAt = $this->couponDateTime($_POST['sale_ends_at'] ?? '');
                    $product = [
                        'name' => trim($_POST['name'] ?? ''),
                        'category' => trim($_POST['category'] ?? ''),
                        'price' => filter_var($_POST['price'] ?? null, FILTER_VALIDATE_INT),
                        'old_price' => filter_var($_POST['old_price'] ?? '0', FILTER_VALIDATE_INT),
                        'icon' => trim($_POST['icon'] ?? '📦'),
                        'description' => trim($_POST['description'] ?? ''),
                        'rating' => filter_var($_POST['rating'] ?? '0', FILTER_VALIDATE_FLOAT),
                        'sold' => filter_var($_POST['sold'] ?? '0', FILTER_VALIDATE_INT),
                    ];
                    if ($saleEndsAt !== false && $product['old_price'] !== false && $product['price'] !== false
                        && $product['old_price'] <= $product['price']) {
                        $saleEndsAt = null;
                    }
                    $saleNow = (new DateTimeImmutable('now', $vietnamTimezone))->format('Y-m-d H:i:s');
                    if ($product['name'] === ''
                        || !in_array($product['category'], array_keys($categories), true)
                        || $product['price'] === false || $product['price'] <= 0
                        || $product['old_price'] === false || $product['old_price'] < 0
                        || $saleEndsAt === false
                        || ($saleEndsAt !== null && $saleEndsAt <= $saleNow)
                        || $product['rating'] === false || $product['rating'] < 0 || $product['rating'] > 5
                        || $product['sold'] === false || $product['sold'] < 0
                        || ($action === 'update' && $id <= 0)) {
                        $error = 'Vui lòng nhập thông tin sản phẩm hợp lệ.';
                    } else {
                        $product['sale_ends_at'] = $saleEndsAt;
                    }
                    if ($error === '' && $action === 'create') {
                        $model->createProduct($product);
                        $msg = 'Đã thêm sản phẩm mới.';
                    } elseif ($error === '' && $action === 'update') {
                        $model->updateProduct($id, $product);
                        $msg = "Đã cập nhật sản phẩm #$id.";
                    }
                } else {
                    $error = 'Thao tác không hợp lệ.';
                }
            } catch (PDOException $exception) {
                error_log('Admin action failed: ' . $exception->getMessage());
                $error = 'Không thể lưu thay đổi. Vui lòng thử lại.';
            }
        }

        if (($_GET['action'] ?? '') === 'edit') {
            $edit = $model->findProduct((int)($_GET['id'] ?? 0));
        }

        $title = 'Quản trị sản phẩm';
        $adminMode = true;
        require dirname(__DIR__, 2) . '/header.php';
        $products = $model->products();
        $orders = $model->recentOrders();
        $coupons = $model->coupons();
        $utcTimezone = new DateTimeZone('UTC');
        $vietnamTimezone = new DateTimeZone('Asia/Ho_Chi_Minh');
        $stats = $model->statistics();
        $cats = array_keys($categories);

        require dirname(__DIR__) . '/Views/pages/admin.php';
        require dirname(__DIR__, 2) . '/footer.php';
    }

    private function couponDateTime($value)
    {
        if ($value === '') {
            return null;
        }
        if (!is_string($value)) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d\TH:i',
            $value,
            new DateTimeZone('Asia/Ho_Chi_Minh')
        );
        $dateErrors = DateTimeImmutable::getLastErrors();
        if ($date === false
            || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count']))) {
            return false;
        }

        return $date->format('Y-m-d H:i:s');
    }
}
