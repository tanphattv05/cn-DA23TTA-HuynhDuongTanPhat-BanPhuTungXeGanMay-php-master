# Giai đoạn 30A — Mega menu "Sản phẩm" (khảo sát và bản xem trước)

30A chỉ khảo sát và làm trang xem trước tĩnh. Không sửa file nào trong `scr/` và `tests/`, không ghi DB
(dữ liệu xem trước lấy bằng SELECT).

## Vấn đề hiện tại

Menu "Sản phẩm" mở tối đa 4 tầng flyout lồng nhau: Theo hãng xe → Hãng → Dòng → Loại phụ tùng. Trên
desktop các tầng xếp bậc thang, tầng sau che nội dung, rê chuột dễ trượt khỏi tầng đang mở.

## Khảo sát

- `scr/frontend/includes/storefront/navbar.php`: dựng cây `<ul>` lồng nhau với id `navbar-sub-vehicles`,
  `navbar-sub-brand-{id}`, `navbar-sub-model-{id}`, `navbar-sub-categories`. Mỗi tầng có một toggle
  `.navbar-submenu-toggle` (aria-haspopup, aria-expanded, aria-controls). Khi trang sản phẩm đang lọc
  theo xe, nhánh "Theo loại phụ tùng" có thêm `#category-all-vehicle` và số lượng theo xe.
- `scr/assets/js/navbar-menu.js` (6,4 KB): mở/đóng từng tầng, chọn bên trái/phải cho flyout, rê chuột,
  phím ← → ↑ ↓ Home End Esc, bắt phím ở pha capture trên `window` để đi trước Bootstrap.
- `scr/assets/css/style.css`: khối `.navbar-products-menu` và `.navbar-submenu-*` (khoảng 30 dòng),
  có biến thể cho desktop ≥ 1400px và màn hình nhỏ.
- Dữ liệu: `View::storefront()` gọi `StorefrontProduct::navbarMenu()`.
  - `$navbarVehicles`: hãng (id, tên, số sản phẩm) → dòng (id, tên, số sản phẩm) → loại phụ tùng theo dòng.
    Đủ dữ liệu cho mega menu; phần loại phụ tùng theo dòng sẽ không dùng nữa.
  - `$navbarCategories`: chỉ có `id`, `name` (`SELECT id, name FROM categories`). **Không có số lượng**
    theo danh mục, trừ khi đang ở trang sản phẩm có lọc xe (lúc đó có `vehicle_count`). Xem mục "Cần quyết".

### Test phụ thuộc menu hiện tại

| File | Phụ thuộc | Việc ở 30B |
|---|---|---|
| `tests/storefront-vehicle-selector.php` (khoảng dòng 183–249, 24 chỗ) | XPath theo id `navbar-sub-*`, class `navbar-submenu-toggle`/`navbar-submenu-leaf`, danh sách link từng tầng, số lượng theo dòng → loại | Viết lại theo cấu trúc mới |
| `tests/storefront-vehicle-selector-browser.mjs` (khoảng dòng 38–100, 29 chỗ) | Mở từng tầng bằng phím mũi tên, `panelsFit` (tầng nằm cạnh nhau/xổ xuống), rê chuột mở tầng, bấm link loại phụ tùng trong tầng dòng xe | Viết lại phần menu |
| `tests/fixtures/storefront-ui-protected.json` | SHA256 của `scr/assets/js/navbar-menu.js` | Tạo lại sau khi rà soát |
| `tests/storefront-ui.php`, `storefront-ui-browser.mjs` | Kiểm tra chung (form, nhãn, không tràn ngang, nút thu gọn navbar), không theo id menu | Không phải sửa, chạy lại |

## Bản xem trước

`docs/menu-preview/mega-menu.html` dùng `style.css` và Bootstrap 5.3.3 local của site qua đường dẫn
tương đối, nên màu và font giống website. Dữ liệu thật: 3 hãng, 19 dòng xe, 10 danh mục. Bấm link trong
menu chỉ hiện địa chỉ đích, không chuyển trang. Thư mục `docs/menu-preview/` đã xóa ở giai đoạn 30B sau
khi làm thật (xem [giai đoạn 30B](MVC-PHASE-30B.md)).

| Ảnh (đã xóa ở 30B) | Nội dung |
|---|---|
| `mega-1440.png` | 1440px, menu đang mở |
| `mega-390.png` | 390px, navbar thu gọn, accordion "Theo hãng xe" → Honda đang mở |
| `mega-1440-co-so-luong.png` | Phương án danh mục có số lượng (cần duyệt) |

Thiết kế:

- **Desktop ≥ 1400px:** một khung rộng ngay dưới header (viền trên đỏ), không flyout. Trái "Theo hãng xe":
  mỗi hãng một cột, tiêu đề hãng kèm số là link `?vehicle_brand=`, bên dưới là các dòng xe
  (`?vehicle_brand=&vehicle_model=`) kèm số. Hãng có hơn 6 dòng chiếm 2 cột (Honda). Phải "Theo loại phụ
  tùng": danh mục 2 cột (`?category=`). Cuối khung: ghi chú ngắn và "Xem tất cả sản phẩm →".
- **Dưới 1400px:** accordion trong navbar thu gọn. "Theo hãng xe" → bấm hãng mở "Tất cả phụ tùng <hãng>"
  và các dòng xe ngay bên dưới; mỗi tầng chỉ mở một mục. "Theo loại phụ tùng" tương tự. Không cuộn lồng,
  không bay ngang.
- Dòng xe 0 sản phẩm: `<span>` mờ, `aria-disabled`, không nhận focus, đọc màn hình nghe "chưa có sản phẩm"
  (dữ liệu thật hiện không có dòng nào như vậy; trang xem trước có mẫu).
- Bàn phím: Tab đi qua các link theo thứ tự đọc; ↑ ↓ của Bootstrap vẫn dùng được vì mọi mục là
  `.dropdown-item`; Esc đóng menu và trả focus về "Sản phẩm" (Bootstrap xử lý). Nút accordion là
  `<button>` có `aria-expanded`/`aria-controls`.
- `navbar-menu.js` mới chỉ còn accordion (khoảng 25 dòng), không còn tính vị trí flyout hay bắt phím riêng.

Kiểm tra tự động trên trang xem trước (Edge headless): **12/12** đạt. Gồm: khung nằm sát dưới header và
trong màn hình ở 1440px; đủ 3 + 19 + 10 link và "Xem tất cả"; không có tầng lồng; Tab vào khung từ
"Honda", viền focus thấy rõ; Esc đóng và trả focus; 390px không tràn ngang, đúng trạng thái aria-expanded
của từng nút, Enter mở Yamaha thì Honda đóng; không lỗi JS.

## Kế hoạch 30B

File sửa (chỉ View/JS/CSS storefront, không đổi URL, Controller, Model, trừ khi duyệt mục 1 bên dưới):

1. `navbar.php`: thay khối `<ul class="dropdown-menu navbar-products-menu">` bằng mega menu như bản xem
   trước, dùng `$navbarVehicles`, `$navbarCategories`. Giữ `#navbar-products-toggle`,
   `#navbar-products-menu`, `#category-all-products`, `#category-all-vehicle`; giữ quy tắc chỉ một
   `aria-current="page"` và lớp `active` cho mục đang lọc.
2. Khi đang lọc theo xe trên trang sản phẩm: cột "Theo loại phụ tùng" hiện "Tất cả phụ tùng <xe> (n)" và
   số theo xe, danh mục 0 sản phẩm hiện mờ — giống quy tắc hiện tại của nhánh này.
3. `navbar-menu.js`: viết lại thành accordion; bỏ flyout, rê chuột, phím mũi tên riêng.
4. `style.css`: thay khối `.navbar-products-menu`/`.navbar-submenu-*` bằng khối `.mega-*`.
5. Test (sửa vì cấu trúc menu đổi, không bỏ ý kiểm tra):

| Kiểm tra cũ | Kiểm tra tương đương mới |
|---|---|
| Danh sách link từng tầng, href đúng | Link hãng, dòng, danh mục đúng href và số; "Xem tất cả sản phẩm" |
| Tầng dòng xe → loại phụ tùng có số | Bỏ tầng này theo thiết kế; số theo xe được kiểm tra ở cột danh mục khi đang lọc xe (đã có) |
| Mục rỗng mờ, `aria-disabled`, không focus | Giữ cho dòng xe 0 và danh mục 0 theo xe |
| Escape tên hãng/dòng/danh mục | Giữ |
| Lỗi truy vấn → menu chỉ còn "Tất cả sản phẩm" | Giữ, với "Xem tất cả sản phẩm" |
| Một `aria-current` trong nav | Giữ |
| Phím ← → mở/đóng tầng, Esc đóng từng tầng | Tab đi qua link; Enter/Space mở/đóng accordion; Esc đóng menu, focus về "Sản phẩm" |
| `panelsFit`: tầng không tràn, nằm cạnh nhau | Khung trong màn hình, sát dưới header (1440), không tràn ngang (390, 768, 1440), không có tầng lồng |
| Rê chuột mở tầng (1440) | Bỏ (mở bằng bấm, xem mục 2 "Cần quyết") |
| Bấm link trong menu mở đúng URL lọc | Bấm dòng xe mở `?vehicle_brand=&vehicle_model=`, thanh danh mục theo xe hiện đúng số |

6. Tạo lại `storefront-ui-protected.json` sau khi rà soát (khác đúng `navbar-menu.js`).
7. Viết `docs/lich-su/MVC-PHASE-30B.md`, cập nhật TESTING.md; chạy lint, toàn bộ suite `--isolated` và 4 chế
   độ trình duyệt; chụp lại ảnh trên site thật.

## Cần quyết trước 30B

1. **Số lượng cạnh danh mục.** Dữ liệu menu hiện không có. Phương án:
   - (a) Không hiện số (ảnh `mega-1440.png`), đúng ràng buộc không thêm dữ liệu.
   - (b) Thêm `COUNT` vào truy vấn có sẵn `StorefrontProduct::categories()` (vẫn một truy vấn, không thêm
     truy vấn mới, nhưng là sửa Model; ảnh `mega-1440-co-so-luong.png`).
2. **Rê chuột trên desktop:** đề xuất bỏ, chỉ mở bằng bấm như mô tả, để tránh menu tự bật khi lướt chuột qua.
3. **Breakpoint 1400px:** giữ như hiện tại.
