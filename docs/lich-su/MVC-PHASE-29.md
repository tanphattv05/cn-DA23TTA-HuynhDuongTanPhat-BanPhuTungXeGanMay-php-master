# Giai đoạn 29 — Bỏ hãng xe SYM (còn Honda, Yamaha, Suzuki)

Chỉ đổi dữ liệu trên DB thật `phutung_xemay`, không đổi schema, code, URL hay test. Script bảo trì:
`remove-brand-sym.sql`.

## Phần A — kiểm tra (chỉ SELECT)

- Hãng SYM: id 4. Dòng xe: Attila (14), Elegant (15), Shark (27), Galaxy (28), tổng 14 liên kết sản phẩm–dòng.
- Không sản phẩm nào chỉ gán SYM. Sản phẩm 1–4 (Lốp Michelin City Extra, Nhớt Castrol Power1, Bình ắc quy
  GS, Bugi NGK) gán cả Honda, Yamaha, Suzuki và SYM, nên vẫn còn xe tương thích sau khi xóa.
- `information_schema`: chỉ `vehicle_models.brand_id` và `product_vehicle_compatibility.vehicle_model_id`
  tham chiếu bảng xe, đều RESTRICT. Đơn hàng, chi tiết đơn, yêu thích, đánh giá, chat không tham chiếu.
- Grep `scr/`, `tests/`, tài liệu: không chỗ nào ghi cứng SYM hay id 4. Test xe tự tạo dữ liệu trong DB
  tạm nên không cần sửa. "4 hãng" trong các baseline cũ của TESTING.md và `keep-4-brands.sql` là lịch
  sử, giữ nguyên.
- Script chạy thử 2 lần trên bản sao tạm (DB ngẫu nhiên, đã xóa): lần 1 xóa 14/4/1, lần 2 xóa 0, không lỗi.

## Script

- Một transaction; tìm hãng theo tên `'SYM'` (không phân biệt hoa thường), chỉ xóa khi có đúng 1 bản ghi.
- Xóa theo thứ tự liên kết → dòng xe → hãng; không xóa sản phẩm, đơn hàng, đánh giá.
- SELECT đối chiếu trước/sau, đếm dòng/liên kết mồ côi, liệt kê sản phẩm sẽ mất hết xe (nếu có).
- Chạy lại lần hai không lỗi, xóa 0 dòng.

## Phần B — thực hiện

1. Sao lưu `mysqldump --single-transaction --routines --events --result-file=D:\backup\phutung_xemay-truoc-xoa-sym.sql`:
   29 166 byte, 13 CREATE TABLE, kết thúc "Dump completed". Số dòng trong dump khớp DB: 21 sản phẩm,
   97 liên kết, 23 dòng xe, 14 đơn, 4 người dùng.
2. Chạy script bằng `mysql.exe` trên `phutung_xemay`: xóa 14 liên kết, 4 dòng, 1 hãng.

| | Trước | Sau |
|---|---|---|
| Hãng | 4 | **3** (Honda 11 dòng, Yamaha 6, Suzuki 2) |
| Dòng xe | 23 | **19** |
| Liên kết sản phẩm–dòng | 97 | **83** |
| Sản phẩm | 21 | 21 |
| Sản phẩm có xe tương thích | 12 | 12 |
| Dòng / liên kết mồ côi | 0 / 0 | 0 / 0 |
| Đơn hàng / đánh giá | 14 / 5 | 14 / 5 |

Khôi phục nếu cần: `mysql.exe -uroot phutung_xemay < D:\backup\phutung_xemay-truoc-xoa-sym.sql`.

## Kiểm tra trên site thật (chỉ GET)

- Menu Sản phẩm → Theo hãng xe: chỉ còn Honda (12 sản phẩm), Yamaha (9), Suzuki (4); trang không còn chữ SYM.
- Chi tiết sản phẩm id 1–4: HTTP 200, xe tương thích chỉ còn Honda, Yamaha, Suzuki.
- `products.php?vehicle_brand=4` và `?vehicle_brand=4&vehicle_model=28`: HTTP 200, báo
  "Vui lòng kiểm tra bộ lọc: Hãng xe không tồn tại.", 0 kết quả, không lỗi 500.

## Kiểm thử

Bảng số liệu ở [TESTING](../TESTING.md) (baseline sau giai đoạn 29).

Mỗi lệnh chạy một lần, đều đạt ngay lượt đầu:
- PHP lint 171/171; `node --check` 10 file; `git diff --check` đạt.
- Tổng các suite `--isolated`: **2619/2619** (harness 1748, final-handover 409; các suite khác như giai đoạn 28).
- final-handover 405 → 409: chỉ thêm 4 kiểm tra link của tài liệu giai đoạn này.
- 4 chế độ trình duyệt: navbar 390/390, favorites 408/408, bộ chọn xe 52/52, chat 27/27.

## Checklist XAMPP

- Đã sao lưu trước khi chạy; file sao lưu nằm ngoài repository, không đưa vào ZIP.
- Không cần import migration; schema không đổi.
- Mở trang sản phẩm, menu "Theo hãng xe" còn 3 hãng.
