# EzyBuy — website thương mại điện tử (PHP + MySQL)

## Cài đặt CSDL

1. Khởi động MySQL trong XAMPP.
2. Import `database/schema.sql` bằng phpMyAdmin hoặc MySQL client để tạo cấu trúc CSDL.
3. Nếu CSDL MySQL đã được tạo từ schema cũ, chạy `php database/migrate_sale_deadlines.php` để bổ sung hạn sale cho sản phẩm. Lệnh có thể chạy lại an toàn.
4. Nếu cần giữ dữ liệu hiện có, đặt các biến môi trường `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` trỏ đến CSDL mới rồi chạy `php database/migrate_sqlite.php` từ Terminal. Lệnh này chỉ nhập dữ liệu từ `ezybuy.db`; không xóa hoặc sửa CSDL SQLite gốc. Chỉ chạy một lần trên CSDL MySQL trống.
5. Cấu hình Apache/PHP với cùng các biến môi trường. Mặc định ứng dụng dùng `127.0.0.1`, CSDL `ezybuy`, tài khoản `root` và mật khẩu rỗng (thiết lập mặc định thường dùng của XAMPP).

Yêu cầu PHP 8+ với extension `pdo_mysql`. Chạy qua Apache trong XAMPP hoặc dùng `php -S localhost:8000` từ thư mục dự án sau khi Apache/MySQL đã được cấu hình. Truy cập `http://localhost:8000`.

Lớp kết nối CSDL nằm trong `app/Models/Database.php`; cấu trúc bảng MySQL được khai báo tại `database/schema.sql`. Mã SQLite cũ chỉ được giữ để hỗ trợ đọc dữ liệu khi di chuyển, không còn là CSDL mặc định của ứng dụng.

Khi chạy bằng Apache, cần bật `AllowOverride All` để áp dụng `.htaccess`: file này tắt liệt kê thư mục, chặn truy cập trực tiếp file SQLite, thư mục chứa schema và thư mục dự án cũ lồng bên trong. Các file CSDL SQLite và bản sao dự án cũ được Git bỏ qua; bản sao cũ vẫn được giữ trên máy để tránh xóa nhầm dữ liệu. PHP built-in server (`php -S`) không áp dụng `.htaccess`; chỉ dùng nó trên máy cá nhân, không mở cổng ra mạng.

## Cấu trúc MVC

- `app/Controllers/`: nhận yêu cầu và điều phối trang chủ, sản phẩm, tài khoản, đăng nhập, giỏ hàng, thanh toán, quản trị, quản lý ảnh và hỗ trợ chat.
- `app/Models/`: kết nối MySQL và gom các thao tác dữ liệu theo từng tính năng.
- `app/Views/`: giao diện trang và các thành phần dùng chung.
- Các URL PHP ở thư mục gốc được giữ làm điểm vào tương thích; phần xử lý và truy vấn được chuyển vào Controller/Model, giao diện nằm trong View.

## Thao tác Git trên Windows

Thư mục Git nằm ở `C:\xampp\htdocs\DUANEZYBUY2`, không phải thư mục cha `C:\xampp\htdocs`. Mở terminal tại thư mục dự án trước khi chạy lệnh Git:

```powershell
Set-Location C:\xampp\htdocs\DUANEZYBUY2
git status
git add -A
git commit -m "Complete MVC structure"
git push origin main
```

## Ảnh sản phẩm
- Ảnh riêng theo mã sản phẩm được ưu tiên, sau đó là ảnh khớp chính xác theo tên; website không dùng ảnh chung theo danh mục để tránh lệch mặt hàng.
- Nếu chưa có ảnh đúng, website hiển thị nhãn “Ảnh đang cập nhật” thay vì dùng ảnh của một sản phẩm khác.
- Trang chủ, danh mục, chi tiết sản phẩm và giỏ hàng dùng chung hàm `pic()` để bảo đảm ảnh đồng nhất.
- Quản trị viên có thể tải ảnh đúng từng mặt hàng tại `images.php` (chỉ mở trên localhost). Ảnh riêng theo ID được ưu tiên và hiển thị đồng bộ ở mọi trang.
- Tại `images.php`, chọn ảnh từ máy hoặc dán liên kết ảnh cho từng sản phẩm. Không cần API key.

## Giao hàng, voucher và hóa đơn
- Giao tiêu chuẩn: 25.000₫; miễn phí giao tiêu chuẩn cho đơn từ 1.000.000₫. Giao nhanh: 45.000₫.
- Quản lý voucher tại `admin.php` trên máy local. Có thể tạo mã giảm theo phần trăm (1–100%, có thể đặt mức giảm tối đa) hoặc theo số tiền cố định; biểu mẫu tự đổi đơn vị và chỉ hiện mức giảm tối đa khi chọn phần trăm. Có thể đặt giá trị đơn tối thiểu và thời hạn sử dụng.
- Khách có thể lưu nhiều địa chỉ nhận hàng trong hộp thoại tại trang thanh toán, chọn địa chỉ cho từng đơn hoặc đặt địa chỉ mặc định. Tỉnh/thành và phường/xã được chọn theo danh sách phụ thuộc lấy từ dữ liệu địa giới hành chính Việt Nam v2 (34 tỉnh/thành, 3.321 phường/xã; nguồn: https://provinces.open-api.vn/api/v2/?depth=2), lưu cục bộ tại `data/vietnam-admin-units.json` để không cần gọi API khi chạy website.
- Số điện thoại được chuẩn hóa dấu phân cách và mã `+84`/`84`, sau đó chỉ chấp nhận số di động Việt Nam 10 chữ số với đầu số 03/05/07/08/09; số lặp hoặc có dãy tăng/giảm 6 chữ số liên tiếp bị từ chối. Địa chỉ chi tiết được làm sạch khoảng trắng/dấu phẩy, kiểm tra có chữ và số, loại chuỗi lặp vô nghĩa và cảnh báo khi tỉnh/thành ghi trong địa chỉ không khớp lựa chọn. Địa chỉ lưu cũ cần được bổ sung phường/xã trước khi đặt đơn tiếp theo. Website không đối chiếu địa chỉ với bản đồ nên không thể xác nhận địa chỉ có thật.
- Khách có thể nhập thông tin công ty tùy chọn để cửa hàng xử lý hóa đơn; website hiện chỉ lưu yêu cầu, chưa phát hành hóa đơn điện tử.
- Các phương thức thanh toán hiện có: COD, chuyển khoản ngân hàng và ví điện tử. Website chưa tích hợp cổng thanh toán thẻ.
