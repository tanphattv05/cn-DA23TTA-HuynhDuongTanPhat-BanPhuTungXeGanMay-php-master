# Giai đoạn 44.6 — Bỏ cột "Điện thoại" ở trang Quản lý khách hàng

Bảng danh sách ở trang quản trị "Quản lý khách hàng" không còn cột "Điện thoại". Từ giai đoạn 44.3, tài khoản mới đăng
ký không có số điện thoại, nên cột này phần lớn chỉ còn "—". Bảng nay gồm: Mã, Họ tên, Email, Ngày đăng ký, Tổng số
đơn, Tổng tiền hoàn thành, Thao tác. DB không bị ghi; schema không đổi.

**Giữ nguyên:**

- Ô tìm kiếm "Họ tên, email hoặc điện thoại": vẫn tìm được theo số điện thoại.
- Trang "Xem chi tiết" của khách hàng: vẫn hiện số điện thoại (hoặc "—").
- Controller và Model không đổi. Model vẫn trả `phone` cho tìm kiếm và trang chi tiết; view danh sách chỉ không in ra.

## File

| File | Thay đổi |
|---|---|
| `scr/frontend/Views/admin/customers/index.php` | Xóa `<th>Điện thoại</th>` và ô số điện thoại; dòng "Không tìm thấy khách hàng." đổi `colspan` 8 → 7. |
| `tests/customer-management.php` | Đổi chỉ số cột (ngày đăng ký, tổng số đơn, tổng tiền lùi 1 cột). Thêm 1 check: đúng 7 tiêu đề cột, mỗi hàng 7 ô, không có số điện thoại trong bảng. Check "Phone search" giữ nguyên. |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng 1 file `scr/frontend/Views/admin/customers/index.php`. |

## Kiểm thử

Không ghi DB thật. Kết quả lấy từ một lượt chạy toàn bộ chung cho 44.4, 44.5, 44.6 (mỗi suite chạy một lần với
`--isolated`). PHP lint 191/191; `node --check` 25/25; `git diff --check` đạt. Mọi suite và chế độ trình duyệt đều đạt;
tổng các suite **3326/3326** (sau 44.3: 3317/3317).

| Suite | Trước (44.3) | Sau |
|---|---|---|
| architecture-finalization (gồm customer-management) | 1855/1855 | **1856/1856** |
| home-navbar-admin `--isolated --browser` (trang Khách hàng trong check nút quản trị) | 51 / 65 | **51 / 67** |
| `--navbar-browser` / `--favorites-browser` | 1857 / 450, 1857 / 468 | **1858 / 450, 1858 / 468** |

## Checklist XAMPP

1. Quản trị → Khách hàng: bảng không còn cột "Điện thoại".
2. Gõ một số điện thoại vào ô tìm kiếm: vẫn ra đúng khách hàng.
3. "Xem chi tiết": vẫn thấy dòng "Điện thoại".
