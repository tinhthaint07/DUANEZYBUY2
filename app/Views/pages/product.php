<?php require __DIR__ . '/../layout/header.php'; ?>
<?php if (!$product): ?>
  <p class="empty">Sản phẩm không tồn tại. <a href="trang-chu">Về trang chủ</a></p>
<?php else: ?>
<?php
$imagePath = product_image_path($product);
$imageSrc = $imagePath ? e($imagePath) . '?v=' . filemtime(dirname(__DIR__, 3) . '/' . $imagePath) : '';
$favoriteUser = current_user();
$isLiked = false;
if ($favoriteUser) {
  $favoriteStatement = $GLOBALS['db']->prepare('SELECT 1 FROM user_favorites WHERE user_id=? AND product_id=?');
  $favoriteStatement->execute([(int)$favoriteUser['id'], (int)$product['id']]);
  $isLiked = (bool)$favoriteStatement->fetchColumn();
}
$galleryLabels = ['Ảnh chính','Ảnh chi tiết','Ảnh góc','Ảnh bao bì'];
$galleryImages = array_values(array_filter($galleryImages ?? []));
if (count($galleryImages) < 4 && $imageSrc) {
  $galleryImages = array_pad($galleryImages, 4, $imagePath);
}
?>
<div class="detail product-detail">
  <div class="product-gallery">
    <div class="pic big product-main-image"><?= pic($product) ?></div>
    <?php if ($galleryImages): ?>
      <div class="product-thumbnails" aria-label="Ảnh minh họa sản phẩm">
        <?php foreach ($galleryImages as $index => $galleryImage): ?>
          <button type="button" class="product-thumb <?= $index === 0 ? 'active' : '' ?>" data-image="<?= e($galleryImage) ?>" title="<?= e($galleryLabels[$index] ?? 'Ảnh minh họa') ?>">
            <img src="<?= e($galleryImage) ?>" alt="<?= e($galleryLabels[$index] ?? 'Ảnh minh họa') ?>">
          </button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  <div class="product-detail-info">
    <h1><?= e($product['name']) ?></h1>
    <div class="product-shop">
      <span>Shop</span>
      <strong><?= e($product['shop_name'] ?: 'EzyBuy') ?></strong>
      <small>Chính thức</small>
    </div>
    <div class="meta">★ <?= $product['rating'] ?> · Đã bán <?= number_format($product['sold'], 0, ',', '.') ?> · <a class="link" href="<?= e(category_url($product['category'])) ?>"><?= e($product['category']) ?></a></div>
    <p><?= e($product['description']) ?></p>
    <div class="price lg"><?= money($product['price']) ?><?php if ($product['old_price']): ?><s><?= money($product['old_price']) ?></s><?php endif; ?></div>
    <div class="product-purchase">
      <div class="quantity-picker">
        <span>Số lượng</span>
        <div class="quantity-control">
          <button type="button" data-action="decrease" aria-label="Giảm số lượng">−</button>
          <input id="product-quantity" type="number" name="qty" value="1" min="1" max="99" form="add-cart-form" aria-label="Số lượng">
          <button type="button" data-action="increase" aria-label="Tăng số lượng">+</button>
        </div>
      </div>
      <form id="buy-now-form" method="post" action="gio-hang">
        <input type="hidden" name="a" value="buy_now">
        <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
        <input id="buy-now-qty" type="hidden" name="qty" value="1">
        <button class="buy-now" type="submit">Mua ngay</button>
      </form>
      <form id="add-cart-form" method="post" action="gio-hang" data-ajax>
        <input type="hidden" name="a" value="add">
        <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
        <button class="btn add-cart" type="submit">Thêm vào giỏ hàng</button>
      </form>
    </div>
    <div class="product-actions">
      <button type="button" class="product-action share-action"><span>↗</span> Chia sẻ</button>
      <form method="post">
        <input type="hidden" name="a" value="toggle_like">
        <button type="submit" class="product-action <?= $isLiked ? 'liked' : '' ?>" aria-pressed="<?= $isLiked ? 'true' : 'false' ?>">
          <span><?= $isLiked ? '♥' : '♡' ?></span> <?= $isLiked ? 'Đã thích' : 'Yêu thích' ?>
        </button>
      </form>
    </div>
  </div>
</div>
<section class="product-reviews" aria-labelledby="product-reviews-title">
  <div class="product-reviews__heading">
    <div>
      <p class="admin-eyebrow">ĐÁNH GIÁ SẢN PHẨM</p>
      <h2 id="product-reviews-title">Khách hàng đánh giá</h2>
    </div>
    <strong class="product-reviews__score">★ <?= e((string)($reviewSummary['average'] ?: $product['rating'])) ?> <small>(<?= (int)$reviewSummary['count'] ?> đánh giá)</small></strong>
  </div>
  <?php if ($reviewError): ?><p class="err" role="alert"><?= e($reviewError) ?></p><?php endif; ?>
  <?php if ($reviewSuccess): ?><p class="ok" role="status"><?= e($reviewSuccess) ?></p><?php endif; ?>
  <form method="post" class="product-review-form">
    <input type="hidden" name="a" value="review">
    <label>Chọn số sao</label>
    <div class="star-picker" aria-label="Chọn số sao">
      <?php for ($star = 5; $star >= 1; $star--): ?>
        <input type="radio" id="review-star-<?= $star ?>" name="rating" value="<?= $star ?>" <?= (int)($userReview['rating'] ?? 0) === $star ? 'checked' : '' ?> required>
        <label for="review-star-<?= $star ?>" title="<?= $star ?> sao">★</label>
      <?php endfor; ?>
    </div>
    <label for="review-comment">Nhận xét (không bắt buộc)</label>
    <textarea id="review-comment" name="comment" maxlength="1000" placeholder="Chia sẻ trải nghiệm của bạn"><?= e($userReview['comment'] ?? '') ?></textarea>
    <?php if ($currentUser): ?>
      <button class="btn" type="submit"><?= $userReview ? 'Cập nhật đánh giá' : 'Gửi đánh giá' ?></button>
    <?php else: ?>
      <a class="btn" href="dang-nhap">Đăng nhập để đánh giá</a>
    <?php endif; ?>
  </form>
  <div class="product-review-list">
    <?php if (!$reviews): ?>
      <p class="empty">Chưa có đánh giá từ khách hàng.</p>
    <?php else: foreach ($reviews as $review): ?>
      <article class="product-review">
        <strong><?= e($review['name']) ?></strong>
        <span class="product-review__stars"><?= str_repeat('★', (int)$review['rating']) ?><?= str_repeat('☆', 5 - (int)$review['rating']) ?></span>
        <?php if (!empty($review['comment'])): ?><p><?= e($review['comment']) ?></p><?php endif; ?>
      </article>
    <?php endforeach; endif; ?>
  </div>
</section>
<?php if ($relatedProducts): ?>
<h2>Sản phẩm liên quan</h2>
<div class="grid"><?php foreach ($relatedProducts as $index => $relatedProduct) card($relatedProduct, $index); ?></div>
<?php endif; endif; require __DIR__ . '/../layout/footer.php'; ?>

<script>
(() => {
  const quantity = document.getElementById('product-quantity');
  const buyNowQuantity = document.getElementById('buy-now-qty');
  const syncQuantity = () => {
    if (quantity && buyNowQuantity) buyNowQuantity.value = quantity.value;
  };
  document.querySelectorAll('.quantity-control button').forEach(button => {
    button.addEventListener('click', () => {
      if (!quantity) return;
      const step = button.dataset.action === 'increase' ? 1 : -1;
      const next = Math.min(99, Math.max(1, (Number(quantity.value) || 1) + step));
      quantity.value = String(next);
      syncQuantity();
    });
  });
  quantity?.addEventListener('input', syncQuantity);

  const mainImage = document.querySelector('.product-main-image img');
  const thumbs = document.querySelectorAll('.product-thumb');
  thumbs.forEach(thumb => thumb.addEventListener('click', () => {
    thumbs.forEach(item => item.classList.remove('active'));
    thumb.classList.add('active');
    if (mainImage) mainImage.src = thumb.dataset.image;
  }));

  const share = document.querySelector('.share-action');
  share?.addEventListener('click', async () => {
    try {
      if (navigator.share) await navigator.share({title: document.title, url: location.href});
      else if (navigator.clipboard) {
        await navigator.clipboard.writeText(location.href);
        share.innerHTML = '<span>✓</span> Đã sao chép';
        setTimeout(() => { share.innerHTML = '<span>↗</span> Chia sẻ'; }, 1800);
      }
    } catch (_) {}
  });
})();
</script>
