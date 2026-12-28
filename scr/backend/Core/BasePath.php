<?php
namespace MotoParts\App\Core;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// Phase 58: URL of the scr folder (for example "/cn-DA23TTA-...-php-master/scr"), worked out from where the folder
// sits, so the website keeps working when the project folder is copied under another name. The value only comes from
// server variables and the file system, never from the request; each path part is URL-encoded.
final class BasePath
{
    /** @param array|null $server server variables; null = $_SERVER of the current request (tests pass their own). */
    public static function detect(string $scrDir, ?array $server = null): string
    {
        $web = $server !== null || PHP_SAPI !== 'cli';
        $server ??= $_SERVER;
        $scr = self::normalize(realpath($scrDir) ?: $scrDir);

        // 1. The running entrypoint (index.php, pages/…, actions/…, admin/…) lies inside scr: strip its path inside scr
        //    from SCRIPT_NAME. Works under Apache (also with an Alias) and under PHP's built-in server.
        $file = (string) ($server['SCRIPT_FILENAME'] ?? '');
        $name = (string) ($server['SCRIPT_NAME'] ?? '');
        $filePath = $file !== '' ? realpath($file) : false;
        if ($web && $filePath !== false && $name !== '' && $name[0] === '/') {
            $filePath = self::normalize($filePath);
            if (self::startsWith($filePath, $scr . '/')) {
                $inside = substr($filePath, strlen($scr));
                if (strlen($name) > strlen($inside) && self::endsWith($name, $inside)) {
                    return self::encode(substr($name, 0, -strlen($inside)));
                }
            }
        }

        // 2. scr lies inside the document root (htdocs): the URL is its path below the document root.
        // (realpath('') would give the current folder, so an empty DOCUMENT_ROOT — command line — is skipped.)
        $docRoot = (string) ($server['DOCUMENT_ROOT'] ?? '');
        $root = $docRoot !== '' ? realpath($docRoot) : false;
        if ($root !== false) {
            $root = rtrim(self::normalize($root), '/');
            if (self::startsWith($scr, $root . '/')) return self::encode(substr($scr, strlen($root)));
        }

        // 3. Command line (tests, tools): the usual XAMPP layout htdocs/<project folder>/scr.
        return self::encode('/' . basename(dirname($scr)) . '/' . basename($scr));
    }

    private static function normalize(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/');
    }

    private static function encode(string $path): string
    {
        $parts = array_filter(explode('/', $path), static fn(string $part): bool => $part !== '' && $part !== '.' && $part !== '..');
        return $parts === [] ? '' : '/' . implode('/', array_map('rawurlencode', $parts));
    }

    private static function startsWith(string $haystack, string $needle): bool
    {
        // Windows paths are not case-sensitive.
        return DIRECTORY_SEPARATOR === '\\' ? stripos($haystack, $needle) === 0 : str_starts_with($haystack, $needle);
    }

    private static function endsWith(string $haystack, string $needle): bool
    {
        if (DIRECTORY_SEPARATOR !== '\\') return str_ends_with($haystack, $needle);
        return strcasecmp(substr($haystack, -strlen($needle)), $needle) === 0;
    }
}
