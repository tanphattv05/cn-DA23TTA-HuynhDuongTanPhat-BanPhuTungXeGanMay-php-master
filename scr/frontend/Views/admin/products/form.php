<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) {
    http_response_code(403);
    exit;
}
?>
<div class="card my-3"><div class="card-body">
<?php foreach ($errors as $error): ?>
<div class="alert alert-danger" role="alert"><?= product_escape($error) ?></div>
<?php endforeach; ?>
<?php if ($errors): ?><p>Vui lòng chọn lại ảnh nếu có tải ảnh mới.</p><?php endif; ?>
<form action="save-product.php" method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= product_escape($csrfToken) ?>"><?= admin_return_inputs($returnState) ?>
<input type="hidden" name="id" value="<?= product_escape($id) ?>">
<div class="mb-3"><label for="name" class="form-label">Tên sản phẩm</label>
<input class="form-control" id="name" name="name" maxlength="255" required value="<?= product_escape($data['name']) ?>"></div>
<div class="mb-3"><label for="category_id" class="form-label">Danh mục</label>
<select class="form-select" id="category_id" name="category_id" required>
<option value="">Chọn danh mục</option>
<?php foreach ($categories as $category): ?>
<option value="<?= (int) $category['id'] ?>" <?= (string) $data['category_id'] === (string) $category['id'] ? 'selected' : '' ?>><?= product_escape($category['name']) ?><?= !empty($category['is_hidden']) ? ' (đang ẩn)' : '' ?></option>
<?php endforeach; ?>
</select></div>
<div class="mb-3"><label for="price" class="form-label">Giá (₫)</label>
<input class="form-control" id="price" name="price" type="text" inputmode="numeric" maxlength="40" placeholder="VD: 320.000" required value="<?= product_escape($data['price']) ?>"></div>
<div class="mb-3"><label for="brand" class="form-label">Thương hiệu</label>
<input class="form-control" id="brand" name="brand" maxlength="100" value="<?= product_escape($data['brand']) ?>"></div>
<div class="mb-3"><label for="stock" class="form-label">Tồn kho</label>
<input class="form-control" id="stock" name="stock" type="number" min="0" max="2147483647" step="1" required value="<?= product_escape($data['stock']) ?>"></div>
<div class="mb-3"><label for="description" class="form-label">Mô tả</label>
<textarea class="form-control" id="description" name="description" rows="5"><?= product_escape($data['description']) ?></textarea></div>
<div class="mb-3"><label for="image" class="form-label">Ảnh JPEG, PNG hoặc WebP (tối đa 2 MB)</label>
<div class="file-picker" data-file-input>
    <input class="file-picker-input" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="image-name">
    <label for="image" class="btn admin-btn-secondary file-picker-button">Chọn tệp</label>
    <span class="file-picker-name" id="image-name" data-file-name aria-live="polite">Chưa chọn tệp</span>
</div>
<div class="form-text">Không chọn ảnh mới sẽ giữ ảnh hiện tại. Tối đa 20 triệu điểm ảnh.</div>
<img id="image-preview" class="mt-2 rounded" style="max-width:240px;max-height:200px" alt="Xem trước ảnh sản phẩm" <?php if ($data['image']): ?>src="<?= product_escape(product_image_url($data['image'])) ?>"<?php else: ?>hidden<?php endif; ?>>
</div>
<fieldset class="mb-3 border rounded p-3">
<legend class="float-none w-auto fs-5 px-2">Xe tương thích</legend>
<p class="text-muted" id="compatibility-help">Mở từng hãng xe và chọn các dòng xe tương thích. Tích "Chọn cả hãng" để gán mọi dòng xe hiện có của hãng (ô này được ưu tiên hơn từng dòng). Bỏ chọn tất cả để xóa liên kết.</p>
<?php
$vehicleTree = [];
foreach ($vehicleOptions as $vehicle) {
    $vehicleTree[$vehicle['brand_id']]['name'] = $vehicle['brand_name'];
    $vehicleTree[$vehicle['brand_id']]['models'][$vehicle['model_id']] = $vehicle['model_name'];
    // Phase 47: hidden models stay selectable here, marked "(đang ẩn)".
    if (!empty($vehicle['model_hidden'])) $vehicleTree[$vehicle['brand_id']]['hidden'][$vehicle['model_id']] = true;
    // Phase 59: a hidden brand stays selectable too, marked "(đang ẩn)" next to its name.
    $vehicleTree[$vehicle['brand_id']]['brand_hidden'] = !empty($vehicle['brand_hidden']);
}
$selectedAll = array_map('strval', $data['compatibility_all'] ?? []);
?>
<?php if (!$vehicleTree): ?><p>Chưa có dòng xe. Vui lòng tạo hãng và dòng xe trong mục quản lý xe.</p><?php endif; ?>
<?php foreach ($vehicleTree as $brandId => $vehicleBrand): ?>
<?php
$brandSelected = array_map('strval', $data['compatibility'][$brandId] ?? []);
$brandAll = in_array((string)$brandId, $selectedAll, true);
$brandFull = $brandAll || !array_diff(array_map('strval', array_keys($vehicleBrand['models'])), $brandSelected);
?>
<details class="border rounded p-2 mb-2 compatibility-brand" <?= $brandSelected || $brandAll ? 'open' : '' ?>>
<summary class="fw-semibold"><?= product_escape($vehicleBrand['name']) ?><?php if ($vehicleBrand['brand_hidden']): ?> <span class="text-body-secondary fw-normal">(đang ẩn)</span><?php endif; ?> <span class="text-muted fw-normal compatibility-count">(<?= $brandAll ? count($vehicleBrand['models']) : count(array_intersect($brandSelected, array_map('strval', array_keys($vehicleBrand['models'])))) ?>/<?= count($vehicleBrand['models']) ?>)</span></summary>
<fieldset class="p-2">
<legend class="visually-hidden">Dòng xe <?= product_escape($vehicleBrand['name']) ?></legend>
<label class="form-check mb-2">
<input class="form-check-input compatibility-all" type="checkbox" name="compatibility_all[]" value="<?= (int)$brandId ?>" <?= $brandAll || ($brandSelected && $brandFull) ? 'checked' : '' ?>>
<span class="form-check-label fw-semibold">Chọn cả hãng <?= product_escape($vehicleBrand['name']) ?></span>
</label>
<div class="d-flex flex-wrap gap-3">
<?php foreach ($vehicleBrand['models'] as $modelId => $modelName): ?>
<label class="form-check mb-0">
<input class="form-check-input compatibility-model" type="checkbox" name="compatibility[<?= (int)$brandId ?>][]" value="<?= (int)$modelId ?>" <?= $brandAll || in_array((string)$modelId, $brandSelected, true) ? 'checked' : '' ?>>
<span class="form-check-label"><?= product_escape($vehicleBrand['name'] . ' ' . $modelName) ?><?php if (isset($vehicleBrand['hidden'][$modelId])): ?> <span class="text-body-secondary">(đang ẩn)</span><?php endif; ?></span>
</label>
<?php endforeach; ?>
</div>
</fieldset>
</details>
<?php endforeach; ?>
</fieldset>
<div class="admin-actions">
<button class="btn admin-btn-primary" type="submit">Lưu sản phẩm</button>
<a class="btn admin-btn-secondary" href="<?= product_escape(admin_return_path('products.php', $returnState)) ?>">Quay lại</a>
</div>
</form>
</div></div>
<script src="assets/product-form.js"></script>
