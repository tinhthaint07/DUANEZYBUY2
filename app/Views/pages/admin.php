<div class="admin-page">
  <section class="admin-heading" aria-labelledby="admin-title">
    <div>
      <p class="admin-eyebrow">BẢNG ĐIỀU KHIỂN · <?= e($userRoles[$currentUser['role'] ?? 'customer'] ?? 'Quản trị') ?></p>
      <h1 id="admin-title">Trung tâm quản trị</h1>
      <p class="admin-heading__note">Xin chào <strong><?= e($currentUser['name'] ?? '') ?></strong> — quản lý sản phẩm, danh mục, đơn hàng, voucher và phân quyền hệ thống.</p>
    </div>
    <nav class="admin-shortcuts" aria-label="Điều hướng quản trị">
      <a href="quan-tri#overview" data-admin-tab="overview">Tổng quan</a>
      <a href="quan-tri#products" data-admin-tab="products">Sản phẩm</a>
      <a href="quan-tri#categories" data-admin-tab="categories">Danh mục</a>
      <a href="quan-tri#coupons" data-admin-tab="coupons">Voucher</a>
      <a href="quan-tri#orders" data-admin-tab="orders">Đơn hàng</a>
      <?php if ($isFullAdmin): ?><a href="quan-tri#profiles" data-admin-tab="profiles">Hồ sơ</a><?php endif; ?>
      <?php if ($isFullAdmin): ?><a href="quan-tri#users" data-admin-tab="users">Tài khoản</a><?php endif; ?>
      <a href="quan-tri/anh">Ảnh SP</a>
    </nav>
  </section>

  <?php if ($msg): ?><p class="ok admin-notice" role="status"><?= e($msg) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="err admin-notice" role="alert"><?= e($error) ?></p><?php endif; ?>

  <div data-admin-panel="overview">
  <section class="admin-stats" aria-label="Tổng quan cửa hàng">
    <article class="admin-stat">
      <span class="admin-stat__icon" aria-hidden="true">SP</span>
      <div><p>Tổng sản phẩm</p><strong><?= (int)$stats['product_count'] ?></strong></div>
      <span class="admin-stat__meta"><?= (int)$stats['category_count'] ?> danh mục đang mở</span>
    </article>
    <article class="admin-stat">
      <span class="admin-stat__icon" aria-hidden="true">TK</span>
      <div><p>Tài khoản</p><strong><?= (int)$stats['user_count'] ?></strong></div>
      <span class="admin-stat__meta">Khách hàng &amp; nhân sự</span>
    </article>
    <article class="admin-stat">
      <span class="admin-stat__icon" aria-hidden="true">ĐH</span>
      <div><p>Tổng đơn hàng</p><strong><?= (int)$stats['order_count'] ?></strong></div>
      <span class="admin-stat__meta">Tất cả trạng thái</span>
    </article>
    <article class="admin-stat admin-stat--revenue">
      <span class="admin-stat__icon" aria-hidden="true">₫</span>
      <div><p>Doanh thu ghi nhận</p><strong><?= money($stats['revenue']) ?></strong></div>
      <span class="admin-stat__meta">Hoàn thành: <?= money($stats['completed_revenue']) ?></span>
    </article>
  </section>

  <section class="admin-reports" aria-label="Báo cáo chi tiết">
    <div class="admin-report-card">
      <h3>Đơn hàng theo trạng thái</h3>
      <?php $totalOrdersForBar = max(1, (int)$stats['order_count']); ?>
      <?php if (!$statusBreakdown): ?>
        <p class="admin-empty">Chưa có dữ liệu đơn hàng.</p>
      <?php else: ?>
        <div class="admin-bars">
          <?php foreach ($statusBreakdown as $row): ?>
            <?php $pct = (int)round((int)$row['order_count'] * 100 / $totalOrdersForBar); ?>
            <div class="admin-bar-row">
              <div class="admin-bar-row__head">
                <span><?= e($row['status']) ?> (<?= (int)$row['order_count'] ?>)</span>
                <strong><?= money((int)$row['total_amount']) ?></strong>
              </div>
              <div class="admin-bar-track"><span style="width:<?= $pct ?>%"></span></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <div class="admin-report-card">
      <h3>Top 5 sản phẩm bán chạy</h3>
      <?php if (!$topProducts): ?>
        <p class="admin-empty">Chưa có sản phẩm.</p>
      <?php else: ?>
        <ul class="admin-top-list">
          <?php foreach ($topProducts as $top): ?>
            <li>
              <div>
                <a class="admin-product-link" href="<?= e(product_url($top)) ?>"><?= e($top['name']) ?></a>
                <small><?= e($top['category']) ?> · <?= money((int)$top['price']) ?></small>
              </div>
              <strong><?= number_format((int)$top['sold'], 0, ',', '.') ?> đã bán</strong>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </section>
  </div>

  <section class="admin-section" data-admin-panel="products" aria-labelledby="products-title">
    <div class="admin-section__heading">
      <div>
        <p class="admin-eyebrow">KHO HÀNG</p>
        <h2 id="products-title">Sản phẩm</h2>
        <p>Thêm mới, cập nhật thông tin hoặc gỡ sản phẩm khỏi cửa hàng.</p>
      </div>
      <span class="admin-count"><?= count($products) ?> sản phẩm</span>
    </div>

    <div class="admin-layout">
      <form method="post" action="quan-tri" class="admin-form checkout" id="admin-product-form" enctype="multipart/form-data">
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
        <div class="admin-field">
          <label for="product-shop-name">Tên shop</label>
          <input id="product-shop-name" name="shop_name" maxlength="120" placeholder="Ví dụ: EzyBuy Official" value="<?= e($edit['shop_name'] ?? 'EzyBuy') ?>" required>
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
        <fieldset class="admin-field">
          <legend>Ảnh minh họa sản phẩm (4 góc ảnh)</legend>
          <?php foreach ([1=>'Ảnh chính',2=>'Ảnh chi tiết',3=>'Ảnh góc',4=>'Ảnh bao bì'] as $slot=>$label): ?>
            <label for="product-image-<?= $slot ?>"><?= e($label) ?></label>
            <input id="product-image-<?= $slot ?>" type="file" name="product_image_<?= $slot ?>" accept="image/jpeg,image/png,image/webp">
          <?php endforeach; ?>
          <small>JPG, PNG hoặc WEBP, tối đa 8MB mỗi ảnh. Có thể bỏ trống khi chỉnh sửa.</small>
        </fieldset>
        <div class="admin-form__actions">
          <button class="btn" type="submit"><?= $edit ? 'Lưu thay đổi' : 'Thêm sản phẩm' ?></button>
          <?php if ($edit): ?><a class="admin-cancel" href="quan-tri">Hủy chỉnh sửa</a><?php endif; ?>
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
              <td><a class="admin-product-link" href="<?= e(product_url($product)) ?>"><?= e($product['name']) ?></a></td>
              <td><span class="admin-category"><?= e($product['category']) ?></span></td>
              <td class="admin-price"><?= money($product['price']) ?></td>
              <td class="admin-actions">
                <a class="admin-action" href="quan-tri/sua/<?= (int)$product['id'] ?>">Sửa</a>
                <form method="post" action="quan-tri" class="inline-delete" onsubmit="return confirm('Xóa sản phẩm này?')">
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

  <section class="admin-section" data-admin-panel="categories" aria-labelledby="categories-title">
    <div class="admin-section__heading">
      <div>
        <p class="admin-eyebrow">PHÂN LOẠI</p>
        <h2 id="categories-title">Danh mục sản phẩm</h2>
        <p>Thêm, sửa tên/slug hoặc xóa danh mục trống.</p>
      </div>
      <span class="admin-count"><?= count($categoryList) ?> danh mục</span>
    </div>
    <div class="admin-layout">
      <form method="post" action="quan-tri#categories" class="admin-form checkout" id="admin-category-form">
        <input type="hidden" name="action" value="<?= $editCategory ? 'update_cat' : 'create_cat' ?>">
        <?php if ($editCategory): ?><input type="hidden" name="id" value="<?= (int)$editCategory['id'] ?>"><?php endif; ?>
        <div class="admin-form__heading">
          <p class="admin-eyebrow"><?= $editCategory ? 'CHỈNH SỬA DANH MỤC' : 'DANH MỤC MỚI' ?></p>
          <h3><?= $editCategory ? 'Cập nhật danh mục #' . (int)$editCategory['id'] : 'Thêm danh mục' ?></h3>
          <p>Slug dùng cho đường dẫn thân thiện (tự tạo nếu để trống).</p>
        </div>
        <div class="admin-field">
          <label for="cat-name">Tên danh mục</label>
          <input id="cat-name" name="cat_name" placeholder="Ví dụ: Thiết bị thông minh" value="<?= e($editCategory['name'] ?? '') ?>" maxlength="120" required>
        </div>
        <div class="admin-field">
          <label for="cat-slug">Đường dẫn (slug)</label>
          <input id="cat-slug" name="cat_slug" placeholder="thiet-bi-thong-minh" value="<?= e($editCategory['slug'] ?? '') ?>" maxlength="140">
        </div>
        <div class="admin-grid">
          <div class="admin-field">
            <label for="cat-icon">Biểu tượng</label>
            <input id="cat-icon" name="cat_icon" placeholder="📦" value="<?= e($editCategory['icon'] ?? '📦') ?>" maxlength="16">
          </div>
          <div class="admin-field">
            <label for="cat-sort">Thứ tự</label>
            <input id="cat-sort" type="number" name="cat_sort" min="0" value="<?= e($editCategory['sort_order'] ?? (count($categoryList) + 1)) ?>">
          </div>
        </div>
        <div class="admin-form__actions">
          <button class="btn" type="submit"><?= $editCategory ? 'Lưu danh mục' : 'Thêm danh mục' ?></button>
          <?php if ($editCategory): ?><a class="admin-cancel" href="quan-tri#categories">Hủy</a><?php endif; ?>
        </div>
      </form>

      <div class="admin-table admin-table--categories">
        <div class="admin-table__heading">
          <div><h3>Danh sách danh mục</h3><p><?= count($categoryList) ?> danh mục đang hoạt động</p></div>
        </div>
        <table>
          <thead><tr><th>ID</th><th>Danh mục</th><th>Slug</th><th>Số SP</th><th>Thứ tự</th><th>Thao tác</th></tr></thead>
          <tbody>
          <?php foreach ($categoryList as $catRow): ?>
            <tr>
              <td class="admin-id">#<?= (int)$catRow['id'] ?></td>
              <td class="admin-customer"><?= e($catRow['icon']) ?> <?= e($catRow['name']) ?></td>
              <td><code>danh-muc/<?= e($catRow['slug']) ?></code></td>
              <td><?= (int)$catRow['product_count'] ?></td>
              <td><?= (int)$catRow['sort_order'] ?></td>
              <td class="admin-actions">
                <a class="admin-action" href="quan-tri/sua-danh-muc/<?= (int)$catRow['id'] ?>">Sửa</a>
                <form method="post" action="quan-tri#categories" class="inline-delete" onsubmit="return confirm('Xóa danh mục này?')">
                  <input type="hidden" name="action" value="delete_cat">
                  <input type="hidden" name="id" value="<?= (int)$catRow['id'] ?>">
                  <button class="admin-action admin-action--delete" type="submit" <?= (int)$catRow['product_count'] > 0 ? 'disabled title="Không thể xóa danh mục đang có sản phẩm"' : '' ?>>Xóa</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <section class="admin-section" data-admin-panel="coupons" aria-labelledby="coupons-title">
    <div class="admin-section__heading">
      <div>
        <p class="admin-eyebrow">ƯU ĐÃI</p>
        <h2 id="coupons-title">Voucher</h2>
        <p>Tạo, bật hoặc tắt mã giảm giá khách có thể áp dụng khi thanh toán.</p>
      </div>
      <span class="admin-count"><?= count($coupons) ?> mã voucher</span>
    </div>
    <div class="admin-layout">
      <form method="post" action="quan-tri#coupons" class="admin-form checkout">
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
                <form method="post" action="quan-tri#coupons" class="inline-delete">
                  <input type="hidden" name="action" value="toggle_coupon">
                  <input type="hidden" name="id" value="<?= (int)$coupon['id'] ?>">
                  <button class="admin-action" type="submit"><?= (int)$coupon['active'] === 1 ? 'Tắt' : 'Bật' ?></button>
                </form>
                <form method="post" action="quan-tri#coupons" class="inline-delete" onsubmit="return confirm('Xóa voucher này?')">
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

  <section class="admin-section" data-admin-panel="orders" aria-labelledby="orders-title">
    <div class="admin-section__heading">
      <div>
        <p class="admin-eyebrow">VẬN HÀNH</p>
        <h2 id="orders-title">Đơn hàng</h2>
        <p>Xem chi tiết mặt hàng, cập nhật trạng thái xử lý và thanh toán.</p>
      </div>
      <span class="admin-count"><?= count($orders) ?> đơn gần nhất</span>
    </div>
    <div class="admin-table admin-table--orders">
      <table>
        <thead><tr><th>Mã</th><th>Khách hàng</th><th>Liên hệ &amp; Chi tiết</th><th>Tổng tiền</th><th>Thanh toán</th><th>Ngày đặt</th><th>Cập nhật</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $order): ?>
          <?php $itemsOfOrder = $orderItems[(int)$order['id']] ?? []; ?>
          <tr>
            <td class="admin-id">#<?= (int)$order['id'] ?></td>
            <td class="admin-customer"><?= e($order['customer_name'] ?? '') ?></td>
            <td class="admin-contact">
              <?= e($order['phone'] ?? '') ?><br><span><?= e($order['address'] ?? '') ?></span>
              <?php if (!empty($order['invoice_requested'])): ?>
                <br><span>Hóa đơn: <?= e($order['invoice_company'] ?? '') ?> · MST <?= e($order['invoice_tax_code'] ?? '') ?></span>
                <br><span><?= e($order['invoice_address'] ?? '') ?></span>
              <?php endif; ?>
              <?php if ($itemsOfOrder): ?>
                <details class="admin-order-items">
                  <summary>Xem <?= count($itemsOfOrder) ?> sản phẩm</summary>
                  <ul>
                    <?php foreach ($itemsOfOrder as $item): ?>
                      <li><?= e($item['product_name'] ?? ('SP #' . $item['product_id'])) ?> × <?= (int)$item['qty'] ?> (<?= money((int)$item['price']) ?>)</li>
                    <?php endforeach; ?>
                  </ul>
                </details>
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
              <form method="post" action="quan-tri#orders" class="admin-status-form admin-status-form--stack">
                <input type="hidden" name="action" value="update_order">
                <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                <select name="status" aria-label="Trạng thái đơn hàng #<?= (int)$order['id'] ?>">
                  <?php foreach ($orderStatuses as $status): ?>
                    <option value="<?= e($status) ?>" <?= ($order['status'] ?? 'Mới') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                  <?php endforeach; ?>
                </select>
                <select name="payment_status" aria-label="Trạng thái thanh toán đơn #<?= (int)$order['id'] ?>">
                  <?php foreach ($paymentStatuses as $payStatus): ?>
                    <option value="<?= e($payStatus) ?>" <?= ($order['payment_status'] ?? 'Chờ thanh toán') === $payStatus ? 'selected' : '' ?>><?= e($payStatus) ?></option>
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

  <?php if ($isFullAdmin): ?>
  <section class="admin-section" data-admin-panel="profiles" aria-labelledby="profiles-title">
    <div class="admin-section__heading">
      <div><p class="admin-eyebrow">TỔNG HỢP</p><h2 id="profiles-title">Hồ sơ người dùng &amp; đăng ký bán hàng</h2><p>Lưu lại tài khoản đăng ký và thông tin nhà bán gửi lên.</p></div>
      <span class="admin-count"><?= count($customerProfiles) ?> người dùng</span>
    </div>
    <div class="profile-records">
      <?php foreach ($customerProfiles as $profile): ?>
        <?php $profileApplications = array_values(array_filter($sellerApplications, static fn(array $application): bool => (int)$application['user_id'] === (int)$profile['id'])); ?>
        <article class="profile-record">
          <div class="profile-record__head">
            <div><strong><?= e($profile['name']) ?></strong><span><?= e($profile['email']) ?></span></div>
            <span class="profile-status"><?= e($profile['role']) ?> · <?= (int)$profile['status'] === 1 ? 'Hoạt động' : 'Đã khóa' ?></span>
          </div>
          <dl>
            <dt>ID tài khoản</dt><dd>#<?= (int)$profile['id'] ?></dd>
            <dt>Ngày đăng ký</dt><dd><?= e($profile['created'] ?: 'Không rõ') ?></dd>
            <dt>Số đơn hàng</dt><dd><?= (int)$profile['order_count'] ?></dd>
            <dt>Đăng ký bán hàng</dt><dd><?= e($profile['staff_application_status'] ?: 'none') ?></dd>
          </dl>
          <div class="profile-record__addresses">
            <strong>Địa chỉ đã lưu</strong>
            <?php if (!empty($profileAddresses[(int)$profile['id']])): foreach ($profileAddresses[(int)$profile['id']] as $address): ?>
              <p><?= e($address['recipient_name']) ?> · <?= e($address['phone']) ?><br><?= e($address['address_line']) ?><?= !empty($address['ward']) ? ', ' . e($address['ward']) : '' ?><?= !empty($address['province']) ? ', ' . e($address['province']) : '' ?></p>
            <?php endforeach; else: ?><p>Chưa lưu địa chỉ.</p><?php endif; ?>
          </div>
          <?php foreach ($profileApplications as $application): ?>
            <div class="profile-record__seller">
              <strong>Hồ sơ nhà bán</strong>
              <p>Tên shop: <?= e($application['shop_name']) ?><br>Điện thoại: <?= e($application['phone']) ?><br>Địa chỉ kho: <?= e($application['address']) ?><br>Trạng thái: <?= e($application['status']) ?></p>
            </div>
          <?php endforeach; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="admin-section" data-admin-panel="users" aria-labelledby="users-title">
    <div class="admin-section__heading">
      <div>
        <p class="admin-eyebrow">PHÂN QUYỀN HỆ THỐNG</p>
        <h2 id="users-title">Tài khoản &amp; Vai trò</h2>
        <p>Tạo tài khoản mới, phân quyền (Khách hàng / Nhà bán / Nhân viên / Quản trị viên) hoặc khóa tài khoản vi phạm.</p>
      </div>
      <span class="admin-count"><?= count($users) ?> tài khoản</span>
    </div>
    <div class="admin-layout admin-layout--users">
      <form method="post" action="quan-tri#users" class="admin-form checkout" id="admin-user-form">
        <input type="hidden" name="action" value="create_user">
        <div class="admin-form__heading">
          <p class="admin-eyebrow">THÊM NHÂN SỰ / NGƯỜI DÙNG</p>
          <h3>Tạo tài khoản</h3>
          <p>Cấp tài khoản đăng nhập và vai trò trực tiếp.</p>
        </div>
        <div class="admin-field">
          <label for="user-name">Họ và tên</label>
          <input id="user-name" name="user_name" placeholder="Ví dụ: Trần Minh Anh" minlength="2" maxlength="120" required>
        </div>
        <div class="admin-field">
          <label for="user-email">Email</label>
          <input id="user-email" type="email" name="user_email" placeholder="nhanvien@ezybuy.vn" required>
        </div>
        <div class="admin-field">
          <label for="user-password">Mật khẩu</label>
          <input id="user-password" type="password" name="user_password" placeholder="Tối thiểu 6 ký tự" minlength="6" required>
        </div>
        <div class="admin-field">
          <label for="user-role">Vai trò</label>
          <select id="user-role" name="user_role" required>
            <?php foreach ($userRoles as $roleKey => $roleLabel): ?>
              <option value="<?= e($roleKey) ?>"><?= e($roleLabel) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="admin-field staff-permissions">
          <details class="permission-picker" open>
            <summary><span>Danh mục được phép đăng bán</span><small>Chọn danh mục nhân viên/seller được quản lý</small></summary>
            <input class="permission-search" type="search" placeholder="Tìm danh mục..." data-permission-search="categories">
            <div class="permission-list permission-list--categories">
              <?php foreach ($categoryList as $catRow): ?>
                <label class="permission-option" data-permission-name="<?= e(mb_strtolower($catRow['name'], 'UTF-8')) ?>"><input type="checkbox" name="staff_category_ids[]" value="<?= (int)$catRow['id'] ?>"><span><strong><?= e($catRow['name']) ?></strong><small>Danh mục #<?= (int)$catRow['id'] ?></small></span></label>
              <?php endforeach; ?>
            </div>
          </details>
          <details class="permission-picker">
            <summary><span>Sản phẩm được phép bán</span><small>Mở để chọn từng sản phẩm cụ thể</small></summary>
            <input class="permission-search" type="search" placeholder="Tìm sản phẩm..." data-permission-search="products">
            <div class="permission-list permission-list--products">
              <?php foreach ($products as $product): ?>
                <label class="permission-option" data-permission-name="<?= e(mb_strtolower($product['name'], 'UTF-8')) ?>"><input type="checkbox" name="staff_product_ids[]" value="<?= (int)$product['id'] ?>"><span><strong><?= e($product['name']) ?></strong><small>Sản phẩm #<?= (int)$product['id'] ?></small></span></label>
              <?php endforeach; ?>
            </div>
          </details>
        </div>
        <div class="admin-form__actions">
          <button class="btn" type="submit">Tạo tài khoản</button>
        </div>
      </form>

      <div class="admin-table admin-table--applications">
        <div class="admin-table__heading"><div><h3>Đơn đăng ký bán hàng</h3><p>Duyệt nhà bán và cấp tài khoản Kênh người bán.</p></div></div>
        <table><thead><tr><th>Người đăng ký</th><th>Trạng thái</th><th>Duyệt &amp; phân quyền</th></tr></thead><tbody>
        <?php foreach ($users as $application): if (($application['staff_application_status'] ?? 'none') !== 'pending') continue; ?>
          <tr>
            <td><strong><?= e($application['name']) ?></strong><br><span class="admin-subtext"><?= e($application['email']) ?></span></td>
            <td>Chờ duyệt</td>
            <td>
              <form method="post" action="quan-tri#users">
                <input type="hidden" name="action" value="approve_staff"><input type="hidden" name="id" value="<?= (int)$application['id'] ?>">
                <button class="admin-action" type="submit">Duyệt trở thành nhà bán</button>
              </form>
              <form method="post" action="quan-tri#users"><input type="hidden" name="action" value="reject_staff"><input type="hidden" name="id" value="<?= (int)$application['id'] ?>"><button class="admin-action admin-action--delete" type="submit">Từ chối</button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody></table>
      </div>

      <div class="admin-table admin-table--users">
        <div class="admin-table__heading">
          <div><h3>Danh sách tài khoản</h3><p><?= count($users) ?> người dùng đã đăng ký</p></div>
        </div>
        <table>
          <thead><tr><th>ID</th><th>Họ tên &amp; Email</th><th>Đơn hàng</th><th>Vai trò &amp; Trạng thái</th><th>Thao tác</th></tr></thead>
          <tbody>
          <?php foreach ($users as $userRow): ?>
            <?php $isSelf = (int)$userRow['id'] === (int)$currentUser['id']; ?>
            <tr>
              <td class="admin-id">#<?= (int)$userRow['id'] ?></td>
              <td>
                <div class="admin-customer"><?= e($userRow['name']) ?> <?= $isSelf ? '<span class="admin-category">Bạn</span>' : '' ?></div>
                <span class="admin-subtext"><?= e($userRow['email']) ?></span>
              </td>
              <td><?= (int)$userRow['order_count'] ?></td>
              <td>
                <form method="post" action="quan-tri#users" class="admin-status-form">
                  <input type="hidden" name="action" value="update_user">
                  <input type="hidden" name="id" value="<?= (int)$userRow['id'] ?>">
                  <select name="user_role" aria-label="Vai trò của <?= e($userRow['email']) ?>" <?= $isSelf ? 'disabled' : '' ?>>
                    <?php foreach ($userRoles as $roleKey => $roleLabel): ?>
                      <option value="<?= e($roleKey) ?>" <?= ($userRow['role'] ?? 'customer') === $roleKey ? 'selected' : '' ?>><?= e($roleLabel) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <select name="user_status" aria-label="Trạng thái của <?= e($userRow['email']) ?>" <?= $isSelf ? 'disabled' : '' ?>>
                    <option value="1" <?= (int)($userRow['status'] ?? 1) === 1 ? 'selected' : '' ?>>Hoạt động</option>
                    <option value="0" <?= (int)($userRow['status'] ?? 1) === 0 ? 'selected' : '' ?>>Đã khóa</option>
                  </select>
                  <?php if (!$isSelf): ?>
                    <details class="user-permission-picker">
                      <summary>Quyền danh mục/sản phẩm</summary>
                      <div class="user-permission-picker__groups">
                        <strong>Danh mục</strong>
                        <?php foreach ($categoryList as $catRow): ?>
                          <label><input type="checkbox" name="staff_category_ids[]" value="<?= (int)$catRow['id'] ?>" <?= in_array((int)$catRow['id'], $staffCategoryPermissions[(int)$userRow['id']] ?? [], true) ? 'checked' : '' ?>> <?= e($catRow['name']) ?></label>
                        <?php endforeach; ?>
                        <strong>Sản phẩm</strong>
                        <?php foreach ($products as $product): ?>
                          <label><input type="checkbox" name="staff_product_ids[]" value="<?= (int)$product['id'] ?>" <?= in_array((int)$product['id'], $staffProductPermissions[(int)$userRow['id']] ?? [], true) ? 'checked' : '' ?>> #<?= (int)$product['id'] ?> <?= e($product['name']) ?></label>
                        <?php endforeach; ?>
                      </div>
                    </details>
                  <?php endif; ?>
                  <?php if (!$isSelf): ?><button class="admin-action" type="submit">Lưu</button><?php endif; ?>
                </form>
              </td>
              <td class="admin-actions">
                <?php if (!$isSelf && (int)$userRow['order_count'] === 0): ?>
                  <form method="post" action="quan-tri#users" class="inline-delete" onsubmit="return confirm('Xóa tài khoản này?')">
                    <input type="hidden" name="action" value="delete_user">
                    <input type="hidden" name="id" value="<?= (int)$userRow['id'] ?>">
                    <button class="admin-action admin-action--delete" type="submit">Xóa</button>
                  </form>
                <?php else: ?>
                  <span class="admin-subtext"><?= $isSelf ? 'Đang đăng nhập' : 'Có đơn hàng' ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
  <?php endif; ?>
</div>
<script>
const adminPanels = [...document.querySelectorAll('[data-admin-panel]')];
const adminTabs = [...document.querySelectorAll('[data-admin-tab]')];
const showAdminPanel = () => {
  let tab = (location.hash || '#overview').substring(1);
  if (!adminPanels.some(panel => panel.dataset.adminPanel === tab)) tab = 'overview';
  adminPanels.forEach(panel => { panel.hidden = panel.dataset.adminPanel !== tab; });
  adminTabs.forEach(link => {
    link.classList.toggle('active', link.dataset.adminTab === tab);
  });
  window.scrollTo({ top: 0, behavior: 'instant' });
};
showAdminPanel();
window.addEventListener('hashchange', showAdminPanel);

const adminForm = document.getElementById('admin-product-form');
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
      if (input) input.setCustomValidity(rules[name].test(input.value) ? '' : rules[name].message);
    });
    if (!adminForm.reportValidity()) event.preventDefault();
  });
}
const adminUserForm = document.getElementById('admin-user-form');
if (adminUserForm) {
  adminUserForm.addEventListener('submit', function (event) {
    const nameInput = adminUserForm.elements['user_name'];
    const passInput = adminUserForm.elements['user_password'];
    if (nameInput) nameInput.setCustomValidity(nameInput.value.trim().length >= 2 ? '' : 'Họ tên cần ít nhất 2 ký tự.');
    if (passInput) passInput.setCustomValidity(passInput.value.length >= 6 ? '' : 'Mật khẩu phải có ít nhất 6 ký tự.');
    if (!adminUserForm.reportValidity()) event.preventDefault();
  });
}
</script>
