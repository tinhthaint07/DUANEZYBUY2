<?php

require_once dirname(__DIR__) . '/Models/HomeModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class HomeController
{
    public function index(): void
    {
        try {
            $model = new HomeModel($GLOBALS['db']);
            $title = 'Trang chủ';
            $queryInput = $_GET['q'] ?? '';
            $categoryInput = $_GET['cat'] ?? '';
            $catSlugInput = $_GET['cat_slug'] ?? '';
            $q = is_string($queryInput) ? trim($queryInput) : '';
            $curCat = is_string($categoryInput) ? trim($categoryInput) : '';
            if ($curCat === '' && is_string($catSlugInput) && trim($catSlugInput) !== '') {
                $slug = trim($catSlugInput);
                $curCat = $GLOBALS['CAT_BY_SLUG'][$slug] ?? $slug;
            }
            $isHome = $q === '' && $curCat === ''
                && !array_intersect_key($_GET, ['sort' => 1, 'page' => 1, 'all' => 1, 'cat_slug' => 1]);

            if ($isHome) {
                $homeData = $model->homepageData(array_keys($GLOBALS['CATS']));
                $cardsData = [
                    ['Đồ điện tử nổi bật', 'Điện tử', [['🎧', 'Tai nghe'], ['🔊', 'Loa'], ['🖱️', 'Chuột'], ['🔋', 'Sạc']]],
                    ['Máy tính & phụ kiện', 'Máy tính', [['💻', 'Laptop'], ['🖥️', 'Màn hình'], ['💾', 'Ổ cứng'], ['📷', 'Webcam']]],
                    ['Khỏe để rèn luyện', 'Thể thao', [['🧘', 'Thảm'], ['🏋️', 'Tạ'], ['🚲', 'Xe đạp'], ['⚽', 'Bóng']]],
                    ['Thời trang dưới 300k', 'Thời trang', [['👕', 'Áo'], ['🧢', 'Mũ'], ['🕶️', 'Kính'], ['🎒', 'Balo']]],
                    ['Khám phá căn bếp', 'Gia dụng', [['🍳', 'Nồi chiên'], ['☕', 'Máy pha'], ['🔪', 'Bộ dao'], ['🍶', 'Bình giữ nhiệt']]],
                    ['Làm đẹp rạng ngời', 'Làm đẹp', [['☀️', 'Kem chống nắng'], ['💄', 'Son'], ['🌸', 'Nước hoa'], ['💨', 'Máy sấy']]],
                    ['Bạn bốn chân', 'Thú cưng', [['🐕', 'Thức ăn cho chó'], ['🐈', 'Cát vệ sinh'], ['🏠', 'Nhà cho mèo'], ['🐠', 'Bể cá']]],
                    ['Thực phẩm ngon', 'Thực phẩm', [['🫘', 'Cà phê rang'], ['🍵', 'Trà xanh'], ['🍯', 'Mật ong'], ['🍫', 'Socola']]],
                ];
                $cardTileProducts = $model->cardTileProducts(
                    $cardsData,
                    $homeData['productsByCategory']
                );
                $categorySections = [];
                foreach ([
                    'Thể thao' => 'Thể thao & vận động',
                    'Du lịch & Dã ngoại' => 'Du lịch & dã ngoại',
                    'Mẹ & Bé' => 'Mẹ & bé',
                    'Game & Giải trí' => 'Game & giải trí',
                    'Nhạc cụ' => 'Nhạc cụ',
                    'Nội thất' => 'Nội thất & trang trí',
                    'Sức khỏe' => 'Sức khỏe',
                    'Ô tô & Xe máy' => 'Ô tô & xe máy',
                ] as $category => $label) {
                    if (!isset($GLOBALS['CATS'][$category]) || empty($homeData['categoryRows'][$category])) {
                        continue;
                    }
                    $categorySections[] = [
                        'category' => $category,
                        'title' => $GLOBALS['CATS'][$category] . ' ' . $label,
                        'products' => $homeData['categoryRows'][$category],
                    ];
                }

                require dirname(__DIR__) . '/Views/pages/home.php';
                return;
            }

            $sortInput = $_GET['sort'] ?? 'new';
            $sort = is_string($sortInput) ? $sortInput : 'new';
            $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
            $catalog = $model->catalog($q, $curCat, $sort, $requestedPage === false ? 1 : $requestedPage);
            $items = $catalog['items'];
            $total = $catalog['total'];
            $pages = $catalog['pages'];
            $page = $catalog['page'];
            $sort = $catalog['sort'];
            $pageLinks = [];
            $basePath = ($curCat !== '' && $q === '') ? category_url($curCat) : ($q !== '' ? 'tim-kiem' : 'tat-ca-san-pham');
            for ($number = 1; $number <= $pages; $number++) {
                $params = array_filter([
                    'q' => $q !== '' ? $q : null,
                    'cat' => ($q !== '' && $curCat !== '') ? $curCat : null,
                    'sort' => $sort !== 'new' ? $sort : null,
                    'page' => $number,
                ], static fn($v) => $v !== null);
                $pageLinks[$number] = $basePath . ($params ? '?' . http_build_query($params) : '');
            }

            require dirname(__DIR__) . '/Views/pages/home.php';
        } catch (Throwable $exception) {
            error_log('HomeController error: ' . $exception->getMessage());
            render_error_page('Không thể tải dữ liệu cửa hàng', 'Hệ thống đang gặp sự cố kết nối cơ sở dữ liệu. Vui lòng thử lại sau.');
        }
    }
}
