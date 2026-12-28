# Giai đoạn 39 — Chuẩn hóa số điện thoại 10 số và quy tắc mật khẩu theo ký tự

Một quy tắc số điện thoại và một quy tắc mật khẩu mới, mỗi quy tắc đặt ở một lớp dùng chung (`Core\Phone`,
`Core\Password`), mọi form gọi lại. Không đổi schema, không sửa dữ liệu, không đổi thuật toán băm hay mật khẩu đã
lưu. DB thật chỉ được đọc (SELECT) để đếm.

## Bước 1 — Rà soát

### Số điện thoại (trước giai đoạn 39)

| Nơi nhập | File view / xử lý | Thuộc tính HTML | Kiểm tra phía server |
|---|---|---|---|
| Đăng ký | `Views/storefront/auth/register.php` / `Services/AuthService::register` | `type="tel"`, `maxlength="20"`, `pattern="[0-9]{9,11}"`, thông báo "Số điện thoại phải gồm 9 đến 11 chữ số."; không có `inputmode`, không có gợi ý | bỏ khoảng trắng, `/\A[0-9]{9,11}\z/` → "Số điện thoại phải có từ 9 đến 11 chữ số." |
| Hồ sơ | `Views/storefront/profile/index.php` / `ProfileController::save` | `type="tel"`, `maxlength="11"`; không có `pattern`, `inputmode`, gợi ý | như trên |
| Sổ địa chỉ | `Views/storefront/profile/addresses.php` / `AddressController::save` | `type="tel"`, `maxlength="20"`; không có `pattern`, `inputmode`, gợi ý | bỏ khoảng trắng, tối đa 20 ký tự, `/\A[0-9]{9,11}\z/` |
| Thanh toán (người nhận) | `Views/storefront/checkout/index.php` / `CheckoutController::recipient` | `type="tel"`, `maxlength="20"`, `pattern="[0-9]{9,11}"`, placeholder "Ví dụ: 0912345678", gợi ý "Nhập từ 9 đến 11 chữ số." | như trên |
| Quản trị | không có ô nhập số điện thoại; chi tiết khách hàng và đơn hàng chỉ hiển thị | — | tìm đơn theo SĐT (giai đoạn 35.2, `Models/Order::phoneDigits`) — không đổi |

### Mật khẩu (trước giai đoạn 39)

| Nơi nhập | Thuộc tính HTML và câu gợi ý | Kiểm tra phía server |
|---|---|---|
| Đăng ký (`password`, `password_confirm`) | `minlength="6"`, không có `maxlength`; gợi ý "Mật khẩu phải có ít nhất 6 ký tự." | `strlen` 6–72 **byte**, không có ký tự null → "Mật khẩu phải dài từ 6 đến 72 byte và không chứa ký tự null."; không khớp → "Hai mật khẩu không trùng khớp." |
| Hồ sơ — Đổi mật khẩu (`current_password`, `new_password`, `password_confirm`) | không có `minlength` / `maxlength`; gợi ý "Mật khẩu mới từ 6 đến 72 byte, theo quy tắc đăng ký hiện tại." | mật khẩu hiện tại: khác rỗng, ≤ 72 byte, không có null; mới: `strlen` 6–72 byte → "Mật khẩu mới phải dài từ 6 đến 72 byte và không chứa ký tự null."; không khớp → "Xác nhận mật khẩu mới không khớp." |
| Đăng nhập | không có ràng buộc độ dài | khác rỗng, không có null, `password_verify` → "Email hoặc mật khẩu không chính xác." (giữ nguyên) |
| Quản trị | không có form mật khẩu riêng (quản trị đăng nhập ở trang đăng nhập chung) | — |

### Dữ liệu cũ trên DB thật (chỉ đếm, không sửa)

Truy vấn chỉ đọc: `SUM(phone IS NULL OR phone NOT REGEXP '^0[0-9]{9}$')` trên từng bảng, ngày 24/11/2026.

| Bảng | Số bản ghi | Số điện thoại không đúng chuẩn mới |
|---|---|---|
| `users` | 4 | **0** |
| `orders` | 16 | **0** |
| `shipping_addresses` | 5 | **0** |

## Bước 2 — Số điện thoại

- **Quy tắc:** đúng 10 chữ số, bắt đầu bằng 0 (`^0\d{9}$`).
- **Chuẩn hóa trước khi kiểm tra** (`MotoParts\App\Core\Phone::normalize(string): ?string`, file mới
  `scr/backend/Core/Phone.php`):
  - bỏ khoảng trắng, dấu chấm, gạch ngang;
  - "+84" hoặc "84" theo sau là 9 chữ số → "0" + 9 chữ số;
  - kết quả không đúng chuẩn → `null`.
- **Thông báo lỗi:** "Số điện thoại phải gồm đúng 10 chữ số và bắt đầu bằng số 0, ví dụ: 0912345678."
- **Gợi ý dưới ô:** "Nhập 10 chữ số, ví dụ: 0912345678."
- **Nơi áp dụng:** đăng ký (`AuthService::register`), hồ sơ (`ProfileController::save`), sổ địa chỉ
  (`AddressController::save`), thanh toán (`CheckoutController::recipient`). Cả bốn lưu số đã chuẩn hóa ("0xxxxxxxxx").
- **HTML (bốn form):** `type="tel"`, `inputmode="numeric"`, `maxlength="10"`, `pattern="0[0-9]{9}"`,
  `data-error-pattern` là thông báo trên; gợi ý nối với ô qua `aria-describedby`.
- **Phía trình duyệt** (`form-validation-vi.js`, cơ chế giai đoạn 37):
  - ô `data-phone` được chuẩn hóa ngay khi gõ hoặc dán, cùng quy tắc với `Phone::normalize`;
  - vì vậy dán "+84 912 345 678" hay "0912 345 678" vẫn thành "0912345678" thay vì bị `maxlength` cắt ở 10 ký tự;
  - thông báo `patternMismatch` là câu tiếng Việt trên.
- **Dữ liệu cũ:**
  - số đã lưu không đúng chuẩn vẫn hiển thị nguyên (hồ sơ, sổ địa chỉ, chi tiết đơn);
  - chỉ khi người dùng lưu lại form đó mới phải sửa cho đúng;
  - tìm đơn theo số điện thoại (giai đoạn 35.2) vẫn tìm được số cũ;
  - DB thật hiện không có bản ghi nào sai chuẩn.

## Bước 3 — Mật khẩu

- **Quy tắc người dùng thấy:** từ 6 đến 64 **ký tự** (`mb_strlen` UTF-8). Lớp `MotoParts\App\Core\Password`
  (file mới `scr/backend/Core/Password.php`), hàm `validateNew($password, $confirm)`.
- **Thứ tự kiểm tra trong `validateNew`:**

  | Điều kiện | Thông báo |
  |---|---|
  | Không phải chuỗi UTF-8 hợp lệ hoặc có ký tự null | "Mật khẩu không hợp lệ." |
  | Ngoài khoảng 6–64 ký tự | "Mật khẩu phải từ 6 đến 64 ký tự." |
  | Quá 72 byte (giới hạn của `password_hash` bcrypt; chỉ xảy ra khi có nhiều ký tự có dấu, ví dụ 30 ký tự "ộ" = 90 byte) | "Mật khẩu quá dài, vui lòng dùng ít ký tự có dấu hơn hoặc rút ngắn mật khẩu." |
  | Xác nhận không khớp | "Mật khẩu xác nhận không khớp." |

- **Nơi áp dụng:** đăng ký và "Đổi mật khẩu" gọi cùng hàm.
- **HTML:**
  - `minlength="6"`, `maxlength="64"` cho mật khẩu và ô nhập lại (đăng ký), mật khẩu mới và ô xác nhận (hồ sơ);
  - gợi ý "Mật khẩu từ 6 đến 64 ký tự.";
  - trình duyệt báo "Mật khẩu phải từ 6 đến 64 ký tự." (`data-error-length`) và "Mật khẩu xác nhận không khớp."
    (`data-match`, `data-error-match`).
- **Đã xóa khỏi giao diện:** chữ "byte" và câu "theo quy tắc đăng ký hiện tại".
- **Không áp quy tắc mới:**
  - đăng nhập và ô "Mật khẩu hiện tại" — tài khoản cũ có mật khẩu ngoài quy tắc mới (ngắn hơn 6 hoặc dài hơn 64
    ký tự) vẫn đăng nhập và đổi mật khẩu được;
  - thuật toán băm (`PASSWORD_DEFAULT`) và mật khẩu đã lưu không đổi.

## File

| File | Thay đổi |
|---|---|
| `scr/backend/Core/Phone.php` | **Mới**: `normalize()`, thông báo, gợi ý, mẫu HTML. |
| `scr/backend/Core/Password.php` | **Mới**: `validateNew()`, giới hạn 6/64 ký tự và 72 byte, các thông báo. |
| `scr/backend/Services/AuthService.php` | Đăng ký gọi `Phone::normalize` và `Password::validateNew`. |
| `scr/backend/Controllers/Storefront/ProfileController.php` | Hồ sơ gọi `Phone::normalize`; đổi mật khẩu gọi `Password::validateNew` (mật khẩu hiện tại chỉ được xác minh). |
| `scr/backend/Controllers/Storefront/AddressController.php`, `CheckoutController.php` | Gọi `Phone::normalize`, lưu số đã chuẩn hóa. |
| `scr/frontend/Views/storefront/auth/register.php`, `profile/index.php`, `profile/addresses.php`, `checkout/index.php` | Thuộc tính HTML và gợi ý mới (escape bằng `htmlspecialchars`). |
| `scr/assets/js/form-validation-vi.js` | Chuẩn hóa số điện thoại khi gõ/dán; `data-error-length`; `data-match`. |
| `tests/phone-password.php`, `tests/phone-password-browser.mjs` | **Suite mới.** |
| `tests/vietnamese-ui-browser.mjs` | 3 thông báo cũ đổi sang thông báo mới. Ca thanh toán dùng "091234567" thay cho "abc", vì chữ cái nay bị loại ngay khi gõ. |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng 4 file backend đã sửa, 2 file Core mới và `form-validation-vi.js`. |

## Kiểm thử

Suite mới **`tests/phone-password.php --isolated [--browser]`**: DB test cô lập; các tài khoản "cũ" dùng mật khẩu 3 ký
tự và 70 ký tự, số điện thoại 11 số, địa chỉ và đơn hàng có số 9 chữ số.

- **PHP (58):**
  - **Quy tắc dùng chung:**
    - `Phone::normalize` với 11 giá trị của yêu cầu: 6 giá trị → "0912345678", 5 giá trị → `null`;
    - hàm JS cho cùng kết quả;
    - `Password::validateNew`: 5 / 6 / 64 / 65 ký tự, 30 "ộ" (90 byte), "mậtkhẩu1", ký tự null, xác nhận khác;
    - đúng các câu thông báo;
    - bốn form gọi lớp chung; trong `scr` không còn quy tắc 9–11 số và các câu cũ có chữ "byte".
  - **HTML:**
    - ô điện thoại của bốn form đúng thuộc tính và gợi ý;
    - ô mật khẩu đăng ký và đổi mật khẩu có 6/64 và gợi ý;
    - đăng nhập và "Mật khẩu hiện tại" không có giới hạn độ dài;
    - trang đăng ký, hồ sơ không còn "byte" / "theo quy tắc đăng ký hiện tại";
    - số cũ vẫn hiển thị (hồ sơ, sổ địa chỉ, thanh toán).
  - **Đăng ký:**
    - từ chối 9 số, 11 số, số không bắt đầu bằng 0 (đúng thông báo, không tạo tài khoản);
    - "0912.345.678" và "+84 912 345 678" lưu "0912345678";
    - mật khẩu 5 / 65 ký tự / 30 "ộ" bị từ chối đúng thông báo; xác nhận khác bị từ chối;
    - 6, 64 ký tự và "mậtkhẩu1" được nhận và đăng nhập lại được.
  - **Tài khoản cũ:** mật khẩu 3 ký tự và 70 ký tự vẫn đăng nhập được; sai mật khẩu vẫn bị từ chối.
  - **Hồ sơ:**
    - từ chối 9 / 11 số (số cũ giữ nguyên); "+84912345678" lưu "0912345678";
    - đổi mật khẩu: từ chối 5 / 65 ký tự / 30 "ộ" / xác nhận khác;
    - đổi từ mật khẩu cũ 3 ký tự sang "mậtkhẩu2" thành công và đăng nhập được.
  - **Sổ địa chỉ:** từ chối 9 / 11 số; "0912-345-678" lưu "0912345678".
  - **Thanh toán:** từ chối 9 / 11 số (không tạo đơn); "+84912345678" → đơn lưu "0912345678".
  - **Dữ liệu cũ:** tìm đơn quản trị theo số cũ 9 chữ số vẫn ra đơn; chi tiết đơn hiện số nguyên.
- **Trình duyệt tiếng Anh (Edge `--lang=en-US`, 17):**
  - xác nhận trình duyệt đang tiếng Anh;
  - gõ "0912 345 678", "0912.345.678", "+84912345678" → "0912345678";
  - dán "+84 912 345 678", "0912-345-678" → "0912345678";
  - đăng ký: SĐT 9 số, mật khẩu 5 ký tự, xác nhận khác → thông báo tiếng Việt; form sửa lại thì hợp lệ;
  - gợi ý dưới ô;
  - hồ sơ: SĐT, mật khẩu mới 3 ký tự, xác nhận khác; ô "Mật khẩu hiện tại" không giới hạn;
  - sổ địa chỉ, thanh toán: SĐT 9 số → thông báo tiếng Việt; dán/gõ có dấu cách thì hợp lệ;
  - không có lỗi console.

### Số check

Mỗi lệnh chạy một lần, đạt ngay lượt chạy toàn phần. PHP lint 183/183 (trước 180), `node --check` 17/17 (trước 16),
`git diff --check` đạt.

| Kiểm thử | Trước (38.2) | Sau (39) |
|---|---|---|
| phone-password.php `--isolated` (mới) | — | **58/58** |
| `phone-password.php --isolated --browser` (PHP / trình duyệt tiếng Anh) | — | **59 / 17** |
| final-handover.php `--isolated` | 512/512 | **520/520** |
| **Tổng các suite** | 3100/3100 | **3166/3166** |
| vietnamese-ui `--browser` (3 thông báo cập nhật) | 57 / 49 | 57 / 49 |
| architecture-finalization (gồm đăng ký, thanh toán, hồ sơ cũ) | 1855/1855 | 1855/1855 |
| `--navbar-browser`; `--favorites-browser` | 1857 / 450; 1857 / 468 | 1857 / 450; 1857 / 468 |
| bộ chọn xe `--browser`; `--chat-browser`; home-navbar-admin `--browser` | 94 / 74; 27; 50 / 65 | 94 / 74; 27; 50 / 65 |

Các suite khác giữ nguyên số và đạt (storefront-profile 32, storefront-addresses 46, customer-purchase-access 52,
…). Các test cũ đã dùng số 10 chữ số; ca "số sai" của chúng ("bad", "abc", "000000000", "12345678") vẫn bị từ chối với
quy tắc mới, nên không phải sửa.

## Ảnh chụp (Edge để tiếng Anh)

Bóng thông báo là giao diện của trình duyệt, không nằm trong ảnh chụp trang. Test thêm khung chú thích ghi đúng
`validationMessage` của ô.

| | |
|---|---|
| Đăng ký — số điện thoại 9 chữ số | *(ảnh minh họa `dang-ky-so-dien-thoai.png` đã xóa)* |
| Hồ sơ — đổi mật khẩu, mật khẩu mới 3 ký tự | *(ảnh minh họa `ho-so-doi-mat-khau.png` đã xóa)* |
| Sổ địa chỉ — số điện thoại 9 chữ số | *(ảnh minh họa `so-dia-chi-so-dien-thoai.png` đã xóa)* |
| Thanh toán — số điện thoại 9 chữ số | *(ảnh minh họa `thanh-toan-so-dien-thoai.png` đã xóa)* |

## Checklist XAMPP

- Không cần migration (schema và dữ liệu không đổi).
- Đăng ký với "0912 345 678" → tài khoản lưu 0912345678; mật khẩu "12345" → "Mật khẩu phải từ 6 đến 64 ký tự."
- Tài khoản hiện có vẫn đăng nhập bằng mật khẩu cũ.
- Thanh toán / sổ địa chỉ với "091234567" → thông báo 10 chữ số.
