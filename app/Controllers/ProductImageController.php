<?php

require_once dirname(__DIR__) . '/Models/ProductImageModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class ProductImageController
{
    public function index(): void
    {
        require_admin_access(false);

        $model = new ProductImageModel($GLOBALS['db']);
        $categoryInput = $_GET['cat'] ?? '';
        $curCat = is_string($categoryInput) ? trim($categoryInput) : '';
        $msg = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            $data = '';
            if (!empty($_FILES['file']['tmp_name'])) {
                $data = file_get_contents($_FILES['file']['tmp_name']);
            } elseif (preg_match('#^https?://#i', $_POST['url'] ?? '')) {
                $data = @file_get_contents(
                    $_POST['url'],
                    false,
                    stream_context_create(['http' => ['timeout' => 10, 'header' => "User-Agent: Mozilla/5.0\r\n"]])
                );
            }
            if ($data !== '' && $this->saveImageData($data, "assets/img/$id.jpg", $id)) {
                $model->updateProductImage("assets/img/$id.jpg", $id);
                $mainSaved = true;
            } else {
                $mainSaved = false;
            }

            $galleryPaths = [];
            for ($slot = 1; $slot <= 4; $slot++) {
                $field = "gallery_$slot";
                if (empty($_FILES[$field]['tmp_name'])) continue;
                $galleryData = file_get_contents($_FILES[$field]['tmp_name']);
                $path = "assets/img/{$id}_{$slot}.jpg";
                if ($galleryData !== false && $this->saveImageData($galleryData, $path, $id)) {
                    $galleryPaths[$slot] = $path;
                }
            }
            if ($galleryPaths) $model->saveGallery($id, $galleryPaths);

            if ($mainSaved || $galleryPaths) {
                @unlink(sys_get_temp_dir() . '/ezybuy_home_v4.html');
                $msg = "Đã lưu ảnh cho sản phẩm #$id.";
            } elseif ((isset($_FILES['file']['tmp_name']) && $_FILES['file']['tmp_name'] !== '') || ($galleryPaths === [] && !empty($_FILES))) {
                $msg = 'Không đọc được ảnh. Hãy chọn file JPG, PNG hoặc WEBP dưới 8MB.';
            }
        }

        $title = 'Quản lý ảnh';
        $adminMode = true;
        $missingOnly = ($_GET['missing'] ?? '') === '1';
        $allProducts = $model->productsInCategory($curCat);
        $missingProducts = array_values(array_filter($allProducts, static function ($product) {
            return product_image_path($product) === null;
        }));
        $products = $missingOnly ? $missingProducts : $allProducts;
        $imageSummary = ['total' => count($allProducts), 'missing' => count($missingProducts)];
        $filterQuery = http_build_query(array_filter([
            'cat' => $curCat,
            'missing' => $missingOnly ? '1' : '',
        ]));
        $allImagesUrl = 'quan-tri/anh' . ($curCat !== '' ? '?cat=' . urlencode($curCat) : '');
        $missingImagesUrl = 'quan-tri/anh?' . http_build_query(array_filter([
            'cat' => $curCat,
            'missing' => '1',
        ]));
        $cats = array_keys($GLOBALS['CATS']);

        require dirname(__DIR__, 2) . '/header.php';
        require dirname(__DIR__) . '/Views/pages/images.php';
        require dirname(__DIR__, 2) . '/footer.php';
    }

    private function saveImageData(string $data, string $relativePath, int $productId): bool
    {
        if (strlen($data) >= 8e6 || !@getimagesizefromstring($data)) return false;
        @mkdir(dirname(__DIR__, 2) . '/assets/img', 0777, true);
        $absolutePath = dirname(__DIR__, 2) . '/' . $relativePath;
        if (function_exists('imagecreatefromstring') && ($image = @imagecreatefromstring($data))) {
            if (imagesx($image) > 640) $image = imagescale($image, 640);
            $background = imagecreatetruecolor(imagesx($image), imagesy($image));
            imagefill($background, 0, 0, 0xFFFFFF);
            imagecopy($background, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
            return (bool)imagejpeg($background, $absolutePath, 82);
        }
        return (bool)file_put_contents($absolutePath, $data);
    }
}
