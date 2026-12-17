<?php
// Router dùng cho PHP built-in server (php -S localhost:8000 router.php) để mô phỏng rewrite của .htaccess.
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$filePath = __DIR__ . $uriPath;

if ($uriPath !== '/' && is_file($filePath)) {
    return false;
}

$trimmed = trim($uriPath, '/');
if ($trimmed === '' || $trimmed === 'trang-chu') {
    require __DIR__ . '/index.php';
    return true;
}
if ($trimmed === 'tat-ca-san-pham' || $trimmed === 'san-pham') {
    $_GET['all'] = '1';
    require __DIR__ . '/index.php';
    return true;
}
if (preg_match('#^san-pham/([0-9]+)(?:-[^/]+)?$#', $trimmed, $m)) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/product.php';
    return true;
}
if (preg_match('#^danh-muc/([^/]+)$#', $trimmed, $m)) {
    $_GET['cat_slug'] = urldecode($m[1]);
    require __DIR__ . '/index.php';
    return true;
}
if ($trimmed === 'tim-kiem') {
    require __DIR__ . '/index.php';
    return true;
}
if ($trimmed === 'gio-hang') {
    require __DIR__ . '/cart.php';
    return true;
}
if ($trimmed === 'thanh-toan') {
    require __DIR__ . '/checkout.php';
    return true;
}
if ($trimmed === 'dang-nhap') {
    require __DIR__ . '/auth.php';
    return true;
}
if ($trimmed === 'dang-ky') {
    $_GET['m'] = 'register';
    require __DIR__ . '/auth.php';
    return true;
}
if ($trimmed === 'dang-xuat') {
    $_GET['m'] = 'logout';
    require __DIR__ . '/auth.php';
    return true;
}
if ($trimmed === 'tai-khoan') {
    require __DIR__ . '/account.php';
    return true;
}
if ($trimmed === 'dang-ky-ban-hang') {
    require __DIR__ . '/seller_application.php';
    return true;
}
if ($trimmed === 'quan-tri') {
    require __DIR__ . '/admin.php';
    return true;
}
if ($trimmed === 'nhan-vien') {
    require __DIR__ . '/staff.php';
    return true;
}
if ($trimmed === 'kenh-nguoi-ban') {
    require __DIR__ . '/seller.php';
    return true;
}
if (preg_match('#^quan-tri/sua/([0-9]+)$#', $trimmed, $m)) {
    $_GET['action'] = 'edit';
    $_GET['id'] = $m[1];
    require __DIR__ . '/admin.php';
    return true;
}
if (preg_match('#^quan-tri/sua-danh-muc/([0-9]+)$#', $trimmed, $m)) {
    $_GET['action'] = 'edit_cat';
    $_GET['id'] = $m[1];
    require __DIR__ . '/admin.php';
    return true;
}
if ($trimmed === 'quan-tri/anh') {
    require __DIR__ . '/images.php';
    return true;
}
if ($trimmed === 'api/search-suggestions') {
    require __DIR__ . '/search_suggestions.php';
    return true;
}
if ($trimmed === 'api/chat-support') {
    require __DIR__ . '/chat_support.php';
    return true;
}

http_response_code(404);
require_once __DIR__ . '/config.php';
render_error_page('Không tìm thấy trang (404)', 'Đường dẫn bạn yêu cầu không tồn tại.', 404);
