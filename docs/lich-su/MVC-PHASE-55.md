# Giai đoạn 55 — Khách hàng tự hủy đơn khi đơn còn "Chờ xác nhận"

Khách hàng tự hủy được đơn của mình khi đơn còn trạng thái `pending` (Chờ xác nhận). Tồn kho được cộng lại. Admin hủy
đơn và khách hủy đơn dùng chung **một hàm hủy + hoàn kho**.

## Giao diện

| Trạng thái đơn | Trang chi tiết đơn / "Đơn hàng của tôi" |
|---|---|
| `pending` | Nút **"Hủy đơn hàng"** (`btn-outline-danger`, đỏ viền) |
| `confirmed`, `shipping` | Không có nút. Có dòng nhỏ "Đơn đã được cửa hàng xác nhận, vui lòng nhắn tin với cửa hàng nếu cần hủy." |
| `completed`, `cancelled` | Không có nút, không có dòng ghi chú |

**Hộp xác nhận:**
- Bấm nút mở **modal Bootstrap** (bundle local), không dùng `confirm()` / `alert()` của trình duyệt.
- Modal có tiêu đề "Hủy đơn hàng", câu "Bạn chắc chắn muốn hủy đơn #27?", nút "Không hủy" và nút đỏ "Hủy đơn hàng".
- Nút "Hủy đơn hàng" trong modal nằm trong **form POST** tới `actions/cancel_order.php`, có `csrf_token` và `order_id`.
  Không có link GET.
- Ở danh sách, các modal đặt sau bảng, không nằm trong ô bảng.

**Sau khi hủy:**
- Website chuyển về trang chi tiết đơn (303), hiện thông báo "Đã hủy đơn hàng #27." một lần.
- Badge đổi thành "Đã hủy" (đỏ) và nút biến mất.
- Trang quản trị Đơn hàng và biểu đồ "Đơn hàng theo trạng thái" đọc từ DB, nên tự thấy đơn đã hủy, không cần sửa.

## Xử lý (MVC, một transaction)

1. **`OrderController::cancel()` (storefront):**
   - Chỉ nhận POST (405 nếu khác). Đã đăng nhập là khách hàng (`requireCustomer`); khách chưa đăng nhập về trang đăng nhập,
     admin bị 403.
   - Kiểm tra CSRF (`CartCsrf`, token dùng chung của cửa hàng) và `order_id` là số nguyên hợp lệ.
2. **`OrderCancelService::cancelByCustomer($orderId, $userId)`:**
   - `BEGIN`.
   - `Order::lock()`: `SELECT id, user_id, status FROM don_hang WHERE id = ? FOR UPDATE`.
   - Đơn không tồn tại, hoặc `user_id` khác người đang đăng nhập: báo "Không tìm thấy đơn hàng." (không lộ là đơn có tồn
     tại).
   - Đơn đã hủy: "Đơn hàng #… đã được hủy trước đó."
   - `OrderStatus::customerCanCancel()` sai (admin vừa xác nhận, đang giao, đã hoàn thành): "Đơn đã được xác nhận, không
     thể hủy."
   - Gọi `Order::cancelLocked()`, rồi `COMMIT`. Có lỗi thì `ROLLBACK`, khách thấy câu chung "Không thể hủy đơn hàng lúc
     này…", không lộ chi tiết lỗi.
3. **`Order::cancelLocked($id)`, hàm hủy dùng chung:**
   - `SELECT p.id … FROM san_pham p JOIN chi_tiet_don_hang … ORDER BY p.id FOR UPDATE` để khóa các dòng sản phẩm.
   - `restoreStock()`: `UPDATE san_pham SET stock = stock + quantity` cho từng dòng chi tiết đơn.
   - `UPDATE don_hang SET status = 'cancelled'`.

## Luật chuyển trạng thái dùng chung

- Bảng chuyển trạng thái chuyển từ `Support/Admin/order-status.php` sang **`Core\OrderStatus::transitions()`**.
- `order_transitions()` của Admin giờ trả về đúng bảng này, nên luật cũ giữ nguyên:

  | Từ | Sang |
  |---|---|
  | `pending` | `confirmed`, `cancelled` |
  | `confirmed` | `shipping`, `cancelled` |
  | `shipping` | `completed` |
  | `completed`, `cancelled` | không sang trạng thái nào |

- Khách chỉ được `pending → cancelled` (`OrderStatus::customerCanCancel()`). Hàm này cũng kiểm tra bảng còn cho phép
  `pending → cancelled`.

## Luồng Admin hủy đơn

- **Đã kiểm tra:** trước giai đoạn này, Admin hủy đơn (`pending`/`confirmed` → `cancelled`) **đã** cộng lại tồn kho
  (`restoreStock`) trong transaction có `FOR UPDATE`.
- **Đã sửa cho thống nhất:** Admin hủy đơn giờ gọi cùng `Order::cancelLocked()`, có thêm khóa dòng sản phẩm. Các trạng
  thái khác vẫn `updateStatus()` như cũ.
- **Không cộng kho 2 lần:** đơn đã hủy không còn đường chuyển trạng thái nào. Admin hủy lại bị từ chối ("Không được chuyển
  đơn hàng sang trạng thái này."); khách hủy lại cũng bị chặn. Tồn kho không đổi.

## File tạo / sửa

| File | Thay đổi |
|---|---|
| `scr/backend/Core/OrderStatus.php` | `transitions()` (chuyển từ Admin), `customerCanCancel()` |
| `scr/backend/Support/Admin/order-status.php` | `order_transitions()` trả về `OrderStatus::transitions()` |
| `scr/backend/Models/Order.php` | `lock()` trả thêm `user_id`; **`cancelLocked()`**, hàm hủy + hoàn kho dùng chung |
| `scr/backend/Controllers/Admin/OrderController.php` | Hủy đơn gọi `cancelLocked()` |
| `scr/backend/Services/OrderCancelService.php` | **Mới**: khách hủy đơn trong một transaction |
| `scr/backend/Controllers/Storefront/OrderController.php` | `cancel()` (POST + CSRF); token và thông báo cho view |
| `scr/actions/cancel_order.php` | **Mới**: entrypoint mỏng (168 byte) |
| `scr/frontend/includes/storefront/order-cancel.php` | **Mới**: partial dùng chung gồm nút / ghi chú, modal + form POST, thông báo |
| `scr/frontend/Views/storefront/orders/detail.php`, `orders/index.php` | Gắn partial |
| `tests/order-cancel.php` | **Test mới** |
| `tests/order-product-links.php`, `tests/customer-purchase-access.php` | Chỉ đổi tên bảng trong SQL sang tên của giai đoạn 51, để chạy hồi quy |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại: khác đúng 5 file sửa và 2 file mới ở `backend` / `actions` |
| `docs/TESTING.md`, `docs/lich-su/README.md` | Tài liệu |

Không đổi schema, không SQL trong view, không CDN.

## Kiểm thử

- `php -l` 13 file đã sửa: không lỗi.
- **`D:/xampp/php/php.exe tests/order-cancel.php --isolated`: 32/32 đạt.**
  - Test chạy trên DB tạm **`phutung_test`**: `mysqldump phutung_xemay` → import vào `phutung_test`, có cùng số sản phẩm
    với DB thật.
  - Fixture (2 khách, 1 admin, 2 sản phẩm, 7 đơn đủ trạng thái) chỉ tạo trong `phutung_test`.
  - Cuối test `DROP DATABASE phutung_test`. Nếu `phutung_test` đã có sẵn thì test dừng, không xóa.

| Nhóm | Kiểm tra |
|---|---|
| Giao diện | Đơn `pending` có nút đỏ viền mở modal; modal có câu xác nhận và form POST + CSRF; không có `confirm()` / link GET |
| | `confirmed` / `shipping` có dòng ghi chú, không có nút; `completed` không có gì |
| | Danh sách: 2 nút + 2 modal + 2 ghi chú |
| Chặn | GET → 405; thiếu CSRF / sai CSRF → chặn kèm thông báo |
| | Đơn của khách khác → "Không tìm thấy đơn hàng."; `confirmed` / `shipping` / `completed` → "Đơn đã được xác nhận, không thể hủy." |
| | Mã đơn không tồn tại → về danh sách; khách chưa đăng nhập → trang đăng nhập; admin dùng chức năng của khách → 403 |
| Hủy thành công | 303 về trang chi tiết; status `cancelled`; tồn kho +2 và +3 đúng từng dòng |
| | Thông báo "Đã hủy đơn hàng #…" hiện một lần; badge "Đã hủy"; hết nút |
| | Hủy lại → chặn, tồn kho không cộng thêm |
| ROLLBACK | Trigger làm lỗi `UPDATE don_hang` sau khi đã cộng kho → status vẫn `pending`, tồn kho không đổi, câu báo lỗi an toàn |
| Admin | Hủy đơn `confirmed` → +2; hủy lại → bị từ chối, không cộng thêm; hủy đơn `pending` → +4 |
| | Danh sách đơn lọc "Đã hủy" có đơn khách vừa hủy; biểu đồ "Đơn hàng theo trạng thái": "Đã hủy" 0 → 3 |
| DB thật | Số đơn, tổng tồn kho, số dòng chi tiết trước và sau test bằng nhau |

**Test hồi quy:**

| Test | Kết quả |
|---|---|
| `product-management.php --isolated` (toàn bộ harness, gồm đơn hàng Admin, đơn của khách, tổng quan, kiến trúc, storefront-ui…) | 1863/1863 |
| `admin-dashboard-charts.php --isolated` | 31/31 |
| `vietnamese-ui.php --isolated` | 56/56 |
| `favicon.php --isolated` | 38/38 |
| `admin-return-state.php --isolated` | 39/39 |
| `order-product-links.php --isolated` | 13/13 |
| `customer-purchase-access.php --isolated` | 52/52 |

Sau khi chạy: không còn `phutung_test` hay `motoparts_test_*`. DB thật không bị ghi.

## Checklist XAMPP

1. Đăng nhập khách hàng, đặt một đơn mới. Vào **Đơn hàng của tôi**: đơn "Chờ xác nhận" có nút đỏ viền "Hủy đơn hàng".
2. Bấm nút: hiện hộp "Bạn chắc chắn muốn hủy đơn #…?". Bấm "Không hủy" thì không có gì thay đổi.
3. Bấm lại rồi chọn "Hủy đơn hàng":
   - về trang chi tiết đơn, thấy "Đã hủy đơn hàng #…", badge "Đã hủy";
   - vào trang quản trị **Sản phẩm** thấy tồn kho đã cộng lại.
4. Admin xác nhận một đơn khác. Trang của khách: đơn đó không còn nút, có dòng "Đơn đã được cửa hàng xác nhận…".
5. Admin hủy một đơn "Đã xác nhận": tồn kho cộng lại một lần. Trên trang Tổng quan, biểu đồ trạng thái tăng ô "Đã hủy".
6. Thử trên điện thoại (DevTools 390px): nút và modal hiển thị gọn, bấm được.
