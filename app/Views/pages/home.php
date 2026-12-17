<?php
global $CATS;
require dirname(__DIR__) . '/layout/header.php';
?>
<?php if (isset($homeData)): ?>
<?php
$promos = [
    ['Được yêu thích', 'Sản phẩm bán chạy', '🛍️🎁', 'tat-ca-san-pham?sort=hot', ''],
    ['Khám phá', 'Điện tử & phụ kiện', '💻🎧', category_url('Điện tử'), 'Điện tử'],
    ['Vui chơi', 'Đồ chơi & giải trí', '🧸🧩', category_url('Đồ chơi'), 'Đồ chơi'],
    ['Phong cách', 'Thời trang mỗi ngày', '👗👟', category_url('Thời trang'), 'Thời trang'],
    ['Tiện nghi', 'Đồ gia dụng hữu ích', '☕🍳', category_url('Gia dụng'), 'Gia dụng'],
    ['Chăm sóc', 'Làm đẹp & sức khỏe', '💄🌸', category_url('Làm đẹp'), 'Làm đẹp'],
];
$featuredProducts = [];
foreach ($homeData['rows']['discounts'] as $product) {
    $product = product_apply_sale_expiry($product);
    if ((int)$product['old_price'] <= (int)$product['price']) {
        continue;
    }

    $product['image'] = null;
    if (product_image_path($product) === null) {
        continue;
    }

    $featuredProducts[] = $product;
    if (count($featuredProducts) === 5) {
        break;
    }
}
$row = function ($heading, $products, $link) {
    if (!$products) {
        return;
    }
    echo '<section class="band rv"><h2><a href="' . e($link) . '">' . e($heading) . ' ›</a></h2><div class="rowwrap"><div class="row">';
    foreach ($products as $product) {
        mini($product);
    }
    echo '</div><button class="nx" aria-label="Tiếp">›</button></div></section>';
};
$cards = function ($list) use ($cardTileProducts) {
    echo '<div class="cc">';
    foreach ($list as $index => [$heading, $category, $tiles]) {
        $url = category_url($category);
        echo '<section class="ccard rv" style="--i:' . $index . '"><h3><a href="' . e($url) . '">' . e($heading) . '</a><a href="' . e($url) . '">›</a></h3><div class="tiles">';
        foreach ($tiles as $tileIndex => [$icon, $keyword]) {
            $product = $cardTileProducts[$index][$tileIndex] ?? null;
            echo '<a class="tile" href="tim-kiem?q=' . urlencode($keyword) . '"><div class="pic">'
                . ($product ? pic($product) : '<span class="no-photo">' . e($icon) . '<small>Ảnh đang cập nhật</small></span>')
                . '</div>' . e($keyword) . '</a>';
        }
        echo '</div></section>';
    }
    echo '</div>';
};
?>
<section class="shop-hero" aria-labelledby="shop-hero-title">
  <div class="shop-hero__copy">
    <p class="shop-hero__eyebrow"><span aria-hidden="true">●</span> MUA SẮM DỄ DÀNG CÙNG EZYBUY</p>
    <h1 id="shop-hero-title">Món bạn cần.<br><span>Giá tốt mỗi ngày.</span></h1>
    <p class="shop-hero__description">Khám phá sản phẩm cho cuộc sống hằng ngày, chọn món yêu thích và đặt hàng chỉ với vài bước.</p>
    <div class="shop-hero__actions">
      <a class="btn" href="tat-ca-san-pham">Khám phá sản phẩm <span aria-hidden="true">→</span></a>
      <a class="shop-hero__secondary" href="tat-ca-san-pham?sort=hot">Xem hàng bán chạy</a>
    </div>
    <p class="shop-hero__shipping"><span aria-hidden="true">✦</span> Miễn phí giao tiêu chuẩn cho đơn từ <?= money(1000000) ?></p>
  </div>
  <?php if ($featuredProducts): ?>
    <div class="shop-hero__carousel" data-home-carousel aria-label="Sản phẩm đang giảm giá">
      <div class="shop-hero__slides">
        <?php foreach ($featuredProducts as $index => $product): ?>
          <?php $discountPercent = (int)round(100 - (int)$product['price'] * 100 / (int)$product['old_price']); ?>
          <?php $saleEnd = product_sale_end_at($product); $serverNow = (int)floor(microtime(true) * 1000); ?>
          <a class="shop-hero__feature" data-home-slide href="<?= e(product_url($product)) ?>" aria-label="Giảm <?= $discountPercent ?> phần trăm, xem <?= e($product['name']) ?>" <?= $index > 0 ? 'hidden' : '' ?>>
            <span class="shop-hero__feature-label">GIẢM <?= $discountPercent ?>%</span>
            <div class="shop-hero__product-image"><?= pic($product) ?></div>
            <div class="shop-hero__product-info">
              <span><small><?= e($product['category']) ?></small><strong><?= e($product['name']) ?></strong></span>
              <span class="shop-hero__price"><strong><?= money($product['price']) ?></strong><s><?= money($product['old_price']) ?></s></span>
            </div>
            <?php if ($saleEnd !== null): ?>
              <div class="shop-hero__sale-countdown">
                <span class="cd" data-sale-end="<?= $saleEnd->getTimestamp() * 1000 ?>" data-server-now="<?= $serverNow ?>" data-expiry-label="<?= e($saleEnd->format('d/m/Y H:i')) ?>">Đang tải đồng hồ sale…</span>
                <time datetime="<?= e($saleEnd->format(DateTimeInterface::ATOM)) ?>">Kết thúc <?= e($saleEnd->format('d/m/Y H:i')) ?></time>
              </div>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
      <?php if (count($featuredProducts) > 1): ?>
        <div class="shop-hero__controls" aria-label="Điều khiển sản phẩm nổi bật">
          <button type="button" data-home-prev aria-label="Sản phẩm trước">‹</button>
          <div class="shop-hero__dots">
            <?php foreach ($featuredProducts as $index => $product): ?>
              <button type="button" data-home-dot="<?= $index ?>" aria-label="Xem sản phẩm ưu đãi <?= $index + 1 ?>" <?= $index === 0 ? 'aria-current="true"' : '' ?>></button>
            <?php endforeach; ?>
          </div>
          <button type="button" data-home-next aria-label="Sản phẩm tiếp theo">›</button>
        </div>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="shop-hero__decoration" aria-hidden="true">🛍️</div>
  <?php endif; ?>
</section>
<?php $row('Khách hàng lựa chọn nhiều', $homeData['rows']['bestsellers'], 'tat-ca-san-pham?sort=hot'); ?>
<div class="rowwrap"><div class="promos">
  <?php foreach ($promos as [$promoTag, $promoTitle, $promoFallback, $promoUrl, $promoCategory]): ?>
  <?php $promoProduct = $promoCategory !== '' ? ($homeData['bestProductsByCategory'][$promoCategory] ?? null) : ($homeData['homeProducts'][0] ?? null); ?>
  <a class="promo" href="<?= e($promoUrl) ?>"><span><?= e($promoTag) ?></span><h3><?= e($promoTitle) ?></h3><div class="art"><?php if ($promoProduct) echo pic($promoProduct); else echo e($promoFallback); ?></div><span class="promo__cta">Khám phá <span aria-hidden="true">→</span></span></a>
  <?php endforeach; ?>
</div><button class="nx" aria-label="Tiếp">›</button></div>
<?php
echo '<section class="allcats rv"><h2>Mua sắm theo danh mục</h2><div class="ctiles">';
foreach ($CATS as $name => $icon) {
    $categoryProduct = $homeData['bestProductsByCategory'][$name] ?? null;
    echo '<a class="ctile" href="' . e(category_url($name)) . '"><span class="catphoto">' . ($categoryProduct ? pic($categoryProduct) : e($icon)) . '</span><b>' . e($name) . '</b><small>' . ($homeData['categoryCounts'][$name] ?? 0) . ' sản phẩm</small></a>';
}
echo '</div></section>';
$row('Sản phẩm mới về', $homeData['rows']['latest'], 'tat-ca-san-pham');
$cards(array_slice($cardsData, 0, 4));
if (!empty($homeData['rows']['toys'])) {
    $row('Khám phá đồ chơi & trò chơi', $homeData['rows']['toys'], category_url('Đồ chơi'));
}
$row('Sản phẩm đang có giá ưu đãi', $homeData['rows']['discounts'], 'tat-ca-san-pham');
$cards(array_slice($cardsData, 4));
foreach ($categorySections as $section) {
    $row($section['title'], $section['products'], category_url($section['category']));
}
?>
<p class="more"><a class="btn" href="tat-ca-san-pham">Xem tất cả sản phẩm</a></p>
<?php else: ?>
<?php if ($curCat !== '' && $q === ''): ?>
<section class="cathero"><span><?= $CATS[$curCat] ?? '🛍️' ?></span><div><h1><?= e($curCat) ?></h1><p>Tất cả sản phẩm trong danh mục · <?= $total ?> sản phẩm</p></div></section>
<?php else: ?><h1 class="ttl"><?= $q !== '' ? 'Kết quả cho "' . e($q) . '"' : ($curCat !== '' ? e($curCat) : 'Tất cả sản phẩm') ?></h1>
<?php endif; ?>
<form class="bar" method="get" action="<?= e(($curCat !== '' && $q === '') ? category_url($curCat) : ($q !== '' ? 'tim-kiem' : 'tat-ca-san-pham')) ?>">
  <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
  <?php if ($q !== '' && $curCat !== ''): ?><input type="hidden" name="cat" value="<?= e($curCat) ?>"><?php endif; ?>
  <span><?= $total ?> sản phẩm</span>
  <select name="sort" onchange="this.form.submit()">
    <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Mới nhất</option>
    <option value="hot" <?= $sort === 'hot' ? 'selected' : '' ?>>Bán chạy</option>
    <option value="asc" <?= $sort === 'asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
    <option value="desc" <?= $sort === 'desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
  </select>
</form>
<?php if (!$items): ?><p class="empty">Không tìm thấy sản phẩm nào. Hãy thử từ khóa khác.</p><?php endif; ?>
<div class="grid"><?php foreach ($items as $index => $product) card($product, $index); ?></div>
<?php if ($pages > 1): ?>
<nav class="pager"><?php foreach ($pageLinks as $number => $url): ?><a href="<?= e($url) ?>" class="<?= $number === $page ? 'on' : '' ?>"><?= $number ?></a><?php endforeach; ?></nav>
<?php endif; ?>
<?php endif; ?>
<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
