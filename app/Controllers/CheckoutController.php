<?php

require_once dirname(__DIR__) . '/Models/CheckoutModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class CheckoutController
{
    private CheckoutModel $model;

    public function __construct(PDO $db)
    {
        $this->model = new CheckoutModel($db);
    }

    public function index(): void
    {
        $user = current_user();
        if (!$user) {
            $_SESSION['auth_redirect'] = $_SERVER['REQUEST_URI'] ?? (app_base_url() . 'thanh-toan');
            header('Location: ' . app_base_url() . 'dang-nhap');
            exit;
        }

        $fullCart = is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : [];
        $selectedCart = is_array($_SESSION['cart_selected'] ?? null) ? $_SESSION['cart_selected'] : [];
        $cart = array_intersect_key($fullCart, $selectedCart);
        $done = null;
        $error = '';
        $couponMessage = '';
        $couponMessageType = '';
        $addressMessage = '';
        $addressModalError = '';
        $addressFieldErrors = [];
        $addressModalOpen = false;
        $shippingOptions = checkout_shipping_options();
        $provinces = checkout_vietnam_provinces();
        $addressLabels = ['Nhà riêng', 'Công ty', 'Khác'];
        $userId = (int)$_SESSION['user']['id'];
        $addresses = $this->model->addressesForUser($userId);
        $addressIds = array_map('intval', array_column($addresses, 'id'));
        $selectedAddressId = (int)($_SESSION['selected_address_id'] ?? 0);
        if (!in_array($selectedAddressId, $addressIds, true)) {
            $selectedAddressId = (int)($addresses[0]['id'] ?? 0);
        }

        $paymentMethods = ['COD', 'BANK', 'EWALLET'];
        $shippingMethod = $_SESSION['shipping_method'] ?? 'standard';
        if (!is_string($shippingMethod) || !isset($shippingOptions[$shippingMethod])) {
            $shippingMethod = 'standard';
        }
        $paymentMethod = $_SESSION['payment_method'] ?? 'COD';
        if (!is_string($paymentMethod) || !in_array($paymentMethod, $paymentMethods, true)) {
            $paymentMethod = 'COD';
        }

        $invoiceRequested = false;
        $invoiceCompany = '';
        $invoiceTaxCode = '';
        $invoiceAddress = '';
        $userName = $_SESSION['user']['name'] ?? '';
        $newAddressName = is_string($userName) ? trim($userName) : '';
        $newAddressPhone = '';
        $newAddressLine = '';
        $newAddressProvince = '';
        $newAddressWard = '';
        $newAddressLabel = 'Nhà riêng';
        $newAddressDefault = !$addresses;
        $addressFormId = 0;
        $name = '';
        $phone = '';
        $address = '';
        $couponCode = is_string($_SESSION['coupon_code'] ?? null) ? trim($_SESSION['coupon_code']) : '';
        $couponInput = $couponCode;

        [$items, $subtotal] = $this->model->loadItems($cart);
        $couponResult = $this->model->couponResult($couponCode, $subtotal);
        $couponDiscount = $couponResult['valid'] ? $couponResult['discount'] : 0;
        $shippingFee = checkout_shipping_fee($shippingMethod, $subtotal);
        $total = $subtotal + $shippingFee - $couponDiscount;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $actionInput = $_POST['checkout_action'] ?? 'place_order';
            $checkoutAction = is_string($actionInput) ? $actionInput : '';
            $shippingInput = $_POST['shipping_method'] ?? '';
            $validShippingMethod = is_string($shippingInput) && isset($shippingOptions[$shippingInput]);
            if ($validShippingMethod) {
                $shippingMethod = $shippingInput;
            }
            $paymentInput = $_POST['payment_method'] ?? '';
            if (is_string($paymentInput) && in_array($paymentInput, $paymentMethods, true)) {
                $paymentMethod = $paymentInput;
            }
            $invoiceRequested = ($_POST['invoice_requested'] ?? '') === '1';
            $invoiceCompanyInput = $_POST['invoice_company'] ?? '';
            $invoiceTaxCodeInput = $_POST['invoice_tax_code'] ?? '';
            $invoiceAddressInput = $_POST['invoice_address'] ?? '';
            $invoiceCompany = is_string($invoiceCompanyInput) ? trim($invoiceCompanyInput) : '';
            $invoiceTaxCode = is_string($invoiceTaxCodeInput) ? trim($invoiceTaxCodeInput) : '';
            $invoiceAddress = is_string($invoiceAddressInput)
                ? trim(preg_replace('/\s+/', ' ', $invoiceAddressInput))
                : '';
            $postedCouponInput = $_POST['coupon_code'] ?? '';
            $postedCoupon = is_string($postedCouponInput) ? trim($postedCouponInput) : '';
            $couponInput = $postedCoupon;

            $_SESSION['shipping_method'] = $shippingMethod;
            $_SESSION['payment_method'] = $paymentMethod;
            $postedAddressId = $_POST['shipping_address_id'] ?? '';
            $postedAddressId = is_string($postedAddressId) && ctype_digit($postedAddressId)
                ? (int)$postedAddressId
                : 0;
            if (in_array($postedAddressId, $addressIds, true)) {
                $selectedAddressId = $postedAddressId;
                $_SESSION['selected_address_id'] = $selectedAddressId;
            }

            if ($checkoutAction === 'save_address') {
                $newAddressNameInput = $_POST['new_recipient_name'] ?? '';
                $newAddressPhoneInput = $_POST['new_phone'] ?? '';
                $newAddressLineInput = $_POST['new_address_line'] ?? '';
                $newAddressProvinceInput = $_POST['new_province'] ?? '';
                $newAddressWardInput = $_POST['new_ward'] ?? '';
                $newAddressLabelInput = $_POST['new_address_label'] ?? '';
                $newAddressName = is_string($newAddressNameInput)
                    ? trim(preg_replace('/\s+/', ' ', $newAddressNameInput))
                    : '';
                $newAddressPhone = is_string($newAddressPhoneInput)
                    ? $this->normalizePhone($newAddressPhoneInput)
                    : '';
                $newAddressLine = is_string($newAddressLineInput)
                    ? $this->cleanAddressLine($newAddressLineInput)
                    : '';
                $newAddressProvince = is_string($newAddressProvinceInput) ? trim($newAddressProvinceInput) : '';
                $newAddressWard = is_string($newAddressWardInput) ? trim($newAddressWardInput) : '';
                $newAddressLabel = is_string($newAddressLabelInput) ? $newAddressLabelInput : '';
                $newAddressDefault = ($_POST['new_default'] ?? '') === '1';
                $editAddressInput = $_POST['address_id'] ?? '0';
                $editAddressId = is_string($editAddressInput) && ctype_digit($editAddressInput)
                    ? (int)$editAddressInput
                    : 0;
                $addressFormId = $editAddressId;
                $fullAddress = implode(', ', array_filter([
                    $newAddressLine,
                    $newAddressWard,
                    $newAddressProvince,
                ]));
                $addressLineError = $this->addressLineError($newAddressLine, $newAddressProvince, $provinces);
                $validAddressLine = $addressLineError === '';
                $validProvince = in_array($newAddressProvince, $provinces, true);
                $validWard = in_array($newAddressWard, checkout_vietnam_wards($newAddressProvince), true);
                $phoneError = $this->phoneError($newAddressPhone);
                [$validName, $validPhone, $validAddress] = $this->recipientValidity(
                    $newAddressName,
                    $newAddressPhone,
                    $fullAddress
                );
                $addressModalOpen = true;

                if (
                    !$validName
                    || !$validPhone
                    || !$validAddress
                    || !$validWard
                    || !$validAddressLine
                    || !$validProvince
                    || !in_array($newAddressLabel, $addressLabels, true)
                ) {
                    if (!$validName) {
                        $addressFieldErrors['new_recipient_name'] = $newAddressName === ''
                            ? 'Vui lòng nhập họ và tên người nhận.'
                            : 'Họ tên cần có ít nhất 2 từ và chỉ gồm chữ cái.';
                    }
                    if (!$validPhone) {
                        $addressFieldErrors['new_phone'] = $phoneError;
                    }
                    if (!$validAddress || !$validAddressLine) {
                        $addressFieldErrors['new_address_line'] = $addressLineError !== ''
                            ? $addressLineError
                            : 'Vui lòng nhập địa chỉ rõ ràng hơn.';
                    }
                    if (!$validProvince) {
                        $addressFieldErrors['new_province'] = 'Vui lòng chọn tỉnh / thành phố.';
                    }
                    if (!$validWard) {
                        $addressFieldErrors['new_ward'] = 'Vui lòng chọn phường / xã thuộc tỉnh / thành phố đã chọn.';
                    }
                    if (!in_array($newAddressLabel, $addressLabels, true)) {
                        $addressFieldErrors['new_address_label'] = 'Vui lòng chọn loại địa chỉ hợp lệ.';
                    }
                } else {
                    try {
                        $makeDefault = $newAddressDefault || !$addresses;
                        $selectedAddressId = $this->model->saveAddress(
                            $userId,
                            $editAddressId,
                            [
                                'name' => $newAddressName,
                                'phone' => $newAddressPhone,
                                'address_line' => $newAddressLine,
                                'province' => $newAddressProvince,
                                'ward' => $newAddressWard,
                                'label' => $newAddressLabel,
                            ],
                            $makeDefault
                        );
                        $_SESSION['selected_address_id'] = $selectedAddressId;
                        $addressMessage = 'Đã lưu địa chỉ nhận hàng.';
                        $addressModalOpen = false;
                        $newAddressDefault = $makeDefault;
                        $addresses = $this->model->addressesForUser($userId);
                        $addressIds = array_map('intval', array_column($addresses, 'id'));
                    } catch (Throwable $exception) {
                        error_log('Checkout address save failed: ' . $exception->getMessage());
                        $addressModalError = 'Không thể lưu địa chỉ. Vui lòng thử lại.';
                    }
                }
            } elseif ($checkoutAction === 'apply_coupon') {
                $candidate = $this->model->couponResult($postedCoupon, $subtotal);
                if ($candidate['valid']) {
                    $couponCode = $candidate['code'];
                    $_SESSION['coupon_code'] = $couponCode;
                    $couponResult = $candidate;
                    $couponInput = $couponCode;
                    $couponMessage = $candidate['message'];
                    $couponMessageType = 'success';
                } else {
                    $couponMessage = $candidate['message'] ?: 'Vui lòng nhập mã voucher.';
                    $couponMessageType = 'error';
                }
            } elseif ($checkoutAction === 'remove_coupon') {
                unset($_SESSION['coupon_code']);
                $couponCode = '';
                $couponInput = '';
                $couponResult = $this->model->couponResult('', $subtotal);
                $couponMessage = 'Đã gỡ mã voucher.';
                $couponMessageType = 'success';
            } elseif ($checkoutAction === 'place_order') {
                $selectedAddress = $this->model->findAddressForUser($selectedAddressId, $userId);
                $selectedAddressWardValid = false;
                $selectedAddressLineError = '';
                if ($selectedAddress) {
                    $name = (string)$selectedAddress['recipient_name'];
                    $phone = $this->normalizePhone((string)$selectedAddress['phone']);
                    $selectedAddressWard = (string)($selectedAddress['ward'] ?? '');
                    $selectedAddressProvince = (string)$selectedAddress['province'];
                    $selectedAddressLine = $this->cleanAddressLine((string)$selectedAddress['address_line']);
                    $selectedAddressWardValid = in_array(
                        $selectedAddressWard,
                        checkout_vietnam_wards($selectedAddressProvince),
                        true
                    );
                    $selectedAddressLineError = $this->addressLineError(
                        $selectedAddressLine,
                        $selectedAddressProvince,
                        $provinces
                    );
                    $address = implode(', ', array_filter([
                        $selectedAddressLine,
                        $selectedAddressWard,
                        $selectedAddressProvince,
                    ]));
                }

                $couponResult = $this->model->couponResult($couponCode, $subtotal);
                $couponDiscount = $couponResult['valid'] ? $couponResult['discount'] : 0;
                $couponMismatch = strtoupper($postedCoupon) !== $couponCode;
                [$validName, $validPhone, $validAddress] = $this->recipientValidity($name, $phone, $address);
                $validInvoice = !$invoiceRequested || (
                    $invoiceCompany !== ''
                    && preg_match('/\A\d{10}(?:-?\d{3})?\z/', $invoiceTaxCode) === 1
                    && preg_match('/\A.{10,300}\z/us', $invoiceAddress) === 1
                );

                if (!$items) {
                    $error = 'Chưa có sản phẩm nào được chọn để đặt hàng.';
                } elseif (!$validShippingMethod) {
                    $error = 'Vui lòng chọn phương thức giao hàng hợp lệ.';
                } elseif (!$selectedAddress) {
                    $error = 'Vui lòng thêm hoặc chọn địa chỉ nhận hàng.';
                } elseif (!$selectedAddressWardValid) {
                    $error = 'Địa chỉ nhận hàng cần được cập nhật phường / xã trước khi đặt hàng. Hãy chỉnh sửa địa chỉ đã lưu.';
                } elseif ($couponMismatch) {
                    $error = 'Bạn vừa đổi mã voucher. Hãy bấm Áp dụng hoặc Gỡ mã trước khi đặt hàng.';
                } elseif ($couponCode !== '' && !$couponResult['valid']) {
                    $error = $couponResult['message'];
                } elseif (!$validName) {
                    $error = 'Vui lòng nhập họ tên hợp lệ gồm ít nhất hai từ, chỉ dùng chữ cái và dấu nối hoặc dấu nháy nếu cần.';
                } elseif (!$validPhone) {
                    $error = $this->phoneError($phone);
                } elseif ($selectedAddressLineError !== '') {
                    $error = $selectedAddressLineError;
                } elseif (!$validAddress) {
                    $error = 'Vui lòng nhập địa chỉ chi tiết (ít nhất 15 ký tự và 3 thành phần thông tin trở lên).';
                } elseif (!in_array($paymentMethod, $paymentMethods, true)) {
                    $error = 'Vui lòng chọn phương thức thanh toán hợp lệ.';
                } elseif (!$validInvoice) {
                    $error = 'Vui lòng nhập tên công ty, mã số thuế hợp lệ và địa chỉ xuất hóa đơn.';
                } else {
                    $shippingFee = checkout_shipping_fee($shippingMethod, $subtotal);
                    $total = $subtotal + $shippingFee - $couponDiscount;
                    $paymentStatus = $paymentMethod === 'COD' ? 'Chờ thanh toán' : 'Chờ xác nhận';

                    try {
                        $orderId = $this->model->createOrder([
                            'user_id' => $_SESSION['user']['id'],
                            'total' => $total,
                            'address' => $address,
                            'customer_name' => $name,
                            'phone' => $phone,
                            'payment_method' => $paymentMethod,
                            'payment_status' => $paymentStatus,
                            'subtotal' => $subtotal,
                            'shipping_method' => $shippingMethod,
                            'shipping_fee' => $shippingFee,
                            'coupon_code' => $couponCode !== '' ? $couponCode : null,
                            'discount' => $couponDiscount,
                            'invoice_requested' => $invoiceRequested ? 1 : 0,
                            'invoice_company' => $invoiceRequested ? $invoiceCompany : null,
                            'invoice_tax_code' => $invoiceRequested ? $invoiceTaxCode : null,
                            'invoice_address' => $invoiceRequested ? $invoiceAddress : null,
                        ], $items);
                        foreach ($items as $item) {
                            unset($_SESSION['cart'][$item['id']], $_SESSION['cart_selected'][$item['id']]);
                        }
                        unset($_SESSION['coupon_code']);
                        $done = $orderId;
                        $doneOrder = $this->model->orderSummary($done);
                    } catch (Throwable $exception) {
                        error_log('Checkout order creation failed: ' . $exception->getMessage());
                        $error = 'Không thể tạo đơn hàng. Vui lòng thử lại.';
                    }
                }
            } else {
                $error = 'Thao tác thanh toán không hợp lệ.';
            }

            $couponDiscount = $couponResult['valid'] ? $couponResult['discount'] : 0;
            $shippingFee = checkout_shipping_fee($shippingMethod, $subtotal);
            $total = $subtotal + $shippingFee - $couponDiscount;
        }

        if ($couponCode !== '' && !$couponResult['valid'] && $couponMessage === '') {
            $couponMessage = $couponResult['message'];
            $couponMessageType = 'error';
        }

        [$items, $subtotal] = $this->model->loadItems($cart);
        $couponDiscount = $couponResult['valid'] ? $couponResult['discount'] : 0;
        $shippingFee = checkout_shipping_fee($shippingMethod, $subtotal);
        $total = $subtotal + $shippingFee - $couponDiscount;
        $selectedAddress = null;
        foreach ($addresses as $savedAddress) {
            if ((int)$savedAddress['id'] === $selectedAddressId) {
                $selectedAddress = $savedAddress;
                break;
            }
        }
        $newAddressWards = checkout_vietnam_wards($newAddressProvince);
        $addressUnitsJson = json_encode(
            checkout_vietnam_address_units(),
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        if ($addressUnitsJson === false) {
            throw new RuntimeException('Không thể tải dữ liệu tỉnh, phường để hiển thị trang thanh toán.');
        }
        $title = 'Đặt hàng';

        require dirname(__DIR__) . '/Views/pages/checkout.php';
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[\s().-]+/', '', trim($phone));
        if (preg_match('/\A\+84\d{9}\z/', $phone) === 1) {
            return '0' . substr($phone, 3);
        }
        if (preg_match('/\A84\d{9}\z/', $phone) === 1) {
            return '0' . substr($phone, 2);
        }

        return $phone;
    }

    private function phoneError(string $phone): string
    {
        if ($phone === '') {
            return 'Vui lòng nhập số điện thoại người nhận.';
        }
        if (preg_match('/\A\d+\z/', $phone) !== 1) {
            return 'Số điện thoại chỉ được chứa chữ số hoặc dấu phân cách thông dụng.';
        }
        if (strlen($phone) !== 10 || preg_match('/\A0[35789]\d{8}\z/', $phone) !== 1) {
            return 'Số điện thoại di động Việt Nam cần có 10 số và đầu số 03, 05, 07, 08 hoặc 09.';
        }
        if (preg_match('/(\d)\1{5,}/', $phone) === 1) {
            return 'Số điện thoại không được có cùng một chữ số lặp từ 6 lần liên tiếp.';
        }

        $lastEight = substr($phone, -8);
        for ($start = 0; $start <= 2; $start++) {
            $ascending = true;
            $descending = true;
            for ($offset = 1; $offset < 6; $offset++) {
                $previous = (int)$lastEight[$start + $offset - 1];
                $current = (int)$lastEight[$start + $offset];
                if ($current !== $previous + 1) {
                    $ascending = false;
                }
                if ($current !== $previous - 1) {
                    $descending = false;
                }
            }
            if ($ascending || $descending) {
                return 'Số điện thoại không được chứa 6 chữ số tăng hoặc giảm liên tiếp.';
            }
        }

        return '';
    }

    private function recipientValidity(string $name, string $phone, string $address): array
    {
        $validName = preg_match('/\A(?=.*\s)[\p{L}]+(?:[ \'\x{2019}-][\p{L}]+)*\z/u', $name) === 1
            && preg_match('/\A.{3,80}\z/us', $name) === 1;
        $validPhone = $this->phoneError($phone) === '';
        $addressWordCount = preg_match_all('/[\p{L}\p{N}]+/u', $address);
        $validAddress = preg_match('/\A.{15,300}\z/us', $address) === 1
            && $addressWordCount !== false
            && $addressWordCount >= 3;

        return [$validName, $validPhone, $validAddress];
    }

    private function cleanAddressLine(string $addressLine): string
    {
        $addressLine = trim(preg_replace('/\s+/', ' ', $addressLine));
        $addressLine = preg_replace('/\s*,\s*/', ', ', $addressLine);
        $addressLine = preg_replace('/(?:,\s*){2,}/', ', ', $addressLine);

        return trim($addressLine, " \t\n\r\0\x0B,");
    }

    private function expandAddressAbbreviations(string $text): string
    {
        $normalized = normalize_vietnamese_text($text);
        $abbreviations = [
            'tp' => 'thanh pho',
            'hcm' => 'ho chi minh',
            'sg' => 'ho chi minh',
            'hn' => 'ha noi',
            'q' => 'quan',
            'p' => 'phuong',
        ];
        foreach ($abbreviations as $short => $full) {
            $normalized = preg_replace('/\b' . $short . '\b/', $full, $normalized);
        }

        return trim(preg_replace('/\s+/', ' ', $normalized));
    }

    private function addressDetailWordCount(string $addressLine, array $provinces): int
    {
        $normalized = $this->expandAddressAbbreviations($addressLine);
        foreach ($provinces as $province) {
            $provinceKey = preg_replace(
                '/^(?:thanh pho|tinh)\s+/',
                '',
                $this->expandAddressAbbreviations($province)
            );
            if ($provinceKey !== '') {
                $normalized = preg_replace('/\b' . preg_quote($provinceKey, '/') . '\b/', ' ', $normalized);
            }
        }
        $normalized = preg_replace(
            '/\b(?:tinh|thanh|pho|quan|huyen|phuong|xa|duong|hem|ngo|ap|thon|to|khu|so|sai|gon)\b/',
            ' ',
            $normalized
        );
        $normalized = preg_replace('/\b\d+\b/', ' ', $normalized);
        $words = preg_split('/\s+/', trim($normalized), -1, PREG_SPLIT_NO_EMPTY);

        return count($words);
    }

    private function conflictingAddressProvince(
        string $addressLine,
        string $selectedProvince,
        array $provinces
    ): string {
        $normalizedLine = ' ' . $this->expandAddressAbbreviations($addressLine) . ' ';
        foreach ($provinces as $province) {
            if ($province === $selectedProvince) {
                continue;
            }
            $provinceKey = preg_replace(
                '/^(?:thanh pho|tinh)\s+/',
                '',
                $this->expandAddressAbbreviations($province)
            );
            if ($provinceKey !== '' && strpos($normalizedLine, ' ' . $provinceKey . ' ') !== false) {
                return $province;
            }
            if ($province === 'Thành phố Hồ Chí Minh') {
                foreach (['sai gon', 'saigon'] as $alias) {
                    if (strpos($normalizedLine, ' ' . $alias . ' ') !== false) {
                        return $province;
                    }
                }
            }
        }

        return '';
    }

    private function addressLineError(string $addressLine, string $selectedProvince, array $provinces): string
    {
        if ($addressLine === '') {
            return 'Vui lòng nhập địa chỉ chi tiết.';
        }

        $length = mb_strlen($addressLine, 'UTF-8');
        if ($length < 5) {
            return 'Địa chỉ cần có ít nhất 5 ký tự.';
        }
        if ($length > 250) {
            return 'Địa chỉ chi tiết không được dài quá 250 ký tự.';
        }
        if (preg_match('/(\p{L})\1{5,}/iu', $addressLine) === 1) {
            return 'Địa chỉ không được lặp cùng một chữ cái từ 6 lần liên tiếp.';
        }
        if (preg_match('/\p{L}/u', $addressLine) !== 1 || preg_match('/\p{N}/u', $addressLine) !== 1) {
            return 'Địa chỉ cần có cả chữ và số, ví dụ số nhà và tên đường.';
        }
        if ($this->conflictingAddressProvince($addressLine, $selectedProvince, $provinces) !== '') {
            return 'Địa chỉ chi tiết có tỉnh / thành phố không khớp lựa chọn ở trên.';
        }

        $wordCount = preg_match_all('/[\p{L}\p{N}]+/u', $addressLine);
        if (
            $wordCount === false
            || $wordCount < 2
            || $this->addressDetailWordCount($addressLine, $provinces) < 2
        ) {
            return 'Nhập số nhà, tên đường và khu vực để giao hàng chính xác hơn.';
        }

        return '';
    }
}
