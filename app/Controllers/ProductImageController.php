<?php

require_once dirname(__DIR__) . '/Models/ProductImageModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class ProductImageController
{
    public function index(): void
    {
        if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) {
            http_response_code(403);
            exit('Chỉ dùng trên máy local.');
        }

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
            $info = $data ? @getimagesizefromstring($data) : false;
            if ($info && strlen($data) < 8e6) {
                @mkdir(dirname(__DIR__, 2) . '/assets/img', 0777, true);
                $path = "assets/img/$id.jpg";
                if (function_exists('imagecreatefromstring') && ($image = @imagecreatefromstring($data))) {
                    if (imagesx($image) > 640) {
                        $image = imagescale($image, 640);
                    }
                    $background = imagecreatetruecolor(imagesx($image), imagesy($image));
                    imagefill($background, 0, 0, 0xFFFFFF);
                    imagecopy($background, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
                    imagejpeg($background, dirname(__DIR__, 2) . "/$path", 82);
                } else {
                    file_put_contents(dirname(__DIR__, 2) . "/$path", $data);
                }
                $model->updateProductImage($path, $id);
                @unlink(sys_get_temp_dir() . '/ezybuy_home_v4.html');
                $msg = "Đã lưu ảnh cho sản phẩm #$id.";
            } else {
                $msg = 'Không đọc được ảnh. Hãy chọn file JPG, PNG hoặc WEBP dưới 8MB, hoặc dán link ảnh trực tiếp.';
            }
        }

        $title = 'Quản lý ảnh';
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
        $allImagesUrl = 'images.php' . ($curCat !== '' ? '?cat=' . urlencode($curCat) : '');
        $missingImagesUrl = 'images.php?' . http_build_query(array_filter([
            'cat' => $curCat,
            'missing' => '1',
        ]));
        $cats = array_keys($GLOBALS['CATS']);

        require dirname(__DIR__, 2) . '/header.php';
        require dirname(__DIR__) . '/Views/pages/images.php';
        require dirname(__DIR__, 2) . '/footer.php';
    }
}
