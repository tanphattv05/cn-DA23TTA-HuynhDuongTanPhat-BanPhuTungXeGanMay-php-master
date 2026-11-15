<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
$authCsrfToken = \MotoParts\App\Core\AuthCsrf::token();
$baseUrl =
    '/cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master/scr';

$cartCount = 0;
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$navbarQuery = $currentPage === 'products.php' && isset($filters['q']) && is_string($filters['q'])
    ? $filters['q'] : '';
$navGroups = [
    'home' => ['index.php'],
    'products' => ['products.php', 'product-detail.php'],
    'cart' => ['cart.php', 'checkout.php', 'order-success.php'],
    'orders' => ['my-orders.php', 'order-detail.php'],
    'favorites' => ['favorites.php'],
    'profile' => ['profile.php'],
    'addresses' => ['addresses.php'],
    'login' => ['login.php'],
    'register' => ['register.php'],
];
$activeNav = static fn(string $group): string => in_array($currentPage, $navGroups[$group], true)
    ? ' active" aria-current="page' : '';

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $quantity) {
        $cartCount += (int) $quantity;
    }
}
?>

<header class="storefront-header">
<div class="brand-strip"><div class="container">MOTOPARTS <span>Chăm xe mỗi ngày. Vững vàng mọi hành trình.</span></div></div>
<nav class="navbar navbar-expand-xxl" data-bs-theme="dark" aria-label="Điều hướng chính">
    <div class="container">
        <a class="navbar-brand fw-bold"
           href="<?= $baseUrl ?>/">
            <i class="bi bi-gear-wide-connected brand-icon" aria-hidden="true"></i> Moto<span class="brand-accent">Parts</span>
        </a>

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#mainNavbar"
            aria-controls="mainNavbar"
            aria-expanded="false"
            aria-label="Mở menu">

            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="navbar-search-group">
        <form id="navbar-search" class="navbar-search" method="get" action="<?= $baseUrl ?>/pages/products.php" role="search">
            <label for="navbar-search-q" class="visually-hidden">Tìm kiếm sản phẩm</label>
            <input id="navbar-search-q" type="search" name="q" maxlength="100" placeholder="Tìm phụ tùng, thương hiệu..." value="<?= htmlspecialchars($navbarQuery, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <button type="submit" aria-label="Tìm kiếm sản phẩm"><i class="bi bi-search" aria-hidden="true"></i></button>
        </form>
        </div>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <div class="navbar-nav ms-auto align-items-xxl-center">
                <a class="nav-link<?= $activeNav('home') ?>" href="<?= $baseUrl ?>/">
                    Trang chủ
                </a>

                <?php
                // "Sản phẩm" menu: categories and the vehicle tree come from View::storefront (no SQL here).
                $navOnCatalog = $currentPage === 'products.php';
                $navVehicle = $navOnCatalog && !empty($vehicleFilter['all_url']) ? $vehicleFilter : null;
                $navCategory = $navOnCatalog ? (string) ($filters['category'] ?? '') : null;
                $navCategories = is_array($navbarCategories ?? null) ? $navbarCategories : [];
                $navVehicles = $navCategories && is_array($navbarVehicles ?? null) ? $navbarVehicles : [];
                $navBrand = $navVehicle ? (string) ($filters['vehicle_brand'] ?? '') : '';
                $navModel = $navVehicle ? (string) ($filters['vehicle_model'] ?? '') : '';
                $navCurrent = static fn(bool $current): string => $current ? ' active" aria-current="page' : '';
                // The vehicle tree only highlights; aria-current stays on the single "Theo loại phụ tùng" link.
                $navMark = static fn(bool $current): string => $current ? ' active' : '';
                $navEscape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $navUrl = static fn(array $query): string => $baseUrl . '/pages/products.php?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
                $navToggle = static fn(string $id, string $href, string $label, string $extra = ''): string =>
                    '<a class="dropdown-item navbar-submenu-toggle' . $extra . '" id="' . $id . '-toggle" href="' . $navEscape($href) . '"'
                    . ' aria-haspopup="true" aria-expanded="false" aria-controls="' . $id . '">' . $label . '</a>';
                ?>
                <div class="nav-item dropdown navbar-products">
                    <a class="nav-link dropdown-toggle<?= in_array($currentPage, $navGroups['products'], true) ? ' active' : '' ?>"
                       id="navbar-products-toggle" href="<?= $baseUrl ?>/pages/products.php" role="button"
                       data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-controls="navbar-products-menu">Sản phẩm</a>
                    <ul class="dropdown-menu navbar-products-menu" id="navbar-products-menu" aria-labelledby="navbar-products-toggle" data-bs-theme="light">
                        <li><a id="category-all-products" class="dropdown-item<?= $navCurrent($navCategory === '' && !$navVehicle) ?>" href="<?= $baseUrl ?>/pages/products.php">Tất cả sản phẩm</a></li>
                        <?php if ($navVehicles): ?>
                        <li class="navbar-submenu">
                            <?= $navToggle('navbar-sub-vehicles', $baseUrl . '/pages/products.php', 'Theo hãng xe', $navVehicle ? ' navbar-submenu-current' : '') ?>
                            <ul class="navbar-submenu-menu" id="navbar-sub-vehicles" aria-labelledby="navbar-sub-vehicles-toggle">
                                <?php foreach ($navVehicles as $navBrandItem): ?>
                                <?php $navBrandId = (int) $navBrandItem['id']; $navBrandUrl = $navUrl(['vehicle_brand' => $navBrandId]); $navBrandName = $navEscape($navBrandItem['name']); ?>
                                <li class="navbar-submenu">
                                    <?= $navToggle('navbar-sub-brand-' . $navBrandId, $navBrandUrl, $navBrandName, $navBrand === (string) $navBrandId ? ' navbar-submenu-current' : '') ?>
                                    <ul class="navbar-submenu-menu" id="navbar-sub-brand-<?= $navBrandId ?>" aria-labelledby="navbar-sub-brand-<?= $navBrandId ?>-toggle">
                                        <li><a class="dropdown-item<?= $navMark($navBrand === (string) $navBrandId && $navModel === '' && $navCategory === '') ?>" href="<?= $navEscape($navBrandUrl) ?>">Tất cả phụ tùng <?= $navBrandName ?> <span class="navbar-category-count">(<?= (int) $navBrandItem['count'] ?>)</span></a></li>
                                        <?php if ($navBrandItem['models']): ?><li><hr class="dropdown-divider"></li><?php endif; ?>
                                        <?php foreach ($navBrandItem['models'] as $navModelItem): ?>
                                        <?php $navModelId = (int) $navModelItem['id']; $navModelQuery = ['vehicle_brand' => $navBrandId, 'vehicle_model' => $navModelId]; $navModelName = $navEscape($navModelItem['name']); $navModelActive = $navBrand === (string) $navBrandId && $navModel === (string) $navModelId; ?>
                                        <li class="navbar-submenu">
                                            <?= $navToggle('navbar-sub-model-' . $navModelId, $navUrl($navModelQuery), $navModelName, $navModelActive ? ' navbar-submenu-current' : '') ?>
                                            <ul class="navbar-submenu-menu navbar-submenu-leaf" id="navbar-sub-model-<?= $navModelId ?>" aria-labelledby="navbar-sub-model-<?= $navModelId ?>-toggle">
                                                <li><a class="dropdown-item<?= $navMark($navModelActive && $navCategory === '') ?>" href="<?= $navEscape($navUrl($navModelQuery)) ?>">Tất cả phụ tùng <?= $navModelName ?> <span class="navbar-category-count">(<?= (int) $navModelItem['count'] ?>)</span></a></li>
                                                <?php if (!$navModelItem['categories']): ?>
                                                <li><span class="dropdown-item disabled navbar-category-empty" aria-disabled="true">Chưa có phụ tùng tương thích</span></li>
                                                <?php endif; ?>
                                                <?php foreach ($navModelItem['categories'] as $navModelCategory): ?>
                                                <li><a class="dropdown-item<?= $navMark($navModelActive && $navCategory === (string) $navModelCategory['id']) ?>" href="<?= $navEscape($navUrl($navModelQuery + ['category' => (int) $navModelCategory['id']])) ?>"><?= $navEscape($navModelCategory['name']) ?> <span class="navbar-category-count">(<?= (int) $navModelCategory['count'] ?>)</span></a></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                        <?php endif; ?>
                        <?php if ($navCategories): ?>
                        <li class="navbar-submenu">
                            <?= $navToggle('navbar-sub-categories', $baseUrl . '/pages/products.php', 'Theo loại phụ tùng', $navCategory !== null && $navCategory !== '' ? ' navbar-submenu-current' : '') ?>
                            <ul class="navbar-submenu-menu navbar-submenu-leaf" id="navbar-sub-categories" aria-labelledby="navbar-sub-categories-toggle">
                        <?php if ($navVehicle): ?>
                        <li><a id="category-all-vehicle" class="dropdown-item<?= $navCurrent($navCategory === '') ?>" href="<?= $baseUrl ?>/pages/<?= htmlspecialchars($navVehicle['all_url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Tất cả phụ tùng <?= $navEscape($navVehicle['label']) ?> <span class="navbar-category-count">(<?= (int) $navVehicle['all_count'] ?>)</span></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        <?php foreach ($navCategories as $navItem): ?>
                        <?php $navName = htmlspecialchars((string) $navItem['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); $navActive = $navCategory === (string) $navItem['id']; ?>
                        <?php if ($navVehicle && isset($navItem['vehicle_url'])): ?>
                        <?php $navCount = (int) $navItem['vehicle_count']; ?>
                        <?php if ($navCount === 0 && !$navActive): ?>
                        <li><span class="dropdown-item disabled navbar-category-empty" aria-disabled="true"><?= $navName ?> <span class="navbar-category-count" aria-hidden="true">(0)</span><span class="visually-hidden">, 0 sản phẩm phù hợp</span></span></li>
                        <?php else: ?>
                        <li><a class="dropdown-item<?= $navCount === 0 ? ' navbar-category-empty' : '' ?><?= $navCurrent($navActive) ?>" href="<?= $baseUrl ?>/pages/<?= htmlspecialchars($navItem['vehicle_url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= $navName ?> <span class="navbar-category-count">(<?= $navCount ?>)</span></a></li>
                        <?php endif; ?>
                        <?php else: ?>
                        <li><a class="dropdown-item<?= $navCurrent($navActive) ?>" href="<?= $baseUrl ?>/pages/products.php?category=<?= (int) $navItem['id'] ?>"><?= $navName ?></a></li>
                        <?php endif; ?>
                        <?php endforeach; ?>
                            </ul>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <script src="<?= $baseUrl ?>/assets/js/navbar-menu.js?v=<?= hash_file('sha256', dirname(__DIR__, 3) . '/assets/js/navbar-menu.js') ?>" defer></script>

                <a class="nav-link<?= $activeNav('cart') ?>"
                   href="<?= $baseUrl ?>/pages/cart.php">
                    <i class="bi bi-cart3" aria-hidden="true"></i>
                    Giỏ hàng

                    <?php if ($cartCount > 0): ?>
                        <span class="badge bg-danger" aria-label="Số lượng trong giỏ">
                            <?= $cartCount ?>
                        </span>
                    <?php endif; ?>
                </a>

                    <?php if (isset($_SESSION['user'])): ?>
                        <?php if (($_SESSION['user']['role'] ?? '') === 'customer'): ?>
                <a class="nav-link<?= $activeNav('favorites') ?>" href="<?= $baseUrl ?>/pages/favorites.php"><i class="bi bi-heart" aria-hidden="true"></i> Yêu thích</a>
                        <?php endif; ?>
                        <?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
                <a class="nav-link"
                href="<?= $baseUrl ?>/admin/index.php">
                    Quản trị
                </a>
            <?php endif; ?>
                <a class="nav-link<?= $activeNav('orders') ?>"
                href="<?= $baseUrl ?>/pages/my-orders.php">
                    <i class="bi bi-receipt" aria-hidden="true"></i>
                    Đơn hàng của tôi
                </a>

                <?php if (($_SESSION['user']['role'] ?? '') === 'customer'): ?>
                <div class="nav-item dropdown customer-account">
                    <button class="nav-link dropdown-toggle border-0<?= in_array($currentPage, ['profile.php', 'addresses.php'], true) ? ' active' : '' ?>"
                            id="customer-account-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-controls="customer-account-menu">
                        <i class="bi bi-person" aria-hidden="true"></i> Tài khoản
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" id="customer-account-menu" aria-labelledby="customer-account-toggle" data-bs-theme="light">
                        <li><a class="dropdown-item<?= $activeNav('profile') ?>" href="<?= $baseUrl ?>/pages/profile.php"><i class="bi bi-person-circle" aria-hidden="true"></i> Hồ sơ của tôi</a></li>
                        <li><a class="dropdown-item<?= $activeNav('addresses') ?>" href="<?= $baseUrl ?>/pages/addresses.php"><i class="bi bi-geo-alt" aria-hidden="true"></i> Địa chỉ giao hàng</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><form action="<?= $baseUrl ?>/actions/logout.php" method="post">
                            <input type="hidden" name="auth_csrf_token" value="<?= htmlspecialchars($authCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Đăng xuất</button>
                        </form></li>
                    </ul>
                </div>
                <?php else: ?>
                <span class="navbar-text nav-greeting mx-xxl-2" title="<?= htmlspecialchars($_SESSION['user']['fullname'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    Xin chào,
                    <?= htmlspecialchars(
                        $_SESSION['user']['fullname'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </span>

                <form action="<?= $baseUrl ?>/actions/logout.php" method="post"><input type="hidden" name="auth_csrf_token" value="<?= htmlspecialchars($authCsrfToken, ENT_QUOTES, 'UTF-8') ?>"><button type="submit" class="nav-link border-0 bg-transparent">
                    Đăng xuất
                </button></form>
                <?php endif; ?>
            <?php else: ?>
                <a class="nav-link<?= $activeNav('login') ?>"
                href="<?= $baseUrl ?>/pages/login.php">
                    Đăng nhập
                </a>

                <a class="nav-link nav-register<?= $activeNav('register') ?>"
                href="<?= $baseUrl ?>/pages/register.php">
                    Đăng ký
                </a>
            <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
</header>
<main id="main-content" tabindex="-1">
