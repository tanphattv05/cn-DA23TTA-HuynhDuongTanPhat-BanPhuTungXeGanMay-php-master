# Giai đoạn 44.3 — Bỏ ô "Số điện thoại" ở trang Đăng ký tài khoản

Form "Đăng ký tài khoản" nay chỉ còn Họ và tên, Email, Mật khẩu, Nhập lại mật khẩu. Tài khoản mới được lưu
**không có số điện thoại** (`users.phone = NULL`; cột này vốn cho phép NULL nên không cần sửa schema, không có migration).
Khách hàng thêm số điện thoại sau ở trang Hồ sơ. Ô số điện thoại ở Hồ sơ, Sổ địa chỉ và Thanh toán giữ nguyên quy tắc
giai đoạn 39 (10 chữ số, bắt đầu bằng 0). DB thật không bị ghi.

## Luồng MVC

`pages/register.php` → `AuthController::registerForm()` → view `storefront/auth/register.php` (không còn ô phone).
`actions/register.php` → `AuthController::register()` → `AuthService::register()`:

- không còn đọc hay kiểm tra số điện thoại. Nếu request vẫn gửi `phone` (form cũ đang mở, gửi tay), giá trị bị bỏ qua:
  không chặn đăng ký, không lưu;
- `UserAuth::createCustomer($name, $email, $hash)` chèn bằng prepared statement, `phone` ghi thẳng `NULL` trong câu
  SQL.

Các chỗ đọc số điện thoại của tài khoản đã xử lý sẵn trường hợp trống:

- Thanh toán: điền sẵn rỗng (`?? ''`), khách tự nhập; đơn hàng vẫn bắt buộc số điện thoại người nhận.
- Hồ sơ: ô số điện thoại trống để điền.
- Quản trị (danh sách, chi tiết khách hàng): hiện "—".
- Tin nhắn: không hiện số.

Hồ sơ vẫn yêu cầu số điện thoại khi bấm "Lưu thông tin" (như trước); đổi mật khẩu không cần.

## File

| File | Thay đổi |
|---|---|
| `scr/frontend/Views/storefront/auth/register.php` | Xóa nhãn, ô và gợi ý "Số điện thoại". |
| `scr/backend/Services/AuthService.php` | `register()` bỏ kiểm tra `Core\Phone`; bỏ `use Core\Phone`. |
| `scr/backend/Models/UserAuth.php` | `createCustomer()` bỏ tham số phone, chèn `NULL`. |
| `tests/auth-mvc.php` | Mẫu "phone sai bị từ chối" đổi thành check riêng: phone sai vẫn đăng ký được, lưu NULL. Check "chuẩn hóa trường công khai" nay đòi phone NULL. |
| `tests/phone-password.php` | Xem mục Kiểm thử. |
| `tests/phone-password-browser.mjs` | Đăng ký: check "không có ô số điện thoại". Thử gõ/dán số (`+84`, dấu chấm, gạch) và gợi ý chuyển sang ô của Hồ sơ, cùng script `form-validation-vi.js`. |
| `tests/vietnamese-ui-browser.mjs` | Bỏ thử "Đăng ký, số điện thoại sai" (thông báo này vẫn được thử ở Thanh toán); thêm check "Đăng ký không còn ô số điện thoại". |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng 2 file `UserAuth.php`, `AuthService.php`. |

## Kiểm thử

Không ghi DB thật; mọi suite chạy một lần với `--isolated`. PHP lint 191/191; `node --check` 25/25;
`git diff --check` đạt.

**`tests/phone-password.php`** (PHP 58 → 60; trình duyệt 17 → 18):

- Mã nguồn: `AuthService` không còn gọi `Core\Phone`; Hồ sơ, Sổ địa chỉ, Thanh toán vẫn gọi.
- Trang Đăng ký: không còn ô, nhãn hay gợi ý "Số điện thoại" (thay check "ô số điện thoại đúng thuộc tính").
- Đăng ký không gửi số → tài khoản tạo được, `phone` NULL (mới).
- 5 mẫu số gửi kèm (9 số, 11 số, không bắt đầu bằng 0, `0912.345.678`, `+84 912 345 678`) → đều bị bỏ qua, tài khoản
  tạo được, `phone` NULL. 5 check này thay cho 3 check "từ chối" và 2 check "chấp nhận và chuẩn hóa".
- Tài khoản không có số đăng nhập được; Hồ sơ và Thanh toán mở được với ô số điện thoại trống (mới).
- Trình duyệt: 3 check về ô số điện thoại ở Đăng ký (gõ, dán, báo lỗi 9 số) thành:
  - "Đăng ký không có ô số điện thoại";
  - "gõ" và "dán" chuyển sang Hồ sơ;
  - thêm 1 check gợi ý dưới ô số điện thoại ở Hồ sơ.

**`tests/auth-mvc.php`** (chạy trong architecture-finalization):

- Bỏ mẫu `phone=bad` khỏi danh sách "đăng ký không hợp lệ bị từ chối".
- Thêm check "phone sai vẫn đăng ký được, lưu NULL".

**Architecture 1856 → 1855:** check `UI input labelled auth/register phone` của storefront-ui lặp qua từng ô của form
Đăng ký. Form nay ít hơn một ô nên ít hơn một lượt. Đây là hệ quả của yêu cầu, không phải test bị bỏ.

| Suite | Trước (44.2) | Sau (44.3) |
|---|---|---|
| phone-password `--isolated` | 58/58 | **60/60** |
| phone-password `--isolated --browser` (PHP / Edge) | 59 / 17 | **61 / 18** |
| vietnamese-ui `--isolated --browser` (PHP / Edge) | 57 / 49 | **57 / 49** (đổi 1 check, cùng số) |
| architecture-finalization | 1856/1856 | **1855/1855** |
| final-handover | 558/558 | **560/560** |
| `--navbar-browser` / `--favorites-browser` | 1858 / 450, 1858 / 468 | **1857 / 450, 1857 / 468** |
| Các suite và chế độ trình duyệt khác | đạt | **đạt**, số không đổi |
| Tổng các suite | 3314/3314 | **3317/3317** |

Snapshot tạo lại, khác đúng 2 file: `scr/backend/Models/UserAuth.php`, `scr/backend/Services/AuthService.php`.

## Checklist XAMPP

1. Mở Đăng ký: chỉ có Họ và tên, Email, Mật khẩu, Nhập lại mật khẩu.
2. Đăng ký một tài khoản thử → chuyển sang Đăng nhập với thông báo thành công.
3. Đăng nhập tài khoản đó → Hồ sơ: ô số điện thoại trống; nhập 10 chữ số rồi "Lưu thông tin".
4. Thêm sản phẩm vào giỏ → Thanh toán: ô số điện thoại người nhận vẫn bắt buộc.
5. Quản trị → Khách hàng: tài khoản chưa có số hiện "—".
