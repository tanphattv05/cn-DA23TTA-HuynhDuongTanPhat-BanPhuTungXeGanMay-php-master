# Giai đoạn 44.4 — Bỏ nút "Xem trang bán hàng" trên thanh đầu trang quản trị

Thanh phía trên của trang quản trị nay chỉ còn nút ☰ (ẩn/hiện thanh bên) bên trái và "Xin chào, …" / "Đăng xuất" bên
phải. Nút viền "Xem trang bán hàng" đã bị xóa. Lối sang cửa hàng vẫn còn ở thanh bên: mục **KHÁC → Trang bán hàng**.
Cửa hàng không đổi. DB không bị ghi; schema không đổi.

## Luồng MVC

Chỉ sửa layout quản trị `scr/frontend/includes/admin/header.php`, dùng chung cho mọi trang quản trị qua `View`.
Controller, Model, quyền truy cập không đổi.

## File

| File | Thay đổi |
|---|---|
| `scr/frontend/includes/admin/header.php` | Xóa thẻ `<li>` chứa nút "Xem trang bán hàng". |
| `tests/home-navbar-admin.php` | Check D: trước kiểm tra nút là `admin-btn-secondary`; nay kiểm tra thanh trên không còn nút đó, thanh bên vẫn có "Trang bán hàng". |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng 1 file `scr/frontend/includes/admin/header.php`. |

CSS `admin-buttons.css` không đổi; lớp `admin-btn-secondary` vẫn dùng cho các nút trong trang quản trị.

## Kiểm thử

Không ghi DB thật. Kết quả lấy từ một lượt chạy toàn bộ chung cho 44.4, 44.5, 44.6 (mỗi suite chạy một lần với
`--isolated`). PHP lint 191/191; `node --check` 25/25; `git diff --check` đạt. Mọi suite và chế độ trình duyệt đều đạt;
tổng các suite **3326/3326** (sau 44.3: 3317/3317).

| Suite | Trước (44.3) | Sau |
|---|---|---|
| home-navbar-admin `--isolated` | 50/50 | **50/50** (check D đổi nội dung, cùng số) |
| home-navbar-admin `--isolated --browser` (PHP / Edge) | 51 / 65 | **51 / 67** (+2 của 44.5) |
| final-handover | 560/560 | **568/568** |

Check trình duyệt "nút quản trị đủ tương phản, đủ cỡ" vẫn đạt trên mọi trang quản trị (thanh trên giờ không còn nút).

## Checklist XAMPP

1. Đăng nhập quản trị: thanh trên chỉ có ☰ và "Xin chào, …", "Đăng xuất".
2. Thanh bên, mục KHÁC → "Trang bán hàng" vẫn mở cửa hàng.
3. Bấm ☰: thanh bên vẫn ẩn/hiện.
