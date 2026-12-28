# Giai đoạn 44.1 — Bỏ dải thương hiệu trên cùng của cửa hàng

Đã xóa hẳn dải đen trên cùng của mọi trang khách hàng: chữ "MOTOPARTS" bên trái và câu "Chăm xe mỗi ngày. Vững vàng
mọi hành trình." bên phải. Navbar nay là phần trên cùng của trang. Logo, menu, ô tìm kiếm, giỏ hàng, tài khoản giữ
nguyên. Trang quản trị không đổi. DB không bị ghi; schema không đổi.

## Thay đổi

- **HTML** (`scr/frontend/includes/storefront/navbar.php`): xóa dòng `<div class="brand-strip">…</div>`. Thẻ
  `<header class="storefront-header">` nay bắt đầu ngay bằng `<nav class="navbar">`. Dải không có biến hay partial
  riêng, nên không còn gì khác phải xóa.
- **CSS** (`scr/assets/css/style.css`): xóa 3 quy tắc `.brand-strip`, `.brand-strip .container`, `.brand-strip span`,
  và đoạn `.brand-strip span { max-width:65%; … }` trong media query màn hẹp.
- **Khoảng cách:** không phải chỉnh gì thêm. Header không có lề trên, nên khi bỏ dải thì navbar nằm sát mép trên
  (`top = 0`). Nội dung bắt đầu ngay dưới navbar và không bị che.
- **Hành vi ẩn/hiện khi cuộn (giai đoạn 44):**
  - `navbar-scroll.js` đo chiều cao header lúc chạy, nên không phải sửa;
  - `scroll-padding-top` tự bằng chiều cao mới (test đo trên cả 11 trang, ở 1440 và 390);
  - vẫn ẩn khi cuộn xuống, hiện khi kéo lên.
- Chữ "Chăm xe đúng cách…" ở phần mở đầu trang chủ là câu giới thiệu của trang chủ, không thuộc dải, nên giữ nguyên.

Ảnh chụp trong báo cáo giai đoạn 44 vẫn còn dải. Đó là ảnh lưu lại thời điểm giai đoạn 44, không chụp lại.

## File

| File | Thay đổi |
|---|---|
| `scr/frontend/includes/storefront/navbar.php` | Xóa HTML của dải. |
| `scr/assets/css/style.css` | Xóa 4 chỗ CSS của dải. |
| `tests/storefront-ui-browser.mjs` | Kiểm tra cũ "màu nền của dải là `#121418`" đổi thành "không còn dải phía trên navbar". Màu nền của header và navbar vẫn được kiểm tra như cũ. |
| `tests/storefront-top.php`, `tests/storefront-top-browser.mjs` | **Suite mới.** |
| `tests/order-product-links-browser.mjs` (giai đoạn 42) | Cuộn bảng ở trang chi tiết đơn quản trị tức thì thay vì cuộn mượt, để cú bấm không trượt (sửa test chập chờn, xem dưới). |

Snapshot `tests/fixtures/storefront-ui-protected.json` không đổi: hai file `scr` đã sửa không thuộc nhóm được bảo vệ.

## Kiểm thử

Suite mới **`tests/storefront-top.php --isolated [--browser]`**: DB cô lập (24 sản phẩm, khách hàng có giỏ hàng và
yêu thích), bản sao `scr` tạm, PHP built-in server.

- **Mã nguồn (2):**
  - quét `scr/` (trừ `vendor`, các file PHP/HTML/CSS/JS): không còn "Chăm xe mỗi ngày", câu slogan hay class
    `brand-strip`;
  - header bắt đầu ngay bằng navbar; logo, ô tìm kiếm, "Sản phẩm", "Tài khoản" vẫn còn.
- **HTTP (12):**
  - 11 trang khách hàng không còn dải và header bắt đầu bằng navbar: trang chủ, sản phẩm, chi tiết, đăng nhập,
    đăng ký, giỏ hàng, thanh toán, tài khoản, sổ địa chỉ, yêu thích, đơn hàng;
  - trang quản trị vẫn có header riêng của nó.
- **Trình duyệt (Edge headless, 12; ở 1440×700 và 390×844):**
  - 11 trang ở mỗi khổ màn hình: không có dải hay slogan; header chỉ gồm navbar; header và navbar `top = 0`;
    `scroll-padding-top` bằng chiều cao header; không tràn ngang;
  - 1440: menu "Sản phẩm" và "Tài khoản" mở được (bấm chuột thật); 390: ☰ mở được, "Sản phẩm" mở được trong ☰;
  - hộp chat mở được;
  - header vẫn ẩn khi cuộn xuống 1000px và hiện khi kéo lên 20px;
  - trang quản trị giữ header riêng;
  - không lỗi console.
- Chạy cùng test trên code cũ (để lấy ảnh "trước") thì hỏng đúng ở các điểm này: navbar cách mép trên 37px, còn slogan.

### Số check

PHP lint 191/191 (trước 190), `node --check` 25/25 (trước 24), `git diff --check` đạt.

| Kiểm thử | Trước (44) | Sau (44.1) |
|---|---|---|
| storefront-top.php `--isolated` (mới) | — | **14/14** |
| `storefront-top.php --isolated --browser` (PHP / trình duyệt) | — | **15 / 12** |
| architecture-finalization.php `--isolated` | 1856/1856 | **1856/1856** |
| final-handover.php `--isolated` | 550/550 | **556/556** |
| **Tổng các suite** | 3291/3291 | **3311/3311** |
| `--navbar-browser`; `--favorites-browser` (PHP / trình duyệt) | 1858 / 450; 1858 / 468 | **1858 / 450; 1858 / 468** |
| `order-product-links.php --isolated --browser` (PHP / trình duyệt) | 14 / 8 | **14 / 8** |
| Các suite và chế độ trình duyệt khác | | không đổi, đều đạt |

**Lượt chạy toàn phần đầu tiên hỏng ở 1 chế độ trình duyệt: `order-product-links --browser` (giai đoạn 42).**

- Lỗi xảy ra khi bấm tên sản phẩm ở trang chi tiết đơn **quản trị**. Giai đoạn 44.1 không đụng tới trang này.
- Chạy lại riêng 3 lần thì hỏng 1 lần, đạt 2 lần: đây là test chập chờn.
- **Nguyên nhân nằm ở test:**
  - bảng được cuộn vào giữa màn hình bằng `scrollIntoView` mượt (Bootstrap bật `scroll-behavior:smooth`);
  - test chỉ đợi 150ms rồi bấm theo tọa độ đo trước đó;
  - lúc máy chậm, trang còn đang cuộn nên cú bấm trượt khỏi link.
- **Đã sửa:** cuộn tức thì (`behavior:'instant'`), như bài học ở giai đoạn 42.2. Sau đó chạy lại 5 lần liền: đạt cả 5.
  Số check không đổi.
- Các suite và chế độ trình duyệt còn lại đạt ngay ở lượt đầu.

Trong log của `--navbar-browser` và `--favorites-browser`, số dòng bắt đầu bằng "PASS" thấp hơn lượt trước vài dòng. Đó
là do các đoạn chữ trong file log bị ghi đè lên nhau (có một dòng bị cắt đôi), không phải check nào bị bỏ qua. Dòng tổng
"Completed 1858 checks" của bộ test vẫn giữ nguyên, và một check hỏng thì bộ test đã dừng với lỗi. Số chính thức lấy từ
dòng tổng đó, như các giai đoạn trước.

## Ảnh chụp đầu trang

| | Trước | Sau |
|---|---|---|
| Desktop 1440 | *(ảnh minh họa `441-truoc-dau-trang-1440.png` đã xóa)* | *(ảnh minh họa `441-sau-dau-trang-1440.png` đã xóa)* |
| Mobile 390 | *(ảnh minh họa `441-truoc-dau-trang-390.png` đã xóa)* | *(ảnh minh họa `441-sau-dau-trang-390.png` đã xóa)* |

Lệnh chụp: `MOTOPARTS_P441_SHOTS=<thư mục> [MOTOPARTS_P441_PREFIX=truoc] php tests/storefront-top.php --isolated --browser`.
Ảnh được chụp trước mọi kiểm tra, nên chạy trên code cũ vẫn ra ảnh "trước".

## Checklist XAMPP

1. Mở trang chủ: navbar (logo MotoParts, ô tìm kiếm, menu) nằm sát mép trên; không còn dải đen "MOTOPARTS".
2. Mở trang Sản phẩm, Giỏ hàng, Đăng nhập: cùng kết quả.
3. Cuộn xuống: navbar ẩn; kéo lên: navbar hiện.
4. Trang quản trị: không đổi.
