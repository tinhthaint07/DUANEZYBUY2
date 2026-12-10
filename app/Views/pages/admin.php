<div class="admin-page">
  <section class="admin-heading" aria-labelledby="admin-title">
    <div>
      <p class="admin-eyebrow">BẢNG ĐIỀU KHIỂN</p>
      <h1 id="admin-title">Trung tâm quản trị</h1>
      <p class="admin-heading__note">Quản lý danh mục sản phẩm và theo dõi hoạt động đơn hàng.</p>
    </div>
    <nav class="admin-shortcuts" aria-label="Điều hướng quản trị">
      <a href="#products">Sản phẩm</a>
      <a href="#coupons">Voucher</a>
      <a href="#orders">Đơn hàng</a>
    </nav>
  </section>

  <?php if ($msg): ?><p class="ok admin-notice" role="status"><?= e($msg) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="err admin-notice" role="alert"><?= e($error) ?></p><?php endif; ?>

  <section class="admin-stats" aria-label="Tổng quan cửa hàng">
    <article class="admin-stat">
      <span class="admin-stat__icon" aria-hidden="true">SP</span>
      <div><p>Tổng sản phẩm</p><strong><?= (int)$stats['product_count'] ?></strong></div>
      <span class="admin-stat__meta">Trong cửa hàng</span>
    </article>
    <article class="admin-stat">
      <span class="admin-stat__icon" aria-hidden="true">ĐH</span>
      <div><p>Tổng đơn hàng</p><strong><?= (int)$stats['order_count'] ?></strong></div>
      <span class="admin-stat__meta">Tất cả trạng thái</span>
    </article>
    <article class="admin-stat admin-stat--revenue">
      <span class="admin-stat__icon" aria-hidden="true">₫</span>
      <div><p>Doanh thu ghi nhận</p><strong><?= money($stats['revenue']) ?></strong></div>
      <span class="admin-stat__meta">Không gồm đơn đã hủy</span>
    </article>
  </section>

  <section class="admin-section" id="products" aria-labelledby="products-title">
    <div class="admin-section__heading">
      <div>
        <p class="admin-eyebrow">KHO HÀNG</p>
        <h2 id="products-title">Sản phẩm</h2>
        <p>Thêm mới, cập nhật thông tin hoặc gỡ sản phẩm khỏi cửa hàng.</p>
      </div>
      <span class="admin-count"><?= count($products) ?> sản phẩm</span>
    </div>

    <div class="admin-layout">
      <form method="post" class="admin-form checkout">
        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?>
        <div class="admin-form__heading">
          <p class="admin-eyebrow"><?= $edit ? 'CHỈNH SỬA' : 'THÔNG TIN SẢN PHẨM' ?></p>
          <h3><?= $edit ? 'Cập nhật sản phẩm #' . $edit['id'] : 'Thêm sản phẩm' ?></h3>
          <p><?= $edit ? 'Cập nhật các trường cần thiết rồi lưu thay đổi.' : 'Điền thông tin để đưa sản phẩm lên cửa hàng.' ?></p>
        </div>
        <div class="admin-field">
          <label for="product-name">Tên sản phẩm</label>
          <input id="product-name" name="name" placeholder="Ví dụ: Tai nghe không dây" value="<?= e($edit['name'] ?? '') ?>" required>
        </div>
        <div class="admin-field">
          <label for="product-category">Danh mục</label>
          <select id="product-category" name="category" required>
            <option value="">Chọn danh mục</option>
            <?php foreach ($cats as $cat): ?>
              <option value="<?= e($cat) ?>" <?= ($edit['category'] ?? '') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="admin-grid">
          <div class="admin-field">
            <label for="product-price">Giá bán (₫)</label>
            <input id="product-price" type="number" name="price" placeholder="0" min="1" value="<?= e($edit['price'] ?? '') ?>" required>
          </div>
          <div class="admin-field">
            <label for="product-old-price">Giá gốc (₫)</label>
            <input id="product-old-price" type="number" name="old_price" placeholder="0" min="0" value="<?= e($edit['old_price'] ?? '') ?>">
          </div>
          <div class="admin-field">
            <label for="product-icon">Biểu tượng</label>
            <input id="product-icon" name="icon" placeholder="📦" value="<?= e($edit['icon'] ?? '📦') ?>">
          </div>
          <div class="admin-field">
            <label for="product-rating">Đánh giá (0–5)</label>
            <input id="product-rating" type="number" name="rating" placeholder="5" min="0" max="5" step="0.1" value="<?= e($edit['rating'] ?? '5') ?>">
          </div>
          <div class="admin-field">
            <label for="product-sold">Đã bán</label>
            <input id="product-sold" type="number" name="sold" placeholder="0" min="0" value="<?= e($edit['sold'] ?? '0') ?>">
          </div>
        </div>
        <div class="admin-field">
          <label for="product-sale-ends-at">Kết thúc ưu đãi (giờ Việt Nam)</label>
          <input id="product-sale-ends-at" type="datetime-local" name="sale_ends_at" min="<?= e($saleMinDate) ?>" value="<?= e($edit && !empty($edit['sale_ends_at']) ? str_replace(' ', 'T', substr($edit['sale_ends_at'], 0, 16)) : '') ?>">
          <small>Nhập hạn để bật đồng hồ đếm ngược; bỏ trống nếu ưu đãi không có thời hạn.</small>
        </div>
        <div class="admin-field">
          <label for="product-description">Mô tả</label>
          <textarea id="product-description" name="description" placeholder="Mô tả ngắn về sản phẩm"><?= e($edit['description'] ?? '') ?></textarea>
        </div>
        <div class="admin-form__actions">
          <button class="btn" type="submit"><?= $edit ? 'Lưu thay đổi' : 'Thêm sản phẩm' ?></button>
          <?php if ($edit): ?><a class="admin-cancel" href="admin.php">Hủy chỉnh sửa</a><?php endif; ?>
        </div>
      </form>

      <div class="admin-table admin-table--products">
        <div class="admin-table__heading">
          <div><h3>Danh sách sản phẩm</h3><p><?= count($products) ?> mặt hàng trong cửa hàng</p></div>
        </div>
        <table>
          <thead><tr><th>Mã</th><th>Sản phẩm</th><th>Danh mục</th><th>Giá</th><th>Thao tác</th></tr></thead>
          <tbody>
          <?php foreach ($products as $product): ?>
            <tr>
              <td class="admin-id">#<?= (int)$product['id'] ?></td>
              <td><a class="admin-product-link" href="product.php?id=<?= $product['id'] ?>"><?= e($product['name']) ?></a></td>
              <td><span class="admin-category"><?= e($product['category']) ?></span></td>
              <td class="admin-price"><?= money($product['price']) ?></td>
              <td class="admin-actions">
                <a class="admin-action" href="admin.php?action=edit&id=<?= $product['id'] ?>">Sửa</a>
                <form method="post" class="inline-delete" onsubmit="return confirm('Xóa sản phẩm này?')">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $product['id'] ?>">
                  <button class="admin-action admin-action--delete" type="submit">Xóa</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$products): ?><tr><td class="admin-empty" colspan="5">Chưa có sản phẩm. Hãy thêm sản phẩm đầu tiên từ biểu mẫu.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
<script>
const adminForm = document.querySelector('.admin-form');
if (adminForm) {
  const rules = {
    price: { test: value => Number.isInteger(Number(value)) && Number(value) > 0, message: 'Giá bán phải là số nguyên lớn hơn 0.' },
    old_price: { test: value => value === '' || (Number.isInteger(Number(value)) && Number(value) >= 0), message: 'Giá gốc phải là số nguyên không âm.' },
    rating: { test: value => Number.isFinite(Number(value)) && Number(value) >= 0 && Number(value) <= 5, message: 'Đánh giá phải nằm trong khoảng 0 đến 5.' },
    sold: { test: value => Number.isInteger(Number(value)) && Number(value) >= 0, message: 'Số lượng đã bán phải là số nguyên không âm.' }
  };
  adminForm.addEventListener('submit', function (event) {
    Object.keys(rules).forEach(function (name) {
      const input = adminForm.elements[name];
      input.setCustomValidity(rules[name].test(input.value) ? '' : rules[name].message);
    });
    if (!adminForm.reportValidity()) event.preventDefault();
  });
}
</script>
  <section class="admin-section" id="coupons" aria-labelledby="coupons-title">
    <div class="admin-section__heading">
      <div>
        <p class="admin-eyebrow">ƯU ĐÃI</p>
        <h2 id="coupons-title">Voucher</h2>
        <p>Tạo, bật hoặc tắt mã giảm giá khách có thể áp dụng khi thanh toán.</p>
      </div>
      <span class="admin-count"><?= count($coupons) ?> mã voucher</span>
    </div>
    <div class="admin-layout">
      <form method="post" class="admin-form checkout">
        <input type="hidden" name="action" value="create_coupon">
        <div class="admin-form__heading">
          <p class="admin-eyebrow">MÃ GIẢM GIÁ</p>
          <h3>Tạo voucher</h3>
          <p>Mã từ 3–32 ký tự, gồm chữ, số, gạch nối hoặc gạch dưới.</p>
        </div>
        <div class="admin-field">
          <label for="coupon-code">Mã voucher</label>
          <input id="coupon-code" name="code" placeholder="Ví dụ: EZY10" minlength="3" maxlength="32" pattern="[A-Za-z0-9][A-Za-z0-9_\-]{2,31}" required>
        </div>
        <div class="admin-grid">
          <div class="admin-field">
            <label for="coupon-type">Kiểu giảm giá</label>
            <select id="coupon-type" name="discount_type" required>
              <option value="percent">Theo phần trăm</option>
              <option value="fixed">Theo số tiền</option>
            </select>
          </div>
          <div class="admin-field">
            <label id="coupon-value-label" for="coupon-value">Mức giảm (%)</label>
            <input id="coupon-value" type="number" name="discount_value" min="1" max="100" step="1" placeholder="Ví dụ: 10" aria-describedby="coupon-value-help" required>
            <small class="admin-field__help" id="coupon-value-help">Nhập tỷ lệ giảm từ 1 đến 100%.</small>
          </div>
          <div class="admin-field">
            <label for="coupon-minimum">Đơn hàng tối thiểu (₫)</label>
            <input id="coupon-minimum" type="number" name="min_subtotal" min="0" step="1000" value="0" required>
          </div>
          <div class="admin-field" id="coupon-cap-field">
            <label for="coupon-cap">Giảm tối đa (₫, tùy chọn)</label>
            <input id="coupon-cap" type="number" name="max_discount" min="1" step="1" placeholder="Để trống nếu không giới hạn" aria-describedby="coupon-cap-help">
            <small class="admin-field__help" id="coupon-cap-help">Chỉ dùng với voucher giảm theo phần trăm.</small>
          </div>
          <div class="admin-field">
            <label for="coupon-start">Bắt đầu áp dụng</label>
            <input id="coupon-start" type="datetime-local" name="starts_at">
          </div>
          <div class="admin-field">
            <label for="coupon-expiry">Hết hạn</label>
            <input id="coupon-expiry" type="datetime-local" name="expires_at">
          </div>
        </div>
        <div class="admin-form__actions">
          <button class="btn" type="submit">Tạo voucher</button>
        </div>
      </form>
      <div class="admin-table admin-table--coupons">
        <div class="admin-table__heading">
          <div><h3>Danh sách voucher</h3><p><?= count($coupons) ?> mã đã tạo</p></div>
        </div>
        <table>
          <thead><tr><th>Mã</th><th>Mức giảm</th><th>Đơn tối thiểu</th><th>Thời hạn</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
          <tbody>
          <?php foreach ($coupons as $coupon): ?>
            <tr>
              <td class="admin-customer"><?= e($coupon['code']) ?></td>
              <td><?= $coupon['discount_type'] === 'percent' ? (int)$coupon['discount_value'] . '%' : money((int)$coupon['discount_value']) ?></td>
              <td><?= money((int)$coupon['min_subtotal']) ?></td>
              <td class="admin-date"><?= e($coupon['starts_at'] ?: 'Không giới hạn') ?><br><?= e($coupon['expires_at'] ?: 'Không hết hạn') ?></td>
              <td><?= (int)$coupon['active'] === 1 ? 'Đang bật' : 'Đã tắt' ?></td>
              <td class="admin-actions">
                <form method="post" class="inline-delete">
                  <input type="hidden" name="action" value="toggle_coupon">
                  <input type="hidden" name="id" value="<?= (int)$coupon['id'] ?>">
                  <button class="admin-action" type="submit"><?= (int)$coupon['active'] === 1 ? 'Tắt' : 'Bật' ?></button>
                </form>
                <form method="post" class="inline-delete" onsubmit="return confirm('Xóa voucher này?')">
                  <input type="hidden" name="action" value="delete_coupon">
                  <input type="hidden" name="id" value="<?= (int)$coupon['id'] ?>">
                  <button class="admin-action admin-action--delete" type="submit">Xóa</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$coupons): ?><tr><td class="admin-empty" colspan="6">Chưa có voucher. Tạo mã đầu tiên từ biểu mẫu.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
  <section class="admin-section" id="orders" aria-labelledby="orders-title">
    <div class="admin-section__heading">
      <div>
        <p class="admin-eyebrow">VẬN HÀNH</p>
        <h2 id="orders-title">Đơn hàng</h2>
        <p>Cập nhật trạng thái và xem thông tin thanh toán, giao nhận.</p>
      </div>
      <span class="admin-count"><?= count($orders) ?> đơn gần nhất</span>
    </div>
    <div class="admin-table admin-table--orders">
      <table>
        <thead><tr><th>Mã</th><th>Khách hàng</th><th>Liên hệ</th><th>Tổng tiền</th><th>Thanh toán</th><th>Ngày đặt</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $order): ?>
          <tr>
            <td class="admin-id">#<?= (int)$order['id'] ?></td>
            <td class="admin-customer"><?= e($order['customer_name'] ?? '') ?></td>
            <td class="admin-contact">
              <?= e($order['phone'] ?? '') ?><br><span><?= e($order['address'] ?? '') ?></span>
              <?php if (!empty($order['invoice_requested'])): ?>
                <br><span>Hóa đơn: <?= e($order['invoice_company'] ?? '') ?> · MST <?= e($order['invoice_tax_code'] ?? '') ?></span>
                <br><span><?= e($order['invoice_address'] ?? '') ?></span>
              <?php endif; ?>
            </td>
            <td class="admin-price">
              <?= money((int)$order['total']) ?><br>
              <span class="admin-subtext">
                Hàng <?= money((int)($order['subtotal'] ?? 0) ?: (int)$order['total']) ?> ·
                Ship <?= money((int)($order['shipping_fee'] ?? 0)) ?>
                <?php if ((int)($order['discount'] ?? 0) > 0): ?> · Giảm <?= money((int)$order['discount']) ?><?php endif; ?>
              </span>
              <?php if (!empty($order['coupon_code'])): ?><br><span class="admin-subtext">Mã <?= e($order['coupon_code']) ?></span><?php endif; ?>
            </td>
            <td>
              <?= e($order['payment_method'] ?? 'COD') ?><br>
              <span class="admin-subtext"><?= e($order['payment_status'] ?? '') ?></span><br>
              <span class="admin-subtext"><?= e(checkout_shipping_options()[$order['shipping_method'] ?? 'standard']['label'] ?? 'Giao tiêu chuẩn') ?></span>
            </td>
            <td class="admin-date"><?= e((new DateTimeImmutable($order['created'], $utcTimezone))->setTimezone($vietnamTimezone)->format('Y-m-d H:i:s')) ?></td>
            <td>
              <form method="post" class="admin-status-form">
                <input type="hidden" name="action" value="update_order">
                <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                <select name="status" aria-label="Trạng thái đơn hàng #<?= (int)$order['id'] ?>">
                  <?php foreach ($orderStatuses as $status): ?>
                    <option value="<?= e($status) ?>" <?= ($order['status'] ?? 'Mới') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="admin-action" type="submit">Lưu</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?><tr><td class="admin-empty" colspan="7">Chưa có đơn hàng nào.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

