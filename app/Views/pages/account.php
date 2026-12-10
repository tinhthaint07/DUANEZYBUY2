<?php require __DIR__ . '/../layout/header.php'; ?>
<section class="account-page" aria-labelledby="account-title">
  <header class="account-heading">
    <div>
      <p class="account-eyebrow">TÀI KHOẢN CỦA BẠN</p>
      <h1 id="account-title">Đơn hàng của tôi</h1>
      <p>Theo dõi trạng thái và xem lại các đơn hàng gần đây.</p>
    </div>
    <a class="account-shop-link" href="index.php?all=1">Tiếp tục mua sắm</a>
  </header>

  <?php if (!$orders): ?>
    <div class="account-empty">
      <h2>Bạn chưa có đơn hàng nào</h2>
      <p>Đơn hàng của bạn sẽ xuất hiện tại đây sau khi đặt hàng thành công.</p>
      <a class="btn" href="index.php?all=1">Khám phá sản phẩm</a>
    </div>
  <?php else: ?>
    <div class="account-orders">
      <?php foreach ($orders as $order): ?>
        <?php
          $orderId = (int)$order['id'];
          $status = (string)($order['status'] ?? 'Mới');
          $statusClass = $statusClasses[$status] ?? 'unknown';
          $paymentLabel = $paymentLabels[$order['payment_method'] ?? 'COD'] ?? (string)($order['payment_method'] ?? 'COD');
          $shippingLabel = $shippingOptions[$order['shipping_method'] ?? 'standard']['label'] ?? 'Giao tiêu chuẩn';
          $orderSubtotal = (int)($order['subtotal'] ?? 0) ?: (int)$order['total'];
          $created = (new DateTimeImmutable($order['created'], $utcTimezone))->setTimezone($vietnamTimezone);
        ?>
        <article class="account-order" aria-label="Đơn hàng #<?= $orderId ?>">
          <header class="account-order__header">
            <div class="account-order__reference">
              <span>Mã đơn</span>
              <strong>#<?= $orderId ?></strong>
            </div>
            <div class="account-order__date">
              <span>Ngày đặt</span>
              <time datetime="<?= e($created->format(DateTimeInterface::ATOM)) ?>"><?= e($created->format('d/m/Y · H:i')) ?></time>
            </div>
            <span class="account-status account-status--<?= e($statusClass) ?>"><?= e($status) ?></span>
          </header>

          <div class="account-order__items">
            <?php foreach ($itemsByOrder[$orderId] ?? [] as $item): ?>
              <?php $productId = (int)$item['product_id']; ?>
              <div class="account-order__item">
                <span class="account-order__item-name">
                  <?php if ($item['product_name'] !== null): ?>
                    <a href="product.php?id=<?= $productId ?>"><?= e($item['product_name']) ?></a>
                  <?php else: ?>
                    Sản phẩm #<?= $productId ?> (không còn kinh doanh)
                  <?php endif; ?>
                  <small>Số lượng: <?= (int)$item['qty'] ?></small>
                </span>
                <span><?= money((int)$item['price'] * (int)$item['qty']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>

          <footer class="account-order__footer">
            <div>
              <span><?= e($order['customer_name'] ?? '') ?> · <?= e($order['phone'] ?? '') ?></span>
              <small><?= e($order['address'] ?? '') ?></small>
              <small><?= e($paymentLabel) ?> · <?= e($order['payment_status'] ?? '') ?></small>
              <small>Tiền hàng <?= money($orderSubtotal) ?> · <?= e($shippingLabel) ?> <?= money((int)($order['shipping_fee'] ?? 0)) ?></small>
              <?php if (!empty($order['coupon_code'])): ?><small>Voucher <?= e($order['coupon_code']) ?> · giảm <?= money((int)$order['discount']) ?></small><?php endif; ?>
              <?php if (!empty($order['invoice_requested'])): ?>
                <small>Hóa đơn: <?= e($order['invoice_company'] ?? '') ?> · MST <?= e($order['invoice_tax_code'] ?? '') ?></small>
                <small>Địa chỉ hóa đơn: <?= e($order['invoice_address'] ?? '') ?></small>
              <?php endif; ?>
            </div>
            <strong class="account-order__total"><?= money((int)$order['total']) ?></strong>
          </footer>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
