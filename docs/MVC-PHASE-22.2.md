# Giai đoạn 22.2 — Cảnh báo tồn kho Admin

Dashboard có số sản phẩm hết hàng (stock = 0), sắp hết (1–5) và tối đa 10 sản phẩm cần nhập thêm. Sắp theo stock tăng dần, cùng tồn kho thì ID tăng dần; liên kết đến product-form.php?id=ID hiện có. Danh sách sản phẩm hiển thị badge Hết hàng/Sắp hết/Còn hàng. Stock NULL hoặc âm dùng nhãn Chưa xác định, không cộng vào hai chỉ số.

Ngưỡng dùng chung: `Product::LOW_STOCK_LIMIT`. Dashboard Model truy vấn dữ liệu; DashboardController truyền danh sách sang View, giữ nguyên middleware Admin. View escape tên và ép ID/số tồn sang integer. Không ghi database, sửa schema, trừ/hoàn kho hoặc công thức doanh thu.

File sửa: Models/Product.php, Models/Dashboard.php, Controllers/Admin/DashboardController.php, Views/admin/dashboard/index.php, Views/admin/products/index.php. Thêm tests/admin-low-stock.php và tài liệu này.

Kiểm thử riêng: `D:/xampp/php/php.exe tests/admin-low-stock.php --isolated`. Tạo database ngẫu nhiên, sao chép schema, thêm dữ liệu thử rồi xóa chính database tạm. Bao phủ bảng rỗng, 0/1/5/6, tổng số, giới hạn 10, thứ tự và badge. Không chạy regression/browser toàn bộ.

Kiểm tra thủ công: mở scr/admin/index.php và scr/admin/products.php; đối chiếu số tồn, badge và liên kết Sửa sản phẩm. Kiểm tra trực quan chưa chạy trong lượt này.
