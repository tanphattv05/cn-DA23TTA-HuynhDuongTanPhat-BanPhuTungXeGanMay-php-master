# Giai đoạn 34 — Nút "Mua ngay" ở trang chi tiết sản phẩm

Trang `product-detail.php` có thêm nút "Mua ngay" bên phải nút "Thêm vào giỏ hàng". Hai nút dùng chung một form,
một ô số lượng và một CSRF token. "Mua ngay" thêm vào giỏ theo đúng logic cũ rồi chuyển tới trang thanh toán. Không
đổi schema; DB thật không bị ghi.

## Luồng xử lý

```
product-detail.php — form POST ../actions/add_cart.php
  csrf_token, product_id, quantity
  <button name="action" value="add_to_cart">Thêm vào giỏ hàng</button>   (bên trái, nút mặc định khi nhấn Enter)
  <button name="action" value="buy_now">Mua ngay</button>                (bên phải)

actions/add_cart.php → CartController::__construct
  Authenticate::requireCustomer(true)   khách chưa đăng nhập → login (nhớ product_id như cũ); admin → 403
CartController::add()
  post(): phải là POST + CSRF hợp lệ    sai → trang giỏ hàng + "Phiên gửi biểu mẫu không hợp lệ" (như cũ)
  product_id, quantity: số nguyên ≥ 1
  CartProduct::find(), còn hàng
  buy_now: số trong giỏ + số lượng ≤ tồn kho  (vượt → từ chối, không giới hạn như "Thêm vào giỏ hàng")
  CartService::add()                     cộng dồn vào giỏ (session), đúng hàm cũ
  buy_now  → 303 ../pages/checkout.php
  add_to_cart (hoặc không có action) → 303 ../pages/cart.php + thông báo, như cũ
```

- **"Mua ngay" lỗi** (số lượng 0/âm/không phải số, vượt tồn kho, sản phẩm không tồn tại hoặc hết hàng): quay lại
  `product-detail.php?id=<id đã kiểm tra>` (303), thông báo hiện một lần trên trang chi tiết (`$_SESSION['product_flash']`,
  `ProductController::detail()` đọc rồi xóa). Không chuyển tới thanh toán, giỏ không đổi.
- Khi `product_id` không phải số hợp lệ thì không có trang chi tiết để quay lại, nên thông báo hiện ở trang giỏ hàng,
  giống "Thêm vào giỏ hàng".
- **"Thêm vào giỏ hàng" giữ nguyên hành vi cũ.** Lỗi chuyển tới trang giỏ hàng; số lượng vượt tồn kho thì giới hạn
  theo tồn kho và báo "đã giới hạn".
- **Không tạo đơn** ở bước "Mua ngay". Đơn chỉ tạo khi bấm "Đặt hàng" ở trang thanh toán (transaction, `FOR UPDATE`,
  token chống gửi trùng như cũ).
- **Địa chỉ chuyển hướng cố định** trong code; không nhận URL từ request.

## Giao diện

- **"Thêm vào giỏ hàng":** viền đỏ thương hiệu, nền trắng, giữ icon giỏ.
- **"Mua ngay":** nền đỏ thương hiệu `#c62032`, chữ trắng.
- **Kích thước và bố cục:** cùng hàng, cao (48px) và rộng bằng nhau (lưới 2 cột, tối đa 32rem). Thứ tự trong HTML
  trùng thứ tự hiển thị (không dùng `order`), nên Tab đi số lượng → "Thêm vào giỏ hàng" → "Mua ngay".
- **Điện thoại:** mỗi nút một nửa chiều ngang. Dưới 360px xếp dọc, "Thêm vào giỏ hàng" ở trên.
- **"← Quay lại sản phẩm":** link chữ nhỏ dưới hàng nút, không gạch chân, hover đỏ.
- **Hết hàng:** giữ khung "Sản phẩm hiện đã hết hàng", hai nút cùng kiểu đều `disabled`, không có form gửi đi.
- **Thông báo lỗi "Mua ngay":** khung đỏ (`role="alert"`) phía trên khu vực mua.

| | |
|---|---|
| Máy tính 1440px | *(ảnh minh họa `chi-tiet-desktop.png` đã xóa)* |
| Điện thoại 390px | *(ảnh minh họa `chi-tiet-mobile.png` đã xóa)* |

Ảnh chụp trên site thật (chỉ GET; khách chưa đăng nhập).

## File

| File | Thay đổi |
|---|---|
| `scr/backend/Controllers/Storefront/CartController.php` | `add()` xử lý `action=buy_now`: chặn vượt tồn kho, chuyển tới checkout; lỗi gọi `backToProduct()`. |
| `scr/backend/Controllers/Storefront/ProductController.php` | `detail()` đọc và xóa `product_flash`, truyền `$purchaseFlash`. |
| `scr/frontend/Views/storefront/products/detail.php` | Hai nút submit (`name="action"`), trạng thái hết hàng 2 nút disabled, khung thông báo, link "← Quay lại sản phẩm". |
| `scr/assets/css/style.css` | `.purchase-actions`, `.purchase-add`, `.purchase-buy`, `.back-link`. |
| `tests/cart-mvc.php` | +21 kiểm tra "Mua ngay" (chạy trong harness architecture-finalization). |
| `tests/storefront-ui.php` | Kiểm tra hết hàng: 2 nút disabled đúng thứ tự (trước: 1 nút). |
| `tests/storefront-ui-browser.mjs` | +10 kiểm tra bố cục / Tab / hết hàng / lỗi console. |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng `CartController.php`, `ProductController.php`. |

Entrypoint `actions/add_cart.php` không đổi.

## Kiểm thử

Mỗi lệnh chạy một lần. PHP lint 172/172, `node --check` 10/10, `git diff --check` đạt.

| Kiểm thử | Trước (32.6) | Sau (34) |
|---|---|---|
| architecture-finalization.php `--isolated` | 1763/1763 | **1784/1784** |
| final-handover.php `--isolated` | 459/459 | **463/463** |
| Các suite `--isolated` khác | không đổi | không đổi |
| **Tổng các suite `--isolated`** | 2730/2730 | **2755/2755** |
| `--navbar-browser` (PHP / trình duyệt) | 1765 / 429 | **1786 / 439** |
| `--favorites-browser` (PHP / trình duyệt) | 1765 / 447 | **1786 / 457** |
| `--browser` bộ chọn xe, `--chat-browser` | 94 / 74, 27 | 94 / 74, 27 |
| Kiểm tra trên site thật (chỉ GET) | — | 4/4 |

**cart-mvc (+21, DB test cô lập):**

- Trang chi tiết có đúng 1 form, chung ô số lượng và CSRF; nút "Thêm vào giỏ hàng" (`add_to_cart`) đứng trước
  "Mua ngay" (`buy_now`); "Quay lại sản phẩm" là link chữ.
- Đã đăng nhập, "Mua ngay" số lượng 2 → giỏ có 2, chuyển tới `checkout.php`. Trang thanh toán hiện sản phẩm, chưa
  tạo đơn, tồn kho chưa đổi.
- Sản phẩm đã có trong giỏ thì cộng dồn. `action=add_to_cart` giữ hành vi cũ.
- Vượt tồn kho (đã có 3, thêm 2, còn 4), số lượng `0`, `-1`, `abc`, `1.5`, sản phẩm không tồn tại, sản phẩm hết hàng:
  quay lại đúng trang chi tiết, thông báo hiện một lần, giỏ không đổi, không tới thanh toán (7 kiểm tra).
- Mã sản phẩm không phải số: thông báo ở trang giỏ hàng như "Thêm vào giỏ hàng".
- Thiếu / sai / dạng mảng CSRF: bị từ chối như "Thêm vào giỏ hàng" (3 kiểm tra + thông báo).
- Đặt hàng ở trang thanh toán sau "Mua ngay": 1 đơn, trừ tồn kho đúng một lần, gửi lại cùng token không tạo đơn thứ
  hai, giỏ được xóa.
- Khách chưa đăng nhập: chuyển tới đăng nhập như "Thêm vào giỏ hàng". Admin: 403 như "Thêm vào giỏ hàng".

**storefront-ui:** khi hết hàng có đúng 2 nút disabled ("Thêm vào giỏ hàng", "Mua ngay"), không có form gửi đi.
Kiểm tra cũ chờ 1 nút được đổi theo yêu cầu mới.

**Trình duyệt** (trang chi tiết thật qua fixture giao diện, 320 / 390 / 1440):

- "Thêm vào giỏ hàng" bên trái "Mua ngay" (so `getBoundingClientRect().left`). Ở 320px xếp dọc, nút giỏ ở trên.
- Cùng form, cùng cao (≥ 44px) và rộng; đúng màu; có icon giỏ; link quay lại ở dưới, không gạch chân; không tràn ngang.
- Tab: số lượng → "Thêm vào giỏ hàng" → "Mua ngay" (có outline).
- Hết hàng: 2 nút disabled, cùng bố cục.
- Không lỗi console / exception (1 kiểm tra chung).

**Lỗi gặp khi viết test:** fixture đầu tiên tên "Buy now item" làm hỏng test tìm kiếm "NoSuchCatalog17". Từ "now" bắt
đầu bằng "no", nên khớp ở bước 2 của tìm kiếm gần đúng (giai đoạn 33). Đã đổi tên fixture thành "Direct purchase item".

## Checklist XAMPP

- Không cần migration.
- Đăng nhập khách hàng, mở chi tiết sản phẩm còn hàng, chọn số lượng, bấm "Mua ngay" → trang thanh toán có sản
  phẩm; bấm "Đặt hàng" để tạo đơn.
- Nhập số lượng lớn hơn tồn kho rồi bấm "Mua ngay" → quay lại trang chi tiết với thông báo đỏ.
- Sản phẩm hết hàng: hai nút mờ, không bấm được.
