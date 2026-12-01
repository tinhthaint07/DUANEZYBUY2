<?php
require_once 'config.php';
if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) {
    http_response_code(403);
    exit('Trang quản trị chỉ dùng trên máy local.');
}

$msg = '';
$edit = null;
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = max(0, (int)($_POST['price'] ?? 0));
    $oldPrice = max(0, (int)($_POST['old_price'] ?? 0));
    $icon = trim($_POST['icon'] ?? '📦');
    $description = trim($_POST['description'] ?? '');
    $rating = max(0, min(5, (float)($_POST['rating'] ?? 0)));
    $sold = max(0, (int)($_POST['sold'] ?? 0));

    if ($action === 'delete' && $id) {
        $db->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        $msg = "Đã xóa sản phẩm #$id.";
    } elseif (in_array($action, ['create', 'update'], true)) {
        if ($name === '' || $category === '' || $price <= 0) {
            $msg = 'Tên, danh mục và giá bán là bắt buộc.';
        } elseif ($action === 'create') {
            $db->prepare('INSERT INTO products(name,category,price,old_price,icon,description,rating,sold,image) VALUES(?,?,?,?,?,?,?,?,NULL)')
               ->execute([$name, $category, $price, $oldPrice, $icon, $description, $rating, $sold]);
            $msg = 'Đã thêm sản phẩm mới.';
        } else {
            $db->prepare('UPDATE products SET name=?,category=?,price=?,old_price=?,icon=?,description=?,rating=?,sold=? WHERE id=?')
               ->execute([$name, $category, $price, $oldPrice, $icon, $description, $rating, $sold, $id]);
            $msg = "Đã cập nhật sản phẩm #$id.";
        }
    }
}

if ($_GET['action'] === 'edit') {
    $st = $db->prepare('SELECT * FROM products WHERE id = ?');
    $st->execute([(int)($_GET['id'] ?? 0)]);
    $edit = $st->fetch();
}

$title = 'Quản trị sản phẩm';
require 'header.php';
$products = $db->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
$cats = array_keys($CATS);
?>
<h1 class="ttl">Quản lý sản phẩm</h1>
<?php if ($msg): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>
<div class="admin-layout">
  <form method="post" class="admin-form checkout">
    <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?>
    <h2><?= $edit ? 'Cập nhật sản phẩm #' . $edit['id'] : 'Thêm sản phẩm' ?></h2>
    <input name="name" placeholder="Tên sản phẩm" value="<?= e($edit['name'] ?? '') ?>" required>
    <select name="category" required>
      <option value="">-- Chọn danh mục --</option>
      <?php foreach ($cats as $cat): ?>
        <option value="<?= e($cat) ?>" <?= ($edit['category'] ?? '') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
      <?php endforeach; ?>
    </select>
    <div class="admin-grid">
      <input type="number" name="price" placeholder="Giá bán" min="1" value="<?= e($edit['price'] ?? '') ?>" required>
      <input type="number" name="old_price" placeholder="Giá gốc" min="0" value="<?= e($edit['old_price'] ?? '') ?>">
      <input name="icon" placeholder="Biểu tượng" value="<?= e($edit['icon'] ?? '📦') ?>">
      <input type="number" name="rating" placeholder="Đánh giá" min="0" max="5" step="0.1" value="<?= e($edit['rating'] ?? '5') ?>">
      <input type="number" name="sold" placeholder="Đã bán" min="0" value="<?= e($edit['sold'] ?? '0') ?>">
    </div>
    <textarea name="description" placeholder="Mô tả sản phẩm"><?= e($edit['description'] ?? '') ?></textarea>
    <button class="btn"><?= $edit ? 'Lưu thay đổi' : 'Thêm sản phẩm' ?></button>
    <?php if ($edit): ?><a class="link" href="admin.php">Hủy</a><?php endif; ?>
  </form>

  <div class="admin-table">
    <table>
      <tr><th>Mã</th><th>Sản phẩm</th><th>Danh mục</th><th>Giá</th><th>Thao tác</th></tr>
      <?php foreach ($products as $product): ?>
        <tr>
          <td>#<?= $product['id'] ?></td>
          <td><a href="product.php?id=<?= $product['id'] ?>"><?= e($product['name']) ?></a></td>
          <td><?= e($product['category']) ?></td>
          <td><?= money($product['price']) ?></td>
          <td>
            <a class="link" href="admin.php?action=edit&id=<?= $product['id'] ?>">Sửa</a>
            <form method="post" class="inline-delete" onsubmit="return confirm('Xóa sản phẩm này?')">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $product['id'] ?>">
              <button class="link">Xóa</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php require 'footer.php'; ?>
