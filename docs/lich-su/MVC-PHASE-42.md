# Giai đoạn 42 — Chi tiết đơn hàng: bấm sản phẩm để mở trang sản phẩm

Trên trang chi tiết đơn, mỗi dòng sản phẩm còn trong hệ thống giờ là link:

- **Khách hàng:** ảnh và tên mở trang sản phẩm.
- **Quản trị:** tên mở form sửa sản phẩm.

Sản phẩm đã bị xóa khỏi hệ thống không có link. DB thật không bị ghi; schema không đổi.

## Thay đổi

### Trang chi tiết đơn của khách (`pages/order-detail.php`)

- **Link:** ảnh và tên sản phẩm là link tới `product-detail.php?id=<product_id>`, lấy `product_id` của `order_details`.
  Cả hai link có `aria-label="Xem sản phẩm <tên>"`.
- **Kiểu tên:** chữ đậm như trước, không gạch chân, hover chuyển màu đỏ thương hiệu.
- **Kiểu ảnh:** con trỏ bấm được, hover có viền nhẹ (`#d5d9de`).
- **Bàn phím:** focus giữ viền như mọi link của storefront.
- **Sản phẩm đã bị xóa** (không còn trong bảng `products`): không tạo link, giữ chữ "Sản phẩm không còn tồn tại" và
  giá đã lưu.
- **Tên và giá giữ logic cũ:**
  - giá là giá lịch sử (`order_details.price`);
  - bảng `order_details` chỉ lưu `product_id`, số lượng và giá, không lưu tên. Vì vậy tên vẫn lấy từ bảng `products`
    như trước giai đoạn này: sản phẩm đổi tên thì dòng đơn hiện tên mới, giá vẫn là giá lúc mua.
  - Muốn giữ cả tên lịch sử thì phải thêm cột vào `order_details` (cần migration). Giai đoạn này không làm việc đó.

### Danh sách đơn hàng của khách

Trang `pages/my-orders.php` (yêu cầu ghi "orders.php") chỉ hiện mã đơn, người nhận, tổng tiền, trạng thái, ngày; không
có tên hay ảnh sản phẩm, nên không có gì để gắn link.

### Trang chi tiết đơn của quản trị (`admin/order-detail.php`)

- Tên sản phẩm là link tới `product-form.php?id=<product_id>`, có `aria-label="Sửa sản phẩm <tên>"`.
- Sản phẩm đã xóa giữ chữ "Sản phẩm không còn trong hệ thống (#id)", không có link.

### Dữ liệu (MVC)

- Hai truy vấn sẵn có (`StorefrontOrder::items`, `Order::items`) đã `LEFT JOIN products`. Chúng chỉ thêm một cột
  `p.id IS NOT NULL AS product_exists`; không thêm truy vấn nào theo từng dòng.
- Controller của khách tạo `productUrl`, hoặc `null` khi sản phẩm không còn.
- View chỉ hiển thị và escape; tên có ký tự đặc biệt được escape cả trong chữ lẫn trong `aria-label`.

## File

| File | Thay đổi |
|---|---|
| `scr/backend/Models/StorefrontOrder.php`, `scr/backend/Models/Order.php` | Thêm cột `product_exists` vào truy vấn dòng đơn sẵn có. |
| `scr/backend/Controllers/Storefront/OrderController.php` | Tạo `productUrl` cho dòng còn sản phẩm. |
| `scr/frontend/Views/storefront/orders/detail.php` | Ảnh và tên là link; sản phẩm đã xóa giữ chữ. |
| `scr/frontend/Views/admin/orders/detail.php` | Tên là link tới form sửa sản phẩm; sản phẩm đã xóa giữ chữ. |
| `scr/assets/css/style.css` | Kiểu link tên (đậm, không gạch chân, hover đỏ) và ảnh (con trỏ, viền khi hover). |
| `tests/order-product-links.php`, `tests/order-product-links-browser.mjs` | **Suite mới.** |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng 4 file `scr` đã sửa thuộc nhóm được bảo vệ (2 Model, Controller khách, view quản trị). |

## Kiểm thử

Suite mới **`tests/order-product-links.php --isolated [--browser]`**.

Dữ liệu test (DB cô lập):

- Đơn #1 của khách có 3 dòng:
  - sản phẩm tên có ký tự đặc biệt `Bugi NGK <b>Iridium</b> & "Xịn"`;
  - sản phẩm bị đổi tên và giá sau khi mua (120.000 ₫ → 200.000 ₫);
  - dòng của sản phẩm đã xóa: `product_id` 999999, chỉ có trong DB test, tạo bằng cách tạm tắt kiểm tra khóa ngoại như
    test cũ.
- Đơn #2 của khách khác.

**PHP (13; 14 khi chạy kèm trình duyệt):**

- **Dòng 1:** ảnh và tên link tới `product-detail.php?id=1`, `aria-label` đúng, tên vẫn nằm trong `<strong>`.
- **Escape:** ký tự đặc biệt được escape trong chữ và `aria-label`.
- **Sản phẩm đổi tên / giá:** link vẫn id 2, giá đã lưu 120.000 ₫, không có 200.000.
- **Sản phẩm đã xóa:** không có link, hiện "Sản phẩm không còn tồn tại", giá 50.000 ₫.
- **Đích của link:** trang sản phẩm mở đúng.
- **IDOR:** khách không xem được đơn của người khác (404, không lộ tên sản phẩm).
- **Danh sách đơn:** không hiện sản phẩm nên không có link.
- **Quản trị:** tên link `product-form.php?id=1/2`; sản phẩm đã xóa không có link; tên được escape; giá đã lưu.
- **MVC:**
  - `product_exists` đến từ truy vấn `LEFT JOIN` sẵn có;
  - controller gọi `items()` một lần, không truy vấn trong vòng lặp;
  - hai view không truy cập DB.

**Trình duyệt (Edge headless, 8):**

- **Kiểu:** tên đậm, không gạch chân; ảnh có con trỏ bấm được.
- **Hover:** tên đỏ `rgb(163, 21, 38)`, ảnh có viền.
- **Bàn phím:** Tab tới link ảnh có viền focus.
- **Bấm:** bấm tên mở `product-detail.php?id=1`; bấm ảnh sản phẩm đổi tên mở `product-detail.php?id=2`.
- **Quản trị:** 2 tên là link, dòng đã xóa không; bấm tên mở `product-form.php?id=2` đúng sản phẩm.
- Không có lỗi console.

### Số check

Mỗi lệnh chạy một lần, đạt ngay lượt chạy toàn phần. PHP lint 185/185 (trước 184), `node --check` 19/19 (trước 18),
`git diff --check` đạt.

| Kiểm thử | Trước (41) | Sau (42) |
|---|---|---|
| order-product-links.php `--isolated` (mới) | — | **13/13** |
| `order-product-links.php --isolated --browser` (PHP / trình duyệt) | — | **14 / 8** |
| final-handover.php `--isolated` | 524/524 | **528/528** |
| **Tổng các suite** | 3180/3180 | **3197/3197** |
| architecture-finalization (gồm chi tiết đơn khách và quản trị cũ, IDOR) | 1855/1855 | 1855/1855 |
| các chế độ trình duyệt khác | không đổi | không đổi, đạt |

Các suite khác giữ nguyên số và đạt. Test cũ về chi tiết đơn (`storefront-order-mvc.php`, `admin-order-detail.php`
trong architecture-finalization) không phải sửa.

## Ảnh chụp

| | |
|---|---|
| Chi tiết đơn của khách (dòng thường, dòng đổi tên, dòng sản phẩm đã xóa; ảnh đầu đang có viền focus bàn phím) | *(ảnh minh họa `chi-tiet-don-khach.png` đã xóa)* |
| Chi tiết đơn quản trị (tên là link; dòng sản phẩm đã xóa không có link) | *(ảnh minh họa `chi-tiet-don-quan-tri.png` đã xóa)* |

## Checklist XAMPP

- Đăng nhập khách hàng, mở "Đơn hàng của tôi" → một đơn → bấm ảnh hoặc tên sản phẩm → mở trang sản phẩm.
- Đăng nhập quản trị → Đơn hàng → Xem chi tiết → bấm tên sản phẩm → mở form sửa sản phẩm.

## Phase 42.1 — Bỏ "Quay lại sản phẩm" ở trang chi tiết; một kiểu thẻ sản phẩm cho cả 3 trang

### A. Trang chi tiết sản phẩm

- Đã xóa link "← Quay lại sản phẩm" dưới hàng nút "Thêm vào giỏ hàng" / "Mua ngay" (`products/detail.php`) và CSS
  `.back-link` (2 quy tắc). Không còn link về `products.php` trong khối mua hàng.
- Mọi phần khác giữ nguyên: ảnh, giá, số lượng, 2 nút, yêu thích, đánh giá.
- Khoảng cách dưới hàng nút: form và khối hết hàng vẫn có `mb-3`, cộng phần đệm của khung. Đo được 16–56px tới đáy
  khung mua hàng ở 1440 và 390, không có khoảng trống thừa.
- Link "Quay lại danh sách" ở trạng thái lỗi (sản phẩm không tồn tại) nằm ngoài khối mua hàng nên được giữ.

### B. Một kiểu thẻ cho trang Sản phẩm, trang chủ ("Sản phẩm mới") và trang Yêu thích

Partial `scr/frontend/includes/storefront/product-card.php` chỉ còn **một** kiểu thẻ; đã bỏ nhánh chế độ `$cardMode` của
Phase 41. Còn hai biến cấu hình, chỉ để đặt đúng đường dẫn và cấp tiêu đề:

- `$cardPages`, `$cardRoot`: tiền tố đường dẫn tương đối (trang chủ nằm ở thư mục gốc `scr/`);
- `$cardHeading`: `h3` dưới tiêu đề "Kết quả sản phẩm" / "Sản phẩm mới", `h2` ở trang Yêu thích (dưới `h1`).

**Bộ dòng thông tin đã thống nhất cho cả 3 trang**, từ trên xuống:

1. Ảnh, có link tới trang sản phẩm; trái tim ở góc trên phải ảnh (lưu / bỏ yêu thích như trước).
2. Danh mục (chữ nhỏ, màu phụ).
3. Tên, có link tới `product-detail.php?id=…` với `aria-label="Xem sản phẩm <tên>"`. Tối đa 2 dòng, có `title` đầy đủ.
4. Giá (`Money::format`).
5. "Thương hiệu: …".
6. "Còn hàng: N" hoặc nhãn "Hết hàng".
7. Đáy thẻ (`mt-auto`): một nút "Thêm vào giỏ hàng" có icon giỏ, nền đỏ thương hiệu, rộng hết thẻ, cao ≥ 44px. Hết hàng
   thì là nút "Hết hàng" bị vô hiệu hóa.

Lý do chọn bộ dòng này: giữ đủ thông tin của thẻ trang Sản phẩm cũ (danh mục, thương hiệu) và dòng tồn kho của thẻ
Yêu thích. Model `Favorite::products` được bổ sung danh mục và thương hiệu (cùng một truy vấn, `JOIN categories`) để
trang Yêu thích cũng đủ các dòng.

**Cách hiển thị link và nút:**

- Link ảnh có `tabindex="-1"` và `aria-hidden="true"`: nó lặp lại link tên, nên bàn phím và trình đọc màn hình chỉ gặp
  một link mỗi thẻ.
- Nút "Xem chi tiết" (`btn-dark`) đã bỏ. CSS thẻ cũ đã gộp: `.product-card .card-title` thay bằng `.product-card-name`,
  `.product-card small` thay bằng `.product-card-category`.

**"Thêm vào giỏ hàng" từ thẻ:**

- Thẻ có đúng form của nút ở trang chi tiết: POST `actions/add_cart.php`, CSRF giỏ hàng, `quantity=1`,
  `action=add_to_cart`.
- Trang Sản phẩm và trang chủ nhận token CSRF giỏ hàng từ controller (`CartCsrf::token()`), như trang chi tiết và
  trang Yêu thích. Không thêm cơ chế mới.
- Khách chưa đăng nhập và tài khoản quản trị nhận cùng phản hồi như khi bấm ở trang chi tiết:
  - khách chưa đăng nhập → chuyển tới trang đăng nhập (302);
  - quản trị → bị từ chối (403);
  - không thêm gì vào giỏ.

### File sửa (42.1)

| File | Thay đổi |
|---|---|
| `scr/frontend/Views/storefront/products/detail.php` | Bỏ link "← Quay lại sản phẩm". |
| `scr/frontend/includes/storefront/product-card.php` | Một kiểu thẻ dùng chung (bỏ nhánh chế độ, bỏ "Xem chi tiết", thêm nút giỏ hàng). |
| `scr/frontend/Views/storefront/favorites/index.php` | Dùng `$cardHeading = 'h2'` thay cho chế độ thẻ. |
| `scr/backend/Controllers/Storefront/ProductController.php`, `HomeController.php` | Truyền token CSRF giỏ hàng cho thẻ. |
| `scr/backend/Models/Favorite.php` | Lấy thêm danh mục và thương hiệu trong cùng truy vấn. |
| `scr/assets/css/style.css` | Xóa `.back-link`; gộp CSS thẻ cũ vào kiểu thẻ chung. |
| `tests/product-card-cart.php`, `tests/product-card-cart-browser.mjs` | **Suite mới.** |
| `tests/cart-mvc.php`, `tests/storefront-ui-browser.mjs` | Kiểm tra Phase 34 đổi từ "có link Quay lại sản phẩm" sang "không có link, khoảng dưới hàng nút cân đối". |
| `tests/storefront-product-mvc.php`, `storefront-product-catalog.php`, `storefront-search.php`, `storefront-vehicle-selector.php` | Đọc id sản phẩm từ link tên của thẻ (mỗi thẻ có 2 link cùng đích: ảnh và tên). |
| `tests/storefront-product-mvc.php` (kiểm tra link quay lại), `tests/money-format.php` (1 lần `Money::format` trong partial) | Cập nhật theo 42.1. |
| `tests/home-navbar-admin.php`, `tests/favorites-card.php` | Kiểm tra thẻ trang chủ / trang Sản phẩm / Yêu thích theo kiểu thẻ chung (không còn "Xem chi tiết"). |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng 3 file `scr` đã sửa thuộc nhóm được bảo vệ (HomeController, ProductController, Favorite). |

### Kiểm thử (42.1)

Suite mới **`tests/product-card-cart.php --isolated [--browser]`**: DB cô lập, 8 sản phẩm (1 hết hàng, 1 tên rất
dài), khách hàng có 3 sản phẩm yêu thích.

- **PHP (10; 11 khi chạy kèm trình duyệt):**
  - **Trang chi tiết:** không có "Quay lại sản phẩm"; không có link về `products.php` trong khối mua hàng; không còn
    CSS `.back-link`; 2 nút giữ nguyên.
  - **Trang Sản phẩm, trang chủ, Yêu thích** (3 kiểm tra, mỗi trang mọi thẻ):
    - link ảnh và link tên đúng `product-detail.php?id=…`, `title` và `aria-label`;
    - trái tim; danh mục, thương hiệu, tồn kho;
    - 1 nút "Thêm vào giỏ hàng" (form `add_cart.php`, CSRF, số lượng 1), hoặc nút "Hết hàng" bị vô hiệu hóa;
    - khối nút `mt-auto`; không có "Xem chi tiết".
  - **Partial:** một kiểu thẻ, không có nhánh chế độ.
  - **Thêm vào giỏ** (khách hàng, từ trang Sản phẩm và trang chủ): giỏ có sản phẩm, về trang giỏ hàng.
  - **CSRF sai:** bị từ chối, không thêm gì.
  - **Khách chưa đăng nhập và quản trị:** thẻ và trang chi tiết nhận cùng mã HTTP và cùng đích chuyển hướng; không thêm
    gì vào giỏ.
- **Trình duyệt (Edge headless, 15), 3 trang × 1440 và 390:**
  - thẻ cùng hàng cao bằng nhau, nút cùng top (±1px);
  - nút rộng bằng thân thẻ, ≥ 44px; tên ≤ 2 dòng; không có "Xem chi tiết"; không tràn ngang;
  - trang chi tiết ở 1440 và 390: không có "Quay lại sản phẩm", khoảng dưới hàng nút cân đối;
  - không có lỗi console.

### Số check (42.1)

PHP lint 186/186 (trước 185), `node --check` 20/20 (trước 19), `git diff --check` đạt.

| Kiểm thử | Trước (42) | Sau (42.1) |
|---|---|---|
| product-card-cart.php `--isolated` (mới) | — | **10/10** |
| `product-card-cart.php --isolated --browser` (PHP / trình duyệt) | — | **11 / 15** |
| architecture-finalization.php `--isolated` | 1855/1855 | **1859/1859** |
| final-handover.php `--isolated` | 528/528 | **533/533** |
| **Tổng các suite** | 3197/3197 | **3216/3216** |
| `--navbar-browser`; `--favorites-browser` (PHP / trình duyệt) | 1857 / 450; 1857 / 468 | **1861 / 450; 1861 / 468** |
| home-navbar-admin, favorites-card, money-format (PHP / trình duyệt nếu có) | 49 (50 / 65); 10 (11 / 13); 68 | không đổi số, kiểm tra cập nhật theo thẻ chung |

**Lượt chạy toàn phần đầu tiên hỏng ở 3 test** cũ còn giả định thiết kế trước 42.1, và các chế độ trình duyệt chạy sau
chúng cũng dừng theo. Đã sửa, rồi chạy lại toàn bộ một lần: đạt hết như bảng.

- `storefront-product-mvc.php` "Detail back link retained" đòi trang chi tiết có `href="products.php"`. Nay kiểm tra
  không còn link đó, và danh mục vẫn mở được qua mục "Sản phẩm" trên navbar.
- `money-format.php` đếm 2 lần `Money::format` trong partial thẻ. Nay chỉ còn 1, vì chỉ còn một kiểu thẻ.
- `home-navbar-admin.php` đếm 10 form thêm giỏ trên trang Sản phẩm. Dữ liệu test có 1 sản phẩm hết hàng, nên đúng là
  9 form cộng 1 nút "Hết hàng" bị vô hiệu hóa.

### Ảnh chụp (42.1)

| | |
|---|---|
| Khối mua hàng trang chi tiết — desktop 1440 | *(ảnh minh họa `421-khoi-mua-hang-1440.png` đã xóa)* |
| Khối mua hàng trang chi tiết — mobile 390 | *(ảnh minh họa `421-khoi-mua-hang-390.png` đã xóa)* |
| Trang Sản phẩm (1440) | *(ảnh minh họa `421-trang-san-pham.png` đã xóa)* |
| Trang chủ — khu vực "Sản phẩm mới" (1440) | *(ảnh minh họa `421-trang-chu-san-pham-moi.png` đã xóa)* |
| Trang Yêu thích (1440) | *(ảnh minh họa `421-trang-yeu-thich.png` đã xóa)* |

## Phase 42.2 — Bỏ nút "Thêm vào giỏ hàng" trên thẻ; bấm sản phẩm trong giỏ hàng để xem chi tiết

### A. Thẻ sản phẩm (trang Sản phẩm, "Sản phẩm mới" ở trang chủ, trang Yêu thích)

- **Đã xóa khỏi thẻ dùng chung** (`product-card.php`): nút "Thêm vào giỏ hàng", nút "Hết hàng" bị vô hiệu hóa đứng thay
  nó, form `add_cart` và biến đường dẫn `$cardActions`.
- **Đã xóa phần chỉ phục vụ nút đó:**
  - token CSRF giỏ hàng truyền cho view ở `ProductController::index` và `HomeController`;
  - biến `csrfToken` truyền thừa cho view Yêu thích ở `FavoriteController::index`. Token của nút trái tim vẫn nằm
    trong `favoriteState` như trước;
  - CSS `.product-card-cart`.
- **Thẻ còn:** ảnh (link), trái tim, danh mục, tên (link, tối đa 2 dòng), giá, thương hiệu, "Còn hàng: N" hoặc nhãn
  "Hết hàng". Dòng tồn kho nay là dòng cuối (`mb-0`) nên không còn khoảng trống thừa ở đáy thẻ. Các thẻ trong một hàng
  vẫn cao bằng nhau (`h-100`).
- **Trang chi tiết sản phẩm giữ nguyên** "Thêm vào giỏ hàng" / "Mua ngay" và `actions/add_cart.php`.

### B. Giỏ hàng và thanh toán

- **Giỏ hàng** (`cart/index.php`): ảnh và tên mỗi dòng là link tới `product-detail.php?id=<id>`, có
  `aria-label="Xem sản phẩm <tên>"`.
  - Dùng lại đúng kiểu link của chi tiết đơn (Phase 42): `.order-line-name`, `.order-line-image-link` — tên đậm, không
    gạch chân, hover đỏ; ảnh có con trỏ bấm được, viền nhẹ khi hover.
  - Ô số lượng, nút "Xóa", tổng tiền giữ nguyên.
- **Thanh toán** (`checkout/index.php`): danh sách bên phải chỉ có tên (không có ảnh), nên tên là link cùng kiểu.
- **Cuộn dọc riêng của khung bảng giỏ hàng.** CSS của dự án không đặt `max-height` hay `overflow-y` cho khung này. Đo
  trong trình duyệt tìm ra hai nguyên nhân, đều nằm ở web:
  1. **Chú thích bảng ẩn (thanh cuộn dọc ~1px).**
     - `<caption class="visually-hidden">` không bị Bootstrap chuyển sang `position:absolute`
       (`.visually-hidden:not(caption)`). Nó vẫn là chú thích cao 1px với lề -1px, đặt dưới bảng
       (`caption-side: bottom`).
     - Nó lòi ra 1px khỏi khung (`scrollHeight` 506 > `clientHeight` 505). Khung có `overflow-x:auto` nên trình duyệt
       tự đặt `overflow-y:auto` và hiện thanh cuộn dọc cho 1px đó.
     - Sửa: đưa chú thích lên đầu bảng (`caption-side: top`). Phần 1px tràn lên trên không tạo vùng cuộn; chú thích
       vẫn còn cho trình đọc màn hình.
  2. **Nhãn ẩn trong bảng làm tràn cả trang ở 390px** (trang rộng 656px). Đây là lỗi có từ trước, lộ ra khi kiểm tra
     "Cart 390".
     - Nhãn "Số lượng …" của ô số lượng và chữ ẩn "Thao tác" ở tiêu đề cột là `position:absolute`. Khung
       `.table-responsive` không phải phần tử định vị, nên chúng thoát khỏi phần cắt `overflow` của khung và kéo rộng
       cả trang.
     - Sửa: `.table-responsive { position:relative; }`.

  Sau khi sửa, ở 1440 khung cao đúng bằng bảng (`scrollHeight` = `clientHeight`, không có cuộn dọc). Ở 390 chỉ bảng cuộn
  ngang trong khung (760/364), trang không tràn.

**Về kiểm tra "Cart 390" bị hỏng giữa chừng:**

- Điều kiện của test đúng: cuộn ngang trong khung được phép, trang không được tràn ngang.
- Vế sai là "trang không tràn" (trang rộng 656 > 390), tức lỗi nằm ở web, nên đã sửa web (mục 2 ở trên), không sửa
  điều kiện.
- Phần chẩn đoán tạm chèn vào test để tìm nguyên nhân đã được gỡ; nhãn kiểm tra trở về như cũ.
- Cũng trong lúc này, test bấm ảnh dòng cuối dùng `scrollIntoView` cuộn mượt (Bootstrap bật `scroll-behavior:smooth`),
  nên toạ độ được đo khi trang còn đang cuộn. Đã đổi sang cuộn tức thì (lỗi của test, không phải của web).

### File sửa (42.2)

| File | Thay đổi |
|---|---|
| `scr/frontend/includes/storefront/product-card.php` | Bỏ khối nút (form `add_cart`, nút "Hết hàng" vô hiệu hóa); dòng tồn kho là dòng cuối. |
| `scr/backend/Controllers/Storefront/ProductController.php`, `HomeController.php`, `FavoriteController.php` | Gỡ token CSRF chỉ phục vụ nút trên thẻ. |
| `scr/frontend/Views/storefront/cart/index.php` | Ảnh và tên là link tới trang sản phẩm. |
| `scr/frontend/Views/storefront/checkout/index.php` | Tên là link tới trang sản phẩm. |
| `scr/assets/css/style.css` | Xóa `.product-card-cart`; `.table-responsive { position:relative }`; chú thích ẩn của bảng ở trên (`caption-side: top`). |
| `tests/cart-links.php`, `tests/cart-links-browser.mjs` | **Suite mới.** |
| `tests/favorites-card.php`, `tests/favorites-card-browser.mjs` (Phase 41), `tests/product-card-cart.php`, `tests/product-card-cart-browser.mjs` (42.1), `tests/home-navbar-admin.php` (38) | Kiểm tra nút trên thẻ đổi thành kiểm tra **không còn nút**. Đo căn hàng nút đổi thành đo chiều cao thẻ và khoảng trống ở đáy thẻ. "Thêm giỏ từ thẻ" đổi thành thêm giỏ ở trang chi tiết mở từ thẻ (khách hàng, CSRF sai, khách chưa đăng nhập 302 → đăng nhập, quản trị 403). Số check của các suite này không đổi. |
| `tests/storefront-favorites.php` | Kiểm tra "chỉ thẻ còn hàng có form thêm giỏ" đổi thành: không còn form thêm giỏ trên thẻ, thẻ hết hàng vẫn ghi "Hết hàng". |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng 3 controller đã sửa. |

### Kiểm thử (42.2)

Suite mới **`tests/cart-links.php --isolated [--browser]`**: DB cô lập, 4 sản phẩm (1 hết hàng, 1 tên có ký tự đặc
biệt); khách hàng có 3 sản phẩm yêu thích và 3 dòng trong giỏ.

- **PHP (12; 13 khi chạy kèm trình duyệt):**
  - **Thẻ ở 3 trang:** link ảnh và tên đúng, có trái tim; không có form `add_cart`, không có "Thêm vào giỏ hàng", không
    có nút nào ngoài trái tim; sản phẩm hết hàng vẫn ghi "Hết hàng".
  - **Không còn code thừa:** partial, controller, view, CSS không còn form, CSRF hay CSS của nút cũ.
  - **Trang chi tiết:** "Thêm vào giỏ hàng" vẫn thêm vào giỏ; "Mua ngay" vẫn chuyển tới thanh toán.
  - **Giỏ hàng:**
    - mỗi dòng có link ảnh và tên đúng `product-detail.php?id=…` với `aria-label`; còn ô số lượng và nút "Xóa";
    - tên được escape trong chữ và `aria-label`;
    - cập nhật số lượng và "Xóa" vẫn hoạt động.
  - **Thanh toán:** tên link đúng.
  - **CSS:** không giới hạn chiều cao hay `overflow-y` cho khung bảng.
- **Trình duyệt (Edge headless, 9):**
  - **Thẻ** trang Sản phẩm và Yêu thích (1440): không có nút giỏ; thẻ hết hàng vẫn ghi "Hết hàng"; thẻ cùng hàng cao
    bằng nhau; không tràn.
  - **Khung bảng giỏ hàng:** 1440 không có cuộn dọc riêng; 390 không có cuộn dọc, chỉ cuộn ngang trong khung, trang
    không tràn.
  - **Kiểu link trong giỏ:** tên đậm, không gạch chân; ảnh có con trỏ bấm được.
  - **Bấm:** bấm tên và bấm ảnh trong giỏ mở đúng trang sản phẩm; bấm tên ở thanh toán mở đúng trang sản phẩm.
  - Không có lỗi console.

### Số check (42.2)

PHP lint 187/187 (trước 186), `node --check` 21/21 (trước 20), `git diff --check` đạt.

| Kiểm thử | Trước (42.1) | Sau (42.2) |
|---|---|---|
| cart-links.php `--isolated` (mới) | — | **12/12** |
| `cart-links.php --isolated --browser` (PHP / trình duyệt) | — | **13 / 9** |
| architecture-finalization.php `--isolated` | 1859/1859 | **1855/1855** |
| final-handover.php `--isolated` | 533/533 | **538/538** |
| **Tổng các suite** | 3216/3216 | **3229/3229** |
| `--navbar-browser`; `--favorites-browser` (PHP / trình duyệt) | 1861 / 450; 1861 / 468 | **1857 / 450; 1857 / 468** |
| favorites-card, product-card-cart, home-navbar-admin (PHP / trình duyệt) | 10 (11 / 13); 10 (11 / 15); 49 (50 / 65) | không đổi số |

**architecture-finalization giảm 4 check là đúng, không phải xóa test.**

- `storefront-ui.php` sinh 2 check cho mỗi form POST tìm thấy trên trang: "UI form POST …" và "UI form CSRF …".
- Thẻ ở trang chủ và trang Sản phẩm không còn form `add_cart`, nên 4 check sinh ra từ các form đó không còn.
- Form thêm giỏ ở trang chi tiết vẫn được kiểm tra như cũ.

**Lượt chạy toàn phần đầu tiên hỏng ở 1 test cũ**, và hai chế độ `--navbar-browser`, `--favorites-browser` chạy cùng
test đó cũng dừng theo.

- Test hỏng: `storefront-favorites.php` "Favorites only in-stock add-to-cart form", vẫn đòi trang Yêu thích có 1 form thêm giỏ.
- Nay nó kiểm tra: không còn form `add_cart` trên thẻ, vẫn có 2 nút trái tim, và thẻ hết hàng vẫn ghi "Hết hàng".
- Đã chạy lại riêng 3 chế độ bị dừng: đều đạt. Các suite và chế độ trình duyệt còn lại đạt ngay ở lượt đầu.

### Ảnh chụp (42.2)

| | |
|---|---|
| Thẻ ở trang Sản phẩm (1440, không còn nút giỏ hàng) | *(ảnh minh họa `422-the-trang-san-pham.png` đã xóa)* |
| Thẻ ở trang Yêu thích (1440, có thẻ hết hàng) | *(ảnh minh họa `422-the-trang-yeu-thich.png` đã xóa)* |
| Giỏ hàng — desktop 1440 (ảnh và tên là link, không có cuộn dọc riêng) | *(ảnh minh họa `422-gio-hang-1440.png` đã xóa)* |
| Giỏ hàng — mobile 390 (bảng cuộn ngang trong khung, trang không tràn) | *(ảnh minh họa `422-gio-hang-390.png` đã xóa)* |
