<?php
require_once 'config.php';
if (!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit;
}

$cart = $_SESSION['cart'] ?? [];
function checkout_items($db, $cart) {
    $items = [];
    $total = 0;
    $st = $db->prepare('SELECT * FROM products WHERE id = ?');
    foreach ($cart as $id => $qty) {
        $st->execute([(int)$id]);
        if ($p = $st->fetch()) {
            $p['qty'] = max(1, (int)$qty);
            $items[] = $p;
            $total += $p['price'] * $p['qty'];
        }
    }
    return [$items, $total];
}

$done = null;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$items, $total] = checkout_items($db, $cart);
    $name = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $paymentMethods = ['COD', 'BANK', 'EWALLET'];
    $payment = $_POST['payment_method'] ?? 'COD';
    if (!in_array($payment, $paymentMethods, true)) $payment = '';
    $paymentStatus = $payment === 'COD' ? 'Chờ thanh toán' : 'Chờ xác nhận';
    if (!$items) {
        $error = 'Giỏ hàng đang trống.';
    } elseif ($name === '' || $phone === '' || $address === '' || $payment === '') {
        $error = 'Vui lòng nhập đầy đủ họ tên, số điện thoại, địa chỉ và phương thức thanh toán.';
    } else {
        try {
            $db->beginTransaction();
            $st = $db->prepare("INSERT INTO orders(user_id,total,address,customer_name,phone,status,payment_method,payment_status) VALUES(?,?,?,?,?,'Mới',?,?)");
            $st->execute([$_SESSION['user']['id'], $total, $address, $name, $phone, $payment, $paymentStatus]);
            $orderId = (int)$db->lastInsertId();
            $itemSt = $db->prepare('INSERT INTO order_items(order_id,product_id,qty,price) VALUES(?,?,?,?)');
            foreach ($items as $item) {
                $itemSt->execute([$orderId, $item['id'], $item['qty'], $item['price']]);
            }
            $db->commit();
            $_SESSION['cart'] = [];
            $done = $orderId;
            $doneOrder = $db->prepare('SELECT payment_method, payment_status FROM orders WHERE id = ?');
            $doneOrder->execute([$done]);
            $doneOrder = $doneOrder->fetch();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            $error = 'Không thể tạo đơn hàng. Vui lòng thử lại.';
        }
    }
}

[$items, $total] = checkout_items($db, $_SESSION['cart'] ?? []);
$title = 'Đặt hàng';
require 'header.php';
?>
<h1 class="ttl">Thông tin đặt hàng</h1>
<?php if ($done): ?>
  <div class="ok">
    <strong>Đặt hàng thành công!</strong><br>
    Mã đơn hàng: #<?= $done ?><br>
    Phương thức thanh toán:
    <?= $doneOrder['payment_method'] === 'BANK' ? 'Chuyển khoản ngân hàng' : ($doneOrder['payment_method'] === 'EWALLET' ? 'Ví điện tử' : 'COD — thanh toán khi nhận hàng') ?><br>
    Trạng thái thanh toán: <?= e($doneOrder['payment_status']) ?>
  </div>
  <p><a class="btn" href="index.php">Tiếp tục mua sắm</a></p>
<?php elseif (!$items): ?>
  <p class="empty">Giỏ hàng đang trống. <a href="index.php">Chọn sản phẩm</a></p>
<?php else: ?>
  <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
  <div class="checkout-layout">
    <form method="post" class="checkout checkout-form">
      <h2>Thông tin nhận hàng</h2>
      <input name="customer_name" placeholder="Họ và tên người nhận" value="<?= e($_SESSION['user']['name']) ?>" required>
      <input name="phone" placeholder="Số điện thoại" pattern="[0-9+() -]{9,15}" required>
      <textarea name="address" placeholder="Địa chỉ giao hàng chi tiết" required></textarea>
      <h2>Thanh toán</h2>
      <label class="payment-option">
        <input type="radio" name="payment_method" value="COD" checked>
        <span><strong>Thanh toán khi nhận hàng (COD)</strong><small>Thanh toán bằng tiền mặt cho nhân viên giao hàng.</small></span>
      </label>
      <label class="payment-option">
        <input type="radio" name="payment_method" value="BANK">
        <span><strong>Chuyển khoản ngân hàng</strong><small>Chuyển khoản và ghi mã đơn sau khi cửa hàng xác nhận.</small></span>
      </label>
      <label class="payment-option">
        <input type="radio" name="payment_method" value="EWALLET">
        <span><strong>Ví điện tử</strong><small>Momo, ZaloPay hoặc VNPay — sử dụng mã thanh toán sau khi đặt hàng.</small></span>
      </label>
      <div class="payment-note" id="payment-note">
        <strong>COD</strong><small>Bạn thanh toán trực tiếp khi nhận hàng.</small>
      </div>
      <button class="btn">Xác nhận đặt hàng</button>
    </form>
    <aside class="checkout">
      <h2>Đơn hàng của bạn</h2>
      <?php foreach ($items as $item): ?>
        <div class="order-summary-row">
          <span><?= e($item['name']) ?> × <?= $item['qty'] ?></span>
          <strong><?= money($item['price'] * $item['qty']) ?></strong>
        </div>
      <?php endforeach; ?>
      <div class="order-summary-total">Tổng cộng: <strong><?= money($total) ?></strong></div>
    </aside>
  </div>
<?php endif; require 'footer.php'; ?>
