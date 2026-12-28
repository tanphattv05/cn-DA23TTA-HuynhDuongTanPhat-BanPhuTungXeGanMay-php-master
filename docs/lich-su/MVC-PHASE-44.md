# Giai đoạn 44 — Header cửa hàng ẩn khi cuộn xuống, hiện lại khi cuộn lên

Header cửa hàng (dải MOTOPARTS + navbar) nay bám đầu trang. Khi cuộn xuống, header trượt lên khuất để nhường chỗ cho
nội dung; chỉ cần kéo lên một chút là header trượt xuống hiện lại. Chỉ áp dụng cho cửa hàng; trang quản trị giữ
nguyên. Giao diện navbar, nội dung menu và nút "Sản phẩm" không đổi. DB không bị ghi; schema không đổi.

## Cách hoạt động

### CSS (`scr/assets/css/style.css`)

- `.storefront-header`:
  - `position:sticky; top:0`, nên nội dung không bị đẩy hay nhảy bố cục;
  - `z-index:1020`, thấp hơn hộp chat (1040). Các menu "Sản phẩm", "Tài khoản" nằm trong header nên vẫn hiện trên nội
    dung trang;
  - `transition:transform .2s`.
- `.storefront-header.is-hidden { transform:translateY(-100%) }`: trượt lên khuất hẳn.
- `prefers-reduced-motion: reduce`: `transition:none` cho header, nên ẩn/hiện tức thì. Quy tắc chung "tắt transition"
  có sẵn không đủ, vì nó yếu hơn quy tắc của header về độ ưu tiên CSS. Test đã bắt được điểm này.
- `html { scroll-padding-top: var(--mp-header-h) }`: liên kết neo (`#…`) và "Bỏ qua điều hướng, tới nội dung" dừng
  ngay dưới header, không bị che.
- Màn hẹp (< 1200px): menu ☰ đang mở có `max-height` bằng phần màn hình còn lại và tự cuộn bên trong. Nhờ vậy menu
  dài không bị header đang bám đầu trang cắt mất phần dưới.

### JS (`scr/assets/js/navbar-scroll.js`, mới, nạp `defer` với `?v=` hash ở footer cửa hàng)

- Nghe `scroll` dạng passive; mỗi khung hình (`requestAnimationFrame`) xử lý tối đa một lần.
- **Gần đầu trang** (`scrollY` < chiều cao header): luôn hiện.
- **Cuộn xuống** từ 8px trở lên: ẩn.
- **Cuộn lên** từ 8px trở lên: hiện, kể cả khi kéo nhẹ từng chút trên điện thoại, vì các bước nhỏ được cộng dồn.
- Dao động dưới 8px không đổi trạng thái, nên header không giật.
- Chiều cao header được đo lại khi đổi kích thước (`ResizeObserver`, `resize`) để cập nhật `scroll-padding-top` và
  chiều cao tối đa của menu ☰.

### Các trường hợp không ẩn

| Trường hợp | Cách nhận biết |
|---|---|
| Menu "Sản phẩm" hoặc "Tài khoản" đang mở | có `.dropdown-menu.show` trong header |
| Menu ☰ đang mở (điện thoại) | `.navbar-collapse.show` hoặc đang trượt mở (`.collapsing`); mở ☰ cũng làm header hiện |
| Focus bàn phím đang trong header | có phần tử `:focus-visible` trong header. Bấm chuột vào một mục không giữ header mãi |
| Ô tìm kiếm đang được gõ | `document.activeElement` là ô tìm kiếm |
| Tab vào header lúc đang ẩn | sự kiện `focusin` hiện header ngay |

## File

| File | Thay đổi |
|---|---|
| `scr/assets/js/navbar-scroll.js` | **Mới.** Ẩn/hiện header theo hướng cuộn. |
| `scr/assets/css/style.css` | Header sticky, lớp `.is-hidden`, tắt hiệu ứng khi giảm chuyển động, `scroll-padding-top`, menu ☰ tự cuộn bên trong. |
| `scr/frontend/includes/storefront/footer.php` | Nạp `navbar-scroll.js`. Sửa thêm một lỗi có từ giai đoạn 37 (xem dưới). |
| `tests/header-scroll.php`, `tests/header-scroll-browser.mjs` | **Suite mới.** |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng 1 file mới `scr/assets/js/navbar-scroll.js`. |

**Lỗi cũ sửa kèm:**

- Footer cửa hàng tính đường dẫn file để lấy hash bằng `dirname(__DIR__, 2)`, ra `scr/frontend`, sai một cấp thư mục.
- Hậu quả: `form-validation-vi.js` (giai đoạn 37) luôn có `?v=` rỗng, nên trình duyệt có thể giữ bản cũ sau khi file
  đổi.
- Lỗi lộ ra khi test kiểm tra `?v=` của script mới. Đã đổi thành `dirname(__DIR__, 3)` cho cả hai dòng.

## Kiểm thử

Suite mới **`tests/header-scroll.php --isolated [--browser]`**: DB cô lập với 24 sản phẩm (dùng vài ảnh sản phẩm có
sẵn), bản sao `scr` tạm, PHP built-in server.

- **PHP (11; 12 khi chạy kèm trình duyệt):**
  - script nạp đúng 1 lần, có `defer` và `?v=` hash, chỉ ở footer cửa hàng;
  - scroll passive, một lần mỗi khung hình, bước 8px, không thư viện ngoài;
  - CSS sticky, `z-index` thấp hơn chat, lớp ẩn, `scroll-padding-top`, tắt hiệu ứng khi giảm chuyển động;
  - layout và CSS quản trị không bị đụng;
  - 6 trang cửa hàng có đúng 1 header và script với hash hiện tại;
  - trang quản trị không có script và không có header cửa hàng.
- **Trình duyệt (Edge headless, 35)** ở 1440×700 và 390×844, trên `products.php` (12 sản phẩm/trang; khung 700px cao để
  trang 1440 cuộn được hơn 1000px):
  - đầu trang: header hiện; sticky, `z-index` 1020, trượt 0.2s, `scroll-padding-top` bằng chiều cao header;
  - cuộn ít hơn chiều cao header: vẫn hiện;
  - cuộn xuống 1000px: ẩn (`bottom ≤ 0`);
  - xuống 3px rồi lên 3px: không đổi, cả khi đang ẩn lẫn khi đang hiện;
  - lên 20px: hiện (`top = 0`); kéo lên từng 1px (tổng 12px): hiện;
  - menu đang mở rồi cuộn xuống: header không ẩn. Ở 1440 thử menu "Sản phẩm" và "Tài khoản"; ở 390 thử ☰, và menu ☰
    vừa màn hình, tự cuộn bên trong;
  - header đang ẩn, nhấn Tab từ link "Bỏ qua…": focus vào logo và header hiện ngay;
  - focus bàn phím trong header (và ở 1440, ô tìm kiếm đang gõ): cuộn xuống không ẩn;
  - "Bỏ qua điều hướng, tới nội dung": nội dung bắt đầu ngay dưới header;
  - nút chat bấm được (bấm chuột thật), khung chat nằm trên header ở chỗ chồng nhau;
  - `prefers-reduced-motion`: `transition-duration` 0s, ẩn tức thì;
  - trang quản trị: không có header cửa hàng, script, hay `scroll-padding`;
  - không tràn ngang, không lỗi console.

### Số check

PHP lint 190/190 (trước 189), `node --check` 24/24 (trước 22), `git diff --check` đạt. Toàn bộ suite và mọi chế độ
trình duyệt đạt ngay ở lượt chạy toàn phần đầu tiên; header bám đầu trang không làm hỏng test cũ nào.

| Kiểm thử | Trước (43) | Sau (44) |
|---|---|---|
| header-scroll.php `--isolated` (mới) | — | **11/11** |
| `header-scroll.php --isolated --browser` (PHP / trình duyệt) | — | **12 / 35** |
| architecture-finalization.php `--isolated` | 1856/1856 | **1856/1856** |
| final-handover.php `--isolated` | 544/544 | **550/550** |
| **Tổng các suite** | 3274/3274 | **3291/3291** |
| `--navbar-browser`; `--favorites-browser` (PHP / trình duyệt) | 1858 / 450; 1858 / 468 | **1858 / 450; 1858 / 468** |
| Các suite và chế độ trình duyệt khác | | không đổi, đều đạt |

## Ảnh chụp

| | |
|---|---|
| Desktop 1440 — đang cuộn xuống: header ẩn | *(ảnh minh họa `44-header-an-1440.png` đã xóa)* |
| Desktop 1440 — sau khi kéo lên 20px: header hiện | *(ảnh minh họa `44-header-hien-1440.png` đã xóa)* |
| Mobile 390 — đang cuộn xuống: header ẩn | *(ảnh minh họa `44-header-an-390.png` đã xóa)* |
| Mobile 390 — sau khi kéo lên 20px: header hiện | *(ảnh minh họa `44-header-hien-390.png` đã xóa)* |

Lệnh chụp: `MOTOPARTS_P44_SHOTS=<thư mục> php tests/header-scroll.php --isolated --browser`.

## Checklist XAMPP

1. Mở trang Sản phẩm, cuộn xuống: header trượt lên khuất. Kéo lên một chút: header trượt xuống.
2. Mở menu "Sản phẩm" hoặc "Tài khoản" rồi cuộn: header không ẩn.
3. Trên điện thoại (hoặc cửa sổ hẹp), mở ☰ rồi cuộn: header không ẩn; menu dài tự cuộn bên trong.
4. Nhấn Tab từ đầu trang khi header đang ẩn: header hiện ngay.
5. Bật "giảm chuyển động" của hệ điều hành: header ẩn/hiện tức thì, không trượt.
6. Trang quản trị: không đổi.
