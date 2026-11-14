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

    <div class="section-heading">
        <div>
        <p class="eyebrow">DANH MỤC SẢN PHẨM / MOTOPARTS</p>
        <h1 class="fw-bold">SẢN PHẨM PHỤ TÙNG XE GẮN MÁY</h1>
        <p class="text-muted">
            Các sản phẩm phụ tùng chất lượng dành cho xe gắn máy
        </p>
        </div>
    </div>

    <section id="vehicle-selector" class="card mb-4" aria-labelledby="vehicle-selector-title" data-endpoint="vehicle-options.php">
        <div class="card-body">
            <h2 id="vehicle-selector-title" class="h5">Tìm phụ tùng theo xe</h2>
            <p class="small text-muted">Chọn đủ hãng, dòng và đời xe rồi nhấn Tìm phụ tùng.</p>
            <div class="row g-3">
                <?php foreach (['brand'=>'Hãng xe', 'model'=>'Dòng xe', 'year'=>'Đời xe'] as $key=>$label): ?>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="vehicle-<?= $key ?>"><?= $label ?></label>
                    <select id="vehicle-<?= $key ?>" class="form-select" disabled><option value="">Chọn <?= mb_strtolower($label, 'UTF-8') ?></option></select>
                </div>
                <?php endforeach; ?>
            </div>
            <button id="vehicle-search" type="button" class="btn btn-danger mt-3" disabled>Tìm phụ tùng</button>
            <button id="vehicle-clear" type="button" class="btn btn-outline-dark mt-3">Xóa lựa chọn</button>
            <p id="vehicle-status" class="small mt-2 mb-0" role="status" aria-live="polite"></p>
            <noscript>Bật JavaScript để chọn hãng, dòng và đời xe.</noscript>
        </div>
    </section>
    <script src="../assets/js/vehicle-selector.js?v=<?= hash_file('sha256', dirname(__DIR__, 4) . '/assets/js/vehicle-selector.js') ?>" defer></script>
    <?php if (!empty($vehicleFilter)): ?>
    <div id="vehicle-active" class="alert alert-secondary d-flex flex-wrap align-items-center justify-content-between gap-2" role="status">
        <span>Đang lọc theo xe: <strong><?= htmlspecialchars($vehicleFilter['brand'] . ' / ' . $vehicleFilter['model'] . ' / ' . $vehicleFilter['year'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></span>
        <a id="vehicle-filter-clear" class="btn btn-sm btn-outline-dark" href="<?= htmlspecialchars($vehicleFilter['clear_url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Bỏ lọc xe</a>
    </div>
    <?php endif; ?>
    <?php
    $filtersExpanded = !empty($validationErrors);
    ?>
    <div id="catalog-results" class="catalog-result-heading" data-total="<?= (int)$total ?>" data-page="<?= (int)$page ?>" data-pages="<?= (int)$totalPages ?>">
        <h2 class="form-section-title mb-0">Kết quả sản phẩm</h2>
        <div class="catalog-result-tools">
        <div class="catalog-filter-anchor">
        <button class="catalog-filter-toggle btn d-inline-flex align-items-center gap-2"
                type="button" data-bs-toggle="collapse" data-bs-target="#catalog-filter-panel"
                aria-expanded="<?= $filtersExpanded ? 'true' : 'false' ?>" aria-controls="catalog-filter-panel">
            <i class="bi bi-sliders" aria-hidden="true"></i>
            <span>Bộ lọc</span>
            <i class="bi bi-chevron-down catalog-filter-arrow ms-auto" aria-hidden="true"></i>
        </button>
    <div id="catalog-filter-panel" class="catalog-filter-panel collapse<?= $filtersExpanded ? ' show' : '' ?>" role="region" aria-labelledby="catalog-filter-title">
    <form id="catalog-filters" class="catalog-filters card mb-0" method="get" action="products.php">
        <?php foreach (['vehicle_brand','vehicle_model','vehicle_year'] as $vehicleKey): ?>
        <input type="hidden" name="<?= $vehicleKey ?>" value="<?= htmlspecialchars($filters[$vehicleKey], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <?php endforeach; ?>
        <input type="hidden" name="q" value="<?= htmlspecialchars($filters['q'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <input type="hidden" name="category" value="<?= htmlspecialchars($filters['category'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <div class="card-body">
            <div class="catalog-filter-panel-heading d-flex align-items-center justify-content-between gap-3 mb-3">
                <h3 class="h5 mb-0" id="catalog-filter-title">Lọc sản phẩm</h3>
                <button type="button" class="btn-close" data-bs-toggle="collapse" data-bs-target="#catalog-filter-panel"
                        aria-controls="catalog-filter-panel" aria-expanded="<?= $filtersExpanded ? 'true' : 'false' ?>" aria-label="Đóng bộ lọc"></button>
            </div>
            <div class="row g-3">
                <div class="col-12">
                    <label for="catalog-sort" class="form-label">Sắp xếp</label>
                    <select id="catalog-sort" class="form-select" name="sort">
                        <?php foreach (['newest'=>'Mới nhất','price_asc'=>'Giá thấp đến cao','price_desc'=>'Giá cao đến thấp','name_asc'=>'Tên A–Z'] as $value=>$label): ?>
                        <option value="<?= $value ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <fieldset id="catalog-price-range" data-min="<?= htmlspecialchars((string) ($priceBounds['minimum'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-max="<?= htmlspecialchars((string) ($priceBounds['maximum'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <legend class="form-label fs-6">Khoảng giá</legend>
                        <input type="hidden" id="catalog-min" name="min_price" value="<?= htmlspecialchars($filters['min_price'], ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" id="catalog-max" name="max_price" value="<?= htmlspecialchars($filters['max_price'], ENT_QUOTES, 'UTF-8') ?>">
                        <div class="price-range-values">
                            <div class="price-range-value"><span>Từ</span><output id="price-low-label" for="price-low"></output></div>
                            <div class="price-range-value"><span>Đến</span><output id="price-high-label" for="price-high"></output></div>
                        </div>
                        <div class="price-range-track">
                            <label class="visually-hidden" for="price-low">Giá tối thiểu</label>
                            <input id="price-low" type="range" min="0" max="0" value="0" step="1" disabled>
                            <label class="visually-hidden" for="price-high">Giá tối đa</label>
                            <input id="price-high" type="range" min="0" max="0" value="0" step="1" disabled>
                        </div>
                        <p id="price-range-note" class="small text-muted mb-0">Kéo hai đầu để chọn giá. Dùng phím mũi tên khi chọn đầu kéo.</p>
                        <noscript><p class="small">Bật JavaScript để chỉnh khoảng giá; điều kiện giá trong URL vẫn được giữ.</p></noscript>
                    </fieldset>
                </div>
            </div>
            <div class="catalog-filter-actions mt-3">
                <button type="submit" class="btn btn-danger">Áp dụng</button>
                <a href="<?= htmlspecialchars($resetUrl ?? 'products.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="btn btn-outline-dark">Xóa bộ lọc</a>
            </div>
        </div>
    </form>
    <script src="../assets/js/catalog-price-range.js?v=<?= hash_file('sha256', dirname(__DIR__, 4) . '/assets/js/catalog-price-range.js') ?>" defer></script>
    </div>
        </div>
        <?php if (!$validationErrors): ?><p><?= (int)$total ?> sản phẩm · Trang <?= (int)$page ?>/<?= (int)$totalPages ?></p><?php endif; ?>
        </div>
    </div>
    <?php if ($validationErrors): ?>
        <div class="alert alert-danger" role="alert"><strong>Vui lòng kiểm tra bộ lọc:</strong><ul class="mb-0">
        <?php foreach ($validationErrors as $message): ?><li><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>
    <div class="row">

        <?php if ($products): ?>

            <?php foreach ($products as $product): ?>

                <div class="col-xl-3 col-lg-4 col-sm-6 mb-4">

                    <div class="card product-card h-100 shadow-sm">

                        <div class="product-card-image">
                        <img
                            src="<?php echo htmlspecialchars($product['image_url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                            class="card-img-top" loading="lazy"
                            alt="<?php echo htmlspecialchars((string) ($product['name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                            >
                        <div class="product-card-favorite">
                            <?php $favoriteIconOnly = true; require dirname(__DIR__, 3).'/includes/storefront/favorite-button.php'; unset($favoriteIconOnly); ?>
                        </div>
                        </div>

                        <div class="card-body d-flex flex-column">

                            <small class="text-muted">
                                <?php echo htmlspecialchars((string) ($product['category_name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
                            </small>

                            <h3 class="card-title mt-2">
                                <?php echo htmlspecialchars((string) ($product['name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
                            </h3>
                            <?php if ((int)$product['stock'] <= 0): ?><p><span class="badge bg-secondary">Hết hàng</span></p><?php endif; ?>

                            <p class="text-danger fw-bold fs-5">
                                <?php
                                echo number_format(
                                    $product['price'],
                                    0,
                                    ',',
                                    '.'
                                );
                                ?> ₫
                            </p>

                            <p>
                                Thương hiệu:
                                <strong>
                                    <?php echo htmlspecialchars((string) ($product['brand'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
                                </strong>
                            </p>

                            <a
                                href="product-detail.php?id=<?php echo (int) $product['id']; ?>"
                                class="btn btn-dark mt-auto">

                                Xem chi tiết

                            </a>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php elseif (!$validationErrors): ?>

            <div class="col-12"><div class="empty-state">
                <i class="bi bi-box-seam" aria-hidden="true"></i>

                <h2>Chưa có sản phẩm nào!</h2>
                <p class="text-muted">Không tìm thấy sản phẩm phù hợp. Hãy thử thay đổi bộ lọc.</p>
                <a href="products.php" class="btn btn-outline-dark">Xem tất cả sản phẩm</a>

            </div></div>

        <?php endif; ?>

    </div>
    <?php if ($pagination): ?>
    <nav aria-label="Phân trang sản phẩm" class="catalog-pagination">
        <ul class="pagination flex-wrap gap-1">
            <?php foreach ($pagination as $link): ?>
            <li class="page-item <?= $link['current'] ? 'active' : '' ?>">
                <?php if ($link['current']): ?><span class="page-link" aria-current="page"><?= htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php elseif ($link['url'] === null): ?><span class="page-link">…</span>
                <?php else: ?><a class="page-link" href="<?= htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') ?></a><?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <?php endif; ?>
</div>
<?php endif; ?>
