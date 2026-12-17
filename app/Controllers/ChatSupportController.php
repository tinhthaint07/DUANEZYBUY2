<?php

require_once dirname(__DIR__) . '/Models/ChatSupportModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class ChatSupportController
{
    public function handle(): void
    {
        header('Content-Type: application/json; charset=UTF-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            $this->send(['ok' => false, 'reply' => 'Vui lòng gửi câu hỏi bằng phương thức chat.', 'links' => []]);
            return;
        }

        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }

        $message = trim((string)($payload['message'] ?? ''));
        if ($message === '') {
            $this->send(['ok' => false, 'reply' => 'Bạn hãy nhập câu hỏi mà bạn muốn hỗ trợ.', 'links' => []]);
            return;
        }
        if (mb_strlen($message, 'UTF-8') > 500) {
            $this->send([
                'ok' => false,
                'reply' => 'Câu hỏi hơi dài. Bạn vui lòng rút gọn còn dưới 500 ký tự nhé.',
                'links' => [],
            ]);
            return;
        }

        $model = new ChatSupportModel($GLOBALS['db']);
        $text = normalize_vietnamese_text($message);
        $reply = '';
        $links = [];
        $suggestions = [];
        $_SESSION['chat_history'] = $_SESSION['chat_history'] ?? [];

        if (preg_match('/^(xin )?chao|^(hi|hello|hey|alo|help)\b|tro giup|ho tro|toi can ho tro/u', $text)) {
            $reply = 'Chào bạn! Mình là trợ lý EzyBuy. Bạn có thể hỏi mình về tìm sản phẩm, giá, danh mục, giỏ hàng, đặt hàng, thanh toán, giao hàng, đổi trả hoặc trạng thái đơn hàng.';
            $links[] = $this->pageLink('Xem tất cả sản phẩm', 'tat-ca-san-pham');
        } elseif (preg_match('/cam on|thanks|thank you|good job|hay qua/u', $text)) {
            $reply = 'Rất vui được hỗ trợ bạn! Nếu cần tìm hoặc đặt sản phẩm khác, cứ nhắn cho mình nhé.';
        } elseif (preg_match('/ten ban|ban la ai|day la ai|bot|tro ly/u', $text)) {
            $reply = 'Mình là trợ lý chat của EzyBuy, hỗ trợ tìm sản phẩm và hướng dẫn mua hàng trực tiếp trên website.';
        } elseif (preg_match('/gio cuoi|tam biet|bye|goodbye|hen gap/u', $text)) {
            $reply = 'Cảm ơn bạn đã ghé EzyBuy. Chúc bạn mua sắm vui vẻ!';
        } elseif (preg_match('/thoi gian giao|bao lau|may ngay|ship|van chuyen|giao hang|phi ship|phi giao/u', $text)) {
            $reply = 'Đơn hàng thường được giao trong 2–5 ngày làm việc, tùy khu vực và thời điểm đặt hàng. Phí giao hàng được thông báo khi xác nhận đơn. Nếu địa chỉ xa hoặc có biến động thời tiết, thời gian có thể dài hơn.';
            $links[] = $this->pageLink('Xem giỏ hàng', 'gio-hang');
        } elseif (preg_match('/thanh toan|tra tien|cod|ngan hang|chuyen khoan|vi dien tu|momo|zalopay|vnpay|the tin dung/u', $text)) {
            $reply = 'EzyBuy hỗ trợ COD (thanh toán khi nhận hàng), chuyển khoản ngân hàng và ví điện tử. Khi đặt hàng, bạn chọn phương thức phù hợp; đơn qua ví/ngân hàng sẽ ở trạng thái chờ xác nhận thanh toán.';
            $links[] = $this->pageLink('Đi tới giỏ hàng', 'gio-hang');
        } elseif (preg_match('/doi tra|doi san pham|tra hang|hoan tien|hoan hang|bao hanh|nhan hang khong dung/u', $text)) {
            $reply = 'Với sản phẩm còn nguyên tem, chưa qua sử dụng và lỗi từ nhà sản xuất, bạn có thể yêu cầu đổi/trả trong 7 ngày kể từ khi nhận hàng. Vui lòng giữ hóa đơn và liên hệ ngay để được hỗ trợ.';
        } elseif (preg_match('/giam gia|khuyen mai|uu dai|deal|sale|re duoc|gia re/u', $text)) {
            $links = $this->productLinks($model->discountedProducts());
            $reply = 'Các sản phẩm đang có mức giảm giá tốt nhất:';
        } elseif (preg_match('/ban chay|hot|noi bat|pho bien|top san pham|dat nhat|mua nhieu/u', $text)) {
            $links = $this->productLinks($model->bestSellingProducts());
            $reply = 'Đây là những sản phẩm được mua nhiều nhất:';
        } elseif (preg_match('/hang moi|san pham moi|vua ve|moi ve/u', $text)) {
            $links = $this->productLinks($model->newestProducts());
            $reply = 'Các sản phẩm vừa được cập nhật mới nhất:';
        } elseif (preg_match('/dat hang|mua hang|how to buy|huong dan mua|cach mua|thanh toan don/u', $text)) {
            $reply = 'Quy trình mua hàng: chọn sản phẩm → nhấn Thêm vào giỏ → mở Giỏ hàng và kiểm tra số lượng → Tiến hành đặt hàng → nhập người nhận, địa chỉ, số điện thoại và chọn COD/ngân hàng/ví điện tử.';
            $links[] = $this->pageLink('Mở giỏ hàng', 'gio-hang');
            $links[] = $this->pageLink('Bắt đầu mua sắm', 'tat-ca-san-pham');
        } elseif (preg_match('/gio hang|them vao gio|bo gio|xoa san pham|so luong/u', $text)) {
            $count = cart_count();
            $reply = $count > 0
                ? "Giỏ hàng hiện có $count sản phẩm (đơn vị số lượng). Bạn có thể thay đổi số lượng hoặc xóa mặt hàng tại trang giỏ hàng."
                : 'Giỏ hàng của bạn đang trống. Hãy chọn sản phẩm, sau đó nhấn “Thêm vào giỏ”.';
            $links[] = $this->pageLink('Mở giỏ hàng', 'gio-hang');
        } elseif (preg_match('/dang nhap|dang ky|tai khoan|mat khau|quen mat khau|cap nhat thong tin/u', $text)) {
            if (isset($_SESSION['user'])) {
                $reply = 'Bạn đang đăng nhập tài khoản ' . $_SESSION['user']['name'] . '. Có thể vào trang tài khoản để đăng xuất.';
            } else {
                $reply = 'Bạn cần đăng nhập để đặt hàng và lưu đơn. Bạn có thể đăng ký tài khoản bằng họ tên, email và mật khẩu.';
            }
            $links[] = $this->pageLink(
                isset($_SESSION['user']) ? 'Trang tài khoản' : 'Đăng nhập / Đăng ký',
                isset($_SESSION['user']) ? 'tai-khoan' : 'dang-nhap'
            );
        } elseif (preg_match('/tra cuu don|ma don|don hang|tinh trang don|trang thai don|kiem tra don/u', $text)) {
            if (!isset($_SESSION['user'])) {
                $reply = 'Bạn vui lòng đăng nhập để xem đơn hàng gắn với tài khoản. Hiện chưa có trang tra cứu công khai bằng mã đơn.';
                $links[] = $this->pageLink('Đăng nhập', 'dang-nhap');
            } else {
                $userId = (int)$_SESSION['user']['id'];
                if (preg_match('/#?(\d{1,10})/u', $text, $idMatch)) {
                    $order = $model->orderForUser((int)$idMatch[1], $userId);
                    if ($order) {
                        $paymentName = [
                            'COD' => 'COD',
                            'BANK' => 'Chuyển khoản ngân hàng',
                            'EWALLET' => 'Ví điện tử',
                        ][$order['payment_method']] ?? $order['payment_method'];
                        $reply = "Đơn #{$order['id']}: trạng thái \"{$order['status']}\", thanh toán {$paymentName} — {$order['payment_status']}. Tổng tiền "
                            . number_format((int)$order['total'], 0, ',', '.') . ' ₫.';
                    } else {
                        $reply = 'Không tìm thấy đơn hàng này trong tài khoản của bạn. Hãy kiểm tra lại mã đơn.';
                    }
                } else {
                    $orders = $model->recentOrdersForUser($userId);
                    if ($orders) {
                        $lines = [];
                        foreach ($orders as $order) {
                            $lines[] = "#{$order['id']} — "
                                . number_format((int)$order['total'], 0, ',', '.') . " ₫ — "
                                . "{$order['status']} ({$order['payment_status']})";
                        }
                        $reply = "Các đơn gần nhất:\n" . implode("\n", $lines)
                            . "\nBạn có thể nhắn mã đơn để xem chi tiết.";
                    } else {
                        $reply = 'Tài khoản của bạn chưa có đơn hàng nào.';
                    }
                }
            }
        } elseif (preg_match('/(lien he|so dien thoai|hotline|email|dia chi cua hang|fanpage|ho tro truc tiep)/u', $text)) {
            $reply = 'Bạn có thể nhắn câu hỏi tại cửa sổ chat này hoặc ghi thông tin liên hệ trong phần đặt hàng. Hiện website không có hotline công khai được cấu hình.';
        }

        if ($reply === '' && preg_match('/(tim|mua|ban co|co san pham|san pham|mat hang|hang nao|goi y|recommend|gia|duoi|tren|khoang|loai)/u', $text)) {
            $clean = preg_replace(
                '/\b(tim|kiem|mua|cho toi|giup toi|toi muon|ban co|san pham|mat hang|tim kiem|xem|goi y|gia|ve|voi|hay|mot|cai|loai|ban|co|khong|duoc|khong the)\b/u',
                ' ',
                $text
            );
            $clean = trim(preg_replace('/\s+/u', ' ', $clean));

            $minPrice = null;
            $maxPrice = null;
            if (preg_match('/duoi\s+(\d+(?:[.,]\d+)?)\s*(trieu|m|k|nghin|ngan|đ)?/u', $text, $match)) {
                $amount = (float)str_replace(',', '.', $match[1]);
                $unit = $match[2] ?? '';
                $maxPrice = str_contains($unit, 'tr') || $unit === 'm'
                    ? (int)($amount * 1000000)
                    : ($unit === 'k' ? (int)($amount * 1000) : (int)($amount * 1000));
            } elseif (preg_match('/(\d+(?:[.,]\d+)?)\s*(trieu|m)\s*tro xuong|tren|tu/u', $text, $match)) {
                $amount = (float)str_replace(',', '.', $match[1]);
                $unit = $match[2] ?? '';
                $minPrice = str_contains($unit, 'tr') || $unit === 'm' ? (int)($amount * 1000000) : null;
            }

            $all = $model->searchableProducts();
            $scored = [];
            $cleanTerms = array_values(array_filter(
                explode(' ', $clean),
                static function ($term) {
                    return mb_strlen($term, 'UTF-8') >= 2;
                }
            ));
            if (!$cleanTerms) {
                $cleanTerms = [$text];
            }

            foreach ($all as $product) {
                $haystack = normalize_vietnamese_text(
                    $product['name'] . ' ' . $product['category'] . ' ' . $product['description']
                );
                $score = 0;
                foreach ($cleanTerms as $term) {
                    if (str_contains($haystack, $term)) {
                        $score += 8;
                    }
                    similar_text($term, $haystack, $percent);
                    if ($percent >= 42) {
                        $score += 3;
                    }
                }
                if ($minPrice !== null && $product['price'] < $minPrice) {
                    $score = -100;
                }
                if ($maxPrice !== null && $product['price'] > $maxPrice) {
                    $score = -100;
                }
                if ($score > 0) {
                    $scored[] = [
                        'score' => $score + (int)$product['sold'] / 100000,
                        'product' => $product,
                    ];
                }
            }
            usort($scored, static function ($first, $second) {
                return $second['score'] <=> $first['score'];
            });
            $found = array_slice(array_column($scored, 'product'), 0, 4);

            if ($found) {
                $reply = 'Mình tìm được các sản phẩm phù hợp nhất:';
                $links = $this->productLinks($found);
            }
        }

        if ($reply === '') {
            $reply = 'Mình chưa có thông tin chính xác cho câu hỏi này. Bạn có thể mô tả rõ tên sản phẩm, danh mục, mức giá hoặc ý định mua hàng để mình tìm đúng hơn.';
            $links[] = $this->pageLink('Tìm sản phẩm', 'tat-ca-san-pham');
            $links[] = $this->pageLink('Xem giỏ hàng', 'gio-hang');
            $suggestions = ['Tìm tai nghe', 'Sản phẩm bán chạy', 'Cách thanh toán'];
        }

        $_SESSION['chat_history'][] = [
            'time' => date('c'),
            'message' => mb_substr($message, 0, 500, 'UTF-8'),
        ];
        $_SESSION['chat_history'] = array_slice($_SESSION['chat_history'], -10);

        $this->send(['ok' => true, 'reply' => $reply, 'links' => $links, 'suggestions' => $suggestions]);
    }

    private function pageLink(string $label, string $url): array
    {
        return ['label' => $label, 'url' => $url];
    }

    private function productLinks(array $products): array
    {
        $links = [];
        foreach ($products as $product) {
            $links[] = $this->pageLink(
                $product['name'] . ' — ' . number_format((int)$product['price'], 0, ',', '.') . ' ₫',
                product_url($product)
            );
        }

        return $links;
    }

    private function send(array $payload): void
    {
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }
}
