<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) {
    http_response_code(403);
    exit;
}
?>
<div class="py-3">
<?php if ($success): ?><div class="alert alert-success"><?= product_escape($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= product_escape($error) ?></div><?php endif; ?>
<?php // Phase 54: add / edit links carry the list state (q, category, page) so saving returns here. ?>
<a class="btn admin-btn-primary mb-3" href="<?= product_escape(admin_form_url('product-form.php', null, $returnState)) ?>">Thêm sản phẩm</a>
<form method="get" class="row g-2 mb-3">
<div class="col-md-5"><label for="q" class="form-label">Mã sản phẩm (VD: SP000012), tên hoặc thương hiệu</label>
<input class="form-control" id="q" name="q" maxlength="255" value="<?= product_escape($q) ?>"></div>
<div class="col-md-4"><label for="category" class="form-label">Danh mục</label>
<select class="form-select" id="category" name="category"><option value="">Tất cả danh mục</option>
<?php foreach ($categories as $category): ?>
<option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= product_escape($category['name']) ?></option>
<?php endforeach; ?>
</select></div>
<div class="col-md-3 d-flex align-items-end gap-2"><button class="btn admin-btn-primary">Tìm kiếm</button><a class="btn admin-btn-secondary" href="products.php">Bỏ lọc</a></div>
</form>
<p><?= $total ?> sản phẩm — Trang <?= $page ?>/<?= $pages ?></p>
<div class="table-responsive"><table class="table table-bordered align-middle">
<thead><tr><th>Mã</th><th>Ảnh</th><th>Tên</th><th>Danh mục</th><th>Thương hiệu</th><th>Giá</th><th>Tồn kho</th><th>Thao tác</th></tr></thead>
<tbody>
<?php foreach ($rows as $product): $hidden = (int) ($product['is_hidden'] ?? 0) === 1; $categoryHidden = (int) ($product['category_hidden'] ?? 0) === 1; ?>
<?php // Phase 59: hidden products are dimmed with "Đang ẩn"; a hidden category is marked too (the shop hides both). ?>
<tr<?= $hidden ? ' class="product-hidden"' : '' ?>>
<td><?= product_escape(\MotoParts\App\Core\RecordCode::product((int) $product['id'])) ?></td>
<td><?php if ($product['image']): ?><img src="<?= product_escape(product_image_url($product['image'])) ?>" alt="<?= product_escape($product['name']) ?>" width="72" height="72" style="object-fit:contain" loading="lazy"><?php else: ?>Chưa có ảnh<?php endif; ?></td>
<td><?php if ($hidden): ?><span class="text-body-secondary"><?= product_escape($product['name']) ?></span> <span class="badge text-bg-secondary">Đang ẩn</span><?php else: ?><?= product_escape($product['name']) ?><?php endif; ?></td><td><?= product_escape($product['category_name'] ?? 'Chưa có danh mục') ?><?php if ($categoryHidden): ?> <span class="badge text-bg-secondary">Danh mục đang ẩn</span><?php endif; ?></td>
<td><?= product_escape($product['brand']) ?></td><td><?= \MotoParts\App\Core\Money::format($product['price']) ?></td>
<?php [$stockLabel, $stockClass] = \MotoParts\App\Models\Product::stockBadge($product['stock']); ?>
<td><?= (int) $product['stock'] ?> <span class="badge <?= product_escape($stockClass) ?>"><?= product_escape($stockLabel) ?></span></td><td><div class="d-flex flex-wrap gap-2"><a class="btn btn-sm admin-btn-secondary" href="<?= product_escape(admin_form_url('product-form.php', (int) $product['id'], $returnState)) ?>">Sửa</a>
<form method="post" action="hide-product.php"><input type="hidden" name="csrf_token" value="<?= product_escape($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $product['id'] ?>"><?= admin_return_inputs($returnState) ?><button class="btn btn-sm admin-btn-secondary" name="operation" value="<?= $hidden ? 'show' : 'hide' ?>"><?= $hidden ? 'Hiện' : 'Ẩn' ?></button></form></div></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows && !$error): ?><tr><td colspan="8">Không tìm thấy sản phẩm.</td></tr><?php endif; ?>
</tbody></table></div>
<?php if ($pages > 1): ?>
<?php $path = 'products.php'; $query = ['q' => $q, 'category' => $categoryId ?: '']; $paginationLabel = 'Phân trang sản phẩm'; require dirname(__DIR__, 3) . '/includes/admin/pagination.php'; ?>
<?php endif; ?>
</div>
