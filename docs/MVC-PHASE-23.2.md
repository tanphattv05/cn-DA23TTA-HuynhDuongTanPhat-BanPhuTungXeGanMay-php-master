# Giai đoạn 23.2 — Quản lý hãng, dòng và đời xe

## Chức năng và luồng MVC

- URL `scr/admin/vehicles.php` có ba tab: hãng xe, dòng xe, đời xe; hỗ trợ tìm kiếm, lọc theo cấp cha, phân trang 10 dòng, thêm, sửa và xóa bản ghi chưa có quan hệ phụ thuộc.
- Entrypoint → `Controllers/Admin/VehicleController.php` → `Models/Vehicle.php` → `frontend/Views/admin/vehicles/index.php`.
- POST gửi tới `scr/admin/save-vehicle.php`; controller tái sử dụng bootstrap Admin, CSRF và helper hiện có, sau đó redirect 303 và hiển thị thông báo tiếng Việt.
- Sidebar trong `scr/frontend/includes/admin/header.php` bổ sung mục Hãng / Dòng / Đời xe.

## Validation và bảo vệ dữ liệu

- Tên bắt buộc, tối đa 100 ký tự. Hãng không trùng; dòng không trùng trong cùng hãng; năm không trùng trong cùng dòng, theo collation và UNIQUE hiện có.
- Đời xe là năm nguyên từ 1900 đến năm hiện tại + 1. Hãng/dòng cha phải tồn tại.
- Quyền Admin kiểm tra phía server; ghi dữ liệu chỉ qua POST + CSRF. Truy vấn dùng prepared statements; dữ liệu xuất HTML được escape.
- Transaction và khóa bản ghi bảo vệ thao tác ghi; khóa ngoại RESTRICT ngăn xóa hãng có dòng, dòng có đời hoặc đời đã được liên kết với sản phẩm. Không tự xóa quan hệ phụ thuộc.
- Dùng bốn bảng của giai đoạn 23.1. Không sửa schema, không chạy lại migration, không thay đổi sản phẩm, đơn hàng hoặc khách hàng. Giao diện gán sản phẩm tương thích không thuộc giai đoạn này.

## Kiểm thử

Chạy `D:/xampp/php/php.exe tests/admin-vehicles.php --isolated`: **36/36 kiểm tra đạt** trên database tên ngẫu nhiên và PHP HTTP server riêng. Bộ kiểm tra chỉ sao chép cấu trúc bảng, tạo dữ liệu thử và dọn database thử sau khi hoàn tất; không ghi database thật.

Bao phủ quyền guest/customer/Admin, POST/CSRF, CRUD, tên trùng theo phạm vi, năm không hợp lệ, cha không tồn tại, khóa ngoại, tìm kiếm/escape, phân trang và lọc cấp cha. Không chạy toàn bộ regression hoặc kiểm thử trình duyệt trực quan.

## Checklist XAMPP

1. Đăng nhập Admin, mở `/cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master/scr/admin/vehicles.php`.
2. Kiểm tra ba tab, sidebar active, bố cục mobile, tìm kiếm, lọc và phân trang.
3. Trên môi trường thử, thêm hãng → dòng → đời; sửa và thử tên/năm trùng hoặc không hợp lệ.
4. Thử xóa bản ghi có quan hệ phụ thuộc: phải báo lỗi; bản ghi không có phụ thuộc được xóa.
5. Guest phải chuyển tới đăng nhập, customer không được truy cập trang hoặc endpoint ghi.

Các file mới: hai entrypoint, controller, model, view nêu trên, `tests/admin-vehicles.php` và tài liệu này. File hiện có được sửa: sidebar Admin.
