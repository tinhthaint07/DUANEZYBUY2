<?php require __DIR__ . '/../layout/header.php'; ?>
<form method="post" action="<?= $mode === 'register' ? 'dang-ky' : 'dang-nhap' ?>" class="auth" id="auth-form" data-auth-mode="<?= e($mode) ?>" novalidate>
  <h1><?= e($title) ?></h1>
  <?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif; ?>
  <?php if ($mode === 'register'): ?>
    <div class="auth-field">
      <label for="auth-name">Họ và tên</label>
      <input id="auth-name" name="name" placeholder="Ví dụ: Nguyễn Văn An" value="<?= e($nameInput ?? '') ?>" minlength="2" maxlength="120" autocomplete="name" required>
      <small class="field-error" data-auth-error="name" hidden></small>
    </div>
  <?php endif; ?>
  <div class="auth-field">
    <label for="auth-email">Email</label>
    <input id="auth-email" type="email" name="email" placeholder="ten@email.com" value="<?= e($emailInput ?? '') ?>" autocomplete="email" required>
    <small class="field-error" data-auth-error="email" hidden></small>
  </div>
  <div class="auth-field">
    <label for="auth-password">Mật khẩu</label>
    <input id="auth-password" type="password" name="password" placeholder="<?= $mode === 'register' ? 'Tối thiểu 6 ký tự' : 'Nhập mật khẩu' ?>" minlength="6" autocomplete="<?= $mode === 'register' ? 'new-password' : 'current-password' ?>" required>
    <small class="field-error" data-auth-error="password" hidden></small>
  </div>
  <?php if ($mode === 'register'): ?>
    <div class="auth-field">
      <label for="auth-confirm-password">Xác nhận mật khẩu</label>
      <input id="auth-confirm-password" type="password" name="confirm_password" placeholder="Nhập lại mật khẩu" minlength="6" autocomplete="new-password" required>
      <small class="field-error" data-auth-error="confirm_password" hidden></small>
    </div>
    <label class="auth-field"><input type="checkbox" name="seller_application" value="1"> Đăng ký bán hàng / trở thành nhà bán</label>
  <?php endif; ?>
  <button class="btn" type="submit"><?= $mode === 'register' ? 'Tạo tài khoản' : 'Đăng nhập' ?></button>
  <small><?= $mode === 'register' ? '<a href="dang-nhap">Đã có tài khoản? Đăng nhập</a>' : '<a href="dang-ky">Chưa có tài khoản? Đăng ký</a>' ?></small>
</form>
<?php require __DIR__ . '/../layout/footer.php'; ?>
