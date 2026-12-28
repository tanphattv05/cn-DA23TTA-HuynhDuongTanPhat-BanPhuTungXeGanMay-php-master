<?php
namespace MotoParts\App\Core;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// Display codes for the other records, in the same style as the order code (OrderCode, "DH000082"): a prefix
// plus the ID padded with zeros to 6 digits. KH = khách hàng, SP = sản phẩm, DM = danh mục, HX = hãng xe,
// DX = dòng xe. Display only: database columns, IDs and URLs (customer-detail.php?id=3) are unchanged.
// IDs above 999999 keep all their digits. Views still escape as before.
final class RecordCode
{
    public const CUSTOMER = 'KH';
    public const PRODUCT = 'SP';
    public const CATEGORY = 'DM';
    public const BRAND = 'HX';
    public const MODEL = 'DX';
    private const PREFIXES = [self::CUSTOMER, self::PRODUCT, self::CATEGORY, self::BRAND, self::MODEL];
    private const MAX_ID = 2147483647; // signed INT id columns

    public static function format(string $prefix, int $id): string
    {
        if (!in_array($prefix, self::PREFIXES, true)) throw new \InvalidArgumentException('Tiền tố mã không hợp lệ.');
        return $prefix . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    public static function customer(int $id): string { return self::format(self::CUSTOMER, $id); }
    public static function product(int $id): string { return self::format(self::PRODUCT, $id); }
    public static function category(int $id): string { return self::format(self::CATEGORY, $id); }
    public static function brand(int $id): string { return self::format(self::BRAND, $id); }
    public static function model(int $id): string { return self::format(self::MODEL, $id); }

    // A code typed by a person → the ID: parse('KH', 'KH000003'), 'kh3', 'KH 3' → 3. Another prefix, plain digits,
    // letters after the digits, ID 0 or an ID larger than an INT → null.
    public static function parse(string $prefix, string $q): ?int
    {
        if (!in_array($prefix, self::PREFIXES, true)) return null;
        if (!preg_match('/\A\s*' . $prefix . '\s*([0-9]{1,20})\s*\z/i', $q, $match)) return null;
        $digits = ltrim($match[1], '0');
        if ($digits === '' || strlen($digits) > 10 || (float) $digits > self::MAX_ID) return null;
        return (int) $digits;
    }
}
