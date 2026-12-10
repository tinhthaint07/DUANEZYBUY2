<?php

require_once dirname(__DIR__) . '/Models/AccountModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class AccountController
{
    public function index(): void
    {
        if (!isset($_SESSION['user'])) {
            header('Location: auth.php');
            exit;
        }

        $userId = (int)($_SESSION['user']['id'] ?? 0);
        if ($userId < 1) {
            header('Location: auth.php?m=logout');
            exit;
        }

        $model = new AccountModel($GLOBALS['db']);
        $orders = $model->recentOrdersForUser($userId);
        $itemsByOrder = $model->itemsForOrders($orders);
        $statusClasses = [
            'Mới' => 'new',
            'Đang xử lý' => 'processing',
            'Đang giao' => 'shipping',
            'Hoàn thành' => 'complete',
            'Đã hủy' => 'cancelled',
        ];
        $paymentLabels = [
            'COD' => 'Thanh toán khi nhận hàng',
            'BANK' => 'Chuyển khoản ngân hàng',
            'EWALLET' => 'Ví điện tử',
        ];
        $shippingOptions = checkout_shipping_options();
        $utcTimezone = new DateTimeZone('UTC');
        $vietnamTimezone = new DateTimeZone('Asia/Ho_Chi_Minh');
        $title = 'Đơn hàng của tôi';

        require dirname(__DIR__) . '/Views/pages/account.php';
    }
}
