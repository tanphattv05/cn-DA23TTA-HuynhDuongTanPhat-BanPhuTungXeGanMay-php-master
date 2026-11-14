# Kiểm thử MotoParts

Chạy từ thư mục repository bằng PHP của XAMPP:

```powershell
D:/xampp/php/php.exe tests/product-management.php --isolated
D:/xampp/php/php.exe tests/architecture-finalization.php --isolated
D:/xampp/php/php.exe tests/apache-security.php --isolated
```

Các suite giai đoạn 21–23 chạy độc lập (mỗi suite tự tạo DB ngẫu nhiên và tự dọn):
admin-vehicles, admin-product-compatibility, storefront-vehicle-selector, storefront-addresses,
admin-low-stock, admin-revenue, admin-best-selling, catalog-price-bounds, storefront-profile,
customer-purchase-access, storefront-admin-chat, final-handover (đều thêm `--isolated`) và
vehicle-compatibility-schema. Chat có thêm chế độ trình duyệt thật (Edge headless, Node 22+):
`D:/xampp/php/php.exe tests/storefront-admin-chat.php --isolated --chat-browser`.

Lệnh thứ hai là entrypoint CLI thay thế chạy cùng toàn bộ harness, không chỉ 91 assertion
kiến trúc. Các suite auth/cart/checkout/Admin là file được harness nạp; không gọi riêng
khi chưa có fixture. Không có file architecture-final.php trùng suite sau chuẩn hóa tên.

## Cô lập và dọn dữ liệu

Harness đọc config và SHOW CREATE TABLE của DB hiện hành, tạo motoparts_test_<random>,
bản sao PHP/session dưới thư mục tạm và PHP built-in server loopback. Mọi tài khoản,
đơn, upload thử nằm trong đó. finally dừng server, drop đúng DB đã tạo và dọn đúng thư
mục tạm. Worker race dùng DB thử. Schema installer tạo motoparts_schema_<random> riêng,
so sánh DDL với DB thật trước khi import, xác nhận 14 bảng rỗng và dọn trong finally.
DB thật phải đã chạy đủ migration 18, 19, 21.2, 23, 24 vì harness sao chép cấu trúc từ đó.
Không import schema vào database thật; không copy dữ liệu người dùng làm fixture.

Tài khoản DB chạy harness cần CREATE/DROP database và quyền đọc thông tin khóa InnoDB.
Nếu tiến trình bị kill hoặc mất điện, finally có thể không chạy; chỉ dọn DB/thư mục
motoparts_test/motoparts_schema do lần kiểm tra đó tạo sau khi xác minh tên. Không reset
phutung_xemay. Không chạy các fixture endpoint trên website thật.

## Phạm vi

- Admin product/category/customer/order/dashboard: quyền, CSRF, input, lọc/tìm kiếm,
  pagination, upload/cleanup, doanh thu completed, giá lịch sử và trạng thái sidebar.
- Auth: hash, generic login error, fixation, public session whitelist, login bỏ giỏ ẩn danh
  và gán cart_owner, logout xóa cart, role giả/user đã xóa, UNIQUE email với hai kết nối.
- Cart/checkout: chỉ customer đăng nhập (guest 302 tới login, Admin 403), CSRF, stock, snapshot
  tiền, transaction/rollback/FOR UPDATE, request lặp token, receipt và cạnh tranh tồn kho.
- History: owner-bound SQL, 404 đồng nhất, guest không lẫn, escape HTML và ảnh thiếu.
- Kiến trúc: entrypoint mỏng, frontend không SQL/POST, guard nội bộ, không wrapper,
  schema-only đúng DDL/index/FK/enum/collation và import an toàn.

Apache-security dùng probe PHP/PNG vô hại trong scr/_httpcheck_<random>, sao chép quy
tắc upload vào probe và dọn tất cả trong finally. Không ghi vào thư mục ảnh người dùng
hoặc DB. Nó kiểm tra Apache thật; built-in server không đọc .htaccess.

## Kết quả

Baseline trước giai đoạn 14: 1085/1085. Phiên trước đạt tạm 1163/1163.
Sau thêm xác minh schema, chạy lại ngày 05/10/2026: **1176/1176**; 91 assertion kiến trúc
cuối = 78 đã có + 13 schema. Apache-security riêng: **13/13**. Không cộng các lần chạy
lặp cùng harness để thổi số kiểm tra. Kết quả lint/HTTP/link/asset chi tiết ở
[báo cáo giai đoạn 14](MVC-PHASE-14.md).

### Baseline 14/11/2026 (sau giai đoạn 24B – schema-only 14 bảng)

Môi trường như 24A; `phutung_xemay` đã import migration 24, có 14 bảng. PHP lint toàn bộ: **173/173**;
`node --check` 3 file JS chat: đạt; `git diff --check`: đạt. Mỗi suite chạy một lần.

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness, chạy đến hết) | **1733/1733** |
| admin-vehicles.php | 36/36 |
| admin-product-compatibility.php | 22/22 |
| storefront-vehicle-selector.php | 48/48 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php | 338/338 (kèm 13 kiểm tra Apache lồng bên trong, không cộng lại) |
| vehicle-compatibility-schema.php (không cần `--isolated`) | 11/11 |
| **Cộng** | **2478/2478** |

Số harness tăng 4 so với 24A (1729): khối kiến trúc + schema nay kiểm tra 14 bảng (132), thêm
`chat_conversations`, `chat_messages` vào phép so DDL với SHOW CREATE TABLE của DB thật và kiểm tra
bảng rỗng sau khi import vào DB tạm. final-handover giữ 338 (một kiểm tra danh sách bảng, nay 14 bảng).

### Baseline 13/11/2026 (sau giai đoạn 24A – chat khách hàng ↔ cửa hàng)

Môi trường: PHP 8.2.12, MariaDB 10.4.32, Apache XAMPP, Node 24, Edge; `phutung_xemay` có 12 bảng
(chưa import migration 24). PHP lint toàn bộ: **173/173**; `node --check` 3 file JS chat: đạt;
`git diff --check`: đạt. Mỗi suite chạy một lần.

| Lệnh (`D:/xampp/php/php.exe tests/<file> --isolated`) | Kết quả |
|---|---|
| architecture-finalization.php (toàn bộ harness, chạy đến hết) | **1729/1729** |
| admin-vehicles.php | 36/36 |
| admin-product-compatibility.php | 22/22 |
| storefront-vehicle-selector.php | 48/48 |
| storefront-addresses.php | 46/46 |
| admin-low-stock.php | 12/12 |
| admin-revenue.php | 15/15 |
| admin-best-selling.php | 13/13 |
| catalog-price-bounds.php | 3/3 |
| storefront-profile.php | 32/32 |
| customer-purchase-access.php | 52/52 |
| storefront-admin-chat.php | 104/104 |
| apache-security.php | 13/13 |
| final-handover.php | 338/338 (kèm 13 kiểm tra Apache lồng bên trong, không cộng lại) |
| vehicle-compatibility-schema.php (không cần `--isolated`) | 11/11 |
| **Cộng** | **2474/2474** |
| storefront-admin-chat.php `--chat-browser` (tùy chọn, chạy riêng) | 107/107 PHP + 27/27 trình duyệt |

Harness toàn bộ (1729) gồm theo thứ tự: product-management 55, category 81, category MVC 20,
customer 69, customer MVC 22, order detail 64, order list 71, product MVC 30, order MVC 30,
dashboard 37, storefront product 84, cart 96, checkout 83, auth 79, storefront order 63,
frontend foundation 36, storefront migration 101, admin migration 100, kiến trúc + schema 12 bảng
128, catalog 78, storefront UI 266, navbar 29, favorites 45, product reviews 62. Số tăng so với
A.1 (1684) là các kiểm tra tự động áp dụng cho file mới của 24A (entrypoint mỏng, View không SQL,
form POST có CSRF, input có nhãn) — không thêm/bớt kiểm tra cũ.

Giai đoạn 24A: `tests/fixtures/storefront-ui-protected.json` được tạo lại sau khi rà soát; khác biệt
chỉ gồm file chat mới và `Core/View.php`, `Middleware/admin.php`, `includes/admin/header.php`.
Chi tiết: [giai đoạn 24](MVC-PHASE-24.md).

### Bước A.1 (cập nhật test giỏ hàng guest)

Kết quả sau A.1: harness 1684/1684, cộng các suite 2298/2298.

Bước A.1 chỉ sửa test, không sửa mã chức năng. Các test viết trước giai đoạn
customer-purchase-access được cập nhật theo hành vi hiện hành:

- Guest: mọi trang/thao tác giỏ hàng, checkout, order-success bị chuyển tới đăng nhập (302),
  không tạo đơn, không giữ giỏ ẩn danh. Admin vào cart/checkout/lịch sử đơn storefront nhận 403.
- Luồng mua hàng chạy bằng customer đăng nhập; fixture session đặt `cart_owner` giống
  `Authenticate::requireCustomer(true)`/login (storefront-product-mvc, cart-mvc, checkout-mvc,
  storefront-favorites).
- Login bỏ giỏ ẩn danh, token CartCsrf cũ không dùng lại được; logout xóa toàn bộ session.
- Đơn guest lịch sử (user_id NULL) được chèn vào DB tạm để giữ kiểm tra Admin "Khách vãng lai";
  kiểm tra hủy đơn/hoàn kho dùng đơn customer mới đặt; IDOR kiểm tra bằng customer thứ hai (404).
- auth-mvc: navbar customer hiển thị menu "Tài khoản"; tên được kiểm tra escape tại trang hồ sơ.
- storefront-product-catalog: bộ lọc không hợp lệ vẫn có `#catalog-results` với `data-total="0"`
  nhưng không hiện số lượng/sản phẩm và có đúng một thông báo lỗi.
- `tests/fixtures/storefront-ui-protected.json` (ảnh chụp SHA256 của backend, Admin, ảnh upload,
  entrypoint) được tạo lại làm mốc mới vì các giai đoạn 16–23 đã thay đổi hợp lệ các nhóm file
  này. Mỗi giai đoạn sau sửa backend/entrypoint, hoặc khi thêm/xóa ảnh upload, cần tạo lại
  ảnh chụp sau khi rà soát thay đổi.

Lượt trước (sau 23.5): product-management sao chép thêm bảng xe; dashboard-mvc/checkout-mvc dùng
ký hiệu "đ"; storefront-addresses đặt cart_owner trong fixture; final-handover kỳ vọng guest vào
cart/checkout/order-success bị chuyển tới đăng nhập (302).

Đã quan sát lỗi môi trường khi Apache/MySQL chưa chạy và khởi động dịch vụ trước test.
Các test trên DB cô lập không chứng minh giao diện trực quan desktop/mobile hoặc tải
đồng thời lớn. Auth/customer/Admin được kiểm tra bằng PHP built-in server cô lập; không
dùng tài khoản thật để tự đăng nhập trên website hiện hành.
