<?php if (!defined('MOTOPARTS_MVC_ENTRY')) {http_response_code(403);exit;} ?>
<div class="py-3">
<nav class="nav nav-pills gap-2 mb-3" aria-label="Quản lý xe">
<?php foreach($labels as $key=>$label): ?><a class="nav-link <?= $kind===$key?'active':'' ?>" href="vehicles.php?type=<?= $key ?>"><?= $label ?></a><?php endforeach; ?>
</nav>
<?php if($message): ?><div class="alert alert-<?= $message['type']==='success'?'success':'danger' ?>" role="<?= $message['type']==='success'?'status':'alert' ?>"><?= product_escape($message['message']) ?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-danger" role="alert"><?= product_escape($error) ?></div><?php else: ?>
<form method="get" action="vehicles.php" class="row g-2 mb-3">
<input type="hidden" name="type" value="<?= $kind ?>">
<div class="col-md-5"><label for="vehicle-q" class="form-label">Tìm <?= $labels[$kind] ?></label><input class="form-control" id="vehicle-q" name="q" maxlength="100" value="<?= product_escape($q) ?>"></div>
<?php if($kind!=='brands'): ?><div class="col-md-4"><label for="vehicle-parent-filter" class="form-label">Hãng xe</label><select class="form-select" id="vehicle-parent-filter" name="parent"><option value="">Tất cả</option><?php foreach($options as $option): ?><option value="<?= (int)$option['id'] ?>" <?= $parent===(int)$option['id']?'selected':'' ?>><?= product_escape($option['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<div class="col-md-3 d-flex align-items-end"><button class="btn admin-btn-primary">Tìm kiếm</button></div>
</form>
<div class="card mb-3"><div class="card-body">
<h2 class="h5"><?= $data['id']?'Sửa':'Thêm' ?> <?= $labels[$kind] ?></h2>
<form method="post" action="save-vehicle.php" class="row g-3">
<input type="hidden" name="csrf_token" value="<?= product_escape($csrfToken) ?>"><input type="hidden" name="type" value="<?= $kind ?>"><input type="hidden" name="id" value="<?= product_escape($data['id']) ?>"><input type="hidden" name="operation" value="save"><?= admin_return_inputs($returnState) ?>
<?php if($kind!=='brands'): ?><div class="col-md-5"><label for="vehicle-parent" class="form-label">Hãng xe</label><select class="form-select" id="vehicle-parent" name="parent" required><option value="">Chọn</option><?php foreach($options as $option): ?><option value="<?= (int)$option['id'] ?>" <?= (string)$data['parent']===(string)$option['id']?'selected':'' ?>><?= product_escape($option['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<div class="col-md-5"><label for="vehicle-value" class="form-label">Tên</label><input class="form-control" id="vehicle-value" name="value" value="<?= product_escape($data['value']) ?>" required maxlength="100"></div>
<div class="col-md-2 d-flex align-items-end gap-2"><button class="btn admin-btn-primary">Lưu</button><a class="btn admin-btn-primary" href="<?= product_escape('vehicles.php?'.http_build_query(['type'=>$kind]+$returnState)) ?>">Thêm mới</a></div>
</form></div></div>
<p><?= (int)$listing['total'] ?> bản ghi</p>
<div class="table-responsive"><table class="table table-bordered align-middle"><thead><tr><th>Mã</th><th><?= $labels[$kind] ?></th><?php if($kind!=='brands'): ?><th>Thuộc</th><?php endif; ?><th>Thao tác</th></tr></thead><tbody>
<?php // Phase 59: brands and models both have is_hidden; parentHidden marks a model whose brand is hidden. ?>
<?php foreach($listing['rows'] as $row): $hidden=(int)($row['is_hidden']??0)===1; $parentHidden=$kind==='models'&&(int)($row['parent_hidden']??0)===1; ?><tr<?= $hidden?' class="vehicle-hidden"':'' ?>><td><?= htmlspecialchars($kind==='brands' ? \MotoParts\App\Core\RecordCode::brand((int)$row['id']) : \MotoParts\App\Core\RecordCode::model((int)$row['id']), ENT_QUOTES, 'UTF-8') ?></td><td><?php if($hidden): ?><span class="text-body-secondary"><?= product_escape($row['name']) ?></span> <span class="badge text-bg-secondary">Đang ẩn</span><?php else: ?><?= product_escape($row['name']) ?><?php endif; ?></td><?php if($kind!=='brands'): ?><td><?= product_escape($row['parent_name']) ?><?php if($parentHidden): ?> <span class="badge text-bg-secondary">Hãng đang ẩn</span><?php endif; ?></td><?php endif; ?><td><div class="d-flex flex-wrap gap-2">
<?php // Phase 54: edit link and hide/show keep the list state (q, parent, page). ?>
<a class="btn btn-sm admin-btn-secondary" href="<?= product_escape('vehicles.php?'.http_build_query(['type'=>$kind]+$returnState+['id'=>(int)$row['id']])) ?>">Sửa</a>
<?php // Phase 59: brands and models are hidden from the storefront, never deleted (no "Xóa" button). ?>
<form method="post" action="save-vehicle.php"><input type="hidden" name="csrf_token" value="<?= product_escape($csrfToken) ?>"><input type="hidden" name="type" value="<?= $kind ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><?= admin_return_inputs($returnState) ?><button class="btn btn-sm admin-btn-secondary" name="operation" value="<?= $hidden?'show':'hide' ?>"><?= $hidden?'Hiện':'Ẩn' ?></button></form>
</div></td></tr><?php endforeach; ?>
<?php if(!$listing['rows']): ?><tr><td colspan="4">Không tìm thấy dữ liệu.</td></tr><?php endif; ?>
</tbody></table></div>
<?php $path = 'vehicles.php'; $query = ['type' => $kind, 'q' => $q, 'parent' => $parent]; $page = (int) $listing['page']; $pages = (int) $listing['pages']; $paginationLabel = 'Phân trang xe'; require dirname(__DIR__, 3) . '/includes/admin/pagination.php'; ?>
<?php endif; ?></div>
