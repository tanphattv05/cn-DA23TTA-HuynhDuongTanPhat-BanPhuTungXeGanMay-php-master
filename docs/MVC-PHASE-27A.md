# Giai đoạn 27A — Làm mới giao diện storefront: khảo sát, 3 hướng thiết kế, kế hoạch 27B

27A chỉ khảo sát, làm trang xem trước tĩnh và lập kế hoạch. **Không sửa file nào trong `scr/`**, không
đụng database. Trang Admin không thuộc phạm vi.

## 1. Khảo sát giao diện hiện tại

| Nhóm | File |
|---|---|
| Layout | `frontend/includes/storefront/header.php`, `navbar.php` (menu "Sản phẩm" nhiều tầng), `footer.php`, `chat-widget.php`, `favorite-button.php` |
| View | `home/index`, `products/index`, `products/detail`, `products/reviews`, `cart/index`, `checkout/index`, `checkout/success`, `orders/index`, `orders/detail`, `favorites/index`, `profile/index`, `profile/addresses`, `auth/login`, `auth/register`, `auth/error` |
| CSS | `assets/css/style.css` (khoảng 28 KB, mọi quy tắc nằm dưới `.storefront-body`, biến `--mp-*`) |
| JS storefront | `navbar-menu.js`, `catalog-price-range.js`, `chat-widget.js`, `checkout-address.js`, `main.js` (rỗng) |
| Vendor | `vendor/bootstrap-5.3.3` (CSS + bundle JS cho storefront), `vendor/bootstrap-icons-1.11.3`; `bootstrap-5.3.8` chỉ dùng cho Admin |

Ghi chú quan trọng:
- `View::storefront` chạy header → navbar → view → footer trong cùng một phạm vi biến. Vì vậy view trang chủ
  đọc được `$navbarVehicles` và `$navbarCategories` (hãng xe, dòng xe, loại phụ tùng, số lượng) mà **không
  cần dữ liệu mới**.
- Thẻ sản phẩm ở danh sách chỉ có: ảnh, tên, loại, thương hiệu, giá, tồn kho, id, trạng thái yêu thích.
  Danh sách không có điểm đánh giá hay xe tương thích. Cả 3 bản xem trước chỉ dùng các trường này. Mã
  "SP-0012" lấy từ `id`.
- Snapshot `tests/fixtures/storefront-ui-protected.json` khóa toàn bộ `scr/assets/js`, gồm cả JS storefront,
  nhưng **không** khóa `assets/css` và view/include storefront. Sửa JS storefront ở 27B thì phải tạo lại
  snapshot sau khi rà soát.
- Các test chạy cô lập chỉ copy `assets/css/style.css`. Nếu tách thêm file CSS thì phải sửa danh sách copy
  trong 7 file test, nên 27B **giữ toàn bộ CSS storefront trong `style.css`**.

## 2. Danh sách KHÔNG ĐƯỢC ĐỔI

Các mục dưới đây do test PHP/browser hoặc JS dùng. Chỉ được đổi giao diện (class trang trí, CSS), không đổi
các hook này.

**Layout và khả năng truy cập**
- `body.storefront-body`.
- `a.skip-link[href="#main-content"]` (z-index ≥ 1000, nằm ngoài màn hình cho tới khi focus).
- `main#main-content`.
- **Mỗi view đúng 1 `<h1>`**.
- Footer có ≥ 3 link.
- **Không có `<script>` inline** (mọi script phải có `src`).
- Mọi input/select/textarea không ẩn có `id` và đúng 1 `<label for>`.
- Mọi `<img>` có `alt` khác rỗng.
- `<link>` tới `style.css?v=<sha256>` đứng **sau** `bootstrap.min.css`.
- Đường dẫn Bootstrap 5.3.3 và `main.js` giữ nguyên.

**Header, tìm kiếm, menu**
- `nav.navbar.navbar-expand-xxl`, `.navbar-brand`.
- `.navbar-toggler[data-bs-target="#mainNavbar"]` với `aria-controls="mainNavbar"`, `aria-expanded`,
  `aria-label`; `#mainNavbar.collapse.navbar-collapse`.
- Trong `nav` chỉ có **đúng 1** `a[aria-current="page"]`.
- `span.badge` đầu tiên trong `nav` là số lượng giỏ hàng.
- Link Admin chỉ hiện với admin. Khách thấy link đăng nhập và không có form POST nào trong `nav`.
- `form#navbar-search` GET tới `products.php`; `input#navbar-search-q[name=q]` có label; nút submit.
  Ràng buộc kích thước:
  - cao 40–55px;
  - từ 1400px: cùng hàng với logo, rộng 360–520px, header thấp hơn 190px;
  - dưới 1400px: nằm ở hàng 2, rộng bằng container.
- Menu "Sản phẩm":
  - toggle `#navbar-products-toggle` (`data-bs-toggle="dropdown"`, `data-bs-auto-close="outside"`) và
    `#navbar-products-menu`;
  - `.navbar-submenu`; `.navbar-submenu-toggle` (id `…-toggle`, `aria-haspopup`, `aria-expanded`,
    `aria-controls`); `.navbar-submenu-menu` cùng các trạng thái `.show`, `.navbar-submenu-start`,
    `.navbar-submenu-leaf`;
  - id `navbar-sub-vehicles`, `navbar-sub-brand-N`, `navbar-sub-model-N`, `navbar-sub-categories`,
    `category-all-products`, `category-all-vehicle`;
  - `.navbar-category-count`; `.navbar-category-empty` (là `span`, `aria-disabled="true"`,
    `pointer-events:none`, không nhận tab); `.navbar-submenu-current`, `.dropdown-item`.
  - **Breakpoint 1400px** đã gắn cứng trong `navbar-menu.js` (`matchMedia`) và trong test:
    - desktop: các cấp mở cạnh nhau, menu có `overflow-y: visible`;
    - mobile: các cấp xếp dưới nhau, menu cuộn được.
- Tài khoản: `#customer-account-toggle`, `#customer-account-menu`, form đăng xuất POST kèm
  `auth_csrf_token`.

**Danh mục, chi tiết, yêu thích, đánh giá**
- Lọc và kết quả:
  - `#vehicle-active`, `#vehicle-filter-clear` (chữ "Bỏ lọc xe");
  - `#catalog-results[data-total][data-page][data-pages]`;
  - `form#catalog-filters` GET `products.php`, không có `page`/CSRF, giữ các input ẩn;
  - `#catalog-filter-panel`, `.catalog-filter-toggle`, `#catalog-sort`;
  - `#catalog-price-range[data-min][data-max]`, `#catalog-min`, `#catalog-max`, `#price-low`, `#price-high`,
    `#price-low-label`, `#price-high-label`, `#price-range-note`.
- Thẻ và trang:
  - `.product-card`, `.card-title`, `.card-img-top`;
  - `nav.catalog-pagination[aria-label="Phân trang sản phẩm"]` (trang hiện tại có `aria-current`);
  - `.empty-state` kèm "Chưa có sản phẩm nào!".
- Yêu thích: `form.favorite-control` POST `toggle_favorite.php` (`csrf_token`, `product_id`, `operation`,
  `source`); nút có `aria-pressed`; `.favorite-icon-button`.
- Chi tiết:
  - `.product-copy`, `#compatible-vehicles`;
  - form `add_cart.php` (`csrf_token`, `product_id`, `#quantity`); khi hết hàng chỉ có 1 nút `disabled` và
    không có form.
- Đánh giá: `#product-reviews`, `#review-form`, `#review-rating`, `#review-comment`, `#review-delete`,
  `.review-summary`, `.review-item`.

**Giỏ, thanh toán, tài khoản**
- Giỏ: `form#cart-update`; `input[name="quantities[ID]"][form="cart-update"][min="0"]`.
- Thanh toán: `submit_token`; `#address-id` cùng `data-address`, `data-fullname`, `data-phone` (dùng bởi
  `checkout-address.js`).
- Mọi form ghi dữ liệu: `method="post"` và đúng 1 input ẩn `csrf_token`/`auth_csrf_token`.
- Giữ nguyên action: `../actions/{add_cart,update_cart,remove_cart,login,register,checkout}.php` và
  `/…/scr/actions/logout.php`.
- Ô mật khẩu không điền lại giá trị.
- Lỗi form có đúng 1 `role="alert"`.
- Nhãn trạng thái đơn lấy từ `OrderStatus::labels()`.

**Chat**
- `#chat-widget[data-chat-state][data-messages-url][data-action-url]`.
- `#chat-launcher`, `#chat-badge`, `#chat-panel[hidden]`, `#chat-title`, `#chat-close`, `#chat-status`,
  `#chat-messages`, `#chat-form`, `#chat-body`, `#chat-send`.
- JS tạo các class `.chat-message`, `.mine`, `.chat-bubble`, `.chat-meta` bằng `textContent`, giữ nguyên.

**Giá trị cũ bị khóa trong test** (`tests/storefront-ui-browser.mjs`). Đây là thông số của thiết kế cũ, bản
mới chắc chắn khác, nên 27B phải **cập nhật có chủ đích** (giữ nguyên ý nghĩa kiểm tra, chỉ đổi giá trị):

| Dòng | Kiểm tra | Giá trị cũ |
|---|---|---|
| 48 | `--mp-ink` | `#202328` |
| 54 | Nền header, navbar, brand-strip | `rgb(29,32,37)`, `rgb(18,20,24)` |
| 59 | Nền footer | `rgb(29,32,37)` |
| 58 | Chiều cao header | dưới 1400px: 80–250px; từ 1400px: ≤ 190px |
| 66 | `a.btn-danger`, `a.btn-dark` | chữ đúng `rgb(255,255,255)` |

Các kiểm tra sau giữ nguyên, không đổi:
- tương phản navbar/footer ≥ 4.5;
- không tràn ngang;
- focus: `#catalog-sort` và ô tìm kiếm có `box-shadow`; nút tìm kiếm, nút yêu thích và nút đánh giá có
  `outline` ≥ 3px.

## 3. Ba hướng thiết kế

Cả 3 hướng **chỉ dùng font hệ thống**: không tải font, không cần vendor woff2. Trên Windows có sẵn
Bahnschrift, Segoe UI Variable, Cascadia Mono, Palatino Linotype; máy khác sẽ rơi về font dự phòng trong
stack. Ảnh chụp cho thấy các font đã chọn hiển thị đủ dấu tiếng Việt.

Độ tương phản được tính theo công thức WCAG 2.x.

### Hướng 1 — Xưởng Đêm (garage tối, công nghiệp)

- **Cảm hứng:** xưởng sửa xe ban đêm, đồng hồ vòng tua, vạch sơn cảnh báo, tem kim loại.
- **Bảng màu:**

  | Vai trò | Màu |
  |---|---|
  | Nền | `#0E1013` |
  | Thẻ | `#171A1F` |
  | Thẻ phụ | `#20242B` |
  | Viền | `#2E333B` |
  | Chữ | `#F2F3F5` |
  | Chữ phụ | `#A9AFB9` |
  | Cam tín hiệu | `#FF6A13`, `#FF7A2E` |
  | Focus vàng | `#FFC53D` |
  | Còn hàng | `#3DDC84` |

- **Font:**
  - tiêu đề Bahnschrift (dạng hẹp, chữ hoa);
  - nội dung Segoe UI Variable;
  - mã, nhãn Cascadia Mono.
- **Nút:** góc vuông 3px, chữ hoa giãn chữ. Nút chính nền cam, chữ đen; nút phụ viền xám.
- **Thẻ sản phẩm:**
  - nền tối, vát góc dưới phải;
  - ảnh đặt trên nền "bàn thép" sáng, có vạch cam bên dưới;
  - mã SP và loại ghi bằng font mono; giá cam cỡ lớn.
- **Header:** đen, logo hình đai ốc lục giác, gạch cam dưới link đang mở, ô tìm kiếm tối với nút cam.
- **Hiệu ứng:**
  - kim đồng hồ quét khi tải trang;
  - thẻ nhấc lên và viền chuyển cam khi hover;
  - lưới mờ ở hero;
  - mọi hiệu ứng tắt khi `prefers-reduced-motion`.
- **Tương phản:**

  | Cặp màu | Tỉ lệ |
  |---|---|
  | Chữ / nền | 17,16 |
  | Chữ phụ / thẻ | 7,91 |
  | Giá cam / thẻ | 6,71 |
  | Chữ đen / nút cam | 6,56 |
  | Link menu | 13,86 |
  | Focus vàng | 12,07 |
  | Badge còn hàng | 10,68 |

  Tất cả **đạt AA**.
- **Lưu ý:**
  - Nút cam dùng chữ đen. Chữ trắng trên `#FF6A13` chỉ đạt 2,9, không đạt AA.
  - Vì vậy dòng 66 của test ("chữ nút phải trắng") phải đổi thành kiểm tra tương phản ≥ 4.5, hoặc dùng cam
    đậm `#C2410C` với chữ trắng (khoảng 5,2:1, kém nổi bật hơn).
  - Toàn trang nền tối nên cần làm lại form, bảng giỏ hàng và cảnh báo cho hợp nền tối. Khối lượng 27B lớn
    nhất trong 3 hướng.

### Hướng 2 — Phố Sáng (bán lẻ thân thiện, tươi sáng)

- **Cảm hứng:** cửa hàng phụ tùng đầu ngõ, hiện đại, dễ gần. Mua theo kiểu "chọn xe của bạn".
- **Bảng màu:**

  | Vai trò | Màu |
  |---|---|
  | Nền kem | `#F6F4EF` |
  | Thẻ | `#FFFFFF` |
  | Nền ảnh | `#EEF3EF` |
  | Mực | `#12211D` |
  | Chữ phụ | `#55615D` |
  | Xanh rêu | `#0B6E4F`, `#08543C` |
  | Chip | `#E3F1EA` / `#0B4F3A` |
  | Vàng nắng | `#FFD23F` |
  | Footer xanh đậm | `#0E2B22` |

- **Font:** Segoe UI Variable Display/Text, tiêu đề đậm 800, chữ khít.
- **Nút:** bo tròn dạng viên thuốc. Nút chính xanh chữ trắng; nút phụ trắng viền be.
- **Thẻ sản phẩm:**
  - bo 22px, bóng mềm;
  - ảnh trên nền xanh nhạt, loại phụ tùng là chip xanh, giá xanh đậm;
  - nhãn "Sắp hết hàng" vàng, "Hết hàng" đen;
  - **trên điện thoại thẻ chuyển nằm ngang** (ảnh trái, thông tin phải) để xem được nhiều sản phẩm hơn mà
    thẻ vẫn rộng hơn 200px như test yêu cầu.
- **Header:**
  - trắng; dải vàng phía trên mời chat;
  - ô tìm kiếm bo tròn lớn;
  - link đang mở là viên chip xanh.
- **Trang chủ:**
  - khung "Bạn đang đi xe hãng nào?" với 4 thẻ hãng, lấy từ `$navbarVehicles`;
  - hàng chip loại phụ tùng, lấy từ `$navbarCategories`;
  - hình xe tay ga trên khối vàng kèm nhãn dán.
- **Hiệu ứng:**
  - thẻ nhấc lên khi hover;
  - chip hãng xe đổi viền;
  - footer bo góc trên;
  - tắt chuyển động khi `prefers-reduced-motion`.
- **Tương phản:**

  | Cặp màu | Tỉ lệ |
  |---|---|
  | Mực / nền | 15,15 |
  | Chữ phụ / trắng | 6,45 |
  | Trắng / nút xanh | 6,25 |
  | Giá / trắng | 8,96 |
  | Mực / vàng | 11,53 |
  | Link | 5,69 |
  | Chip | 8,22 |

  Tất cả **đạt AA**.
- **Lưu ý:**
  - Nút giữ chữ trắng nên dòng 66 của test vẫn đúng.
  - Nền sáng gần với Bootstrap nhất nên giỏ, thanh toán, form ít rủi ro nhất.
  - Dễ trông "thương mại điện tử chung chung" nếu làm thiếu chi tiết. Cá tính nằm ở khối vàng, chip và thẻ
    hãng xe.

### Hướng 3 — Bản Vẽ Kỹ Thuật (catalogue, biên tập)

- **Cảm hứng:** catalogue phụ tùng in giấy, bản vẽ cơ khí có đường kích thước, chú thích đánh số, tem kiểm
  định.
- **Bảng màu:**

  | Vai trò | Màu |
  |---|---|
  | Giấy | `#F3F0E8` |
  | Tờ | `#FBFAF6` |
  | Mực xanh than | `#13233F` |
  | Chữ phụ | `#4E5A6E` |
  | Đỏ đua | `#C8102E` (chữ giá `#B00E28`) |
  | Xanh bản vẽ | `#1F4E99` |
  | Đường lưới | `#C9C3B4` |

- **Font:**
  - tiêu đề có chân Palatino Linotype (dự phòng Iowan Old Style, Georgia);
  - nhãn, giá, menu Cascadia Mono;
  - nội dung Segoe UI.
- **Nút:** góc vuông, viền 1,5px, chữ mono hoa. Nút đỏ có bóng đặc lệch 4px màu mực.
- **Thẻ sản phẩm:**
  - như một tờ thông số: dòng "LOẠI · SP-0012" ngăn bằng nét đứt;
  - dấu góc kiểu bản vẽ quanh ảnh;
  - giá mono đỏ;
  - hover dịch thẻ lên kèm bóng đặc.
- **Header:**
  - nền giấy, viền đôi phía dưới;
  - dải mực "CATALOGUE PHỤ TÙNG";
  - menu chữ mono hoa, gạch đỏ dưới link đang mở.
- **Trang chủ:**
  - bản vẽ SVG cụm phanh đĩa với chú thích 01/02/03;
  - bảng thông số (4 hãng xe, 8 loại, COD) lấy từ dữ liệu menu;
  - các mục đánh số 01–06.
- **Hiệu ứng:** gần như tĩnh, chỉ có bóng đặc khi hover và nền lưới giấy. Rất ít chuyển động.
- **Tương phản:**

  | Cặp màu | Tỉ lệ |
  |---|---|
  | Mực / giấy | 13,76 |
  | Chữ phụ | 6,12 |
  | Giá đỏ | 6,84 |
  | Trắng / nút đỏ | 5,88 |
  | Giấy / nền mực | 13,76 |
  | Xanh bản vẽ | 7,07 |
  | Focus đỏ | 5,17 |

  Tất cả **đạt AA**. Đường lưới chỉ để trang trí, không mang nội dung.
- **Lưu ý:**
  - Nút đỏ chữ trắng nên dòng 66 của test vẫn đúng.
  - Cá tính rõ nhất, hợp đồ án "catalogue phụ tùng".
  - Font mono làm chữ dài hơn, cần canh kỹ ở 390px.
  - Bản vẽ SVG phải để inline trong view (không dùng script) và gắn `aria-hidden`.

## 4. Trang xem trước

Thư mục `docs/design-preview/`:
- `huong-1.html`, `huong-2.html`, `huong-3.html`: mở thẳng bằng trình duyệt. Mỗi trang dùng Bootstrap
  5.3.3 và Bootstrap Icons local qua đường dẫn tương đối `../../scr/assets/vendor/…` và ảnh sản phẩm thật
  trong `scr/assets/images/products/`. Không CDN, không font online.
- Mỗi trang gồm:
  - header và menu "Sản phẩm" 4 tầng;
  - hero trang chủ;
  - thanh "Đang lọc theo xe" và lưới 4 thẻ sản phẩm (thẻ 2 đã yêu thích, thẻ 3 hết hàng, thẻ 4 cố ý trỏ tới
    ảnh không tồn tại để xem ảnh thay thế);
  - phân trang;
  - một phần trang chi tiết (ảnh, giá, tồn kho, số lượng, thêm giỏ, yêu thích, xe tương thích, điểm đánh
    giá);
  - footer và nút chat.
- Markup dùng **đúng id/class của view thật**. Nghĩa là thiết kế đạt được bằng CSS cộng một số thay đổi
  nhỏ trong view.
- Thêm `#menu` vào URL (ví dụ `huong-1.html#menu`) để mở sẵn menu Theo hãng xe → Honda → Vision.
- Ảnh chụp bằng Edge headless (full page):
  - `huong-N-1366.png` và `huong-N-390.png`;
  - thêm `huong-N-menu-1440.png` (menu desktop mở cạnh nhau) và `huong-N-menu-390.png` (menu mobile xếp
    tầng).
- Kiểm tra lúc chụp, cả 12 ảnh:
  - không tràn ngang;
  - Bootstrap và icon đã tải;
  - 1 `<h1>`;
  - ô tìm kiếm cao 46px;
  - ảnh thay thế hiện ở thẻ 4;
  - không có lỗi JS.
- Trang xem trước có script inline (mở menu, ảnh thay thế), chỉ dùng cho tài liệu. Ở 27B các chức năng
  này nằm trong file `.js`.

## 5. Kế hoạch 27B (sau khi chọn hướng)

Nguyên tắc:
- Chỉ sửa view, include, `style.css` và JS storefront. Không đụng Controller/Model/Service/SQL.
- Giữ mọi mục ở phần 2.
- Mỗi nhóm làm xong chạy test rồi dừng báo cáo.

| Bước | Nhóm trang | File sửa | Rủi ro test | Kiểm tra |
|---|---|---|---|---|
| 27B.1 | Nền tảng: biến màu, chữ, nút, form, cảnh báo, badge; header, navbar, menu nhiều tầng, footer, chat | `style.css` (thay khối biến và phần base), `header.php` (thêm class theme nếu cần), `navbar.php` (chỉ class/icon trang trí), `footer.php`, `chat-widget.php` | Các giá trị cũ ở dòng 48/54/58/59/66 của `storefront-ui-browser.mjs` cần cập nhật có chủ đích; kích thước ô tìm kiếm; vị trí các cấp menu cạnh nhau ở 1440 | Harness `--isolated`, `--navbar-browser`, selector `--browser`, `--chat-browser` |
| 27B.2 | Trang chủ | `home/index.php` (hero, thẻ hãng xe/chip loại lấy từ `$navbarVehicles`/`$navbarCategories`, mục lợi ích) | Đúng 1 `h1`; link "Xem sản phẩm" là `a.btn-danger`; SVG trang trí `aria-hidden` | `frontend-foundation`, `storefront-ui`, ảnh 390/768/1440 |
| 27B.3 | Danh sách, chi tiết, đánh giá, yêu thích, ảnh thay thế | `products/index.php`, `detail.php`, `reviews.php`, `favorite-button.php`, `favorites/index.php`; xử lý ảnh lỗi trong `main.js` (đã nạp ở mọi trang; tránh thêm file và thẻ script mới) | Snapshot JS (tạo lại sau rà soát); hook bộ lọc giá; `#vehicle-active`; thẻ rộng hơn 200px ở 390px; `aria-pressed` | `storefront-product-catalog`, `storefront-vehicle-selector`, `storefront-favorites --favorites-browser`, `storefront-product-reviews` |
| 27B.4 | Giỏ hàng, thanh toán, đặt hàng thành công, đơn của tôi, chi tiết đơn | `cart/index.php`, `checkout/index.php`, `checkout/success.php`, `orders/index.php`, `orders/detail.php` | `quantities[ID]`/`form="cart-update"`, `submit_token`, `#address-id`, nhãn trạng thái dùng chung | `cart-mvc`, `checkout-mvc`, `storefront-order-mvc`, `customer-purchase-access`, `storefront-addresses` |
| 27B.5 | Hồ sơ, địa chỉ, đăng nhập/đăng ký, trang lỗi | `profile/index.php`, `profile/addresses.php`, `auth/login.php`, `auth/register.php`, `auth/error.php` | `role="alert"` duy nhất, mật khẩu không điền lại, label | `auth-mvc`, `storefront-profile`, `storefront-addresses` |
| 27B.6 | Rà soát chung | Trạng thái trống/lỗi, bàn phím, focus, `prefers-reduced-motion`, 390 → 1920px | Snapshot, final-handover (link tài liệu) | Lint toàn bộ, mọi suite `--isolated`, 4 chế độ browser, ảnh trước/sau; cập nhật `TESTING.md`, `MVC-PHASE-27B.md` |

Quyết định cần chốt trước 27B:
1. **Chọn hướng** 1, 2 hoặc 3 (có thể mượn chi tiết từ hướng khác).
2. **Breakpoint menu 1400px.** Ở 1366px (laptop phổ biến) navbar đang thu gọn, có nút ☰. Đề xuất **giữ
   1400px**, vì hạ xuống sẽ phải sửa `navbar-menu.js` (file đang được snapshot khóa) và các test vị trí menu.
3. Nếu chọn hướng 1: dùng nút cam chữ đen (đổi dòng 66 của test thành kiểm tra tương phản) hay cam đậm
   chữ trắng.

## Checklist XAMPP (27A)

1. Mở `docs/design-preview/huong-1.html` (2, 3) bằng trình duyệt, xem ở cửa sổ rộng và hẹp.
2. Thêm `#menu` vào URL để xem menu đang mở; bấm từng cấp menu.
3. Tab bằng bàn phím: focus phải thấy rõ.
4. So sánh với ảnh `.png` cùng thư mục.
