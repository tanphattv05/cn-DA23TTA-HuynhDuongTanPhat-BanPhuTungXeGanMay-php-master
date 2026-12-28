# Giai đoạn 25.2 — Bootstrap và Bootstrap Icons chạy local cho storefront

## Chức năng

Storefront và trang Admin không còn tải Bootstrap từ CDN; website chạy được khi máy không có internet.
Giữ đúng phiên bản đã dùng: **Bootstrap 5.3.3** (CSS + `bootstrap.bundle.min.js`) và
**Bootstrap Icons 1.11.3** (CSS + font). Không đổi giao diện, URL trang hay mã nghiệp vụ.

## Thư mục `scr/assets/vendor/`

```text
scr/assets/vendor/
├── bootstrap-5.3.3/
│   ├── LICENSE
│   ├── css/bootstrap.min.css
│   └── js/bootstrap.bundle.min.js
└── bootstrap-icons-1.11.3/
    ├── LICENSE
    └── font/
        ├── bootstrap-icons.min.css
        └── fonts/
            ├── bootstrap-icons.woff2
            └── bootstrap-icons.woff
```

- `bootstrap-icons.min.css` tham chiếu font bằng đường dẫn tương đối `fonts/…`, nên phải giữ đúng
  cấu trúc `font/` → `font/fonts/`.
- File giữ nguyên từng byte như bản phát hành (không sửa, không gộp). Hai file
  `sourceMappingURL` (`.map`) không kèm theo: chỉ công cụ dành cho lập trình viên của trình duyệt
  tìm tới, website không cần.
- `.gitattributes` đặt `scr/assets/vendor/** -text` để Git không đổi ký tự xuống dòng (máy đang bật
  `core.autocrlf`), giữ đúng mã băm khi clone hoặc đóng gói.
- Giấy phép MIT của hai thư viện nằm trong `LICENSE` của từng thư mục.

## Nguồn và xác minh

Tải từ bản phát hành chính thức trên npm (`bootstrap@5.3.3`, `bootstrap-icons@1.11.3`, qua jsDelivr và
registry.npmjs.org), rồi xác minh:

| File | SHA-384 (base64) | Đối chiếu |
|---|---|---|
| `bootstrap.min.css` | `QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH` | SRI chính thức getbootstrap.com |
| `bootstrap.bundle.min.js` | `YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz` | SRI chính thức getbootstrap.com |
| `bootstrap-icons.min.css` | `XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+` | SRI icons.getbootstrap.com |
| `bootstrap-icons.woff2` | `QV+/zNG6sFIQ/qAWRxaR4sjpF37wr046d3pTS5QlogmJfbmyeiWip4YIIGmdK4pa` | gói npm |
| `bootstrap-icons.woff` | `jiOBsoZ7OEMAq7BXRR05+D5H/5Lna7TAlXVGHhkfH68p5P1eKJTeI4KCIOfBzG/O` | gói npm |

Ngoài ra, cả năm file trùng khớp từng byte với file trong gói npm `.tgz` có `integrity` (sha512) đúng
như registry công bố.

### Tải tay khi mạng chặn

1. Bootstrap: https://github.com/twbs/bootstrap/releases/tag/v5.3.3 → tải
   `bootstrap-5.3.3-dist.zip`; chép `css/bootstrap.min.css` và `js/bootstrap.bundle.min.js` vào
   `scr/assets/vendor/bootstrap-5.3.3/css/` và `.../js/`; `LICENSE` lấy từ mã nguồn cùng phiên bản.
2. Bootstrap Icons: https://github.com/twbs/icons/releases/tag/v1.11.3 → tải
   `bootstrap-icons-1.11.3.zip`; chép `font/bootstrap-icons.min.css` và `font/fonts/` vào
   `scr/assets/vendor/bootstrap-icons-1.11.3/font/`.
3. Chạy `D:/xampp/php/php.exe tests/architecture-finalization.php --isolated`: kiểm tra
   "UI local vendor file matches official release" so mã băm trong bảng trên.

## File tạo/sửa

- Tạo: 7 file trong `scr/assets/vendor/` (bảng trên + 2 `LICENSE`), `.gitattributes`, tài liệu này;
  bổ sung `scr/assets/vendor/bootstrap-5.3.8/` (bundle JS + `LICENSE`) cho Admin.
- Sửa: `scr/frontend/includes/storefront/header.php` (CSS Bootstrap, Icons),
  `scr/frontend/includes/storefront/footer.php` (bundle JS).
- Test: `tests/storefront-ui.php`, `tests/final-handover.php`.

## Kiểm thử

- `storefront-ui` (trong harness): 5 file vendor đúng mã SHA-384 chính thức; header phiên bản
  v5.3.3/v1.11.3 và `LICENSE`; mọi `url()` font trong CSS icon trỏ tới file có thật; `.gitattributes`
  giữ nguyên byte; trang chủ, sản phẩm, đăng nhập, chi tiết sản phẩm chỉ có `<link>`/`<script>` nội bộ,
  có đủ ba đường dẫn vendor, không còn `cdn.jsdelivr.net`.
- `final-handover`: Apache trả 200 cho bốn URL vendor (CSS, JS, CSS icon, font woff2).
- Chế độ trình duyệt của bộ chọn xe và chat chạy lại với Bootstrap local (dropdown, collapse navbar).

## Checklist XAMPP

1. Ngắt mạng (tắt Wi-Fi), mở `scr/` và trang Sản phẩm: giao diện, icon hiển thị như cũ.
2. Menu ☰ trên điện thoại và dropdown Sản phẩm/Tài khoản mở được.
3. F12 → Network: không có yêu cầu tới `cdn.jsdelivr.net` từ storefront.

## Bổ sung: Bootstrap JS 5.3.8 của trang Admin

- Trang Admin dùng `bootstrap.bundle.min.js` **5.3.8** (giữ đúng phiên bản AdminLTE đang dùng), nay
  nằm ở `scr/assets/vendor/bootstrap-5.3.8/js/bootstrap.bundle.min.js` kèm `LICENSE`; sửa
  `scr/frontend/includes/admin/footer.php`. AdminLTE CSS/JS vốn đã là file local trong
  `scr/admin/assets/adminlte`. Trang Admin không còn tài nguyên ngoài.
- SHA-384: `FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI`. Trang getbootstrap.com hiện
  đã lên 5.3.9 nên không còn hiển thị SRI của 5.3.8; file được xác minh bằng ba nguồn độc lập: gói npm
  `bootstrap-5.3.8.tgz` (sha512 khớp `integrity` của registry), `bootstrap-5.3.8-dist.zip` trên GitHub
  releases (trùng từng byte) và SHA-256 jsDelivr công bố (`5P1JGBOIxI7FBAvT/mb1fCnI5n/NhQKzNUuW7Hq0fMc=`).
- Tải tay: https://github.com/twbs/bootstrap/releases/tag/v5.3.8 → `bootstrap-5.3.8-dist.zip` →
  `js/bootstrap.bundle.min.js`.
- Test: harness kiểm tra 9 trang Admin (tổng quan, sản phẩm, form sản phẩm, danh mục, form danh mục,
  khách hàng, đơn hàng, xe, tin nhắn) chỉ có `<link>`/`<script>` nội bộ, có bundle 5.3.8 local, không
  `cdn.jsdelivr.net`; storefront-ui ghim mã SHA-384 của bundle 5.3.8 và `LICENSE`; final-handover kiểm
  tra Apache trả 200 cho URL bundle 5.3.8. `tests/fixtures/storefront-ui-protected.json` tạo lại; khác
  đúng `frontend/includes/admin/footer.php`.

## Giới hạn

- Storefront dùng Bootstrap 5.3.3, Admin dùng 5.3.8 (như trước khi chuyển về local); hai thư mục
  vendor riêng theo phiên bản.
- Cập nhật phiên bản sau này: thay file trong thư mục mới theo phiên bản, sửa đường dẫn
  header/footer và mã băm trong test.
