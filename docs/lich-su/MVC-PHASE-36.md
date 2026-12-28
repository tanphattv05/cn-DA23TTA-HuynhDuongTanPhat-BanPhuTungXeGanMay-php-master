# Giai đoạn 36 — Thống nhất định dạng ngày tháng năm toàn website

Định dạng chuẩn:

| Loại | Dạng | Ví dụ |
|---|---|---|
| Ngày | `dd/mm/yyyy` | 21/11/2026 |
| Ngày giờ (24 giờ) | `dd/mm/yyyy HH:mm` | 21/11/2026 22:05 |
| Tháng | `mm/yyyy` | 11/2026 |
| Năm | `yyyy` | 2026 |

Múi giờ hiển thị là Asia/Ho_Chi_Minh. Không đổi kiểu dữ liệu, không đổi giá trị đã lưu. DB thật chỉ được đọc.

## Múi giờ (kiểm tra cấu hình hiện có)

| Thành phần | Cấu hình | Ghi chú |
|---|---|---|
| PHP của XAMPP | `php.ini`: `date.timezone=Europe/Berlin` | Lệch 6 giờ so với Việt Nam. |
| MySQL/MariaDB | `@@time_zone = SYSTEM`, `@@system_time_zone = Asia/Bangkok` | UTC+07:00, cùng độ lệch với Asia/Ho_Chi_Minh. Cột TIMESTAMP trả về theo +07:00. |
| Windows | SE Asia Standard Time | UTC+07:00. |

- **Ngày giờ lấy từ DB vẫn hiển thị đúng.** `strtotime()` và `date()` cùng dùng một múi giờ nên không lệch.
- **Chỗ sai là "hôm nay" phía PHP.** VD khoảng ngày mặc định của báo cáo doanh thu dùng `date('Y-m-d')`. Lúc kiểm tra,
  DB là 22/11 16:55 còn PHP (Berlin) là 22/11 10:55, nên từ 0h đến 6h sáng giờ Việt Nam báo cáo lấy nhầm ngày hôm trước.
- **Sửa:** `scr/backend/bootstrap.php` gọi `date_default_timezone_set('Asia/Ho_Chi_Minh')` cho mọi trang storefront và
  admin. Không sửa `php.ini`, không đổi phiên MySQL, không đổi dữ liệu.

## Bước 1 — Rà soát trước khi sửa

Tìm `date(`, `strtotime`, `DateTime`, `->format(`, `toLocale*`, `Intl.DateTimeFormat`, `type="date"`,
`datetime-local`, `'Y-m-d'`, `'Y-m'`, `DATE_FORMAT` trong `scr/` (trừ vendor/AdminLTE) và JS.

| File:dòng (trước khi sửa) | Định dạng | Trang |
|---|---|---|
| `Views/storefront/orders/index.php:51` | `date('d/m/Y H:i', strtotime(…))` | Lịch sử đơn (khách) |
| `Views/storefront/orders/detail.php:28` | `date('d/m/Y H:i', strtotime(…))` | Chi tiết đơn (khách) |
| `Views/storefront/products/reviews.php:16` | **thô `2026-11-21 22:05:18`** | Đánh giá sản phẩm |
| `Views/admin/orders/index.php:51` | `customer_date()` → `d/m/Y H:i` | Admin đơn hàng (cột ngày đặt) |
| `Views/admin/orders/index.php:30` | **`<input type="date">`**, giá trị `Y-m-d` | Admin đơn hàng (bộ lọc) |
| `Support/Admin/order-filters.php:22–30` | chỉ nhận `YYYY-MM-DD` | Admin đơn hàng (kiểm tra bộ lọc) |
| `Views/admin/orders/detail.php:17` | `date('d/m/Y H:i', strtotime(…))` | Admin chi tiết đơn |
| `Views/admin/dashboard/index.php:17` | **`<input type="date">`** | Admin tổng quan (bộ lọc báo cáo) |
| `Controllers/Admin/DashboardController.php:57–68` | mặc định `date('Y-m-01')`/`date('Y-m-d')` (giờ Berlin), chỉ nhận `Y-m-d` | Admin tổng quan |
| `Models/Dashboard.php:42` + `Views/admin/dashboard/index.php:33` | `DATE_FORMAT` `%Y-%m-%d` / `%Y-%m` / `%Y`, hiển thị **thô `2026-11-21`, `2026-11`** | Admin bảng doanh thu theo kỳ |
| `Views/admin/dashboard/index.php:186` | `date('d/m/Y H:i', strtotime(…))` | Admin 10 đơn gần nhất |
| `Support/Admin/customer-view.php:13–17` | hàm `customer_date()` → `d/m/Y H:i` | (helper) |
| `Views/admin/customers/index.php:30` | `customer_date()` | Admin khách hàng (ngày đăng ký) |
| `Views/admin/customers/detail.php:18, 41` | `customer_date()` | Admin chi tiết khách hàng (ngày đăng ký, lịch sử đơn) |
| `Services/ChatService.php:35–43` | **`H:i d/m/Y`** (giờ trước ngày) | Tin nhắn chat (khách và admin, JSON cho JS) |
| `Views/admin/messages/index.php:3–6` | hàm cục bộ **`H:i d/m/Y`** | Admin danh sách hội thoại |
| `includes/admin/footer.php:15`, `includes/storefront/footer.php:25` | `date('Y')` | Chân trang (năm) |

- **Không có ngày hiển thị ở:** hãng/dòng xe, sản phẩm, danh mục, hồ sơ, sổ địa chỉ.
- **JS không tự định dạng ngày.** `chat-widget.js` và `admin-chat.js` in sẵn chuỗi `message.time` do server gửi.
- **Không có `toLocale*` hay `Intl.DateTimeFormat`.**

## Lớp dùng chung

**PHP — `scr/backend/Core/DateFormat.php`**

| Hàm | Kết quả |
|---|---|
| `DateFormat::date($v)` | `21/11/2026` |
| `DateFormat::dateTime($v)` | `21/11/2026 22:05` |
| `DateFormat::month($v)` | `11/2026` (nhận `2026-11` hoặc ngày đầy đủ) |
| `DateFormat::year($v = null)` | `2026` (không đối số: năm hiện tại) |
| `DateFormat::period($kỳ, $v)` | nhãn báo cáo: `day` → dd/mm/yyyy, `month` → mm/yyyy, `year` → yyyy |
| `DateFormat::today($đầuTháng = false)` | `Y-m-d` hôm nay (giờ Việt Nam) |
| `DateFormat::parseInput($chuỗi)` | `Y-m-d` hoặc null |
| `DateFormat::input($ymd)` | `dd/mm/yyyy` |

- Các hàm hiển thị nhận chuỗi DB (`Y-m-d H:i:s`, `Y-m-d`) hoặc `DateTimeInterface`. Giá trị không phải ngày, kể cả
  ngày không có thật như `2026-02-31`, cho ra `—`.
- `parseInput()` nhận `dd/mm/yyyy` (ngày, tháng 1–2 chữ số: `1/2/2026`) và `yyyy-mm-dd` (link cũ), kiểm tra ngày có
  thật. Dùng cho truy vấn.
- `input()` dùng cho ô ngày và link.

**JS — `scr/assets/js/date-input.js`**

- `MotoPartsDate.fromIso('2026-11-21')` → `21/11/2026`, giống `DateFormat::input`.
- `MotoPartsDate.toIso('21/11/2026')` → `2026-11-21`, giống `parseInput` cho dạng dd/mm/yyyy.
- `MotoPartsDate.mask()` tự chèn `/` khi gõ.
- Không dùng ngôn ngữ của trình duyệt.

Tin nhắn chat vẫn do server định dạng (`ChatService::present` gọi `DateFormat::dateTime`), nên hai script chat không
cần hàm riêng.

## Ô nhập ngày

- **Thay `<input type="date">`:** bộ lọc đơn hàng admin (2 ô) và bộ lọc báo cáo tổng quan (2 ô) dùng partial
  `scr/frontend/includes/admin/date-field.php`:
  - ô chữ `placeholder="dd/mm/yyyy"`, `inputmode="numeric"`, `maxlength="10"`;
  - nút icon `bi-calendar3` (`aria-label="Chọn ngày"`, rộng 44px);
  - một `<input type="date">` ẩn (`opacity:0`, 1px, `aria-hidden`, `tabindex=-1`) chỉ để mở bộ chọn của trình duyệt.
- **Gõ:** "21112026" → "21/11/2026". Chỉ chèn `/` khi thêm ký tự; khi xóa thì không chèn lại, nên con trỏ không nhảy.
- **Nút lịch:** chỉ hiện khi trình duyệt có `showPicker()` (không có JS thì ô chữ vẫn dùng được). Bấm → mở bộ chọn gốc;
  chọn xong ghi lại vào ô theo dd/mm/yyyy.
- **Không thêm thư viện.** Bootstrap Icons bản local (`bootstrap-icons-1.11.3`, đã có cho storefront) được nạp thêm ở
  header admin, cùng `date-input.css`; `date-input.js` nạp ở footer admin.
- **Server:**
  - Nhận dd/mm/yyyy và yyyy-mm-dd; ngày phải có thật; "Từ ngày" ≤ "Đến ngày".
  - Lỗi: "Từ ngày không hợp lệ, nhập theo dạng dd/mm/yyyy." / "Đến ngày …" / "Từ ngày không được lớn hơn đến ngày."
  - "Đến ngày" tính trọn ngày (`<= 23:59:59`). Ô giữ lại chuỗi người dùng gõ khi có lỗi.

**Quy ước tham số URL: `dd/mm/yyyy`** (VD `?from=19%2F11%2F2026&to=24%2F11%2F2026`).

- Lý do: đây là chuỗi ô ngày hiển thị và form gửi đi, nên URL sau khi lọc, link phân trang và đường quay lại sau khi
  cập nhật trạng thái đều cùng một dạng với thứ người dùng thấy.
- Link cũ `?from=2026-11-19` vẫn chạy và được chuẩn hóa sang dd/mm/yyyy ở ô ngày và link phân trang.
- Trang tổng quan không có phân trang. `DashboardController::revenueFilters()` vẫn trả `Y-m-d` cho truy vấn, view đổi
  sang dd/mm/yyyy khi điền ô.

## File

| File | Thay đổi |
|---|---|
| `scr/backend/Core/DateFormat.php` | **Mới.** |
| `scr/assets/js/date-input.js`, `scr/assets/css/date-input.css`, `scr/frontend/includes/admin/date-field.php` | **Mới**: ô ngày dd/mm/yyyy. |
| `scr/backend/bootstrap.php` | Múi giờ Asia/Ho_Chi_Minh. |
| `scr/backend/Support/Admin/order-filters.php`, `scr/backend/Models/Order.php` | Bộ lọc đơn hàng nhận dd/mm/yyyy (và link cũ), lưu dạng dd/mm/yyyy cho link, truy vấn bằng `parseInput`. |
| `scr/backend/Controllers/Admin/DashboardController.php` | Mặc định theo giờ Việt Nam; nhận dd/mm/yyyy; thông báo lỗi mới. |
| `scr/backend/Services/ChatService.php` | Giờ tin nhắn `dd/mm/yyyy HH:mm`. |
| `scr/backend/Support/Admin/customer-view.php` | Xóa `customer_date()`. |
| `scr/frontend/Views/admin/{orders/index, orders/detail, dashboard/index, customers/index, customers/detail, messages/index}.php` | `DateFormat`; ô ngày mới; nhãn kỳ doanh thu. |
| `scr/frontend/Views/storefront/{orders/index, orders/detail, products/reviews}.php` | `DateFormat` (đánh giá: thêm `<time datetime>`). |
| `scr/frontend/includes/admin/{header, footer}.php`, `scr/frontend/includes/storefront/footer.php` | Nạp Bootstrap Icons + ô ngày (admin); năm qua `DateFormat::year()`. |
| `tests/date-format.php` | **Suite mới** (50 kiểm tra, không DB). |
| `tests/admin-order-list.php`, `tests/dashboard-mvc.php`, `tests/storefront-ui.php` | +23 kiểm tra (bộ lọc, nhãn doanh thu, quét HTML); `storefront-ui.php` chép `date-input.js/.css` vào bản sao tạm. |
| `tests/storefront-ui-browser.mjs` | +11 kiểm tra ô ngày (1440 / 390). |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng các file `scr` đã sửa/thêm thuộc nhóm được bảo vệ. |

## Kiểm thử

Mỗi lệnh chạy một lần. PHP lint 177/177 (thêm 3 file), `node --check` 12/12 (thêm `date-input.js`), `git diff --check`
đạt.

| Kiểm thử | Trước (35.2) | Sau (36) |
|---|---|---|
| date-format.php (mới, không DB) | — | **50/50** |
| architecture-finalization.php `--isolated` | 1830/1830 | **1853/1853** |
| final-handover.php `--isolated` | 476/476 | **485/485** |
| Các suite khác | không đổi | không đổi |
| **Tổng các suite** | 2882/2882 | **2964/2964** |
| `--navbar-browser` (PHP / trình duyệt) | 1832 / 439 | **1855 / 450** |
| `--favorites-browser` (PHP / trình duyệt) | 1832 / 457 | **1855 / 468** |
| `--browser` bộ chọn xe, `--chat-browser` | 94 / 74, 27 | 94 / 74, 27 |
| Kiểm tra khi chụp ảnh (4 trang + lỗi console) | — | 5/5 |

**date-format (50):**

- **Múi giờ:** `bootstrap.php` đặt Asia/Ho_Chi_Minh; "hôm nay" và đầu tháng theo giờ Việt Nam.
- **Hiển thị:** `date` / `dateTime` / `month` / `year` cho 15 giá trị (cả rỗng, null, chữ, `2026-02-31`, tháng 13 → `—`);
  đối tượng `DateTime`; nhãn kỳ day / month / year.
- **`parseInput` nhận** `21/11/2026`, `1/2/2026`, `01/02/2026`, `2026-11-21`, có khoảng trắng hai đầu, `29/02/2024`,
  `31/12/2026`.
- **`parseInput` từ chối** `31/02/2026`, `29/02/2025`, `21-11-2026`, `2026/11/21`, `11/21/2026`, `32/01/2026`,
  `00/01/2026`, `21/11/26`, `2026-1-5`, `abc`, chuỗi rỗng, `21/11/2026 OR 1=1`, `21112026`.
- **JS:** `fromIso` = `DateFormat::input`; `toIso` = `parseInput`; `mask` "21112026" → "21/11/2026" theo từng bước gõ.
- **Quét `scr/`:**
  - `date()`, `strtotime()`, `DateTime` chỉ còn trong `DateFormat.php`;
  - JS không định dạng ngày theo ngôn ngữ trình duyệt;
  - không còn `<input type="date">` hiển thị (chỉ bản ẩn trong `date-field.php`);
  - ít nhất 10 file view/layout dùng `DateFormat`.

**Tích hợp, DB test cô lập (+23):**

- **Bộ lọc đơn hàng:**
  - `from=19/11/2026&to=24/11/2026` ra đơn 21/11 và đơn 23:30 ngày 24/11;
  - `10/05/2026`, `10/5/2026` cho cùng ngày bao trọn như link cũ;
  - link cũ `?from=2026-11-19` vẫn chạy, ô hiện `19/11/2026`;
  - from > to báo lỗi;
  - `31/02/2026`, `21-11-2026`, `11/21/2026`, `abc` → thông báo tiếng Việt, ô giữ chuỗi đã gõ;
  - phân trang sau link cũ mang ngày dạng dd/mm/yyyy;
  - cấu trúc ô ngày (ô chữ, nút lịch, input ẩn, không có ô date hiển thị);
  - quét HTML danh sách và chi tiết đơn.
- **Tổng quan:**
  - nhãn doanh thu theo ngày dd/mm/yyyy, theo tháng mm/yyyy, theo năm yyyy (đối chiếu truy vấn độc lập, có link cũ);
  - ô ngày mặc định từ đầu tháng tới hôm nay (giờ Việt Nam);
  - lỗi ngày không hợp lệ;
  - quét HTML 4 trang admin: tổng quan, tổng quan có lọc, khách hàng, chi tiết khách hàng.
- **Storefront:** quét HTML lịch sử đơn, chi tiết đơn, chi tiết sản phẩm.
- **Quy tắc quét:** không có `yyyy-mm-dd` hay `yyyy/mm/dd` trong chữ hiển thị; mọi `dd/mm/yyyy` có tháng ≤ 12 (bắt được
  trường hợp đảo mm/dd với ngày > 12); không có ô date hiển thị.

**Test cũ đổi:** "Pagination preserves every filter" dùng ngữ cảnh `from/to` dạng `10/05/2026`, vì link phân trang giờ
thống nhất dd/mm/yyyy (trước: `2026-05-10`). Các test link cũ `yyyy-mm-dd` giữ nguyên và vẫn đạt.

**Trình duyệt (1440 và 390, +11):**

- Gõ "21112026" thành "21/11/2026", con trỏ ở cuối. Gõ hai lần ("2411" rồi "2026") vẫn đúng.
- Nút lịch hiện (Edge có `showPicker`), rộng 44px, có icon, input gốc vô hình. Bấm nút bằng chuột thật để mở bộ chọn,
  không lỗi.
- Ngày chọn trong bộ chọn (`2026-11-19`) ghi lại thành "19/11/2026". Gửi form → URL `from=19%2F11%2F2026`, ô giữ giá trị.
- Không lỗi console. Phần giao diện bộ chọn là của trình duyệt nên không chụp được trong chế độ headless; test kiểm tra
  phần ghi lại giá trị.

## Ảnh chụp

| | |
|---|---|
| Admin — bộ lọc đơn hàng 19/11–24/11/2026 (*) | *(ảnh minh họa `admin-loc-don-hang.png` đã xóa)* |
| Admin — bảng doanh thu tổng quan (*) | *(ảnh minh họa `admin-doanh-thu.png` đã xóa)* |
| Lịch sử đơn hàng của khách (*) | *(ảnh minh họa `lich-su-don-hang.png` đã xóa)* |
| Tin nhắn chat (admin) (*) | *(ảnh minh họa `tin-nhan-chat.png` đã xóa)* |

(*) Các trang cần đăng nhập, chụp trên bản sao cô lập như giai đoạn 35:

- DB tạm: schema lấy bằng `SHOW CREATE TABLE`, sản phẩm chép bằng `SELECT`; có đơn và hội thoại mẫu.
- Server PHP tạm, phiên giả lập; DB và thư mục tạm bị xóa sau khi chụp.
- Mỗi trang được kiểm tra: có ngày dd/mm/yyyy, không có yyyy-mm-dd, không có ô date hiển thị, không lỗi console.

## Hạn chế

- **Trang danh sách đơn hàng admin ở màn 390px bị tràn ngang.** Khung `table-responsive` của bảng bị kéo rộng 502px trong
  bố cục AdminLTE.
  - Lỗi có từ trước, không do ô ngày gây ra; ô ngày và nút lịch nằm gọn trong màn hình (đã kiểm tra).
  - Chưa sửa vì nằm ngoài phạm vi.
- **Bộ chọn ngày gốc tùy trình duyệt.** Trình duyệt không có `showPicker()` sẽ không hiện nút lịch; người dùng vẫn gõ
  được.

## Checklist XAMPP

- Không cần migration; không sửa `php.ini` (múi giờ đặt trong `bootstrap.php`).
- Admin → Đơn hàng: gõ "19112026" vào "Từ ngày" → "19/11/2026"; bấm nút lịch để chọn; Lọc → URL và ô giữ dd/mm/yyyy.
- Admin → Tổng quan: bảng doanh thu theo ngày/tháng/năm hiện dd/mm/yyyy, mm/yyyy, yyyy.
- Lịch sử đơn, chi tiết đơn, đánh giá, chat: ngày giờ dạng dd/mm/yyyy HH:mm.
