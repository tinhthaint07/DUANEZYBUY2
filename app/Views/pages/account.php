<?php require __DIR__ . '/../layout/header.php'; ?>
<section class="customer-account" aria-labelledby="account-title">
  <?php if (!empty($accountMessage)): ?><p class="ok account-feedback"><?= e($accountMessage) ?></p><?php endif; ?>
  <?php if (!empty($accountError)): ?><p class="err account-feedback"><?= e($accountError) ?></p><?php endif; ?>
  <aside class="customer-account__sidebar">
    <div class="customer-account__user">
      <span class="customer-account__avatar"><?= e(mb_strtoupper(mb_substr($user['name'] ?? 'U', 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
      <div><small>Tài khoản của</small><strong><?= e($user['name'] ?? '') ?></strong></div>
    </div>
    <nav aria-label="Menu tài khoản">
      <a class="active" data-account-nav="account" href="tai-khoan#account"><span>👤</span> Quản lý tài khoản</a>
      <a data-account-nav="profile" href="tai-khoan#profile"><span>▤</span> Thông tin cá nhân</a>
      <a data-account-nav="addresses" href="tai-khoan#addresses"><span>⌖</span> Sổ địa chỉ</a>
      <a data-account-nav="payments" href="tai-khoan#payments"><span>▱</span> Tùy chọn thanh toán</a>
      <a data-account-nav="wallet" href="tai-khoan#wallet"><span>▤</span> Ví eM</a>
      <a data-account-nav="orders" href="tai-khoan#orders"><span>▣</span> Đơn hàng của tôi</a>
      <a data-account-nav="returns" href="tai-khoan#returns"><span>↩</span> Đơn hàng đổi trả</a>
      <a data-account-nav="cancellations" href="tai-khoan#cancellations"><span>×</span> Đơn hàng hủy</a>
      <a data-account-nav="reviews" href="tai-khoan#reviews"><span>★</span> Đánh giá của tôi</a>
      <a data-account-nav="favorites" href="tai-khoan#favorites"><span>♡</span> Yêu thích & cửa hàng theo dõi</a>
      <a data-account-nav="sell" href="tai-khoan#sell"><span>🏪</span> Bán hàng trên EzyBuy</a>
    </nav>
  </aside>

  <main class="customer-account__content">
    <h1 id="account-title">Quản lý tài khoản</h1>
    <section data-account-section="account" class="customer-account__grid">
      <section class="customer-account__card">
        <div class="customer-account__card-title"><h2>Thông tin cá nhân</h2><a href="tai-khoan#profile">Xem</a></div>
        <dl>
          <dt>Họ và tên</dt><dd><?= e($user['name'] ?? '') ?></dd>
          <dt>Email</dt><dd><?= e($user['email'] ?? '') ?></dd>
        </dl>
      </section>
      <section class="customer-account__card">
        <div class="customer-account__card-title"><h2>Sổ địa chỉ</h2><a href="tai-khoan#addresses">Xem</a></div>
        <?php if ($defaultAddress): ?>
          <strong><?= e($defaultAddress['recipient_name'] ?? '') ?></strong>
          <p><?= e($defaultAddress['address_line'] ?? '') ?><br><?= e(trim(($defaultAddress['ward'] ?? '') . ' · ' . ($defaultAddress['district'] ?? '') . ' · ' . ($defaultAddress['province'] ?? ''), ' ·')) ?></p>
        <?php else: ?><p class="customer-account__muted">Chưa có địa chỉ nhận hàng.</p><?php endif; ?>
      </section>
    </section>

    <section data-account-section="profile" class="customer-account__card" hidden>
        <div class="customer-account__card-title"><h2>Thông tin cá nhân</h2><button type="button" class="account-inline-toggle" data-account-target="profile-edit">Chỉnh sửa</button></div>
        <dl>
          <dt>Họ và tên</dt><dd><?= e($user['name'] ?? '') ?></dd>
          <dt>Email</dt><dd><?= e($user['email'] ?? '') ?></dd>
          <dt>Ngày tham gia</dt><dd><?= e(!empty($user['created']) ? date('d/m/Y', strtotime((string)$user['created'])) : 'Không rõ') ?></dd>
        </dl>
        <form id="profile-edit" method="post" class="account-inline-form" hidden>
          <input type="hidden" name="account_action" value="update_profile">
          <label>Họ và tên<input name="name" value="<?= e($user['name'] ?? '') ?>" required></label>
          <label>Email<input type="email" name="email" value="<?= e($user['email'] ?? '') ?>" required></label>
          <button class="btn" type="submit">Lưu thông tin</button>
        </form>
    </section>

    <section data-account-section="addresses" class="account-addresses" hidden>
      <div class="account-addresses__heading">
        <h2>Sổ địa chỉ</h2>
        <button type="button" class="btn" data-account-target="address-add">+ Thêm địa chỉ mới</button>
      </div>
      <?php if (!$addresses): ?>
        <p class="customer-account__muted">Bạn chưa lưu địa chỉ nào.</p>
      <?php endif; ?>
      <?php foreach ($addresses as $address): ?>
        <article class="account-address-row">
          <div class="account-address-row__main">
            <strong><?= e($address['recipient_name']) ?></strong>
            <?php if ((int)$address['is_default'] === 1): ?><span class="account-address-default">Mặc định</span><?php endif; ?>
            <p><?= e($address['address_line']) ?><br><?= e(trim(($address['ward'] ?? '') . ' · ' . ($address['district'] ?? '') . ' · ' . ($address['province'] ?? ''), ' ·')) ?></p>
            <small><?= e($address['phone']) ?></small>
          </div>
          <div class="account-address-row__actions">
            <button type="button" class="account-inline-toggle" data-edit-address="<?= (int)$address['id'] ?>">Chỉnh sửa</button>
            <?php if ((int)$address['is_default'] !== 1): ?>
              <form method="post"><input type="hidden" name="account_action" value="set_default_address"><input type="hidden" name="address_id" value="<?= (int)$address['id'] ?>"><button type="submit" class="account-inline-toggle">Đặt làm mặc định</button></form>
            <?php endif; ?>
            <form method="post" onsubmit="return confirm('Xóa địa chỉ này?')"><input type="hidden" name="account_action" value="delete_address"><input type="hidden" name="address_id" value="<?= (int)$address['id'] ?>"><button type="submit" class="account-inline-toggle account-inline-toggle--danger">Xóa</button></form>
          </div>
          <form method="post" id="edit-address-<?= (int)$address['id'] ?>" class="account-inline-form account-address-edit" hidden>
            <input type="hidden" name="account_action" value="update_address">
            <input type="hidden" name="address_id" value="<?= (int)$address['id'] ?>">
            <div class="address-form-grid">
              <label>Người nhận<input name="recipient_name" value="<?= e($address['recipient_name']) ?>" required></label>
              <label>Số điện thoại<input name="phone" value="<?= e($address['phone']) ?>" inputmode="numeric" maxlength="10" required><small class="address-field-error" data-error-for="phone"></small></label>
              <label class="address-form-grid__full">Địa chỉ cụ thể<input name="address_line" value="<?= e($address['address_line']) ?>" required><small class="address-field-error" data-error-for="address_line"></small></label>
              <label>Tỉnh/Thành<div class="address-custom-select" data-address-field="province" data-current="<?= e($address['province']) ?>">
                <input type="hidden" name="province">
                <button type="button" class="address-custom-select__trigger"><span>Chọn Tỉnh/Thành phố</span><b>⌄</b></button>
                <div class="address-custom-select__menu" hidden><input class="address-custom-select__search" placeholder="Tìm Tỉnh/Thành..."><div class="address-custom-select__options"></div></div>
              </div><small class="address-field-error" data-error-for="province"></small></label>
              <label>Quận/Huyện<div class="address-custom-select" data-address-field="district" data-current="<?= e($address['district'] ?? '') ?>">
                <input type="hidden" name="district">
                <button type="button" class="address-custom-select__trigger"><span>Chọn Quận/Huyện</span><b>⌄</b></button>
                <div class="address-custom-select__menu" hidden><input class="address-custom-select__search" placeholder="Tìm Quận/Huyện..."><div class="address-custom-select__options"></div></div>
              </div><small class="address-field-error" data-error-for="district"></small></label>
              <label>Phường/Xã<div class="address-custom-select" data-address-field="ward" data-current="<?= e($address['ward']) ?>">
                <input type="hidden" name="ward">
                <button type="button" class="address-custom-select__trigger"><span>Chọn Phường/Xã</span><b>⌄</b></button>
                <div class="address-custom-select__menu" hidden><input class="address-custom-select__search" placeholder="Tìm Phường/Xã..."><div class="address-custom-select__options"></div></div>
              </div><small class="address-field-error" data-error-for="ward"></small></label>
              <label class="address-default-check"><input type="checkbox" name="is_default" value="1" <?= (int)$address['is_default'] === 1 ? 'checked' : '' ?>> Đặt làm địa chỉ mặc định</label>
              <div class="address-form-actions address-form-grid__full"><button class="btn" type="submit">Lưu địa chỉ</button></div>
            </div>
          </form>
        </article>
      <?php endforeach; ?>

      <form id="address-add" method="post" class="account-inline-form account-address-add" hidden>
        <input type="hidden" name="account_action" value="add_address">
        <div class="address-form-grid">
          <label>Người nhận<input name="recipient_name" required></label>
          <label>Số điện thoại<input name="phone" inputmode="numeric" maxlength="10" required><small class="address-field-error" data-error-for="phone"></small></label>
          <label class="address-form-grid__full">Địa chỉ cụ thể<input name="address_line" required><small class="address-field-error" data-error-for="address_line"></small></label>
          <label>Tỉnh/Thành<div class="address-custom-select" data-address-field="province">
            <input type="hidden" name="province"><button type="button" class="address-custom-select__trigger"><span>Chọn Tỉnh/Thành phố</span><b>⌄</b></button>
            <div class="address-custom-select__menu" hidden><input class="address-custom-select__search" placeholder="Tìm Tỉnh/Thành..."><div class="address-custom-select__options"></div></div>
          </div><small class="address-field-error" data-error-for="province"></small></label>
          <label>Quận/Huyện<div class="address-custom-select" data-address-field="district">
            <input type="hidden" name="district"><button type="button" class="address-custom-select__trigger"><span>Chọn Quận/Huyện</span><b>⌄</b></button>
            <div class="address-custom-select__menu" hidden><input class="address-custom-select__search" placeholder="Tìm Quận/Huyện..."><div class="address-custom-select__options"></div></div>
          </div><small class="address-field-error" data-error-for="district"></small></label>
          <label>Phường/Xã<div class="address-custom-select" data-address-field="ward">
            <input type="hidden" name="ward"><button type="button" class="address-custom-select__trigger"><span>Chọn Phường/Xã</span><b>⌄</b></button>
            <div class="address-custom-select__menu" hidden><input class="address-custom-select__search" placeholder="Tìm Phường/Xã..."><div class="address-custom-select__options"></div></div>
          </div><small class="address-field-error" data-error-for="ward"></small></label>
          <label class="address-default-check"><input type="checkbox" name="is_default" value="1"> Đặt làm địa chỉ mặc định</label>
          <div class="address-form-actions address-form-grid__full"><button class="btn" type="submit">Lưu địa chỉ</button></div>
        </div>
      </form>
    </section>

    <section data-account-section="payments" class="account-simple-panel" hidden>
      <h2>Tùy chọn thanh toán</h2>
      <p>Chọn phương thức thanh toán mặc định khi đặt hàng.</p>
      <form method="post" class="account-inline-form">
        <input type="hidden" name="account_action" value="save_payment_preference">
        <label><input type="radio" name="payment_preference" value="COD" checked> Thanh toán khi nhận hàng (COD)</label>
        <label><input type="radio" name="payment_preference" value="BANK"> Chuyển khoản ngân hàng</label>
        <label><input type="radio" name="payment_preference" value="EWALLET"> Ví điện tử</label>
        <button class="btn" type="submit">Lưu tùy chọn</button>
      </form>
    </section>

    <section data-account-section="wallet" class="account-simple-panel" hidden>
      <h2>Ví eM</h2>
      <div class="account-wallet-card"><span>Số dư khả dụng</span><strong>0 ₫</strong></div>
      <p>Ví đang ở trạng thái sẵn sàng; chưa có giao dịch ví.</p>
    </section>

    <section data-account-section="returns" class="account-simple-panel" hidden>
      <h2>Đơn hàng đổi trả</h2>
      <?php $hasReturns = false; ?>
      <?php if ($hasReturns): ?><?php else: ?>
        <div class="customer-account__empty"><p>Hiện chưa có yêu cầu đổi/trả nào.</p></div>
      <?php endif; ?>
    </section>

    <section data-account-section="cancellations" class="account-simple-panel" hidden>
      <h2>Đơn hàng hủy</h2>
      <?php $cancelledOrders = array_values(array_filter($orders, static fn(array $order): bool => ($order['status'] ?? '') === 'Đã hủy')); ?>
      <?php if (!$cancelledOrders): ?><div class="customer-account__empty"><p>Hiện chưa có đơn hàng hủy.</p></div>
      <?php else: ?>
        <ul><?php foreach ($cancelledOrders as $order): ?><li>Đơn #<?= (int)$order['id'] ?> — <?= e($order['status']) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </section>

    <section data-account-section="reviews" class="account-simple-panel" hidden>
      <h2>Đánh giá của tôi</h2>
      <div class="customer-account__empty"><p>Bạn chưa có đánh giá nào.</p></div>
    </section>

    <section data-account-section="sell" class="account-simple-panel" hidden>
      <h2>Bán hàng trên EzyBuy</h2>
      <p>Tạo shop, gửi hồ sơ và đăng sản phẩm trên nền tảng.</p>
      <a class="btn" href="dang-ky-ban-hang">Đăng ký bán hàng</a>
    </section>

    <section data-account-section="favorites" class="customer-account__favorites" hidden>
      <h2>Sản phẩm yêu thích</h2>
      <?php if (!$favorites): ?>
        <div class="customer-account__empty"><span>♡</span><p>Chưa có sản phẩm yêu thích.</p></div>
      <?php else: ?>
        <div class="customer-account__favorite-grid">
          <?php foreach ($favorites as $favorite): ?>
            <a class="customer-account__favorite" href="<?= e(product_url($favorite)) ?>">
              <?= pic($favorite) ?>
              <strong><?= e($favorite['name']) ?></strong>
              <span><?= money((int)$favorite['price']) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <section data-account-section="orders" class="customer-account__orders" hidden>
      <h2>Đơn hàng gần đây</h2>
      <?php if (!$orders): ?>
        <div class="customer-account__empty">
          <span>▣</span>
          <p>Bạn chưa có đơn hàng nào.</p>
          <a class="btn" href="tat-ca-san-pham">Mua sắm ngay</a>
        </div>
      <?php else: ?>
        <div class="customer-account__table-wrap">
          <table>
            <thead><tr><th>Mã đơn hàng</th><th>Ngày đặt</th><th>Sản phẩm</th><th>Tổng tiền</th><th>Trạng thái</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
              <?php
                $created = (new DateTimeImmutable($order['created'], $utcTimezone))->setTimezone($vietnamTimezone);
                $items = $itemsByOrder[(int)$order['id']] ?? [];
              ?>
              <tr>
                <td>#<?= (int)$order['id'] ?></td>
                <td><?= e($created->format('d/m/Y')) ?></td>
                <td>
                  <?php foreach ($items as $item): ?>
                    <span class="customer-account__product"><?= e($item['product_name'] ?: 'Sản phẩm #' . $item['product_id']) ?> ×<?= (int)$item['qty'] ?></span>
                  <?php endforeach; ?>
                </td>
                <td><strong><?= money((int)$order['total']) ?></strong></td>
                <td><span class="customer-account__status"><?= e($order['status'] ?: 'Mới') ?></span></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </main>
</section>
<script>
document.querySelectorAll('[data-account-target]').forEach(button => {
  button.addEventListener('click', () => {
    const form = document.getElementById(button.dataset.accountTarget);
    if (form) form.hidden = !form.hidden;
  });
});
const addressForms = [...document.querySelectorAll('.account-address-edit, .account-address-add')];
const setAddressError = (form, field, message) => {
  const input = form.elements[field];
  const error = form.querySelector(`[data-error-for="${field}"]`);
  if (input) input.setAttribute('aria-invalid', message ? 'true' : 'false');
  if (error) error.textContent = message || '';
};
const validateAddressForm = form => {
  const phone = (form.elements.phone?.value || '').trim();
  const province = form.elements.province?.value || '';
  const district = form.elements.district?.value || '';
  const ward = form.elements.ward?.value || '';
  const addressLine = (form.elements.address_line?.value || '').trim();
  setAddressError(form, 'phone', /^((03|05|07|08|09)[0-9]{8})$/.test(phone) ? '' : 'Số điện thoại phải có 10 chữ số và bắt đầu bằng 03, 05, 07, 08 hoặc 09.');
  setAddressError(form, 'province', province ? '' : 'Vui lòng chọn Tỉnh/Thành phố.');
  setAddressError(form, 'district', district ? '' : 'Vui lòng chọn Quận/Huyện.');
  setAddressError(form, 'ward', ward ? '' : 'Vui lòng chọn Phường/Xã.');
  setAddressError(form, 'address_line', addressLine.length >= 10 && !/(.)\1{5,}/u.test(addressLine) ? '' : 'Địa chỉ cụ thể phải có ít nhất 10 ký tự và không chứa ký tự lặp vô nghĩa.');
  return !!phone.match(/^((03|05|07|08|09)[0-9]{8})$/) && province && district && ward && addressLine.length >= 10 && !/(.)\1{5,}/u.test(addressLine);
};

const configureAddressSelect = (wrapper, items, current, placeholder, onChange) => {
  const hidden = wrapper.querySelector('input[type="hidden"]');
  const trigger = wrapper.querySelector('.address-custom-select__trigger');
  const triggerText = trigger.querySelector('span');
  const menu = wrapper.querySelector('.address-custom-select__menu');
  const search = wrapper.querySelector('.address-custom-select__search');
  const options = wrapper.querySelector('.address-custom-select__options');
  const validCurrent = items.includes(current) ? current : '';
  hidden.value = validCurrent;
  triggerText.textContent = validCurrent || placeholder;

  const render = () => {
    const keyword = search.value.trim().toLowerCase();
    options.innerHTML = '';
    items.filter(item => item.toLowerCase().includes(keyword)).forEach(item => {
      const option = document.createElement('button');
      option.type = 'button';
      option.textContent = item;
      option.addEventListener('click', () => {
        hidden.value = item;
        triggerText.textContent = item;
        menu.hidden = true;
        wrapper.classList.remove('open');
        if (onChange) onChange(item);
      });
      options.appendChild(option);
    });
  };
  trigger.onclick = () => {
    document.querySelectorAll('.address-custom-select__menu').forEach(panel => { if (panel !== menu) panel.hidden = true; });
    menu.hidden = !menu.hidden;
    wrapper.classList.toggle('open', !menu.hidden);
    if (!menu.hidden) { search.value = ''; render(); search.focus(); }
  };
  search.oninput = render;
  render();
  if (validCurrent && onChange) onChange(validCurrent);
};

const loadAddressOptions = async () => {
  try {
    const response = await fetch('https://provinces.open-api.vn/api/?depth=3');
    if (!response.ok) throw new Error('Không tải được danh sách địa chính.');
    const provinces = await response.json();
    addressForms.forEach(form => {
      const provinceWrap = form.querySelector('[data-address-field="province"]');
      const districtWrap = form.querySelector('[data-address-field="district"]');
      const wardWrap = form.querySelector('[data-address-field="ward"]');
      if (!provinceWrap || !districtWrap || !wardWrap) return;

      const provinceCurrent = provinceWrap.dataset.current || '';
      const districtCurrent = districtWrap.dataset.current || '';
      const wardCurrent = wardWrap.dataset.current || '';
      const fillWards = districtName => {
        const provinceName = provinceWrap.querySelector('input[type="hidden"]').value;
        const province = provinces.find(item => item.name === provinceName);
        const district = province?.districts?.find(item => item.name === districtName);
        configureAddressSelect(wardWrap, (district?.wards || []).map(item => item.name), wardCurrent, 'Chọn Phường/Xã');
      };
      const fillDistricts = provinceName => {
        const province = provinces.find(item => item.name === provinceName);
        const districts = province?.districts || [];
        configureAddressSelect(districtWrap, districts.map(item => item.name), districtCurrent, 'Chọn Quận/Huyện', fillWards);
        configureAddressSelect(wardWrap, [], '', 'Chọn Phường/Xã');
      };
      configureAddressSelect(provinceWrap, provinces.map(item => item.name), provinceCurrent, 'Chọn Tỉnh/Thành phố', fillDistricts);
    });
  } catch (_) {}
};
addressForms.forEach(form => {
  form.addEventListener('submit', event => {
    if (!validateAddressForm(form)) event.preventDefault();
  });
  ['phone', 'address_line', 'province', 'district', 'ward'].forEach(field => {
    form.elements[field]?.addEventListener(field === 'phone' || field === 'address_line' ? 'input' : 'change', () => validateAddressForm(form));
  });
});
loadAddressOptions();

document.querySelectorAll('[data-edit-address]').forEach(button => {
  button.addEventListener('click', () => {
    const form = document.getElementById('edit-address-' + button.dataset.editAddress);
    if (form) form.hidden = !form.hidden;
  });
});

const accountSections = [...document.querySelectorAll('[data-account-section]')];
const accountNavs = [...document.querySelectorAll('[data-account-nav]')];
const showAccountSection = () => {
  let section = (location.hash || '#account').substring(1);
  if (!accountSections.some(item => item.dataset.accountSection === section)) section = 'account';
  accountSections.forEach(item => { item.hidden = item.dataset.accountSection !== section; });
  accountNavs.forEach(link => {
    link.classList.toggle('active', link.dataset.accountNav === section);
  });
};
showAccountSection();
window.addEventListener('hashchange', showAccountSection);
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
