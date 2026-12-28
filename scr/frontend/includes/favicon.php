<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
// Browser tab icon (phase 43), shared by the storefront and Admin layouts. The URL starts at the site root, so it is
// right at every folder depth; ?v= is the file hash (like the CSS) so a browser never keeps an older icon.
$faviconUrl = \MotoParts\App\Middleware\Authenticate::BASE_URL . '/assets/images/favicon/';
$faviconDir = dirname(__DIR__, 2) . '/assets/images/favicon/';
$faviconHref = static function (string $file) use ($faviconUrl, $faviconDir): string {
    $version = is_file($faviconDir . $file) ? hash_file('sha256', $faviconDir . $file) : 'missing';
    return htmlspecialchars($faviconUrl . $file . '?v=' . $version, ENT_QUOTES, 'UTF-8');
};
?>
    <link rel="icon" href="<?= $faviconHref('favicon.ico') ?>" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= $faviconHref('favicon-32.png') ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= $faviconHref('favicon-16.png') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= $faviconHref('apple-touch-icon.png') ?>">
