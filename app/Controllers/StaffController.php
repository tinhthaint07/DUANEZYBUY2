<?php

require_once dirname(__DIR__) . '/Models/AdminModel.php';
require_once dirname(__DIR__) . '/Models/ProductImageModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class StaffController
{
    public function index(): void
    {
        $currentUser = current_user();
        if (!$currentUser) {
            $_SESSION['auth_redirect'] = 'nhan-vien';
            header('Location: ' . app_base_url() . 'dang-nhap');
            exit;
        }
        if (($currentUser['role'] ?? '') === 'admin') {
            header('Location: ' . app_base_url() . 'quan-tri');
            exit;
        }
        if (($currentUser['role'] ?? '') !== 'staff') {
            render_error_page('Không có quyền truy cập (403)', 'Trang này dành cho nhân viên.', 403);
        }

        $model = new AdminModel($GLOBALS['db']);
        $msg = '';
        $error = '';
        $categoryIds = $model->staffCategoryIds((int)$currentUser['id']);
        $categoryNames = [];
        if ($categoryIds) {
            $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
            $statement = $GLOBALS['db']->prepare("SELECT name FROM categories WHERE id IN ($placeholders)");
            $statement->execute($categoryIds);
            $categoryNames = $statement->fetchAll(PDO::FETCH_COLUMN);
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_order') {
            $statuses = ['Mới', 'Đang xử lý', 'Đang giao', 'Hoàn thành', 'Đã hủy'];
            $paymentStatuses = ['Chờ thanh toán', 'Chờ xác nhận', 'Đã thanh toán', 'Hoàn tiền'];
            $status = (string)($_POST['status'] ?? '');
            $paymentStatus = (string)($_POST['payment_status'] ?? '');
            if (!in_array($status, $statuses, true) || !in_array($paymentStatus, $paymentStatuses, true)) {
                $error = 'Trạng thái đơn hàng không hợp lệ.';
            } else {
                $model->updateOrder((int)($_POST['id'] ?? 0), $status, $paymentStatus);
                $msg = 'Đã cập nhật đơn hàng.';
            }
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_product') {
            $product = [
                'name' => trim((string)($_POST['name'] ?? '')),
                'category' => trim((string)($_POST['category'] ?? '')),
                'shop_name' => trim((string)($_POST['shop_name'] ?? 'EzyBuy')),
                'price' => filter_var($_POST['price'] ?? null, FILTER_VALIDATE_INT),
                'old_price' => filter_var($_POST['old_price'] ?? '0', FILTER_VALIDATE_INT),
                'icon' => trim((string)($_POST['icon'] ?? '📦')) ?: '📦',
                'description' => trim((string)($_POST['description'] ?? '')),
                'rating' => filter_var($_POST['rating'] ?? '5', FILTER_VALIDATE_FLOAT),
                'sold' => filter_var($_POST['sold'] ?? '0', FILTER_VALIDATE_INT),
                'sale_ends_at' => null,
            ];
            if ($product['name'] === '' || $product['shop_name'] === ''
                || !in_array($product['category'], $categoryNames, true)
                || $product['price'] === false || $product['price'] <= 0
                || $product['old_price'] === false || $product['old_price'] < 0
                || $product['rating'] === false || $product['rating'] < 0 || $product['rating'] > 5
                || $product['sold'] === false || $product['sold'] < 0) {
                $error = 'Vui lòng nhập thông tin sản phẩm hợp lệ.';
            } else {
                $productId = $model->createProduct($product);
                $model->markProductOwner($productId, (int)$currentUser['id']);
                $this->saveProductImages($productId);
                $msg = 'Đã đăng sản phẩm mới.';
            }
        }

        $orders = $model->recentOrders();
        $orderItems = $model->orderItemsForOrders($orders);
        $stats = $model->statistics();
        $products = $model->products();
        $cats = $categoryNames;
        $assignedProducts = $model->staffAssignedProducts((int)$currentUser['id']);
        $adminMode = true;
        $title = 'Khu nhân viên';
        require dirname(__DIR__) . '/Views/pages/staff.php';
    }

    private function saveProductImages(int $productId): void
    {
        $dir = dirname(__DIR__, 2) . '/assets/img';
        if (!is_dir($dir)) @mkdir($dir, 0777, true);
        $paths = [];
        for ($slot = 1; $slot <= 4; $slot++) {
            $field = "product_image_$slot";
            if (!isset($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
            $tmp = $_FILES[$field]['tmp_name'] ?? '';
            if (!is_string($tmp) || $tmp === '') continue;
            $data = file_get_contents($tmp);
            if ($data === false || strlen($data) >= 8e6 || !@getimagesizefromstring($data)) continue;
            $path = "assets/img/{$productId}_{$slot}.jpg";
            $saved = false;
            if (function_exists('imagecreatefromstring') && ($image = @imagecreatefromstring($data))) {
                if (imagesx($image) > 640) $image = imagescale($image, 640);
                $background = imagecreatetruecolor(imagesx($image), imagesy($image));
                imagefill($background, 0, 0, 0xFFFFFF);
                imagecopy($background, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
                $saved = (bool)imagejpeg($background, dirname(__DIR__, 2) . "/$path", 82);
            } else {
                $saved = (bool)file_put_contents(dirname(__DIR__, 2) . "/$path", $data);
            }
            if ($saved) $paths[$slot] = $path;
        }
        if ($paths) {
            $imageModel = new ProductImageModel($GLOBALS['db']);
            $imageModel->saveGallery($productId, $paths);
            if (!empty($paths[1])) $imageModel->updateProductImage($paths[1], $productId);
        }
    }
}
