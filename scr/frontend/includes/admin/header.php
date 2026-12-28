<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
$authCsrfToken = \MotoParts\App\Core\AuthCsrf::token();
$pageTitle = $pageTitle ?? 'Quản trị MotoParts';
$currentPage = basename($_SERVER['SCRIPT_NAME']);

$adminUrl = $baseUrl . '/admin';
$assetUrl = $adminUrl . '/assets/adminlte';
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
        - MotoParts
    </title>

    <!-- Biểu tượng tab trình duyệt -->
<?php require dirname(__DIR__) . '/favicon.php'; ?>

    <!-- AdminLTE đã bao gồm CSS Bootstrap -->
    <link rel="stylesheet"
          href="<?= $assetUrl ?>/css/adminlte.css">
    <!-- Local Bootstrap Icons and the dd/mm/yyyy date box (phase 36). -->
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/vendor/bootstrap-icons-1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/date-input.css?v=<?= hash_file('sha256', dirname(__DIR__, 3) . '/assets/css/date-input.css') ?>">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/form-controls.css?v=<?= hash_file('sha256', dirname(__DIR__, 3) . '/assets/css/form-controls.css') ?>">
    <!-- Shared Admin buttons (phase 38): primary, secondary, danger; light and dark colour modes. -->
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/admin-buttons.css?v=<?= hash_file('sha256', dirname(__DIR__, 3) . '/assets/css/admin-buttons.css') ?>">
</head>

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<!-- Vietnamese skip links: AdminLTE only adds its own (English) ones when .skip-links is missing. -->
<div class="skip-links"><a href="#main" class="skip-link">Bỏ qua, đến nội dung chính</a><a href="#navigation" class="skip-link">Bỏ qua, đến thanh điều hướng</a></div>

<div class="app-wrapper">

    <!-- Thanh phía trên -->
    <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <button class="nav-link border-0 bg-transparent"
                            type="button"
                            data-lte-toggle="sidebar"
                            aria-label="Ẩn hoặc hiện thanh bên">
                        ☰
                    </button>
                </li>
            </ul>

            <ul class="navbar-nav ms-auto">
                <li class="nav-item d-flex align-items-center">
                    <span class="me-3">
                        Xin chào,
                        <strong>
                            <?= htmlspecialchars(
                                $_SESSION['user']['fullname'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </strong>
                    </span>
                </li>

                <li class="nav-item">
                    <form action="<?= $baseUrl ?>/actions/logout.php" method="post"><input type="hidden" name="auth_csrf_token" value="<?= htmlspecialchars($authCsrfToken, ENT_QUOTES, 'UTF-8') ?>"><button type="submit" class="nav-link border-0 bg-transparent">
                        Đăng xuất
                    </button></form>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Menu bên trái -->
    <aside class="app-sidebar bg-body-secondary shadow"
           data-bs-theme="dark">

        <div class="sidebar-brand">
            <a href="<?= $adminUrl ?>/index.php"
               class="brand-link">
                <span class="brand-text fw-bold">
                    MotoParts Quản trị
                </span>
            </a>
        </div>

        <div class="sidebar-wrapper">
            <nav class="mt-2">
                <ul class="nav sidebar-menu flex-column">

                    <li class="nav-header">
                        QUẢN LÝ CỬA HÀNG
                    </li>

                    <li class="nav-item">
                        <a href="<?= $adminUrl ?>/index.php"
                           class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">
                            <p>Tổng quan</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="<?= $adminUrl ?>/orders.php"
                           class="nav-link <?= in_array($currentPage, ['orders.php', 'order-detail.php'], true) ? 'active' : '' ?>">
                            <p>Đơn hàng</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="<?= $adminUrl ?>/products.php"
                           class="nav-link <?= in_array($currentPage, ['products.php', 'product-form.php', 'save-product.php'], true) ? 'active' : '' ?>">
                            <p>Sản phẩm</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= $adminUrl ?>/categories.php"
                           class="nav-link <?= in_array($currentPage, ['categories.php', 'category-form.php', 'save-category.php'], true) ? 'active' : '' ?>">
                            <p>Danh mục</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= $adminUrl ?>/customers.php"
                           class="nav-link <?= in_array($currentPage, ['customers.php', 'customer-detail.php'], true) ? 'active' : '' ?>">
                            <p>Khách hàng</p>
                        </a>
                    </li>
                    <li class="nav-item"><a href="<?= $adminUrl ?>/messages.php" id="admin-chat-nav" class="nav-link <?= $currentPage === 'messages.php' ? 'active' : '' ?>"><p>Tin nhắn <span id="admin-chat-badge" class="badge text-bg-danger ms-1"<?= empty($adminChatUnread) ? ' hidden' : '' ?> aria-label="Cuộc trò chuyện chưa đọc"><?= (int) ($adminChatUnread ?? 0) ?></span></p></a></li>
                    <li class="nav-item"><a href="<?= $adminUrl ?>/vehicles.php" class="nav-link <?= in_array($currentPage, ['vehicles.php','save-vehicle.php'], true)?'active':'' ?>"><p>Hãng / Dòng xe</p></a></li>
                    <li class="nav-header">
                        KHÁC
                    </li>

                    <li class="nav-item">
                        <a href="<?= $baseUrl ?>/"
                           class="nav-link">
                            <p>Trang bán hàng</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <form action="<?= $baseUrl ?>/actions/logout.php" method="post"><input type="hidden" name="auth_csrf_token" value="<?= htmlspecialchars($authCsrfToken, ENT_QUOTES, 'UTF-8') ?>"><button type="submit" class="nav-link border-0 bg-transparent">
                            <p>Đăng xuất</p>
                        </button></form>
                    </li>

                </ul>
            </nav>
        </div>
    </aside>

    <!-- Nội dung chính -->
    <main class="app-main">

        <div class="app-content-header">
            <div class="container-fluid">
                <h1 class="fs-3 mb-0">
                    <?= htmlspecialchars(
                        $pageTitle,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </h1>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
