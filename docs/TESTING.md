# Kiểm thử MotoParts

Chạy từ thư mục repository bằng PHP của XAMPP:

```powershell
D:/xampp/php/php.exe tests/product-management.php --isolated
D:/xampp/php/php.exe tests/architecture-finalization.php --isolated
D:/xampp/php/php.exe tests/apache-security.php --isolated
```

Các suite giai đoạn 21–23 chạy độc lập (mỗi suite tự tạo DB ngẫu nhiên và tự dọn):
admin-vehicles, admin-product-compatibility, storefront-vehicle-selector, storefront-addresses,
admin-low-stock, admin-revenue, admin-best-selling, catalog-price-bounds, storefront-profile,
customer-purchase-access, storefront-admin-chat, storefront-search (giai đoạn 33), final-handover (đều thêm
`--isolated`), money-format (giai đoạn 35, không DB; chạy cả `tests/catalog-price-range.cjs`), date-format (giai đoạn 36,
không DB), vietnamese-ui (giai đoạn 37, `--isolated`; thêm `--browser` để thử Edge để tiếng Anh), home-navbar-admin (giai đoạn 38,
`--isolated`; thêm `--browser` cho cuộn trang chủ, navbar và độ tương phản nút quản trị), phone-password (giai đoạn 39,
`--isolated`; thêm `--browser` cho thông báo SĐT/mật khẩu khi trình duyệt để tiếng Anh), favorites-card (giai đoạn 41,
`--isolated`; thêm `--browser` cho căn hàng nút ở 1440/390), order-product-links (giai đoạn 42, `--isolated`; thêm
`--browser` cho bấm link sản phẩm trong chi tiết đơn), product-card-cart (giai đoạn 42.1, `--isolated`; thêm `--browser`
cho chiều cao thẻ và khối mua hàng), cart-links (giai đoạn 42.2, `--isolated`; thêm `--browser` cho link trong giỏ/thanh
toán và khung bảng giỏ hàng), favicon (giai đoạn 43, `--isolated`; thêm `--browser` cho biểu tượng tab trình duyệt), header-scroll (giai đoạn 44,
`--isolated`; thêm `--browser` cho header ẩn khi cuộn xuống, hiện khi cuộn lên), storefront-top (giai đoạn 44.1,
`--isolated`; thêm `--browser` cho navbar là phần trên cùng của trang), admin-vehicles (thêm `--browser` từ giai đoạn 47 cho
nút Ẩn/Hiện dòng xe), admin-dashboard-charts (giai đoạn 48, `--isolated`; thêm `--browser` cho biểu đồ trang Tổng quan),
product-card-click (giai đoạn 53, `--isolated`; thêm `--browser` cho bấm/chạm mọi vị trí trên thẻ sản phẩm, nút tim, bàn
phím), admin-return-state (giai đoạn 54, `--isolated`; sau thao tác ở trang quản trị Hãng / Dòng xe, Sản phẩm, Danh mục
thì quay về đúng trang đang xem), order-cancel (giai đoạn 55, `--isolated`; khách hủy đơn chờ xác nhận và hoàn kho; chạy trên DB
tạm `phutung_test` tạo bằng mysqldump rồi DROP, dừng nếu `phutung_test` đã có sẵn), phase56-fixes (giai đoạn 56, `--isolated`; mã phiên bản CSS/JS trang quản trị, cookie phiên, .htaccess, xóa ảnh cũ khi thay ảnh, footer "Liên hệ", thông báo Hãng / Dòng xe), phase58-base-url (giai đoạn 58, không DB, không server; đường dẫn gốc `APP_BASE_URL` tự suy ra, không còn tên thư mục cố định trong mã, hướng dẫn cài đặt), phase59-an-hien (giai đoạn 59, `--isolated`; quản trị chỉ Ẩn/Hiện hãng xe, dòng xe, sản phẩm, danh mục, không Xóa; sản phẩm ẩn hoặc thuộc danh mục ẩn biến khỏi trang bán hàng, giỏ, đặt hàng, yêu thích; phân trang quản trị `1 2 3 .. 110 →`; DB tạm sao chép cấu trúc DB thật đã có cột is_hidden), order-code (giai đoạn 60, không DB; mã đơn hiển thị `DH000082`, `OrderCode::format` / `parse`, quét `scr/` không còn mã đơn dạng `#<id>`), record-code (giai đoạn 61, không DB; mã hiển thị `KH` / `SP` / `DM` / `HX` / `DX` + 6 chữ số, `RecordCode::format` / `parse`) và vehicle-compatibility-schema. Giai đoạn 62 ("Mua ngay" không thêm vào giỏ, danh sách thanh toán riêng `checkout_items`, ô chọn trong giỏ, `actions/cart-checkout.php`) được kiểm trong cart-mvc và checkout-mvc (chạy qua product-management). Chạy cả bộ test theo từng nhóm nhỏ và kiểm tra `mysqladmin -uroot ping` giữa các file: chạy liền 58 file trong một vòng lặp từng làm máy hết tài nguyên và MySQL bị tắt đột ngột (giai đoạn 59). Chat có thêm chế độ trình duyệt thật (Edge headless, Node 22+):
`D:/xampp/php/php.exe tests/storefront-admin-chat.php --isolated --chat-browser`.

Lệnh thứ hai là entrypoint CLI thay thế chạy cùng toàn bộ harness, không chỉ 91 assertion
kiến trúc. Các suite auth/cart/checkout/Admin là file được harness nạp; không gọi riêng
khi chưa có fixture. Không có file architecture-final.php trùng suite sau chuẩn hóa tên.

## Cô lập và dọn dữ liệu

Harness đọc config và SHOW CREATE TABLE của DB hiện hành, tạo motoparts_test_<random>,
bản sao PHP/session dưới thư mục tạm và PHP built-in server loopback. Mọi tài khoản,
đơn, upload thử nằm trong đó. finally dừng server, drop đúng DB đã tạo và dọn đúng thư
mục tạm. Worker race dùng DB thử. Schema installer tạo motoparts_schema_<random> riêng,
so sánh DDL với DB thật trước khi import, xác nhận 13 bảng rỗng và dọn trong finally.
Harness sao chép cấu trúc từ DB thật; bảng nào test cần thêm vào DB tạm thì lấy đúng câu CREATE TABLE trong
database/database-schema.sql qua `tests/fixtures/schema-table.php` (không còn đọc docs/migrations).
Không import schema vào database thật; không copy dữ liệu người dùng làm fixture.

Tài khoản DB chạy harness cần CREATE/DROP database và quyền đọc thông tin khóa InnoDB.
Nếu tiến trình bị kill hoặc mất điện, finally có thể không chạy; chỉ dọn DB/thư mục
motoparts_test/motoparts_schema do lần kiểm tra đó tạo sau khi xác minh tên. Không reset
phutung_xemay. Không chạy các fixture endpoint trên website thật.

## Phạm vi

- Admin product/category/customer/order/dashboard: quyền, CSRF, input, lọc/tìm kiếm,
  pagination, upload/cleanup, doanh thu completed, giá lịch sử và trạng thái sidebar.
- Auth: hash, generic login error, fixation, public session whitelist, login bỏ giỏ ẩn danh
  và gán cart_owner, logout xóa cart, role giả/user đã xóa, UNIQUE email với hai kết nối.
- Cart/checkout: chỉ customer đăng nhập (guest 302 tới login, Admin 403), CSRF, stock, snapshot
  tiền, transaction/rollback/FOR UPDATE, request lặp token, receipt và cạnh tranh tồn kho.
- History: owner-bound SQL, 404 đồng nhất, guest không lẫn, escape HTML và ảnh thiếu.
- Kiến trúc: entrypoint mỏng, frontend không SQL/POST, guard nội bộ, không wrapper,
  schema-only đúng DDL/index/FK/enum/collation và import an toàn.

Apache-security dùng probe PHP/PNG vô hại trong scr/_httpcheck_<random>, sao chép quy
tắc upload vào probe và dọn tất cả trong finally. Không ghi vào thư mục ảnh người dùng
hoặc DB. Nó kiểm tra Apache thật; built-in server không đọc .htaccess.

## Kết quả

Baseline trước giai đoạn 14: 1085/1085. Phiên trước đạt tạm 1163/1163.
Sau thêm xác minh schema, chạy lại ngày 05/10/2026: **1176/1176**; 91 assertion kiến trúc
cuối = 78 đã có + 13 schema. Apache-security riêng: **13/13**. Không cộng các lần chạy
lặp cùng harness để thổi số kiểm tra. Kết quả lint/HTTP/link/asset chi tiết ở
[báo cáo giai đoạn 14](lich-su/MVC-PHASE-14.md).

### Baseline 02/12/2026 (sau giai đoạn 48 – biểu đồ trang Tổng quan)

Không ghi DB thật. PHP lint 192/192; `node --check` 28/28; `git diff --check` đạt. So với baseline 47:

- admin-dashboard-charts **31/31** (mới); `--browser` **32 / 29**.
- money-format **87/87** (68 → 87: `MotoPartsMoney.short()` / `integer()`).
- architecture-finalization **1856/1856**; final-handover **578/578**; vehicle-compatibility-schema **21/21**.
- Tổng các suite **3407/3407**.

Snapshot tạo lại (khác đúng `Dashboard.php`, `DashboardController.php`, `admin/dashboard/index.php`, `money.js`; mới
`admin-dashboard-charts.js`). Chi tiết: [giai đoạn 48](lich-su/MVC-PHASE-48.md).

### Baseline 02/12/2026 (sau giai đoạn 47 – ẩn / hiện dòng xe)

Không ghi DB thật (người dùng tự nhập migration 47). PHP lint 191/191; `node --check` 26/26; `git diff --check` đạt.
So với baseline 44.4–44.6:

- admin-vehicles **56/56** (35 → 56: ẩn/hiện, CSRF/quyền, menu và bộ lọc cửa hàng, form sản phẩm, gợi ý "Ẩn" khi chặn
  xóa); `--browser` **59 / 25** (mới).
- architecture-finalization **1856/1856**; final-handover **573/573** (+5: file mới của giai đoạn 47);
  vehicle-compatibility-schema **21/21**.
- Tổng các suite **3352/3352**.

Snapshot tạo lại (khác đúng `Vehicle.php`, `VehicleController.php`, `StorefrontProduct.php`,
`admin/vehicles/index.php`, `admin/products/form.php`). Chi tiết: [giai đoạn 47](lich-su/MVC-PHASE-47.md).

### Baseline 25/11/2026 (sau giai đoạn 44.4–44.6 – trang quản trị: bỏ nút "Xem trang bán hàng", căn nút lọc đơn hàng, bỏ cột điện thoại)

Không ghi DB thật. PHP lint 191/191; `node --check` 25/25; `git diff --check` đạt. So với baseline 44.3:

- architecture-finalization **1856/1856** (+1: bảng khách hàng 7 cột).
- home-navbar-admin `--browser` **51 / 67** (+2: nút "Lọc", "Xóa bộ lọc" thẳng hàng, chế độ tối và sáng).
- `header-scroll --browser` **12 / 35** (không đổi số; sửa chờ cuộn mượt dừng hẳn mới đo).
- final-handover **568/568**.
- Tổng các suite **3326/3326**.
- `--navbar-browser` / `--favorites-browser`: **1858 / 450**, **1858 / 468**.

Snapshot tạo lại (khác đúng `admin/header.php`, `admin/orders/index.php`, `admin/customers/index.php`). Chi tiết:
[44.4](lich-su/MVC-PHASE-44.4.md), [44.5](lich-su/MVC-PHASE-44.5.md), [44.6](lich-su/MVC-PHASE-44.6.md).

### Baseline 24/11/2026 (sau giai đoạn 44.3 – bỏ ô số điện thoại ở trang Đăng ký)

Không ghi DB thật. PHP lint 191/191; `node --check` 25/25; `git diff --check` đạt. So với baseline 44.2:

- phone-password **60/60**, `--browser` **61 / 18**.
- architecture-finalization **1855/1855** (form Đăng ký ít hơn 1 ô nên vòng lặp "ô có nhãn" ít hơn 1 lượt).
- final-handover **560/560**.
- Tổng các suite **3317/3317**.
- `--navbar-browser` / `--favorites-browser`: **1857 / 450**, **1857 / 468**.

Snapshot tạo lại (khác đúng `UserAuth.php`, `AuthService.php`). Chi tiết: [giai đoạn 44.3](lich-su/MVC-PHASE-44.3.md).

### Baseline 24/11/2026 (sau giai đoạn 44.2 – bỏ link "Khám phá sản phẩm" ở trang chủ)

Không ghi DB thật. PHP lint 191/191; `git diff --check` đạt. So với baseline 44.1:

- home-navbar-admin **50/50** (thêm 1), `--browser` **51 / 65**.
- final-handover **558/558** (thêm 2 do có thêm báo cáo giai đoạn).
- Tổng các suite **3314/3314**.
- architecture-finalization, storefront-top, vietnamese-ui không đổi.

Snapshot không đổi. Chi tiết: [giai đoạn 44.2](lich-su/MVC-PHASE-44.2.md).

### Baseline 24/11/2026 (sau giai đoạn 44.1 – bỏ dải thương hiệu trên cùng)

Không ghi DB thật. PHP lint 191/191; `node --check` 25/25; `git diff --check` đạt. So với baseline 44:

- storefront-top (mới) **14/14**, `--browser` **15 / 12**.
- architecture-finalization **1856/1856** (không đổi).
- final-handover **556/556**.
- Tổng các suite **3311/3311**.
- `--navbar-browser` / `--favorites-browser` không đổi: **1858 / 450**, **1858 / 468**.
- `order-product-links --browser` không đổi số (14 / 8); đã sửa test chập chờn khi cuộn mượt.

Snapshot không đổi. Chi tiết: [giai đoạn 44.1](lich-su/MVC-PHASE-44.1.md).

### Baseline 23/11/2026 (sau giai đoạn 44 – header ẩn khi cuộn xuống, hiện khi cuộn lên)

Không ghi DB thật. PHP lint 190/190; `node --check` 24/24; `git diff --check` đạt. So với baseline 43:

- header-scroll (mới) **11/11**, `--browser` **12 / 35**.
- architecture-finalization **1856/1856** (không đổi).
- final-handover **550/550**.
- Tổng các suite **3291/3291**.
- `--navbar-browser` / `--favorites-browser` không đổi: **1858 / 450**, **1858 / 468**.

Snapshot tạo lại: khác đúng 1 file mới `scr/assets/js/navbar-scroll.js`. Chi tiết: [giai đoạn 44](lich-su/MVC-PHASE-44.md).

### Baseline 23/11/2026 (sau giai đoạn 43 – biểu tượng tab trình duyệt)

Không ghi DB thật. PHP lint 189/189; `node --check` 22/22; `git diff --check` đạt. So với baseline 42.2:

- favicon (mới) **38/38**, `--browser` **39 / 5**.
- architecture-finalization **1856/1856** (+1: check "không SQL/POST" cho partial mới `frontend/includes/favicon.php`).
- final-handover **544/544**.
- Tổng các suite **3274/3274**.
- `--navbar-browser` / `--favorites-browser`: **1858 / 450**, **1858 / 468**.

Snapshot tạo lại: khác đúng `admin/header.php` và 8 file ảnh favicon mới. Chi tiết: [giai đoạn 43](lich-su/MVC-PHASE-43.md).

### Baseline 23/11/2026 (sau giai đoạn 42.1/42.2 – thẻ không còn nút giỏ hàng, link trong giỏ hàng)

Không ghi DB thật. PHP lint 187/187; `node --check` 21/21; `git diff --check` đạt. So với baseline 42:

- product-card-cart (mới, 42.1) **10/10**, `--browser` **11 / 15**.
- cart-links (mới, 42.2) **12/12**, `--browser` **13 / 9**.
- architecture-finalization **1855/1855**: giảm 4 check sinh theo từng form, vì thẻ không còn form `add_cart`.
- final-handover **538/538**.
- Tổng các suite **3229/3229**.
- `--navbar-browser` / `--favorites-browser`: **1857 / 450**, **1857 / 468**.

Snapshot tạo lại: khác đúng các file `scr` đã sửa. Chi tiết: [giai đoạn 42](lich-su/MVC-PHASE-42.md).

### Baseline 24/11/2026 (sau giai đoạn 42 – link sản phẩm trong chi tiết đơn)

Không ghi DB thật. PHP lint 185/185; `node --check` 19/19; `git diff --check` đạt. So với baseline 41: order-product-links
(mới) **13/13**, `--browser` **14 / 8**; final-handover **528/528**; tổng các suite **3197/3197**. Các suite và chế độ
trình duyệt khác không đổi. Snapshot tạo lại: khác đúng 4 file `scr` đã sửa. Chi tiết: [giai đoạn 42](lich-su/MVC-PHASE-42.md).

### Baseline 24/11/2026 (sau giai đoạn 41 – thẻ sản phẩm ở trang yêu thích)

Không ghi DB thật. PHP lint 184/184; `node --check` 18/18; `git diff --check` đạt. So với baseline 39: favorites-card
(mới) **10/10**, `--browser` **11 / 13**; money-format 68/68 (kiểm tra số view cập nhật); final-handover **524/524**;
tổng các suite **3180/3180**. Các chế độ trình duyệt khác không đổi. Snapshot tạo lại (chỉ thêm ảnh sản phẩm người
dùng tự thêm). Chi tiết: [giai đoạn 41](lich-su/MVC-PHASE-41.md).

### Baseline 24/11/2026 (sau giai đoạn 39 – số điện thoại 10 số, mật khẩu 6–64 ký tự)

Không ghi DB thật (chỉ SELECT đếm số điện thoại sai chuẩn: 0). PHP lint 183/183; `node --check` 17/17; `git diff --check` đạt.

| Lệnh | 38.2 | 39 |
|---|---|---|
| phone-password.php `--isolated` (mới) | — | **58/58** |
| phone-password.php `--isolated --browser` (PHP / Edge tiếng Anh) | — | **59 / 17** |
| final-handover.php `--isolated` | 512/512 | **520/520** |
| **Tổng các suite** | 3100/3100 | **3166/3166** |

Các suite và chế độ trình duyệt khác không đổi số (vietnamese-ui `--browser` 57/49 với 3 thông báo cập nhật).
Snapshot tạo lại: khác đúng các file `scr` đã sửa/thêm. Chi tiết: [giai đoạn 39](lich-su/MVC-PHASE-39.md).

### Baseline 24/11/2026 (sau giai đoạn 38.2 – navbar storefront trở lại dạng chữ)

Không ghi DB thật. PHP lint 180/180; `node --check` 16/16; `git diff --check` đạt. So với baseline 38: chỉ phần C của
home-navbar-admin (PHP 49, trình duyệt 65) được viết lại cho navbar chữ, cùng số; final-handover **512/512**; tổng các
suite **3100/3100**. Các chế độ trình duyệt không đổi: navbar 1857/450, favorites 1857/468, bộ chọn xe 94/74,
chat 27, vietnamese-ui 57/49. Snapshot không đổi. Chi tiết: [giai đoạn 38, mục 38.2](lich-su/MVC-PHASE-38.md).

### Baseline 24/11/2026 (sau giai đoạn 38 – trang chủ có sản phẩm, navbar icon, nút quản trị)

Không ghi DB thật. PHP lint 180/180; `node --check` 16/16; `git diff --check` đạt. So với baseline 37:

| Lệnh | 37 | 38 |
|---|---|---|
| home-navbar-admin.php `--isolated` (mới) | — | **49/49** |
| home-navbar-admin.php `--isolated --browser` (PHP / Edge) | — | **50 / 65** |
| architecture-finalization.php `--isolated` | 1853/1853 | **1855/1855** |
| final-handover.php `--isolated` | 492/492 | **506/506** |
| **Tổng các suite** | 3029/3029 | **3094/3094** |
| `--navbar-browser` / `--favorites-browser` (PHP / trình duyệt) | 1855 / 450; 1855 / 468 | **1857 / 450; 1857 / 468** |

Bộ chọn xe `--browser` 94/74, chat 27, vietnamese-ui `--browser` 57/49, money-format 68/68 không đổi. Navbar mở rộng
từ 1200px nên các test trình duyệt navbar dùng mốc 1200. Snapshot tạo lại: khác đúng các file `scr` đã sửa/thêm.
Chi tiết: [giai đoạn 38](lich-su/MVC-PHASE-38.md).

### Baseline 24/11/2026 (sau giai đoạn 37 – toàn bộ website bằng tiếng Việt)

Không ghi DB thật. PHP lint 178/178; `node --check` 14/14; `git diff --check` đạt. So với baseline 36:

| Lệnh | 36 | 37 |
|---|---|---|
| vietnamese-ui.php `--isolated` (mới) | — | **56/56** |
| vietnamese-ui.php `--isolated --browser` (PHP / Edge `--lang=en-US`) | — | **57 / 49** |
| apache-security.php (+2 trang lỗi tiếng Việt) | 13/13 | **15/15** |
| final-handover.php `--isolated` | 485/485 | **492/492** |
| **Tổng các suite** | 2964/2964 | **3029/3029** |

Các suite khác không đổi (architecture-finalization 1853/1853, money-format 68/68, date-format 50/50, chat 104/104,
navbar 1855/450, favorites 1855/468, bộ chọn xe 94/74, chat trình duyệt 27). Snapshot tạo lại: khác đúng các file `scr`
đã sửa/thêm. Chi tiết: [giai đoạn 37](lich-su/MVC-PHASE-37.md).

### Baseline 24/11/2026 (sau giai đoạn 36 – định dạng ngày dd/mm/yyyy)

Không ghi DB thật. PHP lint 177/177; `node --check` 12/12; `git diff --check` đạt. So với baseline 35.2:

| Lệnh | 35.2 | 36 |
|---|---|---|
| date-format.php (mới, không DB) | — | **50/50** |
| architecture-finalization.php `--isolated` (+23 kiểm tra ngày) | 1830/1830 | **1853/1853** |
| final-handover.php `--isolated` | 476/476 | **485/485** |
| **Tổng các suite** | 2882/2882 | **2964/2964** |
| `--navbar-browser` (PHP / trình duyệt) | 1832 / 439 | **1855 / 450** |
| `--favorites-browser` (PHP / trình duyệt) | 1832 / 457 | **1855 / 468** |

storefront-vehicle-selector 93/93, `--browser` 94/74, chat 27/27, money-format 68/68 không đổi. Snapshot tạo lại: khác
đúng các file `scr` đã sửa/thêm. Chi tiết: [giai đoạn 36](lich-su/MVC-PHASE-36.md).

### Baseline 24/11/2026 (sau giai đoạn 35.1–35.2 – ô nhập giá admin, tìm đơn theo số điện thoại)

Không ghi DB thật. PHP lint 174/174; `node --check` 11/11; `git diff --check` đạt. So với baseline 35:

| Lệnh | 35 | 35.2 |
|---|---|---|
| money-format.php (+33 kiểm tra `Money::parse` / `input`) | 35/35 | **68/68** |
| architecture-finalization.php `--isolated` (+16 sản phẩm admin, +19 đơn hàng admin) | 1795/1795 | **1830/1830** |
| final-handover.php `--isolated` | 473/473 | **476/476** |
| **Tổng các suite** | 2811/2811 | **2882/2882** |
| `--navbar-browser` (PHP / trình duyệt) | 1797 / 439 | **1832 / 439** |
| `--favorites-browser` (PHP / trình duyệt) | 1797 / 457 | **1832 / 457** |

storefront-vehicle-selector 93/93, `--browser` 94/74, chat 27/27 không đổi. Snapshot tạo lại sau mỗi bước: khác đúng
các file `scr` đã sửa. Chi tiết: [giai đoạn 35 – mục 35.1](lich-su/MVC-PHASE-35.md#phase-351),
[35.2](lich-su/MVC-PHASE-35.md#phase-352).

### Baseline 22/11/2026 (sau giai đoạn 35 – định dạng giá tiền thống nhất)

Không ghi DB thật. PHP lint 174/174; `node --check` 11/11; `git diff --check` đạt. So với baseline 34:

| Lệnh | 34 | 35 |
|---|---|---|
| money-format.php (mới, không DB) | — | **35/35** |
| architecture-finalization.php `--isolated` (+11 kiểm tra quét HTML) | 1784/1784 | **1795/1795** |
| final-handover.php `--isolated` | 463/463 | **473/473** |
| **Tổng các suite** | 2755/2755 | **2811/2811** |
| `--navbar-browser` (PHP / trình duyệt) | 1786 / 439 | **1797 / 439** |
| `--favorites-browser` (PHP / trình duyệt) | 1786 / 457 | **1797 / 457** |

storefront-vehicle-selector 93/93, `--browser` 94/74, chat 27/27 không đổi. Snapshot tạo lại: khác đúng các file `scr`
đã sửa (thêm `Money.php`, `money.js`). Chi tiết: [giai đoạn 35](lich-su/MVC-PHASE-35.md).

### Baseline 22/11/2026 (sau giai đoạn 34 – nút "Mua ngay")

Không ghi DB thật. PHP lint 172/172; `node --check` 10/10; `git diff --check` đạt. So với baseline 32.6:

| Lệnh | 32.6 | 34 |
|---|---|---|
| architecture-finalization.php `--isolated` (+21 kiểm tra cart-mvc) | 1763/1763 | **1784/1784** |
| final-handover.php `--isolated` | 459/459 | **463/463** |
| **Tổng các suite `--isolated`** | 2730/2730 | **2755/2755** |
| `--navbar-browser` (PHP / trình duyệt) | 1765 / 429 | **1786 / 439** |
| `--favorites-browser` (PHP / trình duyệt) | 1765 / 447 | **1786 / 457** |

storefront-vehicle-selector 93/93, `--browser` 94/74, chat 27/27 không đổi. Snapshot tạo lại: khác đúng
`CartController.php`, `ProductController.php`. Chi tiết: [giai đoạn 34](lich-su/MVC-PHASE-34.md).

### Baseline 22/11/2026 (sau giai đoạn 32.4–32.6 – navbar đồng bộ, bỏ khối "Xe tương thích", bỏ "× Bỏ lọc xe")

Không ghi DB thật. PHP lint 172/172; `node --check` 10/10; `git diff --check` đạt. So với baseline 32.3:

| Lệnh | 32.3 | 32.6 |
|---|---|---|
| architecture-finalization.php `--isolated` | 1749/1749 | **1763/1763** |
| final-handover.php `--isolated` | 444/444 | **459/459** |
| **Tổng các suite `--isolated`** | 2701/2701 | **2730/2730** |
| `--navbar-browser` (PHP / trình duyệt) | 1751 / 408 | **1765 / 429** |
| `--favorites-browser` (PHP / trình duyệt) | 1751 / 426 | **1765 / 447** |

storefront-vehicle-selector 93/93, `--browser` 94/74, chat 27/27 không đổi. Snapshot tạo lại: khác đúng
`ProductController.php`, `StorefrontProduct.php`. Chi tiết: [giai đoạn 32 – mục 32.4](lich-su/MVC-PHASE-32.md#phase-324),
[32.5](lich-su/MVC-PHASE-32.md#phase-325), [32.6](lich-su/MVC-PHASE-32.md#phase-326).

### Baseline 20/11/2026 (sau giai đoạn 32.3 – link "Đăng nhập"/"Đăng ký" dạng chữ)

Như baseline 32.2, chỉ khác: architecture-finalization **1749/1749** (+1 kiểm tra storefront-ui), final-handover
**444/444**, tổng suite **2701/2701**; `--navbar-browser` PHP 1751, trình duyệt **408/408**; `--favorites-browser`
PHP 1751, trình duyệt **426/426** (+18 kiểm tra storefront-ui-browser). Lint 172/172, `node --check` 10/10,
`git diff --check` đạt; snapshot không đổi. Chi tiết: [giai đoạn 32 – mục 32.3](lich-su/MVC-PHASE-32.md#phase-323).

### Baseline 20/11/2026 (sau giai đoạn 32.2 – link "Xem tất cả sản phẩm" không gạch chân)

Như baseline 33, chỉ khác: final-handover **441/441** (link tài liệu mới), tổng suite **2697/2697**; chế độ
`--browser` của bộ chọn xe PHP 94/94, trình duyệt **74/74** (thêm 1 kiểm tra mỗi cỡ màn hình). Lint 172/172,
`node --check` 10/10, `git diff --check` đạt; snapshot không đổi. Chi tiết:
[giai đoạn 32 – mục 32.2](lich-su/MVC-PHASE-32.md#phase-322).

### Baseline 20/11/2026 (sau giai đoạn 33 – tìm kiếm sản phẩm gần đúng)

Không ghi DB thật. PHP lint **172/172** (thêm file test mới); `node --check` 10/10; `git diff --check` đạt.
So với baseline 32.1 chỉ khác:

| Lệnh | 32.1 | 33 |
|---|---|---|
| storefront-search.php `--isolated` (mới) | — | **39/39** |
| final-handover.php `--isolated` | 438/438 | **440/440** |
| architecture-finalization.php (giữ 1748; kiểm tra "Catalog partial name" đổi kỳ vọng 9 → 29, xem giai đoạn 33) | 1748/1748 | 1748/1748 |
| **Tổng các suite `--isolated`** | 2655/2655 | **2696/2696** |

Các suite khác và 4 chế độ trình duyệt không đổi (navbar 390, favorites 408, bộ chọn xe 94/70, chat 27).
Snapshot `storefront-ui-protected.json` tạo lại: khác đúng `StorefrontProduct.php`. Chi tiết:
[giai đoạn 33](lich-su/MVC-PHASE-33.md).

### Baseline 20/11/2026 (sau giai đoạn 32.1 – tiêu đề trang sản phẩm theo xe)

Như baseline 32, chỉ khác: final-handover **438/438** (link tài liệu mới), tổng suite **2655/2655**; chế độ
`--browser` của bộ chọn xe PHP 94/94, trình duyệt **70/70**. storefront-vehicle-selector giữ 93/93 (kiểm tra
`#vehicle-active` đổi sang tiêu đề). Lint 171/171, `node --check` 10/10, `git diff --check` đạt. Snapshot tạo
lại: khác đúng `ProductController.php`. Chi tiết: [giai đoạn 32 – mục 32.1](lich-su/MVC-PHASE-32.md#phase-321).

### Baseline 20/11/2026 (sau giai đoạn 32 – menu tab hãng xe, chip loại phụ tùng)

Menu "Sản phẩm" thành tab hãng xe + lưới dòng xe; loại phụ tùng thành hàng chip trên `products.php`. Không ghi
DB thật. PHP lint **171/171**; `node --check` 10/10; `git diff --check` đạt. So với baseline 31.1 chỉ khác:

| Lệnh | 31.1 | 32 |
|---|---|---|
| storefront-vehicle-selector.php `--isolated` | 88/88 | **93/93** |
| final-handover.php `--isolated` | 425/425 | **434/434** |
| **Tổng các suite `--isolated`** | 2637/2637 | **2651/2651** |
| `storefront-vehicle-selector.php --isolated --browser` (PHP / trình duyệt) | 89 / 70 | **94 / 66** |

Các suite và chế độ trình duyệt khác không đổi (navbar 390, favorites 408, chat 27). Snapshot
`storefront-ui-protected.json` tạo lại: khác đúng `StorefrontProduct.php`, `ProductController.php`,
`navbar-menu.js`. Chi tiết và lý do số kiểm tra trình duyệt giảm: [giai đoạn 32](lich-su/MVC-PHASE-32.md).

### Baseline 19/11/2026 (sau giai đoạn 31.1 – bỏ số lượng trong menu "Sản phẩm")

Như baseline 31 bên dưới, chỉ khác: storefront-vehicle-selector **88/88** (thêm 1 kiểm tra menu không còn số
lượng), final-handover **425/425** (link tới mục 31.1), tổng suite **2637/2637**; chế độ `--browser` của bộ chọn xe PHP 89/89, trình duyệt 70/70. Lint 171/171,
`node --check` 10/10, `git diff --check` đạt; các suite và chế độ trình duyệt khác không đổi. Snapshot
`storefront-ui-protected.json` không đổi. Chi tiết: [giai đoạn 31 – mục 31.1](lich-su/MVC-PHASE-31.md#phase-311).

### Baseline 19/11/2026 (sau giai đoạn 31 – menu "Sản phẩm" 3 bước)

Menu "Sản phẩm" 3 bước; bỏ khu vực "Theo loại phụ tùng" và code chỉ phục vụ nó. Không ghi DB thật.
PHP lint **171/171**; `node --check` 10 file JS/MJS: đạt; `git diff --check`: đạt. Mỗi suite chạy một lần:

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness) | **1748/1748** |
| admin-vehicles.php | 35/35 |
| admin-product-compatibility.php | 30/30 |
| storefront-vehicle-selector.php | **87/87** |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php | **424/424** |
| vehicle-compatibility-schema.php | 21/21 |
| **Tổng** | **2635/2635** |

| Chế độ trình duyệt | PHP | Trình duyệt |
|---|---|---|
| `storefront-navbar-search.php --isolated --navbar-browser` | 1750/1750 | 390/390 |
| `storefront-favorites.php --isolated --favorites-browser` | 1750/1750 | 408/408 |
| `storefront-vehicle-selector.php --isolated --browser` | 88/88 | **70/70** |
| `storefront-admin-chat.php --isolated --chat-browser` | 107/107 | 27/27 |

- **storefront-vehicle-selector 90 → 87:** phần menu 31 → 28 (bỏ kiểm tra khu vực "Theo loại phụ tùng", thêm kiểm
  tra dữ liệu bước 3, link 3 tham số, dòng xe khác hãng, số truy vấn, view không truy cập DB).
- **Trình duyệt bộ chọn xe 48 → 70:** 4 cỡ màn hình (thêm 1200px); máy tính 3 cột, điện thoại 3 màn; thêm kiểm tra
  lỗi console, request ra ngoài (CDN) và tài nguyên của menu.
- **final-handover 414 → 424:** 10 link tài liệu mới (mục lục, 6 ảnh, liên kết 30B/31/TESTING).
- **Snapshot:** `storefront-ui-protected.json` tạo lại sau khi rà soát, khác đúng `StorefrontProduct.php`,
  `ProductController.php`, `View.php`, `navbar-menu.js`.

Chi tiết: [giai đoạn 31](lich-su/MVC-PHASE-31.md).

### Baseline 15/11/2026 (sau giai đoạn 30B – mega menu "Sản phẩm")

Sửa `StorefrontProduct::categories()` (thêm số sản phẩm), `navbar.php`, `navbar-menu.js`, `style.css`; viết lại
phần menu của 2 test bộ chọn xe. Không ghi DB thật. PHP lint **171/171**; `node --check` 10 file JS/MJS: đạt;
`git diff --check`: đạt. Mỗi suite chạy một lần, đều đạt ngay lượt đầu:

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness) | **1748/1748** |
| admin-vehicles.php | 35/35 |
| admin-product-compatibility.php | 30/30 |
| storefront-vehicle-selector.php | **90/90** |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php | **414/414** |
| vehicle-compatibility-schema.php | 21/21 |
| **Tổng** | **2628/2628** |

| Chế độ trình duyệt | PHP | Trình duyệt |
|---|---|---|
| `storefront-navbar-search.php --isolated --navbar-browser` | 1750/1750 | 390/390 |
| `storefront-favorites.php --isolated --favorites-browser` | 1750/1750 | 408/408 |
| `storefront-vehicle-selector.php --isolated --browser` | 91/91 | **48/48** |
| `storefront-admin-chat.php --isolated --chat-browser` | 107/107 | 27/27 |

- **storefront-vehicle-selector 86 → 90:** phần menu viết lại theo mega menu, 27 → 31 kiểm tra (bảng đối chiếu
  trong tài liệu giai đoạn).
- **Trình duyệt bộ chọn xe 52 → 48:** mỗi cỡ màn hình 16 kiểm tra; bớt các bước mở/đóng từng tầng flyout
  bằng phím vì không còn tầng lồng.
- **final-handover 409 → 414:** thêm 5 link tài liệu (30A ↔ 30B, mục lục, TESTING → 30B); 4 link tới
  `docs/menu-preview/` đã đổi thành chữ thường khi xóa thư mục, không được tính trong lần đếm 409.
- **Snapshot:** `storefront-ui-protected.json` tạo lại sau khi rà soát, khác đúng `navbar-menu.js` và
  `StorefrontProduct.php`.

Chi tiết: [giai đoạn 30B](lich-su/MVC-PHASE-30B.md).

### Baseline 15/11/2026 (sau giai đoạn 29 – bỏ hãng xe SYM trên DB thật)

DB thật `phutung_xemay` đã chạy `docs/maintenance/remove-brand-sym.sql` (sao lưu trước): 3 hãng,
19 dòng xe, 83 liên kết sản phẩm–dòng, 21 sản phẩm, 12 sản phẩm có xe. Không đổi schema, code hay test.
PHP lint **171/171**; `node --check` 10 file JS/MJS: đạt; `git diff --check`: đạt. Mỗi suite chạy một lần:

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness) | **1748/1748** |
| admin-vehicles.php | 35/35 |
| admin-product-compatibility.php | 30/30 |
| storefront-vehicle-selector.php | 86/86 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php | **409/409** |
| vehicle-compatibility-schema.php | 21/21 |
| **Tổng** | **2619/2619** |

| Chế độ trình duyệt | PHP | Trình duyệt |
|---|---|---|
| `storefront-navbar-search.php --isolated --navbar-browser` | 1750/1750 | 390/390 |
| `storefront-favorites.php --isolated --favorites-browser` | 1750/1750 | 408/408 |
| `storefront-vehicle-selector.php --isolated --browser` | 87/87 | 52/52 |
| `storefront-admin-chat.php --isolated --chat-browser` | 107/107 | 27/27 |

- **final-handover 405 → 409:** thêm 4 kiểm tra link tài liệu (2 trong MVC-PHASE-29, 1 dòng mục lục,
  1 link tới giai đoạn 29 trong file này). Các suite khác không đổi vì chạy trên DB tạm tự tạo dữ liệu xe.

Chi tiết: [giai đoạn 29](lich-su/MVC-PHASE-29.md).

### Baseline 15/11/2026 (sau giai đoạn 28 – dọn file thừa, tài liệu lịch sử vào `docs/lich-su/`)

Không đổi code chạy, không ghi DB thật. PHP lint **171/171**; `node --check` 10 file JS/MJS: đạt;
`git diff --check`: đạt. Mỗi suite chạy một lần:

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness) | **1748/1748** |
| admin-vehicles.php | 35/35 |
| admin-product-compatibility.php | 30/30 |
| storefront-vehicle-selector.php | 86/86 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php (chạy lại sau khi hoàn tất tài liệu) | **405/405** |
| vehicle-compatibility-schema.php | 21/21 |
| **Tổng** | **2615/2615** |

| Chế độ trình duyệt | PHP | Trình duyệt |
|---|---|---|
| `storefront-navbar-search.php --isolated --navbar-browser` | 1750/1750 | 390/390 |
| `storefront-favorites.php --isolated --favorites-browser` | 1750/1750 | 408/408 |
| `storefront-vehicle-selector.php --isolated --browser` | 87/87 | 52/52 |
| `storefront-admin-chat.php --isolated --chat-browser` | 107/107 | 27/27 |

- **final-handover 351 → 405:** chỉ đổi kiểm tra link tài liệu. Bỏ 4 (file `docs/superpowers` đã xóa,
  2 link tới file đã xóa trong MVC-PHASE-14), thêm 54 link của `docs/lich-su/README.md`, 3 link của
  `MVC-PHASE-28.md` và 1 link mới trong file này. Lượt đầu (trước khi viết xong tài liệu) đạt 403/403.
- **Snapshot:** `storefront-ui-protected.json` tạo lại sau khi rà soát: 266 → 146 mục, khác đúng 120
  file đã xóa (90 AdminLTE, 12 `.gitkeep`, 18 ảnh không dùng), không mục nào thêm hay đổi hash.
- Chi tiết: [giai đoạn 28](lich-su/MVC-PHASE-28.md).

### Baseline 15/11/2026 (sau giai đoạn 26.1 – xóa khung "Tìm phụ tùng theo xe")

Môi trường và DB thật như giai đoạn 26 (13 bảng). Lần này không ghi gì vào DB thật.

Kiểm tra tĩnh:
- PHP lint các file đang có: **171/171**, giảm 2 vì đã xóa `VehicleSelectorController.php` và
  `pages/vehicle-options.php`.
- `node --check` 10 file JS/MJS: đạt.
- `git diff --check`: đạt.

Mỗi suite chạy một lần:

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness) | **1748/1748** |
| admin-vehicles.php | 35/35 |
| admin-product-compatibility.php | 30/30 |
| storefront-vehicle-selector.php | 86/86 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php (chạy lại sau khi thêm MVC-PHASE-26.1.md) | 351/351 |
| vehicle-compatibility-schema.php | 21/21 |
| **Tổng** | **2561/2561** |

Chế độ trình duyệt:

| Lệnh | PHP | Trình duyệt |
|---|---|---|
| `storefront-navbar-search.php --isolated --navbar-browser` | 1750/1750 | 390/390 |
| `storefront-favorites.php --isolated --favorites-browser` | 1750/1750 | 408/408 |
| `storefront-vehicle-selector.php --isolated --browser` | 87/87 | 52/52 |
| `storefront-admin-chat.php --isolated --chat-browser` | 107/107 | 27/27 |

Thay đổi số kiểm tra so với baseline 26:
- **Harness 1755 → 1748:** bỏ 7 kiểm tra mà đối tượng đã bị xóa:
  - 2 kiểm tra theo từng file của entrypoint `vehicle-options.php`;
  - 3 kiểm tra label của 3 ô select;
  - 2 kiểm tra riêng cho form `vehicle-form`.

  Nhánh cho phép riêng `vehicle-form` trong `storefront-ui.php` đã bỏ, nên nếu form này xuất hiện
  lại, nó phải đạt kiểm tra POST + CSRF như mọi form khác.
- **final-handover 353 → 351:** bỏ 3 kiểm tra theo từng file của 2 file đã xóa, thêm 1 kiểm tra link
  tài liệu mới.
- **storefront-vehicle-selector 104 → 86:**
  - các kiểm tra API JSON và form chọn xe được thay bằng kiểm tra tương đương qua URL: hãng sai, số
    lượng theo loại trong menu;
  - thêm kiểm tra: không còn khung chọn xe (4 kiểu URL); endpoint/controller/script đã xóa; link
    hãng + dòng + loại lọc đúng và hiện thanh "Đang lọc theo xe"; "Bỏ lọc xe" giữ loại phụ tùng, bỏ xe;
    URL sai báo lỗi rõ.
- **Trình duyệt bộ chọn xe 79 → 52:** bỏ các bước thao tác trên ô select; thêm đi menu Hãng → Dòng →
  loại để mở danh mục đã lọc, rồi bấm "Bỏ lọc xe".
- **Snapshot:** `storefront-ui-protected.json` tạo lại sau khi rà soát. Khác đúng `ProductController.php`
  và 3 file đã xóa.

### Baseline 15/11/2026 (sau giai đoạn 26 – bỏ đời xe, tương thích theo dòng, menu "Sản phẩm" nhiều tầng)

DB thật `phutung_xemay` đã chạy `phase-26-remove-vehicle-years.sql` (sao lưu trước): **13 bảng**,
4 hãng, 23 dòng xe, 97 liên kết sản phẩm–dòng, 12 sản phẩm có xe. Các suite dùng DB tạm sao cấu
trúc từ DB thật.

Kiểm tra tĩnh:
- PHP lint toàn bộ: **173/173**.
- `node --check` 11 file JS/MJS: đạt, gồm `navbar-menu.js` mới.
- `git diff --check`: đạt.

Mỗi suite chạy một lần:

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness) | **1755/1755** |
| admin-vehicles.php | 35/35 |
| admin-product-compatibility.php | 30/30 |
| storefront-vehicle-selector.php | 104/104 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php (Apache thật, không DB) | 13/13 |
| final-handover.php | 353/353 |
| vehicle-compatibility-schema.php (không cần `--isolated`) | 21/21 |
| **Tổng** | **2588/2588** |

Chế độ trình duyệt (Edge headless, Node 24):

| Lệnh | PHP | Trình duyệt |
|---|---|---|
| `storefront-navbar-search.php --isolated --navbar-browser` (chạy cả harness) | 1757/1757 | 390/390 |
| `storefront-favorites.php --isolated --favorites-browser` (chạy cả harness) | 1757/1757 | 408/408 |
| `storefront-vehicle-selector.php --isolated --browser` | 105/105 | 79/79 |
| `storefront-admin-chat.php --isolated --chat-browser` | 107/107 | 27/27 |

Thay đổi số kiểm tra so với baseline 25.2:
- **Harness 1758 → 1755:** bỏ 3 kiểm tra mà đối tượng không còn. Đó là 2 kiểm tra theo từng bảng
  của `vehicle_years` trong schema cài đặt và 1 kiểm tra label ô "Đời xe". Kiểm tra danh sách bảng
  nay là 13 bảng.
- **storefront-vehicle-selector 88 → 104:** các kiểm tra theo đời được chuyển sang theo dòng/hãng.
  Thêm kiểm tra cho:
  - lọc chỉ theo hãng;
  - `vehicle_year` cũ bị bỏ qua;
  - UNIQUE (sản phẩm, dòng);
  - cấu trúc, aria và số lượng của menu nhiều tầng;
  - lỗi bảng xe chỉ còn "Tất cả sản phẩm";
  - trang chi tiết dạng "Hãng: dòng, dòng".
- **Trình duyệt bộ chọn xe 51 → 79:**
  - 3 bước chọn;
  - đi qua Hãng → Dòng → loại bằng bàn phím;
  - Esc/← đóng từng tầng;
  - các tầng không tràn, nằm cạnh nhau (desktop) hoặc xổ xuống (mobile);
  - rê chuột mở tầng (1440px);
  - tầng cuối cuộn được.
- **admin-vehicles 36 → 35:**
  - CRUD đời xe được thay bằng: `type=years` trả 404/400, sửa/di chuyển dòng xe;
  - xóa dòng đang gán thì báo đúng số sản phẩm;
  - FK RESTRICT; xóa sản phẩm thì liên kết tự xóa.
- **admin-product-compatibility 22 → 30:** gán theo dòng, nhóm theo hãng, "Chọn cả hãng" (kể cả giá
  trị sai), dữ liệu kiểu đời cũ bị từ chối.
- **vehicle-compatibility-schema 11 → 21:** giữ 11 kiểm tra file phase 23, thêm 10 kiểm tra file
  phase 26.
- **final-handover 351 → 353:** thêm tài liệu và link mới.
- **Lỗi đã sửa khi chạy chế độ trình duyệt:** Esc ở tầng con làm đóng cả menu. Nguyên nhân là
  Bootstrap nghe phím ở pha capture trên `document`. Đã sửa trong `navbar-menu.js` bằng cách bắt
  phím ở pha capture trên `window`; không sửa test.
- **Snapshot:** `tests/fixtures/storefront-ui-protected.json` tạo lại sau khi rà soát. Khác đúng 12
  file đã sửa và thêm `assets/js/navbar-menu.js`.
- **final-handover:** lượt đầu chạy trong lúc tài liệu đang viết nên báo thiếu
  `docs/MVC-PHASE-26.md` (nay ở `docs/lich-su/`). Đã chạy lại sau khi tạo đủ tài liệu: 353/353 (số trong bảng trên).

### Baseline 14/11/2026 (sau giai đoạn 25.2 – Bootstrap/Icons local cho storefront và Admin, không CDN)

PHP lint toàn bộ: **173/173**; `node --check` 5 file JS/MJS: đạt; `git diff --check`: đạt.

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness, chạy đến hết) | **1758/1758** |
| admin-vehicles.php | 36/36 |
| admin-product-compatibility.php | 22/22 |
| storefront-vehicle-selector.php | 88/88 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php | 351/351 (kèm 13 kiểm tra Apache lồng bên trong, không cộng lại) |
| vehicle-compatibility-schema.php (không cần `--isolated`) | 11/11 |
| **Cộng** | **2556/2556** |
| storefront-vehicle-selector.php `--browser` (chạy riêng) | 89/89 PHP + 51/51 trình duyệt |
| storefront-admin-chat.php `--chat-browser` (chạy riêng) | 107/107 PHP + 27/27 trình duyệt |

- Harness 1736 → 1748: storefront-ui thêm 12 kiểm tra vendor (5 mã SHA-384 chính thức, phiên bản +
  LICENSE, font tham chiếu có thật, `.gitattributes`, 4 trang không dùng CDN).
- final-handover 344 → 350: Apache 200 cho 4 URL vendor; 2 link tài liệu mới (INSTALLATION, TESTING → 25.2).
- Bổ sung Admin (Bootstrap JS 5.3.8 local): harness 1748 → 1758 (9 trang Admin không dùng CDN, có bundle
  5.3.8 local; 1 mã SHA-384 của bundle 5.3.8, kiểm tra phiên bản/LICENSE gộp vào kiểm tra cũ);
  final-handover 350 → 351 (Apache 200 cho URL bundle 5.3.8). Ảnh chụp `storefront-ui-protected.json`
  tạo lại: khác đúng `frontend/includes/admin/footer.php`. Mọi suite đạt ngay lượt đầu.
- Fixture: bản sao tạm của harness (`product-management.php`) và của storefront-vehicle-selector chép
  thêm `scr/assets/vendor` vì Bootstrap không còn tải từ CDN. Lượt `--browser` đầu của bộ chọn xe dừng
  ở "window.bootstrap" trước khi chép vendor vào bản sao.
- Chế độ trình duyệt UI (storefront-ui-browser.mjs) nay chạy đến hết, mỗi chế độ chạy cả harness:
  `storefront-navbar-search.php --isolated --navbar-browser` **1760/1760** PHP + **390/390** trình duyệt;
  `storefront-favorites.php --isolated --favorites-browser` **1760/1760** PHP + **408/408** trình duyệt.
  Chỉ sửa test, không sửa mã chức năng; ba kiểm tra cũ viết trước lần thiết kế lại bảng lọc (bỏ ô
  `#catalog-q`/`#catalog-category`, từ khóa chuyển lên ô tìm kiếm navbar) được cập nhật theo giao diện hiện tại:
  - "Catalog GET labels": chỉ yêu cầu id + label cho input hiển thị và select (input ẩn không cần label).
  - "Catalog keyboard focus": mở bảng Bộ lọc, ô Sắp xếp có viền focus; thêm "Catalog keyboard Tab order":
    Tab chuyển focus sang phần tử kế tiếp trong form.
  - "Navbar enter/button submits only q": chờ input ẩn `q` của form lọc và ô tìm kiếm navbar mang đúng từ khóa.
  Lượt chẩn đoán (`--diagnose`, chỉ trong lúc tìm lỗi, đã gỡ) cho thấy không còn kiểm tra trình duyệt nào khác lỗi.
- Chi tiết: [giai đoạn 25.2](lich-su/MVC-PHASE-25.2.md).

### Baseline 14/11/2026 (sau giai đoạn 25.1 – danh mục trong dropdown "Sản phẩm")

PHP lint toàn bộ: **173/173**; `node --check` 5 file JS/MJS: đạt; `git diff --check`: đạt. Mỗi suite
chạy một lần, tất cả đạt ngay lượt đầu.

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness, chạy đến hết) | **1736/1736** |
| admin-vehicles.php | 36/36 |
| admin-product-compatibility.php | 22/22 |
| storefront-vehicle-selector.php | 88/88 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php | 344/344 (kèm 13 kiểm tra Apache lồng bên trong, không cộng lại) |
| vehicle-compatibility-schema.php (không cần `--isolated`) | 11/11 |
| **Cộng** | **2527/2527** |
| storefront-vehicle-selector.php `--browser` (chạy riêng) | 89/89 PHP + 51/51 trình duyệt |

- storefront-vehicle-selector 78 → 88: các kiểm tra thanh danh mục giai đoạn 25 chuyển sang dropdown
  `#navbar-products-menu` (không xóa; kiểm tra "không chọn xe" kỳ vọng thêm dòng "Tất cả sản phẩm"),
  thêm 10 kiểm tra dropdown (cấu trúc, mục hiện tại, trang khác, khoảng trắng, lỗi DB).
  Trình duyệt 36 → 51: mở bằng chạm/click, cuộn, không tràn, khoảng cách tên–số, Esc/Enter ở 3 cỡ màn hình.
- `tests/fixtures/storefront-ui-protected.json` tạo lại sau rà soát: khác đúng `Core/View.php` và
  `Models/StorefrontProduct.php`.

### Baseline 14/11/2026 (sau giai đoạn 25 – bộ chọn xe có bước Loại phụ tùng)

DB thật: 14 bảng; dữ liệu xe đã bảo trì còn 4 hãng, 23 dòng xe (các suite dùng DB tạm tự tạo dữ
liệu). PHP lint toàn bộ: **173/173**; `node --check` 5 file JS/MJS: đạt; `git diff --check`: đạt.

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness, chạy đến hết) | **1736/1736** |
| admin-vehicles.php | 36/36 |
| admin-product-compatibility.php | 22/22 |
| storefront-vehicle-selector.php | 78/78 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php | 344/344 (kèm 13 kiểm tra Apache lồng bên trong, không cộng lại) |
| vehicle-compatibility-schema.php (không cần `--isolated`) | 11/11 |
| **Cộng** | **2517/2517** |
| storefront-vehicle-selector.php `--browser` (chạy riêng) | 79/79 PHP + 36/36 trình duyệt |

- final-handover 338 → 344: kiểm tra link của tài liệu mới (MVC-PHASE-25 và các liên kết tới nó).
- storefront-vehicle-selector: 48 → 78 (30 kiểm tra giai đoạn 25); chế độ `--browser` 23 → 36 kiểm
  tra trình duyệt. Khối `--browser` nay chạy trước bước xóa bảng tương thích, và test trình duyệt
  chờ trang tải xong trước khi thao tác (ô chọn có sẵn từ server).
- Harness 1733 → 1736: storefront-ui thêm form GET chỉ đọc `vehicle-form` vào danh sách form không cần
  CSRF, kiểm tra giống `catalog-filters` (GET tới `products.php`, không có `page`/`csrf_token`).
  Lượt chạy đầu dừng ở kiểm tra "UI form POST products.php" trước khi bổ sung danh sách này.
- `tests/fixtures/storefront-ui-protected.json` tạo lại sau rà soát: khác đúng 4 file của giai đoạn 25
  (`ProductController.php`, `VehicleSelectorController.php`, `StorefrontProduct.php`, `vehicle-selector.js`).
- Chi tiết: [giai đoạn 25](lich-su/MVC-PHASE-25.md).

### Baseline 14/11/2026 (sau giai đoạn 24B – schema-only 14 bảng)

Môi trường như 24A; `phutung_xemay` đã import migration 24, có 14 bảng. PHP lint toàn bộ: **173/173**;
`node --check` 3 file JS chat: đạt; `git diff --check`: đạt. Mỗi suite chạy một lần.

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness, chạy đến hết) | **1733/1733** |
| admin-vehicles.php | 36/36 |
| admin-product-compatibility.php | 22/22 |
| storefront-vehicle-selector.php | 48/48 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php | 338/338 (kèm 13 kiểm tra Apache lồng bên trong, không cộng lại) |
| vehicle-compatibility-schema.php (không cần `--isolated`) | 11/11 |
| **Cộng** | **2478/2478** |

Số harness tăng 4 so với 24A (1729): khối kiến trúc + schema nay kiểm tra 14 bảng (132), thêm
`chat_conversations`, `chat_messages` vào phép so DDL với SHOW CREATE TABLE của DB thật và kiểm tra
bảng rỗng sau khi import vào DB tạm. final-handover giữ 338 (một kiểm tra danh sách bảng, nay 14 bảng).

### Baseline 13/11/2026 (sau giai đoạn 24A – chat khách hàng ↔ cửa hàng)

Môi trường: PHP 8.2.12, MariaDB 10.4.32, Apache XAMPP, Node 24, Edge; `phutung_xemay` có 12 bảng
(chưa import migration 24). PHP lint toàn bộ: **173/173**; `node --check` 3 file JS chat: đạt;
`git diff --check`: đạt. Mỗi suite chạy một lần.

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness, chạy đến hết) | **1729/1729** |
| admin-vehicles.php | 36/36 |
| admin-product-compatibility.php | 22/22 |
| storefront-vehicle-selector.php | 48/48 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php | 338/338 (kèm 13 kiểm tra Apache lồng bên trong, không cộng lại) |
| vehicle-compatibility-schema.php (không cần `--isolated`) | 11/11 |
| **Cộng** | **2474/2474** |
| storefront-admin-chat.php `--chat-browser` (tùy chọn, chạy riêng) | 107/107 PHP + 27/27 trình duyệt |

Harness toàn bộ (1729) gồm theo thứ tự: product-management 55, category 81, category MVC 20,
customer 69, customer MVC 22, order detail 64, order list 71, product MVC 30, order MVC 30,
dashboard 37, storefront product 84, cart 96, checkout 83, auth 79, storefront order 63,
frontend foundation 36, storefront migration 101, admin migration 100, kiến trúc + schema 12 bảng
128, catalog 78, storefront UI 266, navbar 29, favorites 45, product reviews 62. Số tăng so với
A.1 (1684) là các kiểm tra tự động áp dụng cho file mới của 24A (entrypoint mỏng, View không SQL,
form POST có CSRF, input có nhãn) — không thêm/bớt kiểm tra cũ.

Giai đoạn 24A: `tests/fixtures/storefront-ui-protected.json` được tạo lại sau khi rà soát; khác biệt
chỉ gồm file chat mới và `Core/View.php`, `Middleware/admin.php`, `includes/admin/header.php`.
Chi tiết: [giai đoạn 24](lich-su/MVC-PHASE-24.md).

### Bước A.1 (cập nhật test giỏ hàng guest)

Kết quả sau A.1: harness 1684/1684, cộng các suite 2298/2298.

Bước A.1 chỉ sửa test, không sửa mã chức năng. Các test viết trước giai đoạn
customer-purchase-access được cập nhật theo hành vi hiện hành:

- Guest: mọi trang/thao tác giỏ hàng, checkout, order-success bị chuyển tới đăng nhập (302),
  không tạo đơn, không giữ giỏ ẩn danh. Admin vào cart/checkout/lịch sử đơn storefront nhận 403.
- Luồng mua hàng chạy bằng customer đăng nhập; fixture session đặt `cart_owner` giống
  `Authenticate::requireCustomer(true)`/login (storefront-product-mvc, cart-mvc, checkout-mvc,
  storefront-favorites).
- Login bỏ giỏ ẩn danh, token CartCsrf cũ không dùng lại được; logout xóa toàn bộ session.
- Đơn guest lịch sử (user_id NULL) được chèn vào DB tạm để giữ kiểm tra Admin "Khách vãng lai";
  kiểm tra hủy đơn/hoàn kho dùng đơn customer mới đặt; IDOR kiểm tra bằng customer thứ hai (404).
- auth-mvc: navbar customer hiển thị menu "Tài khoản"; tên được kiểm tra escape tại trang hồ sơ.
- storefront-product-catalog: bộ lọc không hợp lệ vẫn có `#catalog-results` với `data-total="0"`
  nhưng không hiện số lượng/sản phẩm và có đúng một thông báo lỗi.
- `tests/fixtures/storefront-ui-protected.json` (ảnh chụp SHA256 của backend, Admin, ảnh upload,
  entrypoint) được tạo lại làm mốc mới vì các giai đoạn 16–23 đã thay đổi hợp lệ các nhóm file
  này. Mỗi giai đoạn sau sửa backend/entrypoint, hoặc khi thêm/xóa ảnh upload, cần tạo lại
  ảnh chụp sau khi rà soát thay đổi.

Lượt trước (sau 23.5): product-management sao chép thêm bảng xe; dashboard-mvc/checkout-mvc dùng
ký hiệu "đ"; storefront-addresses đặt cart_owner trong fixture; final-handover kỳ vọng guest vào
cart/checkout/order-success bị chuyển tới đăng nhập (302).

Đã quan sát lỗi môi trường khi Apache/MySQL chưa chạy và khởi động dịch vụ trước test.
Các test trên DB cô lập không chứng minh giao diện trực quan desktop/mobile hoặc tải
đồng thời lớn. Auth/customer/Admin được kiểm tra bằng PHP built-in server cô lập; không
dùng tài khoản thật để tự đăng nhập trên website hiện hành.
