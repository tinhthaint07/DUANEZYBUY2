<?php require __DIR__ . '/../layout/header.php'; ?>
<form method="post" class="auth">
  <h1><?= e($title) ?></h1>
  <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
  <?php if ($mode === 'register'): ?><input name="name" placeholder="Họ và tên" required><?php endif; ?>
  <input type="email" name="email" placeholder="Email" required>
  <input type="password" name="password" placeholder="Mật khẩu" required>
  <button class="btn"><?= $mode === 'register' ? 'Tạo tài khoản' : 'Đăng nhập' ?></button>
  <small><?= $mode === 'register' ? '<a href="auth.php">Đã có tài khoản? Đăng nhập</a>' : '<a href="auth.php?m=register">Chưa có tài khoản? Đăng ký</a>' ?></small>
</form>
<?php require __DIR__ . '/../layout/footer.php'; ?>
