# Giai đoạn 26 — Bỏ đời xe, tương thích theo dòng xe

## Chức năng

Website không dùng đời xe nữa. Sản phẩm tương thích với **dòng xe**; hãng xe gom các dòng.

- **Khách hàng**
  - Bộ chọn xe 3 bước: Hãng xe → Dòng xe (không bắt buộc) → Loại phụ tùng.
  - Chỉ chọn hãng (`?vehicle_brand=N`) là lọc luôn: hiện mọi sản phẩm tương thích với bất kỳ dòng nào
    của hãng. Dòng "Đang lọc theo xe" ghi "Honda"; bộ chọn mở sẵn bước chọn dòng xe.
  - Chọn hãng + dòng (`?vehicle_brand=N&vehicle_model=M`): lọc theo dòng xe đó, dòng trạng thái ghi
    "Honda / Wave Alpha".
  - Link cũ có `vehicle_year` (và `vehicle_step`): tham số bị bỏ qua, không báo lỗi. Các URL do website
    tạo ra không còn chứa tham số này.
  - Trang chi tiết, mục "Xe tương thích": mỗi hãng một dòng, dạng "Honda: Wave Alpha, Vision". Tên hãng
    và từng dòng xe là link mở danh mục sản phẩm đã lọc.
- **Menu "Sản phẩm"** (mọi trang storefront)
  - "Tất cả sản phẩm".
  - "Theo hãng xe" → hãng → dòng → các loại phụ tùng có ít nhất 1 sản phẩm tương thích, kèm số lượng
    (đếm cả sản phẩm hết hàng). Mỗi hãng và mỗi dòng có mục "Tất cả phụ tùng …".
  - "Theo loại phụ tùng" giữ như giai đoạn 25.1: khi đang lọc theo xe thì có số lượng, loại có 0 sản
    phẩm bị làm mờ.
- **Admin**
  - Bỏ tab và CRUD "Đời xe"; `vehicles.php?type=years` trả 404, POST `type=years` trả 400. Menu bên
    đổi tên thành "Hãng / Dòng xe".
  - Form sản phẩm: mỗi hãng một nhóm, có checkbox cho từng dòng xe và ô "Chọn cả hãng" (gán mọi dòng
    hiện có của hãng, được ưu tiên hơn từng dòng). JS hiển thị trạng thái chọn một phần và số đã chọn;
    không có JS thì server vẫn xử lý ô này.
  - Xóa dòng xe đang được gán: báo *Không thể xóa dòng xe "X": đang có N sản phẩm được gán.*

## Database (migration `docs/migrations/phase-26-remove-vehicle-years.sql`)

```sql
product_vehicle_compatibility (
  id, product_id, vehicle_model_id, created_at,
  UNIQUE uq_product_vehicle_model (product_id, vehicle_model_id),
  FK fk_pvc_model_product → products ON DELETE CASCADE,
  FK fk_pvc_model_vehicle_model → vehicle_models (RESTRICT khi xóa)
)
```

Cách chuyển dữ liệu:
- Mỗi cặp (sản phẩm, dòng xe) có ít nhất 1 đời đang gán thành 1 liên kết (`GROUP BY`).
- `created_at` lấy thời điểm sớm nhất của các liên kết cũ.
- Sau đó xóa bảng liên kết theo đời và bảng `vehicle_years`. DB còn **13 bảng**.

An toàn khi chạy:
- Chốt an toàn ban đầu (`SIGNAL`) dừng file, không thay đổi gì, nếu:
  - đã chạy rồi;
  - cấu trúc khác dự kiến;
  - còn bảng tạm từ lần chạy trước;
  - có khóa ngoại lạ trỏ tới `vehicle_years`.
- Chép dữ liệu trong transaction, rồi đối chiếu số cặp, số sản phẩm có xe và số sản phẩm mất xe. Nếu
  sai thì ROLLBACK và xóa bảng tạm.
- Một lệnh `RENAME TABLE` đổi cả hai bảng cùng lúc; chỉ sau đó mới DROP.
- MariaDB tự commit trước mỗi lệnh DDL, nên cả file không thể nằm trong một transaction. Thứ tự các
  bước bảo đảm: dừng ở bất kỳ đâu trước `RENAME` thì dữ liệu cũ vẫn nguyên.
- File dùng `DELIMITER`, nên chạy bằng `mysql.exe`, không dùng tab Import.

Kết quả:

| | Chạy thử (bản sao DB) | DB thật `phutung_xemay` (15/11/2026) |
|---|---|---|
| Liên kết theo đời trước | 582 | 582 |
| Liên kết theo dòng sau | 97 | 97 |
| Sản phẩm có xe trước / sau | 12 / 12 | 12 / 12 |
| Đời xe đã xóa | 138 | 138 |
| Còn bảng `vehicle_years` | 0 | 0 |
| Số bảng | 14 → 13 | 14 → 13 |

- **Chạy thử:**
  - 97 cặp sau khi chuyển trùng khớp từng dòng với dữ liệu cũ.
  - Xóa dòng xe đang gán bị chặn (lỗi 1451); xóa sản phẩm thì liên kết tự xóa; thêm trùng cặp bị chặn
    (lỗi 1062).
  - Chạy lần 2 thì dừng ở chốt an toàn.
  - Giả lập đối chiếu sai: ROLLBACK, dữ liệu cũ còn nguyên.
- **DB thật:** chạy sau khi sao lưu `D:\backup\phutung_xemay-truoc-phase-26.sql` (51.338 byte, có
  "Dump completed", 14 bảng).
- `database/database-schema.sql` cập nhật theo `SHOW CREATE TABLE` sau khi migrate (13 bảng, bỏ
  AUTO_INCREMENT).

## Luồng MVC

- `pages/products.php`
  → `Storefront\ProductController::index()`:
  - `catalogInput` chỉ đọc `vehicle_brand`, `vehicle_model`;
  - `StorefrontProduct::vehicleChoices(brand, model)` kiểm tra dòng thuộc hãng;
  - `vehiclePredicate`: chỉ hãng thì `EXISTS … JOIN vehicle_models WHERE brand_id=?`; có dòng thì
    `vehicle_model_id=?`. Prepared statement, không nhân bản sản phẩm;
  - `vehicleCategoryCounts(brand, model)`

  → View `storefront/products/index`.
- `pages/vehicle-options.php` → `VehicleSelectorController`: JSON gồm brands, models, brand, model,
  categories (khi đã chọn hãng).
- `View::storefront`
  → `StorefrontProduct::navbarMenu(?categories)`: trả danh mục và cây xe. Cây xe gồm hãng → dòng →
  loại phụ tùng kèm số lượng, lấy bằng 3 truy vấn gộp, không truy vấn theo từng dòng. Có lỗi thì trả
  `[[], []]`.
  → `includes/storefront/navbar.php` chỉ hiển thị và escape.
- `pages/product-detail.php` → `compatibleVehicles` nhóm theo hãng.
- `admin/product-form.php`, `save-product.php` → `Admin\ProductController`:
  - `validateCompatibility` kiểm tra dữ liệu `compatibility[brand][]` và `compatibility_all[]`;
  - `Vehicle::replaceCompatibility` chạy trong transaction của sản phẩm: khóa `LOCK IN SHARE MODE`
    hãng và dòng, kiểm tra dòng thuộc hãng, rồi thay toàn bộ liên kết.
- `admin/vehicles.php`, `save-vehicle.php` → `VehicleController`, `Vehicle::write`. Khi xóa dòng xe:
  đếm số sản phẩm đang gán (có khóa) trong cùng transaction rồi báo rõ; FK RESTRICT là chốt chặn
  cuối.

## Menu nhiều tầng (`assets/js/navbar-menu.js`, `style.css`)

| | Desktop (≥ 1400px, navbar mở rộng) | Mobile (< 1400px, navbar thu gọn) |
|---|---|---|
| Mở tầng | Rê chuột, bấm, Enter/Space/→ | Bấm hoặc phím |
| Vị trí | Sang phải tầng cha; không đủ chỗ thì lật trái cả nhánh (chọn hướng theo số tầng còn lại), dịch lên nếu tràn đáy | Xổ xuống ngay dưới mục, thụt lề, viền trái |
| Cuộn | Chỉ tầng cuối (loại phụ tùng) cuộn, tối đa 70vh: tầng giữa cuộn sẽ cắt tầng con mở bên cạnh | Cả menu tối đa 60vh, cuộn được, không tràn ngang |

- **Bàn phím:**
  - ↑/↓, Home/End di chuyển trong tầng hiện tại; dòng kẻ và mục mờ bị bỏ qua.
  - → / Enter / Space mở tầng con và chuyển focus vào mục đầu.
  - ← / Esc đóng tầng hiện tại và trả focus về mục cha; Esc ở tầng đầu đóng cả menu (Bootstrap) và trả
    focus về "Sản phẩm".
  - Bootstrap nghe phím ở pha capture trên `document`, nên `navbar-menu.js` bắt phím ở pha capture
    trên `window` khi menu đang mở.
- **aria:**
  - mục mở tầng có `aria-haspopup`, `aria-expanded`, `aria-controls`;
  - tầng con có `aria-labelledby`;
  - chỉ một link mang `aria-current="page"` (ở "Theo loại phụ tùng"); cây xe chỉ tô sáng xe đang chọn.
- **Không có JS:** "Sản phẩm" là link tới `products.php`; mỗi mục mở tầng là link thật (hãng, hãng +
  dòng). Toggle gốc dùng `data-bs-auto-close="outside"` để bấm mục mở tầng không đóng menu.
- **Lỗi DB** (danh mục hoặc bảng xe): menu chỉ còn "Tất cả sản phẩm", trang vẫn chạy.

## File tạo/sửa

- **Tạo:**
  - `docs/migrations/phase-26-remove-vehicle-years.sql`
  - `scr/assets/js/navbar-menu.js`
  - tài liệu này
- **Backend:**
  - `Models/StorefrontProduct.php`
  - `Models/Vehicle.php`
  - `Controllers/Storefront/ProductController.php`
  - `Controllers/Storefront/VehicleSelectorController.php`
  - `Controllers/Admin/ProductController.php`
  - `Controllers/Admin/VehicleController.php`
  - `Core/View.php`
- **Frontend:**
  - `Views/storefront/products/index.php`, `detail.php`
  - `Views/admin/products/form.php`
  - `Views/admin/vehicles/index.php`
  - `includes/storefront/navbar.php`
  - `includes/admin/header.php`
  - `assets/js/vehicle-selector.js`
  - `admin/assets/product-form.js`
  - `assets/css/style.css`
- **Schema/tài liệu:**
  - `database/database-schema.sql`
  - `README.md`
  - `docs/ARCHITECTURE.md`, `INSTALLATION-XAMPP.md`, `FINAL-HANDOVER.md`, `TESTING.md`
- **Test:**
  - `storefront-vehicle-selector.php` và `-browser.mjs`
  - `admin-vehicles.php`
  - `admin-product-compatibility.php`
  - `vehicle-compatibility-schema.php`
  - `architecture-finalization.php`, `final-handover.php`, `product-management.php`
  - `fixtures/storefront-ui-protected.json`: tạo lại sau khi rà soát; khác đúng 12 file đã sửa và thêm
    `navbar-menu.js`.

## Kiểm thử

Các kiểm tra theo đời được chuyển sang theo dòng/hãng, không xóa chỉ để đạt.

| Kiểm tra cũ | Kiểm tra mới |
|---|---|
| Đời thuộc dòng | Dòng thuộc hãng |
| Lựa chọn thiếu đời bị từ chối | Chỉ chọn hãng thì lọc theo hãng; dòng không kèm hãng bị từ chối |
| Không trùng thẻ khi một sản phẩm gán nhiều đời | Không trùng thẻ khi lọc theo hãng có nhiều dòng; UNIQUE (sản phẩm, dòng) |
| Đời bị FK chặn xóa | Dòng bị chặn xóa, kèm thông báo đúng số sản phẩm; FK RESTRICT; xóa sản phẩm thì liên kết tự xóa |
| CRUD đời xe | `type=years` trả 404/400; không còn tab/nhãn "Đời xe" |

Kiểm tra mới thêm:
- `vehicle_year` của link cũ bị bỏ qua (catalog và API).
- Menu nhiều tầng:
  - cấu trúc và aria;
  - link khi không có JS;
  - số lượng theo dòng/hãng, chỉ loại có hàng;
  - escape;
  - lỗi DB ở bảng danh mục hoặc bảng xe.
- Ô "Chọn cả hãng".
- 10 kiểm tra nội dung file migration phase 26.
- Trình duyệt ở 390/768/1440px:
  - đi qua Hãng → Dòng → loại bằng bàn phím; Esc/← đóng từng tầng;
  - các tầng không tràn và nằm cạnh nhau (desktop) hoặc xổ xuống (mobile);
  - rê chuột mở tầng trên desktop;
  - tầng cuối cuộn được.

Harness `architecture-finalization` giảm 3 kiểm tra, vì đối tượng không còn: 2 kiểm tra theo từng bảng
của `vehicle_years` trong schema cài đặt và 1 kiểm tra label ô "Đời xe".

Kết quả đầy đủ: [TESTING.md](../TESTING.md), baseline giai đoạn 26.

## Checklist XAMPP

1. Đã sao lưu và chạy migration (xem trên). `SHOW TABLES` còn 13 bảng, không có `vehicle_years`.
2. `pages/products.php?vehicle_brand=1` hiện "Đang lọc theo xe: Honda"; chọn thêm dòng thì hiện
   "Honda / <dòng>".
3. Link cũ `…&vehicle_year=5` vẫn mở được, kết quả lọc theo hãng/dòng.
4. Menu "Sản phẩm" trên desktop: rê chuột vào Theo hãng xe → Honda → một dòng, các tầng mở sang bên.
   Dùng Tab/↓/→/←/Esc đi qua các tầng.
5. Thu nhỏ cửa sổ dưới 1400px (☰): các tầng xổ xuống, menu cuộn được, không tràn ngang.
6. Trang chi tiết một sản phẩm có xe: "Xe tương thích" dạng "Honda: …"; bấm vào dòng xe thì mở danh
   mục đã lọc.
7. Admin → Sản phẩm → Sửa: gán theo dòng, thử "Chọn cả hãng". Admin → Hãng / Dòng xe: xóa một dòng
   đang được gán thì thấy thông báo số sản phẩm; không còn tab Đời xe.

## Giới hạn

- "Chọn cả hãng" gán các dòng có tại thời điểm lưu; dòng thêm sau đó không tự được gán.
- Thông báo khi xóa hãng còn dòng xe vẫn là thông báo chung (FK).
