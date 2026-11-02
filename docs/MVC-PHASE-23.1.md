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

- 23.2: Admin quản lý hãng xe, dòng xe và đời xe.
- 23.3: Gán/bỏ gán đời xe tương thích trong biểu mẫu sản phẩm.
- 23.4: Bộ chọn hãng xe → dòng xe → đời xe ở trang khách hàng.
- 23.5: Trả về sản phẩm tương thích và giữ nguyên các bộ lọc catalog hiện tại.
- 23.6: Kiểm thử truy vấn, phân quyền, CSRF, dữ liệu và giao diện.

## Trạng thái xác minh

- Đã đối chiếu tên bảng/cột `products` với schema snapshot trong repository.
- Chưa chạy migration trên database thật.
- Chưa xác minh MySQL/MariaDB đang chạy hoặc phiên bản hỗ trợ tại máy người dùng.
