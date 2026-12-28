<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) {
    http_response_code(403);
    exit;
}
?>
<?php if ($error): ?>
<div class="container py-5">
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
    <a href="products.php">Quay lại danh sách</a>
</div>
<?php else: ?>
<div class="container py-5">
    <?php if (!$product): ?>
        <h1>Không tìm thấy sản phẩm</h1>
        <?php if (!empty($purchaseFlash)): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($purchaseFlash, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div><?php endif; ?>
        <a href="products.php">Quay lại danh sách</a>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-md-5">
                <div class="product-photo">
                <?php if (!empty($product['image'])): ?>
                    <?php // Click the photo to open the large photo (Bootstrap modal below). ?>
                    <button type="button" class="product-zoom" data-bs-toggle="modal" data-bs-target="#product-zoom-modal"
                            aria-label="Xem ảnh lớn: <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>">
                        <img class="img-fluid rounded"
                             src="<?= htmlspecialchars($product['image_url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>">
                    </button>
                <?php else: ?>
                    <div class="text-center text-muted"><i class="bi bi-image fs-1" aria-hidden="true"></i><p>Ảnh sản phẩm đang cập nhật</p></div>
                <?php endif; ?>
                </div>
            </div>
            <div class="col-md-7">
                <div class="product-copy">
                <p class="eyebrow"><?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?></p>
                <h1><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></h1>
                <?php if (!empty($favoriteFlash)): ?><div class="alert alert-info" role="status"><?= htmlspecialchars($favoriteFlash, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <?php require dirname(__DIR__, 3).'/includes/storefront/favorite-button.php'; ?>
                <p class="product-price">
                    <?= \MotoParts\App\Core\Money::format($product['price']) ?>
                </p>
                <p>Thương hiệu:
                    <?= htmlspecialchars($product['brand'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </p>
                <p><span class="badge <?= $canAddToCart ? 'bg-success' : 'bg-secondary' ?>">Còn hàng: <?= (int) $product['stock'] ?></span>
                <?php if ($canAddToCart && (int) $product['stock'] <= 5): ?><span class="badge bg-warning text-dark">Sắp hết hàng</span><?php endif; ?></p>
                <div class="product-description"><h2 class="form-section-title">Thông tin sản phẩm</h2><p><?= nl2br(htmlspecialchars($product['description'] ?? '', ENT_QUOTES, 'UTF-8')) ?></p></div>
                <?php if (!empty($purchaseFlash)): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($purchaseFlash, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div><?php endif; ?>
                <?php if ($canAddToCart): ?>
    <form action="../actions/add_cart.php" method="post" class="mb-3">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="product_id"
               value="<?= (int) $product['id'] ?>">

        <div class="mb-3 quantity-field">
            <label for="quantity" class="form-label">Số lượng</label>

            <input type="number"
                   id="quantity"
                   name="quantity"
                   class="form-control"
                   value="1"
                   min="1"
                   max="<?= (int) $product['stock'] ?>"
                   required>
        </div>

        <?php // Same form and quantity for both buttons; HTML order = visual order (left → right). ?>
        <div class="purchase-actions">
            <button type="submit" name="action" value="add_to_cart" class="btn purchase-add">
                <i class="bi bi-cart-plus" aria-hidden="true"></i>
                Thêm vào giỏ hàng
            </button>
            <button type="submit" name="action" value="buy_now" class="btn purchase-buy">Mua ngay</button>
        </div>
    </form>
<?php else: ?>
    <div class="alert alert-warning">
        Sản phẩm hiện đã hết hàng.
    </div>
    <div class="purchase-actions mb-3">
        <button type="button" class="btn purchase-add" disabled><i class="bi bi-cart-plus" aria-hidden="true"></i> Thêm vào giỏ hàng</button>
        <button type="button" class="btn purchase-buy" disabled>Mua ngay</button>
    </div>
<?php endif; ?>
                </div>
            </div>
        </div>
        <?php if (isset($reviewState)): require __DIR__.'/reviews.php'; endif; ?>
        <?php if (!empty($product['image'])): ?>
        <div class="modal fade" id="product-zoom-modal" tabindex="-1" aria-labelledby="product-zoom-title" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-md-down">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-6" id="product-zoom-title"><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>
                    <div class="modal-body product-zoom-full">
                        <img src="<?= htmlspecialchars($product['image_url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?> (ảnh lớn)">
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php endif; ?>
