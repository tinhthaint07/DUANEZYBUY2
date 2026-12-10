<?php require __DIR__ . '/../layout/header.php'; ?>
<?php if (!$product): ?>
  <p class="empty">Sản phẩm không tồn tại. <a href="index.php">Về trang chủ</a></p>
<?php else: ?>
<div class="detail">
  <div class="pic big"><?= pic($product) ?></div>
  <div>
    <h1><?= e($product['name']) ?></h1>
    <div class="meta">★ <?= $product['rating'] ?> · Đã bán <?= number_format($product['sold'], 0, ',', '.') ?> · <?= e($product['category']) ?></div>
    <p><?= e($product['description']) ?></p>
    <div class="price lg"><?= money($product['price']) ?><?php if ($product['old_price']): ?><s><?= money($product['old_price']) ?></s><?php endif; ?></div>
    <form method="post" action="cart.php" data-ajax>
      <input type="hidden" name="a" value="add">
      <input type="hidden" name="id" value="<?= $product['id'] ?>">
      <label>Số lượng <input type="number" name="qty" value="1" min="1" max="99"></label>
      <button class="btn">Thêm vào giỏ hàng</button>
    </form>
  </div>
</div>
<?php if ($relatedProducts): ?>
<h2>Sản phẩm liên quan</h2>
<div class="grid"><?php foreach ($relatedProducts as $index => $relatedProduct) card($relatedProduct, $index); ?></div>
<?php endif; endif; require __DIR__ . '/../layout/footer.php'; ?>
