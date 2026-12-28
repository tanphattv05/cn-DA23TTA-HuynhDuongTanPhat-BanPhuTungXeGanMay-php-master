# Giai đoạn 37 — Toàn bộ website bằng tiếng Việt (kể cả cảnh báo của trình duyệt)

Mọi chữ người dùng nhìn thấy hoặc nghe thấy ở storefront và trang quản trị đều bằng tiếng Việt, không phụ thuộc ngôn
ngữ của trình duyệt. Phạm vi:

- nội dung, tiêu đề, menu, nút, nhãn, placeholder, title, aria-label, chữ ẩn cho trình đọc màn hình, alt, `<title>`;
- thông báo PHP và JSON;
- thông báo kiểm tra form của trình duyệt;
- trang lỗi.

Không đổi giá trị enum lưu trong DB, không sửa file vendor. DB thật không bị ghi.

## Bước 1 — Rà soát

Rà soát bằng suite mới `tests/vietnamese-ui.php`. Suite dựng bản sao cô lập (mọi bảng lấy từ schema DB thật, dữ liệu
mẫu, server PHP tạm) rồi duyệt **53 trang / endpoint** với 3 phiên: khách, khách hàng, quản trị (danh sách trang ở
phần Kiểm thử).

- **Chữ được lấy:** chữ hiển thị (bỏ script/style), `<title>`, nhãn nút, placeholder, title, aria-label, alt; chuỗi trong
  JSON; chuỗi chữ trong JS của site.
- **Chữ được loại trước khi so:** dữ liệu lấy từ DB và ngoại lệ (tên riêng). Giá trị dạng mã (`completed`, `admin`…)
  vẫn được kiểm tra, vì chúng không phải dữ liệu hiển thị.
- **Cách so:** đối chiếu danh sách từ cấm theo ranh giới từ.
- **Lượt rà rộng hơn:** liệt kê mọi từ chỉ gồm chữ không dấu trên tất cả các trang để đọc tay; tìm thêm được "website".
- **Lượt quét DOM thật** trong trình duyệt (sau khi mọi script đã chạy) phát hiện chữ tiếng Anh do thư viện AdminLTE chèn
  lúc chạy.

### Chuỗi trong code (đã dịch)

| File:dòng | Chuỗi cũ | Chuỗi mới | Trang |
|---|---|---|---|
| `includes/storefront/navbar.php:51` | aria-label "Mở menu" | "Mở danh mục điều hướng" | mọi trang storefront |
| `includes/storefront/chat-widget.php:12` | "Đăng nhập để chat với cửa hàng" | "Đăng nhập để nhắn tin với cửa hàng" | storefront (khách) |
| `includes/storefront/chat-widget.php:24, 29` | "Chat với cửa hàng" | "Nhắn tin với cửa hàng" | storefront (khách hàng) |
| `includes/storefront/chat-widget.php:30` | aria-label "Đóng khung chat" | "Đóng khung nhắn tin" | storefront |
| `includes/storefront/chat-widget.php:41` | "Cần bật JavaScript để sử dụng chat." | "Cần bật JavaScript để nhắn tin với cửa hàng." | storefront |
| `Controllers/Storefront/ChatController.php:15` | "Chức năng chat chưa khả dụng…" | "Chức năng nhắn tin chưa khả dụng…" | JSON chat |
| `Controllers/Storefront/ChatController.php:38` | "Vui lòng đăng nhập để chat với cửa hàng." | "Vui lòng đăng nhập để nhắn tin với cửa hàng." | JSON chat (401) |
| `Controllers/Storefront/ChatController.php:39` | "Chỉ khách hàng được sử dụng chat." | "Chỉ khách hàng được sử dụng chức năng nhắn tin." | JSON chat (403) |
| `Controllers/Admin/MessageController.php:14` | "Chức năng chat chưa khả dụng…" | "Chức năng nhắn tin chưa khả dụng…" | Quản trị — tin nhắn |
| `assets/js/chat-widget.js:77` | "…đăng nhập lại để chat." | "…đăng nhập lại để nhắn tin." | storefront (JS) |
| `assets/js/chat-widget.js:78` | "Bạn không có quyền sử dụng chat." | "Bạn không có quyền sử dụng chức năng nhắn tin." | storefront (JS) |
| `assets/js/admin-chat.js:67` | "Phiên đăng nhập Admin đã hết…" | "Phiên đăng nhập quản trị đã hết…" | Quản trị (JS) |
| `includes/admin/header.php:45` | aria-label "Ẩn hoặc hiện menu" | "Ẩn hoặc hiện thanh bên" | mọi trang quản trị |
| `includes/admin/header.php:52` | "Xem website" | "Xem trang bán hàng" | mọi trang quản trị |
| `includes/admin/header.php:88` | "MotoParts Admin" | "MotoParts Quản trị" | mọi trang quản trị |
| `includes/admin/header.php:136` | "WEBSITE" (tiêu đề nhóm sidebar) | "KHÁC" | mọi trang quản trị |
| `Views/admin/dashboard/index.php:14` | "…các đơn hiện có trạng thái completed…" | "…trạng thái Đã hoàn thành…" | Tổng quan |
| `Views/admin/dashboard/index.php:26` | "đơn completed" | "đơn đã hoàn thành" | Tổng quan |
| `Views/admin/dashboard/index.php:27` | "Không có đơn completed…" | "Không có đơn đã hoàn thành…" | Tổng quan |
| `Views/admin/dashboard/index.php:31` | "Số đơn completed" | "Số đơn đã hoàn thành" | Tổng quan |
| `Views/admin/dashboard/index.php:42` | "Top 10 sản phẩm bán chạy" | "10 sản phẩm bán chạy nhất" | Tổng quan |
| `Views/admin/dashboard/index.php:44` | "…đơn completed…; Top 10 tổng hợp cả khoảng ngày." | "…đơn đã hoàn thành…; danh sách 10 sản phẩm bán chạy nhất tổng hợp cả khoảng ngày." | Tổng quan |
| `Views/storefront/checkout/index.php:150` | "**COD** / Phương thức thanh toán: Thanh toán khi nhận hàng." | "**Thanh toán khi nhận hàng** / Bạn trả tiền mặt cho nhân viên giao hàng khi nhận hàng." | Thanh toán |
| `assets/js/money.js:9`, `backend/Core/Money.php:17` | lỗi "Amount must be numeric." | "Số tiền phải là số." | (lỗi lập trình) |
| `Views/admin/products/form.php:33` | `<input type="file">` (chữ của trình duyệt) | nút "Chọn tệp" + "Chưa chọn tệp" / tên tệp | Quản trị — sản phẩm |
| `Views/storefront/auth/register.php:61`, `checkout/index.php:67` | ô SĐT có `pattern`, không có câu riêng | `data-error-pattern="Số điện thoại phải gồm 9 đến 11 chữ số."` | Đăng ký, thanh toán |

### Chữ của thư viện và trình duyệt (ghi đè, không sửa vendor)

| Nguồn | Chữ tiếng Anh | Cách xử lý |
|---|---|---|
| Trình duyệt — kiểm tra form | "Please fill out this field.", "Value must be greater than or equal to 1.", "Please include an '@'…", "Please match the requested format.", "Please lengthen this text…" | `assets/js/form-validation-vi.js`: bắt `invalid`, đặt `setCustomValidity` tiếng Việt. |
| Trình duyệt — ô chọn tệp | nút và dòng "chưa có tệp" theo ngôn ngữ máy | Ẩn ô gốc (vẫn Tab tới, vẫn gửi form), hiện nút "Chọn tệp" và tên tệp tiếng Việt. |
| AdminLTE `adminlte.js` (chạy lúc trang tải) | "(required)" ẩn trong nhãn ô bắt buộc | `form-validation-vi.js` chạy trước, đặt sẵn `.required-indicator` " (bắt buộc)"; AdminLTE thấy đã có nên bỏ qua. |
| AdminLTE | liên kết "Skip to main content", "Skip to navigation" | Header admin đặt sẵn `.skip-links` "Bỏ qua, đến nội dung chính" / "Bỏ qua, đến thanh điều hướng". |
| AdminLTE | aria-label "Navigation 1…" trên thanh điều hướng chưa có nhãn | Gắn sẵn aria-label "Điều hướng". |
| AdminLTE | đọc "Error in …: <thông báo>" khi ô không hợp lệ | Gắn lớp `disable-adminlte-validations` cho ô nhập (cơ chế có sẵn của AdminLTE); trình duyệt vẫn hiện thông báo tiếng Việt. |
| Apache | trang 403 / 404 / 500 mặc định ("Not Found", "Forbidden"…) | Trang lỗi tiếng Việt `scr/errors/{403,404,500}.html` + `ErrorDocument` trong `.htaccess` gốc. |

Đã có sẵn, không cần sửa:

- `<html lang="vi">` ở mọi layout (storefront, admin, trang lỗi mới);
- nhãn trạng thái đơn qua `order_status_labels()` (Chờ xác nhận, Đã xác nhận, Đang giao hàng, Đã hoàn thành, Đã hủy);
- aria-label "Đóng bộ lọc" của nút đóng Bootstrap.

Không có `alert` / `confirm` / `prompt`, email hệ thống hay file tải về. Trang đăng nhập admin dùng chung trang đăng
nhập storefront.

## Ngoại lệ được giữ

| Ngoại lệ | Lý do |
|---|---|
| "MotoParts" | Tên cửa hàng. |
| Honda, Yamaha, Suzuki, NGK, Denso, GS, Bando, Motul…; tên sản phẩm, dòng xe | Tên riêng / dữ liệu lấy từ DB. |
| "Email" | Từ đã Việt hóa phổ biến. |
| ₫, %, MB, byte, "20 triệu điểm ảnh" | Ký hiệu, đơn vị. |
| JPEG, PNG, WebP | Tên định dạng tệp (tên riêng). |
| "JavaScript" (dòng `<noscript>`) | Tên công nghệ. |
| "Enter", "Shift" (gợi ý trong ô nhắn tin) | Tên phím in trên bàn phím. |
| "dd/mm/yyyy" (placeholder ô ngày) | Mẫu ngày chuẩn đã chốt ở giai đoạn 36. |
| Dữ liệu người dùng nhập, email | Dữ liệu. |
| Tên biến/hàm/lớp CSS, tham số URL, enum trong DB, `error_log`, chú thích code | Không hiển thị cho người dùng. |

## Bước 2 — Thông báo kiểm tra form

`scr/assets/js/form-validation-vi.js` được nạp ở footer storefront và footer admin (bản local, `defer`). Tên trường lấy
từ `<label>` (bỏ "*", ":", "(bắt buộc)"), nếu không có thì từ aria-label hoặc placeholder. Số được định dạng kiểu Việt
(1.000).

| Trường hợp (`validity`) | Thông báo |
|---|---|
| valueMissing — ô chữ / số | Vui lòng nhập <tên trường>. |
| valueMissing — ô chọn | Vui lòng chọn <tên trường>. |
| valueMissing — checkbox / radio / tệp | Vui lòng đánh dấu ô này. / Vui lòng chọn một mục. / Vui lòng chọn tệp. |
| rangeUnderflow / rangeOverflow | <Tên trường> phải lớn hơn hoặc bằng <min>. / … nhỏ hơn hoặc bằng <max>. |
| stepMismatch | <Tên trường> phải là số nguyên. (bước khác 1: … phải là bội số của <step>.) |
| tooShort / tooLong | <Tên trường> phải có ít nhất <n> ký tự. / … chỉ được tối đa <n> ký tự. |
| typeMismatch | Email không hợp lệ, ví dụ: ten@email.com. / Đường dẫn không hợp lệ. |
| patternMismatch | `data-error-pattern` hoặc `title` của ô; nếu không có: <Tên trường> không đúng định dạng. |
| badInput | Vui lòng nhập số. |

- **Gõ lại:** khi gõ lại (`input` / `change`) thì xóa thông báo tùy chỉnh để trình duyệt kiểm tra lại.
- **Ô giá (35.1) và ô ngày (36):** là ô chữ không có `pattern`, nên phía trình duyệt chỉ có "Vui lòng nhập …"; thông báo
  định dạng của chúng vẫn là câu tiếng Việt của server ở giai đoạn đó.
- **Server** vẫn kiểm tra cuối và trả lỗi tiếng Việt.

## File

| File | Thay đổi |
|---|---|
| `scr/assets/js/form-validation-vi.js` | **Mới**: thông báo kiểm tra form, ô chọn tệp, dấu hiệu cho AdminLTE. |
| `scr/assets/css/form-controls.css` | **Mới**: ô chọn tệp tiếng Việt. |
| `scr/errors/403.html`, `404.html`, `500.html` | **Mới**: trang lỗi tiếng Việt. |
| `.htaccess` (gốc) | Thêm `ErrorDocument 403/404/500`; giữ `Options -Indexes` và `RedirectMatch 403`. |
| `scr/frontend/includes/storefront/{navbar, chat-widget, footer}.php` | Dịch chuỗi; nạp `form-validation-vi.js`. |
| `scr/frontend/includes/admin/{header, footer}.php` | Dịch chuỗi; liên kết bỏ qua tiếng Việt; nạp `form-controls.css`, `form-validation-vi.js`. |
| `scr/frontend/Views/admin/{dashboard/index, products/form}.php` | Dịch chuỗi; ô chọn tệp tiếng Việt. |
| `scr/frontend/Views/storefront/{checkout/index, auth/register}.php` | Bỏ "COD"; thông báo riêng cho ô số điện thoại. |
| `scr/backend/Controllers/Storefront/ChatController.php`, `Admin/MessageController.php`, `Core/Money.php` | Dịch thông báo. |
| `scr/assets/js/{chat-widget, admin-chat, money}.js` | Dịch thông báo. |
| `tests/vietnamese-ui.php`, `tests/vietnamese-ui-browser.mjs` | **Suite mới** (quét HTML / JSON / JS và trình duyệt tiếng Anh). |
| `tests/apache-security.php` | +2 kiểm tra trang lỗi tiếng Việt trên Apache thật. |
| `tests/storefront-admin-chat.php` | 3 kiểm tra so chuỗi có "chat" đổi sang chuỗi mới. |
| `tests/money-format.php` | Phép quét JS cho phép `form-validation-vi.js` dùng `Intl.NumberFormat` để định dạng số (không chứa ₫). |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng các file `scr` đã sửa / thêm thuộc nhóm được bảo vệ. |

## Kiểm thử

Mỗi lệnh chạy một lần. PHP lint 178/178, `node --check` 14/14, `git diff --check` đạt.

| Kiểm thử | Trước (36) | Sau (37) |
|---|---|---|
| vietnamese-ui.php `--isolated` (mới) | — | **56/56** |
| `vietnamese-ui.php --isolated --browser` (PHP / trình duyệt tiếng Anh) | — | **57 / 49** |
| apache-security.php | 13/13 | **15/15** |
| final-handover.php `--isolated` | 485/485 | **492/492** |
| architecture-finalization, money-format, date-format, các suite khác | không đổi | không đổi (money-format 68/68) |
| **Tổng các suite** | 2964/2964 | **3029/3029** |
| `--navbar-browser`, `--favorites-browser`, `--browser` bộ chọn xe, `--chat-browser` | 1855/450, 1855/468, 94/74, 27 | không đổi |

Lượt chạy toàn phần có money-format báo 2 lỗi, đều ở phép quét "định dạng tiền trong JS". Lý do là `form-validation-vi.js`
dùng `Intl.NumberFormat` để viết số trong thông báo. Đã điều chỉnh phép quét (file này được phép dùng nhưng không được
chứa ₫) và chạy lại money-format: 68/68. Các suite khác đã đạt ngay trong lượt đó.

**vietnamese-ui (56):**

- **53 trang / endpoint:**
  - **Khách:** trang chủ, sản phẩm (thường, lọc xe, 0 kết quả, bộ lọc sai), chi tiết (thường, hết hàng, không tồn tại),
    đăng nhập, đăng ký, JSON chat.
  - **Khách hàng:** trang chủ, chi tiết, giỏ hàng, thanh toán, đặt hàng thành công, đơn hàng, chi tiết đơn (của mình và
    không phải của mình), yêu thích, hồ sơ, sổ địa chỉ, JSON chat (thường, tham số sai), trang quản trị bị từ chối.
  - **Quản trị:** tổng quan (thường, theo tháng, bộ lọc sai), đơn hàng (thường, bộ lọc sai), chi tiết đơn, sản phẩm
    (danh sách, thêm, sửa), danh mục (danh sách, thêm, sửa), khách hàng, chi tiết khách hàng, tin nhắn, hội thoại,
    JSON tin nhắn, hãng xe, dòng xe, sửa hãng, sửa dòng xe, giỏ hàng và JSON chat bị từ chối.
  - Mỗi trang: `lang="vi"`, 0 từ tiếng Anh.
- **POST chat** không hợp lệ: thông báo tiếng Việt.
- **Chuỗi chữ trong JS** của site (bỏ chú thích, bộ chọn, tên lớp CSS): 0 từ tiếng Anh.
- **Trang lỗi:** 3 trang lỗi tiếng Việt được khai báo `ErrorDocument`; bảo vệ `.htaccess` cũ còn nguyên.
- **Layout:** cả hai layout nạp `form-validation-vi.js`; mọi `<html>` trong `scr` có `lang="vi"`.
- **Danh sách từ cấm:** danh sách tối thiểu của yêu cầu. Lượt quét DOM thật trong trình duyệt thêm "skip",
  "navigation", "main", "content".

**Trình duyệt tiếng Anh (49):**

- **Xác nhận trình duyệt đang tiếng Anh:** Edge chạy `--lang=en-US`, `Accept-Language: en-US`; `navigator.language` là
  en-US và thông báo mặc định là tiếng Anh ("Value must be greater than or equal to 1.").
- **Mỗi trường hợp** in cả thông báo mặc định (tiếng Anh) và thông báo sau khi script xử lý (tiếng Việt). Sửa lại giá
  trị hợp lệ thì form hợp lệ.
  - **Chi tiết sản phẩm:** số lượng 0 / 9 (vượt tồn 8) / 1,5 / trống.
  - **Đăng ký:** để trống, email sai, SĐT sai, mật khẩu 3 ký tự (gõ thật).
  - **Đăng nhập:** trống, email sai.
  - **Giỏ hàng:** -1, 99.
  - **Thanh toán:** địa chỉ trống, SĐT sai.
  - **Hồ sơ, sổ địa chỉ:** ô bắt buộc trống.
  - **Quản trị sản phẩm:** tên trống, chưa chọn danh mục, tồn kho -1 / 1,5; ô chọn tệp hiện "Chọn tệp" / "Chưa chọn tệp",
    chọn tệp thì hiện tên tệp.
  - **Quản trị danh mục:** tên trống. **Quản trị dòng xe:** chưa chọn hãng.
- **Quét DOM thật trên 15 trang** sau khi script chạy, gồm cả chữ ẩn và thuộc tính: 0 từ tiếng Anh.
- Không lỗi console.

**Apache thật (+2):** đường dẫn không tồn tại → 404 với trang "Không tìm thấy trang"; `backend/config/database.php` → 403
với trang "Không có quyền truy cập"; không còn "Not Found" / "Forbidden".

## Ảnh chụp (Edge để tiếng Anh)

Bóng thông báo của trình duyệt là giao diện của trình duyệt, không nằm trong ảnh chụp trang ở chế độ headless. Vì vậy
test thêm một khung chú thích ghi đúng `validationMessage` của ô ngay dưới ô đó.

| | |
|---|---|
| Chi tiết sản phẩm — số lượng 0 | *(ảnh minh họa `trinh-duyet-tieng-anh-so-luong-0.png` đã xóa)* |
| Đăng ký — để trống | *(ảnh minh họa `trinh-duyet-tieng-anh-dang-ky-trong.png` đã xóa)* |
| Đăng ký — email sai | *(ảnh minh họa `trinh-duyet-tieng-anh-email-sai.png` đã xóa)* |
| Quản trị — ô chọn tệp | *(ảnh minh họa `trinh-duyet-tieng-anh-o-chon-tep.png` đã xóa)* |
| Quản trị — bảng tổng quan | *(ảnh minh họa `trinh-duyet-tieng-anh-tong-quan.png` đã xóa)* |

## Hạn chế

- **Phạm vi quét:** bộ quét so theo danh sách từ cấm và một lượt rà tay các từ không dấu; một từ tiếng Anh hiếm ngoài
  danh sách vẫn có thể lọt nếu chỉ xuất hiện ở trang chưa được duyệt.
- **Bóng thông báo** hiển thị theo kiểu của trình duyệt (chỉ chữ là tiếng Việt).
- **Lỗi 500 do PHP tạo** (không qua Apache) không dùng `ErrorDocument`; các Controller đã tự trả trang lỗi tiếng Việt
  (503) như trước.

## Checklist XAMPP

- Không cần migration. `.htaccess` gốc có thêm `ErrorDocument` (XAMPP mặc định `AllowOverride All`).
- Mở `.../scr/khong-co.php` → trang "Không tìm thấy trang" tiếng Việt.
- Đặt trình duyệt sang tiếng Anh, thử số lượng 0 ở trang sản phẩm, email sai ở đăng ký → thông báo tiếng Việt.
