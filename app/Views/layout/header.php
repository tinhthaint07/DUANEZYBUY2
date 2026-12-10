<?php require_once dirname(__DIR__, 3) . '/config.php';
global $CATS;
$cats = array_keys($CATS);
$curCat = $_GET['cat'] ?? '';
$isStoreIndex = basename($_SERVER['SCRIPT_NAME']) === 'index.php';
$hasSearchQuery = trim($_GET['q'] ?? '') !== '';
$isHomePage = $isStoreIndex && $curCat === '' && !$hasSearchQuery && !isset($_GET['all']) && !isset($_GET['sort']) && !isset($_GET['page']);
$isAllProductsPage = $isStoreIndex && $curCat === '' && !$hasSearchQuery && isset($_GET['all']); ?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'EzyBuy') ?> | EzyBuy</title>
<script>document.documentElement.classList.add('js')</script>
<link rel="stylesheet" href="<?= asset('style.css') ?>">
<script src="<?= asset('app.js') ?>" defer></script>
</head>
<body<?= !empty($adminMode) ? ' class="admin-body"' : '' ?>>
<header class="top<?= !empty($adminMode) ? ' top--admin' : '' ?>">
  <a class="logo" href="index.php">Ezy<b>Buy</b></a>
  <?php if (!empty($adminMode)): ?>
    <div class="admin-top-context"><span class="admin-top-context__dot"></span>Khu vực quản trị</div>
    <a class="admin-back-link" href="index.php">← <span>Về cửa hàng</span></a>
  <?php else: ?>
  <form class="search" id="search-form" role="search" action="index.php">
    <select name="cat" aria-label="Danh mục sản phẩm">
      <option value="">Tất cả</option>
      <?php foreach ($cats as $c): ?><option value="<?= e($c) ?>" <?= $c === $curCat ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
    </select>
    <input id="search-input" name="q" type="search" placeholder="Bạn muốn tìm sản phẩm nào?" value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off" aria-label="Tìm sản phẩm" aria-autocomplete="list" aria-controls="search-suggestions" aria-expanded="false">
    <button type="submit" aria-label="Tìm kiếm">Tìm</button>
    <div class="search-suggestions" id="search-suggestions" role="listbox" aria-label="Sản phẩm gợi ý" hidden></div>
  </form>
  <nav>
    <?php if (isset($_SESSION['user'])): ?>
      <span>Chào, <?= e($_SESSION['user']['name']) ?></span>
      <a href="account.php">Đơn hàng</a>
      <a href="auth.php?m=logout">Đăng xuất</a>
    <?php else: ?>
      <a href="auth.php">Đăng nhập</a>
    <?php endif; ?>
    <a class="cart" href="cart.php">Giỏ hàng <span><?= cart_count() ?></span></a>
  </nav>
  <div class="subnav">
    <a href="index.php" class="<?= $isHomePage ? 'on' : '' ?>">Trang chủ</a>
    <a href="index.php?all=1" class="<?= $isAllProductsPage ? 'on' : '' ?>">Tất cả sản phẩm</a>
    <?php foreach ($cats as $c): ?><a href="index.php?cat=<?= urlencode($c) ?>" class="<?= $isStoreIndex && $c === $curCat ? 'on' : '' ?>"><?= e($c) ?></a><?php endforeach; ?>
  </div>
  <?php endif; ?>
</header>
<main>
