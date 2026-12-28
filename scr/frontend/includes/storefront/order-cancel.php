<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
// Phase 55: customer cancel of a pending order. Inputs: $cancelOrder (id, status), $csrfToken and
// $cancelPart = 'button' (button or note), 'modal' (confirm dialog with the POST form) or 'flash' ($flash).
// The dialog is a Bootstrap modal (local bundle), not the browser confirm(); the form is POST + CSRF.
$cancelPart = $cancelPart ?? 'button';
if ($cancelPart === 'flash'):
    if (is_array($flash ?? null) && isset($flash['message'])):
        $flashType = ($flash['type'] ?? '') === 'success' ? 'success' : 'danger'; ?>
<div class="alert alert-<?= $flashType ?>" role="<?= $flashType === 'success' ? 'status' : 'alert' ?>"><?= htmlspecialchars((string) $flash['message'], ENT_QUOTES, 'UTF-8') ?></div>
<?php endif;
    return;
endif;
$cancelId = (int) $cancelOrder['id'];
$cancelStatus = (string) $cancelOrder['status'];
$cancelModal = 'huy-don-' . $cancelId;
if ($cancelPart === 'button'):
    if (\MotoParts\App\Core\OrderStatus::customerCanCancel($cancelStatus)): ?>
<button type="button" class="btn btn-outline-danger btn-sm order-cancel-button" data-bs-toggle="modal" data-bs-target="#<?= $cancelModal ?>">
    <i class="bi bi-x-circle" aria-hidden="true"></i> Hủy đơn hàng
</button>
<?php elseif (in_array($cancelStatus, ['confirmed', 'shipping'], true)): ?>
<p class="small text-body-secondary mb-0 order-cancel-note">Đơn đã được cửa hàng xác nhận, vui lòng nhắn tin với cửa hàng nếu cần hủy.</p>
<?php endif;
elseif ($cancelPart === 'modal' && \MotoParts\App\Core\OrderStatus::customerCanCancel($cancelStatus)): ?>
<div class="modal fade" id="<?= $cancelModal ?>" tabindex="-1" aria-labelledby="<?= $cancelModal ?>-tieu-de" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="<?= $cancelModal ?>-tieu-de">Hủy đơn hàng</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-1">Bạn chắc chắn muốn hủy đơn <?= htmlspecialchars(\MotoParts\App\Core\OrderCode::format($cancelId), ENT_QUOTES, 'UTF-8') ?>?</p>
                <p class="small text-body-secondary mb-0">Sau khi hủy, đơn không thể khôi phục.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Không hủy</button>
                <form method="post" action="../actions/cancel_order.php" class="m-0">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="order_id" value="<?= $cancelId ?>">
                    <button type="submit" class="btn btn-danger">Hủy đơn hàng</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif;
