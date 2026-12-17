<?php require __DIR__ . '/../layout/header.php'; ?>
<h1 class="ttl">Thông tin đặt hàng</h1>
<?php if ($done): ?>
  <div class="ok">
    <strong>Đặt hàng thành công!</strong><br>
    Mã đơn hàng: #<?= $done ?><br>
    Phương thức thanh toán:
    <?= $doneOrder['payment_method'] === 'BANK' ? 'Chuyển khoản ngân hàng' : ($doneOrder['payment_method'] === 'EWALLET' ? 'Ví điện tử' : 'COD — thanh toán khi nhận hàng') ?><br>
    Trạng thái thanh toán: <?= e($doneOrder['payment_status']) ?><br>
    Phí giao hàng: <?= money((int)$doneOrder['shipping_fee']) ?>
    <?php if ((int)$doneOrder['discount'] > 0): ?><br>Đã giảm: <?= money((int)$doneOrder['discount']) ?><?php endif; ?><br>
    Tổng thanh toán: <?= money((int)$doneOrder['total']) ?>
  </div>
  <p><a class="btn" href="tai-khoan">Theo dõi đơn hàng</a> <a class="link" href="gio-hang">Giỏ hàng còn lại</a> <a class="link" href="tat-ca-san-pham">Tiếp tục mua sắm</a></p>
<?php elseif (!$items): ?>
  <p class="empty">
    <?php if ($fullCart): ?>
      Bạn chưa chọn sản phẩm nào để đặt hàng. <a href="gio-hang">Quay lại giỏ hàng</a>
    <?php else: ?>
      Giỏ hàng đang trống. <a href="trang-chu">Chọn sản phẩm</a>
    <?php endif; ?>
  </p>
<?php else: ?>
  <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
  <div class="checkout-layout">
    <form id="checkout-form" method="post" action="thanh-toan" class="checkout checkout-form">
      <section class="checkout-addresses" aria-labelledby="shipping-address-title">
        <div class="checkout-addresses__heading">
          <div>
            <h2 id="shipping-address-title">Địa chỉ nhận hàng</h2>
            <p>Chọn nơi bạn muốn nhận đơn hàng.</p>
          </div>
          <button class="address-add" type="button" data-add-address>+ Thêm địa chỉ</button>
        </div>
        <?php if ($addressMessage): ?><p class="address-message" role="status"><?= e($addressMessage) ?></p><?php endif; ?>
        <?php if (!$addresses): ?><p class="address-empty">Bạn chưa lưu địa chỉ nào. Hãy thêm địa chỉ nhận hàng để tiếp tục.</p><?php endif; ?>
        <div class="address-list">
          <?php foreach ($addresses as $index => $savedAddress): ?>
            <?php $isSelectedAddress = (int)$savedAddress['id'] === $selectedAddressId; ?>
            <article class="address-card<?= $isSelectedAddress ? ' is-selected' : '' ?>">
              <label class="address-card__choice">
                <input type="radio" name="shipping_address_id" value="<?= (int)$savedAddress['id'] ?>" <?= $isSelectedAddress ? 'checked' : '' ?> <?= $index === 0 ? 'required' : '' ?>>
                <span class="address-card__details">
                  <span class="address-card__name"><?= e($savedAddress['recipient_name']) ?> <span class="address-card__phone"><?= e($savedAddress['phone']) ?></span></span>
                  <span><?= e(implode(', ', array_filter([
                      $savedAddress['address_line'],
                      $savedAddress['ward'] ?? '',
                      $savedAddress['province'],
                  ]))) ?></span>
                  <span class="address-card__badges">
                    <span class="address-tag"><?= e($savedAddress['label']) ?></span>
                    <?php if ((int)$savedAddress['is_default'] === 1): ?><span class="address-default">Mặc định</span><?php endif; ?>
                  </span>
                </span>
              </label>
              <button
                class="link address-edit"
                type="button"
                data-edit-address
                data-address-id="<?= (int)$savedAddress['id'] ?>"
                data-recipient-name="<?= e($savedAddress['recipient_name']) ?>"
                data-phone="<?= e($savedAddress['phone']) ?>"
                data-address-line="<?= e($savedAddress['address_line']) ?>"
                data-province="<?= e($savedAddress['province']) ?>"
                data-ward="<?= e($savedAddress['ward'] ?? '') ?>"
                data-label="<?= e($savedAddress['label']) ?>"
                data-default="<?= (int)$savedAddress['is_default'] ?>"
              >Chỉnh sửa</button>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
      <h2>Phương thức giao hàng</h2>
      <?php foreach ($shippingOptions as $method => $option): ?>
        <?php $optionFee = checkout_shipping_fee($method, $subtotal); ?>
        <label class="shipping-option">
          <input type="radio" name="shipping_method" value="<?= e($method) ?>" data-shipping-method data-label="<?= e($option['label']) ?>" data-fee="<?= (int)$option['fee'] ?>" data-free-threshold="<?= (int)$option['free_threshold'] ?>" <?= $shippingMethod === $method ? 'checked' : '' ?>>
          <span><strong><?= e($option['label']) ?></strong><small><?= e($option['estimate']) ?></small></span>
          <strong data-shipping-choice-price><?= $optionFee === 0 ? 'Miễn phí' : money($optionFee) ?></strong>
        </label>
      <?php endforeach; ?>
      <h2>Thanh toán</h2>
      <label class="payment-option">
        <input type="radio" name="payment_method" value="COD" <?= $paymentMethod === 'COD' ? 'checked' : '' ?>>
        <span><strong>Thanh toán khi nhận hàng (COD)</strong><small>Thanh toán bằng tiền mặt cho nhân viên giao hàng.</small></span>
      </label>
      <label class="payment-option">
        <input type="radio" name="payment_method" value="BANK" <?= $paymentMethod === 'BANK' ? 'checked' : '' ?>>
        <span><strong>Chuyển khoản ngân hàng</strong><small>Chuyển khoản và ghi mã đơn sau khi cửa hàng xác nhận.</small></span>
      </label>
      <label class="payment-option">
        <input type="radio" name="payment_method" value="EWALLET" <?= $paymentMethod === 'EWALLET' ? 'checked' : '' ?>>
        <span><strong>Ví điện tử</strong><small>Momo, ZaloPay hoặc VNPay — sử dụng mã thanh toán sau khi đặt hàng.</small></span>
      </label>
      <div class="payment-note" id="payment-note">
        <strong>COD</strong><small>Bạn thanh toán trực tiếp khi nhận hàng.</small>
      </div>
      <details class="invoice-details" <?= $invoiceRequested ? 'open' : '' ?>>
        <summary>Thông tin hóa đơn công ty <span>(không bắt buộc)</span></summary>
        <p>Chỉ điền nếu bạn cần cửa hàng xử lý hóa đơn doanh nghiệp. Website chưa tự phát hành hóa đơn điện tử.</p>
        <label class="invoice-toggle">
          <input type="checkbox" name="invoice_requested" value="1" data-invoice-toggle <?= $invoiceRequested ? 'checked' : '' ?>>
          <span>Yêu cầu xuất hóa đơn công ty</span>
        </label>
        <div class="invoice-fields" data-invoice-fields <?= $invoiceRequested ? '' : 'hidden' ?>>
          <div class="checkout-field">
            <label for="invoice-company">Tên công ty</label>
            <input id="invoice-company" name="invoice_company" value="<?= e($invoiceCompany) ?>" maxlength="120" <?= $invoiceRequested ? 'required' : '' ?>>
          </div>
          <div class="checkout-field">
            <label for="invoice-tax-code">Mã số thuế</label>
            <input id="invoice-tax-code" name="invoice_tax_code" value="<?= e($invoiceTaxCode) ?>" inputmode="numeric" placeholder="10 hoặc 13 chữ số" <?= $invoiceRequested ? 'required' : '' ?>>
          </div>
          <div class="checkout-field">
            <label for="invoice-address">Địa chỉ xuất hóa đơn</label>
            <textarea id="invoice-address" name="invoice_address" minlength="10" maxlength="300" <?= $invoiceRequested ? 'required' : '' ?>><?= e($invoiceAddress) ?></textarea>
          </div>
        </div>
      </details>
    </form>
    <aside class="checkout checkout-summary" data-checkout-totals data-subtotal="<?= (int)$subtotal ?>" data-discount="<?= (int)$couponDiscount ?>">
      <h2>Thông tin đơn hàng</h2>
      <div class="coupon-box">
        <label for="coupon-code">Mã voucher</label>
        <div class="coupon-controls">
          <input id="coupon-code" name="coupon_code" form="checkout-form" value="<?= e($couponInput) ?>" placeholder="Nhập mã voucher" autocomplete="off">
          <button class="btn" type="submit" name="checkout_action" value="apply_coupon" form="checkout-form" formnovalidate>Áp dụng</button>
        </div>
        <?php if ($couponMessage): ?><p class="coupon-message coupon-message--<?= e($couponMessageType) ?>" role="status"><?= e($couponMessage) ?></p><?php endif; ?>
        <?php if ($couponCode !== ''): ?>
          <button class="link coupon-remove" type="submit" name="checkout_action" value="remove_coupon" form="checkout-form" formnovalidate>Gỡ voucher <?= e($couponCode) ?></button>
        <?php endif; ?>
      </div>
      <?php foreach ($items as $item): ?>
        <div class="order-summary-row">
          <span><?= e($item['name']) ?> × <?= $item['qty'] ?></span>
          <strong><?= money($item['price'] * $item['qty']) ?></strong>
        </div>
      <?php endforeach; ?>
      <div class="order-summary-row"><span>Tạm tính</span><strong data-subtotal-amount><?= money($subtotal) ?></strong></div>
      <div class="order-summary-row"><span data-shipping-label><?= e($shippingOptions[$shippingMethod]['label']) ?></span><strong data-shipping-fee><?= money($shippingFee) ?></strong></div>
      <div class="order-summary-row"><span>Voucher</span><strong data-voucher-discount>-<?= money($couponDiscount) ?></strong></div>
      <div class="order-summary-total">Tổng cộng: <strong data-order-total><?= money($total) ?></strong></div>
      <button class="btn" type="submit" name="checkout_action" value="place_order" form="checkout-form">Đặt hàng</button>
    </aside>
    <dialog class="address-dialog" id="address-dialog" data-autopen="<?= (!$addresses || $addressModalOpen) ? '1' : '0' ?>" data-address-count="<?= count($addresses) ?>">
      <section class="address-dialog__panel" aria-labelledby="address-dialog-title">
        <header class="address-dialog__header">
          <div>
            <p class="address-dialog__eyebrow">THÔNG TIN GIAO HÀNG</p>
            <h2 id="address-dialog-title"><?= $addressFormId ? 'Chỉnh sửa địa chỉ' : 'Thêm địa chỉ nhận hàng mới' ?></h2>
          </div>
          <button class="address-dialog__close" type="button" aria-label="Đóng" data-close-address-dialog>×</button>
        </header>
        <?php if ($addressModalError): ?><p class="address-dialog__error" role="alert"><?= e($addressModalError) ?></p><?php endif; ?>
        <input type="hidden" name="address_id" value="<?= $addressFormId ?>" form="checkout-form">
        <div class="address-dialog__grid">
          <div class="checkout-field">
            <label for="new-recipient-name">Họ và tên</label>
            <input id="new-recipient-name" name="new_recipient_name" type="text" autocomplete="name" minlength="3" maxlength="80" value="<?= e($newAddressName) ?>" placeholder="Ví dụ: Nguyễn Văn An" form="checkout-form" aria-describedby="new-recipient-name-error" <?= isset($addressFieldErrors['new_recipient_name']) ? 'aria-invalid="true"' : '' ?>>
            <p class="address-field-error" id="new-recipient-name-error" data-address-error aria-live="polite" <?= isset($addressFieldErrors['new_recipient_name']) ? '' : 'hidden' ?>><?= e($addressFieldErrors['new_recipient_name'] ?? '') ?></p>
          </div>
          <div class="checkout-field">
            <label for="new-phone">Số điện thoại</label>
            <input id="new-phone" name="new_phone" type="tel" inputmode="tel" autocomplete="tel" minlength="9" maxlength="20" value="<?= e($newAddressPhone) ?>" placeholder="Ví dụ: 0912345678" form="checkout-form" aria-describedby="new-phone-error" <?= isset($addressFieldErrors['new_phone']) ? 'aria-invalid="true"' : '' ?>>
            <p class="address-field-error" id="new-phone-error" data-address-error aria-live="polite" <?= isset($addressFieldErrors['new_phone']) ? '' : 'hidden' ?>><?= e($addressFieldErrors['new_phone'] ?? '') ?></p>
          </div>
          <div class="checkout-field address-dialog__wide">
            <label for="new-address-line">Địa chỉ chi tiết</label>
            <input id="new-address-line" name="new_address_line" type="text" autocomplete="street-address" minlength="5" maxlength="250" value="<?= e($newAddressLine) ?>" placeholder="Ví dụ: 12 Nguyễn Trãi, tổ 3" form="checkout-form" aria-describedby="new-address-line-error" <?= isset($addressFieldErrors['new_address_line']) ? 'aria-invalid="true"' : '' ?>>
            <p class="address-field-error" id="new-address-line-error" data-address-error aria-live="polite" <?= isset($addressFieldErrors['new_address_line']) ? '' : 'hidden' ?>><?= e($addressFieldErrors['new_address_line'] ?? '') ?></p>
          </div>
          <div class="checkout-field">
            <label for="new-province">Tỉnh / Thành phố</label>
            <select id="new-province" name="new_province" form="checkout-form" aria-describedby="new-province-error" <?= isset($addressFieldErrors['new_province']) ? 'aria-invalid="true"' : '' ?>>
              <option value="" disabled <?= $newAddressProvince === '' ? 'selected' : '' ?>>Chọn tỉnh / thành phố</option>
              <?php foreach ($provinces as $province): ?>
                <option value="<?= e($province) ?>" <?= $newAddressProvince === $province ? 'selected' : '' ?>><?= e($province) ?></option>
              <?php endforeach; ?>
            </select>
            <p class="address-field-error" id="new-province-error" data-address-error aria-live="polite" <?= isset($addressFieldErrors['new_province']) ? '' : 'hidden' ?>><?= e($addressFieldErrors['new_province'] ?? '') ?></p>
          </div>
          <div class="checkout-field">
            <label for="new-ward">Phường / Xã</label>
            <select id="new-ward" name="new_ward" form="checkout-form" aria-describedby="new-ward-error" <?= $newAddressProvince === '' ? 'disabled' : '' ?> <?= isset($addressFieldErrors['new_ward']) ? 'aria-invalid="true"' : '' ?>>
              <option value="" disabled <?= $newAddressWard === '' ? 'selected' : '' ?>>Chọn phường / xã</option>
              <?php foreach ($newAddressWards as $ward): ?>
                <option value="<?= e($ward) ?>" <?= $newAddressWard === $ward ? 'selected' : '' ?>><?= e($ward) ?></option>
              <?php endforeach; ?>
            </select>
            <p class="address-field-error" id="new-ward-error" data-address-error aria-live="polite" <?= isset($addressFieldErrors['new_ward']) ? '' : 'hidden' ?>><?= e($addressFieldErrors['new_ward'] ?? '') ?></p>
          </div>
          <div class="checkout-field">
            <label for="new-address-label">Loại địa chỉ</label>
            <select id="new-address-label" name="new_address_label" form="checkout-form" aria-describedby="new-address-label-error" <?= isset($addressFieldErrors['new_address_label']) ? 'aria-invalid="true"' : '' ?>>
              <?php foreach ($addressLabels as $label): ?>
                <option value="<?= e($label) ?>" <?= $newAddressLabel === $label ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <p class="address-field-error" id="new-address-label-error" data-address-error aria-live="polite" <?= isset($addressFieldErrors['new_address_label']) ? '' : 'hidden' ?>><?= e($addressFieldErrors['new_address_label'] ?? '') ?></p>
          </div>
        </div>
        <label class="address-default-toggle">
          <input type="checkbox" name="new_default" value="1" <?= $newAddressDefault ? 'checked' : '' ?> form="checkout-form">
          <span>Đặt làm địa chỉ mặc định</span>
        </label>
        <footer class="address-dialog__actions">
          <button class="address-cancel" type="button" data-close-address-dialog>Hủy</button>
          <button class="btn" type="submit" name="checkout_action" value="save_address" form="checkout-form" formnovalidate data-address-save>Lưu địa chỉ</button>
        </footer>
      </section>
    </dialog>
  </div>
<?php endif;?>
<script type="application/json" id="vietnam-admin-units"><?= $addressUnitsJson ?></script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
