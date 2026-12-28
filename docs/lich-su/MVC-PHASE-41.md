# Giai đoạn 41 — Sắp xếp lại thẻ sản phẩm ở trang yêu thích

## Vấn đề

Trên trang `pages/favorites.php`:

- mỗi thẻ có 3 nút xếp chồng, rộng khác nhau ("Xem chi tiết" rộng hết thẻ, "Bỏ yêu thích" và "Thêm vào giỏ hàng" ngắn,
  lệch nhau);
- nút của các thẻ không thẳng hàng khi có tên sản phẩm dài 2 dòng;
- kiểu thẻ khác thẻ ở `products.php`.

DB thật không bị ghi.

## Thay đổi

- **Dùng chung thẻ của trang sản phẩm.**
  - Partial `scr/frontend/includes/storefront/product-card.php` (giai đoạn 38) có thêm chế độ `$cardMode = 'favorite'`.
  - Hai chế độ cùng khung thẻ (`card product-card h-100`), cùng ô ảnh và vị trí nút trái tim, cùng kiểu giá. Chỉ khác
    phần nội dung và nút.
  - Chế độ mặc định (trang sản phẩm, trang chủ) giữ nguyên markup cũ.
- **Ảnh và tên là link** tới `product-detail.php?id=…`.
  - Link ảnh có `tabindex="-1"` và `aria-hidden="true"`, để bàn phím và trình đọc màn hình chỉ gặp một link mỗi thẻ.
  - Tên tối đa 2 dòng (`-webkit-line-clamp: 2`); dài hơn thì hiện "…", tên đầy đủ nằm trong `title`.
  - Đã bỏ nút "Xem chi tiết".
- **Nút trái tim đặc màu đỏ** ở góc trên phải ảnh, như trang sản phẩm: `aria-label` và `title` "Bỏ yêu thích".
  - Giữ cơ chế cũ: form POST + CSRF tới `actions/toggle_favorite.php`, `operation=remove`, `source=favorites`.
  - Bỏ xong, trang tải lại với thông báo "Đã bỏ sản phẩm yêu thích." và thẻ biến mất.
  - Đã bỏ nút chữ "Bỏ yêu thích".
- **Một nút ở đáy thẻ:** "Thêm vào giỏ hàng" có icon giỏ (`bi-cart-plus`), nền đỏ thương hiệu, rộng hết thẻ (`w-100`),
  cao ≥ 44px.
  - Form `actions/add_cart.php` như cũ (CSRF, số lượng 1).
  - Hết hàng: nút bị vô hiệu hóa, chữ "Hết hàng".
- **Căn hàng:**
  - thẻ `h-100` trong cột của hàng Bootstrap, `card-body` là `d-flex flex-column`;
  - khối nút có `mt-auto` nên luôn nằm ở đáy;
  - vì vậy nút của các thẻ trong một hàng thẳng hàng, dù tên 1 hay 2 dòng.
- **Nội dung thẻ** theo thứ tự tên → giá (`Money::format`) → "Còn hàng: N" hoặc nhãn "Hết hàng" → nút.
  Model `Favorite::products` không lấy danh mục và thương hiệu, nên thẻ yêu thích không có hai dòng này như thẻ ở trang
  sản phẩm.
- **Lưới** giống `products.php` (`col-xl-3 col-lg-4 col-sm-6`): 4 / 3 / 2 / 1 cột.
- **Trang trống:** giữ "Bạn chưa có sản phẩm yêu thích." kèm "Khám phá sản phẩm".
- **Đã xóa:**
  - markup thẻ riêng của trang yêu thích (ảnh chỉ hiện khi có, `h2` tên thường, nút "Xem chi tiết" `btn-dark`, nút
    chữ "Bỏ yêu thích", form thêm giỏ không rộng hết);
  - lưới `row g-4` riêng.

  Trang yêu thích chưa từng có CSS riêng, nên không có CSS cũ cần xóa. CSS mới chỉ có 6 quy tắc cho chế độ yêu thích
  (link ảnh, tên 2 dòng, dòng tồn kho, nút 44px).

## File

| File | Thay đổi |
|---|---|
| `scr/frontend/includes/storefront/product-card.php` | Thêm chế độ `favorite`; chế độ thường không đổi. |
| `scr/frontend/Views/storefront/favorites/index.php` | Dùng partial thẻ chung, lưới như trang sản phẩm, tiêu đề cách lưới (`mb-4`). |
| `scr/assets/css/style.css` | Quy tắc cho thẻ yêu thích: tên 2 dòng, dòng tồn kho, nút ≥ 44px, link ảnh. |
| `tests/favorites-card.php`, `tests/favorites-card-browser.mjs` | **Suite mới.** |
| `tests/money-format.php` | Số view tự gọi `Money::format` 12 → 11; partial thẻ dùng `Money::format` ở cả hai chế độ. |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại. Xem ghi chú bên dưới. |

**Ghi chú snapshot:**

- Diff snapshot không có file code nào thuộc nhóm được bảo vệ: partial, view và CSS đều nằm ngoài các nhóm này.
- Diff chỉ có ảnh `scr/assets/images/products/Honda_Air Blade_Dây_Curoa.jpg` (thêm ngày 23/11/2026 14:40). Ảnh này do
  người dùng tự thêm; không phải thay đổi của giai đoạn này, và chưa sản phẩm nào trong DB dùng nó.
- Snapshot được tạo lại có ảnh này theo lựa chọn của người dùng.

Test yêu thích cũ (`tests/storefront-favorites.php`, phần trình duyệt trong `storefront-ui-browser.mjs`) không tìm nút
chữ "Xem chi tiết" hay "Bỏ yêu thích", nên không phải sửa. Kiểm tra "Favorites only in-stock add-to-cart form" (1 form
thêm giỏ, 2 form trái tim) vẫn đúng với thiết kế mới.

## Kiểm thử

Suite mới **`tests/favorites-card.php --isolated [--browser]`**:

- **Dữ liệu test:** DB cô lập, một khách hàng có 6 sản phẩm yêu thích:
  - tên ngắn, tên 2 dòng, tên dài hơn 2 dòng;
  - một sản phẩm hết hàng;
  - ảnh thật của cửa hàng, chỉ chép vào bản sao tạm.
- **PHP (10; 11 khi chạy kèm trình duyệt):**
  - **Từng thẻ:**
    - ảnh và tên là link `product-detail.php?id=…`, `title` là tên đầy đủ;
    - giá "123.456 ₫"; "Còn hàng: N" hoặc "Hết hàng";
    - đúng 1 nút trái tim đỏ (`bi-heart-fill`, "Bỏ yêu thích", POST `remove`);
    - đúng 1 nút submit "Thêm vào giỏ hàng" (`w-100`, icon giỏ, CSRF), hoặc nút "Hết hàng" bị vô hiệu hóa;
    - khối nút `mt-auto`; lớp cột 4/3/2/1.
  - **Toàn trang:** không còn "Xem chi tiết" và nút chữ "Bỏ yêu thích".
  - **Không ảnh hưởng chỗ khác:** thẻ ở trang sản phẩm không đổi.
  - **CSS và view:** CSS cắt tên 2 dòng, nút ≥ 44px; view dùng partial chung.
  - **Nút trái tim:**
    - CSRF sai → 403, sản phẩm vẫn trong danh sách yêu thích;
    - đúng → bỏ khỏi DB test, quay về trang có "Đã bỏ sản phẩm yêu thích.", thẻ biến mất.
  - **Thêm vào giỏ** từ trang yêu thích: sản phẩm có trong giỏ.
  - **Trang trống:** có thông báo và "Khám phá sản phẩm".
- **Trình duyệt (Edge headless, 13), ở 1440 và 390:**
  - số thẻ trên một hàng (4 / 1);
  - trong mỗi hàng các thẻ cao bằng nhau và nút có cùng tọa độ top (sai lệch ≤ 1px);
  - nút rộng bằng thân thẻ, cao ≥ 44px, nằm ở đáy;
  - tên dài dừng ở 2 dòng; ở 1440 thẻ tên 1 dòng và thẻ tên 2 dòng cùng hàng vẫn thẳng nút;
  - thẻ hết hàng có nút "Hết hàng" bị vô hiệu hóa;
  - trái tim đỏ ở góc trên phải ảnh;
  - không tràn ngang; không lỗi console.

### Số check

Mỗi lệnh chạy một lần. PHP lint 184/184 (trước 183), `node --check` 18/18 (trước 17), `git diff --check` đạt.

| Kiểm thử | Trước (39) | Sau (41) |
|---|---|---|
| favorites-card.php `--isolated` (mới) | — | **10/10** |
| `favorites-card.php --isolated --browser` (PHP / trình duyệt) | — | **11 / 13** |
| money-format.php | 68/68 | **68/68** (kiểm tra số view cập nhật) |
| final-handover.php `--isolated` | 520/520 | **524/524** |
| **Tổng các suite** | 3166/3166 | **3180/3180** |
| `--favorites-browser` (PHP / trình duyệt) | 1857 / 468 | 1857 / 468 |
| các chế độ trình duyệt khác | không đổi | không đổi, đạt |

Lượt chạy toàn phần có hai chỗ hỏng; cả hai đã sửa và chạy lại đạt.

- **money-format:** kiểm tra "Money::format dùng ở 12 view" thấy còn 11, vì giá ở trang yêu thích nay nằm trong partial
  thẻ chung. Đã cập nhật: 11 view, cộng partial dùng `Money::format` cho cả hai chế độ thẻ, và trang yêu thích phải
  dùng partial. Chạy lại: 68/68.
- **final-handover:** báo cáo trỏ tới ảnh chưa được chép vào `img/phase41/` lúc chạy. Đã chép ảnh; chạy lại đạt (số
  trong bảng).

Các suite khác giữ nguyên số và đạt.

## Ảnh chụp

| | |
|---|---|
| Desktop 1440 (có tên 2 dòng, tên bị cắt "…", thẻ hết hàng) | *(ảnh minh họa `yeu-thich-1440.png` đã xóa)* |
| Mobile 390 | *(ảnh minh họa `yeu-thich-390.png` đã xóa)* |

## Checklist XAMPP

- Đăng nhập khách hàng, thêm vài sản phẩm vào yêu thích (có một sản phẩm hết hàng), mở "Tài khoản ▾ → Yêu thích".
- Nút "Thêm vào giỏ hàng" cùng hàng thẳng nhau.
- Bấm trái tim đỏ thì sản phẩm biến mất, có thông báo "Đã bỏ sản phẩm yêu thích.".
