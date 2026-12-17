<?php

require_once dirname(__DIR__) . '/Models/AdminModel.php';
require_once dirname(__DIR__) . '/Models/ProductImageModel.php';
require_once dirname(__DIR__, 2) . '/config.php';

final class AdminController
{
    private array $orderStatuses = ['Mới', 'Đang xử lý', 'Đang giao', 'Hoàn thành', 'Đã hủy'];
    private array $paymentStatuses = ['Chờ thanh toán', 'Chờ xác nhận', 'Đã thanh toán', 'Hoàn tiền'];
    private array $userRoles = [
        'customer' => 'Khách hàng',
        'staff' => 'Nhân viên',
        'seller' => 'Nhà bán',
        'admin' => 'Quản trị viên',
    ];

    public function index(): void
    {
        $currentUser = require_admin_access(false);
        $isFullAdmin = ($currentUser['role'] ?? 'customer') === 'admin';

        $model = new AdminModel($GLOBALS['db']);
        $msg = '';
        $error = '';
        $edit = null;
        $editCategory = null;
        $action = $_POST['action'] ?? $_GET['action'] ?? '';
        $orderStatuses = $this->orderStatuses;
        $paymentStatuses = $this->paymentStatuses;
        $userRoles = $this->userRoles;
        $categories = $GLOBALS['CATS'];
        $vietnamTimezone = new DateTimeZone('Asia/Ho_Chi_Minh');
        $saleMinDate = (new DateTimeImmutable('now', $vietnamTimezone))->format('Y-m-d\TH:i');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            try {
                if ($action === 'delete' && $id > 0) {
                    $model->deleteProduct($id);
                    $msg = "Đã xóa sản phẩm #$id.";
                } elseif (in_array($action, ['create_cat', 'update_cat'], true)) {
                    $catName = trim(preg_replace('/\s+/', ' ', (string)($_POST['cat_name'] ?? '')));
                    $catSlugInput = trim((string)($_POST['cat_slug'] ?? ''));
                    $catSlug = slugify_text($catSlugInput !== '' ? $catSlugInput : $catName);
                    $catIcon = trim((string)($_POST['cat_icon'] ?? '📦')) ?: '📦';
                    $catSort = filter_var($_POST['cat_sort'] ?? '0', FILTER_VALIDATE_INT);

                    if ($catName === '' || mb_strlen($catName, 'UTF-8') > 120 || $catSort === false || ($action === 'update_cat' && $id <= 0)) {
                        $error = 'Vui lòng nhập tên danh mục hợp lệ.';
                    } elseif ($action === 'create_cat') {
                        $model->createCategory($catName, $catSlug, $catIcon, $catSort);
                        $msg = "Đã thêm danh mục \"$catName\".";
                    } else {
                        $model->updateCategory($id, $catName, $catSlug, $catIcon, $catSort);
                        $msg = "Đã cập nhật danh mục #$id.";
                    }
                    [$GLOBALS['CATS'], $GLOBALS['CAT_SLUGS'], $GLOBALS['CAT_BY_SLUG']] = bootstrap_store_metadata($GLOBALS['db'], $GLOBALS['DEFAULT_CATS']);
                    $categories = $GLOBALS['CATS'];
                } elseif ($action === 'delete_cat' && $id > 0) {
                    if ($model->deleteCategory($id)) {
                        $msg = "Đã xóa danh mục #$id.";
                        [$GLOBALS['CATS'], $GLOBALS['CAT_SLUGS'], $GLOBALS['CAT_BY_SLUG']] = bootstrap_store_metadata($GLOBALS['db'], $GLOBALS['DEFAULT_CATS']);
                        $categories = $GLOBALS['CATS'];
                    } else {
                        $error = 'Không thể xóa danh mục đang có sản phẩm hoặc không tồn tại.';
                    }
                } elseif ($action === 'create_coupon') {
                    $codeInput = $_POST['code'] ?? '';
                    $code = is_string($codeInput) ? strtoupper(trim($codeInput)) : '';
                    $discountType = $_POST['discount_type'] ?? '';
                    $discountValueInput = $_POST['discount_value'] ?? null;
                    $discountValue = is_string($discountValueInput)
                        ? filter_var($discountValueInput, FILTER_VALIDATE_INT)
                        : false;
                    $minSubtotalInput = $_POST['min_subtotal'] ?? '0';
                    $minSubtotal = is_string($minSubtotalInput)
                        ? filter_var($minSubtotalInput, FILTER_VALIDATE_INT)
                        : false;
                    $maxDiscountInput = $_POST['max_discount'] ?? '';
                    $maxDiscount = $maxDiscountInput === ''
                        ? null
                        : (is_string($maxDiscountInput)
                            ? filter_var($maxDiscountInput, FILTER_VALIDATE_INT)
                            : false);
                    $startsAt = $this->couponDateTime($_POST['starts_at'] ?? '');
                    $expiresAt = $this->couponDateTime($_POST['expires_at'] ?? '');
                    if (!preg_match('/\A[A-Z0-9][A-Z0-9_-]{2,31}\z/', $code)
                        || !in_array($discountType, ['percent', 'fixed'], true)
                        || $discountValue === false || $discountValue < 1
                        || ($discountType === 'percent' && $discountValue > 100)
                        || $minSubtotal === false || $minSubtotal < 0
                        || ($maxDiscount !== null && ($maxDiscount === false || $maxDiscount < 1))
                        || ($discountType === 'fixed' && $maxDiscount !== null)
                        || $startsAt === false || $expiresAt === false
                        || ($startsAt !== null && $expiresAt !== null && $startsAt >= $expiresAt)) {
                        $error = 'Vui lòng nhập thông tin voucher hợp lệ.';
                    } else {
                        $model->createCoupon([
                            'code' => $code,
                            'discount_type' => $discountType,
                            'discount_value' => $discountValue,
                            'min_subtotal' => $minSubtotal,
                            'max_discount' => $maxDiscount,
                            'starts_at' => $startsAt,
                            'expires_at' => $expiresAt,
                        ]);
                        $msg = "Đã tạo voucher $code.";
                    }
                } elseif ($action === 'toggle_coupon' && $id > 0) {
                    $model->toggleCoupon($id);
                    $msg = "Đã cập nhật trạng thái voucher #$id.";
                } elseif ($action === 'delete_coupon' && $id > 0) {
                    $model->deleteCoupon($id);
                    $msg = "Đã xóa voucher #$id.";
                } elseif ($action === 'update_order' && $id > 0) {
                    $status = $_POST['status'] ?? '';
                    $paymentStatus = $_POST['payment_status'] ?? 'Chờ thanh toán';
                    if (!in_array($status, $orderStatuses, true) || !in_array($paymentStatus, $paymentStatuses, true)) {
                        $error = 'Trạng thái đơn hàng hoặc thanh toán không hợp lệ.';
                    } else {
                        $model->updateOrder($id, $status, $paymentStatus);
                        $msg = "Đã cập nhật đơn hàng #$id.";
                    }
                } elseif (in_array($action, ['create_user', 'update_user', 'delete_user', 'approve_staff', 'reject_staff'], true)) {
                    if (!$isFullAdmin) {
                        $error = 'Chỉ Quản trị viên (Admin) mới có quyền quản lý tài khoản và phân quyền.';
                    } elseif ($action === 'approve_staff' && $id > 0) {
                        $model->approveStaffApplication($id);
                        $categoryIds = array_map('intval', is_array($_POST['staff_category_ids'] ?? null) ? $_POST['staff_category_ids'] : []);
                        $productIds = array_map('intval', is_array($_POST['staff_product_ids'] ?? null) ? $_POST['staff_product_ids'] : []);
                        $model->assignStaffPermissions($id, $categoryIds, $productIds);
                        $msg = "Đã duyệt tài khoản nhân viên #$id.";
                    } elseif ($action === 'reject_staff' && $id > 0) {
                        $model->rejectStaffApplication($id);
                        $msg = "Đã từ chối đơn đăng ký nhân viên #$id.";
                    } elseif ($action === 'create_user') {
                        $name = trim(preg_replace('/\s+/', ' ', (string)($_POST['user_name'] ?? '')));
                        $email = trim((string)($_POST['user_email'] ?? ''));
                        $password = (string)($_POST['user_password'] ?? '');
                        $role = (string)($_POST['user_role'] ?? 'customer');
                        if (mb_strlen($name, 'UTF-8') < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)
                            || strlen($password) < 6 || !isset($userRoles[$role])) {
                            $error = 'Vui lòng nhập họ tên, email hợp lệ, mật khẩu từ 6 ký tự và vai trò hợp lệ.';
                        } else {
                            $userId = $model->createUserByAdmin($name, $email, password_hash($password, PASSWORD_DEFAULT), $role);
                            if (in_array($role, ['staff', 'seller'], true)) {
                                $categoryIds = array_map('intval', is_array($_POST['staff_category_ids'] ?? null) ? $_POST['staff_category_ids'] : []);
                                $productIds = array_map('intval', is_array($_POST['staff_product_ids'] ?? null) ? $_POST['staff_product_ids'] : []);
                                $model->assignStaffPermissions($userId, $categoryIds, $productIds);
                            }
                            $msg = "Đã tạo tài khoản $email với vai trò {$userRoles[$role]}.";
                        }
                    } elseif ($action === 'update_user' && $id > 0) {
                        $role = (string)($_POST['user_role'] ?? '');
                        $status = ($_POST['user_status'] ?? '1') === '1' ? 1 : 0;
                        $targetUser = $model->findUser($id);
                        if (!$targetUser || !isset($userRoles[$role])) {
                            $error = 'Thông tin tài khoản hoặc vai trò không hợp lệ.';
                        } elseif ($id === (int)$currentUser['id'] && ($role !== 'admin' || $status !== 1)) {
                            $error = 'Không thể tự hạ quyền hoặc tự khóa tài khoản đang đăng nhập.';
                        } elseif ($targetUser['role'] === 'admin' && (int)$targetUser['status'] === 1
                            && ($role !== 'admin' || $status !== 1) && $model->activeAdminCount() <= 1) {
                            $error = 'Phải giữ lại ít nhất một tài khoản Quản trị viên đang hoạt động.';
                        } else {
                            $model->updateUserRoleAndStatus($id, $role, $status);
                            if (in_array($role, ['staff', 'seller'], true)) {
                                $categoryIds = array_map('intval', is_array($_POST['staff_category_ids'] ?? null) ? $_POST['staff_category_ids'] : []);
                                $productIds = array_map('intval', is_array($_POST['staff_product_ids'] ?? null) ? $_POST['staff_product_ids'] : []);
                                $model->assignStaffPermissions($id, $categoryIds, $productIds);
                            }
                            $msg = "Đã cập nhật phân quyền cho tài khoản #$id.";
                        }
                    } elseif ($action === 'delete_user' && $id > 0) {
                        $targetUser = $model->findUser($id);
                        if (!$targetUser) {
                            $error = 'Không tìm thấy tài khoản.';
                        } elseif ($id === (int)$currentUser['id']) {
                            $error = 'Không thể tự xóa tài khoản đang đăng nhập.';
                        } elseif ($targetUser['role'] === 'admin' && (int)$targetUser['status'] === 1
                            && $model->activeAdminCount() <= 1) {
                            $error = 'Không thể xóa tài khoản Quản trị viên duy nhất.';
                        } elseif (!$model->deleteUser($id)) {
                            $error = 'Không thể xóa tài khoản đã có đơn hàng (hãy khóa tài khoản thay thế).';
                        } else {
                            $msg = "Đã xóa tài khoản #$id.";
                        }
                    }
                } elseif (in_array($action, ['create', 'update'], true)) {
                    $saleEndsAt = $this->couponDateTime($_POST['sale_ends_at'] ?? '');
                    $product = [
                        'name' => trim((string)($_POST['name'] ?? '')),
                        'category' => trim((string)($_POST['category'] ?? '')),
                        'shop_name' => trim((string)($_POST['shop_name'] ?? 'EzyBuy')),
                        'price' => filter_var($_POST['price'] ?? null, FILTER_VALIDATE_INT),
                        'old_price' => filter_var($_POST['old_price'] ?? '0', FILTER_VALIDATE_INT),
                        'icon' => trim((string)($_POST['icon'] ?? '📦')) ?: '📦',
                        'description' => trim((string)($_POST['description'] ?? '')),
                        'rating' => filter_var($_POST['rating'] ?? '0', FILTER_VALIDATE_FLOAT),
                        'sold' => filter_var($_POST['sold'] ?? '0', FILTER_VALIDATE_INT),
                    ];
                    if ($saleEndsAt !== false && $product['old_price'] !== false && $product['price'] !== false
                        && $product['old_price'] <= $product['price']) {
                        $saleEndsAt = null;
                    }
                    $saleNow = (new DateTimeImmutable('now', $vietnamTimezone))->format('Y-m-d H:i:s');
                    if ($product['name'] === ''
                        || $product['shop_name'] === ''
                        || mb_strlen($product['shop_name'], 'UTF-8') > 120
                        || !in_array($product['category'], array_keys($categories), true)
                        || $product['price'] === false || $product['price'] <= 0
                        || $product['old_price'] === false || $product['old_price'] < 0
                        || $saleEndsAt === false
                        || ($saleEndsAt !== null && $saleEndsAt <= $saleNow)
                        || $product['rating'] === false || $product['rating'] < 0 || $product['rating'] > 5
                        || $product['sold'] === false || $product['sold'] < 0
                        || ($action === 'update' && $id <= 0)) {
                        $error = 'Vui lòng nhập thông tin sản phẩm hợp lệ.';
                    } else {
                        $product['sale_ends_at'] = $saleEndsAt;
                    }
                    if ($error === '' && $action === 'create') {
                        $productId = $model->createProduct($product);
                        $this->saveProductImages($productId);
                        $msg = 'Đã thêm sản phẩm mới.';
                    } elseif ($error === '' && $action === 'update') {
                        $model->updateProduct($id, $product);
                        $this->saveProductImages($id);
                        $msg = "Đã cập nhật sản phẩm #$id.";
                    }
                } else {
                    $error = 'Thao tác không hợp lệ.';
                }
            } catch (PDOException $exception) {
                $driverCode = $exception->errorInfo[1] ?? null;
                if ($driverCode === 1062 || $exception->getCode() === '23000') {
                    $error = 'Dữ liệu bị trùng (email, mã voucher hoặc tên/slug danh mục đã tồn tại).';
                } else {
                    error_log('Admin action failed: ' . $exception->getMessage());
                    $error = 'Không thể lưu thay đổi. Vui lòng thử lại.';
                }
            } catch (Throwable $exception) {
                error_log('Admin action error: ' . $exception->getMessage());
                $error = 'Có lỗi xảy ra khi xử lý yêu cầu.';
            }
        }

        if (($_GET['action'] ?? '') === 'edit') {
            $edit = $model->findProduct((int)($_GET['id'] ?? 0));
        } elseif (($_GET['action'] ?? '') === 'edit_cat') {
            $editCategory = $model->findCategory((int)($_GET['id'] ?? 0));
        }

        $title = 'Trung tâm quản trị';
        $adminMode = true;
        require dirname(__DIR__, 2) . '/header.php';
        $products = $model->products();
        $categoryList = $model->categoriesWithCounts();
        $orders = $model->recentOrders();
        $orderItems = $model->orderItemsForOrders($orders);
        $coupons = $model->coupons();
        $users = $isFullAdmin ? $model->usersWithStats() : [];
        $customerProfiles = $isFullAdmin ? $model->customerProfiles() : [];
        $staffCategoryPermissions = [];
        $staffProductPermissions = [];
        if ($isFullAdmin) {
            foreach ($users as $permissionUser) {
                $permissionUserId = (int)$permissionUser['id'];
                $staffCategoryPermissions[$permissionUserId] = $model->staffCategoryIds($permissionUserId);
                $staffProductPermissions[$permissionUserId] = $model->staffProductIds($permissionUserId);
            }
        }
        $profileIds = array_map(static fn(array $profile): int => (int)$profile['id'], $customerProfiles);
        $profileAddresses = $isFullAdmin ? $model->addressesForProfiles($profileIds) : [];
        $sellerApplications = $isFullAdmin ? $model->profileApplications() : [];
        $utcTimezone = new DateTimeZone('UTC');
        $vietnamTimezone = new DateTimeZone('Asia/Ho_Chi_Minh');
        $stats = $model->statistics();
        $statusBreakdown = $model->ordersByStatus();
        $topProducts = $model->topProducts(5);
        $cats = array_keys($categories);

        require dirname(__DIR__) . '/Views/pages/admin.php';
        require dirname(__DIR__, 2) . '/footer.php';
    }

    private function saveProductImages(int $productId): void
    {
        $paths = [];
        $dir = dirname(__DIR__, 2) . '/assets/img';
        if (!is_dir($dir)) @mkdir($dir, 0777, true);
        for ($slot = 1; $slot <= 4; $slot++) {
            $field = "product_image_$slot";
            if (!isset($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
            $tmp = $_FILES[$field]['tmp_name'] ?? '';
            if (!is_string($tmp) || $tmp === '') continue;
            $data = file_get_contents($tmp);
            if ($data === false || strlen($data) >= 8e6 || !@getimagesizefromstring($data)) continue;
            $path = "assets/img/{$productId}_{$slot}.jpg";
            $saved = false;
            if (function_exists('imagecreatefromstring') && ($image = @imagecreatefromstring($data))) {
                if (imagesx($image) > 640) $image = imagescale($image, 640);
                $background = imagecreatetruecolor(imagesx($image), imagesy($image));
                imagefill($background, 0, 0, 0xFFFFFF);
                imagecopy($background, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
                $saved = (bool)imagejpeg($background, dirname(__DIR__, 2) . "/$path", 82);
            } else {
                $saved = (bool)file_put_contents(dirname(__DIR__, 2) . "/$path", $data);
            }
            if ($saved) $paths[$slot] = $path;
        }
        if ($paths) {
            $imageModel = new ProductImageModel($GLOBALS['db']);
            $imageModel->saveGallery($productId, $paths);
            if (!empty($paths[1])) $imageModel->updateProductImage($paths[1], $productId);
        }
    }

    private function couponDateTime($value)
    {
        if ($value === '') {
            return null;
        }
        if (!is_string($value)) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d\TH:i',
            $value,
            new DateTimeZone('Asia/Ho_Chi_Minh')
        );
        $dateErrors = DateTimeImmutable::getLastErrors();
        if ($date === false
            || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count']))) {
            return false;
        }

        return $date->format('Y-m-d H:i:s');
    }
}
