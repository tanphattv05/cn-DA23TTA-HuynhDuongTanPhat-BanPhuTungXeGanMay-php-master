<?php if (!defined('MOTOPARTS_MVC_ENTRY')) {http_response_code(403);exit;} ?>
<div class="py-3">
<nav class="nav nav-pills gap-2 mb-3" aria-label="Quản lý xe">
<?php foreach($labels as $key=>$label): ?><a class="nav-link <?= $kind===$key?'active':'' ?>" href="vehicles.php?type=<?= $key ?>"><?= $label ?></a><?php endforeach; ?>
</nav>
<?php if($message): ?><div class="alert alert-info" role="alert"><?= product_escape($message) ?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-danger" role="alert"><?= product_escape($error) ?></div><?php else: ?>
<form method="get" action="vehicles.php" class="row g-2 mb-3">
<input type="hidden" name="type" value="<?= $kind ?>">
<div class="col-md-5"><label for="vehicle-q" class="form-label">Tìm <?= $labels[$kind] ?></label><input class="form-control" id="vehicle-q" name="q" maxlength="100" value="<?= product_escape($q) ?>"></div>
<?php if($kind!=='brands'): ?><div class="col-md-4"><label for="vehicle-parent-filter" class="form-label"><?= $kind==='models'?'Hãng xe':'Dòng xe' ?></label><select class="form-select" id="vehicle-parent-filter" name="parent"><option value="">Tất cả</option><?php foreach($options as $option): ?><option value="<?= (int)$option['id'] ?>" <?= $parent===(int)$option['id']?'selected':'' ?>><?= product_escape($option['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<div class="col-md-3 d-flex align-items-end"><button class="btn btn-dark">Tìm kiếm</button></div>
</form>
<div class="card mb-3"><div class="card-body">
<h2 class="h5"><?= $data['id']?'Sửa':'Thêm' ?> <?= $labels[$kind] ?></h2>
<form method="post" action="save-vehicle.php" class="row g-3">
<input type="hidden" name="csrf_token" value="<?= product_escape($csrfToken) ?>"><input type="hidden" name="type" value="<?= $kind ?>"><input type="hidden" name="id" value="<?= product_escape($data['id']) ?>"><input type="hidden" name="operation" value="save">
<?php if($kind!=='brands'): ?><div class="col-md-5"><label for="vehicle-parent" class="form-label"><?= $kind==='models'?'Hãng xe':'Dòng xe' ?></label><select class="form-select" id="vehicle-parent" name="parent" required><option value="">Chọn</option><?php foreach($options as $option): ?><option value="<?= (int)$option['id'] ?>" <?= (string)$data['parent']===(string)$option['id']?'selected':'' ?>><?= product_escape($option['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<div class="col-md-5"><label for="vehicle-value" class="form-label"><?= $kind==='years'?'Năm sản xuất':'Tên' ?></label><input class="form-control" id="vehicle-value" name="value" value="<?= product_escape($data['value']) ?>" required <?= $kind==='years'?'type="number" min="1900" max="'.$maxYear.'" step="1"':'maxlength="100"' ?>></div>
<div class="col-md-2 d-flex align-items-end gap-2"><button class="btn btn-primary">Lưu</button><a class="btn btn-outline-secondary" href="vehicles.php?type=<?= $kind ?>">Thêm mới</a></div>
</form></div></div>
<p><?= (int)$listing['total'] ?> bản ghi</p>
<div class="table-responsive"><table class="table table-bordered align-middle"><thead><tr><th>Mã</th><th><?= $labels[$kind] ?></th><?php if($kind!=='brands'): ?><th>Thuộc</th><?php endif; ?><th>Thao tác</th></tr></thead><tbody>
<?php foreach($listing['rows'] as $row): ?><tr><td><?= (int)$row['id'] ?></td><td><?= product_escape($row[$kind==='years'?'year':'name']) ?></td><?php if($kind!=='brands'): ?><td><?= product_escape($row['parent_name']) ?></td><?php endif; ?><td><div class="d-flex gap-2">
<a class="btn btn-sm btn-outline-primary" href="vehicles.php?type=<?= $kind ?>&amp;id=<?= (int)$row['id'] ?>">Sửa</a>
<form method="post" action="save-vehicle.php" onsubmit="return confirm('Xóa bản ghi chưa được sử dụng này?');"><input type="hidden" name="csrf_token" value="<?= product_escape($csrfToken) ?>"><input type="hidden" name="type" value="<?= $kind ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="btn btn-sm btn-outline-danger" name="operation" value="delete">Xóa</button></form>
</div></td></tr><?php endforeach; ?>
<?php if(!$listing['rows']): ?><tr><td colspan="4">Không tìm thấy dữ liệu.</td></tr><?php endif; ?>
</tbody></table></div>
<nav aria-label="Phân trang xe"><ul class="pagination flex-wrap">
<?php foreach(array_unique([1,max(1,$listing['page']-1),$listing['page'],min($listing['pages'],$listing['page']+1),$listing['pages']]) as $number): ?><li class="page-item <?= $number===$listing['page']?'active':'' ?>"><a class="page-link" href="<?= product_escape('vehicles.php?'.http_build_query(['type'=>$kind,'q'=>$q,'parent'=>$parent,'page'=>$number])) ?>"><?= (int)$number ?></a></li><?php endforeach; ?>
</ul></nav>
<?php endif; ?></div>
