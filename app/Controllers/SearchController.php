<?php

require_once dirname(__DIR__) . '/Models/ProductModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class SearchController
{
    public function suggestions(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $queryInput = $_GET['q'] ?? '';
        $categoryInput = $_GET['cat'] ?? '';
        $query = is_string($queryInput) ? trim($queryInput) : '';
        $category = is_string($categoryInput) ? trim($categoryInput) : '';
        $queryLength = function_exists('mb_strlen') ? mb_strlen($query, 'UTF-8') : strlen($query);

        if (strlen($query) > 300) {
            echo json_encode(['items' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        try {
            $result = ['items' => [], 'fallback' => false];
            if ($queryLength >= 2) {
                $model = new ProductModel($GLOBALS['db']);
                $result = $model->searchSuggestions($query, $category);
            }

            echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (Throwable $exception) {
            error_log('SearchController error: ' . $exception->getMessage());
            http_response_code(500);
            echo json_encode(['items' => [], 'fallback' => false], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}
