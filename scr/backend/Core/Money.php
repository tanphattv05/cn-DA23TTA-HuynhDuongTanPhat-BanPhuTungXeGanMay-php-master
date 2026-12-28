<?php
namespace MotoParts\App\Core;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// The one money format of the website (storefront and Admin): "350.000 ₫" — dot as thousands separator,
// no decimals (rounded half away from zero), a no-break space (U+00A0), then "₫" (U+20AB). "0 ₫",
// "-50.000 ₫". Display only: amounts, the database and calculations are unchanged; views still escape
// as before. assets/js/money.js produces the same text for prices updated in the browser.
final class Money
{
    public const SYMBOL = "\u{00A0}\u{20AB}";

    public static function format(int|float|string $amount): string
    {
        if (is_string($amount)) $amount = trim($amount);
        if (!is_numeric($amount)) throw new \InvalidArgumentException('Số tiền phải là số.');
        $rounded = round((float) $amount, 0, PHP_ROUND_HALF_UP);
        if ($rounded == 0) $rounded = 0.0; // never "-0 ₫"
        return number_format($rounded, 0, ',', '.') . self::SYMBOL;
    }

    // Largest price the products table accepts (DECIMAL(12,2), whole đồng only).
    public const MAX = 9999999999;

    // Price typed in Admin → whole đồng, or null when it is not one. Accepted (phase 35.1): "320000",
    // "320.000", "1.250.000", "320,000", "320 000" (any spaces, U+00A0), "320.000 ₫", "320000đ", "VNĐ"/"VND",
    // and the stored form "320000.00" / "320000,00" (zero decimals only). Refused: other decimals
    // ("320000.5", "3.20"), wrong groups ("32.00.000"), signs, letters, empty, more than MAX.
    public static function parse(string $input): ?int
    {
        $text = (string) preg_replace('/[\s\x{00A0}]+|vnđ|vnd|₫|đ/iu', '', trim($input));
        $plain = '\d+(?:[.,]0{1,2})?';
        $dots = '\d{1,3}(?:\.\d{3})+(?:,0{1,2})?';
        $commas = '\d{1,3}(?:,\d{3})+(?:\.0{1,2})?';
        if (!preg_match('/\A(?:' . $plain . '|' . $dots . '|' . $commas . ')\z/', $text)) return null;
        // Drop the zero decimals, then the group separators.
        $digits = ltrim(str_replace(['.', ','], '', (string) preg_replace('/[.,]0{1,2}\z/', '', $text)), '0');
        if ($digits === '') return 0;
        if (strlen($digits) > strlen((string) self::MAX) || (int) $digits > self::MAX) return null;
        return (int) $digits;
    }

    // Value shown in an Admin price box: the stored price with dots ("320.000"), which parse() reads back.
    // A legacy price with real decimals is shown as stored, so saving never rounds it silently.
    public static function input(string $stored): string
    {
        $stored = trim($stored);
        if (!preg_match('/\A(\d+)(?:\.0+)?\z/', $stored, $match)) return $stored;
        return number_format((float) $match[1], 0, ',', '.');
    }
}
