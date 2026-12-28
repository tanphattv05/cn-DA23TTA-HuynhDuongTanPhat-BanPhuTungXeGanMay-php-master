# Giai đoạn 62 — Sửa luồng "Mua ngay" và chọn sản phẩm trong giỏ hàng

## Lỗi trước đây

`CartController::add()` với `action=buy_now` thêm sản phẩm vào `$_SESSION['cart']` rồi chuyển tới `checkout.php`.
`CheckoutController` thanh toán **toàn bộ** giỏ hàng. Vì vậy, nếu bấm "Mua ngay" rồi rời trang thanh toán, sản phẩm đó vẫn
nằm lại trong giỏ. Lần "Mua ngay" sau, trang thanh toán gộp cả hai sản phẩm (đơn bị dồn).

## 1. Danh sách thanh toán riêng

Thêm hai khóa phiên. Cấu trúc `$_SESSION['cart']` (product_id => số lượng) giữ nguyên.

| Khóa | Nội dung |
|---|---|
| `$_SESSION['checkout_items']` | product_id => số lượng: đúng các sản phẩm sẽ thanh toán |
| `$_SESSION['checkout_source']` | `'buy_now'` (một sản phẩm từ "Mua ngay") hoặc `'cart'` (các dòng được chọn trong giỏ) |

- Trang thanh toán và lúc đặt hàng (`CheckoutController::index()` / `place()`) chỉ đọc `checkout_items`.
  `CheckoutService::place()` nhận đúng danh sách này.
- Không có danh sách hợp lệ (thiếu, nguồn lạ, ID hoặc số lượng không hợp lệ): quay về `cart.php` với thông báo
  "Vui lòng chọn sản phẩm để thanh toán."
- Đăng nhập, đăng xuất, đổi tài khoản hoặc vai trò (`Authenticate::clearPurchase()`) xóa luôn hai khóa này.

## 2. "Mua ngay"

- **Không** thêm vào giỏ hàng.
- Chỉ so số lượng với tồn kho của riêng sản phẩm đó (không cộng số đã có trong giỏ). Vượt tồn kho thì quay về trang sản phẩm
  với thông báo "Số lượng vượt tồn kho: chỉ còn N sản phẩm."
- Đặt `checkout_items = [id => số lượng]`, `checkout_source = 'buy_now'`, rồi chuyển tới `checkout.php`.
- Mỗi lần "Mua ngay" **thay hoàn toàn** danh sách cũ, nên không bao giờ gộp với sản phẩm khác.

## 3. Giỏ hàng có ô chọn

- Mỗi dòng có một ô chọn, **mặc định không tick** (xem mục 3a). Đầu bảng có ô "Chọn tất cả" (khi chọn một phần thì hiện
  trạng thái lưng chừng).
- "Tổng cộng" chỉ tính các dòng đang chọn. `assets/js/cart-select.js` (mới) cập nhật ngay khi tick, dùng `MotoPartsMoney.format`.
  Server luôn tính lại khi thanh toán.
- Nút "Tiến hành thanh toán" giờ là form POST + CSRF (`cart_csrf_token`), gửi `selected[]` tới
  `scr/actions/cart-checkout.php` (entrypoint mỏng → `CartController::checkoutSelected()`).
  - Server kiểm tra từng ID là số nguyên và có trong giỏ. Số lượng lấy từ giỏ, không lấy từ request.
  - Sau đó đặt `checkout_items`, `checkout_source = 'cart'` và chuyển tới `checkout.php`.
  - Không chọn món nào: "Vui lòng chọn ít nhất một sản phẩm.". ID lạ: "Mã sản phẩm không hợp lệ.". ID không có trong giỏ:
    "Sản phẩm không có trong giỏ hàng.". Thiếu hoặc sai CSRF: "Phiên gửi biểu mẫu không hợp lệ. Vui lòng thử lại.".
  - Nút bị vô hiệu khi chưa chọn gì (server in sẵn `disabled`, JS bật lại khi có món được tick).
- "Xóa" giữ như cũ. Nút "Cập nhật giỏ hàng" đã bỏ ở mục 3b (số lượng tự lưu).

## 3a. Cập nhật: mặc định không tick sản phẩm nào

- Mỗi lần vào trang giỏ hàng (kể cả ngay sau "Thêm vào giỏ hàng"), mọi ô chọn và ô "Chọn tất cả" đều bỏ tick. Các ô có
  `autocomplete="off"` để trình duyệt không tự khôi phục tick cũ khi tải lại.
- Chưa tick món nào:
  - "Tổng cộng" hiện 0 ₫;
  - nút "Tiến hành thanh toán" bị vô hiệu;
  - có dòng gợi ý nhỏ "Chọn sản phẩm bạn muốn mua để thanh toán." (nút trỏ tới dòng này bằng `aria-describedby`).
- Tick món nào thì "Tổng cộng" chỉ cộng món đó, nút bật lên và dòng gợi ý ẩn đi. "Chọn tất cả": tick thì chọn hết, bỏ tick
  thì bỏ hết; tick đủ từng món thì ô này tự tick.
- **Giữ tick qua "Xóa"** (trước mục 3b là cả "Cập nhật giỏ hàng"):
  - Khi gửi form "Xóa", `cart-select.js` thêm các ô ẩn `keep[]` chứa ID đang tick.
  - `CartController::update()` / `remove()` (sau khi qua kiểm tra CSRF) chỉ nhận ID số nguyên còn trong giỏ và lưu vào
    `$_SESSION['cart_selected']`.
  - `CartController::index()` dùng danh sách này **một lần** để tick lại các dòng và tính "Tổng cộng" ban đầu, rồi xóa nó.
  - Không dùng giá trị nào khác từ request. CSRF sai thì không giữ tick.
- Server vẫn từ chối `selected[]` rỗng với thông báo "Vui lòng chọn ít nhất một sản phẩm."
- `Authenticate::clearPurchase()` xóa thêm `cart_selected`.

## 3b. Cập nhật: bỏ nút "Cập nhật giỏ hàng", số lượng tự lưu

**Lỗi trước đó:** sửa ô số lượng 2 → 1 mà chưa bấm "Cập nhật giỏ hàng" thì "Thành tiền", "Tổng cộng" và cả thanh toán vẫn
tính 2, vì giỏ trong phiên chưa đổi.

- Bỏ form `cart-update` và nút "Cập nhật giỏ hàng" trên trang giỏ.
- Ô số lượng tự lưu khi thay đổi:
  - sự kiện `change`, chờ 400 ms (bấm mũi tên liên tục chỉ gửi một lần); Enter cũng lưu;
  - `fetch` POST tới **`scr/actions/cart-quantity.php`** (entrypoint mỏng → `CartController::quantity()`), kèm CSRF của giỏ
    (`cart_csrf_token`, cùng token của form thanh toán).
- Endpoint trả JSON `{ok, quantity, subtotal, subtotal_text, cart_count, message}`, trong đó `quantity` là số lượng thật đã lưu.
  Server kiểm tra:

  | Tình huống | Kết quả |
  |---|---|
  | Chưa đăng nhập | 401 JSON (`login: true`), không chuyển hướng |
  | Quản trị viên | 403 JSON |
  | Gửi bằng GET | 405 |
  | Thiếu hoặc sai CSRF | 403 |
  | ID không phải số nguyên | 422 "Mã sản phẩm không hợp lệ." |
  | ID không có trong giỏ | 404 "Sản phẩm không có trong giỏ hàng." |
  | Số lượng trống, chữ, 0, âm, số lẻ | 422 "Số lượng phải là số nguyên từ 1 trở lên.", không lưu, trả lại số lượng cũ |
  | Vượt tồn kho | Lưu bằng tồn kho, `message` "Chỉ còn X sản phẩm" |
  | Sản phẩm mất hoặc hết hàng | 409, không lưu |

- **Số lượng 0 không còn dùng để xóa**; xóa bằng nút "Xóa". Dòng hướng dẫn đầu trang đổi thành "Chọn sản phẩm muốn mua và
  kiểm tra số lượng; số lượng được lưu ngay khi bạn thay đổi. Bấm "Xóa" để bỏ sản phẩm khỏi giỏ."
- Sau khi lưu, JS cập nhật:
  - "Thành tiền" của dòng (chữ do server định dạng);
  - "Tổng cộng" (chỉ các món đang tick, dùng đơn giá ở `data-price` do server in, số nguyên đồng);
  - số trên huy hiệu "Giỏ hàng" ở navbar.
- Trong lúc chờ hoặc đang lưu, nút "Tiến hành thanh toán" tạm vô hiệu, và form thanh toán bị chặn gửi.
- Giá trị không hợp lệ ở trình duyệt thì không gửi. Ô trả về số cũ và hiện lỗi nhỏ dưới ô (`aria-live`).
- Ô số lượng có `autocomplete="off"`, `min="1"`, để trình duyệt không tự điền lại giá trị cũ khi quay lại trang.
- "Tiến hành thanh toán" vẫn đọc số lượng từ giỏ đã lưu; trang thanh toán kiểm tra tồn kho như cũ.
- Giữ nguyên: mặc định không tick, "Chọn tất cả", nút "Xóa", giữ tick sau khi xóa một món, luồng "Mua ngay" riêng.
- Endpoint cũ `actions/update_cart.php` vẫn còn (không còn nút nào gọi tới) để không đổi hành vi phía server của các test cũ.

## 4. Sau khi đặt hàng thành công

- Nguồn `cart`: chỉ xóa khỏi giỏ các sản phẩm đã đặt. Món chưa chọn vẫn ở lại giỏ.
- Nguồn `buy_now`: giỏ hàng giữ nguyên.
- Luôn xóa `checkout_items`, `checkout_source` cùng các khóa cũ (`checkout_old`, `checkout_error`, `checkout_submit_token`).
- Transaction, khóa `FOR UPDATE`, trừ tồn kho và công thức tiền giữ nguyên (`CheckoutService` không đổi).

## 5. Trang thanh toán

- Nút "Quay lại":
  - nguồn `cart` → "Quay lại giỏ hàng" (`cart.php`);
  - nguồn `buy_now` → "Quay lại sản phẩm" (`product-detail.php?id=<số nguyên>`).
  - Controller dựng link từ ID trong phiên, không nhận URL từ request.
- Tồn kho thay đổi: danh sách thanh toán được đối chiếu như giỏ (`CartService::reconcileCheckout()`).
  - Sản phẩm mất hoặc hết hàng thì bị bỏ; số lượng vượt tồn kho thì hạ xuống bằng tồn kho.
  - Có thay đổi thì quay về giỏ (nguồn `cart`) hoặc trang sản phẩm (nguồn `buy_now`) với thông báo
    "Sản phẩm thanh toán đã thay đổi theo tồn kho. Vui lòng kiểm tra trước khi thanh toán."

## 6. Luồng MVC

```
Mua ngay:      pages/product-detail.php → actions/add_cart.php (action=buy_now) → CartController::add()
               → CartService::setCheckout([id => qty], 'buy_now') → pages/checkout.php
Giỏ hàng:      pages/cart.php (ô chọn) → actions/cart-checkout.php → CartController::checkoutSelected()
               → CartService::setCheckout(items từ giỏ, 'cart') → pages/checkout.php
Thanh toán:    pages/checkout.php → CheckoutController::index() (reconcileCheckout, nút Quay lại)
Đặt hàng:      actions/checkout.php → CheckoutController::place() → CheckoutService::place(checkout_items)
               → nguồn cart: CartService::removeMany(id đã đặt); luôn clearCheckout()
```

## 7. File tạo / sửa

| File | Thay đổi |
|---|---|
| `scr/actions/cart-checkout.php` (mới) | Entrypoint mỏng → `CartController::checkoutSelected()` |
| `scr/actions/cart-quantity.php` (mới, mục 3b) | Entrypoint mỏng → `CartController(true)->quantity()` (JSON) |
| `scr/assets/js/cart-select.js` (mới) | Tổng tiền các dòng đang chọn, "Chọn tất cả", vô hiệu nút và hiện gợi ý khi chưa chọn, gửi `keep[]` khi Xóa; số lượng tự lưu (fetch, chờ 400 ms), cập nhật Thành tiền / Tổng cộng / huy hiệu, khóa thanh toán khi đang lưu |
| `scr/backend/Services/CartService.php` | `checkoutItems()`, `checkoutSource()`, `setCheckout()`, `clearCheckout()`, `reconcileCheckout()`, `removeMany()` |
| `scr/backend/Controllers/Storefront/CartController.php` | "Mua ngay" không thêm vào giỏ; thêm `checkoutSelected()`; giữ các dòng đang tick qua Xóa (`keep[]` → `cart_selected`); `quantity()` lưu một dòng và trả JSON, từ chối đăng nhập/vai trò bằng JSON |
| `scr/backend/Controllers/Storefront/CheckoutController.php` | Chỉ dùng `checkout_items`; nút Quay lại theo nguồn; sau khi đặt chỉ xóa món đã đặt |
| `scr/backend/Middleware/Authenticate.php` | `clearPurchase()` xóa thêm `checkout_items`, `checkout_source` |
| `scr/frontend/Views/storefront/cart/index.php` | Cột ô chọn (mặc định không tick, tick lại các dòng được giữ), "Chọn tất cả", form POST "Tiến hành thanh toán", nút vô hiệu và dòng gợi ý khi chưa chọn; bỏ nút/form "Cập nhật giỏ hàng", ô số lượng tự lưu (`data-price`, `autocomplete="off"`, `min="1"`, dòng lỗi), dòng hướng dẫn mới |
| `scr/frontend/Views/storefront/checkout/index.php` | Link "Quay lại" lấy từ controller |
| `scr/assets/css/style.css` | Cột ô chọn trong bảng giỏ |

## 8. Kiểm thử

Test mới / cập nhật:

- `tests/cart-mvc.php` (chạy trong product-management):
  - "Mua ngay" không thêm vào giỏ, danh sách thanh toán chỉ có sản phẩm đó;
  - **Mua ngay A, rời trang, Mua ngay B → trang thanh toán chỉ có B; giỏ không có A hay B**;
  - kiểm tra tồn kho chỉ tính số lượng mua, vượt tồn kho quay về trang sản phẩm;
  - giỏ có A, B, C, chọn A và C → thanh toán chỉ A, C, đặt xong giỏ còn B;
  - "Mua ngay" khi giỏ đang có món khác → đặt xong giỏ vẫn nguyên;
  - `selected[]` rỗng, ID không có trong giỏ, ID không phải số, mảng lồng, thiếu/sai CSRF, GET → bị từ chối;
  - tồn kho giảm sau khi chọn → danh sách được đối chiếu, quay về đúng trang;
  - (mục 3a) vào giỏ ngay sau "Thêm vào giỏ hàng" không có ô nào checked, "Tổng cộng" 0 ₫, nút có `disabled`, có dòng gợi ý;
    "Cập nhật giỏ hàng" giữ đúng các ID đã chọn (bỏ ID không có trong giỏ, "abc", "1.5", "-1"), đổi số lượng vẫn giữ tick và
    tổng tính theo số lượng mới; chọn đủ thì "Chọn tất cả" được tick; "Xóa" giữ các dòng khác; CSRF sai không giữ tick;
    tick chỉ dùng một lần.
  - (mục 3b) endpoint `cart-quantity.php`: từ chối thiếu/sai CSRF, GET, chưa đăng nhập (401 JSON), ID lạ, ID không có trong
    giỏ, số lượng trống/chữ/0/âm/lẻ (giỏ không đổi, trả lại số cũ); lưu 2 → 1 đúng JSON; vượt tồn kho bị giới hạn với
    "Chỉ còn 9 sản phẩm"; thanh toán sau khi lưu dùng số 1; giỏ không còn nút/form "Cập nhật giỏ hàng".
- `tests/cart-links-browser.mjs` (chạy bằng `php tests/cart-links.php --isolated --browser`, mục 3b): đổi 2 → 1 thì
  "Thành tiền", "Tổng cộng" và huy hiệu đổi ngay; nút thanh toán bị khóa trong lúc lưu; tải lại trang vẫn là 1; nhập 0 thì
  ô trả về 1 kèm lỗi; vượt tồn kho thì về tồn kho với "Chỉ còn X sản phẩm"; thanh toán đúng số lượng 1.
- `tests/storefront-ui.php`: ô số lượng tự lưu (min 1, `autocomplete="off"`, không thuộc form cập nhật), danh sách form
  dùng `cart-checkout` thay `update_cart`.
- `tests/checkout-mvc.php`: phiên mẫu đặt cả danh sách thanh toán; thông báo mới khi không có danh sách; đối chiếu danh sách.
- `tests/cart-links.php`, `tests/customer-purchase-access.php`: đi qua bước "Tiến hành thanh toán" như người dùng thật.
- `tests/storefront-addresses.php`, `tests/phone-password.php`, `tests/favicon.php`, `tests/storefront-top.php`,
  `tests/vietnamese-ui.php`: phiên mẫu đặt thêm danh sách thanh toán.

## 9. Checklist XAMPP (tái hiện đúng tình huống trong video)

- [ ] Đăng nhập tài khoản khách hàng. Ghi lại giỏ hàng hiện có (có thể để trống).
- [ ] Mở sản phẩm **Ốp pô**, bấm **Mua ngay** → trang thanh toán chỉ có Ốp pô, nút dưới form là "Quay lại sản phẩm".
- [ ] Bấm "Quay lại sản phẩm" (hoặc nút Back của trình duyệt) → mở giỏ hàng: **không có** Ốp pô.
- [ ] Mở sản phẩm **Sạc USB gắn xe máy**, bấm **Mua ngay** → trang thanh toán **chỉ còn Sạc USB**, không có Ốp pô.
- [ ] Đặt hàng → đơn mới chỉ có Sạc USB. Giỏ hàng giữ nguyên như lúc đầu.
- [ ] Thêm 3 sản phẩm vào giỏ → mở giỏ: **không ô nào được tick**, "Tổng cộng" 0 ₫, nút "Tiến hành thanh toán" mờ, có dòng
      "Chọn sản phẩm bạn muốn mua để thanh toán."
- [ ] Tick một dòng → "Tổng cộng" bằng thành tiền dòng đó, nút sáng lên, dòng gợi ý ẩn. Tick đủ cả 3 → ô "Chọn tất cả" tự tick.
      Bỏ tick "Chọn tất cả" → bỏ hết, quay lại 0 ₫.
- [ ] Trang giỏ **không còn** nút "Cập nhật giỏ hàng". Tick một dòng có số lượng 2, đổi ô số lượng 2 → 1 (bấm mũi tên hoặc gõ rồi
      bấm ra ngoài) → "Thành tiền", "Tổng cộng" và số trên huy hiệu "Giỏ hàng" đổi ngay, không cần bấm nút nào.
- [ ] Tải lại trang (F5) → ô vẫn là 1. Tick dòng đó, bấm "Tiến hành thanh toán" → trang thanh toán ghi "Số lượng: 1".
- [ ] Gõ 0 hoặc xóa trống ô rồi bấm ra ngoài → ô trả về số cũ, dưới ô có dòng đỏ "Số lượng phải là số nguyên từ 1 trở lên."
- [ ] Gõ số lớn hơn tồn kho → ô tự về số tồn kho, dưới ô báo "Chỉ còn X sản phẩm".
- [ ] Tick 2 dòng, bấm "Xóa" một dòng chưa tick → các dòng đang tick vẫn giữ sau khi trang tải lại.
- [ ] Tải lại trang (F5) hoặc vào lại giỏ → lại không ô nào được tick.
- [ ] Chọn 2 dòng, bấm "Tiến hành thanh toán" → trang thanh toán chỉ có 2 sản phẩm đó, nút "Quay lại giỏ hàng".
- [ ] Đặt hàng → giỏ còn đúng dòng chưa chọn.
- [ ] Nhập số lượng "Mua ngay" lớn hơn tồn kho → ở lại trang sản phẩm với thông báo "Số lượng vượt tồn kho".
- [ ] Nhấn Ctrl+F5 nếu trình duyệt còn giữ CSS/JS cũ.
