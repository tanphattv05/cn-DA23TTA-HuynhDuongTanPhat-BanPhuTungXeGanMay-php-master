<?php
namespace MotoParts\App\Core;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// Vietnamese mobile number (phase 39): exactly 10 digits starting with 0. Every form that saves a phone number
// (register, profile, address book, checkout) calls normalize(); values already stored are shown as they are.
final class Phone
{
    public const MESSAGE = 'Số điện thoại phải gồm đúng 10 chữ số và bắt đầu bằng số 0, ví dụ: 0912345678.';
    public const HINT = 'Nhập 10 chữ số, ví dụ: 0912345678.';
    // HTML pattern of the normalized value (the browser adds ^…$).
    public const PATTERN = '0[0-9]{9}';

    // Spaces, dots and dashes are dropped; "+84" or "84" followed by 9 digits becomes "0" + those digits.
    // Returns "0xxxxxxxxx" or null when the result is not 10 digits starting with 0.
    public static function normalize(string $value): ?string
    {
        if (!mb_check_encoding($value, 'UTF-8')) return null;
        $digits = preg_replace('/[\s.\-]+/u', '', $value);
        if (preg_match('/\A\+?84([0-9]{9})\z/', $digits, $match)) $digits = '0' . $match[1];
        return preg_match('/\A0[0-9]{9}\z/', $digits) ? $digits : null;
    }
}
