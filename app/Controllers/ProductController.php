<?php

require_once dirname(__DIR__) . '/Models/ProductModel.php';
require_once dirname(__DIR__) . '/Models/ProductImageModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class ProductController
{
    public function show(): void
    {
        try {
            $model = new ProductModel($GLOBALS['db']);
            $productId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
            $product = $model->findById($productId !== false && $productId > 0 ? $productId : 0);

            if ($product === null) {
                http_response_code(404);
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['a'] ?? '') === 'toggle_like') {
                $currentUser = current_user();
                $id = (int)($product['id'] ?? 0);
                if (!$currentUser) {
                    $_SESSION['auth_redirect'] = $_SERVER['REQUEST_URI'] ?? '';
                    header('Location: ' . app_base_url() . 'dang-nhap');
                    exit;
                }
                $exists = $GLOBALS['db']->prepare('SELECT 1 FROM user_favorites WHERE user_id=? AND product_id=?');
                $exists->execute([(int)$currentUser['id'], $id]);
                if ($exists->fetchColumn()) {
                    $GLOBALS['db']->prepare('DELETE FROM user_favorites WHERE user_id=? AND product_id=?')
                        ->execute([(int)$currentUser['id'], $id]);
                } else {
                    $GLOBALS['db']->prepare('INSERT INTO user_favorites(user_id,product_id) VALUES(?,?)')
                        ->execute([(int)$currentUser['id'], $id]);
                }
                header('Location: ' . ($_SERVER['REQUEST_URI'] ?? (app_base_url() . 'trang-chu')));
                exit;
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['a'] ?? '') === 'review') {
                $currentUser = current_user();
                if (!$currentUser) {
                    $_SESSION['auth_redirect'] = $_SERVER['REQUEST_URI'] ?? '';
                    header('Location: ' . app_base_url() . 'dang-nhap');
                    exit;
                }
                $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
                $comment = trim(preg_replace('/\s+/', ' ', (string)($_POST['comment'] ?? '')));
                if ($rating === false || $rating < 1 || $rating > 5) {
                    $_SESSION['product_review_error'] = 'Vui lòng chọn từ 1 đến 5 sao.';
                } elseif (mb_strlen($comment, 'UTF-8') > 1000) {
                    $_SESSION['product_review_error'] = 'Nội dung đánh giá không được vượt quá 1000 ký tự.';
                } else {
                    $model->saveReview((int)$product['id'], (int)$currentUser['id'], $rating, $comment);
                    $_SESSION['product_review_success'] = 'Cảm ơn bạn đã đánh giá sản phẩm.';
                }
                header('Location: ' . ($_SERVER['REQUEST_URI'] ?? (app_base_url() . 'trang-chu')));
                exit;
            }

            $title = $product['name'] ?? 'Không tìm thấy';
            $relatedProducts = $product
                ? $model->findRelated($product['category'], (int)$product['id'])
                : [];
            $reviews = $product ? $model->reviews((int)$product['id']) : [];
            $reviewSummary = $product ? $model->reviewSummary((int)$product['id']) : ['average' => 0, 'count' => 0];
            $currentUser = current_user();
            $userReview = $product && $currentUser ? $model->findUserReview((int)$product['id'], (int)$currentUser['id']) : null;
            $reviewError = $_SESSION['product_review_error'] ?? '';
            $reviewSuccess = $_SESSION['product_review_success'] ?? '';
            unset($_SESSION['product_review_error'], $_SESSION['product_review_success']);
            $galleryRow = $product ? (new ProductImageModel($GLOBALS['db']))->gallery((int)$product['id']) : null;
            $galleryImages = [];
            if ($galleryRow) {
                foreach ([1,2,3,4] as $slot) {
                    if (!empty($galleryRow["image_$slot"])) $galleryImages[] = $galleryRow["image_$slot"];
                }
            }

            require dirname(__DIR__) . '/Views/pages/product.php';
        } catch (Throwable $exception) {
            error_log('ProductController error: ' . $exception->getMessage());
            render_error_page('Không thể tải chi tiết sản phẩm', 'Đã xảy ra lỗi khi truy xuất dữ liệu sản phẩm. Vui lòng thử lại sau.');
        }
    }
}
