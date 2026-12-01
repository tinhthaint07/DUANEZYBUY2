<?php
require_once 'config.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Phương thức không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$message = trim((string)($payload['message'] ?? ''));
if ($message === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Vui lòng nhập nội dung cần hỗ trợ.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (mb_strlen($message) > 500) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Tin nhắn không được vượt quá 500 ký tự.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$text = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $message)), 'UTF-8');
$reply = '';
$links = [];

$productMatch = [];
if (preg_match('/(?:tìm|mua|kiếm|xem|có)\s*(.+)/u', $text, $productMatch)) {
    $query = trim(preg_replace('/\b(sản phẩm|giúp tôi|cho tôi|giá|của)\b/u', '', $productMatch[1]));
    if ($query !== '' && mb_strlen($query) >= 2) {
        $stmt = $db->prepare('SELECT id, name, price FROM products WHERE name LIKE ? OR category LIKE ? ORDER BY sold DESC LIMIT 3');
        $search = '%' . $query . '%';
        $stmt->execute([$search, $search]);
        $found = $stmt->fetchAll();
        if ($found) {
            $reply = 'Tôi tìm thấy những sản phẩm phù hợp:';
            foreach ($found as $item) {
                $links[] = [
                    'label' => $item['name'] . ' — ' . number_format((int)$item['price'], 0, ',', '.') . ' ₫',
                    'url' => 'product.php?id=' . (int)$item['id'],
                ];
            }
        }
    }
}

if ($reply === '') {
    if (preg_match('/bán chạy|hot|nổi bật|khuyến mãi|ưu đãi|giảm giá/u', $text)) {
        $found = $db->query('SELECT id, name, price FROM products ORDER BY sold DESC LIMIT 3')->fetchAll();
        $reply = 'Đây là 3 sản phẩm bán chạy nhất hiện nay:';
        foreach ($found as $item) {
            $links[] = [
                'label' => $item['name'] . ' — ' . number_format((int)$item['price'], 0, ',', '.') . ' ₫',
                'url' => 'product.php?id=' . (int)$item['id'],
            ];
        }
    } elseif (preg_match('/giao hàng|ship|vận chuyển|bao lâu|mấy ngày|địa chỉ/u', $text)) {
        $reply = 'Thời gian giao hàng thường từ 2–5 ngày làm việc tùy khu vực. Phí giao hàng được tính khi bạn xác nhận đơn tại trang giỏ hàng.';
    } elseif (preg_match('/thanh toán|trả tiền|cod|chuyển khoản|thẻ/u', $text)) {
        $reply = 'Hiện cửa hàng hỗ trợ thanh toán khi nhận hàng (COD). Khi đặt hàng, vui lòng nhập đầy đủ địa chỉ và số điện thoại để nhân viên liên hệ xác nhận.';
    } elseif (preg_match('/đổi|trả|hoàn|bảo hành/u', $text)) {
        $reply = 'Bạn có thể yêu cầu đổi/trả trong 7 ngày nếu sản phẩm còn nguyên tem, chưa qua sử dụng và có lỗi từ nhà sản xuất. Hãy giữ hóa đơn và liên hệ qua thông tin cửa hàng.';
    } elseif (preg_match('/đơn hàng|tra cứu|tình trạng|đặt hàng/u', $text)) {
        $reply = 'Hiện tại website chưa hỗ trợ tra cứu đơn bằng tin nhắn. Sau khi đặt hàng, nhân viên sẽ liên hệ xác nhận qua số điện thoại bạn đã cung cấp.';
    } elseif (preg_match('/giỏ hàng|thêm vào giỏ/u', $text)) {
        $reply = 'Bạn nhấn “Thêm vào giỏ” trên trang sản phẩm, sau đó mở biểu tượng giỏ hàng ở đầu trang để kiểm tra và đặt hàng.';
        $links[] = ['label' => 'Mở giỏ hàng', 'url' => 'cart.php'];
    } elseif (preg_match('/đăng nhập|tài khoản|mật khẩu|đăng ký/u', $text)) {
        $reply = 'Bạn có thể đăng nhập hoặc tạo tài khoản tại trang Đăng nhập trên thanh menu.';
        $links[] = ['label' => 'Mở trang tài khoản', 'url' => 'auth.php'];
    } elseif (preg_match('/xin chào|chào|hello|hi\b|hey/u', $text)) {
        $reply = 'Chào bạn! Mình có thể hỗ trợ tìm sản phẩm, giao hàng, thanh toán, đổi/trả hoặc hướng dẫn đặt hàng.';
    } elseif (preg_match('/cảm ơn|thanks|thank/u', $text)) {
        $reply = 'Không có gì ạ. Chúc bạn mua sắm vui vẻ tại EzyBuy!';
    } else {
        $reply = 'Mình chưa chắc hiểu câu hỏi. Bạn có thể hỏi về: tìm sản phẩm, giao hàng, thanh toán, đổi/trả hoặc cách đặt hàng.';
        $links[] = ['label' => 'Xem tất cả sản phẩm', 'url' => 'index.php?all=1'];
    }
}

echo json_encode(['ok' => true, 'reply' => $reply, 'links' => $links], JSON_UNESCAPED_UNICODE);
