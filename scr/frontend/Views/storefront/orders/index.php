<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } ?>
<div class="container py-5">
    <h1 class="mb-4">Đơn hàng của tôi</h1>
    <p class="page-intro">Theo dõi trạng thái và xem lại thông tin từng đơn hàng.</p>

    <?php $cancelPart = 'flash'; require dirname(__DIR__, 3) . '/includes/storefront/order-cancel.php'; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php elseif (!$orders): ?>
        <div class="empty-state"><i class="bi bi-receipt" aria-hidden="true"></i>
            Bạn chưa có đơn hàng nào.
        </div>

        <a href="products.php" class="btn btn-dark">
            Mua sắm ngay
        </a>
    <?php else: ?>
        <div class="table-responsive" role="region" aria-label="Lịch sử đơn hàng" tabindex="0">
            <table class="table orders-table align-middle">
                <caption class="visually-hidden">Lịch sử đơn hàng và trạng thái xử lý</caption>
                <thead class="table-dark">
                    <tr>
                        <th>Mã đơn</th>
                        <th>Ngày đặt</th>
                        <th>Người nhận</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th><span class="visually-hidden">Thao tác</span></th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <?php
                        $status = $order['status'];

                        $statusLabel =
                            $statusLabels[$status] ?? $status;

                        $statusClass =
                            $statusClasses[$status] ?? 'bg-secondary';
                        ?>

                        <tr>
                            <td>
                                <strong>
                                    <?= htmlspecialchars(\MotoParts\App\Core\OrderCode::format((int) $order['id']), ENT_QUOTES, 'UTF-8') ?>
                                </strong>
                            </td>

                            <td>
                                <?= \MotoParts\App\Core\DateFormat::dateTime($order['created_at']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $order['fullname'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td class="fw-bold text-danger">
                                <?= \MotoParts\App\Core\Money::format($order['total']) ?>
                            </td>

                            <td>
                                <span class="badge <?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars(
                                        $statusLabel,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>
                            </td>

                            <td>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                <a
                                    href="order-detail.php?id=<?= (int) $order['id'] ?>"
                                    class="btn btn-outline-dark btn-sm">
                                    Xem chi tiết
                                </a>
                                <?php // Phase 55: cancel button (pending) or the "call the shop" note. ?>
                                <?php $cancelOrder = $order; $cancelPart = 'button'; require dirname(__DIR__, 3) . '/includes/storefront/order-cancel.php'; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php // Dialogs sit outside the table. ?>
        <?php foreach ($orders as $cancelOrder): $cancelPart = 'modal'; require dirname(__DIR__, 3) . '/includes/storefront/order-cancel.php'; endforeach; ?>
    <?php endif; ?>
</div>
