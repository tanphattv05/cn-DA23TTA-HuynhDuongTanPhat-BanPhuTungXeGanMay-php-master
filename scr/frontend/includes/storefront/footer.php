<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
// Phase 56: "Liên hệ" comes from $storeContact (Core\StoreInfo, backend/config/store.php); every value is escaped.
$footerEscape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$footerContact = is_array($storeContact ?? null) ? $storeContact : [];
?>
<!-- Bootstrap JavaScript -->
</main>
<footer class="storefront-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <a class="footer-brand" href="<?= $baseUrl ?>/"><i class="bi bi-gear-wide-connected" aria-hidden="true"></i> MotoParts</a>
                <p class="mt-3">Phụ tùng cho chiếc xe bạn tin cậy.<br>Đồng hành cùng bạn trên mọi hành trình.</p>
            </div>
            <div class="col-sm-6 col-lg-2">
                <h2>Khám phá</h2>
                <ul class="list-unstyled footer-links">
                    <li><a href="<?= $baseUrl ?>/">Trang chủ</a></li>
                    <li><a href="<?= $baseUrl ?>/pages/products.php">Sản phẩm</a></li>
                    <li><a href="<?= $baseUrl ?>/pages/cart.php">Giỏ hàng</a></li>
                </ul>
            </div>
            <div class="col-sm-6 col-lg-3">
                <h2>Hỗ trợ mua hàng</h2>
                <p>Xem thông tin phụ tùng và tồn kho trước khi đặt. Cần tư vấn, bấm nút <strong>"Nhắn tin với cửa hàng"</strong> ở góc dưới màn hình để trao đổi trực tiếp với cửa hàng.</p>
                <p class="mb-0"><i class="bi bi-truck" aria-hidden="true"></i> Giao hàng tận nơi · Thanh toán khi nhận hàng.</p>
            </div>
            <div class="col-lg-3">
                <h2>Liên hệ</h2>
                <ul class="list-unstyled footer-contact">
                    <?php if (($footerContact['name'] ?? '') !== ''): ?>
                        <li><i class="bi bi-shop" aria-hidden="true"></i><span><?= $footerEscape($footerContact['name']) ?></span></li>
                    <?php endif; ?>
                    <li>
                        <i class="bi bi-geo-alt" aria-hidden="true"></i>
                        <span>
                            <span class="visually-hidden">Địa chỉ: </span><?php if (!empty($footerContact['mapUrl'])): ?><a href="<?= $footerEscape($footerContact['mapUrl']) ?>" target="_blank" rel="noopener noreferrer" title="Xem bản đồ"><?= $footerEscape($footerContact['address'] ?? '') ?><span class="visually-hidden"> (xem bản đồ, mở tab mới)</span></a><?php else: ?><?= $footerEscape($footerContact['address'] ?? '') ?><?php endif; ?>
                        </span>
                    </li>
                    <li>
                        <i class="bi bi-telephone" aria-hidden="true"></i>
                        <span><span class="visually-hidden">Điện thoại: </span><?php if (!empty($footerContact['phoneHref'])): ?><a href="<?= $footerEscape($footerContact['phoneHref']) ?>"><?= $footerEscape($footerContact['phone']) ?></a><?php else: ?><?= $footerEscape($footerContact['phone'] ?? '') ?><?php endif; ?></span>
                    </li>
                    <li>
                        <i class="bi bi-envelope" aria-hidden="true"></i>
                        <span><span class="visually-hidden">Email: </span><?php if (!empty($footerContact['emailHref'])): ?><a href="<?= $footerEscape($footerContact['emailHref']) ?>"><?= $footerEscape($footerContact['email']) ?></a><?php else: ?><?= $footerEscape($footerContact['email'] ?? '') ?><?php endif; ?></span>
                    </li>
                    <li>
                        <i class="bi bi-clock" aria-hidden="true"></i>
                        <span><span class="visually-hidden">Giờ mở cửa: </span><?= $footerEscape($footerContact['hours'] ?? '') ?></span>
                    </li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">© <?= \MotoParts\App\Core\DateFormat::year() ?> MotoParts. Phụ tùng xe gắn máy.</div>
    </div>
</footer>

<script
    src="<?= $baseUrl ?>/assets/vendor/bootstrap-5.3.3/js/bootstrap.bundle.min.js">
</script>

<!-- Vietnamese messages for the browser's form checks (phase 37). -->
<script src="<?= $baseUrl ?>/assets/js/form-validation-vi.js?v=<?= hash_file('sha256', dirname(__DIR__, 3) . '/assets/js/form-validation-vi.js') ?>" defer></script>
<!-- Header hidden while scrolling down, back on scrolling up (phase 44). -->
<script src="<?= $baseUrl ?>/assets/js/navbar-scroll.js?v=<?= hash_file('sha256', dirname(__DIR__, 3) . '/assets/js/navbar-scroll.js') ?>" defer></script>

<?php require __DIR__ . '/chat-widget.php'; ?>

</body>
</html>
