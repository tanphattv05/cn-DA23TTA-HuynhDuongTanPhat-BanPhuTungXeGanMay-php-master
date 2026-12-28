# MotoParts – Website thương mại điện tử kinh doanh phụ tùng và linh kiện xe gắn máy

Đồ án **Thực tập đồ án chuyên ngành** – Trường Kỹ thuật và Công nghệ, Khoa Công nghệ Thông tin, Đại học Trà Vinh.

| | |
|---|---|
| **Tên đề tài** | Xây dựng website thương mại điện tử kinh doanh phụ tùng và linh kiện xe gắn máy |
| **Sinh viên thực hiện** | Huỳnh Dương Tấn Phát |
| **MSSV** | 110123038 |
| **Lớp** | DA23TTA |
| **Giảng viên hướng dẫn** | TS. Đoàn Phước Miền |
| **Năm thực hiện** | 2026 |

## Thông tin liên lạc

- **Sinh viên:** Huỳnh Dương Tấn Phát
- **Email:** tanphattv05.com
- **Điện thoại:** 0394 340 411
- **GitHub:** https://github.com/tanphattv05

---

## 1. Giới thiệu

MotoParts là website bán phụ tùng và linh kiện xe gắn máy. Điểm chính của đề tài là **tra cứu phụ tùng theo xe**:
mỗi sản phẩm được gán các dòng xe tương thích, người dùng chỉ cần chọn hãng xe và dòng xe (kèm đời xe) là thấy các
phụ tùng lắp vừa. Website gồm hai phần:

- **Trang bán hàng** cho khách hàng: tra cứu, tìm kiếm, mua hàng, theo dõi đơn hàng, đánh giá, nhắn tin với cửa hàng.
- **Trang quản trị** cho chủ cửa hàng: quản lý sản phẩm, danh mục, hãng xe, dòng xe, đơn hàng, khách hàng,
  tin nhắn và thống kê doanh thu.

Website chạy theo mô hình **Client – Server**; bên trong máy chủ, mã nguồn tổ chức theo mô hình **MVC**.

## 2. Chức năng chính

### Khách hàng

- Đăng ký, đăng nhập, cập nhật hồ sơ, sổ địa chỉ giao hàng.
- Tra cứu phụ tùng theo **hãng xe → dòng xe (kèm đời xe)**, lọc theo loại phụ tùng; tìm kiếm theo tên, thương hiệu.
- Xem chi tiết sản phẩm, danh sách xe tương thích, đánh giá sản phẩm; lưu sản phẩm yêu thích.
- **Giỏ hàng:** tích chọn sản phẩm muốn mua (mặc định chưa chọn), số lượng tự lưu khi thay đổi, tổng tiền chỉ tính
  các sản phẩm đã chọn.
- **Mua ngay:** thanh toán riêng một sản phẩm, không ảnh hưởng giỏ hàng.
- Đặt hàng (thanh toán khi nhận hàng), xem đơn hàng với mã dạng **DH000082**, hủy đơn đang chờ xác nhận.
- Nhắn tin trực tiếp với cửa hàng.

### Quản trị viên

- Trang tổng quan: doanh thu theo ngày/tháng/năm, 10 sản phẩm bán chạy, đơn hàng theo trạng thái, số sản phẩm hết/sắp hết.
- Quản lý danh mục, sản phẩm (ảnh, tồn kho, gán dòng xe tương thích), hãng xe, dòng xe: thêm, sửa, ẩn/hiện.
- Quản lý đơn hàng: tìm theo mã đơn, tên, số điện thoại; lọc theo trạng thái, khoảng ngày; cập nhật trạng thái.
- Quản lý khách hàng và trả lời tin nhắn khách hàng.
- Mã hiển thị thống nhất: **DH** (đơn hàng), **SP** (sản phẩm), **DM** (danh mục), **HX** (hãng xe), **DX** (dòng xe),
  **KH** (khách hàng) + 6 chữ số.

## 3. Công nghệ sử dụng

| Thành phần | Công nghệ |
|---|---|
| Giao diện | HTML5, CSS3, JavaScript, Bootstrap 5.3.3, Bootstrap Icons 1.11.3 (file cục bộ, không cần Internet), Chart.js |
| Máy chủ | PHP 8.2 (PHP thuần, không framework), Apache |
| Cơ sở dữ liệu | MySQL / MariaDB 10.4 (13 bảng, bảng mã utf8mb4) |
| Kiến trúc | Client – Server, MVC |
| Môi trường | XAMPP, phpMyAdmin, Visual Studio Code, Git / GitHub |

**Bảo mật:** truy vấn tham số hóa (prepared statements), mã hóa mật khẩu, chống CSRF, escape dữ liệu khi hiển thị,
kiểm tra quyền phía máy chủ, giao dịch và khóa `FOR UPDATE` khi đặt hàng để tồn kho không bị âm.

## 4. Cấu trúc thư mục

```text
├── scr/                    Mã nguồn website
│   ├── pages/              Trang bán hàng (entrypoint)
│   ├── actions/            Xử lý biểu mẫu POST (entrypoint)
│   ├── admin/              Trang quản trị (entrypoint)
│   ├── backend/            Controllers, Models, Services, Middleware, Core, config
│   ├── frontend/           Views và layout
│   ├── assets/             CSS, JS, Bootstrap, ảnh sản phẩm
│   └── errors/             Trang lỗi 403/404/500
├── database/               database-schema.sql (cấu trúc 13 bảng), phutung_xemay_demo.sql (dữ liệu mẫu)
├── docs/                   Tài liệu kỹ thuật, hướng dẫn cài đặt, lịch sử các giai đoạn
├── tests/                  Bộ kiểm thử tự động
├── tools/                  Script đóng gói bàn giao
├── progress-report/        Báo cáo tiến độ hằng tuần
└── thesis/                 Tài liệu đồ án
    ├── doc/                Báo cáo (.docx)
    ├── pdf/                Báo cáo, poster (.pdf)
    ├── abs/                Poster, slide báo cáo
    └── refs/               Tài liệu tham khảo
```

## 5. Cài đặt và chạy

Yêu cầu: **XAMPP (PHP 8.2, MariaDB 10.4)** trên Windows.

1. Chép thư mục dự án vào `C:\xampp\htdocs\`.
2. Mở XAMPP Control Panel, bấm **Start** cho Apache và MySQL.
3. Vào `http://localhost/phpmyadmin`, tạo database **`phutung_xemay`** (bảng mã `utf8mb4_general_ci`).
4. Import file SQL vào database vừa tạo (chọn một):
   - **có dữ liệu mẫu (khuyên dùng):** `database/phutung_xemay_demo.sql` — 121 sản phẩm, 10 danh mục, 3 hãng, 20 dòng xe,
     đơn hàng, đánh giá và tin nhắn mẫu giống các hình trong báo cáo; thông tin khách hàng là dữ liệu giả;
   - **database trống:** `database/database-schema.sql` (chỉ cấu trúc 13 bảng).
5. Kiểm tra `scr/backend/config/database.php` (chép từ `database.example.php` nếu chưa có):
   `localhost`, `root`, mật khẩu để trống (mặc định XAMPP), database `phutung_xemay`.
6. Truy cập:
   - Cửa hàng: `http://localhost/cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master/`
   - Quản trị: `http://localhost/cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master/scr/admin/`

Hướng dẫn chi tiết, đổi tên thư mục và xử lý lỗi thường gặp: [docs/HUONG-DAN-CAI-DAT.md](docs/HUONG-DAN-CAI-DAT.md).

### Tài khoản demo (dữ liệu mẫu)

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Quản trị viên | admin@gmail.com | 123456 |
| Khách hàng | user@gmail.com | 123456 |

Các tài khoản khách hàng mẫu khác (phat@example.com, khoi@example.com, …) cũng dùng mật khẩu 123456.

Khi cài mới bằng `database-schema.sql` sẽ không có tài khoản nào: đăng ký một tài khoản rồi đổi cột `role` thành
`admin` trong bảng `nguoi_dung` (xem hướng dẫn cài đặt, mục 6).

## 6. Kiểm thử

Bộ kiểm thử nằm trong `tests/`, chạy bằng PHP của XAMPP, mỗi bộ tự tạo database tạm và tự dọn, không ghi vào dữ liệu thật:

```powershell
C:/xampp/php/php.exe tests/product-management.php --isolated
```

Danh sách bộ kiểm thử và kết quả: [docs/TESTING.md](docs/TESTING.md).

## 7. Tài liệu đồ án

- Báo cáo: [thesis/doc/BAO_CAO_2026.docx](thesis/doc/BAO_CAO_2026.docx), bản PDF trong `thesis/pdf/`.
- Poster: `thesis/abs/` và `thesis/pdf/`.
- Báo cáo tiến độ: `progress-report/`.
- Kiến trúc và bảo mật: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), [docs/SECURITY.md](docs/SECURITY.md).

## 8. Hướng phát triển

- Thanh toán trực tuyến (VNPay, MoMo) và kết nối đơn vị vận chuyển.
- Mã giảm giá, gợi ý phụ tùng theo đời xe và năm sản xuất.
- Khôi phục mật khẩu, xác thực hai lớp; nâng cấp nhắn tin theo thời gian thực.
