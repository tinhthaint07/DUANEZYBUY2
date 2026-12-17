<?php require_once dirname(__DIR__, 3) . '/config.php';
global $CATS, $CAT_BY_SLUG;
$cats = array_keys($CATS);
$curCat = trim((string)($_GET['cat'] ?? ''));
if ($curCat === '' && isset($_GET['cat_slug'])) {
    $slugKey = (string)$_GET['cat_slug'];
    $curCat = $CAT_BY_SLUG[$slugKey] ?? $slugKey;
}
$activeUser = current_user();
$isStoreIndex = basename($_SERVER['SCRIPT_NAME']) === 'index.php';
$hasSearchQuery = trim((string)($_GET['q'] ?? '')) !== '';
$isHomePage = $isStoreIndex && $curCat === '' && !$hasSearchQuery && !isset($_GET['all']) && !isset($_GET['sort']) && !isset($_GET['page']) && !isset($_GET['cat_slug']);
$isAllProductsPage = $isStoreIndex && $curCat === '' && !$hasSearchQuery && (isset($_GET['all']) || isset($_GET['sort'])); ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<base href="<?= e(app_base_url()) ?>">
<title><?= e($title ?? 'EzyBuy') ?> | EzyBuy</title>
<script>document.documentElement.classList.add('js')</script>
<link rel="stylesheet" href="<?= asset('style.css') ?>">
<script src="<?= asset('app.js') ?>" defer></script>
</head>
<body<?= !empty($adminMode) ? ' class="admin-body"' : '' ?>>
<header class="top<?= !empty($adminMode) ? ' top--admin' : '' ?>">
  <a class="logo" href="trang-chu">Ezy<b>Buy</b></a>
  <?php if (!empty($adminMode)): ?>
    <div class="admin-top-context"><span class="admin-top-context__dot"></span><?= ($activeUser['role'] ?? '') === 'staff' ? 'Khu nhân viên' : (($activeUser['role'] ?? '') === 'seller' ? 'Kênh người bán' : 'Khu vực quản trị') ?></div>
    <nav class="admin-top-nav">
      <a class="admin-back-link" href="trang-chu">← <span>Về cửa hàng</span></a>
      <a class="admin-back-link" href="dang-xuat">Đăng xuất</a>
    </nav>
  <?php else: ?>
  <form class="search" id="search-form" role="search" action="tim-kiem">
    <select name="cat" aria-label="Danh mục sản phẩm" hidden>
      <option value="">Tất cả</option>
      <?php foreach ($cats as $c): ?><option value="<?= e($c) ?>" <?= $c === $curCat ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
    </select>
    <div class="category-picker">
      <button class="category-toggle" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="category-menu">
        <span class="category-toggle__label"><?= e($curCat !== '' ? $curCat : 'Tất cả') ?></span>
        <span class="category-toggle__chevron" aria-hidden="true">⌄</span>
      </button>
      <div class="category-menu" id="category-menu" role="listbox" aria-label="Danh mục sản phẩm" hidden>
        <button class="category-option" type="button" role="option" data-category="" aria-selected="<?= $curCat === '' ? 'true' : 'false' ?>">Tất cả</button>
        <?php foreach ($cats as $c): ?>
          <button class="category-option" type="button" role="option" data-category="<?= e($c) ?>" aria-selected="<?= $c === $curCat ? 'true' : 'false' ?>"><?= e($c) ?></button>
        <?php endforeach; ?>
      </div>
    </div>
    <input id="search-input" name="q" type="search" placeholder="Bạn muốn tìm sản phẩm nào?" value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off" aria-label="Tìm sản phẩm" aria-autocomplete="list" aria-controls="search-suggestions" aria-expanded="false">
    <button type="submit" aria-label="Tìm kiếm">Tìm</button>
    <div class="search-suggestions" id="search-suggestions" role="listbox" aria-label="Sản phẩm gợi ý" hidden></div>
  </form>
  <nav>
    <?php if ($activeUser): ?>
      <details class="header-account">
        <summary>
          <span class="header-account__avatar"><?= e(mb_strtoupper(mb_substr($activeUser['name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
          <span class="header-account__name"><?= e($activeUser['name']) ?></span>
          <span class="header-account__chevron">⌄</span>
        </summary>
        <div class="header-account__menu">
          <div class="header-account__greeting">Xin chào, <strong><?= e($activeUser['name']) ?></strong></div>
          <?php if (($activeUser['role'] ?? '') === 'admin'): ?>
            <a href="quan-tri">Quản trị hệ thống</a>
          <?php elseif (($activeUser['role'] ?? '') === 'staff'): ?>
            <a href="nhan-vien">Khu nhân viên</a>
          <?php elseif (($activeUser['role'] ?? '') === 'seller'): ?>
            <a href="kenh-nguoi-ban">Kênh người bán</a>
          <?php endif; ?>
          <a href="tai-khoan">Quản lý tài khoản</a>
          <a href="tai-khoan#orders">Đơn hàng của tôi</a>
          <?php if (($activeUser['role'] ?? '') === 'customer'): ?>
            <a href="dang-ky-ban-hang">Đăng ký bán hàng</a>
          <?php endif; ?>
          <a class="header-account__logout" href="dang-xuat">Đăng xuất</a>
        </div>
      </details>
    <?php else: ?>
      <details class="header-account header-account--guest">
        <summary><span class="header-account__guest-icon">👤</span><span>Tài khoản</span><span class="header-account__chevron">⌄</span></summary>
        <div class="header-account__menu">
          <a class="header-account__login" href="dang-nhap">Đăng nhập</a>
          <a href="dang-ky">Tạo tài khoản</a>
          <a href="dang-ky-ban-hang">Đăng ký bán hàng</a>
        </div>
      </details>
    <?php endif; ?>
    <a class="cart" href="gio-hang" aria-label="Giỏ hàng">
      <span class="cart__icon">🛒</span>
      <span class="cart__label">Giỏ hàng</span>
      <b class="cart__count"><?= cart_count() ?></b>
    </a>
  </nav>
  <div class="subnav">
    <a href="trang-chu" class="<?= $isHomePage ? 'on' : '' ?>">Trang chủ</a>
    <a href="tat-ca-san-pham" class="<?= $isAllProductsPage ? 'on' : '' ?>">Tất cả sản phẩm</a>
    <?php foreach ($cats as $c): ?><a href="<?= e(category_url($c)) ?>" class="<?= $isStoreIndex && $c === $curCat ? 'on' : '' ?>"><?= e($c) ?></a><?php endforeach; ?>
  </div>
  <?php endif; ?>
</header>
<main>
