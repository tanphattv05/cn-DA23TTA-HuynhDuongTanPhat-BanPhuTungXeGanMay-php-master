<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } ?>
<div class="container py-5">
    <?php if (!$order): ?>
        <h1>Không tìm thấy đơn hàng</h1>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error !== '' ? $error : 'Không tìm thấy đơn hàng hoặc bạn không có quyền xem đơn này.', ENT_QUOTES, 'UTF-8') ?>
        </div>

        <a href="my-orders.php" class="btn btn-dark">
            Quay lại đơn hàng
        </a>
    <?php else: ?>
        <?php $cancelPart = 'flash'; require dirname(__DIR__, 3) . '/includes/storefront/order-cancel.php'; ?>
        <?php
        $status = $order['status'];
        $statusLabel = $statusLabels[$status] ?? $status;
        $statusClass = $statusClasses[$status] ?? 'bg-secondary';
        ?>

        <div class="d-flex justify-content-between
                    align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h1 class="mb-1">
                    Đơn hàng <?= htmlspecialchars(\MotoParts\App\Core\OrderCode::format((int) $order['id']), ENT_QUOTES, 'UTF-8') ?>
                </h1>

                <span class="text-muted">
                    Đặt lúc:
                    <?= \MotoParts\App\Core\DateFormat::dateTime($order['created_at']) ?>
                </span>
            </div>

            <div class="d-flex flex-column align-items-end gap-2 order-status-box">
                <span class="badge <?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?> fs-6">
                    <?= htmlspecialchars(
                        $statusLabel,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </span>
                <?php // Phase 55: "Hủy đơn hàng" while pending; a note once the shop has confirmed. ?>
                <?php $cancelOrder = $order; $cancelPart = 'button'; require dirname(__DIR__, 3) . '/includes/storefront/order-cancel.php'; ?>
            </div>
        </div>
        <?php $cancelPart = 'modal'; require dirname(__DIR__, 3) . '/includes/storefront/order-cancel.php'; ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <h2 class="form-section-title mb-0">Sản phẩm trong đơn hàng</h2>
                    </div>

                    <div class="card-body">
                        <?php foreach ($orderDetails as $item): ?>

                            <div class="d-flex align-items-center
                                        justify-content-between
                                        border-bottom py-3 gap-3 flex-wrap order-line">
                                <?php
                                // Phase 42: photo and name open the product while it is still in the shop. Name and
                                // price are shown as before (the price is the one saved with the order).
                                $lineName = htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8');
                                $lineUrl = ($item['productUrl'] ?? null) !== null ? htmlspecialchars($item['productUrl'], ENT_QUOTES, 'UTF-8') : null;
                                $lineLabel = 'Xem sản phẩm ' . $lineName;
                                ?>
                                <div class="d-flex align-items-center gap-3">
                                    <?php if ($item['imageUrl'] !== null): ?>
                                    <?php if ($lineUrl !== null): ?><a class="order-line-image-link" href="<?= $lineUrl ?>" aria-label="<?= $lineLabel ?>"><?php endif; ?>
                                    <img
                                        src="<?= htmlspecialchars($item['imageUrl'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= $lineName ?>"
                                        width="90"
                                        height="90"
                                        class="line-image">
                                    <?php if ($lineUrl !== null): ?></a><?php endif; ?>
                                    <?php endif; ?>

                                    <div>
                                        <strong>
                                            <?php if ($lineUrl !== null): ?><a class="order-line-name" href="<?= $lineUrl ?>" aria-label="<?= $lineLabel ?>"><?= $lineName ?></a><?php else: ?><?= $lineName ?><?php endif; ?>
                                        </strong>

                                        <div class="text-muted">
                                            <?= \MotoParts\App\Core\Money::format($item['price']) ?>
                                            ×
                                            <?= (int) $item['quantity'] ?>
                                        </div>
                                    </div>
                                </div>

                                <strong>
                                    <?= \MotoParts\App\Core\Money::format($item['line_total']) ?>
                                </strong>
                            </div>
                        <?php endforeach; ?>

                        <div class="d-flex justify-content-between pt-4">
                            <strong class="fs-5">Tổng cộng</strong>

                            <strong class="fs-5 text-danger">
                                <?= \MotoParts\App\Core\Money::format($order['total']) ?>
                            </strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <h2 class="form-section-title mb-0">Thông tin nhận hàng</h2>
                    </div>

                    <div class="card-body">
                        <p>
                            <strong>Người nhận:</strong><br>
                            <?= htmlspecialchars(
                                $order['fullname'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </p>

                        <p>
                            <strong>Số điện thoại:</strong><br>
                            <?= htmlspecialchars(
                                $order['phone'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </p>

                        <p>
                            <strong>Địa chỉ:</strong><br>
                            <?= nl2br(htmlspecialchars(
                                $order['address'],
                                ENT_QUOTES,
                                'UTF-8'
                            )) ?>
                        </p>

                        <?php if (!empty($order['note'])): ?>
                            <p class="mb-0">
                                <strong>Ghi chú:</strong><br>
                                <?= nl2br(htmlspecialchars(
                                    $order['note'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                )) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <a href="my-orders.php"
           class="btn btn-outline-dark mt-4">
            Quay lại danh sách đơn hàng
        </a>
    <?php endif; ?>
</div>
