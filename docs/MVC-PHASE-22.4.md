# Giai đoạn 22.4 — Top sản phẩm bán chạy

Dashboard Admin có Top 10 gồm hạng, tên, số lượng đã bán, doanh thu VNĐ không có phần thập phân. Dùng chung form ngày/tháng/năm hiện có: Top tổng hợp cả khoảng from/to, còn period điều khiển cách nhóm bảng doanh thu. Không chia Top thành nhiều bảng theo kỳ.

SQL chỉ lấy orders.status = completed, lọc theo orders.created_at từ 00:00:00 đến 23:59:59 ngày cuối. Đây là ngày đặt, không phải ngày hoàn thành. GROUP BY product_id, SUM(quantity), SUM(quantity * order_details.price); không dùng giá hiện tại. Sắp số lượng giảm dần, doanh thu giảm dần, ID tăng dần khi vẫn hòa; LIMIT 10. Tên lấy từ products bằng LEFT JOIN, có nhãn dự phòng khi mất bản ghi. Không tải toàn bộ đơn vào PHP.

Prepared statements cho ngày lọc, tái sử dụng validation và quyền Admin; tên được escape. Khoảng trống có thông báo tiếng Việt. Không sửa schema/dữ liệu thật, tồn kho, đơn hàng hoặc công thức doanh thu tổng.

Sửa Dashboard Model/Controller/View. Thêm tests/admin-best-selling.php và tài liệu này.
Chạy riêng `D:/xampp/php/php.exe tests/admin-best-selling.php --isolated`: database ngẫu nhiên, schema sao chép, dữ liệu giả rồi tự dọn. Kiểm tra số lượng/doanh thu, hòa hạng, giới hạn 10, pending/cancelled, biên ngày, giá lịch sử và ba chế độ bộ lọc.

Mở scr/admin/index.php, chọn khoảng ngày và xem Top 10. Chưa kiểm tra trực quan bằng trình duyệt; không chạy regression toàn bộ.

Xác minh 2026-10-30: PHP lint 4/4 đạt; git diff --check đạt. Kiểm thử database chưa thực thi vì MySQL từ chối kết nối; chưa có kết quả PASS. Bật MySQL trong XAMPP rồi chạy lệnh kiểm thử trên để hoàn tất xác minh.
