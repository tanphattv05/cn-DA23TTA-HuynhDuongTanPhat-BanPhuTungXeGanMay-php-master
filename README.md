# Website bán phụ tùng xe gắn máy

## Giới thiệu

Website bán phụ tùng xe gắn máy được xây dựng nhằm hỗ trợ người dùng tìm kiếm, xem thông tin và mua các sản phẩm phụ tùng xe gắn máy trực tuyến.

Hệ thống cho phép khách hàng xem danh sách sản phẩm, xem chi tiết sản phẩm, tìm kiếm, quản lý giỏ hàng và thực hiện đặt hàng. Đồng thời, hệ thống cung cấp khu vực quản trị giúp quản lý sản phẩm, danh mục, khách hàng và đơn hàng.

Dự án được xây dựng theo mô hình **MVC (Model - View - Controller)**, sử dụng PHP để xử lý phía máy chủ và MySQL để lưu trữ dữ liệu.

---

## Công nghệ sử dụng

### Frontend

- HTML5
- CSS3
- JavaScript
- Bootstrap 5.3.3 và Bootstrap Icons 1.11.3 (file local trong `scr/assets/vendor`, storefront chạy không cần internet)

### Backend

- PHP

### Database

- MySQL

### Kiến trúc

- MVC (Model - View - Controller)

### Admin

- AdminLTE
- Bootstrap

### Môi trường phát triển

- XAMPP
- Apache
- MySQL
- phpMyAdmin
- Visual Studio Code
- Git / GitHub

---

## Kiến trúc hệ thống

Dự án sử dụng mô hình **MVC** nhằm phân tách giao diện, xử lý nghiệp vụ và dữ liệu.

```text
MVC
│
├── Model
│   └── Xử lý dữ liệu và tương tác với MySQL
│
├── View
│   └── Hiển thị giao diện cho người dùng
│
└── Controller
    └── Tiếp nhận yêu cầu và xử lý nghiệp vụ
```

---

## Chức năng chính

- Khách hàng: xem/tìm/lọc sản phẩm, **tìm phụ tùng theo xe** qua menu "Sản phẩm → Theo hãng xe → hãng → dòng → loại phụ tùng" (thanh "Đang lọc theo xe" + "Bỏ lọc xe"), xem xe tương
  thích ở trang chi tiết, giỏ hàng, đặt hàng, lịch sử đơn, hồ sơ, sổ địa chỉ, yêu thích, đánh giá,
  **chat trực tiếp với cửa hàng** (nút chat nổi, chỉ khách đã đăng nhập).
- Quản trị: dashboard (doanh thu theo kỳ, top bán chạy, cảnh báo tồn kho), danh mục, sản phẩm
  (gán xe tương thích theo dòng xe), hãng/dòng xe, khách hàng, đơn hàng, **tin nhắn khách hàng** (trả lời chat,
  badge chưa đọc) — xem [giai đoạn 24](docs/MVC-PHASE-24.md).

## Cài đặt database

- Cài mới: tạo database rỗng (utf8mb4_general_ci) rồi import [docs/database-schema.sql](docs/database-schema.sql)
  — 13 bảng (gồm hai bảng chat), chỉ cấu trúc, không dữ liệu.
- Database cũ: sao lưu rồi import một lần các file còn thiếu trong `docs/migrations`
  (thứ tự 18, 19, 21.2, 23, 24, 26). Giai đoạn 26 bỏ đời xe: xem [MVC-PHASE-26](docs/MVC-PHASE-26.md). Chat cần `phase-24-chat.sql`; chưa import thì website vẫn chạy,
  chức năng chat báo chưa khả dụng.
- Chi tiết: [hướng dẫn XAMPP](docs/INSTALLATION-XAMPP.md), [kiến trúc](docs/ARCHITECTURE.md),
  [kiểm thử](docs/TESTING.md).
