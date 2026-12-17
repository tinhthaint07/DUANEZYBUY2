<?php require __DIR__ . '/../layout/header.php'; ?>
<div class="admin-page">
  <section class="admin-heading">
    <div>
      <p class="admin-eyebrow">KÊNH NGƯỜI BÁN</p>
      <h1 id="seller-title">Quản lý shop của <?= e($currentUser['name']) ?></h1>
      <p class="admin-heading__note">Đăng sản phẩm và quản lý sản phẩm thuộc shop của bạn.</p>
    </div>
  </section>
  <?php if ($msg): ?><p class="ok admin-notice" role="status"><?= e($msg) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="err admin-notice" role="alert"><?= e($error) ?></p><?php endif; ?>

  <section class="admin-section" id="seller-products">
    <div class="admin-section__heading"><h2>Đăng sản phẩm mới</h2></div>
    <?php if ($assignedProducts): ?>
      <div class="seller-assigned-products">
        <strong>Sản phẩm được phân công</strong>
        <div><?php foreach ($assignedProducts as $assignedProduct): ?><span>#<?= (int)$assignedProduct['id'] ?> <?= e($assignedProduct['name']) ?></span><?php endforeach; ?></div>
      </div>
    <?php endif; ?>
    <?php if (!$cats): ?>
      <p class="err">Admin chưa phân quyền danh mục cho tài khoản này. Liên hệ admin để được phân quyền.</p>
    <?php endif; ?>
    <form method="post" action="kenh-nguoi-ban" class="admin-form checkout" enctype="multipart/form-data">
      <input type="hidden" name="action" value="create_product">
      <div class="admin-field"><label for="seller-shop-name">Tên shop</label><input id="seller-shop-name" name="shop_name" value="<?= e($currentUser['name']) ?>" required></div>
      <div class="admin-field"><label for="seller-name">Tên sản phẩm</label><input id="seller-name" name="name" required></div>
      <div class="admin-field"><label for="seller-category">Danh mục</label>
        <div class="seller-category-picker" id="seller-category-picker">
          <input type="hidden" name="category" id="seller-category" required>
          <button type="button" class="seller-category-picker__trigger"><span>Chọn danh mục được phép</span><b>⌄</b></button>
          <div class="seller-category-picker__menu" hidden>
            <input class="seller-category-picker__search" placeholder="Tìm danh mục..." autocomplete="off">
            <div class="seller-category-picker__options">
              <?php foreach ($cats as $cat): ?><button type="button" data-value="<?= e($cat) ?>"><?= e($cat) ?></button><?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
      <div class="admin-grid">
        <div class="admin-field"><label for="seller-price">Giá bán</label><input id="seller-price" type="number" name="price" min="1" required></div>
        <div class="admin-field"><label for="seller-old-price">Giá gốc</label><input id="seller-old-price" type="number" name="old_price" min="0" value="0"></div>
      </div>
      <div class="admin-field"><label for="seller-description">Mô tả</label><textarea id="seller-description" name="description"></textarea></div>
      <fieldset class="admin-field">
        <legend>Ảnh minh họa sản phẩm (4 góc ảnh)</legend>
        <?php foreach ([1=>'Ảnh chính',2=>'Ảnh chi tiết',3=>'Ảnh góc',4=>'Ảnh bao bì'] as $slot=>$label): ?>
          <label for="seller-image-<?= $slot ?>"><?= e($label) ?></label>
          <input id="seller-image-<?= $slot ?>" type="file" name="product_image_<?= $slot ?>" accept="image/jpeg,image/png,image/webp">
        <?php endforeach; ?>
      </fieldset>
      <div class="admin-form__actions"><button class="btn" type="submit">Đăng sản phẩm</button></div>
    </form>
  </section>

  <section class="admin-section">
    <div class="admin-section__heading"><h2>Sản phẩm của shop</h2></div>
    <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>ID</th><th>Tên</th><th>Danh mục</th><th>Giá</th></tr></thead><tbody>
      <?php foreach ($products as $product): ?>
        <tr><td>#<?= (int)$product['id'] ?></td><td><?= e($product['name']) ?></td><td><?= e($product['category']) ?></td><td><?= money($product['price']) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </section>
</div>
<script>
(() => {
  const picker = document.getElementById('seller-category-picker');
  if (!picker) return;
  const hidden = picker.querySelector('input[type="hidden"]');
  const trigger = picker.querySelector('.seller-category-picker__trigger');
  const triggerText = trigger.querySelector('span');
  const menu = picker.querySelector('.seller-category-picker__menu');
  const search = picker.querySelector('.seller-category-picker__search');
  const options = [...picker.querySelectorAll('.seller-category-picker__options button')];
  trigger.addEventListener('click', () => {
    menu.hidden = !menu.hidden;
    if (!menu.hidden) { search.value = ''; options.forEach(option => option.hidden = false); search.focus(); }
  });
  search.addEventListener('input', () => {
    const keyword = search.value.toLowerCase();
    options.forEach(option => option.hidden = !option.textContent.toLowerCase().includes(keyword));
  });
  options.forEach(option => option.addEventListener('click', () => {
    hidden.value = option.dataset.value;
    triggerText.textContent = option.dataset.value;
    menu.hidden = true;
  }));
})();
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
