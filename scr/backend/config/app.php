<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// Phase 58: đường dẫn gốc (URL) của thư mục scr — chỗ duy nhất trong mã PHP.
// Để trống '' thì website tự suy ra từ vị trí thư mục, nên đổi tên / chép thư mục dự án sang máy khác vẫn chạy.
// Chỉ điền khi cần ép một đường dẫn cố định, ví dụ '/motoparts/scr' (bắt đầu bằng '/', không có '/' ở cuối).
// Lưu ý: .htaccess ở thư mục gốc và 3 trang lỗi scr/errors/*.html là file tĩnh, không đọc được hằng này —
// xem docs/HUONG-DAN-CAI-DAT.md, mục "Đổi tên thư mục".
const APP_BASE_URL_CONFIG = '';

if (!defined('APP_BASE_URL')) {
    define('APP_BASE_URL', APP_BASE_URL_CONFIG !== ''
        ? rtrim(APP_BASE_URL_CONFIG, '/')
        : \MotoParts\App\Core\BasePath::detect(dirname(__DIR__, 2)));
}
