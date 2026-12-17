<?php require __DIR__ . '/../layout/header.php'; ?>
<form method="post" class="auth" style="max-width:560px">
  <h1>Đăng ký bán hàng</h1>
  <p>Gửi hồ sơ để được xét duyệt trở thành nhà bán trên EzyBuy.</p>
  <?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif; ?>
  <?php if ($success): ?><p class="ok" role="status"><?= e($success) ?></p><?php endif; ?>
  <?php if ($status === 'pending'): ?>
    <p class="ok">Hồ sơ của bạn đang chờ quản trị viên duyệt.</p>
  <?php elseif ($status === 'rejected'): ?>
    <p class="err">Hồ sơ đã bị từ chối. Bạn có thể chỉnh thông tin và gửi lại.</p>
  <?php elseif ($status === 'approved'): ?>
    <p class="ok">Hồ sơ đã được duyệt.</p>
  <?php endif; ?>
  <div class="auth-field">
    <label for="seller-shop-name">Tên shop</label>
    <input id="seller-shop-name" name="shop_name" maxlength="120" required>
  </div>
  <div class="auth-field">
    <label for="seller-phone">Số điện thoại</label>
    <input id="seller-phone" name="phone" maxlength="20" required>
  </div>
  <div class="auth-field">
    <label for="seller-address">Địa chỉ kho hàng/lấy hàng</label>
    <textarea id="seller-address" name="address" rows="3" required></textarea>
  </div>
  <button class="btn" type="submit"><?= $status === 'rejected' ? 'Gửi lại hồ sơ' : 'Gửi đăng ký' ?></button>
</form>
<?php require __DIR__ . '/../layout/footer.php'; ?>
