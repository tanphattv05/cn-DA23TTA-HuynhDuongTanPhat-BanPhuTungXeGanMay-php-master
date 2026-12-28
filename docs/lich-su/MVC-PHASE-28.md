# Giai đoạn 28 — Dọn file thừa và gom tài liệu lịch sử

28A chỉ kiểm kê (đọc file, SELECT DB). 28B thực hiện phần đã được duyệt. Không đổi code chạy
website, không đổi URL, session, schema hay dữ liệu; DB thật `phutung_xemay` chỉ được đọc bằng SELECT.

## Luồng MVC

Không thay đổi. Không sửa file nào trong `scr/backend`, `scr/frontend`, `scr/pages`, `scr/actions`
và không sửa test PHP. Thay đổi chỉ gồm asset không được nạp, ảnh không được dùng, tài liệu và
ảnh chụp SHA256 của test.

## Đã xóa (141 file, 17,77 MB)

| Nhóm | Số file | Lý do |
|---|---|---|
| `scr/admin/assets/adminlte/assets/img/*` | 34 | Ảnh mẫu của AdminLTE; không view/CSS nào tham chiếu |
| `adminlte/css`: biến thể rtl, colors, colors-v3, docs, select2 | 18 | Admin header chỉ nạp `css/adminlte.css` |
| `adminlte/js/adminlte.esm*.js`, `js/types/*.d.ts` | 14 | Admin footer chỉ nạp `js/adminlte.js` |
| `adminlte/**/*.map` | 24 | Sourcemap cho DevTools, trang không cần |
| `.gitkeep` | 13 | Thư mục nào cũng đã có file khác |
| `docs/ASSET-SHA256.txt` | 1 | Danh sách hash cũ, đã lệch thực tế, không test nào dùng |
| `docs/superpowers/plans/*.md` | 3 | Kế hoạch cũ của giai đoạn 9, 10, 14 |
| `docs/design-preview/*`, `docs/MVC-PHASE-27A.md` | 16 | Bản xem trước giao diện 27A, không làm tiếp |
| Ảnh trong `scr/assets/images/products/` không sản phẩm nào dùng | 18 | 17 ảnh trùng nội dung với ảnh đang dùng, cộng `Nhớt_Shell.jpg` |

AdminLTE còn đúng 5 file: `LICENSE`, `css/adminlte.css`, `css/adminlte.min.css`, `js/adminlte.js`,
`js/adminlte.min.js`. Hai file `.min` không trang nào nạp nhưng được final-handover kiểm tra HTTP 200.

Trước khi xóa ảnh đã chạy lại `SELECT image FROM products`: 21/21 sản phẩm có ảnh, đúng 21 file như
28A, không ảnh nào thiếu. 18 ảnh bị xóa trùng khớp danh sách 28A.

Bốn file `adminlte.css`, `.min.css`, `.js`, `.min.js` vẫn có dòng `sourceMappingURL`; chỉ khi mở
DevTools trình duyệt mới thử tải file `.map` và nhận 404. Trang không bị ảnh hưởng.

## Đã chuyển (50 file, `git mv`)

- 36 `docs/MVC-PHASE-*.md` (trừ 27A đã xóa) và 14 báo cáo `tests/*.md` chuyển vào `docs/lich-su/`.
- Thêm mục lục [README](README.md), mỗi giai đoạn và mỗi báo cáo một dòng.
- Sửa 27 link tương đối: README.md (2), docs/INSTALLATION-XAMPP.md (1), docs/TESTING.md (4) và 20 link
  trong 11 file đã chuyển. Link thứ 28 đếm ở 28A nằm trong `docs/superpowers/`, đã xóa cùng thư mục.
- Hai link tới file đã xóa trong `MVC-PHASE-14.md` đổi thành văn bản thường, ghi "đã xóa ở giai đoạn 28".
- Từ nay tài liệu giai đoạn mới viết vào `docs/lich-su/` (ghi trong [PROJECT-STRUCTURE](../PROJECT-STRUCTURE.md)).

## Cập nhật theo

- `docs/PROJECT-STRUCTURE.md`: cây thư mục có `docs/lich-su/`, `migrations/`, `maintenance/`, `tools/`,
  `thesis/`; AdminLTE chỉ còn 5 file; bỏ câu về `.gitkeep`.
- `.gitignore` gốc thêm `*.log`, `*.tmp`, `*.bak`. Không file tracked nào khớp các mẫu này.
- `tests/fixtures/storefront-ui-protected.json` tạo lại sau khi rà soát: 266 → 146 mục. Khác biệt đúng
  120 mục REMOVED (90 AdminLTE, 12 `.gitkeep`, 18 ảnh), không mục nào ADDED hay CHANGED.
- `docs/TESTING.md`: baseline mới.

Giữ nguyên theo quyết định: `thesis/`, `docs/maintenance/`, `scr/backend/config/database.php` (vẫn tracked).

## Số file và dung lượng

Không tính `.git` và `scr/assets/vendor` (9 file, 784 KB, không đổi).

| | Số file | Dung lượng |
|---|---|---|
| Trước | 435 | 22,75 MB |
| Sau | 296 | 4,98 MB |

Chênh lệch: −141 file xóa, +2 tài liệu mới (`lich-su/README.md`, file này). Dung lượng "trước" lấy
theo kích thước file trong commit trước giai đoạn này.

| Thư mục | Trước | Sau |
|---|---|---|
| `scr/admin/assets/` | 96 file / 10,22 MB | 6 file / 0,75 MB |
| `scr/assets/images/` | 41 file / 3,29 MB | 22 file / 2,05 MB |
| `docs/` (gốc + design-preview + superpowers) | 63 file / 7,32 MB | 7 file / 0,06 MB |
| `docs/lich-su/` | — | 52 file / 0,24 MB |
| `tests/` (không kể fixtures) | 56 file / 0,42 MB | 42 file / 0,39 MB |
| `scr/` code (backend, frontend, entrypoint, css, js) | 155 file / 0,39 MB | 143 file / 0,39 MB (bỏ 12 `.gitkeep`) |
| `thesis/`, `docs/migrations/`, `docs/maintenance/`, gốc | 23 file / 1,07 MB | không đổi |

## Kiểm thử

Mỗi lệnh chạy một lần, đều đạt ngay lượt đầu; không sửa test PHP. Chi tiết số liệu ở
[TESTING](../TESTING.md) (baseline sau giai đoạn 28).

- PHP lint 171/171; `node --check` 10 file JS/MJS; `git diff --check` đạt.
- architecture-finalization (cả harness) 1748/1748, không đổi: snapshot mới khớp đúng cây file.
- final-handover 351 → **405/405**: bỏ 4 kiểm tra link (2 link trong file `superpowers` đã xóa, 2 link
  tới file đã xóa trong MVC-PHASE-14), thêm 54 link của mục lục `lich-su/README.md`, 3 link của file
  này và 1 link mới trong TESTING.md. 27 link đã chuyển vẫn được kiểm tra theo đường dẫn mới. Kiểm tra HTTP 200 cho
  `adminlte.min.css`/`adminlte.min.js` vẫn đạt.
- Các suite khác và 4 chế độ trình duyệt giữ nguyên số kiểm tra như giai đoạn 26.1.
- Kiểm tra trình duyệt riêng cho giai đoạn này (Edge headless, 21/21):
  - Admin dashboard, sản phẩm, tin nhắn trên bản sao cô lập (DB tạm, đã dọn): `adminlte.css` nạp
    (1856 rule), `.app-wrapper` hiển thị dạng grid, `window.adminlte` có, nút thu gọn sidebar hoạt
    động; không có lỗi console hay request lỗi. Không có request `.map` nào vì DevTools không mở.
  - Storefront trên Apache thật (chỉ GET): trang sản phẩm 2 trang hiện đủ 21 ảnh, không ảnh hỏng,
    không lỗi console. Trang chủ hiện tại không hiển thị ảnh sản phẩm (chỉ banner và thẻ danh mục).

## Checklist XAMPP

- Apache và MySQL chạy; mở `/scr/` thấy trang chủ, trang sản phẩm có đủ ảnh.
- Đăng nhập Admin: dashboard, sản phẩm, tin nhắn hiện đúng giao diện AdminLTE.
- Không cần import migration mới; DB thật không đổi.
