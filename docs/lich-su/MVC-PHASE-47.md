# Giai đoạn 47 — Ẩn / hiện dòng xe

Yêu cầu: ở Quản trị → Hãng / Dòng xe → thẻ **Dòng xe**, mỗi dòng xe có nút "Ẩn" (khi đang hiện) hoặc "Hiện" (khi
đang ẩn). Dòng xe đang ẩn:

- không xuất hiện ở trang bán hàng;
- vẫn giữ liên kết với sản phẩm;
- vẫn chọn được trong form sản phẩm của quản trị.

Quy tắc xóa không đổi: dòng xe đang gán sản phẩm vẫn không xóa được, và thông báo chặn có thêm gợi ý dùng nút "Ẩn".
Hãng xe giữ nguyên, không có nút ẩn.

## Cơ sở dữ liệu

Cột mới `vehicle_models.is_hidden TINYINT(1) NOT NULL DEFAULT 0` (0 = hiển thị, 1 = ẩn), đặt sau `name`.
Migration `docs/migrations/phase-47-an-dong-xe.sql`:

- dùng `ALTER TABLE … ADD COLUMN IF NOT EXISTS`: đã có cột thì bỏ qua, chạy lại không lỗi;
- dòng xe hiện có nhận giá trị 0, nên vẫn hiển thị;
- không đổi dữ liệu nào khác.

Cuối file có câu `SELECT` kiểm tra. Đã cập nhật `database/database-schema.sql` theo đúng `SHOW CREATE TABLE`.

Đã chạy thử trên DB tạm, là bản sao DB thật:

| | Lần 1 | Lần 2 |
|---|---|---|
| Lỗi | không | không (chỉ có ghi chú "cột đã tồn tại") |
| `co_cot_is_hidden` / `tong_dong_xe` / `dong_xe_dang_an` | 1 / 17 / 0 | 1 / 17 / 0 |
| Liên kết sản phẩm – dòng xe | 79 (không đổi) | 79 |

## Luồng MVC

**Ẩn / hiện:** `scr/admin/save-vehicle.php` (entrypoint, không đổi) → `Admin\VehicleController::save()`:

- chỉ nhận POST;
- token CSRF quản trị phải đúng;
- chỉ admin (khách 302, khách hàng 403);
- `operation` thêm hai giá trị `hide` / `show`, **chỉ** áp dụng cho `type=models`; hãng xe gửi lên thì báo "Thao tác
  không hợp lệ.";
- `id` phải là số nguyên dương.

Sau đó gọi `Models\Vehicle::setHidden()`. Hàm này chạy trong transaction: khóa dòng xe bằng `SELECT … FOR UPDATE`,
không có thì báo "Bản ghi không tồn tại.", rồi `UPDATE vehicle_models SET is_hidden=?`. Thông báo sau khi ẩn / hiện:

- "Đã ẩn dòng xe "<tên>".";
- "Đã hiện lại dòng xe "<tên>".".

**Xóa:** quy tắc như cũ. Thông báo chặn xóa thêm câu cuối:

> Không thể xóa dòng xe "<tên>": đang có <n> sản phẩm được gán. Bỏ gán dòng xe này trong các sản phẩm trước khi xóa.
> Bạn có thể bấm "Ẩn" để dòng xe không hiển thị ở trang bán hàng.

Sửa tên dòng xe không làm đổi trạng thái ẩn. Dòng xe chưa gán sản phẩm (dù đang ẩn) vẫn xóa được.

**Trang quản trị, danh sách dòng xe** (`frontend/Views/admin/vehicles/index.php`):

- nút "Ẩn" / "Hiện" (`admin-btn-secondary`, form POST có CSRF) nằm giữa "Sửa" và "Xóa";
- dòng đang ẩn có tên chữ mờ (`text-body-secondary`) và nhãn "Đang ẩn".

**Trang quản trị, form sản phẩm** (`Vehicle::compatibilityOptions` + `frontend/Views/admin/products/form.php`):
mục "Xe tương thích" vẫn liệt kê dòng xe đang ẩn, ghi thêm "(đang ẩn)" và vẫn tích nếu sản phẩm đang gán.

**Trang bán hàng** (`Models\StorefrontProduct`):

- Menu "Sản phẩm" (`vehicleMenu`) chỉ lấy dòng xe có `is_hidden = 0`.
- Bộ lọc theo dòng xe (`vehicleChoices`) chỉ nhận dòng xe đang hiện. Vào thẳng đường dẫn lọc theo dòng xe đang ẩn sẽ
  báo "Dòng xe không thuộc hãng đã chọn.", giống hệt một dòng xe không tồn tại.
- Lọc theo hãng (`vehiclePredicate`) chỉ tính các dòng xe đang hiện của hãng. Chip loại phụ tùng dùng chung điều kiện
  này.
- Danh sách, tìm kiếm và trang chi tiết sản phẩm hiển thị bình thường.
- Trang chi tiết không còn khối "Xe tương thích" từ giai đoạn 32 nên không có gì phải ẩn ở đó.

## Ảnh

Danh sách dòng xe ở 1440 px. "Vision Thử" đang ẩn: tên mờ, nhãn "Đang ẩn", nút "Hiện".

*(ảnh minh họa `47-dong-xe-1440.png` đã xóa)*

Ở 390 px các nút xếp dọc trong cột "Thao tác", trang không tràn ngang. Form sửa sản phẩm ghi "(đang ẩn)":

*(ảnh minh họa `47-dong-xe-390.png` đã xóa)* *(ảnh minh họa `47-form-san-pham-390.png` đã xóa)*

## File tạo / sửa

| File | Thay đổi |
|---|---|
| `docs/migrations/phase-47-an-dong-xe.sql` | Mới: thêm cột `is_hidden` (bỏ qua nếu đã có) |
| `database/database-schema.sql` | Thêm dòng `is_hidden` vào `vehicle_models` |
| `scr/backend/Models/Vehicle.php` | `setHidden()`; `compatibilityOptions()` trả thêm `model_hidden`; thông báo chặn xóa có gợi ý "Ẩn" |
| `scr/backend/Controllers/Admin/VehicleController.php` | Thao tác `hide` / `show` (chỉ dòng xe), thông báo |
| `scr/backend/Models/StorefrontProduct.php` | Menu, bộ lọc dòng xe và lọc theo hãng bỏ qua dòng xe đang ẩn |
| `scr/frontend/Views/admin/vehicles/index.php` | Nút "Ẩn" / "Hiện", nhãn "Đang ẩn", tên chữ mờ |
| `scr/frontend/Views/admin/products/form.php` | "(đang ẩn)" cạnh dòng xe đang ẩn |
| `tests/admin-vehicles.php` | DB tạm dựng đủ mọi bảng; thêm các check ẩn/hiện; thêm chế độ `--browser` |
| `tests/admin-vehicles-browser.mjs` | Mới: kiểm thử trình duyệt (Edge headless) |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng 5 file `scr` ở trên |

Không đổi: entrypoint, URL công khai, CSS, JS, hãng xe.

## Kiểm thử

Mọi test chạy trên DB tạm `motoparts_test_<ngẫu nhiên>`.

### `tests/admin-vehicles.php --isolated`: 35 → 56 check

| Check | Kết quả |
|---|---|
| Thông báo chặn xóa có câu gợi ý nút "Ẩn" | đạt |
| Dòng đang hiện: nút "Sửa", "Ẩn", "Xóa" theo thứ tự; "Ẩn" là form POST có CSRF quản trị | đạt |
| Sai CSRF / tài khoản khách hàng (403): không đổi | đạt |
| Ẩn: `is_hidden = 1`, liên kết sản phẩm còn đủ; thông báo "Đã ẩn dòng xe "Model"." | đạt |
| Dòng đang ẩn: nhãn "Đang ẩn", tên chữ mờ, nút "Sửa", "Hiện", "Xóa" | đạt |
| Menu "Sản phẩm": dòng ẩn biến mất, dòng khác còn | đạt |
| Đường dẫn lọc theo dòng xe đang ẩn: báo giống dòng xe không tồn tại, không hiện sản phẩm | đạt |
| Lọc theo hãng chỉ tính dòng xe đang hiện | đạt |
| Sản phẩm của dòng xe ẩn vẫn hiện ở danh sách và trang chi tiết (200) | đạt |
| Form sản phẩm quản trị: dòng ẩn vẫn có, vẫn tích, ghi "(đang ẩn)" | đạt |
| Sửa tên dòng xe đang ẩn: vẫn ẩn | đạt |
| Hãng xe: không có nút "Ẩn"; gửi `hide` cho hãng thì báo "Thao tác không hợp lệ." | đạt |
| Ẩn/hiện mã không tồn tại: "Bản ghi không tồn tại." | đạt |
| Dòng xe đang ẩn và đang gán: vẫn không xóa được | đạt |
| Hiện lại: `is_hidden = 0`, liên kết không đổi; có lại trong menu và bộ lọc; thông báo "Đã hiện lại dòng xe "Model"." | đạt |
| Dòng xe chưa gán (đang ẩn): xóa được | đạt |

Các check cũ giữ nguyên, kể cả "Model in use: delete blocked".

### `tests/admin-vehicles.php --isolated --browser`: PHP 59, trình duyệt 25

| Check | Kết quả |
|---|---|
| 1440 và 390: danh sách dòng xe, form sản phẩm, trang sản phẩm của cửa hàng không tràn ngang | đạt |
| Thứ tự nút "Sửa", "Ẩn"/"Hiện", "Xóa"; nhãn "Đang ẩn" hiển thị; tên dòng ẩn khác màu tên dòng thường; 1440: ba nút cùng một hàng | đạt |
| Bấm "Ẩn" thật: thông báo đúng, dòng chuyển sang "Đang ẩn" / "Hiện"; bấm "Hiện": trở lại như cũ | đạt |
| Form sản phẩm: dòng ẩn vẫn tích, ghi "(đang ẩn)" | đạt |
| Menu cửa hàng có "Wave Thử", không có "Vision Thử" (đang ẩn) | đạt |
| Không có hộp `confirm()`/`alert()`; không lỗi console | đạt |
| PHP kiểm tra DB sau lượt trình duyệt: trạng thái ẩn và liên kết đúng | đạt |

### Toàn bộ suite

Chạy sau khi người dùng đã nhập migration 47 vào DB thật (02/12/2026; `co_cot_is_hidden = 1`). Cùng lúc người dùng
chạy `docs/migrations/khoi-phuc-dong-xe.sql`, nên DB thật trở lại 19 dòng xe / 86 liên kết.

| | Trước (44.4–44.6) | Sau (47) |
|---|---|---|
| admin-vehicles | 35/35 | **56/56** |
| admin-vehicles `--browser` | — | **59 / 25** |
| architecture-finalization | 1856/1856 | **1856/1856** |
| final-handover | 568/568 | **573/573** |
| vehicle-compatibility-schema | 21/21 | **21/21** |
| Tổng các suite | 3326/3326 | **3352/3352** |

PHP lint 191/191, `node --check` 26/26, `git diff --check` đạt. Chi tiết ở [TESTING.md](../TESTING.md).

## Checklist XAMPP

1. Sao lưu rồi nhập `docs/migrations/phase-47-an-dong-xe.sql`. Bảng kiểm tra cuối file: `co_cot_is_hidden = 1`.
2. Quản trị → Hãng / Dòng xe → Dòng xe: mỗi dòng có "Sửa", "Ẩn", "Xóa".
3. Bấm "Ẩn" một dòng xe đang gán sản phẩm: thông báo "Đã ẩn dòng xe "…"."; dòng có nhãn "Đang ẩn".
4. Trang bán hàng → menu "Sản phẩm": không còn dòng xe đó. Sản phẩm của nó vẫn có ở danh sách và trang chi tiết.
5. Quản trị → sửa sản phẩm đó: mục "Xe tương thích" ghi "(đang ẩn)", vẫn tích.
6. Bấm "Xóa" dòng xe đang gán: vẫn bị chặn, thông báo có gợi ý nút "Ẩn".
7. Bấm "Hiện": dòng xe có lại trong menu.
