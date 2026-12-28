# Giai đoạn 58 — Chuẩn bị bàn giao: cài lại được trên máy khác

Bỏ đường dẫn gốc viết cứng `/cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master/scr` trong mã PHP, để website chạy được
dù thư mục dự án mang tên khác. Viết hướng dẫn cài đặt tiếng Việt. Thống kê (chỉ đọc) dữ liệu hiện có để người dùng tự hoàn
thiện trong trang quản trị. Không đổi schema, không ghi DB thật, không dùng CDN, giữ nguyên URL công khai.

## 1. Đường dẫn gốc

### Gom về một hằng số

- **`scr/backend/config/app.php`** (mới): hằng `APP_BASE_URL_CONFIG = ''`.
  - Để trống: tự suy ra đường dẫn.
  - Điền ví dụ `'/motoparts/scr'`: dùng đúng giá trị đó (bỏ `/` cuối).
  - Kết quả được định nghĩa thành hằng toàn cục `APP_BASE_URL`. File có guard `MOTOPARTS_MVC_ENTRY`, truy cập trực tiếp qua web
    bị chặn 403.
- **`scr/backend/Core/BasePath.php`** (mới): `BasePath::detect($scrDir, $server = null)` suy ra đường dẫn web của thư mục `scr`
  theo thứ tự:
  1. Từ `SCRIPT_NAME` + `SCRIPT_FILENAME`, khi file đang chạy nằm trong `scr`. Cách này đúng với Apache, Alias và virtual host.
  2. Từ `DOCUMENT_ROOT`, khi `scr` nằm trong thư mục gốc web. `DOCUMENT_ROOT` rỗng thì bỏ qua, vì `realpath('')` trả về thư mục
     hiện hành.
  3. Dự phòng (CLI): `/<tên thư mục dự án>/scr`.

  Mỗi đoạn được mã hóa bằng `rawurlencode`, nên dấu cách thành `%20`. Các đoạn `.` và `..` bị bỏ. Trên Windows, so sánh đường
  dẫn không phân biệt hoa/thường.
- **`scr/backend/bootstrap.php`**: nạp `config/app.php` ngay sau autoloader.
- **`Middleware\Authenticate::BASE_URL`** = `\APP_BASE_URL`. Mọi chỗ cũ dùng `Authenticate::BASE_URL` (navbar, chuyển hướng
  đăng nhập, link quản trị) tự theo, không phải sửa thêm.
- **`frontend/includes/storefront/header.php`**: 3 thẻ CSS (Bootstrap, Bootstrap Icons, `style.css`) dùng tiền tố đã escape
  `$storefrontBase`, thay cho chuỗi viết cứng.
- **`index.php`** (gốc dự án): `header('Location: scr/')`. Chuyển hướng tương đối, nên không phụ thuộc tên thư mục.
- Các chuyển hướng tương đối sẵn có (`../pages/...` trong các Controller) đã đúng với mọi tên thư mục, nên giữ nguyên.

### Phần tĩnh còn ghi tên thư mục (Apache không đọc được PHP)

Khi đổi tên thư mục, chỉ cần sửa tên thư mục ở 4 chỗ dưới đây, để trang lỗi 403/404/500 hiện đúng giao diện. Phần còn lại của
website vẫn chạy bình thường nếu chưa sửa.

| File | Dòng cần sửa |
|---|---|
| `.htaccess` | 3 dòng `ErrorDocument 403/404/500` (có 3 dòng ghi chú ngay phía trên) |
| `scr/errors/403.html` | đường dẫn CSS/ảnh/link về trang chủ |
| `scr/errors/404.html` | như trên |
| `scr/errors/500.html` | như trên |

Hướng dẫn chi tiết nằm ở mục "8. Đổi tên thư mục" trong [HUONG-DAN-CAI-DAT.md](../HUONG-DAN-CAI-DAT.md).

### Thử bằng bản sao đổi tên (đã xóa sau khi thử)

Chép `scr/`, `.htaccess`, `index.php` sang `D:/xampp/htdocs/<tên mới>`, sửa 4 chỗ tĩnh ở trên theo hướng dẫn, rồi kiểm tra qua
Apache thật. Phiên đăng nhập được tạo bằng một file tạm nằm trong bản sao; không POST đăng nhập, không ghi DB.

| Tên thư mục thử | Kết quả |
|---|---|
| `motoparts-kiemtra58` | 18/18 |
| `motoparts thu 58` (có dấu cách → `%20`) | 18/18 |

Các mục đã kiểm tra:
- `/` chuyển tới `scr/`.
- Trang khách: trang chủ, danh mục, chi tiết sản phẩm, đăng nhập, đăng ký.
- Khách chưa đăng nhập vào `admin/` hoặc `profile.php` được chuyển 302 tới trang đăng nhập của thư mục mới.
- Trang khách đã đăng nhập và trang quản trị.
- Mọi `href`/`src` (ảnh, CSS, JS) trả 200 dưới tiền tố mới; không còn tên thư mục cũ.
- Trang 404 tiếng Việt dùng CSS của thư mục mới.
- `app.php` bị chặn 403, `README.md` bị chặn 403.

Cả hai bản sao đã xóa. Trên thư mục thật, link trang chủ giống hệt trước giai đoạn này.

## 2. Hướng dẫn cài đặt

- **`docs/HUONG-DAN-CAI-DAT.md`** (mới, tiếng Việt), gồm các mục:
  1. Yêu cầu: XAMPP PHP 8.2, MariaDB 10.4, `AllowOverride All`, `mod_headers`; extension mysqli, mbstring, fileinfo, session
     (gd tùy chọn).
  2. Chép thư mục.
  3. Tạo DB `phutung_xemay` với `utf8mb4_general_ci`.
  4. Import SQL theo cách A (bản xuất DB hiện có) hoặc cách B (`database/database-schema.sql`, 13 bảng rỗng).
  5. Sửa `scr/backend/config/database.php`.
  6. Tài khoản demo, để trống **`[EMAIL ADMIN]` / `[MẬT KHẨU]`** cho người dùng tự điền; không ghi mật khẩu thật.
  7. URL truy cập và kiểm tra sau cài.
  8. Đổi tên thư mục.
  9. Lỗi thường gặp.
- **`README.md`**: thêm mục "Cài đặt trên máy khác" trỏ tới hướng dẫn. `.md` vẫn bị chặn qua web, nhưng file vẫn nằm trong thư
  mục.
- **`docs/INSTALLATION-XAMPP.md`**:
  - Thay đoạn "không có cấu hình URL tự phát hiện" bằng ghi chú về `APP_BASE_URL`.
  - Danh sách bảng ghi đúng tên tiếng Việt.
- **`docs/TESTING.md`**: thêm `phase58-base-url`.

## 3. Thống kê dữ liệu hiện có (chỉ SELECT, phiên `READ ONLY`)

**Sản phẩm chưa gán xe tương thích: 27/121.** Đây là các sản phẩm không có dòng nào trong `xe_tuong_thich`.

| ID | Tên sản phẩm |
|---|---|
| 7 | Lốp xe IRC NR series |
| 12 | Ắc quy GS GTZ5S |
| 13 | Ắc quy Yuasa YTZ5S |
| 16 | Bố thắng sau FCC |
| 17 | Má phanh trước Elig |
| 18 | Bóng đèn LED chân M5 |
| 19 | Nhông sên dĩa SSS |
| 21 | Baga giữa xe máy |
| 34 | Áo trùm xe máy chống nắng mưa |
| 36 | Bao tay Domino |
| 45 | Bóng đèn xi nhan Osram T10 (bộ 2 bóng) |
| 59 | Dầu phanh Castrol DOT 4 500ml |
| 73 | Đèn trợ sáng L4X |
| 75 | Giá đỡ điện thoại gắn xe máy |
| 77 | Khóa đĩa chống trộm Kinbar |
| 104 | Mũ bảo hiểm Royal M139 |
| 110 | Nhớt Castrol Power1 4T 10W-40 1L |
| 111 | Nhớt Castrol Power1 Scooter 10W-30 0.8L |
| 112 | Nhớt Honda chính hãng 10W-30 0.8L |
| 113 | Nhớt hộp số Motul Scooter Gear Plus 120ml |
| 114 | Nhớt Liqui Moly Scooter 10W-40 1L |
| 115 | Nhớt Motul 3000 Plus 4T 10W-40 0.8L |
| 116 | Nhớt Motul Scooter Expert LE 10W-30 0.8L |
| 117 | Nhớt Shell Advance AX7 Scooter 10W-40 0.8L |
| 118 | Nhớt Shell Advance Ultra 10W-40 1L |
| 119 | Nhớt Yamalube 4T 20W-40 0.8L |
| 121 | Sạc USB gắn xe máy |

Một số sản phẩm (phụ kiện, mũ bảo hiểm, áo trùm…) có thể dùng cho mọi xe nên không cần gán. Người dùng tự quyết định trong trang
quản trị.

**Đơn hàng theo trạng thái (tổng 20):**

| Trạng thái | Số đơn |
|---|---|
| Chờ xác nhận (`pending`) | 7 |
| Đã xác nhận (`confirmed`) | 4 |
| Đang giao (`shipping`) | 2 |
| Hoàn thành (`completed`) | 4 |
| Đã hủy (`cancelled`) | 3 |

**Đánh giá:** 6, trên 6 sản phẩm khác nhau, điểm trung bình 4,33.

**Cuộc trò chuyện:** 2, có tổng 7 tin nhắn.

## Luồng MVC

Entrypoint → `backend/bootstrap.php` (autoloader → `config/app.php` → `Core\BasePath::detect()` → `APP_BASE_URL`) → Controller
→ Middleware `Authenticate` (dùng `BASE_URL` khi chuyển hướng) → View → layout `frontend/includes/storefront/header.php` và
`navbar.php`. Layout chỉ đọc hằng và escape. Không thêm SQL, không xử lý POST, entrypoint không đổi kích thước.

## File tạo / sửa

| File | Thay đổi |
|---|---|
| `scr/backend/Core/BasePath.php` | Mới: suy ra đường dẫn web của `scr` |
| `scr/backend/config/app.php` | Mới: `APP_BASE_URL_CONFIG` → hằng `APP_BASE_URL` |
| `scr/backend/bootstrap.php` | Nạp `config/app.php` |
| `scr/backend/Middleware/Authenticate.php` | `BASE_URL = \APP_BASE_URL` |
| `scr/frontend/includes/storefront/header.php` | 3 thẻ CSS dùng `$storefrontBase` (đã escape) |
| `scr/frontend/includes/storefront/navbar.php` | `$baseUrl` lấy từ `Authenticate::BASE_URL` |
| `index.php` | Chuyển hướng tương đối `scr/` |
| `.htaccess` | 3 dòng ghi chú phía trên `ErrorDocument` (các dòng `ErrorDocument` giữ nguyên) |
| `docs/HUONG-DAN-CAI-DAT.md` | Mới: hướng dẫn cài đặt |
| `README.md`, `docs/INSTALLATION-XAMPP.md`, `docs/TESTING.md` | Trỏ tới hướng dẫn, cập nhật ghi chú |
| `tests/phase58-base-url.php` | Mới: 15 kiểm tra (không DB, không server) |
| `tests/fixtures/storefront-ui-protected.json` | Cập nhật dấu vân tay cho 4 file backend ở trên |
| `docs/lich-su/MVC-PHASE-58.md`, `docs/lich-su/README.md` | Tài liệu giai đoạn |

## Kiểm thử

- **PHP lint:** `D:/xampp/php/php.exe -l` trên 205 file (`scr/`, `tests/`, `index.php` gốc), 0 lỗi.
- **`tests/phase58-base-url.php`:** 15/15.
  - Không còn tên thư mục viết cứng trong PHP/JS/CSS của `scr` và `index.php` gốc.
  - Cấu trúc `app.php`, bootstrap, `Authenticate`, header/navbar.
  - `.htaccess` có 3 dòng `ErrorDocument` và ghi chú trỏ tới hướng dẫn.
  - `BasePath::detect()` đúng với các trường hợp:
    - Apache, thư mục có dấu cách → `%20`;
    - Alias;
    - `DOCUMENT_ROOT`;
    - virtual host → `/scr`;
    - CLI;
    - ký tự lạ và `..`;
    - khác hoa/thường trên Windows.
  - `APP_BASE_URL` khớp tên thư mục thật.
  - Hướng dẫn có các chỗ trống `[EMAIL ADMIN]`/`[MẬT KHẨU]` và README có link tới hướng dẫn.
- **Các test yêu cầu** (`--isolated`):

  | Test | Kết quả |
  |---|---|
  | final-handover | 604 kiểm tra đạt |
  | apache-security | 15/15 |
  | storefront-top | 15/15 |
  | vietnamese-ui | 56/56 |

- **Toàn bộ `tests/*.php --isolated`, chạy tuần tự:** 57/57 file thoát mã 0, 0 dòng `FAIL`.
  - Một số file cũ chỉ in hướng dẫn chạy (ví dụ "Run isolated harness."), vì phần kiểm tra của chúng đã gộp vào
    `product-management`/`architecture-finalization` (1863 kiểm tra).
  - Một số kết quả tiêu biểu:

    | Test | Kết quả |
    |---|---|
    | storefront-admin-chat | 104 |
    | storefront-vehicle-selector | 93 |
    | money-format | 87 |
    | phone-password | 60 |
    | admin-vehicles | 56 |
    | customer-purchase-access | 52 |
    | home-navbar-admin | 50 |
    | phase56-fixes | 34 |
    | favicon | 38 |
    | vehicle-compatibility-schema | 21 |

- **Sau khi chạy:**
  - Không còn DB tạm `motoparts_test_*` hay `phutung_test`.
  - DB thật không đổi: 121 sản phẩm, tổng tồn 3329, 20 đơn, 7 người dùng, 6 đánh giá, 2 cuộc trò chuyện, 7 tin nhắn.
- **Lưu ý khi chạy song song:**
  - `product-management` và `architecture-finalization` có kiểm tra tranh chấp khóa, nên không chạy cùng lúc với nhau.
  - `favicon` không chạy cùng lúc với `apache-security`, vì test này tạo file thăm dò tạm trong `scr/`.
  - Chạy tuần tự thì tất cả đều đạt.

## Checklist XAMPP

1. Mở `http://localhost/<tên thư mục>/`: tự chuyển tới `…/scr/`, trang chủ có đủ CSS, ảnh và biểu tượng.
2. Đăng nhập bằng tài khoản quản trị (`[EMAIL ADMIN]` / `[MẬT KHẨU]`) → vào được `…/scr/admin/`.
3. Chưa đăng nhập mà mở `…/scr/admin/` → chuyển về trang đăng nhập đúng thư mục.
4. Mở `…/scr/backend/config/app.php` → 403. Mở `…/README.md` → 403.
5. Nếu đổi tên thư mục: sửa 3 dòng `ErrorDocument` trong `.htaccess` và 3 file `scr/errors/*.html`. Sau đó mở một URL không tồn
   tại → trang 404 tiếng Việt có đủ giao diện.
6. Nếu website nằm sau proxy hoặc dùng cấu hình đặc biệt: điền `APP_BASE_URL_CONFIG` trong `scr/backend/config/app.php`.
