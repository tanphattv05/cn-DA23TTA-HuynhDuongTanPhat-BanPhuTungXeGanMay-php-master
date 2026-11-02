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
            <p class="text-muted">Nhóm theo ngày đặt hàng của các đơn hiện có trạng thái completed; không phải ngày hoàn thành. Doanh thu lấy từ tổng tiền đã lưu của đơn.</p>
            <form method="get" action="index.php" class="row g-3 mb-3">
                <?php foreach (['from'=>'Từ ngày', 'to'=>'Đến ngày'] as $key=>$label): ?>
                <div class="col-sm-6 col-lg-3"><label class="form-label" for="revenue-<?= $key ?>"><?= $label ?></label><input class="form-control" type="date" id="revenue-<?= $key ?>" name="<?= $key ?>" value="<?= product_escape($reportFilters[$key]) ?>" required></div>
                <?php endforeach; ?>
                <div class="col-sm-6 col-lg-3"><label class="form-label" for="revenue-period">Nhóm theo</label><select class="form-select" name="period" id="revenue-period">
                    <?php foreach (['day'=>'Ngày','month'=>'Tháng','year'=>'Năm'] as $key=>$label): ?><option value="<?= $key ?>" <?= $reportFilters['period'] === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
                </select></div>
                <div class="col-sm-6 col-lg-3 d-flex align-items-end"><button class="btn btn-primary">Xem báo cáo</button></div>
            </form>
            <?php if ($reportError): ?><div class="alert alert-danger" role="alert"><?= product_escape($reportError) ?></div>
            <?php else: ?>
            <p><strong><?= (int)$report['totals']['order_count'] ?></strong> đơn completed · Tổng doanh thu: <strong><?= number_format((float)$report['totals']['revenue'], 0, ',', '.') ?> đ</strong></p>
            <?php if (!$report['rows']): ?><p class="mb-0">Không có đơn completed trong khoảng ngày đã chọn.</p>
            <?php else: ?>
            <?php $peak = max(array_map('floatval', array_column($report['rows'], 'revenue'))); ?>
            <div class="table-responsive" style="max-height:420px;overflow-y:auto"><table class="table align-middle">
                <thead><tr><th>Kỳ (ngày đặt)</th><th>Số đơn completed</th><th>Doanh thu</th><th>Biểu đồ tương đối</th></tr></thead>
                <tbody><?php foreach ($report['rows'] as $row): ?>
                    <tr><td><?= product_escape($row['period']) ?></td><td><?= (int)$row['order_count'] ?></td><td class="text-nowrap"><?= number_format((float)$row['revenue'], 0, ',', '.') ?> đ</td>
                    <td><progress style="width:100%;min-width:100px" max="100" value="<?= $peak > 0 ? (int)round((float)$row['revenue'] / $peak * 100) : 0 ?>" aria-label="<?= product_escape('Doanh thu kỳ '.$row['period']) ?>"></progress></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
            <?php endif; endif; ?>
        </div>
    </section>

    <section class="card mb-4" aria-labelledby="best-selling-title">
        <div class="card-header"><h2 class="h5 mb-0" id="best-selling-title">Top 10 sản phẩm bán chạy</h2></div>
        <div class="card-body">
            <p class="text-muted">Trong khoảng ngày đã chọn ở trên, theo ngày đặt của đơn completed. Doanh thu dùng giá lịch sử của chi tiết đơn. Nhóm ngày/tháng/năm chỉ thay đổi bảng doanh thu; Top 10 tổng hợp cả khoảng ngày.</p>
            <?php if ($reportError): ?><p class="text-muted">Vui lòng kiểm tra bộ lọc hoặc báo cáo doanh thu phía trên.</p>
            <?php elseif ($bestSellingError): ?><div class="alert alert-danger" role="alert"><?= product_escape($bestSellingError) ?></div>
            <?php elseif (!$bestSelling): ?><p class="mb-0">Chưa có sản phẩm bán chạy trong khoảng ngày đã chọn.</p>
            <?php else: ?>
            <div class="table-responsive"><table class="table align-middle">
                <thead><tr><th>Hạng</th><th>Tên sản phẩm</th><th>Đã bán</th><th>Doanh thu</th></tr></thead>
                <tbody><?php foreach ($bestSelling as $rank=>$product): ?>
                <tr><td><?= $rank + 1 ?></td><td><?= product_escape($product['name'] ?? ('Sản phẩm #'.(int)$product['product_id'])) ?></td>
                    <td><?= (int)$product['sold'] ?></td><td class="text-nowrap"><?= number_format((float)$product['revenue'], 0, ',', '.') ?> đ</td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
            <?php endif; ?>
        </div>
    </section>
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
                        <?= number_format(
                            (float) $stats['revenue'],
                            0,
                            ',',
                            '.'
                        ) ?> đ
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
    <div class="card shadow-sm mb-4">
        <div class="card-header"><strong>Sản phẩm cần nhập thêm (tối đa 10)</strong></div>
        <div class="card-body">
            <?php if (!$restockProducts): ?><p class="mb-0">Không có sản phẩm hết hàng hoặc sắp hết.</p>
            <?php else: ?>
            <div class="table-responsive"><table class="table align-middle">
                <thead><tr><th>Sản phẩm</th><th>Tồn kho</th><th>Thao tác</th></tr></thead>
                <tbody><?php foreach ($restockProducts as $product): ?>
                    <tr><td><?= product_escape($product['name']) ?></td><td><?= (int) $product['stock'] ?></td>
                    <td><a class="btn btn-sm btn-outline-primary" href="product-form.php?id=<?= (int) $product['id'] ?>">Sửa sản phẩm</a></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
            <?php endif; ?>
        </div>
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
                                    <td>#<?= (int) $order['id'] ?><br><a class="btn btn-sm btn-outline-primary mt-1" href="order-detail.php?id=<?= (int) $order['id'] ?>">Xem chi tiết</a></td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $order['fullname'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= date(
                                            'd/m/Y H:i',
                                            strtotime($order['created_at'])
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= number_format(
                                            (float) $order['total'],
                                            0,
                                            ',',
                                            '.'
                                        ) ?> đ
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
