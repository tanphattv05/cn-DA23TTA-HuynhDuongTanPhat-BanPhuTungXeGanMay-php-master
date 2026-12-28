<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) {
    http_response_code(403);
    exit;
}
?>
<div class="py-3">
    <?php if ($success): ?><div class="alert alert-success" role="status"><?= product_escape($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= product_escape($error) ?></div><?php endif; ?>
    <?php // Phase 54: add / edit links carry the list state (q, page) so saving returns here. ?>
    <a class="btn admin-btn-primary mb-3" href="<?= product_escape(admin_form_url('category-form.php', null, $returnState)) ?>">Thêm danh mục</a>
    <form method="get" class="row g-2 mb-3">
        <div class="col-md-8">
            <label for="q" class="form-label">Tên danh mục</label>
            <input class="form-control" id="q" name="q" maxlength="100" value="<?= product_escape($q) ?>">
        </div>
        <div class="col-md-4 d-flex align-items-end gap-2">
            <button class="btn admin-btn-primary" type="submit">Tìm kiếm</button>
            <a class="btn admin-btn-secondary" href="categories.php">Bỏ tìm kiếm</a>
        </div>
    </form>
    <p><?= $total ?> danh mục — Trang <?= $page ?>/<?= $pages ?></p>
    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead><tr><th>Mã</th><th>Tên</th><th>Mô tả</th><th>Số sản phẩm</th><th>Thao tác</th></tr></thead>
            <tbody>
            <?php // Phase 59: a hidden category (and all its products) is not shown in the shop; Admin never deletes. ?>
            <?php foreach ($rows as $category): $hidden = (int) ($category['is_hidden'] ?? 0) === 1; ?>
                <tr<?= $hidden ? ' class="category-hidden"' : '' ?>>
                    <td><?= htmlspecialchars(\MotoParts\App\Core\RecordCode::category((int) $category['id']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?php if ($hidden): ?><span class="text-body-secondary"><?= product_escape($category['name']) ?></span> <span class="badge text-bg-secondary">Đang ẩn</span><?php else: ?><?= product_escape($category['name']) ?><?php endif; ?></td>
                    <td><?= product_escape(mb_strimwidth($category['description'] ?? '', 0, 120, '…', 'UTF-8')) ?></td>
                    <td><?= (int) $category['product_count'] ?></td>
                    <td><div class="d-flex flex-wrap gap-2"><a class="btn btn-sm admin-btn-secondary" href="<?= product_escape(admin_form_url('category-form.php', (int) $category['id'], $returnState)) ?>">Sửa</a>
                        <form method="post" action="hide-category.php"><input type="hidden" name="csrf_token" value="<?= product_escape($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $category['id'] ?>"><?= admin_return_inputs($returnState) ?><button class="btn btn-sm admin-btn-secondary" name="operation" value="<?= $hidden ? 'show' : 'hide' ?>"><?= $hidden ? 'Hiện' : 'Ẩn' ?></button></form></div></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows && !$error): ?><tr><td colspan="5">Không tìm thấy danh mục.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
    <?php $path = 'categories.php'; $query = ['q' => $q]; $paginationLabel = 'Phân trang danh mục'; require dirname(__DIR__, 3) . '/includes/admin/pagination.php'; ?>
    <?php endif; ?>
</div>
