# Giai đoạn 44.2 — Bỏ link "Khám phá sản phẩm" ở mục "Sẵn sàng cho chặng đường mới"

Trên trang chủ, mục "CHĂM SÓC XE TỪ NHỮNG ĐIỀU NHỎ — Sẵn sàng cho chặng đường mới" không còn link "Khám phá sản phẩm ↗"
bên phải tiêu đề. Dòng chữ nhỏ, tiêu đề và ba thẻ bên dưới giữ nguyên. Lối vào trang Sản phẩm vẫn còn ở menu "Sản phẩm"
và link "Xem tất cả sản phẩm →" của mục "Sản phẩm mới". Trang quản trị không đổi. DB không bị ghi; schema không đổi.

## File

| File | Thay đổi |
|---|---|
| `scr/frontend/Views/storefront/home/index.php` | Xóa thẻ `<a>` "Khám phá sản phẩm" trong `.section-heading` của `home-categories`. |
| `tests/home-navbar-admin.php` | Thêm 1 check: mục giữ dòng chữ nhỏ và tiêu đề, không có `<a>` nào, trang không còn chữ "Khám phá sản phẩm". |

CSS không đổi. Quy tắc `.section-heading` vẫn dùng cho mục "Sản phẩm mới" và trang Sản phẩm. Link "Khám phá sản phẩm" ở
trang Yêu thích trống là một nút khác, được giữ nguyên. Snapshot `tests/fixtures/storefront-ui-protected.json` không
đổi, vì view trang chủ không thuộc nhóm được bảo vệ.

## Kiểm thử

Không ghi DB thật; mọi suite chạy với `--isolated`. PHP lint 191/191; `git diff --check` đạt.

| Suite | Trước (44.1) | Sau (44.2) |
|---|---|---|
| home-navbar-admin `--isolated` | 49/49 | **50/50** |
| home-navbar-admin `--isolated --browser` (PHP / Edge) | 50 / 65 | **51 / 65** |
| storefront-top `--isolated --browser` (PHP / Edge) | 15 / 12 | **15 / 12** |
| vietnamese-ui `--isolated --browser` (PHP / Edge) | 57 / 49 | **57 / 49** |
| architecture-finalization `--isolated` | 1856/1856 | **1856/1856** |
| final-handover `--isolated` | 556/556 | **558/558** (thêm 2 do có thêm báo cáo này) |
| Tổng các suite | 3311/3311 | **3314/3314** |

## Checklist XAMPP

1. Mở trang chủ, cuộn tới "Sẵn sàng cho chặng đường mới": chỉ còn dòng chữ nhỏ và tiêu đề, không còn "Khám phá sản phẩm".
2. Mục "Sản phẩm mới" vẫn có "Xem tất cả sản phẩm →".
3. Trang Yêu thích khi trống vẫn có nút "Khám phá sản phẩm".
