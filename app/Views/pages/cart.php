<?php require __DIR__ . '/../layout/header.php'; ?>
<h1>Giỏ hàng</h1>
<?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif; ?>
<?php if (!$items): ?>
  <p class="empty">Giỏ hàng đang trống. <a href="trang-chu">Chọn sản phẩm</a></p>
<?php else: ?>
  <div class="cart-layout" data-cart-selection>
    <section class="cart-list-panel" aria-label="Sản phẩm trong giỏ hàng">
      <div class="cart-toolbar">
        <label class="cart-select-all">
          <input type="checkbox" data-cart-select-all <?= $selectedCount === count($items) ? 'checked' : '' ?>>
          <span>Chọn tất cả (<?= count($items) ?> sản phẩm)</span>
        </label>
        <form method="post" action="gio-hang">
          <input type="hidden" name="a" value="delete_selected">
          <button class="link" type="submit" data-cart-delete-selected <?= $selectedCount === 0 ? 'disabled' : '' ?>>Xóa đã chọn</button>
        </form>
      </div>
      <div class="cart-shop-group">
        <div class="cart-shop-heading">
          <label><input type="checkbox" data-cart-shop-all aria-label="Chọn sản phẩm của shop"></label>
          <strong>EzyBuy Official</strong>
        </div>
        <?php foreach ($items as $item): ?>
          <article class="cart-item" data-cart-item data-line-total="<?= (int)$item['price'] * (int)$item['qty'] ?>">
            <input type="checkbox" data-cart-select data-product-id="<?= (int)$item['id'] ?>" aria-label="Chọn <?= e($item['name']) ?>" <?= isset($selected[$item['id']]) ? 'checked' : '' ?>>
            <a class="cart-item__image" href="<?= e(product_url($item)) ?>"><?= pic($item) ?></a>
            <div class="cart-item__info">
              <a href="<?= e(product_url($item)) ?>"><?= e($item['name']) ?></a>
              <small>Shop: <?= e($item['shop_name'] ?: 'EzyBuy') ?></small>
              <strong><?= money($item['price']) ?></strong>
            </div>
            <form method="post" action="gio-hang" class="cart-item__qty">
              <input type="hidden" name="a" value="set"><input type="hidden" name="id" value="<?= $item['id'] ?>">
              <button type="button" data-cart-qty-minus aria-label="Giảm số lượng">−</button>
              <input type="number" name="qty" value="<?= $item['qty'] ?>" min="0" max="99" required aria-label="Số lượng">
              <button type="button" data-cart-qty-plus aria-label="Tăng số lượng">+</button>
            </form>
            <strong class="cart-item__total"><?= money($item['price'] * $item['qty']) ?></strong>
            <form method="post" action="gio-hang" class="cart-item__delete">
              <input type="hidden" name="a" value="del"><input type="hidden" name="id" value="<?= $item['id'] ?>">
              <button class="link" aria-label="Xóa <?= e($item['name']) ?> khỏi giỏ hàng">Xóa</button>
            </form>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
    <aside class="cart-summary">
      <h2>Thông tin đơn hàng</h2>
      <div class="coupon-box">
        <label for="cart-voucher">Mã giảm giá</label>
        <div class="coupon-controls">
          <input id="cart-voucher" name="voucher" placeholder="Nhập voucher">
          <button type="button" class="btn" data-cart-voucher>Áp dụng</button>
        </div>
        <p class="coupon-message" data-cart-voucher-message></p>
      </div>
      <div class="cart-summary-row">
        <span>Sản phẩm đã chọn</span>
        <strong><span data-selected-count><?= $selectedCount ?></span> sản phẩm</strong>
      </div>
      <div class="cart-summary-row cart-summary-total">
        <span>Tổng cộng</span>
        <strong data-selected-total><?= money($selectedTotal) ?></strong>
      </div>
      <a class="btn<?= $selectedCount === 0 ? ' is-disabled' : '' ?>" href="<?= current_user() ? 'thanh-toan' : 'dang-nhap' ?>" data-cart-checkout aria-disabled="<?= $selectedCount === 0 ? 'true' : 'false' ?>" <?= $selectedCount === 0 ? 'tabindex="-1"' : '' ?>>Tiến hành đặt hàng</a>
      <?php if (!current_user()): ?><small>Bạn cần <a href="dang-nhap">đăng nhập</a> để đặt hàng.</small><?php endif; ?>
      <small>Chọn sản phẩm muốn mua để cập nhật tổng tiền.</small>
    </aside>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
