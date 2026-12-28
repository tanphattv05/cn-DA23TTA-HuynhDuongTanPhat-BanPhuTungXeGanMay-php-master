# Giai đoạn 35 — Thống nhất định dạng giá tiền toàn website

Định dạng chuẩn duy nhất: **`350.000 ₫`**.

- Dấu chấm ngăn hàng nghìn, không có phần thập phân (làm tròn nửa lên, xa số 0).
- Một khoảng trắng không ngắt dòng U+00A0, rồi ký hiệu `₫` U+20AB.
- Số 0 là `0 ₫`; số âm là `-50.000 ₫`.

Chỉ đổi phần hiển thị: kiểu dữ liệu DB, logic tính tiền và giá trị gửi lên server giữ nguyên. DB thật không bị ghi.

## Bước 1 — Rà soát trước khi sửa

Tìm `number_format`, `đ`, `₫`, `VNĐ`, `VND`, `toLocaleString`, `Intl.NumberFormat` và các cột price/total/revenue trong
`scr/` (trừ vendor/AdminLTE), JS và test. Không có chỗ nào dùng "VNĐ" hay "VND".

| File:dòng (trước khi sửa) | Định dạng | Trang |
|---|---|---|
| `Views/storefront/products/index.php:149` | `number_format(…,0,',','.')` + ` ₫` (dấu cách thường) | Danh sách sản phẩm (thẻ sản phẩm) |
| `Views/storefront/products/detail.php:38` | như trên | Chi tiết sản phẩm |
| `Views/storefront/cart/index.php:58, 74, 94` | như trên | Giỏ hàng: đơn giá, thành tiền, tổng |
| `Views/storefront/checkout/index.php:137, 146` | như trên | Thanh toán: thành tiền, tổng |
| `Views/storefront/orders/index.php:66` | như trên | Lịch sử đơn |
| `Views/storefront/orders/detail.php:77, 90, 104` | như trên | Chi tiết đơn: đơn giá, thành tiền, tổng |
| `Views/storefront/favorites/index.php:17` | như trên | Yêu thích |
| `Views/admin/products/index.php:30` | `number_format(…,2,',','.')` + ` ₫` → **`123.456,00 ₫`** | Admin sản phẩm |
| `Views/admin/orders/index.php:52` | `number_format(…,0)` + ` ₫` | Admin đơn hàng |
| `Views/admin/orders/detail.php:19, 54, 56, 62` | `order_money()` → **`12,34 ₫`** (2 số lẻ) | Admin chi tiết đơn |
| `backend/Support/Admin/order-status.php:22–27` | hàm `order_money()` tự ghép chuỗi, 2 số lẻ | (helper cho dòng trên) |
| `Views/admin/customers/index.php:32` | `number_format(…,2)` → **`300,30 ₫`** | Admin khách hàng |
| `Views/admin/customers/detail.php:27, 43` | `number_format(…,2)` → **`300,30 ₫`** | Admin chi tiết khách hàng |
| `Views/admin/dashboard/index.php:26, 33` | `number_format(…,0)` + **` đ`** | Admin tổng quan: doanh thu theo kỳ |
| `Views/admin/dashboard/index.php:53` | như trên, **` đ`** | Admin bán chạy (doanh thu) |
| `Views/admin/dashboard/index.php:114, 198` | như trên, **` đ`** | Admin thẻ doanh thu, 10 đơn gần nhất |
| `assets/js/catalog-price-range.js:22` | `Intl.NumberFormat('vi-VN')` + `' ₫'` (dấu cách thường) | Bộ lọc khoảng giá (nhãn "Từ/Đến", `aria-valuetext`) |
| `Views/admin/products/form.php:24` | nhãn ô nhập "Giá (₫)" | Admin thêm/sửa sản phẩm (đã đúng, giữ) |
| `Views/storefront/products/index.php:88, 90` | nhãn ô nhập "Giá tối thiểu" / "Giá tối đa" | Bộ lọc khoảng giá |

Không có tiền ở: trang chủ, đặt hàng thành công. Biểu đồ doanh thu admin là thanh `<progress>` không có nhãn trục hay
tooltip, nên không cần định dạng rút gọn. `reviews.php:10` dùng `number_format` cho điểm đánh giá trung bình (không
phải tiền), giữ nguyên.

Test so chuỗi giá cũ: `admin-order-detail`, `checkout-mvc`, `customer-management`, `dashboard-mvc`,
`storefront-order-mvc`, `storefront-product-mvc`, `catalog-price-range.cjs`.

## Hàm dùng chung

**PHP — `scr/backend/Core/Money.php`**

```php
\MotoParts\App\Core\Money::format(int|float|string $amount): string
// 0 → "0 ₫", 1000 → "1.000 ₫", "350000.00" → "350.000 ₫", 999.6 → "1.000 ₫", -50000 → "-50.000 ₫"
```

- Nhận số hoặc chuỗi DECIMAL từ DB; giá trị không phải số thì ném `InvalidArgumentException`.
- `round(…, 0, PHP_ROUND_HALF_UP)`, không bao giờ in `-0 ₫`, rồi `number_format(…, 0, ',', '.') . "\u{00A0}₫"`.
- Chỉ định dạng. View escape như trước: các chỗ trước dùng `product_escape(order_money(…))` giờ là
  `product_escape(Money::format(…))`; các chỗ trước in thẳng `number_format` giờ in thẳng `Money::format`.

**JS — `scr/assets/js/money.js`** (nạp trước `catalog-price-range.js` trên trang sản phẩm)

```js
MotoPartsMoney.format(amount)   // Intl.NumberFormat('vi-VN', {maximumFractionDigits: 0}) + ' ₫'
```

- Làm tròn giống PHP (`Math.sign · Math.round(|x|)`), và đổi `-0` thành `0`, vì `Intl` in "-0" cho -0,4.
- `catalog-price-range.js` dùng `MotoPartsMoney.format` cho nhãn "Từ/Đến" và `aria-valuetext`.

**Ô nhập giá:**

- Bộ lọc dùng ô ẩn `min_price`/`max_price`, gửi số thuần, không đổi. Nhãn thanh kéo đổi thành "Giá từ (₫)" /
  "Giá đến (₫)".
- Form admin giữ "Giá (₫)" và số thuần.

**Hệ quả với số lẻ:** trang admin trước đây hiện 2 số lẻ (`24,98 ₫`). Nay làm tròn thành `25 ₫`. Ở fixture test,
"tổng đã lưu 25,00" và "tổng các dòng 24,98" giờ cùng hiện `25 ₫`, nhưng cảnh báo lệch tổng vẫn hiện, vì phép so sánh
chính xác trên DECIMAL không đổi. Dữ liệu thật của shop là số nguyên đồng nên không gặp trường hợp này.

## File

| File | Thay đổi |
|---|---|
| `scr/backend/Core/Money.php` | **Mới**: `Money::format()`. |
| `scr/assets/js/money.js` | **Mới**: `MotoPartsMoney.format()`. |
| `scr/backend/Support/Admin/order-status.php` | Xóa `order_money()` (không còn dùng). |
| `scr/frontend/Views/storefront/products/index.php` | Giá thẻ sản phẩm; nạp `money.js`; nhãn "Giá từ (₫)" / "Giá đến (₫)". |
| `scr/frontend/Views/storefront/{products/detail, cart/index, checkout/index, orders/index, orders/detail, favorites/index}.php` | `Money::format`. |
| `scr/frontend/Views/admin/{products/index, orders/index, orders/detail, customers/index, customers/detail, dashboard/index}.php` | `Money::format`. |
| `scr/assets/js/catalog-price-range.js` | Dùng `MotoPartsMoney.format`. |
| `tests/money-format.php` | **Suite mới** (35 kiểm tra, không DB). |
| `tests/catalog-price-range.cjs` | Nạp `money.js`; nhãn và `aria-valuetext` là `200.000 ₫` (U+00A0). |
| `tests/admin-order-detail.php`, `checkout-mvc.php`, `customer-management.php`, `dashboard-mvc.php`, `storefront-order-mvc.php`, `storefront-product-mvc.php` | Chuỗi giá cũ → chuỗi chuẩn (số kiểm tra không đổi). |
| `tests/dashboard-mvc.php`, `tests/storefront-ui.php` | +5 / +6 kiểm tra quét HTML đã render. |
| `tests/storefront-vehicle-selector.php` | Bản sao cô lập chép thêm `money.js`. |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng các file `scr` ở trên (2 file mới, 8 file sửa thuộc nhóm được bảo vệ). |

Tổng cộng 27 chỗ hiển thị tiền ở 13 view được thay; `number_format` dùng cho tiền chỉ còn trong `Money::format`.

## Kiểm thử

Mỗi lệnh chạy một lần. PHP lint 174/174 (thêm 2 file), `node --check` 11/11 (thêm `money.js`), `git diff --check` đạt.

| Kiểm thử | Trước (34) | Sau (35) |
|---|---|---|
| money-format.php (mới, không DB) | — | **35/35** |
| architecture-finalization.php `--isolated` | 1784/1784 | **1795/1795** |
| final-handover.php `--isolated` | 463/463 | **473/473** |
| Các suite `--isolated` khác | không đổi | không đổi |
| **Tổng các suite** | 2755/2755 | **2811/2811** |
| `--navbar-browser` (PHP / trình duyệt) | 1786 / 439 | **1797 / 439** |
| `--favorites-browser` (PHP / trình duyệt) | 1786 / 457 | **1797 / 457** |
| `--browser` bộ chọn xe, `--chat-browser` | 94 / 74, 27 | 94 / 74, 27 |
| `tests/catalog-price-range.cjs` | 14/14 | 14/14 (chạy trong money-format) |
| Kiểm tra khi chụp ảnh (7 trang + lỗi console) | — | 8/8 |

**money-format (35):**

- **Hàm PHP (14 giá trị + 1 kiểm tra giá trị sai):** `0`, `1000`, `350000`, `1234567`, `"350000.00"` (chuỗi DB),
  `999.6`, `-50000`, `"-50000.00"`, `-0.4`, `"0.00"`, `"12.50"`, `2.5`, `-2.5`, `"9999999999.99"` ra đúng chuỗi chuẩn
  (kiểm tra cả U+00A0 và U+20AB); `"abc"` bị từ chối.
- **Hàm JS:** `money.js` chạy trong Node cho cùng 14 giá trị, kết quả giống hệt PHP (15 kiểm tra).
- **Bộ lọc giá:** `catalog-price-range.cjs` đạt 14/14. Trước giờ test này không nằm trong bộ chạy nào; nay chạy trong
  suite này.
- **Quét `scr/`:**
  - `number_format` chỉ còn trong `Money.php` (và điểm đánh giá ở `reviews.php`);
  - JS không tự định dạng giá ngoài `money.js`;
  - không còn "VNĐ", "VND", "đ" sau số, ",00 ₫" hay `order_money`;
  - 13 view dùng `Money::format`.

**Quét HTML đã render** (không có "VNĐ", "VND", "đ" sau số, `,dd ₫`, `.dd ₫`, ",000", hoặc "₫" sau dấu cách thường;
phải có ít nhất một giá `số + U+00A0 + ₫`):

- 6 trang storefront qua view thật: danh sách, chi tiết, giỏ hàng, thanh toán, lịch sử đơn, chi tiết đơn.
- 5 trang admin: tổng quan, đơn hàng, chi tiết đơn, sản phẩm, khách hàng.

**Test đổi chuỗi** (giữ nguyên ý và số kiểm tra):

| Trước | Sau |
|---|---|
| `12,34 ₫` / `24,68 ₫` / `0,30 ₫` / `24,98 ₫` / `25,00 ₫` | `12 ₫` / `25 ₫` / `0 ₫` / `25 ₫` / `25 ₫` |
| `13,37` | `13 ₫` |
| `300,30 ₫`, `0,00 ₫` | `300 ₫`, `0 ₫` |
| `0 đ`, `2.700 đ` | `0 ₫`, `2.700 ₫` |
| `4.567 ₫` (dấu cách thường) | `4.567 ₫` (U+00A0) |

## Ảnh chụp

| | |
|---|---|
| Thẻ sản phẩm (site thật) | *(ảnh minh họa `the-san-pham.png` đã xóa)* |
| Chi tiết sản phẩm (site thật) | *(ảnh minh họa `chi-tiet-san-pham.png` đã xóa)* |
| Giỏ hàng (*) | *(ảnh minh họa `gio-hang.png` đã xóa)* |
| Thanh toán (*) | *(ảnh minh họa `thanh-toan.png` đã xóa)* |
| Chi tiết đơn hàng (*) | *(ảnh minh họa `chi-tiet-don-hang.png` đã xóa)* |
| Admin — đơn hàng (*) | *(ảnh minh họa `admin-don-hang.png` đã xóa)* |
| Admin — tổng quan (*) | *(ảnh minh họa `admin-tong-quan.png` đã xóa)* |

(*) Các trang cần đăng nhập được chụp trên một bản sao cô lập, không đăng nhập vào site thật:

- DB tạm `motoparts_test_<ngẫu nhiên>`: schema lấy bằng `SHOW CREATE TABLE` từ DB thật; danh mục, sản phẩm và dữ
  liệu xe chép bằng `SELECT`; thêm 2 tài khoản mẫu và 3 đơn mẫu.
- Bản sao `scr` tạm, chạy server PHP tạm, có phiên đăng nhập giả lập.
- DB tạm và thư mục tạm bị xóa ngay sau khi chụp.

Mỗi trang khi chụp được kiểm tra: mọi giá có dạng `số + U+00A0 + ₫`, không có định dạng khác, không lỗi console.

## Checklist XAMPP

- Không cần migration.
- Xem trang sản phẩm, giỏ hàng, thanh toán, đơn hàng, admin: mọi giá có dạng `350.000 ₫`, không ngắt dòng giữa số và
  `₫`.
- Kéo thanh lọc giá: nhãn "Từ/Đến" cùng định dạng.
- Nếu trình duyệt còn JS cũ: tải lại trang (`?v=` theo nội dung file).

## Phase 35.1

Ô nhập giá ở trang admin (thêm/sửa sản phẩm) nhận kiểu gõ Việt Nam ("320.000"). Trước đây gõ "320.000" bị báo lỗi
"Giá phải từ 0 đến 9999999999.99, dùng dấu chấm và tối đa 2 chữ số thập phân.", vì dấu chấm được hiểu là dấu thập
phân.

### Bước 1 — Kiểm tra hồi quy

**Không phải hồi quy của giai đoạn 35.** Giai đoạn 35 chỉ đổi phần hiển thị, không đụng form.

- Form sửa điền sẵn giá trị thô từ DB, VD `320000.00`, trong ô `type="number" step="0.01"`. Bấm Lưu không đổi gì vẫn
  lưu được.
- Lỗi xảy ra khi người dùng gõ "320.000": trình duyệt gửi đúng chuỗi đó, và server chỉ nhận tối đa 2 chữ số sau dấu
  chấm.
- Form thêm sản phẩm: ô trống, cùng lỗi khi gõ "320.000".
- Form hiện lại sau lỗi validate: giữ đúng chuỗi người dùng gõ (lấy từ session), và vẫn giữ như vậy sau khi sửa.

### Sửa

- **`Money::parse(string): ?int`** (`backend/Core/Money.php`): chuẩn hóa chuỗi nhập thành số nguyên đồng. Trim; bỏ
  "₫", "đ", "VNĐ", "VND" (không phân biệt hoa thường) và mọi khoảng trắng, kể cả U+00A0.

| Chấp nhận | → | Từ chối (null) |
|---|---|---|
| `320000`, `320.000`, `320,000`, `320 000` | 320000 | `320000.5`, `320000,50`, `3.20`, `12.34` (phần lẻ khác 0) |
| `1.250.000`, `1,250,000` | 1250000 | `32.00.000`, `1.25.000` (nhóm sai) |
| `320.000 ₫`, `320000đ`, `320.000 VNĐ`, `320000 vnd` | 320000 | `1.250.000.00` (dấu chấm vừa ngăn nghìn vừa thập phân) |
| `320000.00`, `320000,00` (dạng DB cũ, phần lẻ toàn 0) | 320000 | `-1`, `+1`, `abc`, `320k`, chuỗi rỗng / chỉ khoảng trắng |
| `1.250.000,00`, `1,250,000.00` | 1250000 | `99999999999`, `10.000.000.000` (vượt 9.999.999.999) |
| `0`, `0.00`, `9.999.999.999` | 0 / 9999999999 | |

- **Thông báo lỗi mới:** "Giá phải là số nguyên đồng từ 0 đến 9.999.999.999 ₫, có thể gõ 320000 hoặc 320.000."
- **Validate:** `product_validate()` giữ `$data['price']` là chuỗi đã gõ (hiện lại khi lỗi) và thêm
  `$data['price_amount']` (số đã chuẩn hóa). `ProductController::save()` ghi `price_amount` vào DB. Kiểu cột
  DECIMAL(12,2) và giá đã lưu không đổi.
- **Form:** ô Giá đổi sang `type="text" inputmode="numeric"`, placeholder "VD: 320.000", nhãn giữ "Giá (₫)".
  - Form sửa điền sẵn giá hiện tại dạng "320.000", qua `Money::input()`; `parse()` đọc lại được.
  - Giá cũ có phần lẻ thật (VD `12.34`) được điền nguyên giá trị DB, để bấm Lưu không âm thầm làm tròn; admin phải
    sửa thành số nguyên.
- **Không làm JS tự chèn dấu chấm** (phần tùy chọn), để tránh làm lệch con trỏ khi gõ. Server là nơi kiểm tra cuối.
- **Bộ lọc giá storefront** không đổi (vẫn gửi số thuần).

| File | Thay đổi |
|---|---|
| `scr/backend/Core/Money.php` | Thêm `Money::parse()`, `Money::input()`, hằng `MAX`. |
| `scr/backend/Support/Admin/product-validation.php` | Dùng `Money::parse`, thông báo lỗi mới, thêm `price_amount`. |
| `scr/backend/Controllers/Admin/ProductController.php` | Form điền "320.000" (`Money::input`); lưu `price_amount`. |
| `scr/frontend/Views/admin/products/form.php` | Ô Giá `type="text" inputmode="numeric"`, placeholder. |
| `tests/money-format.php` | +33 kiểm tra `parse` / `input`; bỏ `Money.php` khỏi phép quét "VNĐ/VND" (hàm `parse` phải nhận các chữ đó). |
| `tests/product-management.php` | Dữ liệu giá đổi sang số nguyên đồng; +16 kiểm tra. |
| `tests/product-mvc.php`, `tests/admin-product-compatibility.php` | Giá mẫu `42.50` → `42.500`, `123.45` → `123.450`. |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng 4 file `scr` ở trên. |

**Test đổi theo quy tắc mới** (không xóa kiểm tra nào):

- Giá mẫu hợp lệ `123.45`, `456.78`, `42.50` (nay bị từ chối) đổi sang `1.250.000`, `456.000`, `42.500`.
- Biên `9999999999.99` đổi sang `9.999.999.999` và `9999999999`.
- Ví dụ sai `1.001` (nay là 1.001 đồng hợp lệ) đổi sang `320000.5`. Thêm `32.00.000`, `3.20`, `abc`, chuỗi rỗng.

**Kiểm tra mới** (DB test cô lập):

- Thêm sản phẩm với "1.250.000" → DB `1250000.00`, trang chi tiết hiện "1.250.000 ₫".
- Mở form sửa rồi gửi lại đúng các trường như form đã điền → lưu thành công, bản ghi không đổi (giá vẫn `456000.00`).
- Giá sai `<b>3.20</b>` → thông báo mới, ô giữ chuỗi đã gõ được escape (`&lt;b&gt;3.20&lt;/b&gt;`), DB không đổi.
- Ô Giá là `text` + `inputmode="numeric"`, có placeholder, điền "456.000"; form thêm có ô trống.
- Chấp nhận `0`, `9.999.999.999`, `9999999999`, `320000.00`, `320.000 ₫`.

## Phase 35.2

Sửa tìm kiếm đơn hàng admin: số điện thoại bị hiểu nhầm là mã đơn. `admin/orders.php?q=0394340411&from=2026-11-19&to=2026-11-24`
trước ra 0 kết quả dù đơn #22 (SĐT 0394340411, đặt 21/11/2026 22:05) thỏa điều kiện.

### Trước khi sửa

- **Quy tắc cũ** (`Order::condition`): `q` dạng `#123` hoặc toàn chữ số → chỉ `id = số`; chuỗi khác →
  `fullname LIKE` hoặc `phone LIKE`. Kiểm tra trên DB thật (chỉ SELECT):
  - "0394340411" thành `id = 394340411` → 0 đơn;
  - nếu tìm theo SĐT trong khoảng ngày → 1 đơn (#22, `2026-11-21 22:05:18`); cả DB có 11 đơn mang SĐT này.
- **Lọc ngày đã đúng, giữ nguyên:**
  - "Từ ngày" → `created_at >= 'ngày 00:00:00'`.
  - "Đến ngày" → `created_at <= 'ngày 23:59:59'`; cột `created_at` là TIMESTAMP chính xác tới giây, nên bao trọn ngày
    cuối.
  - Có test cho đơn lúc 23:30 và 23:59:59 ngày cuối.

### Quy tắc mới (sau khi trim, gộp khoảng trắng)

1. **`#` + chữ số** (`#22`): chỉ đúng mã đơn 22. Mã vượt INT không khớp gì.
2. **Số điện thoại / toàn chữ số:** `22`, `0394340411`, `394340`, và dạng có khoảng trắng, dấu chấm, gạch ngang hoặc
   `+` đầu (`0394 340 411`, `0394-340-411`, `+84394340411`).
   - So `phone` sau khi bỏ khoảng trắng, dấu chấm, gạch ngang: `LIKE '%dãy số%'`.
   - `84…` / `+84…` khớp thêm dạng `0…`.
   - Nếu chuỗi gõ toàn chữ số và vừa INT thì khớp thêm `id = số`. Vì vậy "22" ra đơn #22 và mọi đơn có SĐT chứa "22".
3. **Chuỗi khác:** tên người nhận hoặc SĐT `LIKE`, như cũ. Có dấu / không dấu theo collation, như hiện tại.

Kết hợp AND với trạng thái và khoảng ngày; giữ sắp xếp `id DESC` và phân trang. Prepared statement; `%`, `_`, `!`
được escape. Dòng gợi ý dưới ô đổi thành "Nhập #mã để tìm đúng mã đơn; nhập số để tìm theo mã đơn hoặc số điện thoại;
nhập chữ để tìm theo tên người nhận."

| File | Thay đổi |
|---|---|
| `scr/backend/Models/Order.php` | `condition()` theo quy tắc mới; thêm `orderId()`, `phoneDigits()`, `localPhone()`. |
| `scr/frontend/Views/admin/orders/index.php` | Dòng gợi ý mới. |
| `tests/admin-order-list.php` | Sửa 2 kiểm tra cũ "chuỗi số chỉ tìm mã đơn"; +19 kiểm tra. |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng 2 file `scr` ở trên. |

**Test cũ đổi:**

- "Exact order ID search" với số thuần giờ khẳng định: có đúng đơn đó, và mọi đơn khác đều có SĐT chứa dãy số (đối
  chiếu truy vấn độc lập). `#id` vẫn chỉ ra đúng 1 đơn.
- "Numeric keyword is an order ID, not a phone fallback" (chờ 0 kết quả cho 0901234567) đổi thành: tìm 0901234567 ra
  mọi đơn có SĐT đó.

**Kiểm tra mới** (DB test cô lập):

- **Khoảng ngày:** q=0394340411, 19–24/11 → đúng 2 đơn trong khoảng, kể cả đơn 23:30 ngày 24; đơn 10/11 và
  25/11 00:00 không ra. Không lọc ngày → cả 4 đơn.
- **Định dạng SĐT:** `0394 340 411`, `0394-340-411`, `0394.340.411`, `+84394340411`, `84394340411`,
  `+84 394 340 411`, ` 0394340411 ` → cùng kết quả.
- **Mã đơn:** `#id` → đúng 1 đơn; `#99999` → 0; "22" → đơn #22 và mọi đơn có SĐT chứa "22" (đủ mọi trang, đối chiếu
  truy vấn độc lập).
- **Kết hợp:** SĐT + trạng thái (AND).
- **Tên:** "Nguyễn Văn Lâm" và "nguyen van lam" → đúng đơn đó.
- **Ký tự đặc biệt** `%`, `_`, `'`, `!`, `<script>`: không lỗi SQL, chỉ khớp nguyên văn (không khớp tất cả), ô tìm
  hiện lại đã escape.
- **Giao diện:** dòng gợi ý mới.

| | |
|---|---|
| Admin đơn hàng, tìm 0394340411 trong 19–24/11/2026 (*) | *(ảnh minh họa `admin-tim-don-0394340411.png` đã xóa)* |

(*) Chụp trên bản sao cô lập (DB tạm, có 4 đơn mẫu cùng SĐT 0394340411 ở trong/ngoài khoảng ngày), như các ảnh admin ở
trên. Không đăng nhập vào site thật. Kết quả: 2 đơn (21/11 22:05 và 24/11 23:30).

### Kiểm thử 35.1 và 35.2

Mỗi lệnh chạy một lần. PHP lint 174/174, `node --check` 11/11, `git diff --check` đạt.

| Kiểm thử | 35 | 35.1 | 35.2 |
|---|---|---|---|
| money-format.php | 35/35 | **68/68** | 68/68 |
| architecture-finalization.php `--isolated` | 1795/1795 | **1811/1811** | **1830/1830** |
| final-handover.php `--isolated` | 473/473 | 473/473 | **476/476** |
| **Tổng các suite** | 2811/2811 | 2860/2860 | **2882/2882** |
| `--navbar-browser` (PHP / trình duyệt) | 1797 / 439 | 1813 / 439 | **1832 / 439** |
| `--favorites-browser` (PHP / trình duyệt) | 1797 / 457 | 1813 / 457 | **1832 / 457** |
| `--browser` bộ chọn xe, `--chat-browser` | 94 / 74, 27 | không đổi | không đổi |
