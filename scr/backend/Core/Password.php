<?php
namespace MotoParts\App\Core;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// Rule for a new password (phase 39), shared by register and "Đổi mật khẩu": 6 to 64 characters (UTF-8), counted
// as the user sees them. password_hash (bcrypt) only reads 72 bytes, so a password over 72 bytes (only possible
// with many accented letters) is refused too. Signing in does not apply this rule (older passwords still work)
// and the hashing algorithm is unchanged.
final class Password
{
    public const MIN = 6;
    public const MAX = 64;
    public const MAX_BYTES = 72;
    public const HINT = 'Mật khẩu từ 6 đến 64 ký tự.';
    public const LENGTH_MESSAGE = 'Mật khẩu phải từ 6 đến 64 ký tự.';
    public const BYTES_MESSAGE = 'Mật khẩu quá dài, vui lòng dùng ít ký tự có dấu hơn hoặc rút ngắn mật khẩu.';
    public const CONFIRM_MESSAGE = 'Mật khẩu xác nhận không khớp.';
    public const INVALID_MESSAGE = 'Mật khẩu không hợp lệ.';

    // Throws \DomainException with the Vietnamese message; returns the password when it may be hashed.
    public static function validateNew(mixed $password, mixed $confirm): string
    {
        if (!is_string($password) || !mb_check_encoding($password, 'UTF-8') || str_contains($password, "\0")) {
            throw new \DomainException(self::INVALID_MESSAGE);
        }
        $length = mb_strlen($password, 'UTF-8');
        if ($length < self::MIN || $length > self::MAX) throw new \DomainException(self::LENGTH_MESSAGE);
        if (strlen($password) > self::MAX_BYTES) throw new \DomainException(self::BYTES_MESSAGE);
        if ($password !== $confirm) throw new \DomainException(self::CONFIRM_MESSAGE);
        return $password;
    }
}
