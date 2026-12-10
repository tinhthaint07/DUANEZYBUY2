<?php

require_once dirname(__DIR__) . '/Models/ProductModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class ProductController
{
    public function show(): void
    {
        $model = new ProductModel($GLOBALS['db']);
        $productId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
        $product = $model->findById($productId !== false && $productId > 0 ? $productId : 0);

        if ($product === null) {
            http_response_code(404);
        }

        $title = $product['name'] ?? 'Không tìm thấy';
        $relatedProducts = $product
            ? $model->findRelated($product['category'], (int)$product['id'])
            : [];

        require dirname(__DIR__) . '/Views/pages/product.php';
    }
}
