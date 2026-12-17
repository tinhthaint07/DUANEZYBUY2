<?php

require_once dirname(__DIR__) . '/Models/CartModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class CartController
{
    public function index(): void
    {
        try {
        $cartModel = new CartModel($GLOBALS['db']);
        $cart = $cartModel->normalize(is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : []);
        $selected = $this->normalizeSelection($cart, $_SESSION['cart_selected'] ?? []);
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = is_string($_POST['a'] ?? null) ? $_POST['a'] : '';
            $id = $this->inputInt($_POST['id'] ?? null, 1, PHP_INT_MAX);
            $quantity = $this->inputInt($_POST['qty'] ?? null, 0, 99);

            if ($action === 'select_all') {
                $value = $_POST['selected'] ?? '';
                if (!in_array($value, ['0', '1'], true)) {
                    $error = 'Lựa chọn sản phẩm không hợp lệ.';
                } elseif ($value === '1') {
                    $selected = array_fill_keys(array_keys($cart), true);
                } else {
                    $selected = [];
                }
            } elseif ($action === 'delete_selected') {
                if (!$selected) {
                    $error = 'Vui lòng chọn ít nhất một sản phẩm cần xóa.';
                } else {
                    foreach (array_keys($selected) as $selectedId) {
                        unset($cart[$selectedId]);
                    }
                    $selected = [];
                }
            } elseif ($id === null) {
                $error = 'Sản phẩm không hợp lệ.';
            } elseif ($action === 'add' || $action === 'buy_now') {
                if ($quantity === null || $quantity < 1) {
                    $error = 'Số lượng thêm phải từ 1 đến 99.';
                } else {
                    $currentQuantity = $cart[$id] ?? 0;
                    if (!$cartModel->productExists($id)) {
                        $error = 'Sản phẩm không tồn tại hoặc đã bị xóa.';
                    } elseif ($action === 'add' && $currentQuantity + $quantity > 99) {
                        $error = 'Mỗi sản phẩm chỉ được mua tối đa 99 sản phẩm.';
                    } else {
                        $cart[$id] = $action === 'buy_now'
                            ? min(99, $quantity)
                            : $currentQuantity + $quantity;
                    }
                }
            } elseif ($action === 'set') {
                if ($quantity === null) {
                    $error = 'Số lượng phải từ 0 đến 99.';
                } elseif (!array_key_exists($id, $cart)) {
                    $error = 'Sản phẩm không có trong giỏ hàng.';
                } elseif ($quantity === 0) {
                    unset($cart[$id]);
                    unset($selected[$id]);
                } else {
                    $cart[$id] = $quantity;
                }
            } elseif ($action === 'del') {
                unset($cart[$id]);
                unset($selected[$id]);
            } elseif ($action === 'select') {
                $value = $_POST['selected'] ?? '';
                if (!array_key_exists($id, $cart)) {
                    $error = 'Sản phẩm không có trong giỏ hàng.';
                } elseif (!in_array($value, ['0', '1'], true)) {
                    $error = 'Lựa chọn sản phẩm không hợp lệ.';
                } elseif ($value === '1') {
                    $selected[$id] = true;
                } else {
                    unset($selected[$id]);
                }
            } else {
                $error = 'Thao tác giỏ hàng không hợp lệ.';
            }

            $_SESSION['cart'] = $cart;
            $_SESSION['cart_selected'] = $selected;
            if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
                header('Content-Type: application/json');
                if ($error !== '') {
                    http_response_code(422);
                }
                $summary = $cartModel->selectionSummary($cart, $selected);
                echo json_encode([
                    'count' => array_sum($cart),
                    'selectedCount' => $summary['count'],
                    'selectedTotal' => $summary['total'],
                    'error' => $error,
                ]);
                exit;
            }
            if ($error === '' && $action === 'buy_now') {
                $selected[$id] = true;
                $_SESSION['cart'] = $cart;
                $_SESSION['cart_selected'] = $selected;
                header('Location: ' . app_base_url() . 'thanh-toan');
                exit;
            }
            if ($error !== '') {
                $_SESSION['cart_error'] = $error;
            }
            header('Location: ' . app_base_url() . 'gio-hang');
            exit;
        }

        $_SESSION['cart'] = $cart;
        $_SESSION['cart_selected'] = $selected;
        $error = $_SESSION['cart_error'] ?? '';
        unset($_SESSION['cart_error']);
        [$items] = $cartModel->loadItems($cart);
        $summary = $cartModel->selectionSummary($cart, $selected);
        $selectedCount = $summary['count'];
        $selectedTotal = $summary['total'];
        $title = 'Giỏ hàng';

        require dirname(__DIR__) . '/Views/pages/cart.php';
        } catch (Throwable $exception) {
            error_log('CartController error: ' . $exception->getMessage());
            if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
                http_response_code(500);
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Không thể xử lý giỏ hàng lúc này.']);
                exit;
            }
            render_error_page('Không thể tải giỏ hàng', 'Đã xảy ra lỗi khi cập nhật giỏ hàng. Vui lòng thử lại sau.');
        }
    }

    private function inputInt($value, int $min, int $max): ?int
    {
        if (!is_scalar($value)) {
            return null;
        }
        $value = filter_var((string)$value, FILTER_VALIDATE_INT);

        return $value !== false && $value >= $min && $value <= $max ? $value : null;
    }

    private function normalizeSelection(array $cart, $selection): array
    {
        $normalized = [];
        if (!is_array($selection)) {
            return $normalized;
        }
        foreach ($selection as $id => $selected) {
            $id = $this->inputInt($id, 1, PHP_INT_MAX);
            if ($id !== null && $selected && array_key_exists($id, $cart)) {
                $normalized[$id] = true;
            }
        }

        return $normalized;
    }
}
