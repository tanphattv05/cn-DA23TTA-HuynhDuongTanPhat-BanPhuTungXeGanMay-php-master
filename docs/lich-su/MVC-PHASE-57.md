# Giai đoạn 57 — Khôi phục dải tối trên đầu trang

Khôi phục dải tối "MOTOPARTS — Chăm xe mỗi ngày. Vững vàng mọi hành trình." phía trên navbar của mọi trang khách hàng, đúng như
trước giai đoạn 44.1. Mọi thay đổi sau 44.1 (navbar, bộ chọn xe, footer "Liên hệ", ẩn/hiện khi cuộn…) giữ nguyên. Không đổi
schema, không ghi DB thật, không dùng CDN.

## Nguồn khôi phục

- Dải được thêm ở giai đoạn 16 (commit `a2a4bc3`). Commit `HEAD` (`fbced58`) vẫn còn dải; lần gỡ ở giai đoạn 44.1 chưa từng được
  commit, nên HTML và CSS dưới đây lấy đúng từ bản đã commit.
- Khác duy nhất so với bản cũ: tên cửa hàng không viết cứng mà lấy từ `STORE_NAME` trong `scr/backend/config/store.php` (qua
  `Core\StoreInfo::contact()`, biến `$storeContact` mà `View::storefront()` đã truyền cho layout từ giai đoạn 56), viết hoa bằng
  `mb_strtoupper(…, 'UTF-8')` và escape bằng `htmlspecialchars(…, ENT_QUOTES, 'UTF-8')`. Với tên hiện tại `MotoParts`, HTML trả về
  giống hệt bản cũ: `MOTOPARTS <span>Chăm xe mỗi ngày. Vững vàng mọi hành trình.</span>`.

## Nội dung khôi phục

**`scr/frontend/includes/storefront/navbar.php`** — ngay sau `<header class="storefront-header">`, trước `<nav class="navbar">`:

```php
<div class="brand-strip"><div class="container"><?= htmlspecialchars(mb_strtoupper((string) ($storeContact['name'] ?? 'MotoParts'), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?> <span>Chăm xe mỗi ngày. Vững vàng mọi hành trình.</span></div></div>
```

**`scr/assets/css/style.css`** — 3 luật cũ đặt ngay sau luật `.storefront-header`, và luật cũ trong `@media (max-width:767.98px)`:

```css
.storefront-body .brand-strip { background:#121418; border-bottom:1px solid #34383f; font-size:.7rem; letter-spacing:.12em; padding:.55rem 0; }
.storefront-body .brand-strip .container { display:flex; justify-content:space-between; gap:1rem; }
.storefront-body .brand-strip span { color:#c2c6cd; letter-spacing:0; }
/* trong @media (max-width:767.98px) */
.storefront-body .brand-strip span { max-width:65%; text-align:right; }
```

**Thêm mới cho điện thoại (≤ 576px)** — dải luôn nằm trên một dòng; màn hình rất hẹp thì khẩu hiệu kết thúc bằng "…":

```css
@media (max-width:575.98px) { .storefront-body .brand-strip .container { white-space:nowrap; } .storefront-body .brand-strip span { overflow:hidden; text-overflow:ellipsis; min-width:0; } }
```

`white-space:nowrap` đặt ở `.container` (không chỉ ở `span`) để cả tên cửa hàng cũng không xuống dòng khi tên có dấu cách
(ví dụ "MOTO PARTS & CO"); nếu chỉ đặt ở `span`, tên xuống 2 dòng và kéo dải cao gấp đôi.

## Ẩn / hiện khi cuộn

Không sửa `navbar-scroll.js`. Dải nằm trong `header.storefront-header` (sticky) nên được ẩn / hiện cùng navbar bằng lớp
`is-hidden` sẵn có. Chiều cao header (dải + navbar) được đo lại qua `ResizeObserver`, nên `scroll-padding-top` và vị trí nội dung
tự khớp, không giật.

## Luồng MVC

Entrypoint → `bootstrap.php` → Controller → `View::storefront()` (đặt `$storeContact = StoreInfo::contact()`) → layout
`frontend/includes/storefront/navbar.php` chỉ hiển thị và escape. Không thêm SQL, không xử lý POST. Trang quản trị không đổi.

## File tạo / sửa

| File | Thay đổi |
|---|---|
| `scr/frontend/includes/storefront/navbar.php` | Thêm dòng dải tối (tên từ `$storeContact`, đã escape) |
| `scr/assets/css/style.css` | 3 luật cũ + 1 luật cũ trong `@media (max-width:767.98px)` + luật mới cho ≤ 576px |
| `tests/storefront-top.php` | Đổi từ "không còn dải" sang "dải có như trước 44.1": luật CSS đúng, dòng trong navbar.php, 11 trang có đúng 1 dải ngay trước navbar; bản sao tạm đặt `STORE_NAME = 'Moto <Parts> & Co'` để kiểm tra escape |
| `tests/storefront-top-browser.mjs` | Chạy ở 1440, 390 và 320: dải ở đỉnh, nền `#121418`, chữ đúng, một dòng, navbar sát dưới; header (dải + navbar) ẩn khi cuộn xuống, hiện lại khi cuộn lên |
| `tests/storefront-ui-browser.mjs` | Kiểm tra 44.1 "không còn dải" đổi lại thành "dải `#121418` phía trên navbar" |
| `tests/phase56-fixes.php` | Kiểm tra `store.php` chấp nhận thông tin thật hoặc chỗ giữ `[ĐIỀN …]` (chủ cửa hàng đã điền thông tin thật) |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại: khác đúng `scr/backend/config/store.php` (đã điền thông tin thật) và 2 ảnh thừa đã xóa (`Honda_Air Blade_Dây_Curoa.jpg`, `d4d3f…3c.jpg`) — đều do chủ dự án tự làm, không do giai đoạn này |

## Kiểm thử

- `php -l` toàn bộ `scr` và `tests`: 201 file, không lỗi. `node --check` 16/16 file `.mjs`.
- `tests/storefront-top.php --isolated`: **15/15**. Với `--browser`: **16/16** PHP + **17/17** trình duyệt (Edge headless):
  - 11 trang khách hàng ở 1440, 390, 320: dải ở đỉnh, nền `#121418`, chữ "MOTO <PARTS> & CO Chăm xe mỗi ngày…" (đã escape),
    khẩu hiệu một dòng, navbar sát dưới, `scroll-padding-top` = chiều cao header, nội dung dưới header, không tràn ngang;
  - menu "Sản phẩm", "Tài khoản", ☰, khung chat vẫn mở; header ẩn khi cuộn xuống 1000px, hiện lại sau 20px cuộn lên;
  - trang quản trị giữ header riêng; không có lỗi console.
- `header-scroll` 11/11, `home-navbar-admin` 50/50, `storefront-vehicle-selector` 93/93, `vietnamese-ui` 56/56,
  `phase56-fixes` 34/34, `final-handover` 611/611 (thêm 1 kiểm tra liên kết tới tài liệu này).
- Harness `product-management` 1863/1863 (cũng qua `architecture-finalization` 1863/1863, `storefront-ui` 1863/1863).
  `product-management` và `architecture-finalization` có kiểm tra tranh chấp khóa (đăng ký cùng email), chạy song song với nhau
  thì một lượt hỏng ở kiểm tra này; chạy lần lượt thì đạt.
- `storefront-navbar-search.php --isolated --navbar-browser` (chạy `storefront-ui-browser.mjs`): **964/964**, gồm
  "brand strip #121418 above it (restored in phase 57)" ở mọi trang × cỡ màn hình.
- Sau khi chạy: không còn DB `motoparts_test_*` hay `phutung_test`. DB thật không đổi (121 sản phẩm, tồn kho 3329, 20 đơn,
  7 tài khoản).

## Checklist XAMPP

1. Bật Apache + MySQL, mở trang chủ: trên cùng là dải tối "MOTOPARTS" bên trái, "Chăm xe mỗi ngày. Vững vàng mọi hành trình."
   bên phải, navbar ngay dưới.
2. Mở các trang Sản phẩm, Chi tiết, Giỏ hàng, Thanh toán, Tài khoản, Đơn hàng của tôi: dải giống nhau ở mọi trang.
3. Cuộn xuống: cả dải và navbar ẩn mượt; cuộn lên: hiện lại, nội dung không bị che.
4. DevTools ở 390px và 320px: dải nằm trên một dòng; ở 320px khẩu hiệu có thể kết thúc bằng "…".
5. Đổi `STORE_NAME` trong `scr/backend/config/store.php`, tải lại: dải hiện tên mới viết hoa.
6. Trang quản trị không có dải (giữ header AdminLTE riêng).
