<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) {
    http_response_code(403);
    exit;
}
?>
<?php if ($error): ?>
    <div class="alert alert-danger my-3" role="alert"><?= product_escape($error) ?></div>
<?php else: ?>
<div class="py-3">
    <section class="card mb-4" aria-labelledby="revenue-title">
        <div class="card-header"><h2 class="h5 mb-0" id="revenue-title">Doanh thu theo kỳ</h2></div>
        <div class="card-body">
            <p class="text-muted">Nhóm theo ngày đặt hàng của các đơn hiện có trạng thái Đã hoàn thành; không phải ngày hoàn thành. Doanh thu lấy từ tổng tiền đã lưu của đơn.</p>
            <form method="get" action="index.php" class="row g-3 mb-3">
                <?php foreach (['from'=>'Từ ngày', 'to'=>'Đến ngày'] as $key=>$label): ?>
                <div class="col-sm-6 col-lg-3"><label class="form-label" for="revenue-<?= $key ?>"><?= $label ?></label><?php [$dateId, $dateName, $dateValue, $dateRequired] = ['revenue-' . $key, $key, \MotoParts\App\Core\DateFormat::input($reportFilters[$key]), true]; require dirname(__DIR__, 3) . '/includes/admin/date-field.php'; ?></div>
                <?php endforeach; ?>
                <div class="col-sm-6 col-lg-3"><label class="form-label" for="revenue-period">Nhóm theo</label><select class="form-select" name="period" id="revenue-period">
                    <?php foreach (['day'=>'Ngày','month'=>'Tháng','year'=>'Năm'] as $key=>$label): ?><option value="<?= $key ?>" <?= $reportFilters['period'] === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
                </select></div>
                <div class="col-sm-6 col-lg-3 d-flex align-items-end"><button class="btn admin-btn-primary">Xem báo cáo</button></div>
            </form>
            <?php if ($reportError): ?><div class="alert alert-danger" role="alert"><?= product_escape($reportError) ?></div>
            <?php else: ?>
            <p><strong><?= (int)$report['totals']['order_count'] ?></strong> đơn đã hoàn thành · Tổng doanh thu: <strong><?= \MotoParts\App\Core\Money::format($report['totals']['revenue']) ?></strong></p>
            <?php if (!$report['rows']): ?><p class="mb-0 dashboard-chart-empty">Chưa có dữ liệu trong khoảng thời gian này.</p>
            <?php else: ?>
            <?php // Phase 48: chart first; the table below has the exact numbers (and serves screen readers). ?>
            <div class="dashboard-chart" style="position:relative;height:320px"><canvas id="chart-revenue" role="img" aria-label="Biểu đồ cột doanh thu theo kỳ. Số liệu chính xác ở bảng bên dưới.">Trình duyệt không hiển thị được biểu đồ; xem bảng số liệu bên dưới.</canvas></div>
            <script type="application/json" id="chart-data-revenue"><?= json_encode($charts['revenue'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
            <details class="mt-3"><summary>Xem bảng số liệu</summary>
            <div class="table-responsive mt-2" style="max-height:420px;overflow-y:auto"><table class="table align-middle">
                <thead><tr><th>Kỳ (ngày đặt)</th><th>Số đơn đã hoàn thành</th><th>Doanh thu</th></tr></thead>
                <tbody><?php foreach ($report['rows'] as $row): ?>
                    <tr><td><?= product_escape(\MotoParts\App\Core\DateFormat::period($reportFilters['period'], $row['period'])) ?></td><td><?= (int)$row['order_count'] ?></td><td class="text-nowrap"><?= \MotoParts\App\Core\Money::format($row['revenue']) ?></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
            </details>
            <?php endif; endif; ?>
        </div>
    </section>

    <div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
    <section class="card h-100" aria-labelledby="best-selling-title">
        <div class="card-header"><h2 class="h5 mb-0" id="best-selling-title">10 sản phẩm bán chạy nhất</h2></div>
        <div class="card-body">
            <p class="text-muted">Trong khoảng ngày đã chọn ở trên, theo ngày đặt của đơn đã hoàn thành. Doanh thu dùng giá lịch sử của chi tiết đơn. Nhóm ngày/tháng/năm chỉ thay đổi biểu đồ doanh thu; danh sách 10 sản phẩm bán chạy nhất tổng hợp cả khoảng ngày.</p>
            <?php if ($reportError): ?><p class="text-muted">Vui lòng kiểm tra bộ lọc hoặc báo cáo doanh thu phía trên.</p>
            <?php elseif ($bestSellingError): ?><div class="alert alert-danger" role="alert"><?= product_escape($bestSellingError) ?></div>
            <?php elseif (!$bestSelling): ?><p class="mb-0 dashboard-chart-empty">Chưa có dữ liệu trong khoảng thời gian này.</p>
            <?php else: ?>
            <div class="dashboard-chart" style="position:relative;height:<?= 80 + 32 * count($bestSelling) ?>px"><canvas id="chart-best-selling" role="img" aria-label="Biểu đồ thanh ngang 10 sản phẩm bán chạy nhất theo số lượng đã bán. Số liệu chính xác ở bảng bên dưới.">Trình duyệt không hiển thị được biểu đồ; xem bảng số liệu bên dưới.</canvas></div>
            <script type="application/json" id="chart-data-best-selling"><?= json_encode($charts['best'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
            <details class="mt-3"><summary>Xem bảng số liệu</summary>
            <div class="table-responsive mt-2"><table class="table align-middle">
                <thead><tr><th>Hạng</th><th>Tên sản phẩm</th><th>Đã bán</th><th>Doanh thu</th></tr></thead>
                <tbody><?php foreach ($bestSelling as $rank=>$product): ?>
                <tr><td><?= $rank + 1 ?></td><td><?= product_escape($product['name'] ?? ('Sản phẩm ' . \MotoParts\App\Core\RecordCode::product((int)$product['product_id']))) ?></td>
                    <td><?= (int)$product['sold'] ?></td><td class="text-nowrap"><?= \MotoParts\App\Core\Money::format($product['revenue']) ?></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
            </details>
            <?php endif; ?>
        </div>
    </section>
    </div>
    <div class="col-12 col-lg-6">
    <section class="card h-100" aria-labelledby="status-chart-title">
        <div class="card-header"><h2 class="h5 mb-0" id="status-chart-title">Đơn hàng theo trạng thái</h2></div>
        <div class="card-body">
            <p class="text-muted">Mọi đơn đặt trong khoảng ngày đã chọn ở trên (theo ngày đặt), đếm theo trạng thái hiện tại.</p>
            <?php if ($reportError): ?><p class="text-muted">Vui lòng kiểm tra bộ lọc hoặc báo cáo doanh thu phía trên.</p>
            <?php elseif ($statusCountsError): ?><div class="alert alert-danger" role="alert"><?= product_escape($statusCountsError) ?></div>
            <?php elseif ($charts['status']['total'] === 0): ?><p class="mb-0 dashboard-chart-empty">Chưa có dữ liệu trong khoảng thời gian này.</p>
            <?php else: ?>
            <div class="dashboard-chart" style="position:relative;height:320px"><canvas id="chart-status" role="img" aria-label="Biểu đồ tròn số đơn hàng theo trạng thái. Số liệu chính xác ở bảng bên dưới.">Trình duyệt không hiển thị được biểu đồ; xem bảng số liệu bên dưới.</canvas></div>
            <script type="application/json" id="chart-data-status"><?= json_encode($charts['status'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
            <details class="mt-3"><summary>Xem bảng số liệu</summary>
            <div class="table-responsive mt-2"><table class="table align-middle">
                <thead><tr><th>Trạng thái</th><th>Số đơn</th></tr></thead>
                <tbody><?php foreach ($statusCounts as $statusKey=>$statusCount): ?>
                <tr><td><span class="badge <?= product_escape($statusClasses[$statusKey] ?? 'bg-secondary') ?>"><?= product_escape($statusLabels[$statusKey] ?? $statusKey) ?></span></td><td><?= (int)$statusCount ?></td></tr>
                <?php endforeach; ?></tbody>
                <tfoot><tr><th>Tổng</th><th><?= (int)$charts['status']['total'] ?></th></tr></tfoot>
            </table></div>
            </details>
            <?php endif; ?>
        </div>
    </section>
    </div>
    </div>
    <?php // Phase 48: chart scripts for this page only (local files, no CDN); they read the JSON blocks above. ?>
    <?php foreach (['js/money.js', 'vendor/chartjs/chart.umd.min.js', 'js/admin-dashboard-charts.js'] as $chartScript): ?>
    <script src="<?= $baseUrl ?>/assets/<?= $chartScript ?>?v=<?= hash_file('sha256', dirname(__DIR__, 4) . '/assets/' . $chartScript) ?>" defer></script>
    <?php endforeach; ?>
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted">Sản phẩm</p>
                    <h2><?= (int) $stats['product_count'] ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted">Danh mục</p>
                    <h2><?= (int) $stats['category_count'] ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted">Khách hàng</p>
                    <h2><?= (int) $stats['customer_count'] ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted">Tổng đơn hàng</p>
                    <h2><?= (int) $stats['order_count'] ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted">Đơn chờ xác nhận</p>
                    <h2 class="text-warning">
                        <?= (int) $stats['pending_count'] ?>
                    </h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <p class="text-muted">
                        Doanh thu đơn đã hoàn thành
                    </p>
                    <h2 class="text-success">
                        <?= \MotoParts\App\Core\Money::format($stats['revenue']) ?>
                    </h2>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6"><div class="card h-100"><div class="card-body">
            <p>Sản phẩm hết hàng</p><h2 class="text-danger"><?= (int) $stats['out_of_stock_count'] ?></h2>
        </div></div></div>
        <div class="col-sm-6"><div class="card h-100"><div class="card-body">
            <p>Sản phẩm sắp hết (1–<?= \MotoParts\App\Models\Product::LOW_STOCK_LIMIT ?>)</p><h2 class="text-warning"><?= (int) $stats['low_stock_count'] ?></h2>
        </div></div></div>
    </div>
    <div class="card shadow-sm">
        <div class="card-header">
            <strong>10 đơn hàng gần nhất</strong>
        </div>

        <div class="card-body">
            <?php if (!$latestOrders): ?>
                <p class="mb-0">Chưa có đơn hàng.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Mã đơn</th>
                                <th>Người nhận</th>
                                <th>Ngày đặt</th>
                                <th>Tổng tiền</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($latestOrders as $order): ?>
                                <?php
                                $status = $order['status'];
                                $label = $statusLabels[$status] ?? $status;
                                $class = $statusClasses[$status]
                                    ?? 'bg-secondary';
                                ?>

                                <tr>
                                    <td><?= htmlspecialchars(\MotoParts\App\Core\OrderCode::format((int) $order['id']), ENT_QUOTES, 'UTF-8') ?><br><a class="btn btn-sm admin-btn-secondary mt-1" href="order-detail.php?id=<?= (int) $order['id'] ?>">Xem chi tiết</a></td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $order['fullname'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= \MotoParts\App\Core\DateFormat::dateTime($order['created_at']) ?>
                                    </td>

                                    <td>
                                        <?= \MotoParts\App\Core\Money::format($order['total']) ?>
                                    </td>

                                    <td>
                                        <span class="badge <?= product_escape($class) ?>">
                                            <?= htmlspecialchars(
                                                $label,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>
