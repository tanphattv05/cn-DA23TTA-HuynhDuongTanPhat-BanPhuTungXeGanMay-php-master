<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
$escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<div class="container py-4">
    <h1 class="h3 mb-4">Hồ sơ của tôi</h1>
    <p><a class="btn btn-outline-dark" href="addresses.php">Quản lý địa chỉ giao hàng</a></p>
    <?php if ($flash): ?><div class="alert alert-<?= $escape($flash['type']) ?>" role="alert"><?= $escape($flash['message']) ?></div><?php endif; ?>
    <div class="row g-4">
        <section class="col-12 col-lg-6">
            <div class="card h-100"><div class="card-body">
                <h2 class="h5">Thông tin tài khoản</h2>
                <form method="post" action="../actions/profile.php">
                    <input type="hidden" name="operation" value="profile">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <?php foreach (['fullname' => ['Họ tên', 'text', 'name', 100], 'email' => ['Email', 'email', 'email', 100]] as $field => [$label, $type, $autocomplete, $max]): ?>
                        <div class="mb-3"><label class="form-label" for="<?= $field ?>"><?= $label ?></label>
                        <input class="form-control" id="<?= $field ?>" name="<?= $field ?>" type="<?= $type ?>" autocomplete="<?= $autocomplete ?>" maxlength="<?= $max ?>" required value="<?= $escape($data[$field] ?? '') ?>"></div>
                    <?php endforeach; ?>
                    <?php // Phase 39: 10 digits starting with 0 (Core\Phone); an older stored number is shown as it is. ?>
                    <div class="mb-3"><label class="form-label" for="phone">Số điện thoại</label>
                    <input class="form-control" id="phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel" maxlength="10" pattern="<?= $escape(\MotoParts\App\Core\Phone::PATTERN) ?>" data-phone
                           data-error-pattern="<?= $escape(\MotoParts\App\Core\Phone::MESSAGE) ?>" aria-describedby="phone-help" required value="<?= $escape($data['phone'] ?? '') ?>">
                    <div id="phone-help" class="form-text"><?= $escape(\MotoParts\App\Core\Phone::HINT) ?></div></div>
                    <button class="btn btn-danger" type="submit">Lưu thông tin</button>
                </form>
            </div></div>
        </section>
        <section class="col-12 col-lg-6">
            <div class="card h-100"><div class="card-body">
                <h2 class="h5">Đổi mật khẩu</h2>
                <form method="post" action="../actions/profile.php">
                    <input type="hidden" name="operation" value="password">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <?php // The current password has no length rule (an older password still works); the new one follows Core\Password. ?>
                    <div class="mb-3"><label class="form-label" for="current_password">Mật khẩu hiện tại</label>
                    <input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password" required></div>
                    <?php foreach (['new_password' => 'Mật khẩu mới', 'password_confirm' => 'Xác nhận mật khẩu mới'] as $field => $label): ?>
                        <div class="mb-3"><label class="form-label" for="<?= $field ?>"><?= $label ?></label>
                        <input class="form-control" type="password" id="<?= $field ?>" name="<?= $field ?>" autocomplete="new-password" required
                               minlength="<?= \MotoParts\App\Core\Password::MIN ?>" maxlength="<?= \MotoParts\App\Core\Password::MAX ?>" data-error-length="<?= $escape(\MotoParts\App\Core\Password::LENGTH_MESSAGE) ?>"
                               <?= $field === 'new_password' ? 'aria-describedby="new-password-help"' : 'data-match="new_password" data-error-match="' . $escape(\MotoParts\App\Core\Password::CONFIRM_MESSAGE) . '"' ?>>
                        <?php if ($field === 'new_password'): ?><div id="new-password-help" class="form-text"><?= $escape(\MotoParts\App\Core\Password::HINT) ?></div><?php endif; ?></div>
                    <?php endforeach; ?>
                    <button class="btn btn-danger" type="submit">Đổi mật khẩu</button>
                </form>
            </div></div>
        </section>
    </div>
</div>
