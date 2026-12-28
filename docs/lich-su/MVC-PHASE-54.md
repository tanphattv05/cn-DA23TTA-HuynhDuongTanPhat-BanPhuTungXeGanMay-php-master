# Giai đoạn 54 — Sau thao tác ở trang quản trị thì quay về đúng trang đang xem

**Trước đây:** đang ở `vehicles.php?type=models&q=&parent=0&page=2`, bấm "Ẩn" dòng Wave Alpha thì bị chuyển về trang 1.
Trang Sản phẩm và Danh mục cũng vậy: bấm "Sửa" ở trang 2 rồi lưu thì về trang 1, mất từ khóa tìm kiếm và bộ lọc.

**Nay:** sau mọi thao tác, kể cả khi có lỗi, website quay về đúng trang đang xem, giữ từ khóa, bộ lọc và số trang. Thông
báo (đã ẩn / đã hiện / đã lưu / đã xóa / lỗi) vẫn hiện sau khi chuyển trang.

## Các trang đã kiểm tra

| Trang | Có phân trang + thao tác | Trước giai đoạn 54 | Xử lý |
|---|---|---|---|
| Hãng xe / Dòng xe (`vehicles.php`) | Có: Ẩn/Hiện, Sửa/Lưu, Xóa, Thêm | Về trang 1, mất `q`, `parent`, `page` | **Sửa** |
| Sản phẩm (`products.php`) | Có: Thêm, Sửa → Lưu | Về trang 1, mất `q`, `category`, `page` | **Sửa** |
| Danh mục (`categories.php`) | Có: Thêm, Sửa → Lưu | Về trang 1, mất `q`, `page` | **Sửa** |
| Đơn hàng (`orders.php`): cập nhật trạng thái | Có | Đã đúng: form gửi `return_to=list` + `list_context[...]`, controller dựng lại bằng `order_list_return_path()` | Giữ nguyên |
| Khách hàng (`customers.php`) | Không có nút POST (chỉ tìm kiếm và "Xem chi tiết") | Không bị lỗi này | Giữ nguyên |

## Cách làm: hàm dùng chung `scr/backend/Support/Admin/return-state.php`

| Hàm | Việc làm |
|---|---|
| `admin_return_state($source, $rules)` | Lọc trạng thái theo allowlist từng trang |
| `admin_return_path($page, $state)` | Dựng `trang.php?…` bằng `http_build_query`; tên trang do controller ghi cứng |
| `admin_return_inputs($state)` | In các input ẩn `return[key]`, đã escape |
| `admin_form_url($page, $id, $state)` | Link "Thêm" / "Sửa" tới form, mang theo `return[...]` |

**Quy tắc lọc của `admin_return_state()`:**
- `page`: số nguyên ≥ 1. Trang 1 bị bỏ khỏi URL.
- `parent`, `category`: số nguyên ≥ 1; 0 hoặc rỗng nghĩa là "tất cả" và bị bỏ.
- `q`: chuỗi UTF-8, không ký tự điều khiển (CR/LF…), cắt tối đa 100 ký tự (Xe, Danh mục) hoặc 255 ký tự (Sản phẩm, giống
  ô tìm kiếm).
- Khóa lạ, mảng, URL hay `return` là chuỗi đều bị bỏ.
- Đích chuyển hướng luôn là `$baseUrl/admin/<trang cố định>`, không nhận URL hay tên trang từ request.

**Tên input:** trạng thái gửi qua `return[q]`, `return[parent]`, `return[page]`. Có tiền tố `return[...]` vì form
"Thêm/Sửa dòng xe" đã dùng ô `parent` để chọn hãng của dòng xe. Còn `type` lấy từ ô `type` sẵn có của form, chỉ nhận
`brands` / `models`. Riêng `parent` chỉ dùng cho `models`.

**Xóa làm trang hiện tại trống:** trước khi chuyển hướng, controller đếm lại số trang theo cùng bộ lọc và lùi `page` về
trang cuối còn dữ liệu. Ví dụ xóa bản ghi cuối cùng của trang 2 thì về trang 1. Sản phẩm và Danh mục cũng lùi trang như
vậy khi sửa làm bản ghi rời khỏi bộ lọc.

## Luồng MVC

**Hãng / Dòng xe:**
- `VehicleController::index()` dựng `$returnState` (q, parent, page sau khi kẹp) cho view.
- View thêm `return[...]` vào form Lưu, form Ẩn/Hiện và form Xóa. Link "Sửa" và "Thêm mới" giữ `q`, `parent`, `page`.
- `save()` gọi `returnPath()`, rồi chuyển hướng về `vehicles.php?type=…&q=…&parent=…&page=…`.

**Sản phẩm, Danh mục:**
- `index()` truyền `$returnState`. Link "Sửa" / "Thêm" tới form mang `return[...]`.
- `form()` đọc `$_GET['return']`, in input ẩn, và nút "Quay lại" về đúng trang.
- `save()` thành công thì về `products.php?…` / `categories.php?…` (kèm lùi trang nếu cần).
- Lỗi kiểm tra dữ liệu thì về lại form, vẫn giữ `return[...]`.

Không SQL mới trong view, không đổi Model, không đổi schema. Flash dùng session như cũ.

## File tạo / sửa

| File | Thay đổi |
|---|---|
| `scr/backend/Support/Admin/return-state.php` | **Mới**: 4 hàm dùng chung |
| `scr/backend/Controllers/Admin/VehicleController.php` | `RETURN_RULES`, `$returnState` cho view, `returnPath()` (allowlist + lùi trang) |
| `scr/backend/Controllers/Admin/ProductController.php` | `RETURN_RULES`, `$returnState` ở danh sách/form, `listPath()`, form lỗi giữ `return` |
| `scr/backend/Controllers/Admin/CategoryController.php` | Như Sản phẩm |
| `scr/frontend/Views/admin/vehicles/index.php` | `return[...]` trong 3 loại form; link Sửa / Thêm mới giữ trạng thái |
| `scr/frontend/Views/admin/products/index.php`, `products/form.php` | Link Sửa / Thêm sản phẩm; input ẩn; nút Quay lại |
| `scr/frontend/Views/admin/categories/index.php`, `categories/form.php` | Link Sửa / Thêm danh mục; input ẩn; nút Quay lại |
| `tests/admin-return-state.php` | **Test mới** |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại snapshot. So trực tiếp với file: khác đúng 9 file trên và 100 ảnh `sp-*.jpg` của giai đoạn 50 |
| `docs/TESTING.md`, `docs/lich-su/README.md` | Tài liệu |

### Chuyển test sang tên bảng giai đoạn 51

Để chạy được các test cũ liên quan, phần SQL trong test được đổi sang tên bảng tiếng Việt. Chỉ đổi tên bảng; nội dung
kiểm tra giữ nguyên, không xóa test nào:

- **Harness:**
  - `product-management.php`: danh sách bảng sao chép;
  - thêm hàm `phase51_table_names()` để áp file migration cũ (lịch sử, giữ nguyên) vào DB test với tên mới.
- **Các test nạp qua harness:**
  - `category-management`, `category-mvc`, `customer-management`, `admin-order-detail`, `admin-order-list`;
  - `product-mvc`, `dashboard-mvc`, `storefront-product-mvc`, `cart-mvc`, `checkout-mvc`, `auth-mvc`;
  - `storefront-order-mvc`, `architecture-finalization` (danh sách 13 bảng của schema);
  - `storefront-product-catalog`, `storefront-favorites`, `storefront-product-reviews`.
- **Test chạy riêng:** `admin-vehicles`, `favicon`, `vietnamese-ui`, `admin-dashboard-charts`.

Vẫn còn một số test chạy riêng dùng tên cũ, ví dụ `storefront-addresses`, `storefront-admin-chat`,
`vehicle-compatibility-schema`. Chúng không liên quan đến giai đoạn này.

## Kiểm thử

- `php -l`: không lỗi ở mọi file PHP đã sửa, gồm toàn bộ `tests/*.php`.
- **`tests/admin-return-state.php --isolated`: 39/39 đạt.**

| Nhóm | Nội dung |
|---|---|
| Hãng / Dòng xe | Trang 2 có `return[page]`, `return[parent]` trong cả 5 form; link Sửa / Thêm mới giữ trạng thái |
| | Ẩn ở `q=&parent=0&page=2` → về `?type=models&page=2`, thông báo "Đã ẩn" hiện; Hiện → "Đã hiện lại" |
| | Sửa + Lưu có lọc hãng → về đúng `parent=1&page=2`; thêm trùng tên → về đúng `q` + `page` kèm lỗi |
| | Sai CSRF → về trang 2 kèm lỗi |
| | Xóa khi trang 2 còn bản ghi → ở lại trang 2; xóa bản ghi cuối của trang 2 → về trang 1 |
| | Hãng xe bỏ `parent` |
| An toàn | 8 trường hợp bị bỏ: `return` là URL, `//evil`, số âm, số quá lớn, mảng, chữ, khóa lạ, CR/LF |
| | `q` dài bị cắt 100 ký tự; `q` chứa `&type=` được mã hóa, không ghép chuỗi thô |
| Sản phẩm | Link Sửa / Thêm mang `return`; form có input ẩn và Quay lại đúng trang |
| | Lưu → `products.php?q=SP&page=2` kèm thông báo; lỗi → form giữ `return`; trang quá cuối → trang cuối; URL lạ bị bỏ |
| Danh mục | Link Sửa; form; Lưu → đúng trang kèm thông báo; trùng tên → form giữ `return`; Thêm → đúng trang |

**Test hồi quy (sau khi sửa code):**

| Test | Kết quả |
|---|---|
| `product-management.php --isolated` (toàn bộ harness: danh mục, khách hàng, đơn hàng chi tiết / danh sách, sản phẩm, tổng quan, cửa hàng, giỏ, thanh toán, đăng nhập, kiến trúc, storefront-ui, yêu thích, đánh giá…) | 1856/1856 |
| `admin-vehicles.php --isolated --browser` | 59/59 (trong đó trình duyệt 25/25) |
| `favicon.php --isolated` | 38/38 |
| `vietnamese-ui.php --isolated` | 56/56 |
| `admin-dashboard-charts.php --isolated` | 31/31 |
| `home-navbar-admin.php --isolated` | 50/50 |

DB thật không bị ghi. Mọi test chạy trên `motoparts_test_<ngẫu nhiên>` và tự xóa.

## Checklist XAMPP

1. **Quản trị → Hãng / Dòng xe → Dòng xe:**
   - sang trang 2, bấm "Ẩn" một dòng: vẫn ở trang 2, thấy "Đã ẩn dòng xe…"; bấm "Hiện": vẫn trang 2;
   - chọn lọc hãng, sang trang 2, bấm "Sửa" rồi "Lưu": về đúng trang 2 với bộ lọc đó;
   - xóa dòng xe duy nhất ở trang cuối: về trang trước đó, có thông báo.
2. **Sản phẩm:** tìm từ khóa, sang trang 2, bấm "Sửa", "Lưu sản phẩm": về trang 2 với từ khóa. Bấm "Quay lại" cũng
   về trang 2.
3. **Danh mục:** như Sản phẩm.
4. **Đơn hàng:** lọc, sang trang 2, cập nhật trạng thái: vẫn ở trang 2 (như trước).
