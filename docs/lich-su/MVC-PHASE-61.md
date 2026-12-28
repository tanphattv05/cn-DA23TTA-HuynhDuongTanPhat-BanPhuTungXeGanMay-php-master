# Giai đoạn 61 — Mã hiển thị cho khách hàng, sản phẩm, danh mục, hãng xe, dòng xe

Áp dụng cùng kiểu mã của đơn hàng (giai đoạn 60, `DH000082`) cho mọi mã khác đang hiện trên trang: một tiền tố và số ID đệm
số 0 cho đủ 6 chữ số. ID lớn hơn 999999 giữ nguyên mọi chữ số.

| Đối tượng | Tiền tố | Ví dụ |
|---|---|---|
| Đơn hàng (giai đoạn 60) | DH | `DH000082` |
| Khách hàng | KH | `KH000003` |
| Sản phẩm | SP | `SP000012` |
| Danh mục | DM | `DM000001` |
| Hãng xe | HX | `HX000004` |
| Dòng xe | DX | `DX000027` |

Chỉ đổi phần hiển thị. Database, các cột `id`, URL (`customer-detail.php?id=3`, `category-form.php?id=1`…) và giá trị gửi trong
form giữ nguyên.

## 1. Lớp `RecordCode`

**`scr/backend/Core/RecordCode.php`** (mới): namespace `MotoParts\App\Core`, có guard `MOTOPARTS_MVC_ENTRY`.

- `RecordCode::customer($id)`, `product($id)`, `category($id)`, `brand($id)`, `model($id)` trả về mã hiển thị.
- `RecordCode::format($prefix, $id)` chỉ nhận 5 tiền tố trên; tiền tố khác báo lỗi.
- `RecordCode::parse($prefix, $q)` đọc mã người dùng gõ.
  - `parse('KH', 'KH000003')`, `'kh3'` và `'KH 3'` cho kết quả 3.
  - Các giá trị sau cho kết quả `null`: tiền tố khác, số thuần, chữ sau số, ID 0, ID vượt giới hạn INT.

`OrderCode` (giai đoạn 60) giữ nguyên.

## 2. File tạo / sửa

### Tạo mới

- `scr/backend/Core/RecordCode.php`
- `tests/record-code.php`

### Hiển thị mã (đều escape bằng `htmlspecialchars` / `product_escape`)

| File | Trước | Sau |
|---|---|---|
| `scr/frontend/Views/admin/customers/index.php` | Cột Mã: `3` | `KH000003`; nhãn ô tìm "Mã khách hàng (VD: KH000003), họ tên, email hoặc điện thoại" |
| `scr/frontend/Views/admin/customers/detail.php` | "Thông tin khách hàng #3" | "Thông tin khách hàng KH000003" |
| `scr/frontend/Views/admin/orders/detail.php` | "Khách hàng #3"; "Sản phẩm không còn trong hệ thống (#12)" | "Khách hàng KH000003"; "… (SP000012)" |
| `scr/frontend/Views/admin/products/index.php` | Chưa có cột mã | Cột Mã đầu bảng: `SP000012` (cập nhật sau) |
| `scr/frontend/Views/admin/categories/index.php` | Cột Mã: `1` | `DM000001` |
| `scr/frontend/Views/admin/vehicles/index.php` | Cột Mã: `4` | `HX000004` (tab Hãng xe) / `DX000027` (tab Dòng xe) |
| `scr/frontend/Views/admin/dashboard/index.php` | "Sản phẩm #12" (sản phẩm bán chạy đã mất tên) | "Sản phẩm SP000012" |
| `scr/backend/Controllers/Admin/DashboardController.php` | "Sản phẩm #12" (nhãn biểu đồ) | "Sản phẩm SP000012" |

### Tìm kiếm

`scr/backend/Models/Customer.php`: gõ mã khách hàng (`KH000003`, `kh3`, `KH 3`) thì tìm đúng khách đó (`u.id = ?`, prepared
statement, vẫn chỉ trong vai trò khách hàng). Chữ khác vẫn tìm theo họ tên, email, điện thoại như cũ.

`scr/backend/Models/Product.php` (cập nhật sau): gõ mã sản phẩm (`SP000012`, `sp12`, `SP 12`) ở trang Sản phẩm thì tìm đúng
sản phẩm đó (`p.id = ?`). Chữ khác vẫn tìm theo tên hoặc thương hiệu. Nhãn ô tìm: "Mã sản phẩm (VD: SP000012), tên hoặc thương hiệu".

### Giữ nguyên, có chủ ý

`data-bs-target="#huy-don-…"` trong `order-cancel.php` là id HTML của hộp thoại, không phải mã.

### Test đã cập nhật

| Test | Thay đổi |
|---|---|
| `tests/customer-management.php` | Cột Mã đọc theo dạng `KH000xxx`. Thêm ca tìm `KH000xxx`, `khxxx`, `KH xxx`. Mã không có hoặc mã của quản trị viên không ra khách nào. Kiểm tra nhãn ô tìm mới |
| `tests/admin-vehicles.php` | Tìm dòng theo mã `DX000xxx` / `HX000xxx` |
| `tests/admin-order-detail.php`, `tests/order-product-links.php` | "Sản phẩm không còn trong hệ thống (SP999999)" |
| `tests/order-code.php` | Tiêu đề chi tiết khách hàng dùng mã `KH` |
| `tests/product-mvc.php` (cập nhật sau) | Cột Mã, nhãn ô tìm; tìm `SP000xxx`, `spxxx`, `SP xxx` ra đúng 1 sản phẩm; `SP999999` không ra gì |

`tests/record-code.php` có 42 kiểm tra:
- `format` / `parse` cho 5 tiền tố;
- 10 file nguồn có dùng `RecordCode`;
- quét toàn bộ `scr/` không còn mã dạng `#<id>` hoặc ô bảng hiện ID trần.

Snapshot giao diện được bảo vệ ghi lại 8 file đã đổi và file mới `RecordCode.php`.

## 3. Kiểm thử

- PHP lint toàn bộ: 213 file, 0 lỗi.
- Chạy toàn bộ 60 file test với `--isolated`, từng nhóm nhỏ, kiểm tra `mysqladmin -uroot ping` giữa các file.
  - Kết quả: **60/60 đạt (exit 0)**.
  - record-code 40/40, order-code 44/44.
  - product-management 1883/1883 (gồm customer-management và admin-order-detail).
  - admin-vehicles 69/69, order-product-links 13/13, final-handover 512/512.
  - Không còn database tạm.
- Cập nhật sau (thêm mã sản phẩm): record-code 42/42; product-management, architecture-finalization, storefront-ui,
  storefront-product-catalog 1888/1888; phase59-an-hien 57/57, admin-return-state 39/39, vietnamese-ui 56/56.
- Grep lại `scr/`: chỉ còn `#` ở id hộp thoại `#huy-don-…`.

## 4. Checklist XAMPP

- [ ] **Khách hàng**: cột Mã hiện `KH000xxx`. Tìm `KH000003` hoặc `kh3` ra đúng khách đó; tìm theo tên, email, điện thoại vẫn được.
- [ ] Bấm "Xem chi tiết" một khách: tiêu đề "Thông tin khách hàng KH000xxx", URL vẫn `customer-detail.php?id=xxx`.
- [ ] **Chi tiết đơn hàng**: link "Khách hàng KH000xxx" mở đúng khách.
- [ ] **Sản phẩm**: cột Mã hiện `SP000xxx`. Tìm `SP000012` hoặc `sp12` ra đúng sản phẩm đó.
- [ ] **Danh mục**: cột Mã hiện `DM000xxx`.
- [ ] **Hãng / Dòng xe**: tab Hãng xe hiện `HX000xxx`, tab Dòng xe hiện `DX000xxx`.
- [ ] **Tổng quan**: bảng và biểu đồ sản phẩm bán chạy vẫn hiện đúng tên sản phẩm. Chỉ sản phẩm đã mất tên mới hiện "Sản phẩm
      SP000xxx".
- [ ] Nhấn Ctrl+F5 nếu trình duyệt còn giữ trang cũ.
