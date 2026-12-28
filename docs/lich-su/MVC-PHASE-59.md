# Giai đoạn 59 — Quản trị chỉ ẩn, không xóa; phân trang "1 2 3 .. 110 →"

Trang quản trị không còn nút **Xóa** cho hãng xe, dòng xe, sản phẩm, danh mục. Mọi thứ chỉ được **Ẩn / Hiện**. Thứ bị ẩn
biến khỏi trang bán hàng như thể không tồn tại, nhưng dữ liệu và đơn hàng cũ còn nguyên. Phân trang của mọi trang quản trị
dùng chung một kiểu: `1 2 3 .. 110 →`.

## 1. Chức năng

### Hãng xe / dòng xe

- Bỏ nút Xóa ở cả hai tab. Thêm nút Ẩn/Hiện cho **hãng xe** (dòng xe đã có từ giai đoạn 47).
- Gửi `operation=delete` thủ công sẽ bị từ chối với thông báo đỏ: "Không được xóa hãng xe hoặc dòng xe. Hãy bấm "Ẩn" để
  không hiển thị ở trang bán hàng." Dữ liệu không đổi.
- Hãng bị ẩn:
  - không còn trong menu xe của trang bán hàng;
  - link lọc trực tiếp theo hãng đó báo "Hãng xe không tồn tại.";
  - trong tab Dòng xe, các dòng thuộc hãng này có nhãn "Hãng đang ẩn";
  - trong form sản phẩm, tên hãng ghi thêm "(đang ẩn)".

### Sản phẩm và danh mục

- Mỗi dòng có nút **Sửa** và **Ẩn/Hiện** (POST + CSRF). Dòng bị ẩn có nhãn "Đang ẩn". Sản phẩm thuộc danh mục bị ẩn có nhãn
  "Danh mục đang ẩn". Form sản phẩm ghi "(đang ẩn)" cạnh danh mục bị ẩn.
- **Ẩn danh mục thì ẩn luôn mọi sản phẩm của nó** ở trang bán hàng. Cột `is_hidden` của từng sản phẩm không bị đổi, nên hiện
  lại danh mục thì sản phẩm trở lại như cũ.
- Sản phẩm bị ẩn (hoặc thuộc danh mục bị ẩn) **không mua được**:

  | Nơi | Kết quả |
  |---|---|
  | Danh sách, tìm kiếm, trang chủ, menu xe | không xuất hiện |
  | Trang chi tiết | 404 |
  | Giỏ hàng | bị loại kèm thông báo sẵn có "sản phẩm không còn hoặc hết hàng đã được loại bỏ" |
  | Thêm vào giỏ | "Sản phẩm không còn tồn tại." |
  | Đặt hàng | bị từ chối (khóa dòng `FOR UPDATE` chỉ nhận sản phẩm đang hiện) |
  | Yêu thích | không liệt kê; thêm mới trả 404 |
  | Đơn hàng cũ | giữ tên sản phẩm, bỏ link |

### Phân trang quản trị

- Hiện 3 trang quanh trang hiện tại, luôn có trang đầu và trang cuối, `..` ở chỗ bị cắt, mũi tên `←` / `→` khi có trang
  trước/sau. Ví dụ: trang 1/110 → `1 2 3 .. 110 →`; trang 9/13 → `← 1 .. 8 9 10 .. 13 →`.
- Mỗi số là một ô bo góc tách rời; trang hiện tại nền đỏ (`--admin-btn-red`), đọc được cả ở chế độ sáng và tối.
- Dùng chung cho Sản phẩm, Danh mục, Hãng/Dòng xe, Đơn hàng, Khách hàng, Lịch sử mua của khách, Tin nhắn. Link giữ nguyên bộ
  lọc như trước.

## 2. Luồng MVC

- **Ẩn/Hiện sản phẩm**: `admin/hide-product.php` (entrypoint 170 byte) → `Admin\ProductController::visibility()`:
  chỉ nhận POST (405), kiểm CSRF, `operation` ∈ {hide, show}, id hợp lệ → `Product::setHidden()` (transaction,
  `SELECT … FOR UPDATE`, `UPDATE`) → flash xanh/đỏ → chuyển về đúng trang/bộ lọc (`listPath($returnState)`).
- **Ẩn/Hiện danh mục**: `admin/hide-category.php` → `CategoryController::visibility()` → `Category::setHidden()`, cùng cách.
- **Hãng/dòng xe**: `admin/save-vehicle.php` → `VehicleController` (operation save/hide/show) → `Vehicle::setHidden($kind, …)`;
  tên bảng lấy từ allowlist. `Vehicle::write()` không còn nhánh xóa.
- **Trang bán hàng**: điều kiện `is_hidden = 0` nằm trong Model (`StorefrontProduct`, `CartProduct`, `Checkout`, `Favorite`,
  `ProductReview`, `StorefrontOrder`). Controller và View giữ nguyên luồng cũ: sản phẩm bị ẩn được xử lý như sản phẩm không
  tồn tại.
- **Phân trang**: `frontend/includes/admin/pagination.php` nhận `$path`, `$query`, `$page`, `$pages` (tùy chọn
  `$paginationLabel`). Biến riêng có tiền tố `$pg`, không ghi đè biến của view. Chỉ hiển thị và escape.

## 3. Database (migration, người dùng tự import)

| File | Nội dung |
|---|---|
| `docs/migrations/phase-59-an-hang-xe.sql` | `hang_xe.is_hidden TINYINT(1) NOT NULL DEFAULT 0` sau `name` |
| `docs/migrations/phase-59-an-san-pham-danh-muc.sql` | `danh_muc.is_hidden`, `san_pham.is_hidden` (sau `description`) |

- Chỉ `ADD COLUMN IF NOT EXISTS`, chạy lại nhiều lần không lỗi, không sửa dữ liệu. Cuối file có câu SELECT kiểm tra
  (`co_cot_… = 1`).
- `database/database-schema.sql` đã thêm 3 cột, khớp `SHOW CREATE TABLE`.
- Cả hai file đã được import vào `phutung_xemay`.

## 4. File tạo / sửa

- **Mới**:
  - `scr/admin/hide-product.php`, `scr/admin/hide-category.php`;
  - 2 file migration ở trên;
  - `tests/phase59-an-hien.php`.
- **Backend**:
  - Model: `Vehicle`, `Product`, `Category`, `StorefrontProduct`, `CartProduct`, `Checkout`, `Favorite`, `ProductReview`,
    `StorefrontOrder`;
  - Controller: `Admin\VehicleController`, `Admin\ProductController`, `Admin\CategoryController`.
- **Frontend**:
  - `Views/admin/vehicles/index.php`, `Views/admin/products/index.php`, `Views/admin/products/form.php`,
    `Views/admin/categories/index.php`;
  - `includes/admin/pagination.php`;
  - `assets/css/admin-buttons.css` (khối `.admin-pagination`).
- **Test cập nhật** (không xóa kiểm tra nào):
  - `admin-vehicles`, `admin-return-state`, `phase56-fixes`, `home-navbar-admin`: Xóa → bị từ chối; nút Ẩn/Hiện; số form
    mỗi dòng.
  - `admin-vehicles-browser.mjs`: chờ nút `Sửa|Ẩn` / `Sửa|Hiện`.
  - `order-product-links`: biểu thức `product_exists` mới của trang khách (thêm điều kiện ẩn và `LEFT JOIN danh_muc pc`).
  - `storefront-vehicle-selector`: khi bảng danh mục lỗi, menu xe quay về chỉ "Tất cả sản phẩm", vì menu giờ đọc danh mục
    để bỏ sản phẩm của danh mục ẩn. Trước đó menu vẫn hiện các hãng.
  - `tests/fixtures/storefront-ui-protected.json`: ghi lại. Phần khác biệt đúng bằng các file sửa ở trên và 2 entrypoint mới.
- **Tài liệu**: `docs/TESTING.md`, `docs/INSTALLATION-XAMPP.md`, `docs/HUONG-DAN-CAI-DAT.md`, file này, dòng 59 trong
  `docs/lich-su/README.md`.

## 5. Kiểm thử

- PHP lint: 207 file trong `scr/` và `tests/` (trừ vendor), 0 lỗi.
- Chạy tuần tự **58/58 file `tests/*.php --isolated` thoát mã 0, 0 FAIL**. Sau mỗi file đều kiểm tra MySQL còn chạy.
  Một số kết quả:

  | Test | Kết quả |
  |---|---|
  | phase59-an-hien (mới) | 54/54 |
  | product-management (harness, gồm storefront-ui, category, customer, đơn hàng…) | 1871/1871 |
  | architecture-finalization | 1871/1871 |
  | final-handover | 614/614 |
  | admin-vehicles | 69/69 |
  | admin-return-state | 39/39 |
  | phase56-fixes | 34/34 |
  | home-navbar-admin | 50/50 |
  | storefront-vehicle-selector | 93/93 |
  | order-product-links | 13/13 |

  Các file con của harness (`admin-migration`, `admin-order-detail`, `category-mvc`…) chạy riêng chỉ in hướng dẫn rồi thoát
  mã 0; chúng được chạy bên trong `product-management.php`.
- `phase59-an-hien` gồm:
  - kiểm tra tĩnh: không còn `DELETE FROM` cho 4 bảng, không còn nút Xóa, schema/migration, `Checkout`;
  - 13 kiểm tra phân trang (trang 1, 2, 3, 9/13, 55, 109, 110, 2 trang, 3 trang, trang vượt quá, link giữ bộ lọc, CSS, 3 view
    dùng chung);
  - kiểm tra thật trên DB tạm có áp 2 migration: khách/khách hàng bị chặn, GET 405, CSRF sai, operation lạ, ẩn/hiện sản
    phẩm và danh mục, danh sách/tìm kiếm/trang chủ/chi tiết/giỏ/đặt hàng/yêu thích/đơn cũ.
- Sau khi chạy: không còn DB `motoparts_test_*` / `phutung_test`. Số liệu thật không đổi: san_pham 121 (tồn kho 3316),
  don_hang 26, nguoi_dung 7, danh_gia_san_pham 16, cuoc_tro_chuyen 3, tin_nhan 12.

### Sự cố MySQL trong lúc kiểm thử

- Lần chạy đầu, 58 file chạy liền trong một vòng lặp bash. Máy hết tài nguyên ("fork: Resource temporarily unavailable"),
  và MySQL bị tắt đột ngột khi một test đang tạo DB tạm.
- Hậu quả: hỏng `ibdata1` và 4 bảng hệ thống (`mysql.db`, `tables_priv`, `proxies_priv`, `roles_mapping`). Cả 13 file
  `.ibd` của `phutung_xemay` vẫn đạt `innochecksum`.
- Đã khôi phục (người dùng đồng ý từng bước):
  1. Sao lưu nguyên thư mục data.
  2. Mở bằng `--innodb-force-recovery=3`, xuất 7 database ra `D:\mysql-cuu-20261221\`.
  3. Đổi tên thư mục hỏng, tạo data sạch từ `D:\xampp\mysql\backup`.
  4. Nhập lại, đối chiếu số dòng khớp hoàn toàn.
- Lần chạy lại: từng nhóm nhỏ, kiểm tra `mysqladmin ping` sau mỗi file.

## 6. Checklist XAMPP

1. Sao lưu `phutung_xemay`. Import `docs/migrations/phase-59-an-hang-xe.sql` và
   `docs/migrations/phase-59-an-san-pham-danh-muc.sql` (phpMyAdmin: chọn DB → Nhập). Kết quả cuối có các cột `co_cot_… = 1`.
2. Quản trị → Sản phẩm: mỗi dòng có Sửa và Ẩn, không có Xóa. Bấm Ẩn → nhãn "Đang ẩn", nút đổi thành Hiện, vẫn ở đúng trang.
3. Mở trang bán hàng: sản phẩm vừa ẩn không có trong danh sách và tìm kiếm; link chi tiết cũ trả 404.
4. Quản trị → Danh mục → Ẩn một danh mục: toàn bộ sản phẩm của nó biến khỏi trang bán hàng. Bấm Hiện để trả lại.
5. Quản trị → Hãng / Dòng xe → Ẩn một hãng: menu xe của trang bán hàng không còn hãng đó.
6. Đơn hàng cũ có sản phẩm bị ẩn: vẫn thấy tên, không có link.
7. Kéo xuống cuối danh sách Sản phẩm: phân trang dạng `1 2 3 .. 13 →`, trang hiện tại nền đỏ. Bấm `→` sang trang sau.

## 7. Dọn thư mục sau giai đoạn 59 (theo yêu cầu)

- Đã xóa `docs/migrations/` (12 file, gồm 2 file của giai đoạn này). Database thật đã chạy đủ, cấu trúc mới nhất nằm trong
  `database/database-schema.sql`. Muốn chuyển dữ liệu sang máy khác thì dùng file export của database đang chạy
  (phpMyAdmin → Xuất), xem cách A trong `docs/HUONG-DAN-CAI-DAT.md`. Lần đổi schema sau sẽ tạo lại thư mục và file
  migration mới.
- Người dùng tự xóa `docs/seed/`, `docs/maintenance/` và `docs/lich-su/img/`. Link trong tài liệu lịch sử tới các file đã
  mất được đổi thành tên file thường (ghi "đã xóa"), nội dung không đổi.
- Test không còn đọc `docs/migrations`:
  - Thêm `tests/fixtures/schema-table.php`, trả về đúng câu `CREATE TABLE` của một bảng trong `database/database-schema.sql`.
  - `storefront-favorites`, `storefront-product-reviews`, `storefront-addresses`, `storefront-admin-chat` dùng helper này để
    thêm bảng vào DB tạm. Mọi kiểm tra cũ giữ nguyên.
  - `vehicle-compatibility-schema` kiểm tra cùng các quy tắc (unique, khóa ngoại, không còn bảng đời xe, cột `is_hidden`,
    chỉ DDL) trên `database/database-schema.sql`. Kết quả: 14/14.
  - `phase59-an-hien`: thay kiểm tra nội dung file migration bằng kiểm tra (chỉ đọc) DB thật đã có `is_hidden` ở 4 bảng.
  - Bỏ hàm `phase51_table_names` trong `product-management.php` vì không còn file migration để đổi tên bảng.
- Tài liệu đã sửa: `README.md`, `docs/ARCHITECTURE.md`, `docs/FINAL-HANDOVER.md`, `docs/HUONG-DAN-CAI-DAT.md`,
  `docs/INSTALLATION-XAMPP.md`, `docs/PROJECT-STRUCTURE.md`, `docs/TESTING.md`.
- Chuyển `docs/database-schema.sql` sang thư mục riêng `database/database-schema.sql`.
  - `.htaccess` chặn `database/` qua web (403) như `docs/`.
  - `.gitignore` bỏ qua mọi file `.sql` khác trong `database/`, nên bản export có dữ liệu không lên Git.
  - `tools/build-handover.ps1` đưa `database/` vào gói ZIP.
  - Test và tài liệu đã đổi đường dẫn.
  - `phase58-base-url` chấp nhận bảng tài khoản demo đã được điền (trước đây bắt buộc còn chỗ trống).
  - Chạy lại 58/58 file test đạt.
- Footer trang bán hàng: logo "MotoParts" và 3 tiêu đề cột (Khám phá, Hỗ trợ mua hàng, Liên hệ) cùng nằm trong một dải cao 2rem,
  căn giữa theo chiều dọc (`style.css`), nên thẳng hàng. Snapshot đã ghi lại; 19 test liên quan đạt.
- Xem ảnh lớn sản phẩm (trang chi tiết):
  - Bấm vào ảnh sản phẩm mở cửa sổ (modal Bootstrap) hiện ảnh lớn, có tên sản phẩm và nút đóng; trên điện thoại hiện toàn màn hình.
  - Ảnh là một nút bấm nên dùng được cả bàn phím (Tab rồi Enter). Không có kính lúp, không cần file JS riêng.
  - File: `frontend/Views/storefront/products/detail.php` (markup, ảnh đã escape), `assets/css/style.css`.
    Sản phẩm chưa có ảnh không có cửa sổ ảnh lớn.
  - Test: thêm 3 kiểm tra vào `phase59-an-hien.php`. Kiểm tra bằng trình duyệt (máy tính và điện thoại) không lỗi console.
