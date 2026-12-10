<h1 class="ttl">Quản lý ảnh sản phẩm</h1>
<p>Danh sách này cho phép gán ảnh đúng từng sản phẩm. Ưu tiên tải ảnh chụp đúng mặt hàng (JPG, PNG hoặc WEBP); không dùng ảnh của sản phẩm khác. Ảnh được lưu riêng theo mã sản phẩm và dùng đồng bộ ở trang chủ, danh mục, chi tiết và giỏ hàng.</p>
<?php if ($msg): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>
<div class="images-tools">
  <nav class="images-filters" aria-label="Lọc sản phẩm theo ảnh">
    <a class="<?= !$missingOnly ? 'on' : '' ?>" href="<?= e($allImagesUrl) ?>">Tất cả (<?= (int)$imageSummary['total'] ?>)</a>
    <a class="<?= $missingOnly ? 'on' : '' ?>" href="<?= e($missingImagesUrl) ?>">Chưa có ảnh (<?= (int)$imageSummary['missing'] ?>)</a>
  </nav>
  <form method="get" action="images.php" class="images-category">
    <?php if ($missingOnly): ?><input type="hidden" name="missing" value="1"><?php endif; ?>
    <label for="image-category">Danh mục</label>
    <select id="image-category" name="cat" onchange="this.form.submit()">
      <option value="">Tất cả danh mục</option>
      <?php foreach ($cats as $category): ?>
        <option value="<?= e($category) ?>" <?= $curCat === $category ? 'selected' : '' ?>><?= e($category) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
</div>
<?php if (!$products): ?>
  <p class="empty"><?= $missingOnly ? 'Tất cả sản phẩm trong bộ lọc này đã có ảnh.' : 'Chưa có sản phẩm nào.' ?></p>
<?php endif; ?>
<?php foreach ($products as $p): ?>
<div class="irow">
  <div class="ith"><?= pic($p) ?></div>
  <b>#<?= $p['id'] ?> · <?= e($p['name']) ?></b>
  <form method="post" enctype="multipart/form-data" action="images.php<?= $filterQuery !== '' ? '?' . e($filterQuery) : '' ?>">
    <input type="hidden" name="id" value="<?= $p['id'] ?>">
    <input type="file" name="file" accept="image/*">
    <input name="url" placeholder="hoặc dán link ảnh https://...">
    <button class="btn sm">Lưu</button>
  </form>
</div>
<?php endforeach; ?>
