# Giai đoạn 38 — Trang chủ có sản phẩm, navbar dùng icon, nút quản trị dễ nhìn

Không đổi đường dẫn công khai, logic đăng nhập/phân quyền, cấu trúc session hay công thức tiền. DB thật không bị ghi
(chỉ đọc khi xem thử trang chủ). Không sửa vendor (Bootstrap, Bootstrap Icons, AdminLTE). Mọi chữ mới là tiếng Việt.

## A. Trang chủ — bỏ link trong 3 thẻ

Thẻ "Bảo dưỡng định kỳ", "Vận hành ổn định", "An tâm di chuyển" không còn link "Xem danh sách phụ tùng →". Mỗi thẻ
vẫn giữ icon, tiêu đề, mô tả.

- Thẻ là `<article>` thường, không nằm trong link và không có hiệu ứng hover gợi ý bấm được.
- Link chỉ có trong HTML; CSS của thẻ (`.category-teaser`) chưa từng có quy tắc riêng cho link hay hover, nên không có
  CSS nào cần xóa.
- File: `scr/frontend/Views/storefront/home/index.php`.

## B. Trang chủ — "Sản phẩm mới"

Khu vực **Sản phẩm mới** nằm ngay sau phần giới thiệu đầu trang, trước dải lợi ích và 3 thẻ.

- **Nội dung:**
  - Tiêu đề, liên kết "Xem tất cả sản phẩm →" sang `pages/products.php`.
  - Lưới 8 sản phẩm mới nhất (`created_at` giảm dần, `id` giảm dần — đúng thứ tự "Mới nhất" của trang sản phẩm).
- **Kiểu liên kết:** giống liên kết "Xem tất cả sản phẩm" trong menu (giai đoạn 32.2) — chữ đỏ, không gạch chân kể
  cả khi hover, mũi tên dịch nhẹ (tắt khi giảm chuyển động).
- **Thẻ sản phẩm:** đúng thẻ của trang sản phẩm.
  - Trước đây thẻ viết thẳng trong `products/index.php`. Giai đoạn này tách nguyên văn thành partial dùng chung
    `scr/frontend/includes/storefront/product-card.php`; cả trang sản phẩm và trang chủ đều `require` partial này.
  - Thẻ gồm ảnh, danh mục, tên, giá `Money::format`, nhãn "Hết hàng", thương hiệu, nút yêu thích, "Xem chi tiết".
  - Link trong thẻ là tương đối:
    - trên trang sản phẩm giữ nguyên như cũ (`product-detail.php?id=…`, `../actions/toggle_favorite.php`, `login.php`);
    - trên trang chủ (thư mục gốc `scr/`) dùng `pages/…` và `actions/…`, qua hai biến `$cardPages` / `$cardRoot`
      mà view trang chủ đặt trước khi `require`.
  - `favorite-button.php` nhận hai biến này, mặc định là đường dẫn cũ, nên các trang khác không đổi.
- **Responsive:** cùng lớp cột của trang sản phẩm.
  - 4 cột ≥ 1200px, 3 cột ≥ 992px, 2 cột ≥ 576px, 1 cột trên điện thoại.
- **Không có sản phẩm:** khu vực hiện "Chưa có sản phẩm." trong khung `empty-state`.
- **Dữ liệu (MVC):**
  - `StorefrontProduct::newest($limit)` chạy 1 truy vấn prepared (`… ORDER BY p.created_at DESC, p.id DESC LIMIT ?`).
  - `HomeController` gọi truy vấn này và gắn `image_url` không có `../`.
  - Trạng thái yêu thích lấy qua hàm mới `FavoriteController::sessionContext()`: cùng dữ liệu như
    `FavoriteController::context()` nhưng đọc session nguyên trạng, không làm mới `$_SESSION['user']` từ DB. Trang
    chủ trước nay không đổi session, và test `frontend-foundation` ("Home preserves identity/cart") giữ yêu cầu đó.
    Bấm yêu thích vẫn đi qua `toggle_favorite.php`, nơi tài khoản được kiểm tra lại phía server.
  - View chỉ hiển thị.
- **Lỗi DB:**
  - Controller bắt lỗi, ghi `error_log` (chỉ tên lớp và mã lỗi), khu vực hiện "Không thể tải sản phẩm mới. Vui lòng
    thử lại sau.".
  - Phần còn lại của trang chủ vẫn hiển thị (HTTP 200).
- **Nút "Trang chủ" trên navbar** (`scr/assets/js/navbar-home.js`, nạp kèm navbar):
  - **Khi đang ở trang chủ** (mục đang có `aria-current="page"`):
    - bấm thì cuộn mượt lên đầu trang (`window.scrollTo({top: 0, behavior: 'smooth'})`), không tải lại;
    - nếu người dùng bật giảm chuyển động (`prefers-reduced-motion`) thì về đầu trang ngay;
    - trong menu thu gọn, menu tự đóng sau khi bấm;
    - nhấn kèm Ctrl/Shift/Alt/Meta hoặc bấm chuột giữa vẫn là link bình thường.
  - **Ở trang khác:** link bình thường, mở trang chủ ở đầu trang.

## C. Navbar storefront — icon (đã hoàn tác ở Phase 38.2, xem cuối tài liệu)

Navbar mở rộng từ **xl (1200px)** (trước là xxl, 1400px). Lý do: khi chỉ còn icon, thanh vừa một hàng từ 1200px, đúng
yêu cầu kiểm tra ở 1440 và 1200.

| Mục | Icon (Bootstrap Icons local) | aria-label / title |
|---|---|---|
| Trang chủ | `bi-house-door` | Trang chủ |
| Sản phẩm (mở menu tab hãng xe như cũ, có mũi tên ▾) | `bi-grid-3x3-gap` | Sản phẩm |
| Giỏ hàng (badge số lượng ở góc trên phải nếu có) | `bi-cart3` | "Giỏ hàng, 3 sản phẩm" / Giỏ hàng |
| Đơn hàng của tôi (đã đăng nhập) | `bi-receipt` | Đơn hàng của tôi |
| Quản trị (chỉ tài khoản quản trị) | `bi-shield-lock` | Quản trị |
| Tài khoản (đã đăng nhập, mở menu) | `bi-person-circle` | Tài khoản |
| Đăng nhập / Đăng ký (khách) | `bi-box-arrow-in-right` / `bi-person-plus` | Đăng nhập / Đăng ký |

- **Desktop (≥ 1200px):**
  - chỉ hiện icon cỡ 20px, vùng bấm 44×44px (mục có mũi tên rộng 52px), cách đều;
  - tên hiện dưới dạng tooltip (`title`) và được đọc qua `aria-label`;
  - icon có `aria-hidden="true"`; viền focus khi dùng bàn phím giữ như cũ.
- **Menu Tài khoản:** dùng cho mọi tài khoản đã đăng nhập.
  - Dòng đầu là "Xin chào, <tên đầy đủ>" — escape, xuống dòng khi dài, không cắt chữ.
  - Khách hàng có thêm Hồ sơ, Sổ địa chỉ, Yêu thích. Tài khoản quản trị không có các mục này, vì các trang đó chỉ cho
    khách hàng.
  - Tiếp theo là đường kẻ và Đăng xuất (form POST + CSRF như cũ).
  - Đã bỏ dòng "Xin chào, a…" và nút "Đăng xuất" rời trên thanh.
  - Đã bỏ mục "Yêu thích" rời trên thanh: nó nằm trong menu Tài khoản.
- **Đánh dấu trang hiện tại:** quy tắc giai đoạn 32.2 không đổi (nền xám bo góc, gạch đỏ, `aria-current="page"`,
  đúng 1 mục), áp quanh icon. Trang hồ sơ, sổ địa chỉ và yêu thích đánh dấu icon Tài khoản; mục trong menu dùng
  `aria-current="true"`.
- **Mobile (< 1200px, menu thu gọn):**
  - mỗi mục hiện icon kèm tên trên một dòng, xếp dọc, không tràn ngang ở 390px;
  - menu Tài khoản mở thành danh sách nằm trong menu thu gọn (không nổi, không bóng).
- **File:** `scr/frontend/includes/storefront/navbar.php`, `scr/assets/css/style.css`, `scr/assets/js/navbar-home.js`
  (mới). CSS cũ `.nav-greeting` đã xóa; các mốc `1399.98px` / `1400px` của navbar đổi sang `1199.98px` / `1200px`.

## D. Trang quản trị — nút dễ nhìn

Trang quản trị theo chế độ sáng/tối của hệ điều hành (AdminLTE gắn `data-bs-theme` lên `<html>`). Ảnh chụp của báo
cáo dùng chế độ tối.

Vấn đề cũ:

- `btn-dark` gần như chìm trên nền tối (chữ trắng trên `#212529`).
- `btn-outline-secondary` (chữ và viền xám `#6c757d`) trông như bị vô hiệu hóa.
- `btn-outline-primary` cỡ nhỏ có chữ xanh mỏng.

Bộ nút mới nằm trong một file CSS dùng chung `scr/assets/css/admin-buttons.css`, nạp ở header quản trị. Tùy biến qua
biến `--bs-btn-*` của Bootstrap (hover, nhấn, focus đi theo). Không có style rải rác trong view.

| Lớp | Dùng cho | Sáng | Tối |
|---|---|---|---|
| `.admin-btn-primary` | Lưu, Lọc, Tìm kiếm, Thêm mới, Gửi, Xem báo cáo | nền đặc đỏ thương hiệu `#c62032`, chữ trắng đậm (5,75:1) | như bên sáng |
| `.admin-btn-secondary` | Xem chi tiết, Sửa, Quay lại, Xóa bộ lọc, Bỏ tìm kiếm, Xem trang bán hàng, Chọn tệp, nút lịch | viền 1px `#5c636a`, chữ `#212529`, hover nền `#e9ecef` | viền 1px `#adb5bd`, chữ `#f1f3f5`, hover nền trắng 14% |
| `.admin-btn-danger` | Xóa (hãng/dòng xe) — giữ hộp xác nhận tiếng Việt | viền và chữ đỏ `#a61e2c`, hover nền đỏ đặc | viền và chữ `#ff8f9a`, hover nền `#a61e2c` chữ trắng |

- **Kích thước:** cao tối thiểu 40px (form), 36px (`btn-sm` trong bảng); chữ 15px (14px cho `btn-sm`).
- **Khoảng cách:** nút cạnh nhau cách ≥ 8px. Hai form không có `gap` (Lưu danh mục / Quay lại, Lưu sản phẩm /
  Quay lại) được bọc trong `.admin-actions`.
- **Nút bị vô hiệu hóa thật:** mờ 50%, con trỏ `not-allowed`. Hiện chưa có nút nào như vậy trên các trang quản trị.
- **"Thêm mới" ở trang hãng/dòng xe:** đổi sang nút chính theo yêu cầu ("Thêm mới" là hành động chính). Nó đứng cạnh
  "Lưu" nên có hai nút đỏ liền nhau.

### Bảng nút trước / sau

| Trang | Nút | Trước | Sau |
|---|---|---|---|
| Header (mọi trang) | Xem trang bán hàng | link chữ `nav-link` | `btn-sm admin-btn-secondary` |
| Tổng quan | Xem báo cáo | `btn-primary` (xanh) | `admin-btn-primary` |
| Tổng quan | Sửa sản phẩm, Xem chi tiết (bảng) | `btn-sm btn-outline-primary` | `btn-sm admin-btn-secondary` |
| Tổng quan, Đơn hàng | nút lịch của ô ngày | `btn-outline-secondary` | `admin-btn-secondary` |
| Đơn hàng | Lọc | `btn-dark` | `admin-btn-primary` |
| Đơn hàng | Xóa bộ lọc | `btn-outline-secondary` | `admin-btn-secondary` |
| Đơn hàng | Xem chi tiết | `btn-sm btn-outline-primary` | `btn-sm admin-btn-secondary` |
| Đơn hàng | Lưu (cạnh "Chọn trạng thái", cùng chiều cao) | `btn-dark` | `admin-btn-primary` |
| Đơn hàng | "Đã kết thúc" | chữ mờ | giữ chữ mờ (không phải nút) |
| Chi tiết đơn | Quay lại danh sách đơn | `btn-outline-secondary` | `admin-btn-secondary` |
| Chi tiết đơn | Lưu trạng thái | `btn-primary` | `admin-btn-primary` |
| Sản phẩm | Thêm sản phẩm | `btn-primary` | `admin-btn-primary` |
| Sản phẩm | Tìm kiếm / Bỏ lọc | `btn-dark` / `btn-outline-secondary` | `admin-btn-primary` / `admin-btn-secondary` |
| Sản phẩm | Sửa | `btn-sm btn-outline-primary` | `btn-sm admin-btn-secondary` |
| Form sản phẩm | Chọn tệp | `btn-outline-secondary` | `admin-btn-secondary` |
| Form sản phẩm | Lưu sản phẩm / Quay lại | `btn-primary` / `btn-outline-secondary` | `admin-btn-primary` / `admin-btn-secondary` (cách 8px) |
| Danh mục | Thêm danh mục | `btn-primary` | `admin-btn-primary` |
| Danh mục | Tìm kiếm / Bỏ tìm kiếm | `btn-dark` / `btn-outline-secondary` | `admin-btn-primary` / `admin-btn-secondary` |
| Danh mục | Sửa | `btn-sm btn-outline-primary` | `btn-sm admin-btn-secondary` |
| Form danh mục | Lưu danh mục / Quay lại (Quay lại danh sách) | `btn-primary` / `btn-outline-secondary` | `admin-btn-primary` / `admin-btn-secondary` (cách 8px) |
| Khách hàng | Tìm kiếm / Bỏ tìm kiếm | `btn-dark` / `btn-outline-secondary` | `admin-btn-primary` / `admin-btn-secondary` |
| Khách hàng | Xem chi tiết | `btn-sm btn-outline-primary` | `btn-sm admin-btn-secondary` |
| Chi tiết khách hàng | Quay về danh sách khách hàng | `btn-outline-secondary` | `admin-btn-secondary` |
| Tin nhắn | Tìm / Gửi | `btn-dark` / `btn-primary` | `admin-btn-primary` |
| Tin nhắn | Hồ sơ khách hàng, Đánh dấu đã đọc (khi tắt JS) | `btn-sm btn-outline-primary` / `btn-sm btn-outline-secondary` | `btn-sm admin-btn-secondary` |
| Hãng / Dòng xe | Tìm kiếm, Lưu | `btn-dark`, `btn-primary` | `admin-btn-primary` |
| Hãng / Dòng xe | Thêm mới | `btn-outline-secondary` | `admin-btn-primary` |
| Hãng / Dòng xe | Sửa | `btn-sm btn-outline-primary` | `btn-sm admin-btn-secondary` |
| Hãng / Dòng xe | Xóa | `btn-sm btn-outline-danger` | `btn-sm admin-btn-danger` (giữ `confirm` tiếng Việt) |
| Đăng nhập quản trị | Đăng nhập | dùng chung trang đăng nhập storefront: nút nền đặc chữ trắng | không đổi (đã đạt 15,8:1) |

**File:**

- `scr/assets/css/admin-buttons.css` (mới);
- `scr/frontend/includes/admin/header.php`, `scr/frontend/includes/admin/date-field.php`;
- mọi view trong `scr/frontend/Views/admin/` (chỉ đổi lớp nút và thêm `.admin-actions`).

## Kiểm thử

Suite mới **`tests/home-navbar-admin.php --isolated [--browser]`**:

- **Bản sao cô lập:** DB `motoparts_test_*` lấy từ schema thật; 10 sản phẩm có ngày tạo khác nhau, trong đó 2 sản
  phẩm trùng giờ để thử thứ tự theo `id`, 1 sản phẩm hết hàng; ảnh thật của cửa hàng chỉ chép vào bản sao. Khách hàng
  tên dài có thẻ HTML; tài khoản quản trị; đơn hàng; tin nhắn; hãng/dòng xe.
- **PHP (50):**
  - **A:** 3 thẻ giữ tiêu đề, icon, mô tả; không `<a>`; không còn "Xem danh sách phụ tùng" (trang và view); không có
    CSS link/hover cho thẻ.
  - **B, thẻ sản phẩm:**
    - đúng 8 thẻ, đúng thứ tự so với truy vấn độc lập (10 trước 9);
    - mỗi thẻ đúng tên, danh mục, giá "123.456 ₫" (khoảng trắng không ngắt), "Hết hàng", alt, ảnh;
    - link chi tiết đúng và mở đúng trang; lớp cột 4/3/2.
  - **B, liên kết và yêu thích:**
    - nút yêu thích cho khách → `pages/login.php`; cho khách hàng → POST `actions/toggle_favorite.php` có CSRF;
    - trang sản phẩm vẫn dùng link cũ.
  - **B, MVC và tình huống lỗi:**
    - cả hai trang dùng partial chung; view không có SQL;
    - Model dùng `LIMIT ?` prepared;
    - lỗi DB → HTTP 200, có thông báo, phần còn lại vẫn đủ;
    - DB rỗng → "Chưa có sản phẩm.".
  - **C, các mục theo vai trò:** khách / khách hàng / quản trị đúng danh sách mục; mỗi mục có icon `aria-hidden`,
    `aria-label`, `title`, tên cho menu thu gọn.
  - **C, thanh navbar:** mở rộng từ xl, không còn lời chào / đăng xuất rời; badge giỏ hàng.
  - **C, menu Tài khoản:** đúng mục, tên đầy đủ được escape; icon Quản trị chỉ cho tài khoản quản trị.
  - **C, mã nguồn:** nhóm trang Tài khoản; script "Trang chủ"; mốc CSS 1200px.
  - **D, tĩnh:**
    - mọi nút trong view quản trị dùng 3 lớp mới;
    - file CSS có màu sáng/tối và kích thước 40/36px;
    - trang đơn hàng đúng loại nút, giữ `confirm`; "Xóa" là nút nguy hiểm, giữ `confirm`.
  - **D, HTML thật:** 12 trang quản trị chỉ có nút dùng lớp chung.
- **Trình duyệt (Edge headless, 65):**
  - **Cuộn trang chủ:**
    - ở trang chủ cuộn xuống rồi bấm "Trang chủ" → `scrollY` giảm dần về 0 (cuộn mượt);
    - trang không tải lại: biến trong `window` còn nguyên, 0 yêu cầu tài liệu mới;
    - giảm chuyển động → về 0 ngay;
    - từ `products.php` → mở trang chủ (1 yêu cầu), ở đầu trang.
  - **Navbar 1440 và 1200** (khách / khách hàng / quản trị):
    - chỉ icon, cỡ 18–22px, vùng bấm ≥ 40×40;
    - một hàng, không tràn, header < 190px;
    - Tab có viền focus trên mọi icon.
  - **Menu Tài khoản (1440 và 1200):** nằm trong cửa sổ, lời chào đủ tên không bị cắt, có "Đăng xuất".
  - **Đánh dấu trang hiện tại:** đúng 1 mục trên 8 trang (sản phẩm, đăng nhập, đăng ký, giỏ hàng, đơn hàng, hồ sơ,
    sổ địa chỉ, yêu thích → Tài khoản).
  - **Navbar 390:** icon kèm tên, xếp dọc, không tràn; menu Tài khoản là danh sách nằm trong menu thu gọn.
  - **Nút quản trị:** 13 trang × chế độ tối và sáng.
    - Mọi nút hiển thị và không bị vô hiệu hóa: tương phản chữ/nền **và** viền/nền ≥ 4,5:1 (tính từ computed style,
      nền trong suốt thì lấy nền của phần tử cha); cao ≥ 40px (≥ 36px với `btn-sm`); chữ ≥ 14px; cách nhau ≥ 8px.
    - Trang đơn hàng: "Lưu" nền đỏ đặc chữ trắng, cao bằng ô "Chọn trạng thái"; "Lọc" nền đặc; "Xóa bộ lọc" và
      "Xem chi tiết" có viền 1px; "Đã kết thúc" là chữ.
  - **Kiểm tra ngược:** gắn lại lớp cũ trên trang (chỉ trong trình duyệt), cùng phép đo đó tìm ra 5 nút yếu ở trang
    đơn hàng và 3 nút yếu ở form sản phẩm. Vậy phép đo thật sự phân biệt được nút tốt và nút yếu.
  - **Trang đăng nhập (dùng chung cho quản trị):** nút nền đặc, 15,8:1.
  - Không có lỗi console.

Test cũ được cập nhật theo thiết kế mới (không xóa kiểm tra nào):

- **`tests/storefront-ui.php`:**
  - mục đang chọn được nhận theo `title` / `aria-label`;
  - trang yêu thích → "Tài khoản";
  - kiểm tra link Đăng nhập/Đăng ký đổi từ "chữ thuần, không icon" sang "icon `bi-box-arrow-in-right` /
    `bi-person-plus` + `aria-label` + `title` + tên".
- **`tests/storefront-ui-browser.mjs`:**
  - mốc thu gọn 1400 → 1200;
  - nhãn mục đang chọn lấy từ `title`;
  - trang yêu thích đánh dấu icon Tài khoản.
- **`tests/storefront-favorites.php`:** trang Yêu thích đánh dấu nút Tài khoản (`aria-current="page"`, đúng 1 mục),
  mục "Yêu thích" trong menu có `aria-current="true"`. Trước đây kiểm tra link "Yêu thích" rời trên thanh.
- **`tests/storefront-vehicle-selector-browser.mjs`:** mốc navbar thu gọn 1400 → 1200; ở 1200px menu "Sản phẩm" 4 cột.
- **`tests/money-format.php`:** đếm 12 view có `Money::format` cộng partial thẻ sản phẩm; trước là 13 view, vì thẻ
  đã chuyển từ `products/index.php` sang partial.
- **Snapshot `tests/fixtures/storefront-ui-protected.json`:** tạo lại sau khi xem diff. Diff khác đúng các file đã
  sửa/thêm thuộc nhóm được bảo vệ: HomeController, FavoriteController, StorefrontProduct, 11 view quản trị, `date-field.php`,
  `header.php` quản trị, và file mới `navbar-home.js`.

### Số check

Mỗi lệnh chạy một lần. PHP lint 180/180 (trước 178), `node --check` 16/16 (trước 14), `git diff --check` đạt.

| Kiểm thử | Trước (37) | Sau (38) |
|---|---|---|
| home-navbar-admin.php `--isolated` (mới) | — | **49/49** |
| `home-navbar-admin.php --isolated --browser` (PHP / trình duyệt) | — | **50 / 65** |
| architecture-finalization.php `--isolated` | 1853/1853 | **1855/1855** |
| final-handover.php `--isolated` | 492/492 | **506/506** |
| **Tổng các suite** | 3029/3029 | **3094/3094** |
| `--navbar-browser` (PHP / trình duyệt) | 1855 / 450 | **1857 / 450** |
| `--favorites-browser` (PHP / trình duyệt) | 1855 / 468 | **1857 / 468** |
| bộ chọn xe `--browser` (PHP / trình duyệt) | 94 / 74 | 94 / 74 |
| `--chat-browser`, vietnamese-ui `--browser` | 27; 57 / 49 | 27; 57 / 49 |

Các suite khác không đổi và đạt: admin-vehicles 35, admin-product-compatibility 30, storefront-vehicle-selector 93,
storefront-addresses 46, low-stock 12, revenue 15, best-selling 13, price-bounds 3, storefront-profile 32,
customer-purchase-access 52, storefront-admin-chat 104, apache-security 15, storefront-search 39, money-format 68,
date-format 50, vietnamese-ui 56, vehicle-compatibility-schema 21, schema 29.

Trong lượt chạy toàn phần có hai chỗ hỏng, đều đã sửa rồi chạy lại:

- **Lượt đầu, architecture-finalization:** "Home preserves identity/cart" hỏng, vì trang chủ gọi
  `FavoriteController::context()` làm mới session. Đã sửa bằng `sessionContext()` (xem phần B). Cũng trong suite
  này, kiểm tra "Favorites customer active nav" hỏng; đã cập nhật theo thiết kế mới (xem trên). Lượt chạy lại:
  1855/1855.
- **Bộ chọn xe `--browser`:** vẫn coi 1200px là menu thu gọn (mốc cũ 1400px). Đã đổi mốc trong
  `tests/storefront-vehicle-selector-browser.mjs` sang 1200px (ở 1200px menu 4 cột, ô cao 40px như desktop). Chạy lại
  riêng: 94 / 74.

## Ảnh chụp

| | |
|---|---|
| Trang chủ: "Sản phẩm mới" và 3 thẻ (1440, cả trang) | *(ảnh minh họa `trang-chu-san-pham-moi.png` đã xóa)* |
| Navbar khách (1440) | *(ảnh minh họa `navbar-guest-1440.png` đã xóa)* |
| Navbar khách hàng (1440, giỏ có 3) | *(ảnh minh họa `navbar-customer-1440.png` đã xóa)* |
| Navbar quản trị (1440) | *(ảnh minh họa `navbar-admin-1440.png` đã xóa)* |
| Menu Tài khoản đang mở (tên dài, đã escape) | *(ảnh minh họa `navbar-tai-khoan-mo-1440.png` đã xóa)* |
| Navbar mobile 390 (menu và Tài khoản đang mở) | *(ảnh minh họa `navbar-mobile-390.png` đã xóa)* |
| Quản lý đơn hàng — trước | *(ảnh minh họa `quan-tri-don-hang-truoc.png` đã xóa)* |
| Quản lý đơn hàng — sau | *(ảnh minh họa `quan-tri-don-hang-sau.png` đã xóa)* |
| Form sản phẩm — trước | *(ảnh minh họa `quan-tri-form-san-pham-truoc.png` đã xóa)* |
| Form sản phẩm — sau | *(ảnh minh họa `quan-tri-form-san-pham-sau.png` đã xóa)* |

Ảnh "trước" của trang quản trị được chụp trên cùng trang. Test gắn lại lớp nút cũ và tắt `admin-buttons.css` ngay
trong trình duyệt, vì giai đoạn này chỉ đổi lớp nút và file CSS. Ảnh chụp ở chế độ tối.

## Hạn chế

- Từ 1200px đến 1399px navbar giờ là một hàng (trước là hai hàng, menu thu gọn). Ở các chiều rộng này thanh tìm kiếm
  nằm giữa logo và các mục (từ Phase 38.2 co tối thiểu 220px).
- Header storefront không cố định khi cuộn. Ở trang chủ, người dùng cuộn lên thấy navbar rồi bấm "Trang chủ" thì trang
  cuộn mượt về đầu. Test gọi `click()` khi đang ở giữa trang để đo việc cuộn.

## Checklist XAMPP

- Không cần migration. Mở trang chủ: thấy "Sản phẩm mới" (8 sản phẩm mới nhất); 3 thẻ không còn link.
- Cuộn xuống, cuộn lên, bấm "Trang chủ" → trang cuộn mượt về đầu, không tải lại.
- Thu nhỏ cửa sổ dưới 1200px: menu thu gọn là danh sách chữ dọc.
- Đăng nhập khách hàng: "Tài khoản ▾" → menu có "Xin chào, …", Hồ sơ, Sổ địa chỉ, Yêu thích, Đăng xuất.
- Vào trang quản trị → Đơn hàng: "Lưu" và "Lọc" đỏ đặc, "Xem chi tiết" và "Xóa bộ lọc" có viền sáng, ở cả chế độ
  sáng và tối của Windows.

## Phase 38.2 — Navbar storefront trở lại dạng chữ

Hoàn tác phần C (navbar chỉ có icon). Không có Phase 38.1. Navbar storefront trở lại kiểu giai đoạn 32.2, có một sửa đổi:
lời chào và "Đăng xuất" được gom vào một menu chữ "Tài khoản ▾".

### Đã hoàn tác

- Các mục trên thanh là chữ, như trước Phase 38. Chỉ "Giỏ hàng" (`bi-cart3`), "Đơn hàng của tôi" (`bi-receipt`) và
  "Tài khoản" (`bi-person`) có icon nhỏ đứng trước chữ, như cũ.
- Bỏ `aria-label` / `title` riêng của từng mục: tên đọc là chữ hiển thị.
- Huy hiệu giỏ hàng trở lại `badge bg-danger` sau chữ, có `aria-label="Số lượng trong giỏ"` như cũ.
- "Đăng nhập" và "Đăng ký" của khách là hai link chữ thuần như giai đoạn 32.3.
- Đánh dấu trang hiện tại và các hiệu ứng giữ đúng giai đoạn 32.2: nền xám bo góc + gạch đỏ, `aria-current="page"`,
  đúng 1 mục; hover chỉ làm sáng chữ; viền focus khi dùng bàn phím giữ nguyên.
- **Đã xóa HTML/CSS kiểu icon:**
  - hàm `$navIcon`;
  - các lớp `nav-icon`, `nav-icon-glyph`, `nav-icon-wrap`, `nav-text`, `nav-badge`, `navbar-icons`;
  - các quy tắc CSS ẩn chữ từ 1200px và xếp icon + chữ trong menu thu gọn.

### Giữ lại

- Các phần A, B, D của Phase 38 giữ nguyên:
  - bỏ link trong 3 thẻ;
  - khu "Sản phẩm mới";
  - bấm "Trang chủ" khi đang ở trang chủ thì cuộn mượt lên đầu (`data-nav-home`, `navbar-home.js`);
  - nút quản trị dễ nhìn.
- Menu **"Tài khoản ▾"** cho mọi tài khoản đã đăng nhập. Đây là cách sửa lỗi chữ "Xin chào, a…" bị cắt trên thanh.
  - Menu gồm "Xin chào, <tên đầy đủ>" (escape, xuống dòng khi dài, không cắt chữ), rồi Hồ sơ, Sổ địa chỉ, Yêu thích
    (chỉ khách hàng), đường kẻ, Đăng xuất.
  - Trang hồ sơ, sổ địa chỉ và yêu thích đánh dấu mục "Tài khoản".
  - Không còn dòng lời chào hay nút "Đăng xuất" rời trên thanh.
- Thứ tự khi đã đăng nhập: Trang chủ · Sản phẩm ▾ · Giỏ hàng · Quản trị (chỉ quản trị) · Đơn hàng của tôi ·
  Tài khoản ▾.
- **Mốc mở rộng xl (1200px):** giữ từ Phase 38, để yêu cầu "một hàng ở 1200px" vẫn đạt. Từ 1200px:
  - mục chữ cỡ 0,85rem, đệm 0,5rem như desktop trước đây, không xuống dòng (`white-space:nowrap`);
  - `.navbar-nav` không xuống hàng;
  - ô tìm kiếm co từ 520px, tối thiểu 220px, để nhường chỗ cho chữ. Đo được với tài khoản quản trị: 520px ở 1440 và
    397px ở 1200.
- Dưới 1200px là menu thu gọn, danh sách dọc như cũ. Menu "Tài khoản" mở thành danh sách nằm trong menu thu gọn.

### File sửa

- `scr/frontend/includes/storefront/navbar.php`: các mục trở lại dạng chữ, thứ tự mới, menu "Tài khoản ▾" chung cho
  khách hàng và quản trị.
- `scr/assets/css/style.css`: xóa CSS kiểu icon; cỡ chữ và đệm của mục từ 1200px; ô tìm kiếm co giãn.
- **Test trả về kiểm tra dạng chữ** (không xóa kiểm tra nào):
  - `tests/storefront-ui.php`: mục đang chọn tìm theo chữ; Đăng nhập/Đăng ký là hai link chữ thuần, không icon — như
    trước Phase 38.
  - `tests/storefront-ui-browser.mjs`: nhãn mục đang chọn lấy từ chữ.
  - `tests/home-navbar-admin.php`, `tests/home-navbar-admin-browser.mjs`: phần C viết lại cho navbar chữ.
    - Thứ tự và chữ từng mục theo vai trò.
    - Chỉ 3 mục có icon nhỏ; không còn lớp kiểu icon.
    - Menu "Tài khoản ▾" và huy hiệu giỏ hàng.
    - Ở 1440 và 1200 (khách, khách hàng, quản trị): một hàng cùng ô tìm kiếm, không `text-overflow: ellipsis`,
      `scrollWidth ≤ clientWidth` cho từng mục và cho trang, viền focus.
    - Lời chào đủ tên trong menu; đúng 1 mục `aria-current` trên 8 trang; 390px xếp dọc không tràn.
- Không đổi: `tests/storefront-favorites.php` (trang yêu thích đánh dấu "Tài khoản") và
  `tests/storefront-vehicle-selector-browser.mjs` (mốc 1200).
- Snapshot bảo vệ không đổi: `navbar.php` và `style.css` không thuộc nhóm được bảo vệ.

### Số check

Mỗi lệnh chạy một lần. PHP lint 180/180, `node --check` 16/16, `git diff --check` đạt.

| Kiểm thử | Sau 38 | Sau 38.2 |
|---|---|---|
| home-navbar-admin.php `--isolated` | 49/49 | **49/49** (phần C viết lại cho navbar chữ) |
| `home-navbar-admin.php --isolated --browser` (PHP / trình duyệt) | 50 / 65 | **50 / 65** |
| architecture-finalization.php `--isolated` | 1855/1855 | **1855/1855** |
| final-handover.php `--isolated` | 506/506 | **512/512** |
| **Tổng các suite** | 3094/3094 | **3100/3100** |
| `--navbar-browser`, `--favorites-browser` (PHP / trình duyệt) | 1857 / 450; 1857 / 468 | **1857 / 450; 1857 / 468** |
| bộ chọn xe `--browser`; `--chat-browser`; vietnamese-ui `--browser` | 94 / 74; 27; 57 / 49 | **94 / 74; 27; 57 / 49** |

Các suite khác giữ nguyên số và đạt.

Trong lượt chạy toàn phần, máy chuyển sang chế độ ngủ giữa chừng: thời gian log nhảy từ 02:16 sang 05:01 rồi 13:05,
có một lệnh chờ 9.893.995 ms và lỗi "MySQL server has gone away". Vì vậy `--favorites-browser`, bộ chọn xe `--browser`
và `--chat-browser` bị cắt ngang; không có kiểm tra nào báo sai. Đã dọn DB test và thư mục tạm còn sót của lượt bị cắt,
rồi chạy lại riêng từng chế độ (mỗi chế độ một lần): đạt như bảng trên.

### Ảnh chụp (38.2)

| | |
|---|---|
| Navbar khách (1440) | *(ảnh minh họa `382-navbar-guest-1440.png` đã xóa)* |
| Navbar quản trị (1440) | *(ảnh minh họa `382-navbar-admin-1440.png` đã xóa)* |
| Navbar quản trị (1200, một hàng) | *(ảnh minh họa `382-navbar-admin-1200.png` đã xóa)* |
| Menu "Tài khoản ▾" đang mở (tên dài, đã escape) | *(ảnh minh họa `382-navbar-tai-khoan-mo-1440.png` đã xóa)* |
| Mobile 390 (menu và Tài khoản đang mở) | *(ảnh minh họa `382-navbar-mobile-390.png` đã xóa)* |

Các ảnh navbar kiểu icon ở mục "Ảnh chụp" phía trên là của Phase 38 trước khi hoàn tác. Ảnh trang chủ và trang quản
trị ở đó vẫn đúng.
