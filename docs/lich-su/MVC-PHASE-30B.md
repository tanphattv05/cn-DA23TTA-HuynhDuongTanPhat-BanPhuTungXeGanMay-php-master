# Giai đoạn 30B — Mega menu "Sản phẩm"

Làm thật thiết kế đã duyệt ở [giai đoạn 30A](MVC-PHASE-30A.md). URL, Controller, session, schema và dữ
liệu không đổi; DB thật chỉ được đọc.

## Chức năng

- **Desktop ≥ 1400px:** bấm "Sản phẩm" mở một khung rộng ngay dưới header, không còn flyout lồng nhau,
  không mở khi rê chuột.
  - Trái "Theo hãng xe": mỗi hãng một cột; tiêu đề hãng kèm số là link `?vehicle_brand=`; bên dưới là các
    dòng xe kèm số (`?vehicle_brand=&vehicle_model=`). Hãng có hơn 6 dòng chiếm 2 cột.
  - Phải "Theo loại phụ tùng": danh mục kèm số sản phẩm (`?category=`), 2 cột.
  - Cuối khung: "Xem tất cả sản phẩm →".
- **Dưới 1400px:** accordion trong navbar thu gọn ("Theo hãng xe" → hãng → dòng xe; "Theo loại phụ tùng"),
  mỗi tầng chỉ mở một mục, không cuộn lồng, không tràn ngang.
- **Sau khi chọn dòng xe:** cột "Theo loại phụ tùng" đổi thành "Tất cả phụ tùng <xe> (n)" và số theo xe,
  danh mục 0 sản phẩm hiện mờ. Đây là nơi khách chọn loại phụ tùng. Trên màn hình nhỏ, accordion tự mở
  sẵn hãng đang chọn và mục "Theo loại phụ tùng".
- Tầng "Dòng xe → loại phụ tùng" trong menu đã bỏ theo thiết kế.
- Dòng xe hoặc danh mục 0 sản phẩm: `<span>` mờ, `aria-disabled="true"`, không bấm và không nhận focus,
  có chữ ẩn cho trình đọc màn hình. Danh mục đang chọn mà 0 sản phẩm vẫn là link hiện tại.
- Trạng thái: hãng (chỉ hãng), dòng xe, danh mục đang lọc được tô sáng; cả navbar chỉ có một
  `aria-current="page"` (danh mục, "Tất cả phụ tùng <xe>" hoặc "Xem tất cả sản phẩm").
- Lỗi truy vấn danh mục hoặc xe: menu chỉ còn link "Tất cả sản phẩm", trang vẫn chạy.
- Bàn phím: Tab đi qua các link theo thứ tự đọc; ↑ ↓ của Bootstrap chuyển mục; Esc đóng menu và trả focus
  về "Sản phẩm"; nút accordion là `<button type="button">` có `aria-expanded`/`aria-controls`.

## Luồng MVC

`ProductController` / các Controller storefront → `View::storefront()` → `StorefrontProduct::navbarMenu()`
→ `navbar.php`. Navbar không có SQL; dữ liệu vẫn là `$navbarVehicles` và `$navbarCategories`.

## File sửa

| File | Thay đổi |
|---|---|
| `scr/backend/Models/StorefrontProduct.php` | `categories()` thêm `COUNT(p.id)` bằng `LEFT JOIN products … GROUP BY` trong cùng truy vấn (không thêm truy vấn, không có tham số người dùng). Đếm cả sản phẩm hết hàng, giống trang sản phẩm. |
| `scr/frontend/includes/storefront/navbar.php` | Khối menu viết lại thành mega menu; mọi tên qua `htmlspecialchars`. |
| `scr/assets/js/navbar-menu.js` | Viết lại (6,4 KB → 1,7 KB): chỉ còn accordion; bỏ tính vị trí flyout, rê chuột, bắt phím riêng. |
| `scr/assets/css/style.css` | Bỏ khối `.navbar-products-menu`/`.navbar-submenu-*`, thêm khối `.mega-*`. |
| `tests/storefront-vehicle-selector.php` | Viết lại phần menu (xem bên dưới). |
| `tests/storefront-vehicle-selector-browser.mjs` | Viết lại phần menu (xem bên dưới). |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại sau khi rà soát: khác đúng `navbar-menu.js` và `StorefrontProduct.php`. |

`categories()` chỉ được dùng ở trang sản phẩm (danh sách hợp lệ của `?category=`, thanh danh mục theo xe) và
menu; Admin dùng Model riêng. Cột `count` mới không thay đổi các chỗ đó.

Đã xóa `docs/menu-preview/` (bản xem trước 30A).

## Kiểm thử

### storefront-vehicle-selector.php: 86 → 90

Phần menu từ 27 thành 31 kiểm tra; các kiểm tra khác giữ nguyên.

- Giữ nguyên ý, đổi selector: "Tất cả phụ tùng <xe>" + aria-current, link danh mục giữ xe và bỏ bộ lọc khác,
  danh mục 0 mờ, chỉ hãng, danh mục đang chọn 0 sản phẩm, escape, thanh ngang cũ đã bỏ, nút "Sản phẩm",
  "Tất cả" là mục hiện tại, danh mục đang chọn, 3 trang khác, khoảng trắng trước số, 3 kiểm tra lỗi DB.
- Đổi theo thiết kế:
  - "Menu có 3 mục" → khung có 2 mục "Theo hãng xe", "Theo loại phụ tùng" (có nhãn) và "Xem tất cả sản phẩm".
  - "Các tầng lồng: aria-haspopup…" → nút accordion: `type=button`, `aria-expanded`, `aria-controls` tới
    panel có thật; thêm kiểm tra không còn tầng lồng.
  - "Tầng hãng/dòng" → cột hãng: dòng xe kèm số, link hãng + dòng; mỗi hãng một nút accordion cùng nhãn.
  - "Tầng dòng → loại phụ tùng" bỏ cùng tầng menu đó; số theo xe vẫn được kiểm tra ở cột "Theo loại phụ tùng".
  - "Không có xe: danh mục không có số" → có số (quyết định 30B), danh mục rỗng hiện mờ.
  - "Tầng cuối cuộn được" → bỏ (không còn cuộn lồng); giữ ý script được nạp, thêm kiểm tra cột hãng.
  - "Escape tên ở cả hai tầng" (2 lần) → 1 lần, vì tên danh mục chỉ còn ở một chỗ.
- Thêm: dòng xe 0 sản phẩm hiện mờ; chỉ lọc hãng thì tô sáng hãng; accordion tự mở hãng đang chọn và
  "Theo loại phụ tùng".

### Trình duyệt bộ chọn xe: 52 → 48

Mỗi cỡ 390/768/1440 có 16 kiểm tra (trước: 17, cộng 1 kiểm tra rê chuột ở 1440).

- Giữ: không có khung chọn xe cũ, Enter trên "Sản phẩm" mở menu không rời trang, Esc đóng và trả focus,
  bấm link mở đúng URL lọc, số theo xe và khoảng trắng, mục rỗng không bấm/không focus, "Bỏ lọc xe".
- Thay: "các tầng nằm cạnh nhau/xổ xuống" → khung sát dưới header (1440), mọi mục nằm trong khung, không
  tràn ngang ở 3 cỡ; phím ← → mở/đóng tầng → Tab vào menu với viền focus, ↓ sang mục kế; trên màn hình nhỏ
  Enter mở "Theo hãng xe" rồi hãng, mở hãng khác thì hãng trước đóng, Enter lần nữa đóng; trên desktop cột
  hãng/danh mục đúng số và Tab tiếp tục trong menu; "rê chuột mở tầng" → "rê chuột không mở menu".
- Bớt 4 vì không còn tầng để mở/đóng riêng bằng phím (→ mở tầng, Enter mở hãng, Esc đóng một tầng,
  ← quay lại) và bước đi qua tầng dòng xe → loại phụ tùng.

### Kết quả (mỗi lệnh chạy một lần, đều đạt ngay lượt đầu)

- PHP lint 171/171; `node --check` 10 file; `git diff --check` đạt.
- Tổng các suite `--isolated`: **2628/2628** (harness 1748 không đổi, bộ chọn xe 90, final-handover 414 do
  thêm 5 link tài liệu). Số chi tiết ở [TESTING](../TESTING.md).
- 4 chế độ trình duyệt: navbar 390/390, favorites 408/408, bộ chọn xe 48/48 (PHP 91/91), chat 27/27.
- Site thật (chỉ GET, Edge headless), 5/5:
  - 1440px: khung sát dưới header, trong màn hình, Honda (12), Yamaha (9), Suzuki (4), danh mục kèm số
    (tổng 21), một `aria-current`.
  - 1440px đang lọc Honda / Air Blade: "Tất cả phụ tùng Honda / Air Blade (5)" và số theo xe.
  - 390px: accordion mở Honda, không tràn ngang.
  - Không lỗi JS hay HTTP.

## Checklist XAMPP

- Không cần migration; schema không đổi.
- Mở `/scr/pages/products.php` ở màn hình rộng: bấm "Sản phẩm" thấy một khung, 3 hãng, các dòng xe và
  10 danh mục kèm số. Thu nhỏ dưới 1400px: accordion.
- Chọn một dòng xe rồi mở lại menu: "Theo loại phụ tùng" hiện số theo xe.
- Nếu trình duyệt còn CSS/JS cũ: tải lại trang (CSS dùng `?v=` theo nội dung file).
