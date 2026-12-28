# Giai đoạn 23.3 — Admin gán xe tương thích cho sản phẩm

## Chức năng và luồng MVC

- Biểu mẫu thêm/sửa sản phẩm (`scr/admin/product-form.php`) có khối **Xe tương thích**: cây
  hãng xe → dòng xe → các ô chọn đời xe. Hãng/dòng đang có liên kết được mở sẵn khi sửa.
- Chọn hoặc bỏ chọn rồi bấm Lưu sản phẩm; bỏ chọn tất cả sẽ xóa mọi liên kết của sản phẩm.
- Entrypoint → `Controllers/Admin/ProductController` → `Models/Vehicle` (`compatibilityOptions`,
  `compatibility`, `replaceCompatibility`) → View `frontend/Views/admin/products/form.php`.
- Dữ liệu gửi lên có dạng `compatibility[brand_id][model_id][] = year_id`.

## Validation và toàn vẹn dữ liệu

- Controller kiểm tra cấu trúc mảng và từng ID là số nguyên dương ≤ 2147483647, tối đa 500
  đời xe mỗi lần lưu; sai định dạng thì báo lỗi và không ghi gì.
- Model kiểm tra lại toàn bộ quan hệ đời → dòng → hãng bằng prepared statement có
  `LOCK IN SHARE MODE` trước khi thay thế liên kết; ID trùng được gộp.
- Lưu sản phẩm và thay liên kết tương thích trong **cùng một transaction**: lỗi ở bất kỳ bước nào
  thì rollback cả sản phẩm mới, thông tin sản phẩm cũ và liên kết cũ; ảnh vừa tải lên bị xóa.
- Giữ nguyên quyền Admin, CSRF, POST-only và redirect 303 của form sản phẩm hiện có.
- Khi lỗi, giá trị đã chọn được giữ lại trên form. Tên hãng/dòng được escape khi hiển thị.
- Khóa ngoại: xóa sản phẩm thì liên kết bị xóa theo (CASCADE); đời xe đang được gán thì không xóa
  được (RESTRICT) — xem [23.1](MVC-PHASE-23.1.md).

## File

- Sửa: `backend/Controllers/Admin/ProductController.php`, `frontend/Views/admin/products/form.php`.
- Tạo/dùng chung: `backend/Models/Vehicle.php` (từ giai đoạn 23.2).
- Test: `tests/admin-product-compatibility.php`. Harness `tests/product-management.php` sao chép thêm
  bốn bảng xe vì form sản phẩm đọc dữ liệu xe.

## Kiểm thử

`D:/xampp/php/php.exe tests/admin-product-compatibility.php --isolated` — database tên ngẫu nhiên,
PHP server riêng, tự dọn sau khi chạy. Bao phủ: guest/customer bị chặn, tạo không có xe, tạo
nhiều dòng/đời, preselect khi sửa, thay thế và gộp trùng, bỏ toàn bộ, ID/quan hệ sai, rollback
khi lỗi (sản phẩm mới và sản phẩm cũ), giữ giá trị khi lỗi, CSRF, GET bị từ chối, giữ ảnh cũ,
escape nhãn xe. Kết quả xem [TESTING.md](../TESTING.md).

## Checklist XAMPP

1. Tạo vài hãng/dòng/đời xe ở Admin → Hãng / Dòng / Đời xe.
2. Admin → Sản phẩm → Sửa: mở hãng → dòng, chọn đời, Lưu; mở lại form thấy đúng ô đã chọn.
3. Bỏ chọn tất cả, Lưu; xác nhận trang chi tiết sản phẩm báo chưa có thông tin xe.
4. Thử xóa đời xe đang được gán ở trang quản lý xe: phải báo không thể xóa.
