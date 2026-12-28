# Giai đoạn 44.5 — Nút "Lọc", "Xóa bộ lọc" ở trang Quản lý đơn hàng bị lệch xuống

Ở bộ lọc của trang quản trị "Quản lý đơn hàng", hai nút "Lọc" và "Xóa bộ lọc" nằm thấp hơn hàng ô nhập.

**Nguyên nhân:**

- Cột nút có `align-self-end`, nên bám vào đáy của hàng.
- Dòng gợi ý dài dưới ô tìm kiếm ("Nhập #mã để tìm đúng mã đơn; …") làm hàng cao thêm, nên hai nút bị đẩy xuống ngang
  dòng gợi ý.

**Sửa:**

- Bỏ `align-self-end`. Trên cột nút có một nhãn ẩn (`form-label invisible`, `aria-hidden="true"`) cao bằng nhãn
  "Trạng thái", "Từ ngày"…, nên hai nút thẳng hàng với các ô nhập.
- Nhãn ẩn chỉ hiện ở màn hình rộng (`d-none d-lg-block`). Ở màn hình hẹp, hai nút vẫn xuống dòng riêng như cũ.

Màu, cỡ nút, nội dung bộ lọc và cách lọc không đổi. Chỉ trang Đơn hàng có bố cục này. DB không bị ghi.

## File

| File | Thay đổi |
|---|---|
| `scr/frontend/Views/admin/orders/index.php` | Cột nút: bỏ `align-self-end`, thêm nhãn ẩn, bọc 2 nút trong `d-flex gap-2`. |
| `tests/home-navbar-admin-browser.mjs` | Thêm check (chế độ tối và sáng, 1440): "Lọc", "Xóa bộ lọc" cùng `top` với ô tìm kiếm và "Trạng thái", nằm trên dòng gợi ý. |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng 1 file `scr/frontend/Views/admin/orders/index.php`. |

## Kiểm thử

Không ghi DB thật. Kết quả lấy từ một lượt chạy toàn bộ chung cho 44.4, 44.5, 44.6 (mỗi suite chạy một lần với
`--isolated`). PHP lint 191/191; `node --check` 25/25; `git diff --check` đạt. Mọi suite và chế độ trình duyệt đều đạt;
tổng các suite **3326/3326** (sau 44.3: 3317/3317).

| Suite | Trước (44.3) | Sau |
|---|---|---|
| home-navbar-admin `--isolated --browser` (PHP / Edge) | 51 / 65 | **51 / 67** |

Check mới đo được: ô tìm kiếm, "Trạng thái", "Lọc", "Xóa bộ lọc" cùng `top` 171px; dòng gợi ý bắt đầu ở 213px.

**Test chập chờn sửa kèm** (`tests/header-scroll-browser.mjs`, giai đoạn 44):

- Lượt chạy đầu hỏng ở check "link bỏ qua: nội dung bắt đầu dưới header" (nội dung 92px, đáy header 94px).
- Chạy riêng 4 lần thì hỏng 2.
- Nguyên nhân: trang cuộn mượt (`scroll-behavior:smooth` của Bootstrap), test chờ cố định 500ms. Máy chậm thì trang
  còn cách đích 2–3px.
- Sửa: đợi đến khi `scrollY` đứng yên 3 khung hình (tối đa 3 giây) rồi mới đo. Điều kiện kiểm tra giữ nguyên.
- Sau khi sửa: 6/6 lần chạy riêng đạt; lượt chạy toàn bộ đạt 12 / 35. Code trang không đổi.

## Ảnh chụp

| Trước | Sau |
|---|---|
| *(ảnh minh họa `445-truoc-bo-loc-don-hang.png` đã xóa)* | *(ảnh minh họa `445-sau-bo-loc-don-hang.png` đã xóa)* |

Ảnh "sau": `MOTOPARTS_P38_SHOTS=<thư mục> php tests/home-navbar-admin.php --isolated --browser`
(`quan-tri-don-hang-sau.png`, chế độ tối, 1440).

## Checklist XAMPP

1. Quản trị → Đơn hàng: "Lọc" và "Xóa bộ lọc" thẳng hàng với các ô nhập.
2. Thu hẹp cửa sổ: hai nút xuống dòng riêng, không đè lên ô nhập.
3. Lọc và Xóa bộ lọc vẫn hoạt động như cũ.
