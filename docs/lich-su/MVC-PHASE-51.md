# Giai đoạn 51 — Đổi tên 13 bảng CSDL sang tiếng Việt

Tên cột giữ nguyên. Chỉ đổi tên bảng; dữ liệu, khóa ngoại, chỉ mục và cột sinh không đổi.

| Tên cũ | Tên mới |
|---|---|
| `users` | `nguoi_dung` |
| `categories` | `danh_muc` |
| `products` | `san_pham` |
| `orders` | `don_hang` |
| `order_details` | `chi_tiet_don_hang` |
| `shipping_addresses` | `dia_chi_giao_hang` |
| `favorites` | `yeu_thich` |
| `product_reviews` | `danh_gia_san_pham` |
| `vehicle_brands` | `hang_xe` |
| `vehicle_models` | `dong_xe` |
| `product_vehicle_compatibility` | `xe_tuong_thich` |
| `chat_conversations` | `cuoc_tro_chuyen` |
| `chat_messages` | `tin_nhan` |

> **Bắt buộc:** website (code giai đoạn 51) chỉ chạy lại sau khi DB thật đã nhập
> `docs/migrations/phase-51-doi-ten-bang.sql`.

## Code (`scr/`)

**Phạm vi đổi.** Chỉ đổi tên bảng **trong câu SQL**, tức là token tên bảng đứng ngay sau từ khóa SQL viết hoa:

- `FROM`, `JOIN`, `INTO`, `UPDATE`, `TABLE`, `REFERENCES`;
- kể cả trong subquery, `EXISTS (SELECT 1 FROM …)`, `FOR UPDATE`, `LOCK IN SHARE MODE`.

Alias (`p`, `o`, `od`, `vm`…) giữ nguyên. Ngoài ra đổi thêm:

- hằng `Vehicle::TYPES`: chứa tên bảng `hang_xe` / `dong_xe`, được ghép vào SQL;
- 3 chú thích ghi `bảng.cột`: `don_hang.created_at`, `nguoi_dung.phone` (2 chỗ).

**Không đổi:**

- tên cột (`user_id`, `product_id`…);
- biến (`$products`, `$orders`…), khóa mảng và `compact('products', …)`;
- tên hàm (`Favorite::products()`, `StorefrontProduct::categories()`…);
- URL và route (`orders.php`, `products.php`…), thư mục `assets/images/products`;
- tên template (`storefront/products/index`…), class CSS (`orders-table`…);
- chữ hiển thị.

| File | Số chỗ |
|---|---|
| `scr/backend/Models/CartProduct.php` | 1 |
| `scr/backend/Models/Category.php` | 9 |
| `scr/backend/Models/Chat.php` | 31 |
| `scr/backend/Models/Checkout.php` | 5 |
| `scr/backend/Models/Customer.php` | 6 |
| `scr/backend/Models/Dashboard.php` | 15 |
| `scr/backend/Models/Favorite.php` | 7 |
| `scr/backend/Models/Order.php` | 11 SQL + 1 chú thích |
| `scr/backend/Models/Product.php` | 6 |
| `scr/backend/Models/ProductReview.php` | 9 |
| `scr/backend/Models/Profile.php` | 4 |
| `scr/backend/Models/ShippingAddress.php` | 9 |
| `scr/backend/Models/StorefrontOrder.php` | 5 |
| `scr/backend/Models/StorefrontProduct.php` | 16 |
| `scr/backend/Models/UserAuth.php` | 4 SQL + 1 chú thích |
| `scr/backend/Models/Vehicle.php` | 17 SQL + 2 (hằng `TYPES`) |
| `scr/backend/Services/AuthService.php` | 1 chú thích |
| **Tổng** | **160 chỗ / 17 file** (155 trong SQL) |

Mọi câu SQL đều nằm trong Model, đúng kiến trúc MVC. Controller, View, entrypoint và JS không có tên bảng nào trong SQL.

**Kiểm chứng phần code:**

- **Chỉ đổi tên bảng:** đổi ngược 13 tên mới về tên cũ trong 17 file thì ra **đúng từng byte** bản trước khi sửa.
  Không ký tự nào khác bị đổi.
- **Lint:** `php -l` 17/17 file không lỗi.
- **Grep lại toàn bộ `scr/`:** không còn tên bảng cũ nào sau `FROM/JOIN/INTO/UPDATE/TABLE/REFERENCES/EXISTS/DELETE`.
  Các chuỗi `'orders'`, `'products'`… còn lại đều là tên biến trong `compact()` hoặc khóa mảng.
- **Snapshot:** `tests/fixtures/storefront-ui-protected.json` tạo lại, khác đúng 17 file trên.

## Migration

| File | Nội dung |
|---|---|
| `docs/migrations/phase-51-doi-ten-bang.sql` | Một câu `RENAME TABLE` cho 13 bảng (cả 13 đổi cùng lúc hoặc không bảng nào), kèm `SELECT` kiểm tra `bang_moi = 13, bang_cu = 0, khoa_ngoai = 15` |
| `docs/migrations/phase-51-hoan-tac.sql` | Đổi ngược 13 bảng về tên cũ, kèm `SELECT` kiểm tra |

- MariaDB tự cập nhật khóa ngoại trỏ tới bảng đổi tên.
- Chỉ mục, `AUTO_INCREMENT` và cột sinh `dia_chi_giao_hang.default_slot` (`CASE WHEN is_default = 1 THEN 1 END`) đi
  theo bảng.
- Tên ràng buộc (`fk_orders_user`, `chat_message_sender_fk`…) giữ như cũ.
- DB không có trigger, view hay routine nào tham chiếu tên bảng.
- Các file migration cũ giữ nguyên, không sửa.

## Schema cài mới

`database/database-schema.sql`: đổi 13 `CREATE TABLE` và 15 `REFERENCES` (28 chỗ), giữ thứ tự bảng. Đây là file cài mới
duy nhất trong repo.

- Khớp `SHOW CREATE TABLE` của DB đã đổi tên: **13/13** bảng (bỏ qua giá trị `AUTO_INCREMENT`).
- Cài mới từ đầu: import vào một DB trống tạo đủ **13 bảng, 15 khóa ngoại**. DB thử đã xóa.

## Kiểm tra trên DB tạm `phutung_test`

Các bước: `mysqldump phutung_xemay` (chỉ đọc) → import vào `phutung_test` → chạy `phase-51-doi-ten-bang.sql`.

| Kiểm tra | Kết quả |
|---|---|
| 13 bảng mới tồn tại, 0 bảng cũ | đạt (13 / 0) |
| Khóa ngoại (`information_schema.REFERENTIAL_CONSTRAINTS`) | **15/15** giống hệt trước khi đổi: tên ràng buộc, bảng, bảng đích, `ON UPDATE`, `ON DELETE` |
| Số dòng 13 bảng | không đổi (`users` 7, `categories` 10, `products` 21, `orders` 19, `order_details` 20, `shipping_addresses` 7, `favorites` 6, `product_reviews` 6, `vehicle_brands` 3, `vehicle_models` 19, `product_vehicle_compatibility` 86, `chat_conversations` 2, `chat_messages` 7) |
| Chỉ mục | 43 = 43 |
| Cột sinh `default_slot` | còn, biểu thức như cũ |
| `phase-51-hoan-tac.sql` | đưa về 13 bảng tên cũ, 15 khóa ngoại |
| Chạy file đổi tên lần hai | báo `Table 'nguoi_dung' already exists`, không đổi gì |

**Các câu SQL của Model chạy bằng PHP CLI trên `phutung_test`** (code thật trong `scr/backend`, tự nạp class, không
kết nối DB thật). Kết quả: **20 nhóm đọc + 13 nhóm ghi**, tất cả đạt.

- **Đăng nhập:** `UserAuth::findByEmail`, `findById`, `emailExists`; đăng ký `createCustomer`.
- **Sản phẩm:**
  - danh sách 21 sản phẩm, trang 1, chi tiết, sản phẩm mới, khoảng giá;
  - tìm kiếm gần đúng "nhot" (4 kết quả);
  - quản trị: `Product` / `Category` (đếm, phân trang, thêm, sửa).
- **Tra cứu theo dòng xe:** menu 3 hãng; dòng xe #2 có 9 sản phẩm (`xe_tuong_thich JOIN dong_xe`); lọc theo hãng; chip
  loại phụ tùng. Quản trị xe: `listing`, thêm/sửa/xóa dòng chưa gán; dòng đang gán vẫn bị chặn; ẩn/hiện; gán xe tương
  thích.
- **Đặt hàng trong transaction rồi ROLLBACK:**
  - khóa sản phẩm `FOR UPDATE`, tạo đơn, thêm chi tiết, trừ kho;
  - sau ROLLBACK: số đơn, chi tiết đơn, tồn kho trở lại như cũ.
  - Quản trị đổi trạng thái đơn và hoàn kho trong transaction rồi ROLLBACK.
- **Tin nhắn:** danh sách hội thoại quản trị, khách gửi tin, quản trị trả lời, tin chưa đọc, đánh dấu đã đọc.
- **Thống kê Tổng quan:** số liệu tổng (21 sản phẩm, 19 đơn); doanh thu theo kỳ; 10 sản phẩm bán chạy; đơn theo trạng
  thái (tổng bằng số đơn); đơn mới nhất; sản phẩm cần nhập thêm.
- **Khác:** yêu thích (thêm/bỏ); đánh giá (chưa mua thì không ghi; đã mua thì ghi, đọc, xóa); sổ địa chỉ (thêm địa chỉ
  mặc định qua cột sinh, xóa); hồ sơ (cập nhật, đổi mật khẩu); đơn của khách; khách hàng quản trị.

Xong thì `DROP DATABASE phutung_test`. **DB thật `phutung_xemay` không bị ghi:** vẫn 13 bảng tên cũ, số dòng không đổi.

## Bộ test (`tests/`): việc còn lại

Harness tạo DB `motoparts_test_*` theo `SHOW CREATE TABLE` của **DB thật**, và 43/67 file test dùng tên bảng cũ trong
dữ liệu mẫu (khoảng 475 chỗ). Vì vậy:

- **Trước khi DB thật nhập migration:** code dùng tên mới còn DB thật vẫn tên cũ, nên website và toàn bộ suite đều
  không chạy được.
- **Sau khi nhập:** phải cập nhật các file test sang tên bảng mới rồi mới chạy toàn bộ suite. Mốc kiểm thử trong
  `TESTING.md` ghi sau bước đó.

## Checklist XAMPP

1. Sao lưu: `D:\xampp\mysql\bin\mysqldump.exe -uroot phutung_xemay > D:\phutung_xemay-truoc-phase-51.sql`.
2. phpMyAdmin → chọn `phutung_xemay` → **Nhập (Import)** → chọn `docs/migrations/phase-51-doi-ten-bang.sql` →
   **Thực hiện**. Bảng kiểm tra: `bang_moi = 13`, `bang_cu = 0`, `khoa_ngoai = 15`.
3. Cột trái phpMyAdmin: 13 bảng tên tiếng Việt.
4. Mở trang chủ, Sản phẩm, menu theo dòng xe, đăng nhập, giỏ hàng, đặt hàng, Tin nhắn; quản trị: Tổng quan, Đơn hàng,
   Sản phẩm, Hãng / Dòng xe. Mọi trang chạy bình thường.
5. Cần quay lại tên cũ: đưa code về trước giai đoạn 51 **và** nhập `docs/migrations/phase-51-hoan-tac.sql`.
