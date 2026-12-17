<?php

require_once dirname(__DIR__, 2) . '/config.php';

final class SellerApplicationController
{
    public function index(): void
    {
        $currentUser = current_user();
        if (!$currentUser) {
            $_SESSION['auth_redirect'] = app_base_url() . 'dang-ky-ban-hang';
            $_SESSION['auth_redirect_source'] = 'seller_application';
            header('Location: ' . app_base_url() . 'dang-nhap');
            exit;
        }
        if (($currentUser['role'] ?? '') === 'seller') {
            header('Location: ' . app_base_url() . 'kenh-nguoi-ban');
            exit;
        }
        if (($currentUser['role'] ?? '') !== 'customer') {
            header('Location: ' . app_base_url() . 'trang-chu');
            exit;
        }

        $error = '';
        $success = '';
        $status = 'none';
        $statement = $GLOBALS['db']->prepare('SELECT staff_application_status FROM users WHERE id = ?');
        $statement->execute([(int)$currentUser['id']]);
        $status = (string)$statement->fetchColumn();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $shopName = trim(preg_replace('/\s+/', ' ', (string)($_POST['shop_name'] ?? '')));
            $phone = trim((string)($_POST['phone'] ?? ''));
            $address = trim(preg_replace('/\s+/', ' ', (string)($_POST['address'] ?? '')));
            if (mb_strlen($shopName, 'UTF-8') < 2 || mb_strlen($shopName, 'UTF-8') > 120
                || mb_strlen($phone, 'UTF-8') < 8 || mb_strlen($address, 'UTF-8') < 10) {
                $error = 'Vui lòng nhập tên shop, số điện thoại và địa chỉ hợp lệ.';
            } else {
                $GLOBALS['db']->prepare("UPDATE users SET staff_application_status='pending' WHERE id=?")
                    ->execute([(int)$currentUser['id']]);
                if ($GLOBALS['db']->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
                    $GLOBALS['db']->prepare(
                        'INSERT INTO seller_applications(user_id,shop_name,phone,address,status) VALUES(?,?,?,?,\'pending\') '
                        . 'ON CONFLICT(user_id) DO UPDATE SET shop_name=excluded.shop_name,phone=excluded.phone,address=excluded.address,status=\'pending\''
                    )->execute([(int)$currentUser['id'], $shopName, $phone, $address]);
                } else {
                    $GLOBALS['db']->prepare(
                        'INSERT INTO seller_applications(user_id,shop_name,phone,address,status) VALUES(?,?,?,?,\'pending\') '
                        . 'ON DUPLICATE KEY UPDATE shop_name=VALUES(shop_name),phone=VALUES(phone),address=VALUES(address),status=\'pending\''
                    )->execute([(int)$currentUser['id'], $shopName, $phone, $address]);
                }
                $status = 'pending';
                $success = 'Đã gửi hồ sơ đăng ký bán hàng. Vui lòng chờ quản trị viên duyệt.';
            }
        }

        $title = 'Đăng ký bán hàng';
        require dirname(__DIR__) . '/Views/pages/seller_application.php';
    }
}
