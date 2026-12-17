<?php

require_once dirname(__DIR__) . '/Models/AdminModel.php';
require_once dirname(__DIR__) . '/Models/ProductImageModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class SellerController
{
    public function index(): void
    {
        $currentUser = current_user();
        if (!$currentUser) {
            $_SESSION['auth_redirect'] = 'kenh-nguoi-ban';
            header('Location: ' . app_base_url() . 'dang-nhap');
            exit;
        }
        if (($currentUser['role'] ?? '') !== 'seller') {
            render_error_page('Không có quyền truy cập (403)', 'Trang này dành cho nhà bán đã được duyệt.', 403);
        }

        $model = new AdminModel($GLOBALS['db']);
        $msg = '';
        $error = '';
        $categoryIds = $model->staffCategoryIds((int)$currentUser['id']);
        $categoryNames = [];
        if ($categoryIds) {
            $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
            $statement = $GLOBALS['db']->prepare("SELECT name FROM categories WHERE id IN ($placeholders) ORDER BY name");
            $statement->execute($categoryIds);
            $categoryNames = $statement->fetchAll(PDO::FETCH_COLUMN);
        }
        $assignedProducts = $model->staffAssignedProducts((int)$currentUser['id']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_product') {
            $product = [
                'name' => trim((string)($_POST['name'] ?? '')),
                'category' => trim((string)($_POST['category'] ?? '')),
                'shop_name' => trim((string)($_POST['shop_name'] ?? $currentUser['name'])) ?: $currentUser['name'],
                'price' => filter_var($_POST['price'] ?? null, FILTER_VALIDATE_INT),
                'old_price' => filter_var($_POST['old_price'] ?? '0', FILTER_VALIDATE_INT),
                'icon' => trim((string)($_POST['icon'] ?? '📦')) ?: '📦',
                'description' => trim((string)($_POST['description'] ?? '')),
                'rating' => 5,
                'sold' => 0,
                'sale_ends_at' => null,
            ];
            if ($product['name'] === '' || !in_array($product['category'], $categoryNames, true)
                || $product['price'] === false || $product['price'] <= 0
                || $product['old_price'] === false || $product['old_price'] < 0) {
                $error = 'Vui lòng nhập tên, danh mục được phân quyền và giá sản phẩm hợp lệ.';
            } else {
                $productId = $model->createProduct($product);
                $model->markProductOwner($productId, (int)$currentUser['id']);
                $this->saveProductImages($productId);
                $msg = 'Đã đăng sản phẩm vào shop.';
            }
        }

        $statement = $GLOBALS['db']->prepare('SELECT * FROM products WHERE owner_user_id = ? ORDER BY id DESC');
        $statement->execute([(int)$currentUser['id']]);
        $products = array_map('product_apply_sale_expiry', $statement->fetchAll());
        $cats = $categoryNames;
        $adminMode = true;
        $title = 'Kênh người bán';
        require dirname(__DIR__) . '/Views/pages/seller.php';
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
            $data = is_string($tmp) && $tmp !== '' ? file_get_contents($tmp) : false;
            if ($data === false || strlen($data) >= 8e6 || !@getimagesizefromstring($data)) continue;
            $path = "assets/img/{$productId}_{$slot}.jpg";
            if (function_exists('imagecreatefromstring') && ($image = @imagecreatefromstring($data))) {
                if (imagesx($image) > 640) $image = imagescale($image, 640);
                $background = imagecreatetruecolor(imagesx($image), imagesy($image));
                imagefill($background, 0, 0, 0xFFFFFF);
                imagecopy($background, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
                if (imagejpeg($background, dirname(__DIR__, 2) . "/$path", 82)) $paths[$slot] = $path;
            } elseif (file_put_contents(dirname(__DIR__, 2) . "/$path", $data)) {
                $paths[$slot] = $path;
            }
        }
        if ($paths) {
            $imageModel = new ProductImageModel($GLOBALS['db']);
            $imageModel->saveGallery($productId, $paths);
            if (!empty($paths[1])) $imageModel->updateProductImage($paths[1], $productId);
        }
    }
}
