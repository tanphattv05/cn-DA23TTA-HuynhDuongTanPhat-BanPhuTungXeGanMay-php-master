# Giai đoạn 24 — Chat trực tiếp giữa khách hàng và cửa hàng

## Chức năng

- **Khách hàng (storefront):** nút chat nổi ở góc phải dưới trên mọi trang. Bấm vào mở khung chat
  (Bootstrap, responsive; điện thoại chiếm gần toàn màn hình). Enter gửi, Shift+Enter xuống dòng,
  Esc đóng khung. Badge trên nút hiện số tin chưa đọc của cửa hàng; mở khung chat thì đánh dấu đã đọc.
- Guest thấy nút **Đăng nhập để chat với cửa hàng** (liên kết tới trang đăng nhập). Admin không
  thấy widget ở storefront.
- **Admin:** sidebar có mục **Tin nhắn** kèm badge = số cuộc trò chuyện còn tin khách chưa đọc.
  Trang `admin/messages.php`: cột trái là danh sách khách (tên, email, tin cuối, thời gian, số chưa
  đọc; tìm theo tên/email; 20 cuộc/trang), cột phải là nội dung hội thoại và ô trả lời.
- Admin chỉ trả lời cuộc trò chuyện đã có (khách nhắn trước). Tin của Admin hiển thị cho khách với
  tên **Cửa hàng**, không lộ tên nhân viên.
- Mỗi khách có đúng một cuộc trò chuyện, tạo khi khách gửi tin đầu tiên.
- Chưa import migration: website chạy bình thường; widget và trang Admin báo
  "Chức năng chat chưa khả dụng", sidebar không có badge.

## Database — [phase-24-chat.sql](migrations/phase-24-chat.sql)

Chỉ tạo hai bảng mới, không sửa bảng hoặc dữ liệu cũ.

| Bảng | Cột | Ràng buộc/chỉ mục |
|---|---|---|
| `chat_conversations` | `id`, `user_id`, `customer_last_read_id`, `admin_last_read_id`, `last_message_at`, `created_at` | `user_id` UNIQUE, FK `users` ON DELETE CASCADE; INDEX(`last_message_at`) |
| `chat_messages` | `id`, `conversation_id`, `sender_role` ENUM('customer','admin'), `sender_id`, `body` VARCHAR(1000), `created_at` | FK conversation CASCADE; FK `sender_id` → `users` SET NULL; INDEX(`conversation_id`,`id`), (`conversation_id`,`sender_role`,`created_at`), (`sender_id`,`created_at`) |

- "Đã đọc" lưu bằng con trỏ `*_last_read_id`: tin chưa đọc là tin của phía bên kia có `id` lớn hơn.
- Xóa khách → xóa cuộc trò chuyện và tin. Xóa tài khoản Admin → tin trả lời còn lại, `sender_id` NULL,
  vẫn hiển thị "Cửa hàng".

## Endpoint

| URL | Phương thức | Quyền | Chức năng |
|---|---|---|---|
| `pages/chat.php?after_id=N` | GET → JSON | customer (guest 401, admin 403) | Tin có id > N (tối đa 100); `after_id=0` trả 50 tin gần nhất; kèm `unread` |
| `actions/chat.php` | POST + `csrf_token` (AuthCsrf) → JSON | customer | `operation=send&body=…` (201) hoặc `operation=read&up_to=ID` |
| `admin/messages.php?q=&page=&id=` | GET → HTML | admin (guest 302, customer 403) | Danh sách + hội thoại |
| `admin/chat-messages.php?id=&after_id=` | GET → JSON | admin | Tin mới của một hội thoại, `unread_conversations` |
| `admin/save-message.php` | POST + `csrf_token` Admin | admin | `send` / `read` theo `conversation_id`; gửi `Accept: application/json` nhận JSON, form thường nhận 303 về `messages.php?id=` |

Mã lỗi JSON: 400 tham số sai, 401 chưa đăng nhập, 403 sai quyền/CSRF, 404 cuộc trò chuyện không
tồn tại, 405 sai phương thức, 422 nội dung không hợp lệ, 429 gửi quá nhanh (`Retry-After: 60`),
503 chat chưa khả dụng. Mọi phản hồi JSON có `Cache-Control: no-store`, `X-Content-Type-Options: nosniff`.

## Luồng MVC

- Entrypoint mỏng (`pages/chat.php`, `actions/chat.php`, `admin/messages.php`,
  `admin/chat-messages.php`, `admin/save-message.php`) → `backend/bootstrap.php` → Controller.
- `Controllers/Storefront/ChatController`: xác thực bằng `Authenticate::current()`, chỉ role customer;
  `user_id` luôn lấy từ session đã xác thực, **không nhận `user_id`/`conversation_id` từ request**
  (chống IDOR). Polling gọi `session_write_close()` để không giữ khóa session.
- `Controllers/Admin/MessageController`: quyền Admin và token Admin qua `Support/Admin/product-bootstrap.php`.
- `Services/ChatService`: chuẩn hóa nội dung (UTF-8 hợp lệ, CRLF → LF, bỏ ký tự điều khiển và ký tự
  đảo chiều văn bản, trim, tối đa 1000 ký tự) và định dạng JSON (`name` = "Cửa hàng"/"Bạn"/tên khách).
- `Models/Chat`: prepared statements. Gửi tin chạy trong transaction: khóa dòng `users` của người
  gửi (`FOR UPDATE`), tạo/khóa cuộc trò chuyện, đếm tin trong 60 giây bằng `NOW()` của DB, chèn tin,
  cập nhật `last_message_at`. Đánh dấu đã đọc dùng `GREATEST(con trỏ, LEAST(up_to, MAX(id)))` nên
  không bao giờ đánh dấu tin chưa hiển thị.
- `Middleware/admin.php` tính badge sidebar (`Chat::safeAdminUnread`, trả null nếu chưa có bảng);
  `View::admin` đưa biến này vào header. View/include chỉ hiển thị và escape.
- JS `assets/js/chat-widget.js`, `assets/js/admin-chat.js`: polling 4 giây khi khung mở (15 giây khi
  đóng, để cập nhật badge), dừng khi tab ẩn (`visibilitychange`), giãn gấp đôi đến 60 giây khi lỗi
  mạng; dừng hẳn khi 401/403/hết phiên. Hiển thị tin chỉ bằng `textContent`/`createElement`.

## Giới hạn tốc độ

- Khách: 10 tin/phút/tài khoản. Admin: 30 tin/phút/tài khoản Admin. Kiểm tra phía server trong DB.

## File tạo/sửa

- Tạo: `docs/migrations/phase-24-chat.sql`; `backend/Models/Chat.php`, `backend/Services/ChatService.php`,
  `backend/Controllers/Storefront/ChatController.php`, `backend/Controllers/Admin/MessageController.php`;
  entrypoint `pages/chat.php`, `actions/chat.php`, `admin/messages.php`, `admin/chat-messages.php`,
  `admin/save-message.php`; `frontend/includes/storefront/chat-widget.php`,
  `frontend/Views/admin/messages/index.php`; `assets/js/chat-widget.js`, `assets/js/admin-chat.js`,
  `assets/css/admin-chat.css`; `tests/storefront-admin-chat.php`, `tests/storefront-admin-chat-browser.mjs`.
- Sửa: `frontend/includes/storefront/footer.php` (nạp widget), `frontend/includes/admin/header.php`
  (mục Tin nhắn + badge), `backend/Middleware/admin.php`, `backend/Core/View.php`,
  `assets/css/style.css` (giao diện widget), `tests/fixtures/storefront-ui-protected.json` (mốc mới).

## Kiểm thử

```powershell
D:/xampp/php/php.exe tests/storefront-admin-chat.php --isolated
D:/xampp/php/php.exe tests/storefront-admin-chat.php --isolated --chat-browser   # thêm Edge headless
```

Database ngẫu nhiên, server PHP riêng, tự dọn. Kiểm tra: trước migration (website chạy, 503 thân
thiện); migration tạo đúng hai bảng rỗng; quyền guest/customer/admin trên cả 5 endpoint; sai phương
thức; CSRF hai phía và token gắn với session; tin rỗng/khoảng trắng/1001 ký tự/UTF-8 lỗi/mảng bị từ
chối, đúng 1000 ký tự được nhận; `user_id`/`conversation_id` gửi kèm bị bỏ qua; IDOR giữa hai khách;
`after_id` chỉ trả tin mới hơn và từ chối giá trị sai; rate limit 10/30 tin/phút và hết hạn sau 1 phút;
XSS lưu trữ được escape ở Admin và trả nguyên văn trong JSON; đếm chưa đọc hai phía, đánh dấu đã đọc
không vượt tin mới nhất; Admin không tạo được cuộc trò chuyện mới; tìm kiếm (ký tự `%` là chữ thường),
phân trang 20/trang; cascade/SET NULL khi xóa user; ranh giới MVC (entrypoint, View, Model, JS không
dùng innerHTML). Chế độ `--chat-browser` chạy thật trên Edge: badge, mở khung đánh dấu đã đọc, XSS chỉ
là chữ, Enter gửi, nhận trả lời bằng polling, Esc, bố cục điện thoại 390px, trang Admin nhận tin bằng
polling, xóa badge và trả lời.

## Checklist thử thủ công (hai trình duyệt)

Chuẩn bị: sao lưu DB, import `docs/migrations/phase-24-chat.sql`. Trình duyệt A (ví dụ Chrome) đăng
nhập customer; trình duyệt B (ví dụ Edge hoặc cửa sổ ẩn danh) đăng nhập Admin.

1. Khi chưa đăng nhập: thấy nút "Đăng nhập để chat với cửa hàng", bấm vào tới trang đăng nhập.
2. A: bấm nút chat, gửi "Xin chào" bằng Enter; tin hiện bên phải.
3. B: sidebar "Tin nhắn" hiện badge 1; mở trang Tin nhắn, chọn khách, thấy tin; badge về 0.
4. B: trả lời; trong khoảng 4 giây, A (đang mở khung) thấy tin "Cửa hàng".
5. A: đóng khung; B trả lời thêm; trong khoảng 15 giây nút chat của A hiện badge 1; mở khung, badge mất.
6. A: gửi `<b>thử</b>`; cả hai bên thấy đúng chữ `<b>thử</b>`, không in đậm.
7. A: gửi liên tục hơn 10 tin trong 1 phút: thấy thông báo gửi quá nhanh.
8. Thu nhỏ màn hình/điện thoại: khung chat gần toàn màn hình, không tràn ngang.
9. Admin mở storefront: không thấy nút chat. Customer mở `admin/messages.php`: bị từ chối (403).
10. Chuyển tab khác 1 phút rồi quay lại: tin mới được tải ngay (polling tạm dừng khi tab ẩn).

## Giai đoạn 24B — đồng bộ schema-only (14/11/2026)

Sau khi chủ dự án sao lưu và import `phase-24-chat.sql` vào `phutung_xemay` (14 bảng):

- `docs/database-schema.sql`: thêm `chat_conversations`, `chat_messages` lấy nguyên từ `SHOW CREATE TABLE`
  của DB thật (bỏ `AUTO_INCREMENT=`), đặt cuối theo thứ tự khóa ngoại; vẫn chỉ DDL, không dữ liệu.
- `tests/architecture-finalization.php`, `tests/final-handover.php`: danh sách bảng 14 phần tử.
- Tài liệu: INSTALLATION-XAMPP (cài mới không import thêm migration 24), README, ARCHITECTURE,
  FINAL-HANDOVER, TESTING (baseline 24B).
- Không sửa mã chức năng; DB thật chỉ được đọc metadata.

## Giới hạn

- Dùng polling (không WebSocket): độ trễ tối đa ~4 giây khi khung mở, ~15 giây khi đóng.
- Không gửi ảnh/tệp, không thông báo email/push; chỉ một cuộc trò chuyện cho mỗi khách.
- Thời gian hiển thị theo múi giờ PHP/MySQL của máy chủ.
- Cài mới bằng `database-schema.sql` (14 bảng) đã có chat; DB cũ import `phase-24-chat.sql` một lần.
