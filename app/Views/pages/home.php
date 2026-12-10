<?php
global $CATS;
require dirname(__DIR__) . '/layout/header.php';
?>
<?php if (isset($homeData)): ?>
<?php
$promos = [
    ['Tuần lễ', 'Black Friday', '🛍️🎁', ['sort' => 'hot']],
    ['Giảm đến 40%', 'đồ điện tử', '💻🎧', ['cat' => 'Điện tử']],
    ['Giảm đến 35%', 'đồ chơi & trò chơi', '🧸🧩', ['cat' => 'Đồ chơi']],
    ['Giảm đến 40%', 'thời trang', '👗👟', ['cat' => 'Thời trang']],
    ['Giảm đến 35%', 'đồ gia dụng', '☕🍳', ['cat' => 'Gia dụng']],
    ['Giảm đến 30%', 'làm đẹp', '💄🌸', ['cat' => 'Làm đẹp']],
];
$row = function ($heading, $products, $link) {
    echo '<section class="band rv"><h2><a href="' . e($link) . '">' . e($heading) . ' ›</a></h2><div class="rowwrap"><div class="row">';
    foreach ($products as $product) {
        mini($product);
    }
    echo '</div><button class="nx" aria-label="Tiếp">›</button></div></section>';
};
$cards = function ($list) use ($cardTileProducts) {
    echo '<div class="cc">';
    foreach ($list as $index => [$heading, $category, $tiles]) {
        $url = '?cat=' . urlencode($category);
        echo '<section class="ccard rv" style="--i:' . $index . '"><h3><a href="' . $url . '">' . e($heading) . '</a><a href="' . $url . '">›</a></h3><div class="tiles">';
        foreach ($tiles as $tileIndex => [$icon, $keyword]) {
            $product = $cardTileProducts[$index][$tileIndex] ?? null;
            echo '<a class="tile" href="?q=' . urlencode($keyword) . '"><div class="pic">'
                . ($product ? pic($product) : '<span class="no-photo">' . e($icon) . '<small>Ảnh đang cập nhật</small></span>')
                . '</div>' . e($keyword) . '</a>';
        }
        echo '</div></section>';
    }
    echo '</div>';
};
?>
<div class="rowwrap"><div class="promos">
  <?php foreach ($promos as $promo): ?>
  <?php $promoCategory = $promo[3]['cat'] ?? ''; $promoProduct = $promoCategory !== '' ? ($homeData['bestProductsByCategory'][$promoCategory] ?? null) : ($homeData['homeProducts'][0] ?? null); ?>
  <a class="promo" href="?<?= e(http_build_query($promo[3])) ?>"><span>Săn deal sớm ngay</span><h3><?= e($promo[0]) ?><br><?= e($promo[1]) ?></h3><div class="art"><?php if ($promoProduct) echo pic($promoProduct); else echo e($promo[2]); ?></div></a>
  <?php endforeach; ?>
</div><button class="nx" aria-label="Tiếp">›</button></div>
<?php
echo '<section class="allcats rv"><h2>Mua sắm theo danh mục</h2><div class="ctiles">';
foreach ($CATS as $name => $icon) {
    $categoryProduct = $homeData['bestProductsByCategory'][$name] ?? null;
    echo '<a class="ctile" href="?cat=' . urlencode($name) . '"><span class="catphoto">' . ($categoryProduct ? pic($categoryProduct) : e($icon)) . '</span><b>' . e($name) . '</b><small>' . ($homeData['categoryCounts'][$name] ?? 0) . ' sản phẩm</small></a>';
}
echo '</div></section>';
$row('Ưu đãi hàng mới về', $homeData['rows']['latest'], '?all=1');
$cards(array_slice($cardsData, 0, 4));
$row('Ưu đãi đồ chơi & trò chơi', $homeData['rows']['toys'], '?cat=' . urlencode('Đồ chơi'));
$row('Quà tặng sớm cho mùa lễ hội', $homeData['rows']['discounts'], '?all=1');
$cards(array_slice($cardsData, 4));
$row('Sản phẩm bán chạy nhất', $homeData['rows']['bestsellers'], '?sort=hot');
foreach ($categorySections as $section) {
    $row($section['title'], $section['products'], '?cat=' . urlencode($section['category']));
}
?>
<p class="more"><a class="btn" href="?all=1">Xem tất cả sản phẩm</a></p>
<?php else: ?>
<?php if ($curCat !== '' && $q === ''): ?>
<section class="cathero"><span><?= $CATS[$curCat] ?? '🛍️' ?></span><div><h1><?= e($curCat) ?></h1><p>Tất cả sản phẩm trong danh mục · <?= $total ?> sản phẩm</p></div></section>
<?php else: ?><h1 class="ttl"><?= $q !== '' ? 'Kết quả cho "' . e($q) . '"' : ($curCat !== '' ? e($curCat) : 'Tất cả sản phẩm') ?></h1>
<?php endif; ?>
<form class="bar" method="get">
  <input type="hidden" name="q" value="<?= e($q) ?>"><input type="hidden" name="cat" value="<?= e($curCat) ?>"><input type="hidden" name="all" value="1">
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
