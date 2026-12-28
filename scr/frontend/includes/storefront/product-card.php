<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
// The one product card (phase 42.1), shared by the catalog (pages/products.php), the home page "Sản phẩm mới" and
// the favorites page: photo and name link to the product, heart at the top right of the photo, category, name (at most
// 2 lines, full name in title), price, brand and stock. No cart button (phase 42.2): products are added to the cart
// on the product page. Since phase 53 a click anywhere on the card opens the product (the name link is a Bootstrap
// .stretched-link); the heart stays above it and only toggles the favorite. Needs $product (with image_url, category_name, brand) and $favoriteState.
// Links are relative: $cardPages is the prefix to pages/ ('' from pages/, 'pages/' from the site root),
// $cardRoot the prefix to the site root ('../' from pages/, '' from the site root; also read by favorite-button.php).
// $cardHeading: the name's heading level under the page headings (h3 by default, h2 on the favorites page).
$cardPages = $cardPages ?? '';
$cardHeading = in_array($cardHeading ?? 'h3', ['h2', 'h3'], true) ? ($cardHeading ?? 'h3') : 'h3';
$cardEscape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$cardUrl = $cardEscape($cardPages) . 'product-detail.php?id=' . (int) $product['id'];
$cardName = $cardEscape($product['name'] ?? '');
$cardInStock = (int) $product['stock'] > 0;
?>
<div class="card product-card h-100 shadow-sm" id="san-pham-<?= (int) $product['id'] ?>">

    <div class="product-card-image">
    <?php // The photo repeats the name link: hidden from screen readers and the Tab order (one link per card). ?>
    <a class="product-card-image-link" href="<?= $cardUrl ?>" tabindex="-1" aria-hidden="true">
    <img
        src="<?= $cardEscape($product['image_url']) ?>"
        class="card-img-top" loading="lazy"
        alt="<?= $cardName ?>"
        >
    </a>
    <div class="product-card-favorite">
        <?php $favoriteIconOnly = true; require __DIR__ . '/favorite-button.php'; unset($favoriteIconOnly); ?>
    </div>
    </div>

    <div class="card-body d-flex flex-column">

        <small class="product-card-category"><?= $cardEscape($product['category_name'] ?? '') ?></small>

        <<?= $cardHeading ?> class="card-title product-card-name">
            <?php // stretched-link (phase 53): the whole card opens the product; the heart sits above it (z-index 2 in style.css). ?>
            <a class="product-card-name-link stretched-link" href="<?= $cardUrl ?>" title="<?= $cardName ?>" aria-label="Xem sản phẩm <?= $cardName ?>"><?= $cardName ?></a>
        </<?= $cardHeading ?>>

        <p class="text-danger fw-bold fs-5 mb-2"><?= \MotoParts\App\Core\Money::format($product['price']) ?></p>

        <p class="product-card-meta mb-1">Thương hiệu: <strong><?= $cardEscape($product['brand'] ?? '') ?></strong></p>

        <p class="product-card-stock mb-0"><?php if ($cardInStock): ?>Còn hàng: <?= (int) $product['stock'] ?><?php else: ?><span class="badge bg-secondary">Hết hàng</span><?php endif; ?></p>

    </div>

</div>
