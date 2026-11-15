<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } ?>
            </div>
            <!-- Kết thúc container-fluid -->
        </div>
        <!-- Kết thúc app-content -->

    </main>

    <footer class="app-footer">
        <div class="float-end d-none d-sm-inline">
            Hệ thống quản trị cửa hàng
        </div>

        <strong>
            &copy; <?= date('Y') ?> MotoParts
        </strong>
    </footer>

</div>
<!-- Kết thúc app-wrapper -->

<!-- Bootstrap 5.3.8 bundle (local copy, works offline) -->
<script
    src="<?= $baseUrl ?>/assets/vendor/bootstrap-5.3.8/js/bootstrap.bundle.min.js">
</script>

<script src="<?= $assetUrl ?>/js/adminlte.js"></script>

</body>
</html>
