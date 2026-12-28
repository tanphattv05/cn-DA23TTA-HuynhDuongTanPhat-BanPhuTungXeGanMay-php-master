# Giai đoạn 53 — Bấm vào bất kỳ vị trí nào trên thẻ sản phẩm để mở trang chi tiết

Trước đây chỉ bấm vào **ảnh** hoặc **tên** mới mở được trang chi tiết. Nay bấm vào bất kỳ chỗ nào trên thẻ đều mở trang
chi tiết: ảnh, danh mục, tên, giá, thương hiệu, "Còn hàng", khoảng trắng. Riêng **nút tim** chỉ đổi trạng thái yêu thích.

## Thẻ sản phẩm: một partial dùng chung

Thẻ đã được gom về một partial từ giai đoạn 42.1: `scr/frontend/includes/storefront/product-card.php`. Mọi nơi hiển
thị thẻ đều dùng partial này:

| Nơi hiển thị | View |
|---|---|
| Danh sách sản phẩm, kết quả tìm kiếm, tra cứu theo hãng / dòng xe, lọc danh mục, phân trang | `storefront/products/index.php` |
| Trang chủ "Sản phẩm mới" | `storefront/home/index.php` |
| Yêu thích | `storefront/favorites/index.php` |

Trang chi tiết không có khối "sản phẩm liên quan", nên không có thẻ nào khác cần sửa.

## Cách làm

- **Liên kết tên sản phẩm** thêm class `stretched-link` của Bootstrap 5 (bản local). Lớp `::after` của liên kết phủ kín
  thẻ `.card` (`position: relative`), nên bấm chỗ nào trên thẻ cũng là bấm vào liên kết tên.
- **Không bọc cả thẻ trong `<a>`**, nên không có nút hay form nằm trong thẻ `<a>`. Mỗi thẻ vẫn chỉ có một liên kết trong
  thứ tự Tab: liên kết tên. Liên kết ở ảnh vẫn giữ `tabindex="-1"`, `aria-hidden="true"`.
- **Nút tim** (`.product-card-favorite`) có `z-index: 2`, nằm trên lớp stretched-link. Khách chưa đăng nhập thấy tim là
  liên kết tới trang đăng nhập, cũng nằm trên lớp đó.
- Thẻ có `id="san-pham-<id>"` để nút tim quay về đúng thẻ.

### Nút tim chỉ đổi trạng thái yêu thích

Trước giai đoạn này, tim trên thẻ ở trang Sản phẩm và trang chủ gửi `source=product`. Vì vậy sau khi lưu, website
**chuyển sang trang chi tiết**, trái với yêu cầu "bấm tim không mở trang chi tiết". Nay:

| Tim nằm ở | Gửi | Sau khi lưu / bỏ, quay về |
|---|---|---|
| Thẻ ở trang Sản phẩm (kể cả tìm kiếm, lọc, tra cứu xe, trang 2…) | `source=catalog` + `return_query` | `pages/products.php?<cùng bộ lọc và trang>#san-pham-<id>` |
| Thẻ ở trang chủ | `source=home` | `index.php#san-pham-<id>` |
| Thẻ ở trang Yêu thích | `source=favorites` | `pages/favorites.php` kèm thông báo (như cũ) |
| Nút "Yêu thích" ở trang chi tiết | `source=product` | trang chi tiết kèm thông báo (như cũ) |

- **Phản hồi khi bấm tim trên thẻ:** tim đổi màu và `aria-pressed` đổi ngay tại thẻ đó, nên không cần thông báo. Thông báo
  cũng không bị để lại trong session để hiện ở trang khác.
- **Khi lưu lỗi** (CSDL không sẵn sàng), website vẫn chuyển sang trang chi tiết kèm câu "Tính năng yêu thích chưa sẵn
  sàng…" như trước, để lỗi không bị im lặng.
- **An toàn chuyển hướng:**
  - đường dẫn đích do code quyết định (`products.php`, `index.php`, `favorites.php`, `product-detail.php`);
  - `return_query` được tách lại, chỉ giữ các khóa bộ lọc (`q`, `category`, `min_price`, `max_price`, `stock`, `sort`,
    `vehicle_brand`, `vehicle_model`, `page`) có giá trị là chuỗi, rồi mã hóa lại bằng `http_build_query`;
  - URL ngoài, khóa lạ, mảng và ký tự xuống dòng đều bị bỏ hoặc mã hóa;
  - `source` lạ thì về `favorites.php` như cũ.

## CSS (`scr/assets/css/style.css`)

- `.product-card { position:relative; cursor:pointer; }`: cả thẻ có con trỏ bàn tay.
- Hiệu ứng rê chuột hiện có giữ nguyên: nhấc lên 4px, đổ bóng.
- `.product-card-favorite { …; z-index:2; }`.
- **Viền focus bàn phím:**
  - Tab vào tên sản phẩm thì cả thẻ có viền đỏ 3px (`:focus-within` kèm `:has(.product-card-name-link:focus-visible)`).
  - Bấm chuột thì không hiện viền.
  - Tab sang nút tim thì chỉ tim có viền riêng.
  - Quy tắc đặt trong `@supports selector(:has(*))`: trình duyệt không hỗ trợ `:has` vẫn giữ viền focus mặc định của
    liên kết.

## Luồng MVC

- **Controller:**
  - `ProductController::index()` đặt `$favoriteState['return']` = `catalog` + query hiện tại (dựng bằng `catalogUrl()`
    đã có).
  - `HomeController::index()` đặt `$favoriteState['return']` = `home`.
  - `FavoriteController::toggle()` chọn đích theo `source` và dựng lại query qua allowlist `CATALOG_KEYS`.
- **View / partial:**
  - `favorite-button.php` in `source` và `return_query` (đã escape);
  - `product-card.php` thêm `stretched-link` và `id` cho thẻ.
- Không có SQL mới, không đổi Model và không đổi schema.

## File tạo / sửa

| File | Thay đổi |
|---|---|
| `scr/frontend/includes/storefront/product-card.php` | `stretched-link` ở liên kết tên; `id="san-pham-<id>"`; chú thích |
| `scr/frontend/includes/storefront/favorite-button.php` | `source` theo nơi đặt tim; `return_query` cho trang Sản phẩm |
| `scr/backend/Controllers/Storefront/FavoriteController.php` | Đích quay về `catalog` / `home` (về đúng thẻ, không thông báo); `catalogQuery()` allowlist |
| `scr/backend/Controllers/Storefront/ProductController.php` | `$favoriteState['return']` (bộ lọc + trang hiện tại) |
| `scr/backend/Controllers/Storefront/HomeController.php` | `$favoriteState['return'] = ['source' => 'home']` |
| `scr/assets/css/style.css` | `cursor:pointer`, `position:relative`, tim `z-index:2`, viền focus cả thẻ |
| `tests/product-card-click.php`, `tests/product-card-click-browser.mjs` | Test mới (dùng tên bảng mới của giai đoạn 51) |
| `tests/product-card-cart.php`, `tests/favorites-card.php`, `tests/home-navbar-admin.php` | Chỉ đổi tên bảng trong SQL sang tên mới (4 / 10 / 18 chỗ); nội dung kiểm tra giữ nguyên |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại: khác đúng 3 controller trên |
| `docs/TESTING.md`, `docs/lich-su/README.md`, `docs/lich-su/img/phase53/` | Tài liệu, ảnh chụp |

## Kiểm thử

`php -l` các file PHP đã sửa: không lỗi.

**`D:/xampp/php/php.exe tests/product-card-click.php --isolated --browser`: 29/29 đạt.** Phần trình duyệt (Edge headless)
đạt **24/24**.

- **A. Cấu trúc thẻ** (7 danh sách):
  - danh sách: Sản phẩm trang 1 / trang 2, tìm "Denso", tra cứu dòng xe, tra cứu hãng + sắp xếp, trang chủ, Yêu thích;
  - mỗi thẻ có đúng 1 `.stretched-link` là liên kết tên tới chi tiết;
  - không có `<a>` bọc thẻ, không có nút/form trong `<a>`;
  - form tim gửi đúng `source` và `return_query`;
  - trang chi tiết vẫn gửi `source=product`;
  - khách chưa đăng nhập: tim là liên kết tới login.
- **B. Nút tim:**
  - trang 2, tìm kiếm, tra cứu dòng xe, trang chủ: bấm tim thì lưu/bỏ, quay về đúng danh sách tại `#san-pham-<id>`, tim
    đổi trạng thái, không để lại thông báo;
  - trang Yêu thích và trang chi tiết giữ hành vi cũ.
- **C. Điểm quay về chỉ do code quyết định:** 7 trường hợp gồm URL ngoài, `//evil`, mảng, CR/LF, `source` lạ.
- **D. Lưu lỗi:** về trang chi tiết với thông báo lỗi.
- **E. CSS:** đúng các quy tắc trên; hiệu ứng rê chuột giữ nguyên.
- **Trình duyệt, máy tính 1440 (chuột thật) và điện thoại 390 (giả lập chạm):**
  - bấm/chạm vào ảnh, giá, thương hiệu, "Còn hàng", danh mục, khoảng trắng: đều mở chi tiết sản phẩm. Kiểm cả phần tử
    trên cùng tại điểm bấm (`elementFromPoint`);
  - bấm/chạm tim 2 lần: lưu rồi bỏ, ở lại danh sách, thẻ hiện trong màn hình;
  - con trỏ bàn tay; rê chuột nhấc thẻ;
  - nhấn chuột không hiện viền focus; Tab vào tên thì thẻ có viền đỏ 3px; Tab sang tim không có viền cả thẻ; Enter mở chi
    tiết;
  - không lỗi console.

**Test cũ liên quan, sau khi đổi tên bảng trong SQL** (DB thật đã nhập migration giai đoạn 51):

| Test | PHP | `--browser` |
|---|---|---|
| `product-card-cart` | 11/11 | 15/15 |
| `favorites-card` | 11/11 | 13/13 |
| `home-navbar-admin` | 51/51 | 67/67 |

**Chưa chạy được toàn bộ suite.** Harness chung `tests/product-management.php` (dùng cho `storefront-ui`,
`storefront-favorites`…) và các test khác còn dùng tên bảng cũ, việc này còn lại từ giai đoạn 51. Snapshot
`storefront-ui-protected.json` đã tạo lại và so trực tiếp với file: khác đúng 3 controller.

## Ảnh chụp

| Ảnh | Nội dung |
|---|---|
| *(ảnh minh họa `re-chuot.png` đã xóa)* | Rê chuột: thẻ nhấc lên, tên đổi màu (cả thẻ là liên kết) |
| *(ảnh minh họa `ban-phim-focus.png` đã xóa)* | Tab vào tên sản phẩm: viền đỏ quanh cả thẻ |
| *(ảnh minh họa `dien-thoai-390.png` đã xóa)* | Trang Sản phẩm trên điện thoại 390px |

## Checklist XAMPP

1. Mở **Sản phẩm**. Bấm vào ảnh, giá, thương hiệu, dòng "Còn hàng", khoảng trắng của một thẻ: đều mở trang chi tiết.
2. Đăng nhập khách hàng. Ở **Sản phẩm** (thử cả trang 2, tìm kiếm, tra cứu theo dòng xe) bấm tim: tim đổi đỏ/trắng,
   trang vẫn là danh sách đó, cuộn tới đúng thẻ, không mở trang chi tiết.
3. Trang chủ "Sản phẩm mới": bấm tim thì ở lại trang chủ; bấm vào thẻ thì mở chi tiết.
4. Trang **Yêu thích**: bỏ tim thì thẻ biến mất kèm thông báo (như cũ); bấm vào thẻ thì mở chi tiết.
5. Nhấn Tab: khi tới tên sản phẩm, cả thẻ có viền đỏ. Enter mở chi tiết.
6. Trên điện thoại (hoặc DevTools chế độ thiết bị): chạm vào thẻ thì mở chi tiết; chạm tim thì chỉ đổi yêu thích.
