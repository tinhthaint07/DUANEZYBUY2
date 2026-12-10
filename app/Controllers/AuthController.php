<?php

require_once dirname(__DIR__) . '/Models/AuthModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class AuthController
{
    public function index(): void
    {
        $mode = $_GET['m'] ?? 'login';
        if ($mode === 'logout') {
            unset($_SESSION['user']);
            header('Location: index.php');
            exit;
        }

        $model = new AuthModel($GLOBALS['db']);
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($mode === 'register') {
                $name = trim($_POST['name'] ?? '');
                if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
                    $error = 'Nhập họ tên, email hợp lệ và mật khẩu từ 6 ký tự.';
                } else {
                    try {
                        $userId = $model->createUser($name, $email, password_hash($password, PASSWORD_DEFAULT));
                        $_SESSION['user'] = ['id' => $userId, 'name' => $name];
                        header('Location: index.php');
                        exit;
                    } catch (PDOException $exception) {
                        if (($exception->errorInfo[1] ?? null) !== 1062) {
                            throw $exception;
                        }
                        $error = 'Email này đã được đăng ký.';
                    }
                }
            } else {
                $user = $model->findUserByEmail($email);
                if ($user && password_verify($password, $user['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['user'] = ['id' => $user['id'], 'name' => $user['name']];
                    header('Location: index.php');
                    exit;
                }
                $error = 'Email hoặc mật khẩu không đúng.';
            }
        }

        $title = $mode === 'register' ? 'Tạo tài khoản' : 'Đăng nhập';
        require dirname(__DIR__) . '/Views/pages/auth.php';
    }
}
