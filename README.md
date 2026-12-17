# EzyBuy — Website thương mại điện tử (PHP + MySQL, mô hình MVC)

## Cài đặt CSDL (XAMPP / MySQL)

1. Khởi động **Apache** và **MySQL** trong XAMPP Control Panel.
2. Mở phpMyAdmin (`http://localhost/phpmyadmin`), import file **`database/ezybuy.sql`** để tạo CSDL `ezybuy` cùng đầy đủ **cấu trúc bảng + dữ liệu mẫu** (21 danh mục, 203 sản phẩm, tài khoản phân quyền, voucher và đơn hàng mẫu).
   - *(Nếu chỉ muốn tạo bảng rỗng để tự nhập dữ liệu hoặc migrate từ SQLite cũ, dùng `database/schema.sql` rồi chạy `php database/migrate_sqlite.php`.)*
3. Cấu hình kết nối mặc định trong `app/Models/Database.php`: `127.0.0.1`, CSDL `ezybuy`, tài khoản `root`, mật khẩu rỗng (có thể đổi qua biến môi trường `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`).

## Chạy website & URL thân thiện

- **Qua XAMPP Apache (khuyến nghị):** truy cập `http://localhost/DUANEZYBUY2/` (đảm bảo `mod_rewrite` và `AllowOverride All` đã bật để `.htaccess` viết lại URL thân thiện: `/trang-chu`, `/tat-ca-san-pham`, `/danh-muc/<slug>`, `/san-pham/<id>-<slug>`, `/gio-hang`, `/thanh-toan`, `/dang-nhap`, `/dang-ky`, `/tai-khoan`, `/quan-tri`, `/quan-tri/anh`).
- **Qua PHP built-in server (test nhanh):** chạy `php -S localhost:8000 router.php` trong thư mục dự án và truy cập `http://localhost:8000`.

## Tài khoản mẫu (Phân quyền RBAC)

- **Quản trị viên (`admin`):** `admintoicao@ezybuy.vn` / `admintoicao@123` — toàn quyền quản trị sản phẩm, danh mục, voucher, đơn hàng, thống kê, ảnh sản phẩm và **quản lý tài khoản / phân quyền**.
- Không có tài khoản nhân viên seed mặc định. Nhân viên nội bộ có thể được admin tạo trong khu quản trị.
- **Khách hàng (`customer`):** `khach@ezybuy.vn` / `Khach@123` (hoặc đăng ký tài khoản mới tại `/dang-ky`).

## Cấu trúc MVC

- `app/Controllers/`: điều phối trang chủ, chi tiết sản phẩm, tìm kiếm gợi ý, giỏ hàng, thanh toán, xác thực & phân quyền, tài khoản, quản trị, quản lý ảnh và hỗ trợ chat.
- `app/Models/`: kết nối PDO MySQL (`Database.php`) và truy vấn dữ liệu theo từng nghiệp vụ.
- `app/Views/layout/` & `app/Views/pages/`: layout dùng chung (`header.php`, `footer.php`) và các trang giao diện responsive.
- `.htaccess` + các file entry ở thư mục gốc: viết lại đường dẫn thân thiện và bảo vệ file/thư mục nhạy cảm.
