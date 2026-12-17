<?php require __DIR__ . '/../layout/header.php'; ?>
<div class="admin-page">
  <section class="admin-heading">
    <div>
      <p class="admin-eyebrow">KHU NHÂN VIÊN</p>
      <h1 id="staff-title">Bảng điều khiển nhân viên</h1>
      <p class="admin-heading__note">Xin chào <strong><?= e($currentUser['name'] ?? '') ?></strong> — xử lý đơn hàng và hỗ trợ vận hành cửa hàng.</p>
    </div>
    <nav class="admin-shortcuts" aria-label="Điều hướng nhân viên">
      <a href="nhan-vien#orders">Đơn hàng</a>
      <a href="nhan-vien#products">Sản phẩm</a>
      <a href="quan-tri/anh">Ảnh SP</a>
    </nav>
  </section>

  <?php if ($msg): ?><p class="ok admin-notice" role="status"><?= e($msg) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="err admin-notice" role="alert"><?= e($error) ?></p><?php endif; ?>

  <section class="admin-stats">
    <article class="admin-stat"><span>Tổng đơn hàng</span><strong><?= number_format((int)($stats['orders'] ?? 0), 0, ',', '.') ?></strong></article>
    <article class="admin-stat"><span>Sản phẩm</span><strong><?= number_format((int)($stats['products'] ?? 0), 0, ',', '.') ?></strong></article>
  </section>

  <section class="admin-section" id="products">
    <div class="admin-section__heading"><h2>Đăng sản phẩm</h2></div>
    <?php if ($assignedProducts): ?>
      <p><strong>Sản phẩm được phân công:</strong>
        <?php foreach ($assignedProducts as $assignedProduct): ?>#<?= (int)$assignedProduct['id'] ?> <?= e($assignedProduct['name']) ?>; <?php endforeach; ?>
      </p>
    <?php endif; ?>
    <form method="post" action="nhan-vien#products" class="admin-form checkout" enctype="multipart/form-data">
      <input type="hidden" name="action" value="create_product">
      <div class="admin-field"><label for="staff-product-name">Tên sản phẩm</label><input id="staff-product-name" name="name" required></div>
      <div class="admin-field"><label for="staff-product-shop">Tên shop</label><input id="staff-product-shop" name="shop_name" value="EzyBuy" maxlength="120" required></div>
      <div class="admin-field"><label for="staff-product-category">Danh mục</label><select id="staff-product-category" name="category" required><option value="">Chọn danh mục</option><?php foreach ($cats as $cat): ?><option value="<?= e($cat) ?>"><?= e($cat) ?></option><?php endforeach; ?></select></div>
      <div class="admin-grid">
        <div class="admin-field"><label for="staff-product-price">Giá bán</label><input id="staff-product-price" type="number" name="price" min="1" required></div>
        <div class="admin-field"><label for="staff-product-old-price">Giá gốc</label><input id="staff-product-old-price" type="number" name="old_price" min="0" value="0"></div>
        <div class="admin-field"><label for="staff-product-rating">Đánh giá</label><input id="staff-product-rating" type="number" name="rating" min="0" max="5" step="0.1" value="5"></div>
        <div class="admin-field"><label for="staff-product-sold">Đã bán</label><input id="staff-product-sold" type="number" name="sold" min="0" value="0"></div>
      </div>
      <div class="admin-field"><label for="staff-product-icon">Biểu tượng</label><input id="staff-product-icon" name="icon" value="📦"></div>
      <div class="admin-field"><label for="staff-product-description">Mô tả</label><textarea id="staff-product-description" name="description"></textarea></div>
      <fieldset class="admin-field">
        <legend>Ảnh minh họa sản phẩm (4 góc ảnh)</legend>
        <?php foreach ([1=>'Ảnh chính',2=>'Ảnh chi tiết',3=>'Ảnh góc',4=>'Ảnh bao bì'] as $slot=>$label): ?>
          <label for="staff-product-image-<?= $slot ?>"><?= e($label) ?></label>
          <input id="staff-product-image-<?= $slot ?>" type="file" name="product_image_<?= $slot ?>" accept="image/jpeg,image/png,image/webp">
        <?php endforeach; ?>
        <small>JPG, PNG hoặc WEBP, tối đa 8MB mỗi ảnh.</small>
      </fieldset>
      <div class="admin-form__actions"><button class="btn" type="submit">Đăng sản phẩm</button></div>
    </form>
  </section>

  <section class="admin-section" id="orders">
    <div class="admin-section__heading"><h2>Đơn hàng</h2></div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>Mã</th><th>Khách hàng</th><th>Trạng thái</th><th>Thanh toán</th><th>Cập nhật</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $order): ?>
          <tr>
            <td>#<?= (int)$order['id'] ?></td>
            <td><?= e($order['customer_name'] ?: $order['address']) ?></td>
            <td><?= e($order['status']) ?></td>
            <td><?= e($order['payment_status']) ?></td>
            <td>
              <form method="post" action="nhan-vien" class="admin-status-form">
                <input type="hidden" name="action" value="update_order">
                <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                <select name="status">
                  <?php foreach (['Mới', 'Đang xử lý', 'Đang giao', 'Hoàn thành', 'Đã hủy'] as $status): ?>
                    <option value="<?= e($status) ?>" <?= $status === $order['status'] ? 'selected' : '' ?>><?= e($status) ?></option>
                  <?php endforeach; ?>
                </select>
                <select name="payment_status">
                  <?php foreach (['Chờ thanh toán', 'Chờ xác nhận', 'Đã thanh toán', 'Hoàn tiền'] as $status): ?>
                    <option value="<?= e($status) ?>" <?= $status === $order['payment_status'] ? 'selected' : '' ?>><?= e($status) ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="admin-action" type="submit">Lưu</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
