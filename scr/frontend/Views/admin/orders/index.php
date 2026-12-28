<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) {
    http_response_code(403);
    exit;
}
?>
<div class="py-3">
    <?php if ($success): ?><div class="alert alert-success" role="status"><?= product_escape($success) ?></div><?php endif; ?>
    <?php foreach (array_filter(array_merge([$error, $loadError], $filterErrors)) as $message): ?>
        <div class="alert alert-danger" role="alert"><?= product_escape($message) ?></div>
    <?php endforeach; ?>
    <form method="get" action="orders.php" class="row g-3 mb-3">
        <div class="col-12 col-lg-4">
            <label for="q" class="form-label">Mã đơn, tên hoặc điện thoại người nhận</label>
            <input class="form-control" id="q" name="q" maxlength="100" value="<?= product_escape($filters['q']) ?>" aria-describedby="search-help">
            <div id="search-help" class="form-text">Nhập mã đơn (VD: DH000082) để tìm đúng đơn; nhập số để tìm theo mã đơn hoặc số điện thoại; nhập chữ để tìm theo tên người nhận.</div>
        </div>
        <div class="col-12 col-sm-4 col-lg-2">
            <label for="filter-status" class="form-label">Trạng thái</label>
            <select class="form-select" id="filter-status" name="status">
                <option value="">Tất cả</option>
                <?php foreach ($statusLabels as $value => $label): ?>
                    <option value="<?= product_escape($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= product_escape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php foreach (['from' => 'Từ ngày', 'to' => 'Đến ngày'] as $key => $label): ?>
        <div class="col-6 col-sm-4 col-lg-2">
            <label for="<?= $key ?>" class="form-label"><?= $label ?></label>
            <?php [$dateId, $dateName, $dateValue, $dateRequired] = [$key, $key, $filters[$key], false]; require dirname(__DIR__, 3) . '/includes/admin/date-field.php'; ?>
        </div>
        <?php endforeach; ?>
        <?php // Phase 44.5: an invisible label keeps the buttons level with the boxes (the search hint no longer pushes them down). ?>
        <div class="col-12 col-lg-2">
            <span class="form-label d-none d-lg-block invisible" aria-hidden="true">Lọc</span>
            <div class="d-flex gap-2 flex-wrap">
                <button class="btn admin-btn-primary" type="submit">Lọc</button>
                <a class="btn admin-btn-secondary" href="orders.php">Xóa bộ lọc</a>
            </div>
        </div>
    </form>
    <?php if (!$filterErrors && !$loadError): ?>
    <p><?= $total ?> đơn hàng — Trang <?= $page ?>/<?= $pages ?></p>
    <?php if (!$orders): ?>
        <div class="alert alert-info">Không tìm thấy đơn hàng phù hợp.</div>
    <?php else: ?>
    <div class="table-responsive"><table class="table table-bordered align-middle">
        <thead class="table-dark"><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th>Cập nhật</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $order): ?>
            <?php $allowed = $transitions[$order['status']] ?? []; ?>
            <tr>
                <td><?= htmlspecialchars(\MotoParts\App\Core\OrderCode::format((int) $order['id']), ENT_QUOTES, 'UTF-8') ?><br><a class="btn btn-sm admin-btn-secondary mt-1" href="order-detail.php?id=<?= (int) $order['id'] ?>">Xem chi tiết</a></td>
                <td><strong><?= product_escape($order['fullname']) ?></strong><div class="text-muted"><?= product_escape($order['phone']) ?></div></td>
                <td><?= product_escape(\MotoParts\App\Core\DateFormat::dateTime($order['created_at'])) ?></td>
                <td class="fw-bold"><?= \MotoParts\App\Core\Money::format($order['total']) ?></td>
                <td><?= product_escape($statusLabels[$order['status']] ?? 'Không xác định') ?></td>
                <td>
                    <?php if ($allowed): ?>
                    <form action="update-order.php" method="post" class="d-flex gap-2" onsubmit="return confirm('Xác nhận thay đổi trạng thái đơn hàng?');">
                        <input type="hidden" name="csrf_token" value="<?= product_escape($csrfToken) ?>">
                        <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                        <input type="hidden" name="return_to" value="list">
                        <?php foreach ($returnContext as $key => $value): ?>
                            <input type="hidden" name="list_context[<?= product_escape($key) ?>]" value="<?= product_escape($value) ?>">
                        <?php endforeach; ?>
                        <select name="status" class="form-select" aria-label="Trạng thái tiếp theo cho đơn <?= htmlspecialchars(\MotoParts\App\Core\OrderCode::format((int) $order['id']), ENT_QUOTES, 'UTF-8') ?>" required>
                            <option value="">Chọn trạng thái</option>
                            <?php foreach ($allowed as $next): ?>
                                <option value="<?= product_escape($next) ?>"><?= product_escape($statusLabels[$next]) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn admin-btn-primary" type="submit">Lưu</button>
                    </form>
                    <?php else: ?><span class="text-muted">Đã kết thúc</span><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
    <?php customer_pagination('orders.php', $filters, $page, $pages); ?>
    <?php endif; ?>
</div>
