# Giai đoạn 22.3 — Doanh thu theo thời gian

Dashboard `scr/admin/index.php` có GET from/to/period (day, month, year), mặc định từ đầu tháng đến hôm nay. Ngày được kiểm tra đúng lịch, từ ngày không vượt đến ngày; lỗi báo riêng, không làm mất tổng quan/tồn kho.

Chỉ tính đơn **hiện có trạng thái completed**, SUM orders.total và COUNT trong SQL, nhóm theo **orders.created_at (ngày đặt hàng)**, không phải ngày hoàn thành. Schema chưa lưu ngày hoàn thành; doanh thu lịch sử theo ngày đặt có thể thay đổi khi trạng thái đơn thay đổi. Dùng múi giờ kết nối MySQL hiện có, không đổi cấu hình. Ngày cuối bao gồm 23:59:59 theo độ chính xác TIMESTAMP hiện tại.

Ngày lọc dùng prepared statements; định dạng nhóm lấy từ allowlist. Không tải từng đơn vào PHP. Tổng và tiền theo kỳ giữ chuỗi DECIMAL, chỉ dùng float cho tỷ lệ thanh biểu đồ HTML progress. Kỳ không có đơn không tạo dòng giả; khoảng rỗng hiển thị 0 và thông báo. Đơn completed tổng 0 vẫn được đếm.

Sửa Dashboard Model/Controller/View; thêm tests/admin-revenue.php và tài liệu này. Không thay schema, đơn hàng, quyền Admin, trừ/hoàn kho hoặc cảnh báo tồn kho.

Kiểm thử riêng: `D:/xampp/php/php.exe tests/admin-revenue.php --isolated`; database tên ngẫu nhiên, schema sao chép, dữ liệu giả và tự dọn sau chạy. Kiểm tra ngày/tháng/năm, SUM/COUNT, hai biên ngày, pending/cancelled, khoảng rỗng, doanh thu 0 và validation. Không chạy toàn bộ regression/browser.

Mở Admin → Tổng quan, chọn khoảng ngày và kỳ; kiểm tra thông báo lỗi và bảng/biểu đồ. Kiểm tra trực quan trình duyệt chưa chạy.
