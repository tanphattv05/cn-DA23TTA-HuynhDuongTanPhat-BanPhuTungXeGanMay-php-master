# Giai đoạn 50 — Thêm 100 sản phẩm mẫu bằng file SQL

Tạo file SQL thêm và xóa 100 sản phẩm phụ tùng, kèm ảnh và xe tương thích. Không đổi code, Model hay schema.

## Trạng thái: đã import vào DB thật

- Người dùng đã tự import `docs/seed/them-100-san-pham.sql` (bản mô tả trong tài liệu này, ảnh `sp-001.jpg` …
  `sp-100.jpg`) vào `phutung_xemay`, và website chạy tốt.
- Đối chiếu sau khi import (chỉ đọc): `san_pham` có 121 sản phẩm, trong đó 100 sản phẩm dùng ảnh `sp-*.jpg`;
  `xe_tuong_thich` có 267 liên kết. Các số này khớp kết quả chạy thử trên DB tạm.
- Bản "làm lại" (dùng CSV khác, đặt tên ảnh theo tên sản phẩm) **đã hủy**. Giữ nguyên CSV, 2 file SQL và 100 ảnh
  `sp-*.jpg` như hiện tại.
- Các ảnh `sp-*.jpg` đang được DB thật dùng, **không được xóa**.
- Muốn gỡ 100 sản phẩm này thì sao lưu trước, rồi chạy `docs/seed/xoa-100-san-pham.sql`.

## Nguồn dữ liệu

- File `D:\anh-demo\san_pham_demo.csv` không có. Thư mục `D:\anh-demo\` chỉ có 100 ảnh `.jpg`.
- Vì vậy file `docs/seed/san_pham_demo.csv` được soạn từ tên 100 ảnh. File UTF-8 có BOM, các cột là:
  `STT, Danh mục, Tên sản phẩm, Thương hiệu, Giá (đ), Tồn kho, Xe tương thích, Mô tả, Tên file ảnh`.
- **Giá, tồn kho và mô tả là số liệu mẫu, không phải số liệu thật.** Hãy sửa CSV rồi sinh lại SQL nếu cần (xem bên
  dưới).
- Tên sản phẩm được đặt khác tên đã có trong DB, ví dụ "Bugi Denso U22FS-U **cho xe số**" và "Ắc quy GS GTZ5S
  **12V-3.5Ah**". Nhờ vậy cả 100 dòng đều được thêm.
- Dự án chưa có quy ước đánh dấu `[DEMO]`, nên tên sản phẩm giữ nguyên như trong CSV.

## Đối chiếu

| Hạng mục | Kết quả |
|---|---|
| Danh mục (khớp chính xác `danh_muc.name`) | 10 danh mục, mỗi danh mục 10 sản phẩm; không có tên lệch |
| Xe tương thích (khớp `dong_xe.name`, không phân biệt hoa thường) | 181 liên kết cho 81 sản phẩm; 19 sản phẩm dùng chung; không có dòng xe bị bỏ qua |
| Ảnh (`.jpg/.jpeg/.png/.webp` trong `D:\anh-demo\`) | Đủ 100/100, không thiếu ảnh |

## Ảnh

- Đọc bằng PHP GD (bật riêng cho lệnh bằng `-d extension=gd`, không sửa `php.ini`).
- Ảnh được đổi sang JPEG chất lượng 85, cạnh dài tối đa 800px. Ảnh PNG trong suốt được đặt nền trắng.
- Ảnh lưu vào `scr/assets/images/products/` với tên `sp-001.jpg` … `sp-100.jpg` theo STT. Không ghi đè ảnh đã có.
- Cột `san_pham.image` chỉ lưu tên file, giống các sản phẩm hiện có.

## File

| File | Nội dung |
|---|---|
| `docs/seed/san_pham_demo.csv` | Dữ liệu nguồn 100 sản phẩm |
| `docs/seed/them-100-san-pham.sql` | Thêm sản phẩm và liên kết xe |
| `docs/seed/xoa-100-san-pham.sql` | Xóa đúng 100 sản phẩm này và liên kết xe của chúng |
| `scr/assets/images/products/sp-001.jpg` … `sp-100.jpg` | 100 ảnh đã thu nhỏ |

**`them-100-san-pham.sql`:**
- Chạy trong `START TRANSACTION … COMMIT`.
- `category_id` và id dòng xe lấy bằng subquery theo tên; không ghi cứng id.
- Chạy lại không nhân đôi: bỏ qua tên sản phẩm đã có và cặp sản phẩm/dòng xe đã có.
- Liên kết xe chỉ gắn vào sản phẩm khớp cả tên và tên file ảnh, để không gắn nhầm vào sản phẩm cũ trùng tên.

**`xoa-100-san-pham.sql`:**
- Chỉ xóa sản phẩm khớp cả tên và tên file ảnh `sp-xxx.jpg`.
- Sản phẩm đã có trong `chi_tiet_don_hang` (FK `RESTRICT`) được giữ lại. Script liệt kê chúng ở kết quả đầu tiên.
- Yêu thích và đánh giá của các sản phẩm bị xóa tự xóa theo (`ON DELETE CASCADE`).
- File ảnh không bị xóa.

## Kiểm thử trên DB tạm `phutung_test`

Sao chép `phutung_xemay` sang `phutung_test` bằng `mysqldump`.

| Bước | `san_pham` | `xe_tuong_thich` |
|---|---|---|
| Trước khi thêm | 21 | 86 |
| Chạy file thêm lần 1 | 121 (+100) | 267 (+181) |
| Chạy file thêm lần 2 | 121 (không tăng) | 267 (không tăng) |

- Tên, danh mục, giá, tồn kho, ảnh và xe tương thích của các sản phẩm mẫu khớp CSV, tiếng Việt hiển thị đúng.
- **Thử xóa khi có đơn hàng:**
  - trước khi xóa, thêm 1 dòng đơn hàng thử cho "Đèn trợ sáng L4X" và 1 lượt yêu thích cho sản phẩm STT 10;
  - file xóa bỏ qua đúng "Đèn trợ sáng L4X" và xóa 99 sản phẩm;
  - lượt yêu thích bị xóa theo.
- **Gỡ đơn thử rồi chạy lại file xóa:** xóa nốt 1 sản phẩm. DB trở về 21 sản phẩm và 86 liên kết.
- `DROP DATABASE phutung_test`.
- DB thật trước và sau không đổi: `san_pham` 21, `xe_tuong_thich` 86, `chi_tiet_don_hang` 20, `yeu_thich` 6.

## Cách import (sau khi sao lưu)

```
D:/xampp/mysql/bin/mysqldump.exe -uroot phutung_xemay > sao-luu.sql
D:/xampp/mysql/bin/mysql.exe -uroot --default-character-set=utf8mb4 phutung_xemay < docs/seed/them-100-san-pham.sql
```

Hoặc trong phpMyAdmin, chọn `phutung_xemay` rồi dùng **Nhập (Import)** với bảng mã UTF-8. Để gỡ, chạy
`xoa-100-san-pham.sql` theo cách tương tự.

DB thật hiện đã chứa 100 sản phẩm này, nên ảnh `sp-*.jpg` phải đi cùng mã nguồn, nếu không trang sẽ thiếu ảnh. Khi
đóng gói ZIP bàn giao, chỉ bỏ ảnh `sp-*.jpg` nếu DB đi kèm không có 100 sản phẩm này.

## Checklist XAMPP

1. Sao lưu `phutung_xemay`, sau đó import `them-100-san-pham.sql`.
2. Mở **Sản phẩm**: tổng 121 sản phẩm. Mỗi danh mục có thêm 10 sản phẩm, ảnh hiển thị đầy đủ.
3. Lọc theo dòng xe (ví dụ Vision): có thêm các sản phẩm mới tương thích.
4. Import lại lần 2: số sản phẩm không đổi.
5. Muốn gỡ thì chạy `xoa-100-san-pham.sql`.
