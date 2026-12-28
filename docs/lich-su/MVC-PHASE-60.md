# Giai đoạn 60 — Mã đơn hàng dạng DH000082

Đổi cách **hiển thị** mã đơn hàng từ `#82` sang `DH000082`: tiền tố `DH` và số đơn đệm số 0 cho đủ 6 chữ số. Đơn có số lớn hơn
999999 giữ nguyên mọi chữ số, ví dụ `DH1234567`.

Phạm vi:
- Không đổi database, cột `id` hay dữ liệu.
- Không đổi URL, vẫn là `order-detail.php?id=82`.
- Không đổi giá trị gửi trong form (`order_id`).
- Mã khách hàng ("Khách hàng #id", "Thông tin khách hàng #id") và mã sản phẩm giữ nguyên.

## 1. Lớp `OrderCode`

**`scr/backend/Core/OrderCode.php`** (mới): namespace `MotoParts\App\Core` (cùng nhóm với `Money`, `DateFormat`), có guard
`MOTOPARTS_MVC_ENTRY`.

| Hàm | Kết quả |
|---|---|
| `OrderCode::format(1)` | `DH000001` |
| `OrderCode::format(82)` | `DH000082` |
| `OrderCode::format(1234567)` | `DH1234567` |
| `OrderCode::parse('DH000082')`, `parse('dh82')`, `parse('DH 82')`, `parse('#82')` | `82` |
| `OrderCode::parse('')`, `'DH'`, `'DHabc'`, `'82x'`, `'82'`, `'DH000000'`, `'DH2147483648'` | `null` |

Ghi chú về `parse()`:
- Không phân biệt hoa/thường, bỏ khoảng trắng hai đầu.
- Dạng cũ `#82` vẫn nhận để tương thích.
- Số thuần (`82`) trả về `null`, để ô tìm kiếm giữ hành vi cũ cho số thuần (tìm theo mã đơn hoặc số điện thoại).
- Số 0 và số lớn hơn giới hạn INT của cột `id` cũng trả về `null`.

## 2. Luồng MVC

- **View** gọi `OrderCode::format()` rồi escape bằng `htmlspecialchars`, giống cách view đang gọi `Money::format()`. View không
  có SQL hay xử lý POST.
- **Controller / Service** dùng `OrderCode::format()` trong thông báo flash và thông báo lỗi.
- **Model `Order`**: phần tìm kiếm của trang quản trị dùng `OrderCode::parse()`.
  - Mã đơn (`DH000082`, `dh82`, `DH 82`, `#82`) tìm đúng một đơn (`id = ?`, prepared statement).
  - Mã quá lớn không khớp đơn nào.
  - Số thuần vẫn tìm theo mã đơn hoặc số điện thoại; chữ vẫn tìm theo tên người nhận.

## 3. File tạo / sửa

### Tạo mới

- `scr/backend/Core/OrderCode.php`
- `tests/order-code.php`

### Hiển thị mã đơn (`#id` → `DH000xxx`)

| File | Chỗ đổi |
|---|---|
| `scr/frontend/Views/storefront/orders/index.php` | Cột "Mã đơn" trong Đơn hàng của tôi |
| `scr/frontend/Views/storefront/orders/detail.php` | Tiêu đề "Đơn hàng DH000xxx" |
| `scr/frontend/Views/storefront/checkout/success.php` | "Mã đơn hàng của bạn là: DH000xxx" |
| `scr/frontend/includes/storefront/order-cancel.php` | "Bạn chắc chắn muốn hủy đơn DH000xxx?" |
| `scr/frontend/Views/admin/orders/index.php` | Ô mã đơn, `aria-label` của ô chọn trạng thái, dòng hướng dẫn tìm kiếm |
| `scr/frontend/Views/admin/orders/detail.php` | Tiêu đề "Đơn hàng DH000xxx" |
| `scr/frontend/Views/admin/dashboard/index.php` | Cột "Mã đơn" (đơn mới nhất) |
| `scr/frontend/Views/admin/customers/detail.php` | Cột "Mã đơn" trong lịch sử mua của khách |
| `scr/backend/Controllers/Admin/OrderController.php` | "Đã cập nhật đơn hàng DH000xxx." |
| `scr/backend/Controllers/Storefront/OrderController.php` | "Đã hủy đơn hàng DH000xxx." |
| `scr/backend/Services/OrderCancelService.php` | "Đơn hàng DH000xxx đã được hủy trước đó." |
| `scr/backend/Models/Order.php` | Tìm kiếm theo mã đơn dùng `OrderCode::parse()` |

Dòng hướng dẫn dưới ô tìm kiếm ở trang quản trị đơn hàng: "Nhập mã đơn (VD: DH000082) để tìm đúng đơn; nhập số để tìm theo mã
đơn hoặc số điện thoại; nhập chữ để tìm theo tên người nhận."

### Giữ nguyên, có chủ ý

- `data-bs-target="#huy-don-…"` trong `order-cancel.php`: đây là id HTML của hộp thoại, không phải mã đơn.
- "Khách hàng #id", "Thông tin khách hàng #id": mã khách hàng.
- "Sản phẩm #id", "Sản phẩm không còn trong hệ thống (#id)": mã sản phẩm.

### Test đã cập nhật

| Test | Thay đổi |
|---|---|
| `tests/admin-order-list.php` | Thêm ca tìm `DH000xxx`, `dhxxx`, `DH xxx`, `dh000xxx`; mã không có / quá lớn không ra đơn; danh sách hiện mã DH, không còn `#id`. Giữ ca `#id` cũ. Câu hướng dẫn mới |
| `tests/checkout-mvc.php` | Trang đặt hàng thành công hiện `DH000xxx`, không còn `#id` |
| `tests/order-cancel.php` | Câu xác nhận hủy, thông báo "Đã hủy đơn hàng DH…", danh sách quản trị |
| `tests/storefront-order-mvc.php` | Tiêu đề chi tiết đơn; đọc mã đơn từ bảng lịch sử theo dạng DH |
| `tests/admin-order-detail.php` | Thông báo "Đã cập nhật đơn hàng DH…" |
| `tests/customer-management.php` | Đọc mã đơn trong lịch sử mua của khách theo dạng DH |

`tests/order-code.php` có 44 kiểm tra:
- `format` / `parse`, gồm các dạng hợp lệ và không hợp lệ;
- 12 file nguồn có dùng `OrderCode`;
- quét toàn bộ `scr/` (PHP, JS) không còn chỗ hiển thị mã đơn dạng `#<id>`;
- id hộp thoại và mã khách hàng không bị đổi nhầm.

Snapshot giao diện được bảo vệ (`tests/fixtures/storefront-ui-protected.json`) ghi lại 9 file đã đổi và file mới `OrderCode.php`.

## 4. Kiểm thử

- PHP lint toàn bộ: 211 file, 0 lỗi.
- Chạy toàn bộ 59 file test với `--isolated`, từng nhóm nhỏ, kiểm tra `mysqladmin -uroot ping` giữa các file.
  - Kết quả: **59/59 đạt (exit 0)**.
  - order-code 44/44.
  - product-management (gồm admin-order-list) 1878/1878.
  - order-cancel 32/32.
  - final-handover 510/510.
  - Không còn database tạm sau khi chạy.
- Grep kiểm tra lại `scr/` và `tests/`: chỉ còn `#` ở id hộp thoại `#huy-don-…`, mã khách hàng và mã sản phẩm. Không còn chỗ nào
  hiển thị mã đơn dạng `#<id>` hoặc số trần.

Lệnh:

```
D:/xampp/php/php.exe tests/order-code.php --isolated
D:/xampp/php/php.exe tests/product-management.php --isolated
D:/xampp/php/php.exe tests/order-cancel.php --isolated
```

## 5. Checklist XAMPP

- [ ] Đăng nhập khách hàng, mở **Đơn hàng của tôi**: cột Mã đơn hiện `DH000xxx`.
- [ ] Bấm vào một đơn: tiêu đề "Đơn hàng DH000xxx", URL vẫn là `order-detail.php?id=xxx`.
- [ ] Đặt một đơn mới: trang **Đặt hàng thành công** hiện "Mã đơn hàng của bạn là: DH000xxx"; nút "Xem đơn hàng" mở đúng đơn.
- [ ] Ở đơn đang chờ xác nhận, bấm **Hủy đơn hàng**: hộp thoại "Bạn chắc chắn muốn hủy đơn DH000xxx?"; sau khi hủy hiện "Đã hủy
      đơn hàng DH000xxx.".
- [ ] Đăng nhập quản trị, mở **Đơn hàng**: cột Mã đơn hiện `DH000xxx`. Tìm `DH000082`, `dh82` và `#82`: đều ra đúng đơn 82. Tìm
      `82`: vẫn ra đơn 82 và các đơn có số điện thoại chứa 82. Tìm tên người nhận vẫn được.
- [ ] Đổi trạng thái một đơn: thông báo "Đã cập nhật đơn hàng DH000xxx.".
- [ ] Mở chi tiết đơn ở trang quản trị: tiêu đề "Đơn hàng DH000xxx"; link "Khách hàng #id" giữ nguyên.
- [ ] **Tổng quan**: bảng đơn mới nhất hiện `DH000xxx`.
- [ ] **Chi tiết khách hàng**: cột Mã đơn hiện `DH000xxx`, bấm vào mở đúng đơn; tiêu đề "Thông tin khách hàng #id" giữ nguyên.
- [ ] Nhấn Ctrl+F5 nếu trình duyệt còn giữ trang cũ.
