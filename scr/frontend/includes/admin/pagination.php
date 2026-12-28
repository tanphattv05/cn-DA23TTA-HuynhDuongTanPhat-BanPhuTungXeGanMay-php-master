<?php if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; } ?>
<?php
// Phase 59: 3 trang quanh trang hiện tại, luôn có trang đầu/cuối, ".." khi bị cắt, mũi tên trước/sau.
// Đầu vào: $path, $query, $page, $pages, tùy chọn $paginationLabel. Biến riêng có tiền tố $pg để không ghi đè $page/$pages của view.
$pgTotal = max(1, (int) $pages);
$pgCurrent = max(1, min($pgTotal, (int) $page));
$pgStart = max(1, $pgCurrent - 1);
$pgEnd = min($pgTotal, $pgCurrent + 1);
if ($pgCurrent <= 2) { $pgEnd = min($pgTotal, 3); }
if ($pgCurrent >= $pgTotal - 1) { $pgStart = max(1, $pgTotal - 2); }
$pgItems = [];
if ($pgStart > 1) { $pgItems[] = 1; }
if ($pgStart > 2) { $pgItems[] = null; }
foreach (range($pgStart, $pgEnd) as $pgNumber) { $pgItems[] = $pgNumber; }
if ($pgEnd < $pgTotal - 1) { $pgItems[] = null; }
if ($pgEnd < $pgTotal) { $pgItems[] = $pgTotal; }
$pgUrl = static fn (int $number): string => $path . '?' . http_build_query(array_merge($query, ['page' => $number]));
?>
<nav aria-label="<?= product_escape($paginationLabel ?? 'Phân trang') ?>"><ul class="pagination admin-pagination flex-wrap">
    <?php if ($pgCurrent > 1): ?>
    <li class="page-item"><a class="page-link" href="<?= product_escape($pgUrl($pgCurrent - 1)) ?>" aria-label="Trang trước">&larr;</a></li>
    <?php endif; ?>
    <?php foreach ($pgItems as $pgNumber): ?>
    <?php if ($pgNumber === null): ?>
    <li class="page-item admin-pagination-gap" aria-hidden="true"><span>..</span></li>
    <?php else: ?>
    <li class="page-item <?= $pgNumber === $pgCurrent ? 'active' : '' ?>">
        <a class="page-link" <?= $pgNumber === $pgCurrent ? 'aria-current="page"' : '' ?>
           href="<?= product_escape($pgUrl($pgNumber)) ?>"><?= (int) $pgNumber ?></a>
    </li>
    <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($pgCurrent < $pgTotal): ?>
    <li class="page-item"><a class="page-link" href="<?= product_escape($pgUrl($pgCurrent + 1)) ?>" aria-label="Trang sau">&rarr;</a></li>
    <?php endif; ?>
</ul></nav>
