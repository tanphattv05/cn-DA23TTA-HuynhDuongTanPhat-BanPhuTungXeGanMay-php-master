<?php
// CLI only (phase 58): the URL of the scr folder comes from one place (scr/backend/config/app.php, APP_BASE_URL) and is
// worked out from the folder location, so the project can be copied under another folder name. No database, no server.
// Run: D:/xampp/php/php.exe tests/phase58-base-url.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = dirname(__DIR__);
chdir($root);
define('MOTOPARTS_MVC_ENTRY', true);
require $root . '/scr/backend/bootstrap.php';
use MotoParts\App\Core\BasePath;
use MotoParts\App\Middleware\Authenticate;

const FOLDER = 'cn-DA23TTA-HuynhDuongTanPhat-BanPhuTungXeGanMay-php-master';
$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    $checks++;
    echo "PASS: $label\n";
}

// ---- A. No fixed folder name left in the PHP / JS / CSS code.
$left = [];
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/scr', FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    if (str_starts_with($path, 'scr/assets/vendor/') || !in_array(strtolower($file->getExtension()), ['php', 'js', 'css'], true)) continue;
    if (str_contains(file_get_contents($file->getPathname()), FOLDER)) $left[] = $path;
}
if (str_contains(file_get_contents($root . '/index.php'), FOLDER)) $left[] = 'index.php';
check($left === [], 'A: no fixed project folder name in scr (PHP/JS/CSS) or the root index.php' . ($left ? ': ' . implode(', ', $left) : ''));

$app = file_get_contents($root . '/scr/backend/config/app.php');
check(str_starts_with($app, "<?php\nif (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }")
    && str_contains($app, "const APP_BASE_URL_CONFIG = '';") && substr_count($app, "define('APP_BASE_URL'") === 1
    && str_contains($app, 'BasePath::detect(dirname(__DIR__, 2))'),
    'A: backend/config/app.php is guarded, the single APP_BASE_URL, empty override = worked out automatically');
check(str_contains(file_get_contents($root . '/scr/backend/bootstrap.php'), "require_once __DIR__ . '/config/app.php';")
    && str_contains(file_get_contents($root . '/scr/backend/Middleware/Authenticate.php'), 'public const BASE_URL = \APP_BASE_URL;'),
    'A: bootstrap.php loads app.php; Authenticate::BASE_URL = APP_BASE_URL (existing callers unchanged)');
$header = file_get_contents($root . '/scr/frontend/includes/storefront/header.php');
$navbar = file_get_contents($root . '/scr/frontend/includes/storefront/navbar.php');
check(substr_count($header, '<?= $storefrontBase ?>/assets/') === 3
    && str_contains($header, "\$storefrontBase = htmlspecialchars(\\MotoParts\\App\\Middleware\\Authenticate::BASE_URL, ENT_QUOTES, 'UTF-8');")
    && str_contains($navbar, '$baseUrl = \MotoParts\App\Middleware\Authenticate::BASE_URL;'),
    'A: storefront header (3 CSS links, escaped) and navbar use BASE_URL');
check(trim(file_get_contents($root . '/index.php')) === "<?php\n// Phase 58: relative redirect, so the project folder can have any name.\nheader('Location: scr/');\n\nexit;",
    'A: root index.php redirects relatively to scr/');
$rules = file_get_contents($root . '/.htaccess');
check(preg_match_all('~^ErrorDocument (403|404|500) /' . preg_quote(FOLDER, '~') . '/scr/errors/\1\.html$~m', $rules) === 3
    && str_contains($rules, 'HUONG-DAN-CAI-DAT.md'),
    'A: .htaccess keeps the 3 ErrorDocument lines (Apache cannot read PHP) with a note pointing to the install guide');

// ---- B. BasePath::detect with server variables of Apache, an Alias, a virtual host and the command line.
$temp = sys_get_temp_dir() . '/motoparts_p58_' . bin2hex(random_bytes(5));
$scr = $temp . '/htdocs/thu muc moi/scr';
mkdir($scr . '/pages', 0777, true);
mkdir($scr . '/admin', 0777, true);
foreach (['index.php', 'pages/products.php', 'admin/index.php'] as $entry) file_put_contents($scr . '/' . $entry, '<?php');
try {
    $apache = fn(string $entry, string $name, string $docRoot = '') => BasePath::detect($scr,
        ['SCRIPT_FILENAME' => $scr . '/' . $entry, 'SCRIPT_NAME' => $name, 'DOCUMENT_ROOT' => $docRoot]);
    check($apache('pages/products.php', '/thu muc moi/scr/pages/products.php') === '/thu%20muc%20moi/scr'
        && $apache('index.php', '/thu muc moi/scr/index.php') === '/thu%20muc%20moi/scr'
        && $apache('admin/index.php', '/thu muc moi/scr/admin/index.php') === '/thu%20muc%20moi/scr',
        'B: Apache under htdocs: URL from SCRIPT_NAME, each part URL-encoded (folder name with spaces)');
    check($apache('pages/products.php', '/cua-hang/pages/products.php') === '/cua-hang',
        'B: Apache Alias (/cua-hang → scr): URL follows the alias');
    check(BasePath::detect($scr, ['SCRIPT_FILENAME' => $temp . '/other.php', 'SCRIPT_NAME' => '/other.php', 'DOCUMENT_ROOT' => $temp . '/htdocs']) === '/thu%20muc%20moi/scr'
        && BasePath::detect($scr, ['DOCUMENT_ROOT' => $temp . '/htdocs/thu muc moi']) === '/scr',
        'B: script outside scr: URL from DOCUMENT_ROOT (htdocs → /<folder>/scr, virtual host on the project → /scr)');
    check(BasePath::detect($scr, []) === '/thu%20muc%20moi/scr',
        'B: no server variables (command line): the usual htdocs/<folder>/scr layout');
    check($apache('pages/products.php', '/a"<b>\'/../scr/pages/products.php') === '/a%22%3Cb%3E%27/scr',
        'B: odd characters are URL-encoded, ".." parts dropped — safe in HTML and Location headers');
    if (DIRECTORY_SEPARATOR === '\\') {
        check(BasePath::detect($scr, ['SCRIPT_FILENAME' => strtoupper($scr) . '/PAGES/PRODUCTS.PHP', 'SCRIPT_NAME' => '/thu muc moi/scr/pages/products.php']) === '/thu%20muc%20moi/scr',
            'B: Windows: path case does not matter');
    }
} finally {
    foreach (['index.php', 'pages/products.php', 'admin/index.php'] as $entry) @unlink($scr . '/' . $entry);
    foreach ([$scr . '/pages', $scr . '/admin', $scr, dirname($scr), $temp . '/htdocs', $temp] as $dir) @rmdir($dir);
}
check(!is_dir($temp), 'B: temporary folders removed');

// ---- C. This checkout: same URL as before phase 58.
check(APP_BASE_URL === '/' . FOLDER . '/scr' && Authenticate::BASE_URL === APP_BASE_URL,
    'C: in this folder APP_BASE_URL = /' . FOLDER . '/scr (unchanged)');

// ---- D. Install guide.
$guide = file_get_contents($root . '/docs/HUONG-DAN-CAI-DAT.md');
// The demo account table starts as placeholders ([EMAIL ADMIN] / [MẬT KHẨU]); the owner fills it in before handover.
check(str_contains($guide, '## 6. Tài khoản demo') && preg_match('/^\| Quản trị \(admin\) \| [^|]+ \| [^|]+ \|$/mu', $guide) === 1 && str_contains($guide, 'utf8mb4')
    && str_contains($guide, 'database-schema.sql') && str_contains($guide, 'backend/config/database.php') && str_contains($guide, 'Đổi tên thư mục')
    && str_contains(file_get_contents($root . '/README.md'), '(docs/HUONG-DAN-CAI-DAT.md)'),
    'D: docs/HUONG-DAN-CAI-DAT.md (DB, import, config, URL, demo account table, folder rename); README links it');

echo "Completed $checks phase 58 base URL checks.\n";
