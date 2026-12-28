<?php
namespace MotoParts\App\Core;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// The one order code shown to customers and Admin: "DH" + the order ID padded with zeros to 6 digits
// ("DH000082"). Display only: the database column, the IDs and the URLs (order-detail.php?id=82) are
// unchanged. IDs above 999999 keep all their digits ("DH1234567"). Views still escape as before.
final class OrderCode
{
    public const PREFIX = 'DH';
    private const MAX_ID = 2147483647; // don_hang.id is a signed INT

    public static function format(int $id): string
    {
        return self::PREFIX . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    // An order code typed by a person → the order ID: "DH000082", "dh82", "DH 82" and the old "#82" → 82.
    // Anything else (plain digits, "DH", "DHabc", "82x", "", ID 0 or larger than an INT) → null.
    public static function parse(string $q): ?int
    {
        if (!preg_match('/\A\s*(?:DH\s*|#\s*)([0-9]{1,20})\s*\z/i', $q, $match)) return null;
        $digits = ltrim($match[1], '0');
        if ($digits === '' || strlen($digits) > 10 || (float) $digits > self::MAX_ID) return null;
        return (int) $digits;
    }
}
