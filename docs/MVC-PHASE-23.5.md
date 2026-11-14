# Giai đoạn 23.5 — Lọc sản phẩm theo xe và xe tương thích ở trang chi tiết

## Chức năng

- Catalog nhận `vehicle_brand`, `vehicle_model`, `vehicle_year`. Khi đủ ba cấp hợp lệ, chỉ hiển thị
  sản phẩm có liên kết với đời xe đó; kết hợp được với từ khóa, danh mục, khoảng giá, tồn kho,
  sắp xếp và phân trang (12 sản phẩm/trang).
- Dòng **Đang lọc theo xe: Hãng / Dòng / Năm** hiện ngay dưới bộ chọn, kèm nút **Bỏ lọc xe**:
  bỏ ba tham số xe, giữ từ khóa/danh mục/giá/tồn kho/sắp xếp và về trang 1.
- Nút **Xóa bộ lọc** trong panel Bộ lọc xóa từ khóa, danh mục, giá, tồn kho, sắp xếp nhưng
  **giữ xe đang chọn**. Không chọn xe thì vẫn về `products.php` như trước.
- Trang chi tiết sản phẩm có khối **Xe tương thích**: nhóm theo hãng + dòng, liệt kê các năm.
  Mỗi năm là liên kết tới catalog đã lọc theo đúng xe đó. Sản phẩm chưa gán xe hiển thị
  "Chưa có thông tin xe tương thích. Vui lòng liên hệ cửa hàng để được tư vấn."

## Luồng MVC và truy vấn

- `Controllers/Storefront/ProductController::index` chuẩn hóa input, kiểm tra quan hệ qua
  `vehicleChoices` (không cho phép chọn thiếu cấp), tạo nhãn xe từ chính danh sách đã kiểm tra
  (không truy vấn thêm) và tạo URL Bỏ lọc xe / Xóa bộ lọc bằng một hàm `catalogUrl` dùng chung với
  phân trang (bỏ giá trị rỗng và mặc định).
- `StorefrontProduct::conditions` thêm điều kiện
  `EXISTS (SELECT 1 FROM product_vehicle_compatibility … vehicle_year_id = ?)` cho cả COUNT và
  trang dữ liệu, nên một sản phẩm gán nhiều đời xe không bị lặp thẻ.
- `ProductController::detail` gọi `StorefrontProduct::compatibleVehicles` (một truy vấn JOIN
  chỉ đọc, sắp theo hãng/dòng/năm) rồi nhóm trong Controller. Nếu bảng xe chưa tồn tại (chưa chạy
  migration 23), lỗi được ghi log dạng mã, trang chi tiết vẫn hiển thị và ẩn khối Xe tương thích.
- View chỉ hiển thị và escape tên hãng/dòng, URL; năm ép kiểu số nguyên.

## Validation

- ID xe phải là số nguyên dương ≤ 2147483647; sai định dạng, quan hệ sai hoặc thiếu cấp hiển thị
  "Vui lòng kiểm tra bộ lọc" và không trả sản phẩm, không hiện dòng Đang lọc theo xe.

## File tạo/sửa ở bước hoàn thiện

- Sửa: `backend/Models/StorefrontProduct.php` (`compatibleVehicles`),
  `backend/Controllers/Storefront/ProductController.php` (nhãn xe, `catalogUrl`, nhóm xe tương thích),
  `frontend/Views/storefront/products/index.php` (dòng Đang lọc theo xe, URL Xóa bộ lọc),
  `frontend/Views/storefront/products/detail.php` (khối Xe tương thích).
- Test: `tests/storefront-vehicle-selector.php` thêm 13 kiểm tra.

## Kiểm thử

`D:/xampp/php/php.exe tests/storefront-vehicle-selector.php --isolated` — 48 kiểm tra cho 23.4 và
23.5 trên database ngẫu nhiên: lọc đúng tổng/trang, kẹp số trang, phân trang giữ xe, kết hợp từ
khóa/danh mục/giá/tồn kho/sắp xếp, không trùng thẻ, dữ liệu sai bị chặn; nhãn Đang lọc theo xe,
URL Bỏ lọc xe giữ bộ lọc khác và về trang 1, Xóa bộ lọc giữ xe, escape tên xe; trang chi tiết nhóm
nhiều hãng, liên kết năm, thông báo khi chưa gán, chỉ đọc, và vẫn hiển thị khi thiếu bảng xe.

## Checklist XAMPP

1. Gán xe cho vài sản phẩm ([23.3](MVC-PHASE-23.3.md)), chọn đúng xe ở catalog: chỉ thấy sản phẩm đã gán.
2. Thêm từ khóa/khoảng giá rồi bấm Bỏ lọc xe: các bộ lọc đó còn nguyên, xe bị bỏ.
3. Mở panel Bộ lọc, bấm Xóa bộ lọc: xe vẫn được giữ, dòng Đang lọc theo xe vẫn hiện.
4. Mở chi tiết sản phẩm: thấy danh sách Xe tương thích; bấm một năm để về catalog lọc theo xe đó.
5. Sản phẩm chưa gán xe: thấy thông báo chưa có thông tin.
