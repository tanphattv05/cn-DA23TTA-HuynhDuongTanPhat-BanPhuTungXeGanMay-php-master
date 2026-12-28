# Giai đoạn 26.1 — Xóa khung "Tìm phụ tùng theo xe" ở trang sản phẩm

## Chức năng

Menu navbar "Sản phẩm → Theo hãng xe → hãng → dòng → loại phụ tùng" (giai đoạn 26) đã thay thế khung
chọn xe ở đầu trang danh sách sản phẩm, nên khung này bị xóa.

- Đã xóa khỏi `products.php`:
  - tiêu đề "Tìm phụ tùng theo xe";
  - 3 ô Hãng xe / Dòng xe / Loại phụ tùng;
  - nút "Tìm phụ tùng" và "Xóa lựa chọn";
  - dòng trạng thái và hướng dẫn khi không có JS.
- Giữ lại thanh "Đang lọc theo xe: Hãng / Dòng" kèm nút "Bỏ lọc xe". Thanh chỉ hiện khi URL có
  `vehicle_brand` (và `vehicle_model`) hợp lệ. "Bỏ lọc xe" bỏ hai tham số xe, giữ các bộ lọc khác
  (danh mục, từ khóa, giá, tồn kho, sắp xếp) và về trang 1.
- Giữ nguyên việc lọc qua URL, vì menu navbar dùng các link này:
  - chỉ có `vehicle_brand` thì lọc theo cả hãng;
  - có `vehicle_brand` + `vehicle_model` thì lọc theo dòng xe;
  - `category` kết hợp được với hai tham số trên;
  - `vehicle_year` và `vehicle_step` của link cũ vẫn bị bỏ qua.
- URL sai (ví dụ dòng xe không thuộc hãng) hiện trong khung lỗi "Vui lòng kiểm tra bộ lọc", không hiện
  thanh lọc xe. Trước đây khung chọn xe có thêm dòng thông báo riêng.

## Luồng MVC (sau 26.1)

- `pages/products.php` → `Storefront\ProductController::index()`:
  1. `catalogInput` đọc `vehicle_brand`, `vehicle_model`;
  2. `StorefrontProduct::vehicleChoices` kiểm tra dòng xe thuộc hãng và lấy tên cho thanh lọc;
  3. `vehicleFilter` tạo nhãn và `clear_url`;
  4. `vehicleCategoryCounts` lấy số sản phẩm theo loại cho "Theo loại phụ tùng" trong navbar;

  → View `storefront/products/index` hiển thị thanh lọc xe, bộ lọc nâng cao và kết quả.
- Menu navbar không đổi: `View::storefront` → `StorefrontProduct::navbarMenu` → `navbar.php`
  (`navbar-menu.js`).

## Đã xóa (grep trước khi xóa: không còn nơi nào dùng)

| File/mã | Lý do |
|---|---|
| `scr/assets/js/vehicle-selector.js` | Chỉ `products/index.php` nạp file này; thẻ `<script>` đã bỏ cùng khung |
| `scr/backend/Controllers/Storefront/VehicleSelectorController.php` | Chỉ entrypoint AJAX gọi |
| `scr/pages/vehicle-options.php` (entrypoint JSON) | Chỉ `vehicle-selector.js` gọi; nay trả 404 |
| `ProductController::vehicleSelector()` và biến `$vehicleSelector` | Chỉ phục vụ khung chọn xe |
| Nhánh cho phép riêng `vehicle-form` trong `tests/storefront-ui.php` | Form không còn. Nếu xuất hiện lại, form này phải đạt kiểm tra POST + CSRF như mọi form khác |

## Định xóa nhưng giữ lại

| Mã | Lý do giữ |
|---|---|
| `StorefrontProduct::vehicleChoices()` | `ProductController::index` dùng để kiểm tra hãng/dòng trong URL (dòng không thuộc hãng thì báo lỗi) và lấy tên hãng/dòng cho thanh "Đang lọc theo xe" |
| `StorefrontProduct::vehicleCategoryCounts()` | `ProductController::vehicleCategoryBar` dùng để hiện số sản phẩm theo xe trong "Theo loại phụ tùng" của navbar, kèm mục "Tất cả phụ tùng … (N)" |
| CSS trong `style.css` | Không có quy tắc riêng nào cho khung chọn xe (khung chỉ dùng class Bootstrap), nên không có gì để xóa |
| `scr/admin/assets/product-form.js`, form Admin | Theo yêu cầu, không đụng tới |

## File sửa

- `scr/frontend/Views/storefront/products/index.php`: xóa khung chọn xe và thẻ `<script>`.
- `scr/backend/Controllers/Storefront/ProductController.php`: xóa `vehicleSelector()`.
- Test:
  - `tests/storefront-vehicle-selector.php`, `tests/storefront-vehicle-selector-browser.mjs`;
  - `tests/storefront-ui.php`;
  - `tests/fixtures/storefront-ui-protected.json`: tạo lại sau khi rà soát. Khác đúng
    `ProductController.php`, cùng 3 file đã xóa.
- Tài liệu: tài liệu này, `docs/TESTING.md`, `README.md`, `docs/ARCHITECTURE.md`.

## Kiểm thử

Các kiểm tra của khung chọn xe được thay bằng kiểm tra tương đương qua URL/menu. Chỉ bỏ kiểm tra khi
đối tượng của nó không còn: API JSON, các ô select, nút, dòng trạng thái.

**Kiểm tra mới:**
- Trang sản phẩm không còn khung chọn xe ở 4 kiểu URL: không tham số, chỉ hãng, hãng + dòng + loại,
  URL sai.
- Endpoint `vehicle-options.php`, controller và script đã xóa.
- Link `products.php?vehicle_brand=1&vehicle_model=1&category=2` lọc đúng 7 sản phẩm và hiện thanh
  "Đang lọc theo xe: Brand A / Model A".
- "Bỏ lọc xe" dẫn tới `products.php?category=2`, không còn thanh lọc, có cả sản phẩm không gán xe.
- Link chỉ có hãng: thanh lọc "Brand A", "Bỏ lọc xe" giữ từ khóa và sắp xếp.
- `vehicle_brand` sai được kiểm tra trên trang danh mục, thay cho kiểm tra qua API.

**Trình duyệt (390/768/1440px):**
- không có khung chọn xe;
- đi menu bằng bàn phím;
- bấm Theo hãng xe → Brand A → Model A → "Other (7)" mở đúng URL lọc và hiện thanh lọc;
- "Theo loại phụ tùng" có số lượng;
- bấm "Bỏ lọc xe" thì quay lại danh mục, không còn xe.

Kết quả: [TESTING.md](../TESTING.md), baseline giai đoạn 26.1.

## Checklist XAMPP

1. Mở `pages/products.php`: không còn khung "Tìm phụ tùng theo xe".
2. Chọn menu Sản phẩm → Theo hãng xe → Honda → một dòng → một loại phụ tùng. Trang hiện "Đang lọc theo
   xe: Honda / <dòng>" và kết quả đúng loại.
3. Bấm "Bỏ lọc xe": thanh lọc biến mất, vẫn giữ loại phụ tùng.
4. Mở link cũ có `&vehicle_year=…`: vẫn hiển thị bình thường.
