# Giai đoạn 32 — Menu "Sản phẩm" đơn giản: tab hãng xe + lưới dòng xe; chip loại phụ tùng trên trang sản phẩm

Menu 3 cột của [giai đoạn 31/31.1](MVC-PHASE-31.md) được thay bằng thiết kế gọn: hàng tab hãng xe, bên dưới là
lưới dòng xe của hãng đang chọn. Bước "Loại phụ tùng" chuyển sang trang `products.php` thành hàng chip phía
trên danh sách sản phẩm. Chỉ đọc DB, không đổi schema; URL công khai và tham số GET giữ nguyên.

## Tham số GET (không đổi)

| Ý nghĩa | Tham số | Ví dụ |
|---|---|---|
| Hãng xe | `vehicle_brand` | `products.php?vehicle_brand=1` |
| Dòng xe | `vehicle_model` | `products.php?vehicle_brand=1&vehicle_model=4` |
| Loại phụ tùng | `category` | `products.php?category=2&vehicle_brand=1&vehicle_model=4` |

Dòng xe không thuộc hãng vẫn bị từ chối ("Dòng xe không thuộc hãng đã chọn.", `vehicleChoices()` không đổi).

## Chức năng

### Menu "Sản phẩm" (navbar)

- **Tab hãng xe** (Honda | Suzuki | Yamaha, theo tên): `role="tablist"`/`"tab"`/`"tabpanel"`, `aria-selected`,
  `aria-controls`/`aria-labelledby`. Tab đang chọn chữ đỏ, gạch chân đỏ 2px. Đổi tab bằng click (không dùng
  hover, tránh lỗi "chuột đứng yên đổi lựa chọn" của giai đoạn 31). Mỗi tab là link
  `products.php?vehicle_brand=X`, nên khi tắt JavaScript bấm tab vẫn lọc theo hãng.
- **Lưới dòng xe:** nút viền mảnh, bo 8px; hover nền xám nhạt + chữ đỏ. 4 cột từ 1400px, 2 cột trên điện
  thoại, tự giãn (tối thiểu 10rem) ở 576–1399px. Bấm dòng xe → `products.php?vehicle_brand=X&vehicle_model=Y`.
  Không hiện số lượng.
- **Dòng xe 0 sản phẩm:** mờ, `<span aria-disabled="true">` (không phải link), chữ ẩn ", chưa có sản phẩm".
- **Trạng thái "đang chọn":** chỉ dòng xe có trong URL (`vehicle_model`) được tô (viền đỏ, chữ đậm,
  `aria-current="true"`). Hover dùng kiểu khác (nền xám, viền xám) nên không còn tình trạng hai dòng xe trông
  như cùng được chọn (lỗi Lead/Vario ở giai đoạn 31).
- **Mở menu:** tab mặc định là hãng đang lọc trên URL, nếu không có thì hãng đầu tiên; đóng menu thì về lại tab
  đó. Góc phải dưới "Xem tất cả sản phẩm →".
- **Máy tính ≥ 1400px:** panel trắng rộng 600px, bo 12px, viền mảnh, bóng nhẹ, nổi dưới header. Dưới 1400px
  (navbar thu gọn, breakpoint giữ nguyên) panel nằm trong khung navbar; hàng tab cuộn ngang nếu thiếu chỗ;
  vùng bấm ≥ 44px; không tràn ngang ở 390px.
- **Bàn phím:** ← → (và Home/End) đổi tab, focus đi theo tab (roving `tabindex`); Tab từ tab đang chọn vào lưới
  dòng xe; Esc đóng menu và trả focus về "Sản phẩm" (Bootstrap); bấm ra ngoài đóng menu. Phím được nghe ở pha
  capture trên `window` (Bootstrap chặn phím dropdown ở pha capture trên `document`), focus dùng
  `preventScroll`.
- **Đã bỏ:** thanh bước ①②③, cột loại phụ tùng, breadcrumb chân panel, ô chữ viết tắt H/S/Y, vạch đỏ + nền hồng,
  thanh cuộn trong cột, trượt 3 màn trên điện thoại, nút "Quay lại", gợi ý cột 3, hover đổi cột.

### Trang `products.php` — hàng chip loại phụ tùng

- Nằm dưới phần tiêu đề trang (giai đoạn 32.1 bỏ thanh "Đang lọc theo xe"), trên tiêu đề "Kết quả sản phẩm": chip "Tất cả" + các loại phụ tùng.
  - Có `vehicle_model`: chỉ loại có sản phẩm tương thích với dòng xe đó; chỉ có `vehicle_brand`: loại có sản
    phẩm lắp được bất kỳ dòng xe nào của hãng.
  - Không lọc xe: mọi danh mục có sản phẩm (danh mục rỗng ẩn). Đây là cách lọc **chỉ theo loại phụ tùng** —
    khắc phục hạn chế của giai đoạn 31.
  - Link chip giữ `q`, `sort`, giá, `stock`, xe; chỉ đổi `category`, bỏ `page` (về trang 1). Chip đang chọn nền
    đỏ nhạt + chữ đỏ, `aria-current="true"`. Không hiện số lượng.
  - Link cũ chọn một loại không có sản phẩm cho xe đó: chip của loại ấy vẫn hiện và được tô, để người dùng thấy
    đang lọc gì.
  - Dòng xe không hợp lệ / khác hãng: không hiện chip (giống danh sách sản phẩm).
  - Điện thoại: một hàng, cuộn ngang, không xuống dòng.
- **Đồng bộ với form lọc:** form "Bộ lọc" không có ô chọn danh mục, chỉ có `<input type="hidden"
  name="category">` mang giá trị `category` hiện tại, nên chip và form luôn cùng một giá trị.

## Luồng MVC

```
navbar: View::storefront → StorefrontProduct::navbarMenu() → vehicleMenu() (1 truy vấn)
        → $navbarVehicles → frontend/includes/storefront/navbar.php (chỉ hiển thị, escape)
chip:   pages/products.php → ProductController::index() → categoryChips()
        → StorefrontProduct::categoriesWithProducts(brand, model) (1 truy vấn prepared)
        → $categoryChips → frontend/Views/storefront/products/index.php (chỉ hiển thị, escape)
```

Truy vấn menu (một lần, không phụ thuộc số dòng xe):

```sql
SELECT b.id AS brand_id, b.name AS brand_name, m.id AS model_id, m.name AS model_name, COUNT(DISTINCT p.id) AS count
FROM vehicle_brands b LEFT JOIN vehicle_models m ON m.brand_id = b.id
LEFT JOIN product_vehicle_compatibility pvc ON pvc.vehicle_model_id = m.id LEFT JOIN products p ON p.id = pvc.product_id
GROUP BY b.id, b.name, m.id, m.name ORDER BY b.name, b.id, m.name, m.id
```

Truy vấn chip (điều kiện xe dùng lại `vehiclePredicate()` của danh sách sản phẩm, tham số bind):

```sql
SELECT c.id, c.name FROM categories c
WHERE EXISTS (SELECT 1 FROM products p WHERE p.category_id = c.id [AND <điều kiện xe, ?>])
ORDER BY c.name ASC, c.id ASC
```

Số lượng vẫn được tính phía server để làm mờ dòng xe 0 sản phẩm và chỉ hiện loại phụ tùng có sản phẩm, nhưng
không hiển thị. Không còn cần `WITH ROLLUP` (giai đoạn 31).

## File

| File | Thay đổi |
|---|---|
| `scr/backend/Models/StorefrontProduct.php` | `vehicleMenu()` còn 1 truy vấn (hãng → dòng xe + số); bỏ số theo hãng và danh mục theo dòng xe. Thêm `categoriesWithProducts()`. |
| `scr/backend/Controllers/Storefront/ProductController.php` | Thêm `categoryChips()`; `index()` truyền `$categoryChips` (chỉ khi xe hợp lệ hoặc không lọc xe). |
| `scr/frontend/includes/storefront/navbar.php` | Viết lại khối menu: tablist + tabpanel + lưới + chân panel. |
| `scr/frontend/Views/storefront/products/index.php` | Thêm `<nav id="category-chips">`. |
| `scr/assets/js/navbar-menu.js` | Viết lại: đổi tab (click, ← → Home End), roving `tabindex`, về tab ban đầu khi đóng. 153 → 44 dòng. |
| `scr/assets/css/style.css` | Thay khối `.pm-*` (bước, cột, trượt, breadcrumb, chữ viết tắt) bằng tab/lưới; thêm `.category-chips`. |
| `tests/storefront-vehicle-selector.php` | Viết lại phần menu, thêm phần chip (xem Kiểm thử). |
| `tests/storefront-vehicle-selector-browser.mjs` | Viết lại phần menu, thêm chip. |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng `StorefrontProduct.php`, `ProductController.php`, `navbar-menu.js`. |
| `docs/lich-su/MVC-PHASE-32.md`, `docs/lich-su/img/phase32/*.png` | Mới. |
| `docs/lich-su/README.md`, `docs/TESTING.md` | Thêm dòng giai đoạn 32 / baseline. |

Không xóa file; không thêm thư viện, không CDN.

## Kiểm thử

Mỗi lệnh chạy một lần. PHP lint **171/171**, `node --check` 10/10, `git diff --check` đạt. Không ghi DB thật.

| Kiểm thử | 31.1 | 32 |
|---|---|---|
| storefront-vehicle-selector.php `--isolated` | 88/88 | **93/93** |
| final-handover.php `--isolated` | 425/425 | **434/434** |
| Các suite `--isolated` khác (architecture-finalization 1748, …) | không đổi | không đổi |
| **Tổng các suite `--isolated`** | 2637/2637 | **2651/2651** |
| `--browser` bộ chọn xe (PHP / trình duyệt) | 89 / 70 | **94 / 66** |
| `--navbar-browser`, `--favorites-browser`, `--chat-browser` | 390, 408, 27 | 390, 408, 27 |
| Kiểm tra trên site thật (chỉ GET, kèm chụp ảnh) | 10/10 | 9/9 |

**storefront-vehicle-selector 88 → 93.** Phần menu viết lại, thêm phần chip:

- Dữ liệu menu: số theo dòng xe khớp truy vấn đối chiếu, không còn số theo hãng / danh mục theo dòng xe; **1
  truy vấn** cho cả 4 lẫn 24 dòng xe (đếm `prepare`/`query`); navbar và view trang sản phẩm không truy cập DB.
- Không còn thanh bước, cột loại phụ tùng, breadcrumb, chữ viết tắt, markup cũ; không badge, không chuỗi
  `\d+\s*sản phẩm`.
- Tablist/tab/tabpanel ghép đúng, tên escape, mỗi tab là link lọc hãng; chưa lọc thì tab đầu được chọn, chỉ panel
  của nó hiện; lưới dòng xe link đúng hãng + dòng; dòng xe 0 sản phẩm mờ, `aria-disabled`, không phải link.
- Tab đúng hãng theo URL; **chỉ một** dòng xe được tô (dòng trong URL) ở 3 URL khác nhau; 4 trang khác không có
  mục nào "current".
- Link dòng xe ra đúng các sản phẩm của truy vấn đối chiếu; dòng xe khác hãng vẫn bị từ chối (và không có chip).
- Chip: theo dòng xe, theo hãng, không lọc xe — đều khớp truy vấn đối chiếu, danh mục rỗng ẩn; tên escape, không
  số; link giữ `q`/giá/`stock`/`sort`/xe, chỉ đổi `category`, bỏ `page`; chip đang chọn `aria-current` và form
  mang cùng `category`; link chip 3 tham số ra đúng sản phẩm; chip chỉ danh mục (không xe) lọc được; link cũ
  0 kết quả vẫn tô chip; URL xe sai không có chip.
- Lỗi DB: bảng `categories` lỗi thì menu vẫn hiện hãng (menu không còn đọc bảng này — trước đây kiểm tra "chỉ còn
  Tất cả sản phẩm"); thêm kiểm tra bảng `products` lỗi thì menu chỉ còn "Tất cả sản phẩm"; bảng `vehicle_models`
  lỗi như cũ.

**Trình duyệt 70 → 66** (16 kiểm tra × 4 cỡ 390/768/1200/1440 + 2 chung). Các kiểm tra 3 cột / 3 màn / hover đổi
cột / nút "Quay lại" / ↑↓ không còn đối tượng nên được thay bằng: chip khi không lọc xe (một hàng cuộn ngang);
mở menu thấy tab + dòng xe, không thanh bước, không số; click tab (số cột 2 ở 390px, 4 ở 1440px, vùng bấm ≥ 44px
khi navbar thu gọn); → / ← / quay vòng về tab cuối; Tab vào lưới; Esc; Enter mở lại về tab đầu; bấm ra ngoài; link
dòng xe; trên trang đã lọc chỉ dòng xe đó được tô và hover có kiểu khác; chip theo xe; bấm chip giữ xe, form đồng
bộ; "Bỏ lọc xe" giữ chip. Vẫn kiểm tra không lỗi console, không request ra ngoài (CDN), CSS/JS menu và
Bootstrap/Icons local tải được.

**final-handover 425 → 434:** 9 link tài liệu mới (6 ảnh, mục lục, liên kết 31 và TESTING).

**Snapshot:** `storefront-ui-protected.json` tạo lại sau khi rà soát diff: khác đúng `StorefrontProduct.php`,
`ProductController.php`, `navbar-menu.js` (navbar.php, view và CSS không thuộc nhóm được bảo vệ).

## Ảnh chụp site thật (chỉ GET)

| | |
|---|---|
| Máy tính 1440px — menu, tab Honda | *(ảnh minh họa `desktop-1-menu-honda.png` đã xóa)* |
| Máy tính 1440px — menu, tab Yamaha | *(ảnh minh họa `desktop-2-menu-yamaha.png` đã xóa)* |
| Trang sản phẩm lọc Honda / Vision — chip chỉ loại có sản phẩm cho xe | *(ảnh minh họa `desktop-3-san-pham-loc-xe.png` đã xóa)* |
| Trang sản phẩm không lọc xe — chip mọi loại có sản phẩm | *(ảnh minh họa `desktop-4-san-pham-khong-loc.png` đã xóa)* |
| Điện thoại 390px — menu | *(ảnh minh họa `mobile-1-menu.png` đã xóa)* |
| Điện thoại 390px — hàng chip cuộn ngang | *(ảnh minh họa `mobile-2-hang-chip.png` đã xóa)* |

## Hạn chế

- 992–1399px: panel vẫn nằm trong navbar thu gọn (phải bấm nút ☰ trước), vì breakpoint navbar 1400px giữ
  nguyên.
- Chip chỉ xét xe, không xét `q`/giá/tồn kho: khi đang tìm kiếm, một chip có thể cho 0 kết quả.
- Hàng chip trên điện thoại cuộn ngang; không có nút mũi tên, người dùng vuốt để xem thêm.
- Test trình duyệt giả lập `prefers-reduced-motion` để kết quả ổn định.

## Checklist XAMPP

- Không cần migration; schema và dữ liệu không đổi.
- Màn hình rộng: bấm "Sản phẩm" → tab hãng, lưới dòng xe; bấm tab khác đổi lưới; bấm dòng xe mở
  `?vehicle_brand=&vehicle_model=`; trên trang đó chỉ dòng xe đó được tô.
- Trang sản phẩm: bấm chip loại phụ tùng, các bộ lọc khác giữ nguyên, về trang 1; "Bỏ lọc xe" giữ chip đang chọn.
- Điện thoại: menu trong navbar, lưới 2 cột; hàng chip cuộn ngang.
- Nếu trình duyệt còn CSS/JS cũ: tải lại trang (CSS/JS dùng `?v=` theo nội dung file).

## Phase 32.1

Bỏ khung "Đang lọc theo xe: <Hãng> / <Dòng xe>" và nút "Bỏ lọc xe" (`#vehicle-active`). Phần tiêu đề đầu trang
`products.php` nói luôn đang xem phụ tùng cho xe nào.

| Trường hợp | Dòng nhỏ | Tiêu đề (`<h1>`) | Mô tả | `<title>` |
|---|---|---|---|---|
| Không lọc xe | DANH MỤC SẢN PHẨM / MOTOPARTS | SẢN PHẨM PHỤ TÙNG XE GẮN MÁY | Các sản phẩm phụ tùng chất lượng dành cho xe gắn máy | MotoParts - Phụ tùng xe gắn máy |
| Hãng + dòng xe | (giữ nguyên) | Phụ tùng cho Honda Lead | Các phụ tùng lắp được cho xe Honda Lead · × Bỏ lọc xe | Phụ tùng cho Honda Lead \| MotoParts |
| Chỉ hãng | (giữ nguyên) | Phụ tùng cho Honda | Các phụ tùng lắp được cho xe Honda · × Bỏ lọc xe | Phụ tùng cho Honda \| MotoParts |
| URL xe sai (dòng khác hãng, id không tồn tại) | như "không lọc xe" + thông báo lỗi cũ "Dòng xe không thuộc hãng đã chọn." | | | |

- Trường hợp không lọc giữ đúng chữ hiện có (trong HTML vốn viết hoa; không có CSS `text-transform` nào bị đổi).
- **"× Bỏ lọc xe"** (`#vehicle-filter-clear`, `aria-label="Bỏ lọc theo xe"`): link chữ nhỏ màu xám cuối dòng mô tả,
  không viền, không nền, hover chữ đỏ thương hiệu. `href` giữ `q`, `category`, `sort`, `min_price`, `max_price`,
  `stock`; bỏ `vehicle_brand`, `vehicle_model` và `page`.
- Tên hãng/dòng xe lấy từ `vehicleFilter` của Controller (danh sách đã kiểm tra hợp lệ, không truy vấn thêm), escape
  bằng `htmlspecialchars` trong view và trong `<title>`.

| File | Thay đổi |
|---|---|
| `scr/backend/Controllers/Storefront/ProductController.php` | `vehicleFilter()` trả `title`, `description`, `clear_url` (bỏ `brand`, `model`, `label` không còn dùng); `index()` truyền `$pageTitle`. |
| `scr/frontend/Views/storefront/products/index.php` | Bỏ `#vehicle-active`; tiêu đề/mô tả theo xe, link "× Bỏ lọc xe" trong `#catalog-description`. |
| `scr/frontend/includes/storefront/header.php` | `<title>` dùng `$pageTitle` nếu có (escape), không có thì giữ chữ cũ. |
| `scr/assets/css/style.css` | Thêm `.vehicle-filter-clear` (khung cũ chỉ dùng class Bootstrap, không có CSS riêng để xóa). |
| `tests/storefront-vehicle-selector.php`, `tests/storefront-vehicle-selector-browser.mjs` | Đổi kiểm tra `#vehicle-active` sang tiêu đề; thêm kiểm tra link (xem dưới). |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng `ProductController.php`. |
| `docs/lich-su/img/phase32/` | Thêm 3 ảnh đầu trang; chụp lại 6 ảnh của giai đoạn 32 (ảnh cũ còn khung "Đang lọc theo xe"). |

Kiểm thử (mỗi lệnh chạy một lần; lint 171/171, `node --check` 10/10, `git diff --check` đạt):

| Kiểm thử | 32 | 32.1 |
|---|---|---|
| storefront-vehicle-selector.php `--isolated` | 93/93 | 93/93 |
| final-handover.php `--isolated` | 434/434 | **438/438** |
| **Tổng các suite `--isolated`** | 2651/2651 | **2655/2655** |
| `--browser` bộ chọn xe (PHP / trình duyệt) | 94 / 66 | 94 / **70** |
| navbar / favorites / chat browser | 390 / 408 / 27 | 390 / 408 / 27 |
| Kiểm tra trên site thật (chỉ GET) | 9 | 9 + 5 |

- **storefront-vehicle-selector giữ 93:** mọi kiểm tra `#vehicle-active` được đổi sang tiêu đề, không xóa kiểm tra
  nào. Một helper đọc đủ 6 phần: dòng nhỏ, `<h1>`, mô tả, `href` của "× Bỏ lọc xe", `<title>`, chữ + `aria-label`
  của link. Các trường hợp kiểm tra:
  - (a) không lọc: đúng 3 dòng cũ, không có link bỏ lọc;
  - (b) hãng + dòng xe: "Phụ tùng cho Brand A Model A", `href` giữ q/category/giá/stock/sort, bỏ page;
  - (b') chỉ hãng: "Phụ tùng cho Brand A";
  - (c) `<title>` đúng ở mọi trường hợp;
  - (d) URL xe sai (5 kiểu hãng sai, dòng xe không tồn tại, dòng khác hãng): tiêu đề mặc định và thông báo lỗi;
  - tên `<script>` và `M&M` được escape trong `<h1>` và `<title>`;
  - không còn "Đang lọc theo xe", `#vehicle-active`, khung `alert-secondary`; link là link thường nằm trong mô tả.
- **Trình duyệt 66 → 70:** thêm 1 kiểm tra mỗi cỡ màn hình: "× Bỏ lọc xe" nằm trong mô tả, có `aria-label`,
  không viền, không nền, hover chữ đỏ. Các kiểm tra cũ đổi sang tiêu đề + `document.title`.

| | |
|---|---|
| Đầu trang khi chưa lọc xe (1440px) | *(ảnh minh họa `desktop-5-dau-trang-chua-loc.png` đã xóa)* |
| Đầu trang khi lọc Honda Lead (1440px) | *(ảnh minh họa `desktop-6-dau-trang-honda-lead.png` đã xóa)* |
| Đầu trang khi lọc Honda Lead (390px) | *(ảnh minh họa `mobile-3-dau-trang-honda-lead.png` đã xóa)* |

## Phase 32.2

Link "Xem tất cả sản phẩm →" ở chân menu "Sản phẩm" (`#category-all-products`):

- Bỏ gạch chân (chữ và mũi tên, ở mọi trạng thái), bỏ chữ đậm: chữ thường (400), màu đỏ thương hiệu, cỡ chữ bằng
  các nút dòng xe (0.92rem). Mũi tên là `<span class="pm-all-arrow" aria-hidden="true">→</span>` cách chữ 4px
  (`gap:4px`, bỏ dấu cách trong HTML), trình đọc màn hình chỉ đọc "Xem tất cả sản phẩm".
- Hover/focus-visible: chữ đỏ đậm hơn, mũi tên dịch phải 3px (`transition` 0.15s; tắt khi
  `prefers-reduced-motion`); vẫn không gạch chân. Outline focus-visible giữ nguyên (quy tắc `.pm :focus-visible`).
- Khi link là mục hiện tại (trang sản phẩm chưa lọc, `is-active` + `aria-current="page"`): chữ đỏ đậm, không gạch
  chân (trước đây có gạch chân).
- Các link chữ khác trong panel (tab hãng, nút dòng xe) vốn đã `text-decoration:none`; không còn link nào bị gạch
  chân.

| File | Thay đổi |
|---|---|
| `scr/assets/css/style.css` | `.pm-all-link` mới (không đậm, không gạch chân, `gap:4px`), thêm `.pm-all-arrow` + quy tắc reduced-motion. |
| `scr/frontend/includes/storefront/navbar.php` | Mũi tên có class `pm-all-arrow`, bỏ dấu cách trước mũi tên. |
| `tests/storefront-vehicle-selector.php` | Kiểm tra chữ link đổi thành "Xem tất cả sản phẩm→" (không còn dấu cách), thêm `href` = products.php và mũi tên `aria-hidden`. |
| `tests/storefront-vehicle-selector-browser.mjs` | Thêm 1 kiểm tra mỗi cỡ màn hình. |
| `docs/lich-su/img/phase32/` | Chụp lại 6 ảnh menu/chip. |

Snapshot `storefront-ui-protected.json` không đổi (navbar.php, CSS không thuộc nhóm được bảo vệ).

Kiểm tra trình duyệt mới (390/768/1200/1440): `text-decoration-line` của link và mũi tên là `none` ở trạng thái
thường, khi hover và khi là mục hiện tại; chữ 400, cỡ bằng nút dòng xe, màu `#c62032` (thường) / `#a31526` (hover,
hiện tại); khoảng cách chữ → mũi tên 4px; mũi tên dịch khi hover; `href` kết thúc bằng `/pages/products.php`.

| Kiểm thử (mỗi lệnh chạy một lần; lint 172/172, `node --check` 10/10, `git diff --check` đạt) | 33 | 32.2 |
|---|---|---|
| storefront-vehicle-selector.php `--isolated` | 93/93 | 93/93 |
| final-handover.php `--isolated` | 440/440 | **441/441** |
| **Tổng các suite `--isolated`** | 2696/2696 | **2697/2697** |
| `--browser` bộ chọn xe (PHP / trình duyệt) | 94 / 70 | 94 / **74** |
| navbar / favorites / chat browser | 390 / 408 / 27 | 390 / 408 / 27 |
| Kiểm tra trên site thật (chỉ GET, chụp ảnh) | — | 9/9 |

## Phase 32.3

Khi chưa đăng nhập, "Đăng nhập" và "Đăng ký" trên navbar là hai link chữ đứng cạnh nhau, kiểu giống hệt nhau:
không khung viền, không nền, không gạch chân, không icon. Trước đây "Đăng ký" có khung viền (`.nav-register`),
và cả hai có nền xám khi hover / vạch đỏ khi đang ở trang đó (kiểu `nav-link` chung).

- Hai link dùng chung class `nav-link nav-auth`. `.nav-auth` bỏ viền, nền, `box-shadow` (vạch đỏ) và gạch chân ở
  mọi trạng thái; hover và trang hiện tại (`aria-current="page"` giữ nguyên) chỉ đổi chữ sang trắng.
- Xóa `.nav-register` (CSS và class trong HTML), kể cả quy tắc `margin` trong media query.
- Các link khác của navbar (Trang chủ, Sản phẩm, Giỏ hàng) giữ kiểu cũ.

| File | Thay đổi |
|---|---|
| `scr/frontend/includes/storefront/navbar.php` | Hai link dùng `nav-link nav-auth`. |
| `scr/assets/css/style.css` | Bỏ `.nav-register`, thêm `.nav-auth`. |
| `tests/storefront-ui.php` | +1 kiểm tra (chạy trong harness architecture-finalization). |
| `tests/storefront-ui-browser.mjs` | +1 kiểm tra mỗi trang × cỡ màn hình (6 trang × 3 cỡ = 18). |
| `docs/lich-su/img/phase32/header-khach-1440.png`, `header-khach-390.png` | Ảnh header trên site thật. |

Snapshot `storefront-ui-protected.json` không đổi.

Kiểm tra mới:

- **PHP:** hai link đứng liền nhau, cùng class `nav-link nav-auth`, chữ "Đăng nhập" / "Đăng ký", không có phần tử
  con (icon); CSS không còn `nav-register`.
- **Trình duyệt** (390/768/1440 × trang chủ, sản phẩm, chi tiết, giỏ hàng → đăng nhập, đăng nhập, đăng ký): viền 0,
  nền trong suốt, không `box-shadow`, không gạch chân; cỡ chữ, độ đậm, padding giống nhau; ở 1440px khi hover
  "Đăng ký" vẫn không viền / nền / gạch chân.

| Kiểm thử (mỗi lệnh chạy một lần; lint 172/172, `node --check` 10/10, `git diff --check` đạt) | 32.2 | 32.3 |
|---|---|---|
| architecture-finalization.php `--isolated` | 1748/1748 | **1749/1749** |
| final-handover.php `--isolated` | 441/441 | **444/444** |
| **Tổng các suite `--isolated`** | 2697/2697 | **2701/2701** |
| `--navbar-browser` (PHP / trình duyệt) | 1750 / 390 | **1751 / 408** |
| `--favorites-browser` (PHP / trình duyệt) | 1750 / 408 | **1751 / 426** |
| `--browser` bộ chọn xe, `--chat-browser` | 94 / 74, 27 | 94 / 74, 27 |
| Kiểm tra trên site thật (chỉ GET) | — | 2/2 |

| | |
|---|---|
| Header khách, 1440px | *(ảnh minh họa `header-khach-1440.png` đã xóa)* |
| Header khách, 390px (menu mở) | *(ảnh minh họa `header-khach-390.png` đã xóa)* |

## Phase 32.4

Navbar storefront đồng bộ: mọi mục (Trang chủ, Sản phẩm, Giỏ hàng, Yêu thích, Đơn hàng của tôi, Tài khoản,
Đăng nhập, Đăng ký) cùng một kiểu. Chỉ đổi giao diện; đường dẫn, chữ, icon, đăng nhập/phân quyền giữ nguyên.
Yêu cầu đặt tên "Phase 32.2"; vì báo cáo đã có mục 32.2, 32.3 nên đánh số tiếp. Phần "nút Đăng ký" và link
"Xem tất cả sản phẩm →" của yêu cầu này đã làm ở 32.3 và 32.2.

- **Trạng thái thường:** không nền, không viền, không gạch chân, cùng cỡ chữ và khoảng cách (`.navbar .nav-link`).
  Hover, focus và menu "Sản phẩm" đang mở chỉ sáng màu chữ (trước đây có nền xám). Outline focus-visible giữ nguyên.
- **Trang hiện tại:** đúng 1 mục cấp trên mang `aria-current="page"` và kiểu của "Trang chủ" cũ (nền xám bo góc +
  vạch đỏ dưới). Xác định ở server theo trang đang render (`$navGroups`):
  - trang chủ → Trang chủ;
  - products, product-detail → Sản phẩm;
  - cart, checkout, order-success → Giỏ hàng;
  - favorites → Yêu thích;
  - my-orders, order-detail → Đơn hàng của tôi;
  - profile, addresses → Tài khoản;
  - login → Đăng nhập; register → Đăng ký.

  CSS đánh dấu theo `[aria-current="page"]`, nên không thể có mục được tô mà thiếu thuộc tính.
- **Trước đây** "Sản phẩm" và "Tài khoản" có class `active` nhưng thiếu `aria-current`, và nền của "Sản phẩm" bị
  quy tắc `background:transparent` ghi đè (không bao giờ được tô).
- **Mục trong dropdown** ("Xem tất cả sản phẩm" trong menu Sản phẩm, "Hồ sơ của tôi", "Địa chỉ giao hàng") vẫn được tô
  nhưng dùng `aria-current="true"` (mục đang chọn trong nhóm), để chỉ mục cấp trên là "page".
- **Xóa CSS cũ:** `.nav-auth`, nền riêng của `.customer-account > .dropdown-toggle` và
  `.navbar-products > .dropdown-toggle`; bỏ class `border-0`, `bg-transparent` trên nút Tài khoản / Đăng xuất.

| File | Thay đổi |
|---|---|
| `scr/frontend/includes/storefront/navbar.php` | Nhóm `account` thay `profile`/`addresses`; `$activeItem` cho mục dropdown; Sản phẩm/Tài khoản dùng `$activeNav`; bỏ class thừa. |
| `scr/assets/css/style.css` | Kiểu chung `.navbar .nav-link`, đánh dấu theo `[aria-current="page"]`; xóa quy tắc cũ. |
| `tests/storefront-ui.php` | Fixture trang navbar (chỉ trong bản sao tạm) + 14 kiểm tra; kiểm tra Đăng nhập/Đăng ký (32.3) cập nhật. |
| `tests/storefront-ui-browser.mjs` | Kiểm tra 32.3 thay bằng kiểm tra chung: 12 trang × 3 cỡ + 1 kiểm tra hover/menu mở/focus mỗi cỡ. |
| `tests/storefront-vehicle-selector.php` | "Xem tất cả sản phẩm" giờ `aria-current="true"`, "Sản phẩm" là `page`. |

Snapshot `storefront-ui-protected.json` không đổi.

Kiểm tra mới dùng một fixture chỉ có trong bản sao tạm của harness: các file mang tên trang thật (`index.php`,
`products.php`, `checkout.php`, `profile.php`…) render header + navbar + footer thật cho khách hoặc khách hàng đã
đăng nhập (phiên giả lập, không ghi DB). Navbar đọc tên script nên đánh dấu như trang thật.

- **PHP (12 trang):**
  - đúng 1 phần tử trong header có `aria-current="page"`, đúng mục mong đợi, có class `active`;
  - không mục cấp trên nào có `active` mà thiếu `aria-current`;
  - không còn class viền/nền/nút;
  - dropdown Tài khoản và menu Sản phẩm dùng `aria-current="true"`.
- **Trình duyệt (12 trang × 390/768/1440):**
  - mục hiện tại nền `rgb(52,56,63)` + vạch `inset`;
  - mọi mục khác nền trong suốt, viền 0, không vạch, không gạch chân;
  - mọi mục cùng cỡ chữ và padding;
  - không tràn ngang (điện thoại mở menu).
- **Trình duyệt, mỗi cỡ thêm 1 kiểm tra:** hover "Giỏ hàng" và menu "Sản phẩm" đang mở (không ở trang sản phẩm) chỉ
  sáng chữ, không có `aria-current`; Tab focus trên mọi mục có outline.

| | |
|---|---|
| Máy tính — khách, trang chủ | *(ảnh minh họa `navbar-desktop-khach.png` đã xóa)* |
| Máy tính — đã đăng nhập, trang Tài khoản (*) | *(ảnh minh họa `navbar-desktop-da-dang-nhap.png` đã xóa)* |
| Máy tính — trang đăng nhập | *(ảnh minh họa `navbar-desktop-trang-dang-nhap.png` đã xóa)* |
| Máy tính — trang sản phẩm | *(ảnh minh họa `navbar-desktop-trang-san-pham.png` đã xóa)* |
| Điện thoại — khách, trang chủ | *(ảnh minh họa `navbar-mobile-khach.png` đã xóa)* |
| Điện thoại — đã đăng nhập, trang Tài khoản (*) | *(ảnh minh họa `navbar-mobile-da-dang-nhap.png` đã xóa)* |
| Điện thoại — trang đăng nhập | *(ảnh minh họa `navbar-mobile-trang-dang-nhap.png` đã xóa)* |
| Điện thoại — trang sản phẩm | *(ảnh minh họa `navbar-mobile-trang-san-pham.png` đã xóa)* |

(*) Ảnh "đã đăng nhập" chụp từ trang fixture (navbar thật, phiên khách hàng giả lập) trên bản sao code tạm, không
đăng nhập vào site thật. Các ảnh khác chụp trên site thật (chỉ GET).

## Phase 32.5

Trang chi tiết sản phẩm không còn khối "Xe tương thích" (`#compatible-vehicles`), kể cả dòng "Chưa có thông tin xe
tương thích…". Yêu cầu đặt tên "Phase 32.3" và vừa nói bỏ gạch chân link vừa nói xóa khối; đã chọn xóa khối và
đánh số tiếp.

- Gỡ phần chỉ phục vụ khối này: `ProductController::compatibleVehicles()` cùng biến `$compatibleVehicles`, và
  `StorefrontProduct::compatibleVehicles()`.
- Giữ nguyên: dữ liệu `product_vehicle_compatibility`, lọc theo xe ở trang danh sách, menu "Sản phẩm", trang quản
  trị gán xe tương thích (code riêng của Admin).

| File | Thay đổi |
|---|---|
| `scr/frontend/Views/storefront/products/detail.php` | Xóa khối `#compatible-vehicles`. |
| `scr/backend/Controllers/Storefront/ProductController.php`, `scr/backend/Models/StorefrontProduct.php` | Xóa `compatibleVehicles()`. |
| `tests/storefront-vehicle-selector.php` | 4 kiểm tra khối (liệt kê, link, escape, dòng "Chưa có…") thay bằng 4 kiểm tra khối không còn. |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng 2 file PHP trên. |

Kiểm tra mới (số kiểm tra giữ 93):

- **3 trang chi tiết** (sản phẩm có 2 dòng xe; sản phẩm có dòng xe của 3 hãng với tên `<script>`, `M&M`; sản phẩm
  không có): trang hiện bình thường, không có `compatible-vehicles`, "Xe tương thích", "Chưa có thông tin…", không
  link `vehicle_brand=` trong `<main>`, không có `<script>` chưa escape.
- **Code và dữ liệu:** code không còn `compatibleVehicles`; dữ liệu tương thích vẫn còn; lọc
  `vehicle_brand=1&vehicle_model=1` vẫn ra 14.
- **Giữ nguyên:** kiểm tra "trang chi tiết vẫn chạy khi chưa có bảng tương thích".

| | |
|---|---|
| Chi tiết sản phẩm (máy tính) | *(ảnh minh họa `chi-tiet-san-pham-desktop.png` đã xóa)* |
| Chi tiết sản phẩm (điện thoại) | *(ảnh minh họa `chi-tiet-san-pham-mobile.png` đã xóa)* |

Lượt chạy chung cho 32.4 + 32.5 (mỗi lệnh một lần; lint 172/172, `node --check` 10/10, `git diff --check` đạt):

| Kiểm thử | 32.3 | 32.4 + 32.5 |
|---|---|---|
| architecture-finalization.php `--isolated` | 1749/1749 | **1763/1763** |
| storefront-vehicle-selector.php `--isolated` | 93/93 | 93/93 |
| final-handover.php `--isolated` | 444/444 | 444/444 |
| **Tổng các suite `--isolated`** | 2701/2701 | **2715/2715** |
| `--navbar-browser` (PHP / trình duyệt) | 1751 / 408 | **1765 / 429** |
| `--favorites-browser` (PHP / trình duyệt) | 1751 / 426 | **1765 / 447** |
| `--browser` bộ chọn xe, `--chat-browser` | 94 / 74, 27 | 94 / 74, 27 |

Lượt chạy trước đó của 32.4 có 2 suite lỗi, đã xử lý:

- **storefront-vehicle-selector:** test cũ còn chờ "Xem tất cả sản phẩm" là `aria-current="page"`; đã sửa test.
- **architecture-finalization:** lỗi timeout kết nối 10 giây tới server test, xảy ra khi chạy song song một server
  PHP khác để chụp ảnh. Lượt chạy lại không chạy gì song song và đạt.

## Phase 32.6

Bỏ link "× Bỏ lọc xe" (`#vehicle-filter-clear`) ở cuối dòng mô tả đầu trang `products.php` khi lọc theo xe. Yêu cầu
đặt tên "Phase 32.4"; đánh số tiếp theo thỏa thuận.

- Xóa link trong view, khóa `clear_url` của `vehicleFilter()` trong Controller và CSS `.vehicle-filter-clear`.
  `VEHICLE_KEYS` vẫn dùng cho "Xóa bộ lọc" và kiểm tra đầu vào.
- Giữ nguyên: dòng nhỏ, tiêu đề "Phụ tùng cho <Hãng> <Dòng xe>", mô tả "Các phụ tùng lắp được cho xe …", `<title>`,
  hàng chip, phân trang, thông báo lỗi xe không hợp lệ.

| File | Thay đổi |
|---|---|
| `scr/frontend/Views/storefront/products/index.php` | Bỏ link; mô tả là chữ thường. |
| `scr/backend/Controllers/Storefront/ProductController.php` | Bỏ `clear_url`. |
| `scr/assets/css/style.css` | Xóa `.vehicle-filter-clear`. |
| `tests/storefront-vehicle-selector.php` | Helper tiêu đề trả về "có/không có Bỏ lọc xe" thay cho href link; các kiểm tra link đổi thành kiểm tra không còn link (giữ 93). |
| `tests/storefront-vehicle-selector-browser.mjs` | Kiểm tra kiểu link đổi thành kiểm tra không còn link; bước "bấm Bỏ lọc xe" đổi thành mở thẳng trang chỉ có danh mục (giữ 74). |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng `ProductController.php`. |

Kiểm tra:

- **Mọi trang lọc theo xe** (hãng + dòng, chỉ hãng, kèm danh mục/tìm kiếm/giá, tên `<script>` và `M&M`):
  - đúng dòng nhỏ, tiêu đề, mô tả, `<title>`;
  - không có `#vehicle-filter-clear`, không có chuỗi "Bỏ lọc xe" / "Bỏ lọc theo xe";
  - mô tả không có phần tử con.
- **Trang không lọc xe và URL xe sai:** giữ tiêu đề mặc định (URL xe sai kèm thông báo lỗi).

| Kiểm thử (mỗi lệnh một lần; lint 172/172, `node --check` 10/10, `git diff --check` đạt) | 32.4 + 32.5 | 32.6 |
|---|---|---|
| storefront-vehicle-selector.php `--isolated` | 93/93 | 93/93 |
| final-handover.php `--isolated` | 444/444 | **459/459** |
| **Tổng các suite `--isolated`** | 2715/2715 | **2730/2730** |
| `--browser` bộ chọn xe (PHP / trình duyệt) | 94 / 74 | 94 / 74 |
| navbar / favorites / chat browser | 1765/429, 1765/447, 27 | không đổi |
| Kiểm tra trên site thật (chỉ GET) | — | 5/5 |

| | |
|---|---|
| Đầu trang lọc Honda Future (máy tính) | *(ảnh minh họa `desktop-6-dau-trang-honda-future.png` đã xóa)* |
| Đầu trang lọc Honda Future (điện thoại) | *(ảnh minh họa `mobile-3-dau-trang-honda-future.png` đã xóa)* |
