# Lịch sử các giai đoạn

Tài liệu từng giai đoạn phát triển và báo cáo kiểm thử theo suite. Đây là nhật ký, không phải
hướng dẫn hiện hành: cấu trúc và cách chạy hiện tại xem [PROJECT-STRUCTURE](../PROJECT-STRUCTURE.md),
[ARCHITECTURE](../ARCHITECTURE.md) và [TESTING](../TESTING.md). Tài liệu của giai đoạn mới viết
vào thư mục này.

Một số số giai đoạn (15, 20, 22.1, 27) không có tài liệu riêng trong thư mục.

## Giai đoạn

| Giai đoạn | Nội dung |
|---|---|
| [1](MVC-PHASE-1.md) | Danh mục Admin |
| [2](MVC-PHASE-2.md) | Sản phẩm Admin |
| [3](MVC-PHASE-3.md) | Khách hàng Admin |
| [4](MVC-PHASE-4.md) | Đơn hàng Admin |
| [5](MVC-PHASE-5.md) | Tổng quan Admin |
| [6](MVC-PHASE-6.md) | Sản phẩm phía khách hàng |
| [7](MVC-PHASE-7.md) | Giỏ hàng storefront |
| [8](MVC-PHASE-8.md) | Thanh toán và tạo đơn |
| [9](MVC-PHASE-9.md) | Đăng ký, đăng nhập, đăng xuất và phân quyền |
| [10](MVC-PHASE-10.md) | Lịch sử đơn hàng khách hàng |
| [11](MVC-PHASE-11.md) | Nền móng frontend/backend và trang chủ |
| [12](MVC-PHASE-12.md) | Chuyển toàn bộ MVC storefront sang frontend/backend |
| [13](MVC-PHASE-13.md) | MVC và layout Admin sang backend/frontend |
| [14 – thiết kế](MVC-PHASE-14-DESIGN.md) | Thiết kế hoàn thiện kiến trúc |
| [14](MVC-PHASE-14.md) | Bàn giao kiến trúc, schema-only, bảo mật Apache |
| [16](MVC-PHASE-16.md) | Nâng cấp giao diện storefront |
| [16.1](MVC-PHASE-16.1.md) | Chẩn đoán hồi quy storefront |
| [17](MVC-PHASE-17.md) | Catalog storefront |
| [17.1](MVC-PHASE-17.1.md) | Tìm kiếm trên navbar storefront |
| [18](MVC-PHASE-18.md) | Sản phẩm yêu thích |
| [19](MVC-PHASE-19.md) | Đánh giá và nhận xét sản phẩm |
| [21.1](MVC-PHASE-21.1.md) | Hồ sơ khách hàng |
| [21.2](MVC-PHASE-21.2.md) | Sổ địa chỉ giao hàng |
| [22.2](MVC-PHASE-22.2.md) | Cảnh báo tồn kho Admin |
| [22.3](MVC-PHASE-22.3.md) | Doanh thu theo thời gian |
| [22.4](MVC-PHASE-22.4.md) | Top sản phẩm bán chạy |
| [23.1](MVC-PHASE-23.1.md) | Thiết kế dữ liệu tương thích xe |
| [23.2](MVC-PHASE-23.2.md) | Quản lý hãng, dòng và đời xe |
| [23.3](MVC-PHASE-23.3.md) | Admin gán xe tương thích cho sản phẩm |
| [23.4](MVC-PHASE-23.4.md) | Bộ chọn hãng → dòng → đời xe |
| [23.5](MVC-PHASE-23.5.md) | Lọc sản phẩm theo xe, xe tương thích ở trang chi tiết |
| [24](MVC-PHASE-24.md) | Chat trực tiếp giữa khách hàng và cửa hàng |
| [25](MVC-PHASE-25.md) | Bộ chọn xe có bước "Loại phụ tùng" |
| [25.2](MVC-PHASE-25.2.md) | Bootstrap và Bootstrap Icons chạy local |
| [26](MVC-PHASE-26.md) | Bỏ đời xe, tương thích theo dòng xe, menu "Sản phẩm" nhiều tầng |
| [26.1](MVC-PHASE-26.1.md) | Xóa khung "Tìm phụ tùng theo xe" ở trang sản phẩm |
| [28](MVC-PHASE-28.md) | Dọn file thừa, gom tài liệu lịch sử vào thư mục này |
| [29](MVC-PHASE-29.md) | Bỏ hãng xe SYM, còn Honda, Yamaha, Suzuki |
| [30A](MVC-PHASE-30A.md) | Mega menu "Sản phẩm": khảo sát, bản xem trước, kế hoạch |
| [30B](MVC-PHASE-30B.md) | Mega menu "Sản phẩm" làm thật, danh mục có số lượng |
| [31](MVC-PHASE-31.md) | Menu "Sản phẩm" 3 bước: hãng xe → dòng xe → loại phụ tùng |
| [32](MVC-PHASE-32.md) | Menu "Sản phẩm" tab hãng xe + lưới dòng xe; chip loại phụ tùng trên trang sản phẩm |
| [33](MVC-PHASE-33.md) | Tìm kiếm sản phẩm gần đúng (không dấu, bỏ dấu cách, theo từng từ, phần đầu chữ) |
| [34](MVC-PHASE-34.md) | Nút "Mua ngay" ở trang chi tiết sản phẩm |
| [35](MVC-PHASE-35.md) | Thống nhất định dạng giá tiền "350.000 ₫" (Money::format, money.js) |
| [36](MVC-PHASE-36.md) | Thống nhất định dạng ngày dd/mm/yyyy (DateFormat, ô nhập ngày, múi giờ Việt Nam) |
| [37](MVC-PHASE-37.md) | Toàn bộ website bằng tiếng Việt (kể cả cảnh báo của trình duyệt) |
| [38](MVC-PHASE-38.md) | Trang chủ có sản phẩm mới, nút quản trị dễ nhìn; 38.2: navbar trở lại dạng chữ, menu "Tài khoản ▾" |
| [39](MVC-PHASE-39.md) | Số điện thoại 10 số (Core\Phone) và mật khẩu 6–64 ký tự (Core\Password) |
| [41](MVC-PHASE-41.md) | Thẻ sản phẩm ở trang yêu thích dùng chung thẻ trang sản phẩm, nút thẳng hàng |
| [42](MVC-PHASE-42.md) | Chi tiết đơn: bấm ảnh/tên sản phẩm để mở trang sản phẩm (quản trị: form sửa); 42.1 thẻ cao đều, bỏ "Quay lại sản phẩm"; 42.2 bỏ nút giỏ trên thẻ, link sản phẩm trong giỏ hàng/thanh toán |
| [43](MVC-PHASE-43.md) | Biểu tượng tab trình duyệt (favicon) cho mọi trang cửa hàng, quản trị và trang lỗi |
| [44](MVC-PHASE-44.md) | Header cửa hàng bám đầu trang: ẩn khi cuộn xuống, hiện khi cuộn lên (không ẩn khi menu mở hoặc bàn phím ở trong header) |
| [44.1](MVC-PHASE-44.1.md) | Bỏ dải thương hiệu đen trên cùng của cửa hàng; navbar là phần trên cùng của trang |
| [44.2](MVC-PHASE-44.2.md) | Bỏ link "Khám phá sản phẩm" ở mục "Sẵn sàng cho chặng đường mới" trên trang chủ |
| [44.3](MVC-PHASE-44.3.md) | Bỏ ô "Số điện thoại" ở trang Đăng ký; tài khoản mới lưu không có số, thêm sau ở Hồ sơ |
| [44.4](MVC-PHASE-44.4.md) | Bỏ nút "Xem trang bán hàng" trên thanh đầu trang quản trị (thanh bên vẫn có "Trang bán hàng") |
| [44.5](MVC-PHASE-44.5.md) | Nút "Lọc", "Xóa bộ lọc" ở trang Quản lý đơn hàng thẳng hàng với các ô nhập |
| [44.6](MVC-PHASE-44.6.md) | Bỏ cột "Điện thoại" ở danh sách Quản lý khách hàng (tìm theo số và trang chi tiết giữ nguyên) |
| [47](MVC-PHASE-47.md) | Nút "Ẩn" / "Hiện" dòng xe (cột `is_hidden`): dòng xe ẩn không hiện ở trang bán hàng, vẫn giữ liên kết sản phẩm |
| [48](MVC-PHASE-48.md) | Biểu đồ trên trang Tổng quan quản trị (Chart.js 4.5.1 cục bộ): doanh thu theo kỳ, 10 sản phẩm bán chạy, đơn theo trạng thái |
| [50](MVC-PHASE-50.md) | File SQL thêm / xóa 100 sản phẩm mẫu kèm ảnh và xe tương thích (`docs/seed/`); người dùng đã import vào DB thật |
| [51](MVC-PHASE-51.md) | Đổi tên 13 bảng CSDL sang tiếng Việt (giữ tên cột); migration đổi tên và hoàn tác |
| [53](MVC-PHASE-53.md) | Bấm vào bất kỳ vị trí nào trên thẻ sản phẩm để mở chi tiết (stretched-link); nút tim chỉ đổi yêu thích, quay về đúng thẻ |
| [54](MVC-PHASE-54.md) | Sau thao tác ở trang quản trị (Hãng / Dòng xe, Sản phẩm, Danh mục) quay về đúng trang đang xem (từ khóa, bộ lọc, số trang) |
| [55](MVC-PHASE-55.md) | Khách hàng tự hủy đơn "Chờ xác nhận" (modal Bootstrap, POST + CSRF), hoàn kho trong một transaction; Admin dùng chung hàm hủy + hoàn kho |
| [56](MVC-PHASE-56.md) | Sửa các mục từ báo cáo rà soát: mã phiên bản CSS/JS trang quản trị, cookie phiên HttpOnly/SameSite, header bảo mật, chặn file .md và progress-report, xóa ảnh cũ khi thay ảnh, footer "Liên hệ", thông báo Hãng / Dòng xe, test cũ sang tên bảng mới |
| [57](MVC-PHASE-57.md) | Khôi phục dải tối "MOTOPARTS — Chăm xe mỗi ngày…" trên navbar như trước giai đoạn 44.1 (tên lấy từ cấu hình cửa hàng, một dòng trên điện thoại, ẩn/hiện cùng header khi cuộn) |
| [58](MVC-PHASE-58.md) | Chuẩn bị bàn giao: đường dẫn gốc tự suy ra (`APP_BASE_URL` trong `backend/config/app.php`), hướng dẫn cài đặt `docs/HUONG-DAN-CAI-DAT.md`, thống kê dữ liệu còn thiếu (chỉ đọc) |
| [59](MVC-PHASE-59.md) | Quản trị chỉ Ẩn/Hiện, không Xóa (hãng xe, dòng xe, sản phẩm, danh mục; ẩn danh mục ẩn luôn sản phẩm, sản phẩm ẩn không mua được), 2 migration `is_hidden`, phân trang quản trị `1 2 3 .. 110 →` |
| [60](MVC-PHASE-60.md) | Hiển thị mã đơn hàng dạng `DH000082` thay cho `#82` (lớp `OrderCode`; không đổi DB, cột id, URL); tìm đơn ở trang quản trị bằng `DH000082`, `dh82`, `#82` |
| [61](MVC-PHASE-61.md) | Mã hiển thị cùng kiểu đơn hàng cho khách hàng `KH000003`, sản phẩm `SP000012`, danh mục `DM000001`, hãng xe `HX000004`, dòng xe `DX000027` (lớp `RecordCode`; không đổi DB, id, URL); tìm khách hàng bằng mã `KH` |
| [62](MVC-PHASE-62.md) | Sửa "Mua ngay" bị dồn đơn: danh sách thanh toán riêng (`checkout_items`, `checkout_source`), "Mua ngay" không thêm vào giỏ; giỏ hàng có ô chọn, chỉ thanh toán và chỉ xóa khỏi giỏ các món đã chọn; mặc định không tick món nào, giữ tick qua Xóa; bỏ nút "Cập nhật giỏ hàng", số lượng tự lưu (`actions/cart-quantity.php`, JSON) |
| [63](MVC-PHASE-63.md) | Bỏ bảng "Sản phẩm cần nhập thêm (tối đa 10)" ở trang tổng quan Admin; giữ hai ô Sản phẩm hết hàng / sắp hết |

## Báo cáo kiểm thử theo suite

Trước đây nằm trong `tests/`; file test `.php` tương ứng vẫn ở `tests/`.

| Báo cáo | Nội dung |
|---|---|
| [PRODUCT-MANAGEMENT](PRODUCT-MANAGEMENT.md) | Quản lý sản phẩm Admin |
| [CATEGORY-MANAGEMENT](CATEGORY-MANAGEMENT.md) | Quản lý danh mục Admin |
| [CUSTOMER-MANAGEMENT](CUSTOMER-MANAGEMENT.md) | Quản lý khách hàng Admin |
| [ADMIN-ORDER-LIST](ADMIN-ORDER-LIST.md) | Bộ lọc danh sách đơn Admin |
| [ADMIN-ORDER-DETAIL](ADMIN-ORDER-DETAIL.md) | Chi tiết đơn hàng Admin |
| [STOREFRONT-PRODUCT-MVC](STOREFRONT-PRODUCT-MVC.md) | Sản phẩm storefront MVC |
| [CART-MVC](CART-MVC.md) | Giỏ hàng MVC |
| [CHECKOUT-MVC](CHECKOUT-MVC.md) | Checkout MVC |
| [AUTH-MVC](AUTH-MVC.md) | Auth MVC (giai đoạn 9) |
| [STOREFRONT-ORDER-MVC](STOREFRONT-ORDER-MVC.md) | Đơn khách hàng (giai đoạn 10) |
| [FRONTEND-FOUNDATION](FRONTEND-FOUNDATION.md) | Nền móng frontend/backend (giai đoạn 11) |
| [STOREFRONT-MIGRATION](STOREFRONT-MIGRATION.md) | Di chuyển storefront (giai đoạn 12) |
| [ADMIN-MIGRATION](ADMIN-MIGRATION.md) | Di chuyển MVC Admin (giai đoạn 13) |
| [ARCHITECTURE-FINALIZATION](ARCHITECTURE-FINALIZATION.md) | Xác minh kiến trúc cuối (giai đoạn 14) |
