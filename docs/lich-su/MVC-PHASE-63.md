# Giai đoạn 63 — Bỏ bảng "Sản phẩm cần nhập thêm" ở trang tổng quan quản trị

Trang tổng quan Admin (`scr/admin/index.php`) không còn card "Sản phẩm cần nhập thêm (tối đa 10)": bỏ cả dòng
"Không có sản phẩm hết hàng hoặc sắp hết." và bảng Sản phẩm / Tồn kho / Sửa sản phẩm.

Vẫn giữ hai ô số liệu tồn kho:

- **Sản phẩm hết hàng**: `stock = 0` (`out_of_stock_count`).
- **Sản phẩm sắp hết (1–N)**: `stock BETWEEN 1 AND N`, với N = `Product::LOW_STOCK_LIMIT` (`low_stock_count`).

Muốn xem sản phẩm cần nhập, Admin vào trang Quản lý sản phẩm: danh sách vẫn có badge Hết hàng / Sắp hết / Còn hàng.

## 1. Luồng MVC

`admin/index.php` → `DashboardController::index()` → `Dashboard::statistics()`, `latestOrders()`, `revenueReport()`,
`bestSelling()`, `statusCounts()` → view `admin/dashboard/index`. Không còn truy vấn danh sách sản phẩm cần nhập.

## 2. File sửa

| File | Thay đổi |
|---|---|
| `scr/frontend/Views/admin/dashboard/index.php` | Xóa nguyên card "Sản phẩm cần nhập thêm (tối đa 10)"; giữ hai ô hết hàng / sắp hết |
| `scr/backend/Controllers/Admin/DashboardController.php` | Bỏ biến `$restockProducts`, lời gọi `restockProducts()` và khỏi `compact()` |
| `scr/backend/Models/Dashboard.php` | Xóa hàm `restockProducts()` (grep toàn bộ `scr/`: không còn nơi nào dùng). Giữ `out_of_stock_count`, `low_stock_count` và `Product::LOW_STOCK_LIMIT` |
| `tests/admin-low-stock.php` | Bỏ các kiểm tra `restockProducts()`; giữ kiểm tra hai con số đếm; kiểm tra model không còn hàm, view/controller không còn bảng |
| `tests/dashboard-mvc.php` | Trang tổng quan render thật không còn chữ "Sản phẩm cần nhập thêm", vẫn có hai ô đếm |
| `tests/fixtures/storefront-ui-protected.json` | Cập nhật mã băm của các file backend đã sửa |

## 3. Kiểm thử

- `php -l` toàn bộ file PHP.
- `tests/admin-low-stock.php --isolated`: đếm hết hàng = 3, sắp hết = 8 với dữ liệu mẫu; không còn `restockProducts`.
- `tests/product-management.php --isolated` (gồm `dashboard-mvc.php`): trang tổng quan không còn bảng, vẫn có hai ô đếm.
- `tests/admin-dashboard-charts.php`, `tests/record-code.php`, `tests/order-code.php`, `tests/admin-migration.php` `--isolated`.

## 4. Checklist XAMPP

1. Đăng nhập Admin, mở **Tổng quan** (`/scr/admin/index.php`), nhấn Ctrl+F5.
2. Thấy hai ô "Sản phẩm hết hàng" và "Sản phẩm sắp hết (1–5)" với số đúng.
3. Không còn card "Sản phẩm cần nhập thêm (tối đa 10)"; ngay dưới hai ô là "10 đơn hàng gần nhất".
4. Báo cáo doanh thu, sản phẩm bán chạy và các biểu đồ vẫn hiển thị như trước.
