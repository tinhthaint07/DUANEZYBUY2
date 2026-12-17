<?php

require_once dirname(__DIR__) . '/Models/AccountModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class AccountController
{
    public function index(): void
    {
        $user = current_user();
        if (!$user) {
            $_SESSION['auth_redirect'] = $_SERVER['REQUEST_URI'] ?? (app_base_url() . 'tai-khoan');
            header('Location: ' . app_base_url() . 'dang-nhap');
            exit;
        }

        $userId = (int)($user['id'] ?? 0);
        if ($userId < 1) {
            header('Location: ' . app_base_url() . 'dang-xuat');
            exit;
        }

        try {
            $model = new AccountModel($GLOBALS['db']);
            $accountMessage = '';
            $accountError = '';
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $action = (string)($_POST['account_action'] ?? '');
                if ($action === 'update_profile') {
                    $name = trim(preg_replace('/\s+/', ' ', (string)($_POST['name'] ?? '')));
                    $email = trim((string)($_POST['email'] ?? ''));
                    if (mb_strlen($name, 'UTF-8') < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $accountError = 'Vui lòng nhập họ tên và email hợp lệ.';
                    } elseif ($model->updateProfile($userId, $name, $email)) {
                        $_SESSION['user']['name'] = $name;
                        $_SESSION['user']['email'] = $email;
                        $user = $_SESSION['user'];
                        $accountMessage = 'Đã cập nhật thông tin cá nhân.';
                    } else {
                        $accountError = 'Email đã được sử dụng hoặc không thể cập nhật.';
                    }
                } elseif ($action === 'add_address') {
                    $recipientName = trim(preg_replace('/\s+/', ' ', (string)($_POST['recipient_name'] ?? '')));
                    $phone = trim((string)($_POST['phone'] ?? ''));
                    $addressLine = trim((string)($_POST['address_line'] ?? ''));
                    $province = trim((string)($_POST['province'] ?? ''));
                    $district = trim((string)($_POST['district'] ?? ''));
                    $ward = trim((string)($_POST['ward'] ?? ''));
                    $addressErrors = $this->validateAddress($phone, $province, $district, $ward, $addressLine);
                    if ($addressErrors) {
                        $accountError = implode(' ', $addressErrors);
                    } else {
                        $model->createAddress($userId, [
                            'recipient_name' => $recipientName,
                            'phone' => $phone,
                            'address_line' => $addressLine,
                            'province' => $province,
                            'district' => $district,
                            'ward' => $ward,
                            'label' => 'Nhà riêng',
                            'is_default' => isset($_POST['is_default']) ? 1 : 0,
                        ]);
                        $accountMessage = 'Đã thêm địa chỉ.';
                    }
                } elseif ($action === 'update_address') {
                    $addressId = (int)($_POST['address_id'] ?? 0);
                    $recipientName = trim(preg_replace('/\s+/', ' ', (string)($_POST['recipient_name'] ?? '')));
                    $phone = trim((string)($_POST['phone'] ?? ''));
                    $addressLine = trim((string)($_POST['address_line'] ?? ''));
                    $province = trim((string)($_POST['province'] ?? ''));
                    $district = trim((string)($_POST['district'] ?? ''));
                    $ward = trim((string)($_POST['ward'] ?? ''));
                    $addressErrors = $this->validateAddress($phone, $province, $district, $ward, $addressLine);
                    if ($addressErrors) {
                        $accountError = implode(' ', $addressErrors);
                    } else {
                        $model->updateAddress($addressId, $userId, [
                            'recipient_name' => $recipientName,
                            'phone' => $phone,
                            'address_line' => $addressLine,
                            'province' => $province,
                            'district' => $district,
                            'ward' => $ward,
                            'label' => 'Nhà riêng',
                            'is_default' => isset($_POST['is_default']) ? 1 : 0,
                        ]);
                        $accountMessage = 'Đã cập nhật địa chỉ.';
                    }
                } elseif ($action === 'delete_address') {
                    $model->deleteAddress((int)($_POST['address_id'] ?? 0), $userId);
                    $accountMessage = 'Đã xóa địa chỉ.';
                } elseif ($action === 'set_default_address') {
                    $model->setDefaultAddress((int)($_POST['address_id'] ?? 0), $userId);
                    $accountMessage = 'Đã đặt địa chỉ mặc định.';
                } elseif ($action === 'save_payment_preference') {
                    $paymentPreference = (string)($_POST['payment_preference'] ?? 'COD');
                    if (!in_array($paymentPreference, ['COD', 'BANK', 'EWALLET'], true)) {
                        $accountError = 'Phương thức thanh toán không hợp lệ.';
                    } else {
                        $_SESSION['payment_preference'] = $paymentPreference;
                        $accountMessage = 'Đã lưu tùy chọn thanh toán.';
                    }
                }
            }
            $orders = $model->recentOrdersForUser($userId);
            $itemsByOrder = $model->itemsForOrders($orders);
            $addresses = $model->addressesForUser($userId);
            $favorites = $model->favoritesForUser($userId);
            $defaultAddress = null;
            foreach ($addresses as $address) {
                if ((int)($address['is_default'] ?? 0) === 1) {
                    $defaultAddress = $address;
                    break;
                }
            }
            $defaultAddress = $defaultAddress ?: ($addresses[0] ?? null);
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
            $title = 'Quản lý tài khoản';

            require dirname(__DIR__) . '/Views/pages/account.php';
        } catch (Throwable $exception) {
            error_log('AccountController error: ' . $exception->getMessage());
            render_error_page('Không thể tải đơn hàng', 'Đã xảy ra lỗi khi tải lịch sử đơn hàng của bạn. Vui lòng thử lại sau.');
        }
    }

    private function validateAddress(string $phone, string $province, string $district, string $ward, string $addressLine): array
    {
        $errors = [];
        if (!preg_match('/^(03|05|07|08|09)[0-9]{8}$/', $phone)) {
            $errors[] = 'Số điện thoại phải bắt đầu bằng 03, 05, 07, 08 hoặc 09 và có đúng 10 chữ số.';
        }
        if ($province === '' || $province === 'Chọn Tỉnh/Thành phố') $errors[] = 'Vui lòng chọn Tỉnh/Thành phố.';
        if ($district === '' || $district === 'Chọn Quận/Huyện') $errors[] = 'Vui lòng chọn Quận/Huyện.';
        if ($ward === '' || $ward === 'Chọn Phường/Xã') $errors[] = 'Vui lòng chọn Phường/Xã.';
        $normalized = trim(preg_replace('/\s+/u', ' ', $addressLine));
        if (mb_strlen($normalized, 'UTF-8') < 10) {
            $errors[] = 'Địa chỉ cụ thể phải có ít nhất 10 ký tự.';
        } elseif (preg_match('/(.)\1{5,}/u', $normalized)) {
            $errors[] = 'Địa chỉ cụ thể chứa ký tự lặp vô nghĩa.';
        }
        return $errors;
    }
}
