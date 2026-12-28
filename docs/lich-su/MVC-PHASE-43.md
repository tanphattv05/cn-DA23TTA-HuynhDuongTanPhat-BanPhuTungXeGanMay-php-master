# Giai đoạn 43 — Biểu tượng tab trình duyệt (favicon)

Trước đây tab trình duyệt hiện biểu tượng mặc định của XAMPP. Nay mọi trang (cửa hàng, quản trị, trang lỗi) hiện biểu
tượng MotoParts từ bộ icon trong `scr/assets/images/favicon/`. Logo bánh răng trên navbar giữ nguyên; chỉ biểu tượng
tab thay đổi. DB không bị ghi; schema không đổi.

## Thay đổi

### Các thẻ được thêm vào `<head>`

```html
<link rel="icon" href="…/favicon/favicon.ico?v=<sha256>" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="…/favicon/favicon-32.png?v=<sha256>">
<link rel="icon" type="image/png" sizes="16x16" href="…/favicon/favicon-16.png?v=<sha256>">
<link rel="apple-touch-icon" sizes="180x180" href="…/favicon/apple-touch-icon.png?v=<sha256>">
```

- **Đường dẫn:** bắt đầu từ gốc web, `Authenticate::BASE_URL` + `/assets/images/favicon/`. Đây là cách các layout
  đang dùng cho đường dẫn gốc, nên trang ở cấp thư mục nào (`index.php`, `pages/…`, `admin/…`) cũng ra cùng một URL
  đúng.
- **Phiên bản `?v=`:** là sha256 của từng file, giống cách CSS đang làm. Khi thay icon, URL đổi theo nên trình duyệt
  không giữ icon cũ.

### Layout đã thêm

| Layout | Trang dùng layout này | Cách thêm |
|---|---|---|
| `scr/frontend/includes/storefront/header.php` | Mọi trang cửa hàng: trang chủ, sản phẩm, chi tiết, giỏ hàng, thanh toán, yêu thích, đơn hàng, tài khoản, địa chỉ, chat; **trang đăng nhập/đăng ký** (cũng là nơi quản trị đăng nhập); **trang lỗi 403/404 do PHP trả** (`Authenticate::error`) | `require` partial chung |
| `scr/frontend/includes/admin/header.php` | Mọi trang quản trị: tổng quan, sản phẩm, danh mục, dòng xe, khách hàng, đơn hàng, tin nhắn | `require` partial chung |
| `scr/errors/403.html`, `404.html`, `500.html` | Trang lỗi tĩnh do Apache trả (`ErrorDocument`) | Ghi sẵn 4 thẻ; `?v=` là hash viết sẵn, test so với hash file thật |

Đã quét toàn bộ `scr/` (trừ `vendor`): chỉ 5 file trên có `<head>`. Không có trang nào tự viết `<head>` riêng.
Trang quản trị không có trang đăng nhập riêng; quản trị đăng nhập ở `pages/login.php`.

### Partial chung `scr/frontend/includes/favicon.php`

- Có guard `MOTOPARTS_MVC_ENTRY`. Thư mục `frontend/` đã bị `.htaccess` chặn truy cập trực tiếp.
- Tạo URL từ `Authenticate::BASE_URL` và tính `?v=` bằng `hash_file('sha256', …)`.
- Chỉ hiển thị; không truy vấn DB, không đọc request.

### `scr/favicon.ico`

Bản sao đúng từng byte của `favicon/favicon.ico`. Trình duyệt hay tự hỏi `/…/favicon.ico` (ví dụ khi mở một file
không phải HTML) và nay vẫn có icon. Không đặt file nào ngoài `scr/`.

### `.htaccess`

Không cần sửa.

- `.htaccess` gốc chỉ chặn `docs`, `tests`, `.git`… Đường dẫn favicon không khớp quy tắc này.
- Trong `scr/` chỉ có 3 file `.htaccess`: `assets/images/products` (chặn chạy script), `backend`, `frontend`. Không file
  nào chạm tới thư mục favicon hay đuôi `.ico`.
- Apache thật trả `image/x-icon` cho `.ico` và `image/png` cho PNG. Thư mục favicon không liệt kê được file (403, do
  `Options -Indexes`).

## File

| File | Thay đổi |
|---|---|
| `scr/frontend/includes/favicon.php` | **Mới.** Partial 4 thẻ icon. |
| `scr/frontend/includes/storefront/header.php`, `scr/frontend/includes/admin/header.php` | Gọi partial trong `<head>`. |
| `scr/errors/403.html`, `404.html`, `500.html` | Thêm 4 thẻ icon. |
| `scr/favicon.ico` | **Mới.** Bản sao `favicon/favicon.ico`. |
| `scr/assets/images/favicon/*` (8 file) | Bộ icon do người dùng chép vào (không sửa): `favicon.ico` (16/32/48), `favicon-16/32/48/192/512.png`, `apple-touch-icon.png` (180), `logo-motoparts.png`. |
| `tests/favicon.php`, `tests/favicon-browser.mjs` | **Suite mới.** |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng `admin/header.php` và 8 file ảnh favicon mới. |

## Kiểm thử

Suite mới **`tests/favicon.php --isolated [--browser]`**: DB cô lập, bản sao `scr` tạm, PHP built-in server. Ngoài ra
gửi vài GET chỉ đọc tới Apache thật (file tĩnh và một URL không tồn tại); không chạy trang PHP nào trên Apache thật.

- **A. File và mã (7):**
  - đủ 8 file; kích thước PNG đúng; `favicon.ico` chứa 16/32/48;
  - `scr/favicon.ico` giống hệt bản trong thư mục favicon; không có favicon ngoài `scr/`;
  - partial có guard, dùng `BASE_URL` và hash file; cả 2 layout gọi nó trong `<head>`;
  - **quét:** mọi file trong `scr/` có `<head>` đều có thẻ icon, và danh sách các file đó đúng là 5 file;
  - 3 trang lỗi tĩnh có đủ 4 thẻ, `?v=` bằng hash hiện tại của file;
  - `.htaccess` không chặn favicon;
  - logo bánh răng trên navbar giữ nguyên.
- **B. Server cô lập (29):**
  - 27 trang, mỗi trang có đúng 4 thẻ theo đúng thứ tự, với `sizes` và `?v=` đúng:
    - khách: trang chủ, sản phẩm, chi tiết, đăng nhập, đăng ký, sản phẩm không tồn tại (404);
    - khách hàng: giỏ hàng, thanh toán, yêu thích, đơn hàng, tài khoản, địa chỉ, vào trang quản trị (403);
    - quản trị: 11 trang;
    - 3 trang lỗi tĩnh.
  - 4 URL icon trả 200, đúng nội dung file, `image/vnd.microsoft.icon` hoặc `image/x-icon` cho `.ico`, `image/png` cho
    PNG.
  - `/scr/favicon.ico` trả 200.
- **C. Apache thật, chỉ đọc (2):**
  - `/scr/favicon.ico` và các file trong thư mục favicon trả 200 với kiểu ảnh;
  - thư mục favicon trả 403 (không liệt kê); trang 404 tiếng Việt của Apache có đủ 4 thẻ.
- **Trình duyệt (Edge headless, 5)** ở trang chủ, trang quản trị và trang lỗi 404:
  - 4 thẻ nằm trong `<head>`;
  - mỗi icon tải được: ảnh PNG đúng 32×32, 16×16, 180×180;
  - Edge tự xin icon từ thư mục favicon và không bao giờ xin `/favicon.ico` mặc định;
  - không có lỗi console.

  Edge lưu icon tab trong bộ nhớ đệm riêng, nên chỉ trang đầu tiên của hồ sơ mới gửi request. Lần thử đầu của test đòi
  mỗi trang đều phải gửi request và hỏng ở trang thứ hai. Đó là lỗi của test, không phải của web; đã đổi điều kiện.

### Số check

PHP lint 189/189 (trước 187), `node --check` 22/22 (trước 21), `git diff --check` đạt. Toàn bộ suite đạt ngay ở lượt
chạy toàn phần đầu tiên.

| Kiểm thử | Trước (42.2) | Sau (43) |
|---|---|---|
| favicon.php `--isolated` (mới) | — | **38/38** |
| `favicon.php --isolated --browser` (PHP / trình duyệt) | — | **39 / 5** |
| architecture-finalization.php `--isolated` | 1855/1855 | **1856/1856** |
| final-handover.php `--isolated` | 538/538 | **544/544** |
| **Tổng các suite** | 3229/3229 | **3274/3274** |
| `--navbar-browser`; `--favorites-browser` (PHP / trình duyệt) | 1857 / 450; 1857 / 468 | **1858 / 450; 1858 / 468** |
| Các suite và chế độ trình duyệt khác | | không đổi, đều đạt |

architecture-finalization và hai chế độ `--navbar-browser`, `--favorites-browser` tăng 1 check: "Frontend no SQL/POST:
favicon.php". Suite kiến trúc tự sinh check này cho mỗi file trong `frontend`, nên partial mới cũng được kiểm tra.

## Ảnh chụp

Edge headless không có thanh tab. Ảnh được chụp từ một cửa sổ Edge thường (hồ sơ riêng, server cô lập), mở 3 tab:
trang chủ, trang quản trị, trang lỗi 404. Lệnh: `MOTOPARTS_P43_SHOTS=<thư mục> php tests/favicon.php --isolated --browser`.

| | |
|---|---|
| Thanh tab: cả 3 tab hiện biểu tượng MotoParts | *(ảnh minh họa `43-tab-trinh-duyet.png` đã xóa)* |
| Phóng to 3 lần tab đầu tiên | *(ảnh minh họa `43-tab-phong-to.png` đã xóa)* |

## Checklist XAMPP

1. Mở `http://localhost/cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master/scr/`: tab hiện biểu tượng MotoParts
   thay cho biểu tượng XAMPP. Nếu trình duyệt vẫn hiện icon cũ, tải lại trang bằng Ctrl+F5 một lần.
2. Đăng nhập quản trị, mở trang Tổng quan: tab có cùng biểu tượng.
3. Mở một URL không tồn tại (ví dụ `…/scr/khong-co.php`): trang lỗi 404 tiếng Việt có cùng biểu tượng.
4. Mở `…/scr/favicon.ico`: hiện biểu tượng.
5. Navbar vẫn là logo bánh răng "MotoParts".
