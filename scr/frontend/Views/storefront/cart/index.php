<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
// Phase 62.1: nothing is ticked by default; $selectedIds holds only the lines kept by the last "Xóa".
$selectedIds = $selectedIds ?? [];
$noneSelected = !$selectedIds;
?>
<div class="container py-5">
    <h1 class="mb-4">Giỏ hàng</h1>
    <p class="page-intro">Chọn sản phẩm muốn mua và kiểm tra số lượng; số lượng được lưu ngay khi bạn thay đổi. Bấm "Xóa" để bỏ sản phẩm khỏi giỏ.</p>
    <?php if ($flash): ?>
    <div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($flash['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($notice): ?><div class="alert alert-warning"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php else: ?>

    <?php if (empty($products)): ?>
        <div class="empty-state"><i class="bi bi-cart3" aria-hidden="true"></i>
            Giỏ hàng của bạn đang trống.
        </div>

        <a href="products.php" class="btn btn-dark">
            Tiếp tục mua hàng
        </a>
    <?php else: ?>
        <?php // Phase 62: "Tiến hành thanh toán" posts the ticked lines (selected[]) with the CSRF token. ?>
        <form id="cart-checkout" action="../actions/cart-checkout.php" method="post">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
</form>
            <div class="table-responsive" role="region" aria-label="Sản phẩm trong giỏ" tabindex="0">
                <table class="table cart-table align-middle" data-cart-quantity-url="../actions/cart-quantity.php">
                    <caption class="visually-hidden">Sản phẩm, giá và số lượng trong giỏ hàng</caption>
                    <thead>
                        <tr>
                            <th class="cart-select">
                                <input class="form-check-input" type="checkbox" autocomplete="off" id="cart-select-all" <?= !$noneSelected && count($selectedIds) === count($products) ? 'checked' : '' ?> data-cart-select-all title="Chọn tất cả">
                                <label class="visually-hidden" for="cart-select-all">Chọn tất cả</label>
                            </th>
                            <th>Sản phẩm</th>
                            <th>Đơn giá</th>
                            <th>Số lượng</th>
                            <th>Thành tiền</th>
                            <th><span class="visually-hidden">Thao tác</span></th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td class="cart-select">
                                    <input class="form-check-input" type="checkbox" autocomplete="off" form="cart-checkout" name="selected[]"
                                        id="cart-select-<?= (int) $product['id'] ?>" value="<?= (int) $product['id'] ?>" <?= in_array((int) $product['id'], $selectedIds, true) ? 'checked' : '' ?>
                                        data-cart-select data-subtotal="<?= htmlspecialchars((string) round((float) $product['subtotal'], 2), ENT_QUOTES, 'UTF-8') ?>">
                                    <label class="visually-hidden" for="cart-select-<?= (int) $product['id'] ?>">Chọn <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></label>
                                </td>
                                <td>
                                    <?php
                                    // Phase 42.2: photo and name open the product page (same link style as the order detail).
                                    $lineName = htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8');
                                    $lineUrl = 'product-detail.php?id=' . (int) $product['id'];
                                    ?>
                                    <div class="d-flex align-items-center gap-3">
                                        <a class="order-line-image-link" href="<?= $lineUrl ?>" aria-label="Xem sản phẩm <?= $lineName ?>">
                                        <img
                                            src="../assets/images/products/<?= rawurlencode(basename((string) ($product['image'] ?? ''))) ?>"
                                            alt="<?= $lineName ?>"
                                            width="90"
                                            height="90"
                                            class="line-image">
                                        </a>

                                        <strong>
                                            <a class="order-line-name" href="<?= $lineUrl ?>" aria-label="Xem sản phẩm <?= $lineName ?>"><?= $lineName ?></a>
                                        </strong>
                                    </div>
                                </td>

                                <td>
                                    <?= \MotoParts\App\Core\Money::format($product['price']) ?>
                                </td>

                                <td>
                                    <label class="visually-hidden" for="cart-quantity-<?= (int) $product['id'] ?>">Số lượng <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></label>
                                    <?php // Phase 62.2: saved by cart-select.js on change (POST + CSRF to cart-quantity.php); the unit price is whole đồng. ?>
                                    <input
                                        type="number" autocomplete="off"
                                        id="cart-quantity-<?= (int) $product['id'] ?>"
                                        class="form-control"
                                        name="quantities[<?= (int) $product['id'] ?>]"
                                        value="<?= (int) $product['quantity'] ?>"
                                        min="1" step="1"
                                        max="<?= (int) $product['stock'] ?>"
                                        inputmode="numeric"
                                        data-cart-quantity data-id="<?= (int) $product['id'] ?>" data-price="<?= (int) round((float) $product['price']) ?>"
                                        aria-describedby="cart-quantity-error-<?= (int) $product['id'] ?>">
                                    <div class="small text-danger mt-1" id="cart-quantity-error-<?= (int) $product['id'] ?>" data-cart-quantity-error aria-live="polite"></div>
                                </td>

                                <td class="fw-bold text-danger" data-cart-subtotal="<?= (int) $product['id'] ?>">
                                    <?= \MotoParts\App\Core\Money::format($product['subtotal']) ?>
                                </td>

                                <td>
                                    <form action="../actions/remove_cart.php" method="post" onsubmit="return confirm('Bạn muốn xóa sản phẩm này?')">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
    <button type="submit" class="btn btn-outline-danger btn-sm">Xóa</button>
</form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                    <tfoot>
                        <tr>
                            <th colspan="4" class="text-end">
                                Tổng cộng:
                            </th>
                            <?php // Total of the ticked lines; cart-select.js updates it, the server recomputes at checkout. ?>
                            <th class="text-danger fs-5" data-cart-total aria-live="polite">
                                <?= \MotoParts\App\Core\Money::format($selectedTotal ?? 0) ?>
                            </th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <p id="cart-select-hint" class="small text-body-secondary text-end mb-2" data-cart-hint <?= $noneSelected ? '' : 'hidden' ?>>Chọn sản phẩm bạn muốn mua để thanh toán.</p>
            <div class="d-flex justify-content-between flex-wrap gap-2">
                <a href="products.php" class="btn btn-outline-dark">
                    Tiếp tục mua hàng
                </a>

            <div class="cart-actions">
                <button type="submit" form="cart-checkout" class="btn btn-danger" data-cart-checkout aria-describedby="cart-select-hint" <?= $noneSelected ? 'disabled' : '' ?>>
                    Tiến hành thanh toán
                </button>
            </div>
            </div>

    <?php endif; ?>
<?php endif; ?>
</div>
<?php if (!$error && !empty($products)): ?>
<script src="../assets/js/money.js?v=<?= hash_file('sha256', dirname(__DIR__, 4) . '/assets/js/money.js') ?>" defer></script>
<script src="../assets/js/cart-select.js?v=<?= hash_file('sha256', dirname(__DIR__, 4) . '/assets/js/cart-select.js') ?>" defer></script>
<?php endif; ?>
