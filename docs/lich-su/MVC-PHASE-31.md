# Giai đoạn 31 — Menu "Sản phẩm" chọn 3 bước: hãng xe → dòng xe → loại phụ tùng

Thay mega menu 2 khu vực của [giai đoạn 30B](MVC-PHASE-30B.md) bằng luồng 3 bước. Khu vực "Theo loại
phụ tùng" bị bỏ khỏi menu. Chỉ đọc DB, không đổi schema; URL công khai và tham số GET giữ nguyên.

## Tham số GET thực tế

Đọc từ `ProductController::catalogInput()` (dùng lại, không đặt tên mới):

| Ý nghĩa | Tham số | Ví dụ |
|---|---|---|
| Hãng xe | `vehicle_brand` | `products.php?vehicle_brand=1` |
| Dòng xe | `vehicle_model` | `products.php?vehicle_brand=1&vehicle_model=4` |
| Loại phụ tùng (danh mục) | `category` | `products.php?vehicle_brand=1&vehicle_model=4&category=2` |

Controller đã hỗ trợ đủ 3 tham số cùng lúc (giao của tương thích xe và danh mục) và kiểm tra dòng xe thuộc
đúng hãng (`StorefrontProduct::vehicleChoices()` báo "Dòng xe không thuộc hãng đã chọn."), nên không phải
bổ sung. Lọc theo danh mục không kèm xe (`?category=`) vẫn chạy như cũ; chỉ là không còn mục trong menu.

## Chức năng

- **Bước 1 — Hãng xe:** mỗi hãng có ô chữ viết tắt tròn (H, Y, S; không dùng logo thật), tên và huy hiệu số
  sản phẩm có dòng xe tương thích thuộc hãng (một sản phẩm lắp nhiều dòng chỉ tính một lần).
- **Bước 2 — Dòng xe** của hãng đang chọn, kèm số sản phẩm. Dòng xe 0 sản phẩm hiện mờ, không bấm được
  (`<span aria-disabled="true">`, chữ ẩn ", chưa có sản phẩm"), không có bước 3.
- **Bước 3 — Loại phụ tùng** của dòng xe đang chọn: mục đầu "Tất cả phụ tùng cho <dòng xe>", sau đó chỉ các
  danh mục có ít nhất 1 sản phẩm tương thích, kèm số.
- **Máy tính (≥ 992px):** panel 3 cột Hãng xe | Dòng xe | Loại phụ tùng, thanh bước ① ② ③ ở trên (bước hiện tại
  màu đỏ, bước đã qua có dấu ✓), chân panel có breadcrumb "Honda › Vision" và "Xem tất cả sản phẩm →".
  - Mở menu: chọn sẵn xe đang lọc, nếu không có thì hãng đầu tiên; cột 3 hiện gợi ý "Chọn dòng xe để xem phụ
    tùng phù hợp" khi chưa chọn dòng xe.
  - Rê chuột (trễ 120 ms), focus bàn phím hoặc bấm vào hãng/dòng xe thì cột kế đổi theo; bấm chữ vẫn đi tới
    trang lọc. Cột dòng xe/loại phụ tùng dài thì cuộn trong cột.
  - Từ 1400px panel nổi dưới header; 992–1399px navbar đang thu gọn (breakpoint navbar giữ nguyên 1400px)
    nên panel 3 cột nằm trong khung navbar mở ra.
- **Điện thoại (< 992px):** mỗi bước một màn trong cùng khung, trượt ngang bằng `transform` (tắt khi
  `prefers-reduced-motion`). Màn 2 và 3 có tiêu đề và nút "‹ Quay lại". Bấm hãng/dòng xe sang màn kế (không
  rời trang); màn 2 có thêm "Tất cả phụ tùng <hãng>" để lọc theo hãng. Vùng bấm tối thiểu 44px.
- **Bàn phím:** Tab đi lần lượt các cột; ↑ ↓ Home End trong cột; → sang cột (màn) kế, ← về cột (màn) trước;
  Esc đóng và trả focus về "Sản phẩm"; bấm ra ngoài đóng menu; đóng menu thì về lại trạng thái ban đầu
  (mobile về bước 1). Nút "Sản phẩm" giữ `aria-expanded`/`aria-controls`.
- **Trạng thái:** cả navbar có tối đa một `aria-current="page"` — hãng (chỉ lọc hãng), "Tất cả phụ tùng cho
  <dòng xe>" (lọc dòng xe), loại phụ tùng (lọc dòng xe + danh mục) hoặc "Xem tất cả sản phẩm" (không lọc).
  Bước hiện tại có `aria-current="step"`.
- **Phong cách (chỉ trong menu):** bo góc 14px, bóng mềm, viền mảnh, mục đang chọn có vạch đỏ bên trái và nền
  đỏ rất nhạt, số dạng huy hiệu tròn, mũi tên › ở mục có cấp con, mở panel fade + trượt 7px trong 180 ms.
  Biến CSS `--pm-*`, class tiền tố `pm-`.
- Lỗi DB: menu chỉ còn "Tất cả sản phẩm", trang vẫn chạy.

## Luồng MVC

Controller storefront → `View::storefront()` gọi `StorefrontProduct::navbarMenu()` (Model) → biến
`$navbarVehicles` → `navbar.php`. Navbar không có SQL, chỉ hiển thị và escape. Cơ chế này có từ giai đoạn 25.1;
giai đoạn 31 chỉ đổi dữ liệu trả về (bỏ danh sách danh mục) và dùng đủ 3 tầng hãng → dòng → danh mục.

## Truy vấn dữ liệu menu

`StorefrontProduct::vehicleMenu()` luôn chạy **2 truy vấn** (prepared, không tham số người dùng), không phụ
thuộc số dòng xe:

```sql
-- 1) Tên hãng và dòng xe (dòng xe 0 sản phẩm vẫn có).
SELECT b.id AS brand_id, b.name AS brand_name, m.id AS model_id, m.name AS model_name
FROM vehicle_brands b LEFT JOIN vehicle_models m ON m.brand_id = b.id
ORDER BY b.name, b.id, m.name, m.id;

-- 2) Mọi số lượng một lần: (hãng, dòng, danh mục), dòng ROLLUP (hãng, dòng, NULL) = số của dòng xe,
--    (hãng, NULL, NULL) = số của hãng. COUNT(DISTINCT) để sản phẩm lắp nhiều dòng của một hãng tính một lần.
SELECT t.brand_id, t.model_id, t.category_id, t.category_name, t.count FROM (
  SELECT m.brand_id, pvc.vehicle_model_id AS model_id, p.category_id, MAX(c.name) AS category_name,
         COUNT(DISTINCT pvc.product_id) AS count
  FROM product_vehicle_compatibility pvc
  INNER JOIN vehicle_models m ON m.id = pvc.vehicle_model_id
  INNER JOIN products p ON p.id = pvc.product_id
  INNER JOIN categories c ON c.id = p.category_id
  GROUP BY m.brand_id, pvc.vehicle_model_id, p.category_id WITH ROLLUP) t
WHERE t.brand_id IS NOT NULL ORDER BY t.category_name, t.category_id;
```

Trước đây là 3 truy vấn cho cây xe và 1 truy vấn danh mục. Số đếm gồm cả sản phẩm hết hàng, giống trang sản
phẩm. Dữ liệu thật hiện tại: 3 hãng, 19 dòng xe, 10 danh mục; toàn bộ cây render sẵn ở server, JS chỉ ẩn/hiện.

## File sửa / thêm / xóa

| File | Thay đổi |
|---|---|
| `scr/backend/Models/StorefrontProduct.php` | `navbarMenu()` chỉ trả cây xe; `vehicleMenu()` còn 2 truy vấn (ROLLUP); `categories()` trả lại `id, name` như trước 30B; xóa `vehicleCategoryCounts()` (chỉ phục vụ khu vực đã bỏ). |
| `scr/backend/Controllers/Storefront/ProductController.php` | Xóa `vehicleCategoryBar()` và các khóa `vehicle_count`, `vehicle_url`, `all_url`, `all_count` (chỉ khu vực "Theo loại phụ tùng" dùng). |
| `scr/backend/Core/View.php` | Nhận `$navbarVehicles` từ `navbarMenu()`; bỏ `$navbarCategories`. |
| `scr/frontend/includes/storefront/navbar.php` | Khối menu viết lại (3 bước), bỏ toàn bộ HTML mega menu, khu vực "Theo loại phụ tùng" và dòng ghi chú cũ. |
| `scr/assets/js/navbar-menu.js` | Viết lại: chọn hãng/dòng xe, hover trễ 120 ms, màn từng bước, phím mũi tên. |
| `scr/assets/css/style.css` | Bỏ khối `.mega-*`, thêm khối `.pm-*`. |
| `tests/storefront-vehicle-selector.php` | Viết lại phần menu; chép thêm `main.js` vào bản sao cô lập. |
| `tests/storefront-vehicle-selector-browser.mjs` | Viết lại phần menu; thêm 1200px; theo dõi lỗi console và request ra ngoài. |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại sau khi rà soát: khác đúng 4 file `StorefrontProduct.php`, `ProductController.php`, `View.php`, `navbar-menu.js`. |
| `docs/lich-su/img/phase31/*.png` (thêm) | 6 ảnh chụp site thật. |

Không có file preview tạm; không thêm thư viện hay CDN.

## Ảnh chụp (site thật, chỉ GET, Edge headless)

| Máy tính 1440px | |
|---|---|
| Mới mở (hãng đầu chọn sẵn) | *(ảnh minh họa `desktop-1-mo-menu.png` đã xóa)* |
| Đã chọn hãng (Yamaha) | *(ảnh minh họa `desktop-2-chon-hang.png` đã xóa)* |
| Đã chọn dòng xe (Yamaha › Exciter) | *(ảnh minh họa `desktop-3-chon-dong-xe.png` đã xóa)* |

| Điện thoại 390px | |
|---|---|
| Màn 1: hãng xe | *(ảnh minh họa `mobile-1-hang-xe.png` đã xóa)* |
| Màn 2: dòng xe Honda | *(ảnh minh họa `mobile-2-dong-xe.png` đã xóa)* |
| Màn 3: loại phụ tùng cho Vision | *(ảnh minh họa `mobile-3-loai-phu-tung.png` đã xóa)* |

## Kiểm thử

Mỗi lệnh chạy một lần sau khi sửa xong; PHP lint toàn bộ **171/171**, `node --check` 10 file, `git diff --check` đạt.

| Bộ test (`--isolated`) | Trước (30B) | Sau (31) |
|---|---|---|
| architecture-finalization.php (toàn bộ harness, gồm kiểm tra MVC: view không SQL/POST) | 1748 | **1748** |
| admin-vehicles.php | 35 | 35 |
| admin-product-compatibility.php | 30 | 30 |
| storefront-vehicle-selector.php | 90 | **87** |
| storefront-addresses.php | 46 | 46 |
| admin-low-stock.php / admin-revenue.php / admin-best-selling.php | 12 / 15 / 13 | 12 / 15 / 13 |
| catalog-price-bounds.php | 3 | 3 |
| storefront-profile.php | 32 | 32 |
| customer-purchase-access.php | 52 | 52 |
| storefront-admin-chat.php | 104 | 104 |
| apache-security.php | 13 | 13 |
| final-handover.php | 414 | **424** |
| vehicle-compatibility-schema.php | 21 | 21 |
| **Tổng** | **2628** | **2635** |
| Trình duyệt `--navbar-browser` (PHP + trình duyệt) | 1750 + 390 | 1750 + 390 |
| Trình duyệt `--favorites-browser` | 1750 + 408 | 1750 + 408 |
| Trình duyệt `storefront-vehicle-selector.php --browser` | 91 + 48 | **88 + 70** |
| Trình duyệt `--chat-browser` | 107 + 27 | 107 + 27 |

Mọi lệnh đạt; storefront-vehicle-selector (PHP và trình duyệt) đạt sau khi sửa lỗi phát hiện trong lúc viết test
(xem cuối mục).

### storefront-vehicle-selector.php: phần menu 31 → 28 kiểm tra

- Bỏ 15 kiểm tra của khu vực "Theo loại phụ tùng" (link/số/mục mờ/"Tất cả phụ tùng <xe>" theo xe, danh mục có số
  khi không lọc xe, escape trong khu vực đó) và các kiểm tra cấu trúc mega menu (2 khu vực, nút accordion, cột hãng
  rộng, accordion tự mở). Thay bằng: khu vực "Theo loại phụ tùng", dòng ghi chú cũ và markup mega menu **không còn**.
- Giữ ý, đổi cấu trúc: nút "Sản phẩm", thanh ngang cũ đã bỏ, từng hãng (escape, link, số), dòng xe (link, số,
  "Tất cả phụ tùng <hãng>"), dòng xe 0 mờ, một `aria-current` khi lọc hãng / dòng / dòng + danh mục, 4 trang khác,
  khoảng trắng trước số, 3 kiểm tra lỗi DB.
- Thêm theo yêu cầu: (1) dữ liệu bước 3 chỉ có danh mục có sản phẩm, số khớp truy vấn đối chiếu; số hãng đếm sản
  phẩm khác nhau; (2) link 3 tham số lấy từ bước 3 cho đúng danh sách sản phẩm của truy vấn đối chiếu; (3) dòng xe
  của hãng khác bị từ chối khi có cả danh mục; (4) dữ liệu menu đúng 2 truy vấn với 4 hay 24 dòng xe (đếm bằng lớp
  con của `mysqli`); (8) `navbar.php` không truy cập DB, dữ liệu đi qua `View::storefront()` → Model; thanh bước,
  `aria-controls`, trạng thái mở ban đầu và breadcrumb.

### Trình duyệt bộ chọn xe: 48 → 70 kiểm tra

Chạy ở 390, 768 (dạng từng màn), 1200 (3 cột trong navbar thu gọn), 1440 (3 cột nổi), có giả lập
`prefers-reduced-motion`.

- Máy tính (12 mỗi cỡ): 3 cột cạnh nhau, hãng đầu chọn sẵn, gợi ý ở cột 3; rê chuột hãng → dòng xe, breadcrumb;
  lướt qua hãng khác không bị đổi (trễ hover); rê chuột dòng xe → loại phụ tùng, bước ③; Tab vào cột 1 có viền
  focus; ↓; → sang cột dòng xe rồi cột loại phụ tùng; ← quay lại.
- Điện thoại (11 mỗi cỡ): màn 1 chỉ có hãng, vùng bấm ≥ 44px; bấm hãng sang màn 2 (không rời trang); bấm dòng xe
  sang màn 3; "Quay lại" về màn 2 rồi màn 1 với focus đúng mục; → / ←.
- Chung: không khung chọn xe cũ; menu nằm trong màn hình, không tràn ngang, không có khu vực cũ; Esc đóng và trả
  focus; Enter mở lại và về trạng thái đầu; bấm ra ngoài đóng; bấm link dòng xe (hoặc "Tất cả phụ tùng <hãng>" trên
  điện thoại) và link loại phụ tùng mở đúng URL lọc; "Bỏ lọc xe".
- Toàn lượt (7): không lỗi console/exception, không request ra ngoài máy test (không CDN); CSS/JS của menu và
  Bootstrap/Icons local tải được.

### Lỗi phát hiện và đã sửa khi kiểm thử

- Điện thoại: `focus()` vào mục ở màn kế làm khung `overflow:hidden` tự cuộn ngang, cộng với `transform` nên màn 2
  trống. Sửa: `focus({preventScroll: true})` và giữ `scrollLeft = 0`.
- Điện thoại: thanh bước `nowrap` nới rộng cả navbar thu gọn (tràn ngang 14px). Sửa: nhãn bước được xuống dòng,
  panel `contain: inline-size`.
- Máy tính: hãng chọn sẵn vẫn tô đỏ sau khi chọn hãng khác (dùng chung class với bộ lọc hiện tại). Sửa: tách
  `is-selected` (lựa chọn) và `is-active` (bộ lọc đang áp dụng).
- ↑/↓ không chạy: Bootstrap bắt phím dropdown ở pha capture trên `document` và dừng lan truyền. Sửa: nghe phím ở pha
  capture trên `window` (như giai đoạn 26).

## Điểm còn hạn chế

- Không còn đường đi trong giao diện để lọc **chỉ theo danh mục** (không kèm xe): khu vực "Theo loại phụ tùng"
  đã bỏ theo yêu cầu và trang sản phẩm không có ô chọn danh mục. `?category=` vẫn chạy với link có sẵn.
- 992–1399px: panel 3 cột nằm trong navbar đã thu gọn (phải bấm nút ☰ trước), vì breakpoint navbar 1400px được
  giữ để không đổi phần khác của giao diện.
- HTML menu render sẵn khoảng 57 KB (119 mục, đường dẫn tuyệt đối) trên trang 93 KB, chưa nén; với số hãng/dòng
  xe lớn hơn nhiều nên cân nhắc tải bước 3 theo yêu cầu.
- `WITH ROLLUP` là cú pháp MySQL/MariaDB (dự án chỉ dùng MariaDB).
- Trên máy tính, chuột đứng yên trên panel có thể đổi lựa chọn khi danh sách dưới con trỏ thay đổi (hover).
- Hiệu ứng mở/trượt chỉ được kiểm tra gián tiếp: test trình duyệt giả lập `prefers-reduced-motion` để kết quả ổn
  định.
- Trong bản sao cô lập của test, sản phẩm mẫu không có file ảnh nên có 404 cho thư mục ảnh (có từ trước, không
  thuộc menu); test chỉ yêu cầu CSS/JS của menu và Bootstrap/Icons local tải được, không lỗi console, không
  request ra ngoài.

## Checklist XAMPP

- Không cần migration; schema và dữ liệu không đổi.
- Màn hình rộng: bấm "Sản phẩm" → 3 cột; rê chuột hãng/dòng xe thấy cột kế đổi; bấm loại phụ tùng mở trang
  `?vehicle_brand=&vehicle_model=&category=`.
- Điện thoại: bấm hãng → dòng xe → loại phụ tùng, nút "Quay lại".
- Nếu trình duyệt còn CSS/JS cũ: tải lại trang (CSS/JS dùng `?v=` theo nội dung file).

## Phase 31.1

Bỏ toàn bộ số lượng sản phẩm hiển thị trong menu "Sản phẩm" (máy tính và điện thoại): badge số sau hãng xe,
dòng xe, loại phụ tùng, "Tất cả phụ tùng <hãng>" và "Tất cả phụ tùng cho <dòng xe>", cùng chữ ẩn
"<n> sản phẩm" cho trình đọc màn hình. Mỗi mục giờ chỉ đọc ra tên. Thanh bước, mũi tên ›, ô chữ viết tắt,
breadcrumb, link, bàn phím và giao diện điện thoại giữ nguyên.

Logic giữ nguyên ở phía server: truy vấn Model không đổi; số lượng vẫn dùng để chỉ hiện loại phụ tùng có sản
phẩm tương thích và để dòng xe 0 sản phẩm hiện mờ, `aria-disabled`, không có bước 3. Dòng xe mờ vẫn giữ chữ ẩn
", chưa có sản phẩm" (lý do không bấm được, không phải số lượng).

| File | Thay đổi |
|---|---|
| `scr/frontend/includes/storefront/navbar.php` | Bỏ hàm `$navBadge` và 6 chỗ gọi; bỏ badge "0" của dòng xe không có sản phẩm. |
| `scr/assets/css/style.css` | Xóa 2 quy tắc `.pm-badge` (không còn dùng). |
| `tests/storefront-vehicle-selector.php` | Chuỗi so khớp đổi sang tên thuần; thêm 1 kiểm tra: trong `#navbar-products-menu` không có phần tử badge, không có chuỗi khớp `\d+\s*sản phẩm`. |
| `tests/storefront-vehicle-selector-browser.mjs` | Chuỗi so khớp đổi sang tên thuần (số kiểm tra không đổi). |
| `docs/lich-su/img/phase31/*.png` | Chụp lại 6 ảnh trên site thật (ghi đè). |
| `docs/TESTING.md` | Thêm baseline 31.1. |

Snapshot `storefront-ui-protected.json` không đổi (navbar.php và style.css không thuộc nhóm được bảo vệ).

| Kiểm thử (mỗi lệnh chạy một lần) | 31 | 31.1 |
|---|---|---|
| PHP lint | 171/171 | 171/171 |
| `node --check` | 10/10 | 10/10 |
| storefront-vehicle-selector.php `--isolated` | 87/87 | **88/88** |
| final-handover.php `--isolated` | 424/424 | **425/425** |
| Tổng các suite `--isolated` | 2635/2635 | **2637/2637** |
| `--browser` bộ chọn xe (PHP / trình duyệt) | 88 / 70 | 89 / 70 |
| `--navbar-browser`, `--favorites-browser`, `--chat-browser` | 390, 408, 27 | 390, 408, 27 |
| Kiểm tra trên site thật (chỉ GET, kèm chụp ảnh) | 9/9 | 10/10 |

final-handover 424 → 425: link mới từ `TESTING.md` tới mục này. Các suite khác không đổi.
