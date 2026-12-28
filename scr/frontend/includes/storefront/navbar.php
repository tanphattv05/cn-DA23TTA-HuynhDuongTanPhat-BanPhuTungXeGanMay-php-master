<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
$authCsrfToken = \MotoParts\App\Core\AuthCsrf::token();
$baseUrl = \MotoParts\App\Middleware\Authenticate::BASE_URL;

$cartCount = 0;
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$navbarQuery = $currentPage === 'products.php' && isset($filters['q']) && is_string($filters['q'])
    ? $filters['q'] : '';
$navGroups = [
    'home' => ['index.php'],
    'products' => ['products.php', 'product-detail.php'],
    'cart' => ['cart.php', 'checkout.php', 'order-success.php'],
    'orders' => ['my-orders.php', 'order-detail.php'],
    // "Yêu thích" is in the "Tài khoản" menu (phase 38.2), so its page marks "Tài khoản".
    'account' => ['profile.php', 'addresses.php', 'favorites.php'],
    'login' => ['login.php'],
    'register' => ['register.php'],
];
// Exactly one top-level item is the current page (grey tab + red bar, aria-current="page"), decided here
// from the script being rendered. Entries inside a dropdown use aria-current="true" (current in the set).
$activeNav = static fn(string $group): string => in_array($currentPage, $navGroups[$group], true)
    ? ' active" aria-current="page' : '';
$activeItem = static fn(string $page): string => $currentPage === $page ? ' active" aria-current="true' : '';
$navUser = $_SESSION['user'] ?? null;
$navRole = is_array($navUser) ? (string) ($navUser['role'] ?? '') : '';

if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $quantity) {
        $cartCount += (int) $quantity;
    }
}
?>

<header class="storefront-header">
<?php /* Phase 57: dark brand strip restored as before phase 44.1; the name comes from backend/config/store.php. */ ?>
<div class="brand-strip"><div class="container"><?= htmlspecialchars(mb_strtoupper((string) ($storeContact['name'] ?? 'MotoParts'), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?> <span>Chăm xe mỗi ngày. Vững vàng mọi hành trình.</span></div></div>
<nav class="navbar navbar-expand-xl" data-bs-theme="dark" aria-label="Điều hướng chính">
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
            aria-label="Mở danh mục điều hướng">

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
            <div class="navbar-nav ms-auto align-items-xl-center">
                <a class="nav-link<?= $activeNav('home') ?>" href="<?= $baseUrl ?>/" data-nav-home>Trang chủ</a>
                <script src="<?= $baseUrl ?>/assets/js/navbar-home.js?v=<?= hash_file('sha256', dirname(__DIR__, 3) . '/assets/js/navbar-home.js') ?>" defer></script>

                <?php
                // "Sản phẩm" menu: brand tabs, then the models of the selected brand. The data comes from
                // View::storefront ($navbarVehicles, no SQL here); navbar-menu.js only switches tabs.
                // Every tab and model is a real filter link, so the menu also works without JavaScript.
                $navVehicles = is_array($navbarVehicles ?? null) ? $navbarVehicles : [];
                $navOnCatalog = $currentPage === 'products.php';
                $navVehicle = $navOnCatalog && !empty($vehicleFilter);
                $navBrand = $navVehicle ? (string) ($filters['vehicle_brand'] ?? '') : '';
                $navModel = $navVehicle ? (string) ($filters['vehicle_model'] ?? '') : '';
                $navCategory = $navOnCatalog ? (string) ($filters['category'] ?? '') : null;
                $navEscape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $navUrl = static fn(array $query): string => $navEscape($baseUrl . '/pages/products.php?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
                // Tab shown on open: the brand filtered on the catalog, otherwise the first brand.
                $navSelBrand = $navBrand !== '' ? $navBrand : (string) (int) ($navVehicles[0]['id'] ?? 0);
                $navAllCurrent = $navOnCatalog && $navCategory === '' && !$navVehicle;
                ?>
                <div class="nav-item dropdown navbar-products">
                    <a class="nav-link dropdown-toggle<?= $activeNav('products') ?>"
                       id="navbar-products-toggle" href="<?= $baseUrl ?>/pages/products.php" role="button"
                       data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-controls="navbar-products-menu">Sản phẩm</a>
                    <div class="dropdown-menu pm" id="navbar-products-menu" aria-labelledby="navbar-products-toggle" data-bs-theme="light">
                        <?php if ($navVehicles): ?>
                        <div class="pm-tabs" role="tablist" aria-label="Hãng xe">
                            <?php foreach ($navVehicles as $navBrandItem): ?>
                            <?php $navBrandId = (string) (int) $navBrandItem['id']; $navOn = $navBrandId === $navSelBrand; ?>
                            <a class="pm-tab" role="tab" id="pm-tab-<?= $navBrandId ?>" href="<?= $navUrl(['vehicle_brand' => $navBrandId]) ?>"
                               aria-controls="pm-panel-<?= $navBrandId ?>" aria-selected="<?= $navOn ? 'true' : 'false' ?>"><?= $navEscape($navBrandItem['name']) ?></a>
                            <?php endforeach; ?>
                        </div>
                        <?php foreach ($navVehicles as $navBrandItem): ?>
                        <?php $navBrandId = (string) (int) $navBrandItem['id']; ?>
                        <div class="pm-panel" role="tabpanel" id="pm-panel-<?= $navBrandId ?>" aria-labelledby="pm-tab-<?= $navBrandId ?>"<?= $navBrandId === $navSelBrand ? '' : ' hidden' ?>>
                            <?php if ($navBrandItem['models']): ?>
                            <ul class="pm-grid">
                                <?php foreach ($navBrandItem['models'] as $navModelItem): ?>
                                <?php $navModelId = (string) (int) $navModelItem['id']; $navModelName = $navEscape($navModelItem['name']); ?>
                                <?php if ((int) $navModelItem['count'] === 0): ?>
                                <li><span class="pm-model is-disabled" aria-disabled="true"><?= $navModelName ?><span class="visually-hidden">, chưa có sản phẩm</span></span></li>
                                <?php else: ?>
                                <li><a class="pm-model<?= $navBrandId === $navBrand && $navModelId === $navModel ? ' is-current" aria-current="true' : '' ?>" href="<?= $navUrl(['vehicle_brand' => $navBrandId, 'vehicle_model' => $navModelId]) ?>"><?= $navModelName ?></a></li>
                                <?php endif; ?>
                                <?php endforeach; ?>
                            </ul>
                            <?php else: ?>
                            <p class="pm-empty">Chưa có dòng xe.</p>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                        <div class="pm-foot">
                            <a id="category-all-products" class="pm-all-link<?= $navAllCurrent ? ' is-active" aria-current="true' : '' ?>" href="<?= $baseUrl ?>/pages/products.php">Xem tất cả sản phẩm<span class="pm-all-arrow" aria-hidden="true">→</span></a>
                        </div>
                        <?php else: ?>
                        <a id="category-all-products" class="dropdown-item<?= $navAllCurrent ? ' is-active" aria-current="true' : '' ?>" href="<?= $baseUrl ?>/pages/products.php">Tất cả sản phẩm</a>
                        <?php endif; ?>
                    </div>
                </div>
                <script src="<?= $baseUrl ?>/assets/js/navbar-menu.js?v=<?= hash_file('sha256', dirname(__DIR__, 3) . '/assets/js/navbar-menu.js') ?>" defer></script>

                <a class="nav-link<?= $activeNav('cart') ?>" href="<?= $baseUrl ?>/pages/cart.php">
                    <i class="bi bi-cart3" aria-hidden="true"></i> Giỏ hàng<?php if ($cartCount > 0): ?> <span class="badge bg-danger" aria-label="Số lượng trong giỏ"><?= $cartCount ?></span><?php endif; ?>
                </a>
            <?php if ($navUser !== null): ?>
                <?php if ($navRole === 'admin'): ?>
                <a class="nav-link" href="<?= $baseUrl ?>/admin/index.php">Quản trị</a>
                <?php endif; ?>
                <a class="nav-link<?= $activeNav('orders') ?>" href="<?= $baseUrl ?>/pages/my-orders.php"><i class="bi bi-receipt" aria-hidden="true"></i> Đơn hàng của tôi</a>
                <?php // One "Tài khoản ▾" menu holds the greeting and "Đăng xuất" (no greeting cut with "…" on the bar). ?>
                <div class="nav-item dropdown customer-account">
                    <button class="nav-link dropdown-toggle<?= $activeNav('account') ?>" id="customer-account-toggle" type="button"
                            data-bs-toggle="dropdown" aria-expanded="false" aria-controls="customer-account-menu"><i class="bi bi-person" aria-hidden="true"></i> Tài khoản</button>
                    <ul class="dropdown-menu dropdown-menu-end" id="customer-account-menu" aria-labelledby="customer-account-toggle" data-bs-theme="light">
                        <li class="account-greeting">Xin chào, <strong><?= htmlspecialchars((string) ($navUser['fullname'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></li>
                        <?php if ($navRole === 'customer'): ?>
                        <li><a class="dropdown-item<?= $activeItem('profile.php') ?>" href="<?= $baseUrl ?>/pages/profile.php"><i class="bi bi-person" aria-hidden="true"></i> Hồ sơ</a></li>
                        <li><a class="dropdown-item<?= $activeItem('addresses.php') ?>" href="<?= $baseUrl ?>/pages/addresses.php"><i class="bi bi-geo-alt" aria-hidden="true"></i> Sổ địa chỉ</a></li>
                        <li><a class="dropdown-item<?= $activeItem('favorites.php') ?>" href="<?= $baseUrl ?>/pages/favorites.php"><i class="bi bi-heart" aria-hidden="true"></i> Yêu thích</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><form action="<?= $baseUrl ?>/actions/logout.php" method="post">
                            <input type="hidden" name="auth_csrf_token" value="<?= htmlspecialchars($authCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Đăng xuất</button>
                        </form></li>
                    </ul>
                </div>
            <?php else: ?>
                <a class="nav-link<?= $activeNav('login') ?>" href="<?= $baseUrl ?>/pages/login.php">Đăng nhập</a>
                <a class="nav-link<?= $activeNav('register') ?>" href="<?= $baseUrl ?>/pages/register.php">Đăng ký</a>
            <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
</header>
<main id="main-content" tabindex="-1">
