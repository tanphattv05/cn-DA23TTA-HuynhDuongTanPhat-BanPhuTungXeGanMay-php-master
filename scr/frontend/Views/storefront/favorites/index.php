<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } ?>
<div class="container py-5">
    <h1 class="mb-4">Sản phẩm yêu thích</h1>
    <?php if ($flash): ?><div class="alert alert-info" role="status"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php elseif (!$products): ?>
    <div class="empty-state"><p>Bạn chưa có sản phẩm yêu thích.</p><a href="products.php" class="btn btn-danger">Khám phá sản phẩm</a></div>
    <?php else: ?>
    <?php // The shared product card (phase 41, one style since 42.1); names are h2 under the page h1. ?>
    <div class="row">
    <?php $favoriteSource = 'favorites'; $cardHeading = 'h2'; foreach ($products as $product): ?>
        <div class="col-xl-3 col-lg-4 col-sm-6 mb-4">
            <?php require dirname(__DIR__, 3).'/includes/storefront/product-card.php'; ?>
        </div>
    <?php endforeach; unset($cardHeading); ?>
    </div>
    <?php endif; ?>
</div>
