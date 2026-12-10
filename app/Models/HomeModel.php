<?php

final class HomeModel
{
    public function __construct(private PDO $db)
    {
    }

    public function homepageData(array $categories): array
    {
        $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d H:i:s');
        $homeProducts = $this->fetchProducts('SELECT * FROM products ORDER BY sold DESC');
        $productsByCategory = [];
        $bestProductsByCategory = [];

        foreach ($homeProducts as $product) {
            $category = $product['category'];
            $productsByCategory[$category][] = $product;
            if (!isset($bestProductsByCategory[$category])) {
                $bestProductsByCategory[$category] = $product;
            }
        }

        $categoryCounts = $this->db->query(
            'SELECT category, COUNT(*) FROM products GROUP BY category'
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        $categoryRows = [];
        foreach ($categories as $category) {
            $categoryRows[$category] = $this->fetchProducts(
                'SELECT * FROM products WHERE category = ? ORDER BY sold DESC LIMIT 12',
                [$category]
            );
        }

        return [
            'homeProducts' => $homeProducts,
            'productsByCategory' => $productsByCategory,
            'bestProductsByCategory' => $bestProductsByCategory,
            'categoryCounts' => $categoryCounts,
            'rows' => [
                'latest' => $this->fetchProducts('SELECT * FROM products ORDER BY id DESC LIMIT 12'),
                'toys' => $this->fetchProducts(
                    'SELECT * FROM products WHERE category = ? ORDER BY old_price DESC LIMIT 12',
                    ['Đồ chơi']
                ),
                'discounts' => $this->fetchProducts(
                    'SELECT * FROM products WHERE old_price > price '
                    . 'AND (sale_ends_at IS NULL OR sale_ends_at > ?) '
                    . 'ORDER BY (old_price - price) * 100.0 / old_price DESC LIMIT 12',
                    [$now]
                ),
                'bestsellers' => array_slice($homeProducts, 0, 12),
            ],
            'categoryRows' => $categoryRows,
        ];
    }

    public function cardTileProducts(array $cards, array $productsByCategory): array
    {
        $matches = [];
        foreach ($cards as $cardIndex => $card) {
            $categoryProducts = $productsByCategory[$card[1]] ?? [];
            foreach ($card[2] as $tileIndex => $tile) {
                $matches[$cardIndex][$tileIndex] = null;
                foreach ($categoryProducts as $product) {
                    if (stripos($product['name'], $tile[1]) !== false) {
                        $matches[$cardIndex][$tileIndex] = $product;
                        break;
                    }
                }
            }
        }

        return $matches;
    }

    public function catalog(string $query, string $category, string $sort, int $requestedPage): array
    {
        $orders = [
            'new' => 'id DESC',
            'hot' => 'sold DESC',
            'asc' => 'CASE WHEN old_price > price AND sale_ends_at IS NOT NULL AND sale_ends_at <= ? '
                . 'THEN old_price ELSE price END ASC',
            'desc' => 'CASE WHEN old_price > price AND sale_ends_at IS NOT NULL AND sale_ends_at <= ? '
                . 'THEN old_price ELSE price END DESC',
        ];
        $where = ' WHERE 1';
        $parameters = [];

        if ($query !== '') {
            $where .= ' AND name LIKE ?';
            $parameters[] = '%' . $query . '%';
        }
        if ($category !== '') {
            $where .= ' AND category = ?';
            $parameters[] = $category;
        }

        $perPage = 20;
        $statement = $this->db->prepare("SELECT COUNT(*) FROM products$where");
        $statement->execute($parameters);
        $total = (int)$statement->fetchColumn();
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min($pages, max(1, $requestedPage));
        $order = $orders[$sort] ?? $orders['new'];
        $offset = ($page - 1) * $perPage;
        $orderParameters = in_array($sort, ['asc', 'desc'], true)
            ? [(new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d H:i:s')]
            : [];
        $statement = $this->db->prepare(
            "SELECT * FROM products$where ORDER BY $order LIMIT $perPage OFFSET $offset"
        );
        $statement->execute(array_merge($parameters, $orderParameters));

        return [
            'items' => $statement->fetchAll(),
            'total' => $total,
            'pages' => $pages,
            'page' => $page,
            'sort' => $sort,
        ];
    }

    private function fetchProducts(string $sql, array $parameters = []): array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }
}
