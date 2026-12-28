<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<div class="container py-4 address-page">
    <h1 class="h3">Địa chỉ giao hàng</h1>
    <a class="address-back" href="profile.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Quay lại hồ sơ của tôi</a>
    <?php if ($flash): ?><div class="alert alert-info mt-3" role="alert"><?= $e($flash) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger mt-3" role="alert"><?= $e($error) ?></div><?php else: ?>
    <?php // Both columns are cards with the same header band, so their tops line up; saved addresses form one list. ?>
    <div class="row g-4 mt-1 align-items-start">
        <section class="col-12 col-lg-7" aria-labelledby="dia-chi-da-luu">
            <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="address-title mb-0" id="dia-chi-da-luu">Địa chỉ đã lưu</h2>
                <?php if ($rows): ?><span class="small text-body-secondary"><?= count($rows) ?> địa chỉ</span><?php endif; ?>
            </div>
            <?php if (!$rows): ?><div class="card-body"><p class="mb-0">Bạn chưa lưu địa chỉ nào.</p></div><?php endif; ?>
            <?php if ($rows): ?><ul class="list-group list-group-flush">
            <?php foreach ($rows as $row): ?>
            <li class="list-group-item address-item text-break">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <strong><?= $e($row['fullname']) ?></strong>
                    <?php if ($row['is_default']): ?><span class="badge address-default">Mặc định</span><?php endif; ?>
                </div>
                <p class="address-line mb-1"><i class="bi bi-telephone" aria-hidden="true"></i><span><span class="visually-hidden">Số điện thoại: </span><?= $e($row['phone']) ?></span></p>
                <p class="address-line mb-3"><i class="bi bi-geo-alt" aria-hidden="true"></i><span><span class="visually-hidden">Địa chỉ: </span><?= nl2br($e($row['address'])) ?></span></p>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-dark btn-sm" href="addresses.php?id=<?= (int) $row['id'] ?>">Sửa</a>
                    <?php foreach (['default'=>'Đặt mặc định', 'delete'=>'Xóa'] as $operation=>$label): ?>
                    <?php if ($operation === 'default' && $row['is_default']) continue; ?>
                    <form method="post" action="../actions/addresses.php">
                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <button class="btn btn-outline-danger btn-sm" name="operation" value="<?= $operation ?>"><?= $label ?></button>
                    </form>
                    <?php endforeach; ?>
                </div>
            </li>
            <?php endforeach; ?>
            </ul><?php endif; ?>
            </div>
        </section>
        <section class="col-12 col-lg-5" aria-labelledby="form-dia-chi"><div class="card">
            <div class="card-header"><h2 class="address-title mb-0" id="form-dia-chi"><?= empty($edit['id']) ? 'Thêm địa chỉ' : 'Sửa địa chỉ' ?></h2></div>
            <div class="card-body">
            <form method="post" action="../actions/addresses.php">
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <input type="hidden" name="operation" value="save">
                <input type="hidden" name="id" value="<?= $e($edit['id'] ?? '') ?>">
                <?php foreach (['fullname'=>'Họ tên người nhận', 'phone'=>'Số điện thoại', 'address'=>'Địa chỉ'] as $field=>$label): ?>
                <div class="mb-3"><label class="form-label" for="<?= $field ?>"><?= $label ?></label>
                <?php if ($field === 'address'): ?>
                <textarea class="form-control" rows="3" id="address" name="address" maxlength="500" required><?= $e($edit['address'] ?? '') ?></textarea>
                <?php elseif ($field === 'phone'): ?>
                <?php // Phase 39: 10 digits starting with 0 (Core\Phone); an older stored number is shown as it is. ?>
                <input class="form-control" id="phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel" maxlength="10" pattern="<?= $e(\MotoParts\App\Core\Phone::PATTERN) ?>" data-phone
                       data-error-pattern="<?= $e(\MotoParts\App\Core\Phone::MESSAGE) ?>" aria-describedby="phone-help" value="<?= $e($edit['phone'] ?? '') ?>" required>
                <div id="phone-help" class="form-text"><?= $e(\MotoParts\App\Core\Phone::HINT) ?></div>
                <?php else: ?>
                <input class="form-control" id="<?= $field ?>" name="<?= $field ?>" type="text" maxlength="100" value="<?= $e($edit[$field] ?? '') ?>" required>
                <?php endif; ?></div>
                <?php endforeach; ?>
                <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="is-default" name="is_default" value="1" <?= !empty($edit['is_default']) ? 'checked' : '' ?>><label class="form-check-label" for="is-default">Đặt làm địa chỉ mặc định</label></div>
                <div class="d-flex flex-wrap gap-2"><button class="btn btn-danger">Lưu địa chỉ</button><a class="btn btn-outline-dark" href="addresses.php">Thêm mới</a></div>
            </form>
        </div></div></section>
    </div>
    <?php endif; ?>
</div>
