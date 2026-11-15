# Kiểm thử MotoParts

Chạy từ thư mục repository bằng PHP của XAMPP:

```powershell
D:/xampp/php/php.exe tests/product-management.php --isolated
D:/xampp/php/php.exe tests/architecture-finalization.php --isolated
D:/xampp/php/php.exe tests/apache-security.php --isolated
```

Các suite giai đoạn 21–23 chạy độc lập (mỗi suite tự tạo DB ngẫu nhiên và tự dọn):
admin-vehicles, admin-product-compatibility, storefront-vehicle-selector, storefront-addresses,
admin-low-stock, admin-revenue, admin-best-selling, catalog-price-bounds, storefront-profile,
customer-purchase-access, storefront-admin-chat, final-handover (đều thêm `--isolated`) và
vehicle-compatibility-schema. Chat có thêm chế độ trình duyệt thật (Edge headless, Node 22+):
`D:/xampp/php/php.exe tests/storefront-admin-chat.php --isolated --chat-browser`.

Lệnh thứ hai là entrypoint CLI thay thế chạy cùng toàn bộ harness, không chỉ 91 assertion
kiến trúc. Các suite auth/cart/checkout/Admin là file được harness nạp; không gọi riêng
khi chưa có fixture. Không có file architecture-final.php trùng suite sau chuẩn hóa tên.

## Cô lập và dọn dữ liệu

Harness đọc config và SHOW CREATE TABLE của DB hiện hành, tạo motoparts_test_<random>,
bản sao PHP/session dưới thư mục tạm và PHP built-in server loopback. Mọi tài khoản,
đơn, upload thử nằm trong đó. finally dừng server, drop đúng DB đã tạo và dọn đúng thư
mục tạm. Worker race dùng DB thử. Schema installer tạo motoparts_schema_<random> riêng,
so sánh DDL với DB thật trước khi import, xác nhận 13 bảng rỗng và dọn trong finally.
DB thật phải đã chạy đủ migration 18, 19, 21.2, 23, 24, 26 vì harness sao chép cấu trúc từ đó.
Không import schema vào database thật; không copy dữ liệu người dùng làm fixture.

Tài khoản DB chạy harness cần CREATE/DROP database và quyền đọc thông tin khóa InnoDB.
Nếu tiến trình bị kill hoặc mất điện, finally có thể không chạy; chỉ dọn DB/thư mục
motoparts_test/motoparts_schema do lần kiểm tra đó tạo sau khi xác minh tên. Không reset
phutung_xemay. Không chạy các fixture endpoint trên website thật.

## Phạm vi

- Admin product/category/customer/order/dashboard: quyền, CSRF, input, lọc/tìm kiếm,
  pagination, upload/cleanup, doanh thu completed, giá lịch sử và trạng thái sidebar.
- Auth: hash, generic login error, fixation, public session whitelist, login bỏ giỏ ẩn danh
  và gán cart_owner, logout xóa cart, role giả/user đã xóa, UNIQUE email với hai kết nối.
- Cart/checkout: chỉ customer đăng nhập (guest 302 tới login, Admin 403), CSRF, stock, snapshot
  tiền, transaction/rollback/FOR UPDATE, request lặp token, receipt và cạnh tranh tồn kho.
- History: owner-bound SQL, 404 đồng nhất, guest không lẫn, escape HTML và ảnh thiếu.
- Kiến trúc: entrypoint mỏng, frontend không SQL/POST, guard nội bộ, không wrapper,
  schema-only đúng DDL/index/FK/enum/collation và import an toàn.

Apache-security dùng probe PHP/PNG vô hại trong scr/_httpcheck_<random>, sao chép quy
tắc upload vào probe và dọn tất cả trong finally. Không ghi vào thư mục ảnh người dùng
hoặc DB. Nó kiểm tra Apache thật; built-in server không đọc .htaccess.

## Kết quả

Baseline trước giai đoạn 14: 1085/1085. Phiên trước đạt tạm 1163/1163.
Sau thêm xác minh schema, chạy lại ngày 05/10/2026: **1176/1176**; 91 assertion kiến trúc
cuối = 78 đã có + 13 schema. Apache-security riêng: **13/13**. Không cộng các lần chạy
lặp cùng harness để thổi số kiểm tra. Kết quả lint/HTTP/link/asset chi tiết ở
[báo cáo giai đoạn 14](MVC-PHASE-14.md).

### Baseline 15/11/2026 (sau giai đoạn 26.1 – xóa khung "Tìm phụ tùng theo xe")

Môi trường và DB thật như giai đoạn 26 (13 bảng). Lần này không ghi gì vào DB thật.

Kiểm tra tĩnh:
- PHP lint các file đang có: **171/171**, giảm 2 vì đã xóa `VehicleSelectorController.php` và
  `pages/vehicle-options.php`.
- `node --check` 10 file JS/MJS: đạt.
- `git diff --check`: đạt.

Mỗi suite chạy một lần:

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness) | **1748/1748** |
| admin-vehicles.php | 35/35 |
| admin-product-compatibility.php | 30/30 |
| storefront-vehicle-selector.php | 86/86 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php (chạy lại sau khi thêm MVC-PHASE-26.1.md) | 351/351 |
| vehicle-compatibility-schema.php | 21/21 |
| **Tổng** | **2561/2561** |

Chế độ trình duyệt:

| Lệnh | PHP | Trình duyệt |
|---|---|---|
| `storefront-navbar-search.php --isolated --navbar-browser` | 1750/1750 | 390/390 |
| `storefront-favorites.php --isolated --favorites-browser` | 1750/1750 | 408/408 |
| `storefront-vehicle-selector.php --isolated --browser` | 87/87 | 52/52 |
| `storefront-admin-chat.php --isolated --chat-browser` | 107/107 | 27/27 |

Thay đổi số kiểm tra so với baseline 26:
- **Harness 1755 → 1748:** bỏ 7 kiểm tra mà đối tượng đã bị xóa:
  - 2 kiểm tra theo từng file của entrypoint `vehicle-options.php`;
  - 3 kiểm tra label của 3 ô select;
  - 2 kiểm tra riêng cho form `vehicle-form`.

  Nhánh cho phép riêng `vehicle-form` trong `storefront-ui.php` đã bỏ, nên nếu form này xuất hiện
  lại, nó phải đạt kiểm tra POST + CSRF như mọi form khác.
- **final-handover 353 → 351:** bỏ 3 kiểm tra theo từng file của 2 file đã xóa, thêm 1 kiểm tra link
  tài liệu mới.
- **storefront-vehicle-selector 104 → 86:**
  - các kiểm tra API JSON và form chọn xe được thay bằng kiểm tra tương đương qua URL: hãng sai, số
    lượng theo loại trong menu;
  - thêm kiểm tra: không còn khung chọn xe (4 kiểu URL); endpoint/controller/script đã xóa; link
    hãng + dòng + loại lọc đúng và hiện thanh "Đang lọc theo xe"; "Bỏ lọc xe" giữ loại phụ tùng, bỏ xe;
    URL sai báo lỗi rõ.
- **Trình duyệt bộ chọn xe 79 → 52:** bỏ các bước thao tác trên ô select; thêm đi menu Hãng → Dòng →
  loại để mở danh mục đã lọc, rồi bấm "Bỏ lọc xe".
- **Snapshot:** `storefront-ui-protected.json` tạo lại sau khi rà soát. Khác đúng `ProductController.php`
  và 3 file đã xóa.

### Baseline 15/11/2026 (sau giai đoạn 26 – bỏ đời xe, tương thích theo dòng, menu "Sản phẩm" nhiều tầng)

DB thật `phutung_xemay` đã chạy `phase-26-remove-vehicle-years.sql` (sao lưu trước): **13 bảng**,
4 hãng, 23 dòng xe, 97 liên kết sản phẩm–dòng, 12 sản phẩm có xe. Các suite dùng DB tạm sao cấu
trúc từ DB thật.

Kiểm tra tĩnh:
- PHP lint toàn bộ: **173/173**.
- `node --check` 11 file JS/MJS: đạt, gồm `navbar-menu.js` mới.
- `git diff --check`: đạt.

Mỗi suite chạy một lần:

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness) | **1755/1755** |
| admin-vehicles.php | 35/35 |
| admin-product-compatibility.php | 30/30 |
| storefront-vehicle-selector.php | 104/104 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php (Apache thật, không DB) | 13/13 |
| final-handover.php | 353/353 |
| vehicle-compatibility-schema.php (không cần `--isolated`) | 21/21 |
| **Tổng** | **2588/2588** |

Chế độ trình duyệt (Edge headless, Node 24):

| Lệnh | PHP | Trình duyệt |
|---|---|---|
| `storefront-navbar-search.php --isolated --navbar-browser` (chạy cả harness) | 1757/1757 | 390/390 |
| `storefront-favorites.php --isolated --favorites-browser` (chạy cả harness) | 1757/1757 | 408/408 |
| `storefront-vehicle-selector.php --isolated --browser` | 105/105 | 79/79 |
| `storefront-admin-chat.php --isolated --chat-browser` | 107/107 | 27/27 |

Thay đổi số kiểm tra so với baseline 25.2:
- **Harness 1758 → 1755:** bỏ 3 kiểm tra mà đối tượng không còn. Đó là 2 kiểm tra theo từng bảng
  của `vehicle_years` trong schema cài đặt và 1 kiểm tra label ô "Đời xe". Kiểm tra danh sách bảng
  nay là 13 bảng.
- **storefront-vehicle-selector 88 → 104:** các kiểm tra theo đời được chuyển sang theo dòng/hãng.
  Thêm kiểm tra cho:
  - lọc chỉ theo hãng;
  - `vehicle_year` cũ bị bỏ qua;
  - UNIQUE (sản phẩm, dòng);
  - cấu trúc, aria và số lượng của menu nhiều tầng;
  - lỗi bảng xe chỉ còn "Tất cả sản phẩm";
  - trang chi tiết dạng "Hãng: dòng, dòng".
- **Trình duyệt bộ chọn xe 51 → 79:**
  - 3 bước chọn;
  - đi qua Hãng → Dòng → loại bằng bàn phím;
  - Esc/← đóng từng tầng;
  - các tầng không tràn, nằm cạnh nhau (desktop) hoặc xổ xuống (mobile);
  - rê chuột mở tầng (1440px);
  - tầng cuối cuộn được.
- **admin-vehicles 36 → 35:**
  - CRUD đời xe được thay bằng: `type=years` trả 404/400, sửa/di chuyển dòng xe;
  - xóa dòng đang gán thì báo đúng số sản phẩm;
  - FK RESTRICT; xóa sản phẩm thì liên kết tự xóa.
- **admin-product-compatibility 22 → 30:** gán theo dòng, nhóm theo hãng, "Chọn cả hãng" (kể cả giá
  trị sai), dữ liệu kiểu đời cũ bị từ chối.
- **vehicle-compatibility-schema 11 → 21:** giữ 11 kiểm tra file phase 23, thêm 10 kiểm tra file
  phase 26.
- **final-handover 351 → 353:** thêm tài liệu và link mới.
- **Lỗi đã sửa khi chạy chế độ trình duyệt:** Esc ở tầng con làm đóng cả menu. Nguyên nhân là
  Bootstrap nghe phím ở pha capture trên `document`. Đã sửa trong `navbar-menu.js` bằng cách bắt
  phím ở pha capture trên `window`; không sửa test.
- **Snapshot:** `tests/fixtures/storefront-ui-protected.json` tạo lại sau khi rà soát. Khác đúng 12
  file đã sửa và thêm `assets/js/navbar-menu.js`.
- **final-handover:** lượt đầu chạy trong lúc tài liệu đang viết nên báo thiếu
  `docs/MVC-PHASE-26.md`. Đã chạy lại sau khi tạo đủ tài liệu: 353/353 (số trong bảng trên).

### Baseline 14/11/2026 (sau giai đoạn 25.2 – Bootstrap/Icons local cho storefront và Admin, không CDN)

PHP lint toàn bộ: **173/173**; `node --check` 5 file JS/MJS: đạt; `git diff --check`: đạt.

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness, chạy đến hết) | **1758/1758** |
| admin-vehicles.php | 36/36 |
| admin-product-compatibility.php | 22/22 |
| storefront-vehicle-selector.php | 88/88 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php | 351/351 (kèm 13 kiểm tra Apache lồng bên trong, không cộng lại) |
| vehicle-compatibility-schema.php (không cần `--isolated`) | 11/11 |
| **Cộng** | **2556/2556** |
| storefront-vehicle-selector.php `--browser` (chạy riêng) | 89/89 PHP + 51/51 trình duyệt |
| storefront-admin-chat.php `--chat-browser` (chạy riêng) | 107/107 PHP + 27/27 trình duyệt |

- Harness 1736 → 1748: storefront-ui thêm 12 kiểm tra vendor (5 mã SHA-384 chính thức, phiên bản +
  LICENSE, font tham chiếu có thật, `.gitattributes`, 4 trang không dùng CDN).
- final-handover 344 → 350: Apache 200 cho 4 URL vendor; 2 link tài liệu mới (INSTALLATION, TESTING → 25.2).
- Bổ sung Admin (Bootstrap JS 5.3.8 local): harness 1748 → 1758 (9 trang Admin không dùng CDN, có bundle
  5.3.8 local; 1 mã SHA-384 của bundle 5.3.8, kiểm tra phiên bản/LICENSE gộp vào kiểm tra cũ);
  final-handover 350 → 351 (Apache 200 cho URL bundle 5.3.8). Ảnh chụp `storefront-ui-protected.json`
  tạo lại: khác đúng `frontend/includes/admin/footer.php`. Mọi suite đạt ngay lượt đầu.
- Fixture: bản sao tạm của harness (`product-management.php`) và của storefront-vehicle-selector chép
  thêm `scr/assets/vendor` vì Bootstrap không còn tải từ CDN. Lượt `--browser` đầu của bộ chọn xe dừng
  ở "window.bootstrap" trước khi chép vendor vào bản sao.
- Chế độ trình duyệt UI (storefront-ui-browser.mjs) nay chạy đến hết, mỗi chế độ chạy cả harness:
  `storefront-navbar-search.php --isolated --navbar-browser` **1760/1760** PHP + **390/390** trình duyệt;
  `storefront-favorites.php --isolated --favorites-browser` **1760/1760** PHP + **408/408** trình duyệt.
  Chỉ sửa test, không sửa mã chức năng; ba kiểm tra cũ viết trước lần thiết kế lại bảng lọc (bỏ ô
  `#catalog-q`/`#catalog-category`, từ khóa chuyển lên ô tìm kiếm navbar) được cập nhật theo giao diện hiện tại:
  - "Catalog GET labels": chỉ yêu cầu id + label cho input hiển thị và select (input ẩn không cần label).
  - "Catalog keyboard focus": mở bảng Bộ lọc, ô Sắp xếp có viền focus; thêm "Catalog keyboard Tab order":
    Tab chuyển focus sang phần tử kế tiếp trong form.
  - "Navbar enter/button submits only q": chờ input ẩn `q` của form lọc và ô tìm kiếm navbar mang đúng từ khóa.
  Lượt chẩn đoán (`--diagnose`, chỉ trong lúc tìm lỗi, đã gỡ) cho thấy không còn kiểm tra trình duyệt nào khác lỗi.
- Chi tiết: [giai đoạn 25.2](MVC-PHASE-25.2.md).

### Baseline 14/11/2026 (sau giai đoạn 25.1 – danh mục trong dropdown "Sản phẩm")

PHP lint toàn bộ: **173/173**; `node --check` 5 file JS/MJS: đạt; `git diff --check`: đạt. Mỗi suite
chạy một lần, tất cả đạt ngay lượt đầu.

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness, chạy đến hết) | **1736/1736** |
| admin-vehicles.php | 36/36 |
| admin-product-compatibility.php | 22/22 |
| storefront-vehicle-selector.php | 88/88 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php | 344/344 (kèm 13 kiểm tra Apache lồng bên trong, không cộng lại) |
| vehicle-compatibility-schema.php (không cần `--isolated`) | 11/11 |
| **Cộng** | **2527/2527** |
| storefront-vehicle-selector.php `--browser` (chạy riêng) | 89/89 PHP + 51/51 trình duyệt |

- storefront-vehicle-selector 78 → 88: các kiểm tra thanh danh mục giai đoạn 25 chuyển sang dropdown
  `#navbar-products-menu` (không xóa; kiểm tra "không chọn xe" kỳ vọng thêm dòng "Tất cả sản phẩm"),
  thêm 10 kiểm tra dropdown (cấu trúc, mục hiện tại, trang khác, khoảng trắng, lỗi DB).
  Trình duyệt 36 → 51: mở bằng chạm/click, cuộn, không tràn, khoảng cách tên–số, Esc/Enter ở 3 cỡ màn hình.
- `tests/fixtures/storefront-ui-protected.json` tạo lại sau rà soát: khác đúng `Core/View.php` và
  `Models/StorefrontProduct.php`.

### Baseline 14/11/2026 (sau giai đoạn 25 – bộ chọn xe có bước Loại phụ tùng)

DB thật: 14 bảng; dữ liệu xe đã bảo trì còn 4 hãng, 23 dòng xe (các suite dùng DB tạm tự tạo dữ
liệu). PHP lint toàn bộ: **173/173**; `node --check` 5 file JS/MJS: đạt; `git diff --check`: đạt.

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness, chạy đến hết) | **1736/1736** |
| admin-vehicles.php | 36/36 |
| admin-product-compatibility.php | 22/22 |
| storefront-vehicle-selector.php | 78/78 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php | 344/344 (kèm 13 kiểm tra Apache lồng bên trong, không cộng lại) |
| vehicle-compatibility-schema.php (không cần `--isolated`) | 11/11 |
| **Cộng** | **2517/2517** |
| storefront-vehicle-selector.php `--browser` (chạy riêng) | 79/79 PHP + 36/36 trình duyệt |

- final-handover 338 → 344: kiểm tra link của tài liệu mới (MVC-PHASE-25 và các liên kết tới nó).
- storefront-vehicle-selector: 48 → 78 (30 kiểm tra giai đoạn 25); chế độ `--browser` 23 → 36 kiểm
  tra trình duyệt. Khối `--browser` nay chạy trước bước xóa bảng tương thích, và test trình duyệt
  chờ trang tải xong trước khi thao tác (ô chọn có sẵn từ server).
- Harness 1733 → 1736: storefront-ui thêm form GET chỉ đọc `vehicle-form` vào danh sách form không cần
  CSRF, kiểm tra giống `catalog-filters` (GET tới `products.php`, không có `page`/`csrf_token`).
  Lượt chạy đầu dừng ở kiểm tra "UI form POST products.php" trước khi bổ sung danh sách này.
- `tests/fixtures/storefront-ui-protected.json` tạo lại sau rà soát: khác đúng 4 file của giai đoạn 25
  (`ProductController.php`, `VehicleSelectorController.php`, `StorefrontProduct.php`, `vehicle-selector.js`).
- Chi tiết: [giai đoạn 25](MVC-PHASE-25.md).

### Baseline 14/11/2026 (sau giai đoạn 24B – schema-only 14 bảng)

Môi trường như 24A; `phutung_xemay` đã import migration 24, có 14 bảng. PHP lint toàn bộ: **173/173**;
`node --check` 3 file JS chat: đạt; `git diff --check`: đạt. Mỗi suite chạy một lần.

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness, chạy đến hết) | **1733/1733** |
| admin-vehicles.php | 36/36 |
| admin-product-compatibility.php | 22/22 |
| storefront-vehicle-selector.php | 48/48 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php | 338/338 (kèm 13 kiểm tra Apache lồng bên trong, không cộng lại) |
| vehicle-compatibility-schema.php (không cần `--isolated`) | 11/11 |
| **Cộng** | **2478/2478** |

Số harness tăng 4 so với 24A (1729): khối kiến trúc + schema nay kiểm tra 14 bảng (132), thêm
`chat_conversations`, `chat_messages` vào phép so DDL với SHOW CREATE TABLE của DB thật và kiểm tra
bảng rỗng sau khi import vào DB tạm. final-handover giữ 338 (một kiểm tra danh sách bảng, nay 14 bảng).

### Baseline 13/11/2026 (sau giai đoạn 24A – chat khách hàng ↔ cửa hàng)

Môi trường: PHP 8.2.12, MariaDB 10.4.32, Apache XAMPP, Node 24, Edge; `phutung_xemay` có 12 bảng
(chưa import migration 24). PHP lint toàn bộ: **173/173**; `node --check` 3 file JS chat: đạt;
`git diff --check`: đạt. Mỗi suite chạy một lần.

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness, chạy đến hết) | **1729/1729** |
| admin-vehicles.php | 36/36 |
| admin-product-compatibility.php | 22/22 |
| storefront-vehicle-selector.php | 48/48 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php | 338/338 (kèm 13 kiểm tra Apache lồng bên trong, không cộng lại) |
| vehicle-compatibility-schema.php (không cần `--isolated`) | 11/11 |
| **Cộng** | **2474/2474** |
| storefront-admin-chat.php `--chat-browser` (tùy chọn, chạy riêng) | 107/107 PHP + 27/27 trình duyệt |

Harness toàn bộ (1729) gồm theo thứ tự: product-management 55, category 81, category MVC 20,
customer 69, customer MVC 22, order detail 64, order list 71, product MVC 30, order MVC 30,
dashboard 37, storefront product 84, cart 96, checkout 83, auth 79, storefront order 63,
frontend foundation 36, storefront migration 101, admin migration 100, kiến trúc + schema 12 bảng
128, catalog 78, storefront UI 266, navbar 29, favorites 45, product reviews 62. Số tăng so với
A.1 (1684) là các kiểm tra tự động áp dụng cho file mới của 24A (entrypoint mỏng, View không SQL,
form POST có CSRF, input có nhãn) — không thêm/bớt kiểm tra cũ.

Giai đoạn 24A: `tests/fixtures/storefront-ui-protected.json` được tạo lại sau khi rà soát; khác biệt
chỉ gồm file chat mới và `Core/View.php`, `Middleware/admin.php`, `includes/admin/header.php`.
Chi tiết: [giai đoạn 24](MVC-PHASE-24.md).

### Bước A.1 (cập nhật test giỏ hàng guest)

Kết quả sau A.1: harness 1684/1684, cộng các suite 2298/2298.

Bước A.1 chỉ sửa test, không sửa mã chức năng. Các test viết trước giai đoạn
customer-purchase-access được cập nhật theo hành vi hiện hành:

- Guest: mọi trang/thao tác giỏ hàng, checkout, order-success bị chuyển tới đăng nhập (302),
  không tạo đơn, không giữ giỏ ẩn danh. Admin vào cart/checkout/lịch sử đơn storefront nhận 403.
- Luồng mua hàng chạy bằng customer đăng nhập; fixture session đặt `cart_owner` giống
  `Authenticate::requireCustomer(true)`/login (storefront-product-mvc, cart-mvc, checkout-mvc,
  storefront-favorites).
- Login bỏ giỏ ẩn danh, token CartCsrf cũ không dùng lại được; logout xóa toàn bộ session.
- Đơn guest lịch sử (user_id NULL) được chèn vào DB tạm để giữ kiểm tra Admin "Khách vãng lai";
  kiểm tra hủy đơn/hoàn kho dùng đơn customer mới đặt; IDOR kiểm tra bằng customer thứ hai (404).
- auth-mvc: navbar customer hiển thị menu "Tài khoản"; tên được kiểm tra escape tại trang hồ sơ.
- storefront-product-catalog: bộ lọc không hợp lệ vẫn có `#catalog-results` với `data-total="0"`
  nhưng không hiện số lượng/sản phẩm và có đúng một thông báo lỗi.
- `tests/fixtures/storefront-ui-protected.json` (ảnh chụp SHA256 của backend, Admin, ảnh upload,
  entrypoint) được tạo lại làm mốc mới vì các giai đoạn 16–23 đã thay đổi hợp lệ các nhóm file
  này. Mỗi giai đoạn sau sửa backend/entrypoint, hoặc khi thêm/xóa ảnh upload, cần tạo lại
  ảnh chụp sau khi rà soát thay đổi.

Lượt trước (sau 23.5): product-management sao chép thêm bảng xe; dashboard-mvc/checkout-mvc dùng
ký hiệu "đ"; storefront-addresses đặt cart_owner trong fixture; final-handover kỳ vọng guest vào
cart/checkout/order-success bị chuyển tới đăng nhập (302).

Đã quan sát lỗi môi trường khi Apache/MySQL chưa chạy và khởi động dịch vụ trước test.
Các test trên DB cô lập không chứng minh giao diện trực quan desktop/mobile hoặc tải
đồng thời lớn. Auth/customer/Admin được kiểm tra bằng PHP built-in server cô lập; không
dùng tài khoản thật để tự đăng nhập trên website hiện hành.
