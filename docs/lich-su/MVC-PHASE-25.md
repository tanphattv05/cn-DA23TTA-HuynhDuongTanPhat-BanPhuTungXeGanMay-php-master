# Giai đoạn 25 — Bộ chọn xe có bước "Loại phụ tùng"

## Chức năng

- Khối **Tìm phụ tùng theo xe** ở trang sản phẩm (`scr/pages/products.php`, nơi duy nhất có bộ chọn
  xe) có thêm bước 4 **Loại phụ tùng** sau Hãng → Dòng → Đời.
  - Bước 4 chỉ mở khi đã chọn đời xe; mặc định **Tất cả phụ tùng**.
  - Chỉ liệt kê danh mục có ít nhất 1 sản phẩm tương thích với đời xe đó, kèm số lượng, ví dụ
    "Bugi (3)". Số lượng tính mọi sản phẩm tương thích, không phụ thuộc tồn kho hay bộ lọc khác.
  - Gửi đi dùng đúng tham số danh mục hiện có: `category`.
  - Đổi hãng, dòng hoặc đời thì bước 4 về "Tất cả phụ tùng" và bị khóa cho tới khi chọn lại đời.
  - Link cũ có `category` mà danh mục đó không có sản phẩm cho xe đang chọn: bước 4 hiện
    "Tên (0)" đang được chọn, đúng với bộ lọc đang áp dụng.
- **Thanh danh mục khi đang lọc theo xe** (đủ hãng/dòng/đời hợp lệ):
  - Mục đầu **Tất cả phụ tùng (N)** bỏ chọn danh mục, giữ xe.
  - Mỗi danh mục hiện số sản phẩm phù hợp; link giữ ba tham số xe, bỏ từ khóa, giá, tồn kho,
    sắp xếp và trang (khớp với số lượng hiển thị).
  - Danh mục 0 sản phẩm vẫn ở trên thanh nhưng làm mờ, không bấm được (`aria-disabled="true"`),
    trình đọc màn hình đọc thêm "0 sản phẩm phù hợp". Nếu đó là danh mục đang chọn (từ link cũ),
    vẫn hiện là mục hiện tại.
  - Không chọn xe: thanh danh mục giữ nguyên như trước (`products.php?category=N`, không số lượng).
- **Không có JavaScript:** bộ chọn là form GET bình thường. Nút **Tiếp tục** (trong `noscript`,
  gửi `vehicle_step=1`) tải lại trang để mở cấp kế tiếp; trạng thái báo "Chọn tiếp dòng xe/đời xe
  rồi nhấn Tiếp tục.". Khi đủ đời xe, **Tìm phụ tùng** lọc như bình thường.
- **Có JavaScript:** server đã hiển thị sẵn danh sách theo URL nên không gọi API khi tải trang;
  đổi lựa chọn thì gọi `vehicle-options.php` như cũ, kể cả nạp danh mục ở bước 4.

## Tham số URL

- Giữ nguyên `vehicle_brand`, `vehicle_model`, `vehicle_year`, `category`, `q`, `min_price`,
  `max_price`, `stock`, `sort`, `page`; link cũ vẫn chạy.
- Thêm `vehicle_step=1`, chỉ do nút Tiếp tục gửi. Có `vehicle_step=1` và chọn thiếu cấp: không báo
  lỗi, catalog chưa lọc theo xe, link phân trang không mang lựa chọn dở. Không có `vehicle_step`
  mà chọn thiếu cấp vẫn báo "Vui lòng chọn đủ hãng xe, dòng xe và đời xe." như giai đoạn 23.5.

## API `pages/vehicle-options.php`

- Phản hồi có thêm khóa `categories`: rỗng khi chưa chọn đời; khi đời hợp lệ là
  `[{id, name, count}]`, sắp theo tên, chỉ gồm danh mục có `count ≥ 1`.
- Đời xe không tồn tại hoặc không thuộc dòng đã chọn: 400 như trước, không trả `categories`.
- Vẫn chỉ GET, `Cache-Control: no-store`, ID phải là số nguyên dương ≤ 2147483647.

## Luồng MVC

- `Models/StorefrontProduct::vehicleCategoryCounts(int $year)`: một truy vấn prepared
  `COUNT … GROUP BY` với điều kiện `EXISTS` trên `product_vehicle_compatibility` (cùng điều kiện
  catalog dùng, nên số lượng khớp kết quả lọc).
- `Controllers/Storefront/VehicleSelectorController`: thêm `categories` sau khi `vehicleChoices`
  đã kiểm tra quan hệ hãng → dòng → đời.
- `Controllers/Storefront/ProductController::index`:
  - `vehicleSelector()` dựng trạng thái form (danh sách, lựa chọn, danh mục bước 4, thông báo,
    input ẩn giữ bộ lọc khác, URL Xóa lựa chọn). Nếu bảng xe chưa có, ghi log mã lỗi và catalog vẫn
    chạy.
  - `vehicleCategoryBar()` gắn số lượng và URL cho từng danh mục, thêm mục Tất cả phụ tùng.
  - URL dựng bằng `catalogUrl` dùng chung; không nhận URL hay tên template từ request.
- View `storefront/products/index.php` và `includes/storefront/navbar.php` chỉ hiển thị và escape
  (`htmlspecialchars`), ID ép kiểu số nguyên.
- `assets/js/vehicle-selector.js`: bước 4, chặn submit khi chưa đủ đời, giữ các tham số khác,
  bỏ `page`/`vehicle_step`; hiển thị bằng `new Option`/`textContent`.
- Không đổi schema, không thêm entrypoint, không đổi `Core/View.php`.

## Giao diện

- Bốn ô chọn: một cột trên điện thoại, hai cột từ 768px, bốn cột từ 992px; không tràn ngang.
- Mỗi ô có `label`, mô tả chung qua `aria-describedby`; trạng thái báo trong `role="status"`.

## File tạo/sửa

- Sửa: `scr/backend/Models/StorefrontProduct.php`,
  `scr/backend/Controllers/Storefront/VehicleSelectorController.php`,
  `scr/backend/Controllers/Storefront/ProductController.php`,
  `scr/frontend/Views/storefront/products/index.php`, `scr/frontend/includes/storefront/navbar.php`,
  `scr/assets/js/vehicle-selector.js`, `scr/assets/css/style.css`.
- Test: `tests/storefront-vehicle-selector.php`, `tests/storefront-vehicle-selector-browser.mjs`,
  `tests/fixtures/storefront-ui-protected.json` (tạo lại; khác biệt chỉ gồm ba file backend trên và
  `vehicle-selector.js`).
- Tài liệu: tài liệu này, [TESTING.md](../TESTING.md), [ARCHITECTURE.md](../ARCHITECTURE.md),
  [MVC-PHASE-23.4.md](MVC-PHASE-23.4.md).

## Kiểm thử

```powershell
D:/xampp/php/php.exe tests/storefront-vehicle-selector.php --isolated
D:/xampp/php/php.exe tests/storefront-vehicle-selector.php --isolated --browser   # thêm Edge headless
```

Kiểm tra mới: API trả đúng danh mục và số lượng theo từng đời xe, bỏ danh mục 0, tên chứa HTML trả
nguyên văn trong JSON; `categories` rỗng khi chưa chọn đời; đời không tồn tại/không thuộc dòng → 400;
xe + danh mục ra đúng sản phẩm; thanh danh mục giữ tham số xe, bỏ bộ lọc khác, có số lượng, làm mờ
danh mục 0 (không phải link, có `aria-disabled` và chữ cho trình đọc màn hình), mục Tất cả phụ tùng,
không chọn xe thì như cũ; escape tên danh mục; form GET có `name`/`label`; `vehicle_step` từng cấp,
link phân trang sạch, link cũ thiếu cấp vẫn báo lỗi; bước 4 chọn đúng danh mục từ URL, kể cả danh
mục 0; URL xe sai thì bộ chọn bắt đầu lại kèm thông báo; Xóa lựa chọn chỉ bỏ xe.
Chế độ trình duyệt (390/768/1440px): bước 4 khóa trước khi chọn đời, nạp danh mục kèm số lượng,
URL có `category`, kết quả và thanh danh mục theo xe + danh mục, khôi phục sau tải lại, đổi dòng thì
khóa lại bước 4, không tràn ngang.

Thay đổi trong test cũ: khối `--browser` chạy trước bước xóa bảng `product_vehicle_compatibility`
(trước đây trang lọc theo xe trả 503 ở thời điểm đó); test trình duyệt chờ trang tải xong
(`document.readyState`) trước khi thao tác, vì ô chọn nay có sẵn từ server trước khi JS chạy.
Kết quả: [TESTING.md](../TESTING.md).

## Checklist XAMPP

1. Mở `scr/pages/products.php`: bốn ô chọn, ba ô sau bị khóa; thanh danh mục như cũ.
2. Chọn Honda → Air Blade → 2024: ô Loại phụ tùng mở, chỉ có danh mục có hàng, kèm số lượng.
3. Chọn một loại, nhấn Tìm phụ tùng: URL có `category`; kết quả chỉ gồm loại đó.
4. Thanh danh mục: có "Tất cả phụ tùng (N)", các mục kèm số; mục 0 sản phẩm mờ, không bấm được;
   bấm một mục thì vẫn giữ xe.
5. Tắt JavaScript: chọn hãng → Tiếp tục → dòng → Tiếp tục → đời → Tiếp tục → loại → Tìm phụ tùng.
6. Mở một link cũ `products.php?vehicle_brand=…&vehicle_model=…&vehicle_year=…`: vẫn lọc đúng.
7. Thu nhỏ màn hình điện thoại: bốn ô xếp dọc, không tràn ngang.

## Giới hạn

- Số lượng ở bước 4 và trong danh sách danh mục chỉ tính theo xe, không theo từ khóa/giá/tồn kho.
- Khi không có JS cần tải lại trang ở mỗi cấp chọn.

## Giai đoạn 25.1 — Danh mục chuyển vào menu xổ xuống "Sản phẩm"

### Thay đổi

- Mục **Sản phẩm** trên navbar là dropdown Bootstrap ở mọi trang storefront; thanh danh mục nằm
  ngang dưới navbar (giai đoạn 25) đã bỏ. Các mô tả "thanh danh mục" ở trên nay áp dụng cho
  danh sách trong dropdown này.
  - Dòng đầu **Tất cả sản phẩm** → `products.php`, đường kẻ phân cách, rồi các danh mục
    (`products.php?category=N`).
  - Ở trang sản phẩm khi đang lọc theo xe: dòng đầu **Tất cả phụ tùng (N)** giữ tham số xe; mỗi danh
    mục kèm số lượng, link giữ tham số xe; danh mục 0 sản phẩm là mục `dropdown-item disabled`
    (`<span>`, `aria-disabled="true"`, chữ ẩn "0 sản phẩm phù hợp"), không bấm được — giữ nguyên
    logic giai đoạn 25.
  - Danh mục đang chọn (hoặc dòng "Tất cả…" khi chưa chọn) có `active` + `aria-current="page"`.
    Nút **Sản phẩm** có class `active` ở trang sản phẩm/chi tiết nhưng không có `aria-current`, nên
    mỗi trang vẫn chỉ có một liên kết hiện tại.
  - Nút mở là `<a href="products.php" role="button" data-bs-toggle="dropdown">`: có JS thì mở menu,
    không có JS thì vẫn vào trang sản phẩm.
- **Lỗi khoảng trắng** "Dây curoa(0)": mục 0 sản phẩm trên thanh cũ dùng `display:flex` nên khoảng
  trắng giữa tên và `(0)` bị gộp. Mục dropdown không dùng flex; mọi số lượng có cùng
  class `navbar-category-count`, khoảng cách được test trình duyệt đo bằng vị trí thật.
- **Dữ liệu:** trang sản phẩm dùng lại danh sách danh mục Controller đã có (kèm số lượng theo xe).
  Trang khác: `Core/View::storefront` gọi `Models/StorefrontProduct::navbarCategories()` — một truy
  vấn `SELECT id, name FROM categories`; mọi lỗi DB ghi log mã lỗi và trả rỗng, dropdown chỉ còn
  "Tất cả sản phẩm", trang vẫn chạy. Navbar/View không có SQL.
- **Mobile/bàn phím:** dưới 1400px dropdown nằm trong menu thu gọn, mở bằng chạm, danh sách tối đa
  60vh và cuộn được, tên dài tự xuống dòng (không tràn ngang). Bàn phím theo Bootstrap: Tab tới nút,
  Enter mở, mũi tên di chuyển (bỏ qua mục mờ), Esc đóng và trả focus về nút Sản phẩm.

### File sửa

- `scr/backend/Models/StorefrontProduct.php` (`navbarCategories`), `scr/backend/Core/View.php`,
  `scr/frontend/includes/storefront/navbar.php`, `scr/assets/css/style.css` (bỏ CSS thanh ngang,
  thêm CSS dropdown).
- Test: `tests/storefront-vehicle-selector.php`, `tests/storefront-vehicle-selector-browser.mjs`,
  `tests/fixtures/storefront-ui-protected.json` (tạo lại; khác đúng `Core/View.php`,
  `Models/StorefrontProduct.php`).

### Kiểm thử

- Kiểm tra thanh danh mục giai đoạn 25 chuyển sang `#navbar-products-menu` (không xóa); kiểm tra
  "không chọn xe" nay kỳ vọng thêm dòng đầu "Tất cả sản phẩm".
- Mới: thanh ngang không còn; nút mở có `data-bs-toggle`, `role`, `aria-controls`, `aria-expanded`,
  href `products.php`; thứ tự Tất cả sản phẩm → phân cách → danh mục; một mục hiện tại duy nhất;
  danh mục có ở trang chủ, đăng nhập, chi tiết sản phẩm (không `aria-current`, escape tên); dấu cách
  trước số lượng; đổi tên bảng `categories` trong DB tạm thì trang đăng nhập vẫn 200 và dropdown chỉ
  còn "Tất cả sản phẩm".
- Trình duyệt (390/768/1440px): mở bằng chạm/click (kể cả trong menu thu gọn), cuộn được, không
  tràn ngang, khoảng cách tên–số đo được, mục mờ không tương tác được, Esc đóng và trả focus, Enter
  mở lại mà không rời trang.

### Checklist XAMPP

1. Trang chủ: bấm Sản phẩm → thấy Tất cả sản phẩm, đường kẻ, các danh mục; chọn một danh mục.
2. Trang sản phẩm có chọn xe: dropdown có "Tất cả phụ tùng (N)", số lượng; mục 0 mờ, không bấm được.
3. Điện thoại: mở menu ☰ → Sản phẩm → danh sách cuộn được, không tràn ngang.
4. Bàn phím: Tab tới Sản phẩm, Enter mở, mũi tên chọn, Esc đóng.
5. Tắt JavaScript: bấm Sản phẩm vào thẳng trang sản phẩm.
