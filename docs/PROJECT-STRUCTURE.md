# Cấu trúc dự án hiện hành

```text
MotoParts/
  index.php                 chuyển hướng vào scr, không chứa nghiệp vụ
  .htaccess                 tắt listing, chặn metadata/tài liệu/test qua HTTP
  README.md
  database/                 database-schema.sql (13 bảng, chỉ cấu trúc); file .sql khác ở đây
                            (bản export có dữ liệu) bị .gitignore bỏ qua, không lên Git
  docs/                     tài liệu chính, không phải runtime
    lich-su/                tài liệu từng giai đoạn MVC-PHASE-*.md và báo cáo suite cũ;
                            mục lục ở lich-su/README.md; giai đoạn mới viết tại đây
    migrations/             (tạo lại khi cần) file migration cho lần đổi schema sau;
                            các file cũ đến giai đoạn 59 đã bỏ
  tests/                    CLI harness và các suite cô lập
    fixtures/               ảnh chụp SHA256 storefront-ui-protected.json
  tools/build-handover.ps1  đóng gói ZIP bàn giao
  thesis/                   tài liệu luận văn, không đưa vào ZIP
  scr/
    index.php               trang chủ
    pages/                  9 entrypoint storefront
    actions/                7 entrypoint thao tác storefront
    admin/                  12 entrypoint Admin
      assets/product-form.js
      assets/adminlte/      chỉ giữ 5 file: LICENSE, css/adminlte(.min).css,
                            js/adminlte(.min).js
    assets/                 CSS, JavaScript, vendor Bootstrap/Icons, ảnh sản phẩm công khai
    frontend/
      .htaccess             chặn HTTP trực tiếp
      Views/
        storefront/         home, products, auth, cart, checkout, orders
        admin/              dashboard, categories, products, customers, orders
      includes/
        storefront/         header, navbar, footer
        admin/              header/sidebar, footer, pagination
    backend/
      .htaccess             chặn HTTP trực tiếp
      bootstrap.php         autoload namespace MotoParts\App
      Controllers/          Storefront và Admin
      Models/               các truy vấn dữ liệu
      Services/             AuthService, CartService, CheckoutService
      Middleware/           Authenticate, RequireRole, bridge admin.php
      Core/                 View, AuthCsrf, CartCsrf, OrderStatus
      Support/Admin/        7 helper nghiệp vụ/validation/upload
      config/database.php   nguồn kết nối MySQLi duy nhất
```

scr/app, scr/includes, scr/admin/includes và scr/config đã không còn tồn tại khi
xác minh. Không còn wrapper tương thích. admin/auth.php, admin/navbar.php và
test_database.php đã nghỉ; URL chức năng không đổi. Bridge backend/Middleware/admin.php
vẫn cần để khởi tạo quyền/conn/baseUrl cho các helper Admin, không phải bản sao auth.

Không di chuyển hoặc chỉnh sửa thesis, vendor, metadata Git hay ảnh upload người dùng.
Không dùng vị trí trong tài liệu lịch sử để tạo bản code thứ hai.

## URL

Base XAMPP: http://localhost/cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master/scr/

- pages: products.php, product-detail.php?id=..., login.php, register.php, cart.php,
  checkout.php, order-success.php, my-orders.php, order-detail.php?id=....
- actions: add_cart.php, update_cart.php, remove_cart.php, login.php, register.php,
  logout.php, checkout.php. Thao tác ghi được Controller kiểm tra POST/CSRF.
- admin: index.php, categories.php, category-form.php, save-category.php, products.php,
  product-form.php, save-product.php, customers.php, customer-detail.php, orders.php,
  order-detail.php, update-order.php.

Assets giữ /scr/assets và /scr/admin/assets/adminlte. Không truy cập trực tiếp
frontend/backend để mở UI. [Cài đặt](INSTALLATION-XAMPP.md) giải thích base URL cố định.
