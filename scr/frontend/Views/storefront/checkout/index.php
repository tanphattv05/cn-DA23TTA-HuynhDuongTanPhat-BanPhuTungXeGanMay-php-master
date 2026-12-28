<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
?>
<div class="container py-5">
    <h1 class="mb-4">Thanh toán</h1>
    <p class="page-intro">Hoàn tất thông tin nhận hàng. Kiểm tra đơn của bạn trước khi xác nhận.</p>

    <?php if ($error): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (!$unavailable): ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="form-section-title mb-4">Thông tin nhận hàng</h2>

                    <form action="../actions/checkout.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="submit_token" value="<?= htmlspecialchars($submitToken, ENT_QUOTES, 'UTF-8') ?>">
                        <?php if ($savedAddresses): ?>
                        <div class="mb-3">
                            <label for="address-id" class="form-label">Địa chỉ đã lưu</label>
                            <select class="form-select" id="address-id" name="address_id" aria-describedby="address-help">
                                <option value="">Nhập địa chỉ khác</option>
                                <?php foreach ($savedAddresses as $saved): ?>
                                <option value="<?= (int) $saved['id'] ?>" <?= (string) ($old['address_id'] ?? '') === (string) $saved['id'] ? 'selected' : '' ?>
                                    data-fullname="<?= htmlspecialchars($saved['fullname'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-phone="<?= htmlspecialchars($saved['phone'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-address="<?= htmlspecialchars($saved['address'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($saved['fullname'] . ' — ' . $saved['address'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text" id="address-help">Chọn địa chỉ đã lưu để dùng thông tin người nhận đó. Chọn “Nhập địa chỉ khác” để sửa thông tin bên dưới.</div>
                        </div>
                        <?php endif; ?>
                        <div class="mb-3">
                            <label for="fullname" class="form-label">
                                Họ và tên
                            </label>

                            <input
                                type="text"
                                id="fullname"
                                autocomplete="name"
                                name="fullname"
                                class="form-control"
                                maxlength="100"
                                value="<?= htmlspecialchars($old['fullname'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                required>
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label">
                                Số điện thoại
                            </label>

                            <input
                                type="tel"
                                id="phone"
                                autocomplete="tel"
                                name="phone"
                                class="form-control"
                                inputmode="numeric"
                                maxlength="10"
                                pattern="<?= htmlspecialchars(\MotoParts\App\Core\Phone::PATTERN, ENT_QUOTES, 'UTF-8') ?>"
                                data-phone
                                data-error-pattern="<?= htmlspecialchars(\MotoParts\App\Core\Phone::MESSAGE, ENT_QUOTES, 'UTF-8') ?>"
                                aria-describedby="phone-help"
                                placeholder="Ví dụ: 0912345678"
                                value="<?= htmlspecialchars($old['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                required>

                            <div id="phone-help" class="form-text"><?= htmlspecialchars(\MotoParts\App\Core\Phone::HINT, ENT_QUOTES, 'UTF-8') ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="address" class="form-label">
                                Địa chỉ nhận hàng
                            </label>

                            <textarea
                                id="address"
                                autocomplete="street-address"
                                name="address"
                                class="form-control"
                                rows="4"
                                maxlength="500"
                                required><?= htmlspecialchars($old['address'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label for="note" class="form-label">
                                Ghi chú
                            </label>

                            <textarea
                                id="note"
                                name="note"
                                class="form-control"
                                rows="3"
                                maxlength="500"
                                placeholder="Không bắt buộc"><?= htmlspecialchars($old['note'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="checkout-actions"><button type="submit" class="btn btn-danger">
                            Xác nhận đặt hàng
                        </button>

                        <?php // Phase 62: back to the cart (cart checkout) or to the product page ("Mua ngay"); built by the controller. ?>
                        <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-dark">
                            <?= htmlspecialchars($backLabel, ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card checkout-summary shadow-sm">
                <div class="card-body">
                    <h2 class="form-section-title mb-4">Đơn hàng của bạn</h2>

                    <?php foreach ($products as $product): ?>
                        <div class="d-flex justify-content-between border-bottom py-3 checkout-line">
                            <div>
                                <?php $lineName = htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); // phase 42.2: the name opens the product page ?>
                                <strong>
                                    <a class="order-line-name" href="product-detail.php?id=<?= (int) $product['id'] ?>" aria-label="Xem sản phẩm <?= $lineName ?>"><?= $lineName ?></a>
                                </strong>

                                <div class="text-muted">
                                    Số lượng: <?= (int) $product['quantity'] ?>
                                </div>
                            </div>

                            <span>
                                <?= \MotoParts\App\Core\Money::format($product['subtotal']) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>

                    <div class="d-flex justify-content-between pt-3">
                        <strong class="fs-5">Tổng cộng</strong>

                        <strong class="text-danger fs-5">
                            <?= \MotoParts\App\Core\Money::format($total) ?>
                        </strong>
                    </div>

                    <p class="checkout-cod mt-3 mb-0"><i class="bi bi-cash-coin" aria-hidden="true"></i> <strong>Thanh toán khi nhận hàng</strong><br>
                        Bạn trả tiền mặt cho nhân viên giao hàng khi nhận hàng.
                    </p>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-dark"><?= htmlspecialchars($backLabel, ENT_QUOTES, 'UTF-8') ?></a>
<?php endif; ?></div>
<?php if ($savedAddresses): ?>
<script src="../assets/js/checkout-address.js?v=<?= hash_file('sha256', dirname(__DIR__, 4) . '/assets/js/checkout-address.js') ?>" defer></script>
<?php endif; ?>
