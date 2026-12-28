# Giai đoạn 23.1 – Thiết kế dữ liệu tương thích xe

## Hiện trạng

- `products.brand` là thương hiệu phụ tùng, không phải hãng xe.
- Database hiện tại chưa có bảng hãng xe, dòng xe, đời xe hoặc quan hệ sản phẩm tương thích.
- Không thay đổi cấu trúc `products`, không đổi dữ liệu cũ và không tự gán tương thích cho sản phẩm.

## Mô hình dữ liệu

- `vehicle_brands`: hãng xe, ví dụ Honda, Yamaha, Suzuki.
- `vehicle_models`: dòng xe thuộc một hãng xe.
- `vehicle_years`: đời/năm sản xuất thuộc một dòng xe.
- `product_vehicle_compatibility`: liên kết sản phẩm với từng đời xe tương thích.

Quan hệ:

```text
vehicle_brands 1 ─── N vehicle_models
vehicle_models 1 ─── N vehicle_years
products       1 ─── N product_vehicle_compatibility
vehicle_years  1 ─── N product_vehicle_compatibility
```

## Quy tắc dữ liệu

- Tên hãng xe là duy nhất.
- Tên dòng xe không trùng trong cùng hãng.
- Một dòng xe không có hai bản ghi cùng năm sản xuất.
- Một sản phẩm không được gán trùng cùng một đời xe.
- Không xóa hãng/dòng/đời xe đang được tham chiếu; khóa ngoại dùng `RESTRICT`.
- Khi xóa sản phẩm, các liên kết tương thích của sản phẩm được xóa theo `CASCADE`.
- Không tạo dữ liệu mẫu hoặc tự suy đoán tương thích.

## Migration

Chạy `docs/migrations/phase-23-vehicle-compatibility.sql` một lần trên database MotoParts hiện tại sau khi sao lưu. Migration chỉ tạo bốn bảng mới, không sửa bảng hoặc dữ liệu hiện có.

## Phạm vi tiếp theo

- 23.2: Admin quản lý hãng xe, dòng xe và đời xe — [MVC-PHASE-23.2](MVC-PHASE-23.2.md).
- 23.3: Gán/bỏ gán đời xe tương thích trong biểu mẫu sản phẩm — [MVC-PHASE-23.3](MVC-PHASE-23.3.md).
- 23.4: Bộ chọn hãng xe → dòng xe → đời xe ở trang khách hàng — [MVC-PHASE-23.4](MVC-PHASE-23.4.md).
- 23.5: Lọc sản phẩm theo xe, giữ các bộ lọc catalog, xe tương thích ở trang chi tiết — [MVC-PHASE-23.5](MVC-PHASE-23.5.md).
- 23.6: Dữ liệu demo đầy đủ trong database demo riêng và kịch bản demo bảo vệ (kiểm thử
  truy vấn, phân quyền, CSRF đã nằm trong từng giai đoạn 23.2–23.5).

## Trạng thái xác minh

- Đã đối chiếu tên bảng/cột `products` với schema snapshot trong repository.
- Chưa chạy migration trên database thật.
- Chưa xác minh MySQL/MariaDB đang chạy hoặc phiên bản hỗ trợ tại máy người dùng.
- Cập nhật 13/11/2026: database `phutung_xemay` đã có đủ 12 bảng (MariaDB 10.4.32); bốn bảng xe
  đã được đưa vào [database-schema.sql](../../database/database-schema.sql) đúng theo `SHOW CREATE TABLE`.
