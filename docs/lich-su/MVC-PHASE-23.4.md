# Giai đoạn 23.4 — Bộ chọn hãng → dòng → đời xe

## Chức năng và luồng MVC

- Trang sản phẩm (`scr/pages/products.php`) có khối **Tìm phụ tùng theo xe** với ba ô chọn
  phụ thuộc nhau: chọn hãng mới mở danh sách dòng, chọn dòng mới mở danh sách đời.
- Nút **Tìm phụ tùng** chỉ bật khi đủ ba cấp; bấm sẽ chuyển tới
  `products.php?vehicle_brand=…&vehicle_model=…&vehicle_year=…` (bỏ tham số `page`, giữ các bộ
  lọc khác). Nút **Xóa lựa chọn** bỏ ba tham số xe, giữ các bộ lọc khác.
- Dữ liệu ô chọn lấy từ endpoint JSON `scr/pages/vehicle-options.php` →
  `Controllers/Storefront/VehicleSelectorController` → `StorefrontProduct::vehicleChoices`.
- JavaScript `scr/assets/js/vehicle-selector.js` khôi phục lựa chọn từ URL khi tải trang và bỏ
  phản hồi cũ nếu người dùng đổi lựa chọn nhanh (số thứ tự yêu cầu).

## Endpoint và bảo vệ

- Chỉ nhận GET (405 kèm `Allow: GET`); `Cache-Control: no-store`; JSON UTF-8.
- Mỗi ID phải là chuỗi số nguyên dương ≤ 2147483647, nếu không trả 400.
- Kiểm tra quan hệ: dòng phải thuộc hãng, đời phải thuộc dòng; sai trả 400 với thông báo tiếng Việt.
  Khi khôi phục từ URL gặp 400, bộ chọn tự nạp lại từ đầu và báo chọn lại.
- Prepared statements; lỗi database trả 503 với thông báo chung, không lộ chi tiết.
- Trạng thái trống: chưa có hãng, hãng chưa có dòng, dòng chưa có đời đều có thông báo riêng.
- Không có JavaScript: hiển thị thông báo `noscript`; catalog vẫn hoạt động với URL có tham số xe.

## File

- Tạo: `scr/pages/vehicle-options.php`, `backend/Controllers/Storefront/VehicleSelectorController.php`,
  `scr/assets/js/vehicle-selector.js`.
- Sửa: `backend/Models/StorefrontProduct.php` (`vehicleChoices`),
  `frontend/Views/storefront/products/index.php` (khối bộ chọn).
- Test: `tests/storefront-vehicle-selector.php`, tùy chọn trình duyệt
  `tests/storefront-vehicle-selector-browser.mjs` (chạy với `--browser`, cần Node 22+ và Edge).

## Kiểm thử

`D:/xampp/php/php.exe tests/storefront-vehicle-selector.php --isolated` — phần bộ chọn kiểm tra
dữ liệu rỗng, GET-only, phạm vi hãng/dòng/đời, khôi phục lựa chọn, 9 dạng ID/quan hệ sai và hãng
chưa có dòng. Kết quả chung với 23.5 ở [TESTING.md](../TESTING.md).

## Checklist XAMPP

1. Mở trang Sản phẩm, chọn lần lượt hãng → dòng → đời; nút Tìm phụ tùng chỉ bật khi đủ ba cấp.
2. Đổi hãng: dòng và đời được làm trống lại.
3. Tải lại trang có tham số xe trong URL: ba ô chọn được khôi phục đúng.
4. Sửa tay URL thành ID không hợp lệ: bộ chọn báo chọn lại.
5. Kiểm tra trên mobile: ba ô xếp dọc, nút bấm không tràn.

Cập nhật giai đoạn 25: bộ chọn có thêm bước 4 Loại phụ tùng, là form GET do server hiển thị sẵn
(dùng được khi không có JavaScript) — xem [giai đoạn 25](MVC-PHASE-25.md).
