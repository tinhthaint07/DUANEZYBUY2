<?php require __DIR__ . '/../layout/header.php'; ?>
<h1>Giỏ hàng</h1>
<?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif; ?>
<?php if (!$items): ?>
  <p class="empty">Giỏ hàng đang trống. <a href="index.php">Chọn sản phẩm</a></p>
<?php else: ?>
  <div class="cart-layout" data-cart-selection>
    <section class="cart-list-panel" aria-label="Sản phẩm trong giỏ hàng">
      <div class="cart-toolbar">
        <label class="cart-select-all">
          <input type="checkbox" data-cart-select-all <?= $selectedCount === count($items) ? 'checked' : '' ?>>
          <span>Chọn tất cả (<?= count($items) ?> sản phẩm)</span>
        </label>
        <form method="post">
          <input type="hidden" name="a" value="delete_selected">
          <button class="link" type="submit" data-cart-delete-selected <?= $selectedCount === 0 ? 'disabled' : '' ?>>Xóa đã chọn</button>
        </form>
      </div>
      <div class="cart-table-wrap">
        <table class="cart-table" aria-label="Sản phẩm trong giỏ hàng">
          <?php foreach ($items as $item): ?>
            <tr data-cart-item data-line-total="<?= (int)$item['price'] * (int)$item['qty'] ?>">
              <td class="cart-select-cell">
                <input type="checkbox" data-cart-select data-product-id="<?= (int)$item['id'] ?>" aria-label="Chọn <?= e($item['name']) ?>" <?= isset($selected[$item['id']]) ? 'checked' : '' ?>>
              </td>
              <td class="ic"><?= pic($item) ?></td>
              <td><a href="product.php?id=<?= $item['id'] ?>"><?= e($item['name']) ?></a><br><small><?= money($item['price']) ?></small></td>
              <td>
                <form method="post">
                  <input type="hidden" name="a" value="set"><input type="hidden" name="id" value="<?= $item['id'] ?>">
                  <label class="cart-quantity">Số lượng <input type="number" name="qty" value="<?= $item['qty'] ?>" min="0" max="99" required></label>
                  <button class="link">Cập nhật</button>
                </form>
              </td>
              <td><b><?= money($item['price'] * $item['qty']) ?></b></td>
              <td>
                <form method="post"><input type="hidden" name="a" value="del"><input type="hidden" name="id" value="<?= $item['id'] ?>"><button class="link" aria-label="Xóa <?= e($item['name']) ?> khỏi giỏ hàng">Xóa</button></form>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
    </section>
    <aside class="cart-summary">
      <h2>Thông tin đơn hàng</h2>
      <div class="cart-summary-row">
        <span>Sản phẩm đã chọn</span>
        <strong><span data-selected-count><?= $selectedCount ?></span></strong>
      </div>
      <div class="cart-summary-row cart-summary-total">
        <span>Tổng cộng</span>
        <strong data-selected-total><?= money($selectedTotal) ?></strong>
      </div>
      <a class="btn<?= $selectedCount === 0 ? ' is-disabled' : '' ?>" href="<?= isset($_SESSION['user']) ? 'checkout.php' : 'auth.php' ?>" data-cart-checkout aria-disabled="<?= $selectedCount === 0 ? 'true' : 'false' ?>" <?= $selectedCount === 0 ? 'tabindex="-1"' : '' ?>>Tiến hành đặt hàng</a>
      <?php if (!isset($_SESSION['user'])): ?><small>Bạn cần <a href="auth.php">đăng nhập</a> để đặt hàng.</small><?php endif; ?>
      <small>Chọn sản phẩm muốn mua để cập nhật tổng tiền và tiếp tục đặt hàng.</small>
    </aside>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
