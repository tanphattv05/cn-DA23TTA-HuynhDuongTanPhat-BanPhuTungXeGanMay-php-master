<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Content-addressed asset URL prevents an older storefront stylesheet being reused.
$storefrontCssFile = dirname(__DIR__, 3) . '/assets/css/style.css';
$storefrontCssVersion = is_file($storefrontCssFile) ? hash_file('sha256', $storefrontCssFile) : 'missing';
// Phase 58: asset URLs start from APP_BASE_URL (backend/config/app.php), not a fixed folder name.
$storefrontBase = htmlspecialchars(\MotoParts\App\Middleware\Authenticate::BASE_URL, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ' | MotoParts' : 'MotoParts - Phụ tùng xe gắn máy' ?></title>

    <!-- Biểu tượng tab trình duyệt -->
<?php require dirname(__DIR__) . '/favicon.php'; ?>

    <!-- Bootstrap CSS 5.3.3 (local copy, works offline) -->
    <link
        href="<?= $storefrontBase ?>/assets/vendor/bootstrap-5.3.3/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- Bootstrap Icons 1.11.3 (local copy) -->
    <link
        rel="stylesheet"
        href="<?= $storefrontBase ?>/assets/vendor/bootstrap-icons-1.11.3/font/bootstrap-icons.min.css">

    <!-- CSS của website -->
    <link
        rel="stylesheet"
        href="<?= $storefrontBase ?>/assets/css/style.css?v=<?= htmlspecialchars($storefrontCssVersion, ENT_QUOTES, 'UTF-8') ?>">

</head>

<body class="storefront-body">
<a class="skip-link" href="#main-content">Bỏ qua điều hướng, tới nội dung</a>
