# Giai đoạn 56 — Sửa các mục từ báo cáo rà soát

Sửa các mục 1, 2, 3, 4, 5, 6, 7, 8, 9 và 20 của báo cáo rà soát toàn dự án. Các mục khác giữ nguyên. Không đổi schema, không
ghi DB thật, không sửa `php.ini`.

## Chức năng đã sửa

| Mục | Nội dung | Cách sửa |
|---|---|---|
| 1 | Trang quản trị tính `?v=` của CSS/JS sai đường dẫn (5 warning `hash_file` mỗi trang) | `frontend/includes/admin/header.php` và `footer.php`: `dirname(__DIR__, 2)` → `dirname(__DIR__, 3)` |
| 2 | Test cũ lỗi Fatal vì còn tên bảng tiếng Anh | Đổi sang tên bảng của giai đoạn 51 trong 14 file test (12 file của báo cáo + `admin-revenue`, `catalog-price-bounds`); `final-handover` kiểm tra schema theo tên mới |
| 3 | Cookie phiên thiếu `HttpOnly` / `SameSite` | `backend/bootstrap.php`: trước mọi `session_start()` gọi `ini_set('session.use_strict_mode', '1')` và `session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/'])` |
| 4, 20 | Không chống nhúng iframe; lộ phiên bản PHP | `.htaccess` gốc, trong `<IfModule mod_headers.c>`: `X-Frame-Options "SAMEORIGIN"`, `X-Content-Type-Options "nosniff"`, `Header unset` + `Header always unset X-Powered-By` |
| 5 | Thay ảnh sản phẩm để lại ảnh cũ | Sau khi **commit thành công**, xóa ảnh cũ nếu không sản phẩm nào còn dùng (xem dưới) |
| 6 | Footer thiếu thông tin cửa hàng | Khối "Liên hệ" đọc từ một file cấu hình duy nhất; câu hỗ trợ hướng dẫn dùng nút "Nhắn tin với cửa hàng"; footer dùng `$baseUrl` |
| 7 | Trang Hãng / Dòng xe: lỗi và thành công cùng màu | Thông báo dạng `['type' => 'success'\|'danger', 'message' => …]`; xanh khi thành công, đỏ khi lỗi |
| 8 | Ai cũng tải được `README.md`, các file `.md` khác ở thư mục gốc, `progress-report/*.doc` | `.htaccess` gốc: thêm `progress-report` vào `RedirectMatch 403`; `<FilesMatch "(?i)\.md$">` → `Require all denied` |
| 9 | Footer nạp `main.js` rỗng | Bỏ thẻ `<script>`. File `main.js` vẫn giữ vì test cũ còn copy / kiểm tra file này |

### Mục 5 — xóa ảnh cũ khi thay ảnh

- `Admin\ProductController::save()`: chỉ khi sửa sản phẩm **có** chọn ảnh mới và sau `commit()`, gọi `removeReplacedImage()`.
- Ảnh cũ chỉ bị xóa khi:
  - giá trị là tên file thuần (`basename`), khác ảnh mới, không bắt đầu bằng dấu chấm;
  - `Product::imageUsage()` (`SELECT COUNT(*) … WHERE image = ?`) bằng 0;
  - `realpath` của file nằm đúng trong `assets/images/products`.
- Lưu lỗi (CSRF sai, dữ liệu sai, lỗi DB) thì không xóa ảnh cũ; ảnh mới vừa tải lên bị gỡ như trước.
- Lỗi khi xóa file không làm hỏng lần lưu đã thành công.
- **Không** tự xóa 2 ảnh thừa hiện có trong DB thật. Danh sách để người dùng tự quyết:
  - `Honda_Air Blade_Dây_Curoa.jpg` (181 955 byte)
  - `d4d3f29444e9edd179a9669f0e69e112be829f6b5537c83c.jpg` (34 931 byte)

### Mục 6 — footer "Liên hệ"

- **File cấu hình duy nhất:** `scr/backend/config/store.php` với `STORE_NAME`, `STORE_ADDRESS`, `STORE_PHONE`, `STORE_EMAIL`,
  `STORE_HOURS`. Hiện để `[ĐIỀN ĐỊA CHỈ]`, `[ĐIỀN SỐ ĐIỆN THOẠI]`, `[ĐIỀN EMAIL CỬA HÀNG]`, giờ `Thứ 2 – Chủ nhật: 7:30 – 20:00`.
- `Core\StoreInfo::contact()` đọc cấu hình và dựng link:
  - điện thoại → `tel:` (chỉ giữ chữ số và `+`);
  - email hợp lệ → `mailto:`;
  - bấm vào chính dòng địa chỉ → `https://www.google.com/maps/search/?api=1&query=<địa chỉ urlencode>`, mở tab mới,
    `rel="noopener noreferrer"`, không dùng iframe. (Cập nhật sau: bỏ dòng "Xem bản đồ" riêng, link gắn thẳng vào địa chỉ.)
- Giá trị còn là placeholder `[ĐIỀN …]` thì chỉ hiện chữ, **không** tạo link `tel:` / `mailto:` / bản đồ (tránh link hỏng). Điền
  thông tin thật vào `store.php` là link tự xuất hiện.
- `View::storefront()` truyền `$storeContact` cho layout; `footer.php` chỉ hiển thị và escape mọi giá trị (`htmlspecialchars`).
- Icon Bootstrap Icons local (`bi-shop`, `bi-geo-alt`, `bi-telephone`, `bi-envelope`, `bi-clock`, `bi-map`). CSS
  `.footer-contact` trong `style.css`; chữ dài tự xuống dòng trên điện thoại.

### Mục 7 — thông báo Hãng / Dòng xe

| Thao tác | Thông báo |
|---|---|
| Thêm | `Đã thêm hãng xe "…".` / `Đã thêm dòng xe "…".` (xanh) |
| Sửa | `Đã cập nhật hãng xe "…".` / `Đã cập nhật dòng xe "…".` (xanh) |
| Xóa | `Đã xóa hãng xe "…".` / `Đã xóa dòng xe "…".` (xanh); tên đọc trước khi xóa |
| Ẩn / hiện | Giữ câu cũ, màu xanh |
| Lỗi (CSRF, trùng tên, còn ràng buộc, lỗi DB) | Câu lỗi cũ, màu đỏ (`alert-danger`, `role="alert"`) |

## Luồng MVC

- Không thêm entrypoint. Cookie phiên đặt trong `bootstrap.php`, mọi entrypoint đều nạp file này trước khi mở session.
- Thông tin cửa hàng: `config/store.php` → `Core\StoreInfo` → `Core\View::storefront()` → `includes/storefront/footer.php`.
- Xóa ảnh cũ: `Admin\ProductController` → `Models\Product::imageUsage()` (prepared statement).

## File tạo / sửa

| File | Thay đổi |
|---|---|
| `.htaccess` | Chặn `progress-report`, mọi file `.md`; header `X-Frame-Options`, `X-Content-Type-Options`; bỏ `X-Powered-By` |
| `scr/backend/bootstrap.php` | Cờ cookie phiên + strict mode |
| `scr/backend/config/store.php` | **Mới**: thông tin liên hệ cửa hàng |
| `scr/backend/Core/StoreInfo.php` | **Mới**: đọc cấu hình, dựng link |
| `scr/backend/Core/View.php` | Truyền `$storeContact` cho layout cửa hàng |
| `scr/backend/Models/Product.php` | `imageUsage()` |
| `scr/backend/Controllers/Admin/ProductController.php` | `removeReplacedImage()` sau commit |
| `scr/backend/Controllers/Admin/VehicleController.php` | Thông báo có loại, câu Thêm / Cập nhật / Xóa |
| `scr/frontend/Views/admin/vehicles/index.php` | `alert-success` / `alert-danger` |
| `scr/frontend/includes/admin/header.php`, `footer.php` | Đường dẫn tính `?v=` |
| `scr/frontend/includes/storefront/footer.php` | Khối "Liên hệ", câu hỗ trợ mới, `$baseUrl`, bỏ `main.js` |
| `scr/assets/css/style.css` | Kiểu `.footer-contact` |
| `tests/phase56-fixes.php` | **Test mới** |
| 14 file test cũ (xem Kiểm thử) | Chỉ đổi tên bảng; 2 test có migration cũ được chạy lại đúng lịch sử (migration → đổi tên bảng như giai đoạn 51) |
| `tests/admin-return-state.php` | Câu thông báo mới của Hãng / Dòng xe |
| `tests/frontend-foundation.php`, `tests/storefront-product-mvc.php` | Footer không còn nạp `main.js` (file vẫn phục vụ 200) |
| `tests/final-handover.php` | Danh sách 13 bảng theo tên mới |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại: khác đúng các file backend / frontend ở trên |
| `docs/TESTING.md`, `docs/lich-su/README.md` | Tài liệu |

## Kiểm thử

- `php -l` toàn bộ: 202 file, không lỗi.
- **`D:/xampp/php/php.exe tests/phase56-fixes.php --isolated`: 34/34 đạt.**
  - `.htaccess`: các luật chặn và header (kiểm tra nội dung; server test của PHP không chạy `.htaccess`).
  - Cookie `HttpOnly; SameSite=Lax`; mã phiên do client tự đặt bị thay bằng mã mới (strict mode).
  - Footer với dữ liệu thật có `<`, `"`, `&`: giá trị được escape; link `tel:`, `mailto:`, Google Maps (tab mới,
    `noopener noreferrer`); icon; không `main.js`.
  - Trang quản trị: `?v=` bằng SHA-256 của 5 file CSS/JS.
  - Hãng / Dòng xe: thêm, sửa, xóa (xanh); trùng tên, xóa hãng còn dòng xe, CSRF sai (đỏ).
  - Ảnh: thay ảnh → ảnh cũ bị xóa; ảnh còn sản phẩm khác dùng → giữ; lưu lỗi → giữ, không sót file mới; không chọn ảnh → giữ;
    giá trị ảnh lạ `../…` → không xóa file ngoài thư mục ảnh.
  - Log của server test không có warning / notice / fatal.
- **Chạy lại toàn bộ 56 file trong `tests/` với `--isolated`: tất cả đạt.**
  - Harness `product-management` (cũng được gọi qua `architecture-finalization`, `storefront-ui`, `storefront-favorites`,
    `storefront-navbar-search`, `storefront-product-catalog`, `storefront-product-reviews`): 1863/1863.
  - Các file chỉ in "Run isolated harness." là phần của harness trên.
  - 14 file test đã đổi tên bảng: admin-best-selling 13/13, admin-low-stock 12/12, admin-product-compatibility 30/30,
    admin-revenue 15/15, cart-links 12/12, catalog-price-bounds 3/3, header-scroll 11/11, phone-password 60/60,
    storefront-addresses 46/46, storefront-admin-chat 104/104, storefront-profile 32/32, storefront-search 39/39,
    storefront-top 14/14, storefront-vehicle-selector 93/93.
  - Các test khác: admin-dashboard-charts 31/31, admin-return-state 39/39, admin-vehicles 56/56, apache-security 15/15,
    customer-purchase-access 52/52, date-format 50/50, favicon 38/38, favorites-card 10/10, final-handover đạt,
    home-navbar-admin 50/50, money-format 87/87, order-cancel 32/32, order-product-links 13/13, product-card-cart 10/10,
    product-card-click 28/28, vehicle-compatibility-schema 21/21, vietnamese-ui 56/56.
- Sau khi chạy: không còn DB `motoparts_test_*` hay `phutung_test`. DB thật không đổi (121 sản phẩm, 20 đơn, 7 tài khoản).
- **Apache (chỉ GET):** chạy lại 35 URL của lần rà soát, mã trạng thái giống hệt; trang nào cũng có `X-Frame-Options:
  SAMEORIGIN`, `X-Content-Type-Options: nosniff`, không còn `X-Powered-By`, không có warning trong trang.
  `README.md`, file `.md` khác ở thư mục gốc, `docs/lich-su/README.md`, `progress-report/…` trả 403.
- **`error.log`:** sau khi sửa không còn warning `hash_file` (lần cuối lúc 13:19:23 trước khi sửa).

## Checklist XAMPP

1. Đăng nhập admin, mở Tổng quan, Đơn hàng, Sản phẩm, Danh mục. Xem `D:/xampp/apache/logs/error.log`: không có dòng
   `hash_file` mới.
2. DevTools → Application → Cookies: `PHPSESSID` có `HttpOnly` và `SameSite=Lax`. Đăng nhập / đăng xuất, thêm giỏ hàng, đặt
   hàng, nhắn tin vẫn chạy.
3. Mở `…/README.md`, `…/progress-report/`: trang 403 tiếng Việt.
4. Sửa một sản phẩm, chọn ảnh mới, lưu: ảnh cũ biến mất khỏi `scr/assets/images/products` (nếu không sản phẩm khác dùng).
5. Mở `scr/backend/config/store.php`, điền địa chỉ / số điện thoại / email thật. Footer hiện link gọi điện, gửi email,
   bấm vào địa chỉ mở Google Maps ở tab mới. Thử ở 390px: chữ xuống dòng gọn.
6. Trang Hãng / Dòng xe: thêm, sửa, xóa → thông báo xanh; xóa hãng còn dòng xe → thông báo đỏ.
