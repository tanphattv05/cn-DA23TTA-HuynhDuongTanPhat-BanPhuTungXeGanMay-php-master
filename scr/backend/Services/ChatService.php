<?php
namespace MotoParts\App\Services;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// Chat input rules and JSON presentation; no SQL, request or HTML rendering.
final class ChatService
{
    public const MAX_LENGTH = 1000;
    public const STORE_NAME = 'Cửa hàng';

    public static function body($raw): string
    {
        if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) throw new \DomainException('Nội dung tin nhắn không hợp lệ.', 422);
        $text = str_replace(["\r\n", "\r"], "\n", $raw);
        // Drop control characters (keep newline/tab) and bidirectional override characters.
        $text = preg_replace('/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $text);
        $text = preg_replace("/\n{3,}/", "\n\n", preg_replace('/\A\s+|\s+\z/u', '', $text));
        if ($text === '') throw new \DomainException('Vui lòng nhập nội dung tin nhắn.', 422);
        if (mb_strlen($text, 'UTF-8') > self::MAX_LENGTH) throw new \DomainException('Tin nhắn tối đa ' . self::MAX_LENGTH . ' ký tự.', 422);
        return $text;
    }

    // Strict non-negative message ID from a query/post value.
    public static function messageId($value): ?int
    {
        if ($value === null || $value === '') return 0;
        if (!is_string($value) || !preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/', $value) || (int) $value > 2147483647) return null;
        return (int) $value;
    }

    public static function present(array $row, string $viewer, string $customerName = 'Khách hàng'): array
    {
        $fromStore = $row['sender_role'] === 'admin';
        $time = strtotime((string) $row['created_at']);
        return [
            'id' => (int) $row['id'],
            'from' => $fromStore ? 'admin' : 'customer',
            'mine' => $fromStore === ($viewer === 'admin'),
            // Admin identities are never exposed to customers.
            'name' => $fromStore ? self::STORE_NAME : ($viewer === 'customer' ? 'Bạn' : $customerName),
            'body' => (string) $row['body'],
            'time' => $time ? date('H:i d/m/Y', $time) : '',
        ];
    }

    public static function presentAll(array $rows, string $viewer, string $customerName = 'Khách hàng'): array
    {
        return array_map(static fn(array $row): array => self::present($row, $viewer, $customerName), $rows);
    }
}
