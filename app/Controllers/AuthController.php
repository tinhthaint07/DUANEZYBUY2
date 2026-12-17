<?php

require_once dirname(__DIR__) . '/Models/AuthModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class AuthController
{
    public function index(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'GET'
            && ($_SESSION['auth_redirect_source'] ?? '') === 'seller_application') {
            $referer = (string)($_SERVER['HTTP_REFERER'] ?? '');
            if ($referer === '' || !str_contains($referer, 'dang-ky-ban-hang')) {
                unset($_SESSION['auth_redirect'], $_SESSION['auth_redirect_source']);
            }
        }
        $mode = ($_GET['m'] ?? 'login') === 'register'
            ? 'register'
            : (($_GET['m'] ?? '') === 'logout' ? 'logout' : 'login');

        if ($mode === 'logout') {
            unset($_SESSION['user'], $_SESSION['auth_redirect']);
            header('Location: ' . app_base_url() . 'trang-chu');
            exit;
        }

        $model = new AuthModel($GLOBALS['db']);
        $error = '';
        $nameInput = '';
        $emailInput = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim((string)($_POST['email'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $emailInput = $email;

            try {
                if ($mode === 'register') {
                    $name = trim(preg_replace('/\s+/', ' ', (string)($_POST['name'] ?? '')));
                    $confirmPassword = (string)($_POST['confirm_password'] ?? '');
                    $sellerApplication = ($_POST['seller_application'] ?? '') === '1';
                    $nameInput = $name;

                    if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 120) {
                        $error = 'Họ và tên phải có từ 2 đến 120 ký tự.';
                    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $error = 'Vui lòng nhập địa chỉ email hợp lệ.';
                    } elseif (strlen($password) < 6) {
                        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
                    } elseif ($password !== $confirmPassword) {
                        $error = 'Mật khẩu xác nhận không khớp.';
                    } else {
                        try {
                            $userId = $model->createUser(
                                $name,
                                $email,
                                password_hash($password, PASSWORD_DEFAULT),
                                'customer',
                                $sellerApplication ? 'pending' : 'none'
                            );
                            session_regenerate_id(true);
                            $_SESSION['user'] = [
                                'id' => $userId,
                                'name' => $name,
                                'email' => $email,
                                'role' => 'customer',
                            ];
                            if ($sellerApplication) {
                                $_SESSION['seller_application_pending'] = true;
                                $GLOBALS['db']->prepare("UPDATE users SET staff_application_status='pending' WHERE id=?")
                                    ->execute([$userId]);
                            }
                            $this->redirectAfterAuth('customer');
                        } catch (PDOException $exception) {
                            $driverCode = $exception->errorInfo[1] ?? null;
                            if ($driverCode === 1062 || $exception->getCode() === '23000') {
                                $error = 'Email này đã được đăng ký.';
                            } else {
                                error_log('Register failed: ' . $exception->getMessage());
                                $error = 'Không thể tạo tài khoản lúc này. Vui lòng thử lại.';
                            }
                        }
                    }
                } else {
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
                        $error = 'Vui lòng nhập đầy đủ email hợp lệ và mật khẩu.';
                    } else {
                        $user = $model->findUserByEmail($email);
                        if ($user && password_verify($password, $user['password'])) {
                            if ((int)($user['status'] ?? 1) !== 1) {
                                $error = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.';
                            } else {
                                session_regenerate_id(true);
                                $role = $user['role'] ?: 'customer';
                                $_SESSION['user'] = [
                                    'id' => (int)$user['id'],
                                    'name' => $user['name'],
                                    'email' => $user['email'],
                                    'role' => $role,
                                ];
                                $this->redirectAfterAuth($role);
                            }
                        } else {
                            $error = 'Email hoặc mật khẩu không đúng.';
                        }
                    }
                }
            } catch (Throwable $exception) {
                error_log('Auth error: ' . $exception->getMessage());
                $error = 'Có lỗi xảy ra khi xử lý xác thực. Vui lòng thử lại.';
            }
        }

        $title = $mode === 'register' ? 'Tạo tài khoản' : 'Đăng nhập';
        require dirname(__DIR__) . '/Views/pages/auth.php';
    }

    private function redirectAfterAuth(string $role): void
    {
        $redirect = $_SESSION['auth_redirect'] ?? '';
        unset($_SESSION['auth_redirect']);
        unset($_SESSION['auth_redirect_source']);

        if (is_string($redirect) && $redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            $allowedRedirect = str_contains($redirect, 'dang-ky-ban-hang')
                || str_contains($redirect, 'tai-khoan')
                || str_contains($redirect, 'gio-hang')
                || str_contains($redirect, 'thanh-toan');
            if (!$allowedRedirect) {
                $redirect = '';
            }
        }
        if ($redirect !== '') {
            header('Location: ' . $redirect);
            exit;
        }

        $target = $role === 'staff' ? 'nhan-vien' : ($role === 'seller' ? 'kenh-nguoi-ban' : ($role === 'admin' ? 'quan-tri' : 'trang-chu'));
        header('Location: ' . app_base_url() . $target);
        exit;
    }
}
