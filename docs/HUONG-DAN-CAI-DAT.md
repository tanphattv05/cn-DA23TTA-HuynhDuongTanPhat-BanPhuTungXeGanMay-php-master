# Hướng dẫn cài đặt MotoParts trên máy khác

Website bán phụ tùng xe gắn máy, PHP thuần + MariaDB, chạy trên XAMPP (Windows). Hướng dẫn này đưa dự án từ máy đang chạy
sang một máy mới. Tài liệu kỹ thuật chi tiết hơn: [INSTALLATION-XAMPP.md](INSTALLATION-XAMPP.md).

> File `.md` (kể cả `README.md` và file này) bị chặn khi mở qua trình duyệt — đó là chủ ý (giai đoạn 56). Hãy mở bằng
> trình soạn thảo (VS Code, Notepad…) trong thư mục dự án.

## 1. Yêu cầu

| Thành phần | Phiên bản đã kiểm tra | Ghi chú |
|---|---|---|
| XAMPP (Windows) | bản có PHP **8.2.12** | Dùng PHP của XAMPP, không dùng PHP khác trong PATH |
| MariaDB | **10.4.32** (đi kèm XAMPP) | Bảng InnoDB, bảng mã `utf8mb4`, collation `utf8mb4_general_ci` |
| Apache | đi kèm XAMPP | Cần cho phép `.htaccess` (`AllowOverride All` — mặc định của XAMPP) và bật `mod_headers` (mặc định bật) |
| Trình duyệt | Chrome / Edge / Firefox bản mới | Không cần internet: Bootstrap 5.3.3 và Bootstrap Icons 1.11.3 nằm sẵn trong `scr/assets/vendor` |

**Extension PHP cần bật** (XAMPP 8.2 bật sẵn cả 4; kiểm tra trong `D:\xampp\php\php.ini` nếu thiếu):

- `mysqli` (kèm `mysqlnd`) — kết nối database;
- `mbstring` — xử lý chữ tiếng Việt;
- `fileinfo` — kiểm tra loại file khi tải ảnh sản phẩm;
- `session` — đăng nhập, giỏ hàng.

`gd` là tùy chọn: nếu bật, ảnh tải lên được kiểm tra kỹ thêm. Ảnh sản phẩm tối đa **2 MB**/ảnh (JPG/PNG/WebP).

## 2. Chép thư mục dự án

1. Chép **cả thư mục** dự án vào `C:\xampp\htdocs\` (hoặc `D:\xampp\htdocs\`, tùy nơi cài XAMPP). Nên giữ tên
   `cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master`; đổi tên vẫn chạy được, xem [mục 8](#8-đổi-tên-thư-mục).
2. Cần có đủ:
   - `index.php` và `.htaccess` ở thư mục gốc (file `.htaccess` có thể bị ẩn trong Windows Explorer — vẫn phải chép);
   - thư mục `scr/` (mã nguồn website), trong đó có `scr/assets/vendor` (Bootstrap) và
     `scr/assets/images/products` (**ảnh sản phẩm**);
   - `database/database-schema.sql` (cấu trúc database).
3. Nếu chép từ gói ZIP bàn giao (`tools/build-handover.ps1`): gói này **không có** ảnh sản phẩm, không có
   `scr/backend/config/database.php` và không có dữ liệu — chép riêng thư mục `scr/assets/images/products` từ máy cũ và
   làm bước 5 để tạo `database.php`.

## 3. Tạo database

1. Mở XAMPP Control Panel, bấm **Start** cho Apache và MySQL.
2. Mở `http://localhost/phpmyadmin` → **New** (Mới).
3. Tên database: `phutung_xemay`; bảng mã: `utf8mb4_general_ci` → **Create**.

## 4. Nhập dữ liệu (import file SQL)

Chọn **một** trong hai cách.

### Cách A — Chuyển nguyên dữ liệu đang chạy (khuyên dùng để demo)

Giữ được sản phẩm, danh mục, hãng / dòng xe, tài khoản, đơn hàng, đánh giá, tin nhắn.

1. **Trên máy cũ:** phpMyAdmin → chọn `phutung_xemay` → **Export** → Quick, định dạng SQL → **Go**. Hoặc dòng lệnh:
   ```
   D:\xampp\mysql\bin\mysqldump.exe -uroot --default-character-set=utf8mb4 --routines phutung_xemay > phutung_xemay.sql
   ```
2. **Trên máy mới:** phpMyAdmin → chọn `phutung_xemay` (vừa tạo, đang trống) → **Import** → chọn file
   `phutung_xemay.sql` → **Go**. File lớn hơn giới hạn của phpMyAdmin thì dùng dòng lệnh:
   ```
   C:\xampp\mysql\bin\mysql.exe -uroot --default-character-set=utf8mb4 phutung_xemay < phutung_xemay.sql
   ```
3. Chép kèm thư mục `scr/assets/images/products` (bước 2) để ảnh khớp với dữ liệu.

File xuất ra có tài khoản và mật khẩu đã mã hóa của người dùng: chỉ chép tay giữa hai máy, **không** đưa vào Git, ZIP
bàn giao hay thư mục `docs/`.

### Cách B — Cài mới, database trống

1. phpMyAdmin → chọn `phutung_xemay` → **Import** → chọn [`database/database-schema.sql`](../database/database-schema.sql) → **Go**.
   File chỉ tạo 13 bảng (danh_muc, nguoi_dung, san_pham, don_hang, chi_tiet_don_hang, yeu_thich, danh_gia_san_pham,
   dia_chi_giao_hang, hang_xe, dong_xe, xe_tuong_thich, cuoc_tro_chuyen, tin_nhan), không có dữ liệu.
2. Tạo tài khoản quản trị theo [mục 6](#6-tài-khoản-demo), rồi vào trang quản trị nhập danh mục, hãng xe, dòng xe,
   sản phẩm.
3. Không import `database-schema.sql` vào database đang có dữ liệu. Muốn mang dữ liệu đang chạy sang máy khác thì
   dùng [cách A](#cách-a--chuyển-nguyên-dữ-liệu-đang-chạy-khuyên-dùng-để-demo) (file export đã có đủ cấu trúc mới nhất).

## 5. Cấu hình kết nối database

File: `scr/backend/config/database.php`. Nếu chưa có (gói ZIP), chép `scr/backend/config/database.example.php` thành
`database.php`. Sửa 4 dòng cho đúng máy mới:

```php
$host = 'localhost';
$username = 'root';        // XAMPP mặc định: root
$password = '';            // XAMPP mặc định: để trống; điền nếu MySQL máy mới có mật khẩu
$database = 'phutung_xemay';
```

Không cần sửa đường dẫn website: thư mục gốc được **tự suy ra** (giai đoạn 58, `scr/backend/config/app.php`).
Không ghi mật khẩu database vào tài liệu hay commit.

## 6. Tài khoản demo

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Quản trị (admin) | admin@gmail.com | 123456 |
| Khách hàng | user@gmail.com | 123456 |

- **Cách A:** tài khoản giống hệt máy cũ — điền email / mật khẩu demo vào bảng trên trước khi bàn giao.
- **Cách B:** website không có tài khoản admin mặc định. Đăng ký tài khoản ở `…/scr/pages/register.php`, rồi trong
  phpMyAdmin mở bảng `nguoi_dung`, tìm **đúng dòng** vừa tạo theo email, sửa cột `role` từ `customer` thành `admin`
  (giữ nguyên các cột khác). Đăng nhập lại để vào trang quản trị.

## 7. Truy cập website

| Trang | Địa chỉ (giữ tên thư mục) |
|---|---|
| Cửa hàng | `http://localhost/cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master/` (tự chuyển tới `…/scr/`) |
| Đăng nhập | `http://localhost/cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master/scr/pages/login.php` |
| Quản trị | `http://localhost/cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master/scr/admin/` (cần tài khoản admin) |

### Kiểm tra sau khi cài

1. Trang chủ có giao diện đầy đủ (CSS, icon, ảnh sản phẩm), không có chữ lỗi PHP.
2. Đăng nhập khách hàng → thêm giỏ hàng → đặt hàng; đăng nhập admin → Tổng quan, Sản phẩm, Đơn hàng mở được.
3. Mở `…/scr/backend/` hoặc `…/README.md`: trang 403 tiếng Việt (bị chặn là đúng).

## 8. Đổi tên thư mục

Website (trang, đăng nhập, quản trị, ảnh, CSS/JS) tự chạy theo tên thư mục mới — không phải sửa mã PHP. Đường dẫn được
gom về một hằng `APP_BASE_URL` trong `scr/backend/config/app.php`; để `APP_BASE_URL_CONFIG = ''` là tự suy ra, chỉ điền
(ví dụ `'/motoparts/scr'`) khi cần ép một đường dẫn cố định.

Riêng **trang lỗi tiếng Việt** (403/404/500) là file tĩnh Apache đọc trực tiếp, không chạy PHP. Khi đổi tên thư mục,
thay tên thư mục cũ bằng tên mới (Tìm và thay thế) trong:

1. `.htaccess` ở thư mục gốc — 3 dòng `ErrorDocument 403/404/500 /<tên thư mục>/scr/errors/…html`;
2. `scr/errors/403.html`, `scr/errors/404.html`, `scr/errors/500.html` — các dòng `href="/<tên thư mục>/scr/…"`.

Tên có dấu cách hoặc dấu tiếng Việt thì viết dạng mã hóa URL trong các file này (dấu cách → `%20`). Nên đặt tên thư mục
không dấu, không dấu cách (ví dụ `motoparts`). Nếu quên bước này, website vẫn chạy bình thường; chỉ trang báo lỗi hiện
trang mặc định tiếng Anh của Apache.

## 9. Lỗi thường gặp

| Hiện tượng | Cách xử lý |
|---|---|
| Trang trắng / "Không thể kết nối" | MySQL chưa Start; sai `$username` / `$password` / `$database` trong `database.php`; chưa tạo database |
| 500 Internal Server Error ngay khi mở | Apache không cho `.htaccess` (`AllowOverride None`) hoặc tắt `mod_headers`: sửa `C:\xampp\apache\conf\httpd.conf`, Restart Apache. **Không** xóa `.htaccess` |
| Chữ tiếng Việt lỗi (`Ã¡`, `?`) | Database / file SQL không phải `utf8mb4`: tạo lại database `utf8mb4_general_ci`, import với `--default-character-set=utf8mb4` |
| Mất ảnh sản phẩm | Chưa chép `scr/assets/images/products` (gói ZIP không có ảnh) |
| Port 80 / 3306 bị chiếm | Tắt Skype / IIS / MySQL khác, hoặc đổi port trong XAMPP (khi đó thêm `:port` vào địa chỉ, ví dụ `http://localhost:8080/…`) |
| Form báo hết phiên / CSRF | Tải lại trang để nhận mã mới, rồi gửi lại |

Kiểm thử tự động (không ghi vào dữ liệu thật): [TESTING.md](TESTING.md).
