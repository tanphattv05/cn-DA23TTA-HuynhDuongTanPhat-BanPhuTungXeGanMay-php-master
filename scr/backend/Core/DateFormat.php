<?php
namespace MotoParts\App\Core;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// The one date format of the website (phase 36): dd/mm/yyyy, dd/mm/yyyy HH:mm (24 h), mm/yyyy, yyyy, in
// Asia/Ho_Chi_Minh (set in bootstrap.php). Display only: stored values are unchanged; views still escape.
// assets/js/date-input.js turns the native picker value into the same dd/mm/yyyy text.
final class DateFormat
{
    public const TIMEZONE = 'Asia/Ho_Chi_Minh';
    public const MISSING = '—';

    // Database "Y-m-d H:i:s" / "Y-m-d" string or DateTimeInterface → DateTimeImmutable (null if not a date).
    private static function value(\DateTimeInterface|string|null $value): ?\DateTimeImmutable
    {
        if ($value instanceof \DateTimeInterface) return \DateTimeImmutable::createFromInterface($value);
        $value = trim((string) $value);
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', '!Y-m-d'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $value, new \DateTimeZone(self::TIMEZONE));
            $errors = \DateTimeImmutable::getLastErrors();
            if ($date && (!$errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) return $date;
        }
        return null;
    }

    public static function date(\DateTimeInterface|string|null $value): string
    {
        return self::value($value)?->format('d/m/Y') ?? self::MISSING;
    }

    public static function dateTime(\DateTimeInterface|string|null $value): string
    {
        return self::value($value)?->format('d/m/Y H:i') ?? self::MISSING;
    }

    // "2026-11" (or a full date) → "11/2026".
    public static function month(\DateTimeInterface|string|null $value): string
    {
        if (is_string($value) && preg_match('/\A([0-9]{4})-([0-9]{2})\z/', trim($value), $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12) return $m[2] . '/' . $m[1];
        return self::value($value)?->format('m/Y') ?? self::MISSING;
    }

    // Current year, or the year of a date ("2026").
    public static function year(\DateTimeInterface|string|null $value = null): string
    {
        if ($value === null) return (new \DateTimeImmutable('now', new \DateTimeZone(self::TIMEZONE)))->format('Y');
        if (is_string($value) && preg_match('/\A[0-9]{4}\z/', trim($value))) return trim($value);
        return self::value($value)?->format('Y') ?? self::MISSING;
    }

    // Revenue report label: day "2026-11-21" → "21/11/2026", month "2026-11" → "11/2026", year "2026".
    public static function period(string $period, string $value): string
    {
        return match ($period) { 'day' => self::date($value), 'month' => self::month($value), 'year' => self::year($value), default => self::MISSING };
    }

    // Today (Asia/Ho_Chi_Minh) as "Y-m-d", or the first day of this month.
    public static function today(bool $firstOfMonth = false): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone(self::TIMEZONE)))->format($firstOfMonth ? 'Y-m-01' : 'Y-m-d');
    }

    // Typed date → "Y-m-d" for queries, or null. Accepts dd/mm/yyyy (one or two digits for day and month,
    // "1/2/2026") and yyyy-mm-dd (old links). The date must exist (31/02 is refused).
    public static function parseInput(string $input): ?string
    {
        $input = trim($input);
        if (preg_match('/\A([0-9]{1,2})\/([0-9]{1,2})\/([0-9]{4})\z/', $input, $m)) [$day, $month, $year] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        elseif (preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $input, $m)) [$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        else return null;
        if ($year < 1000 || !checkdate($month, $day, $year)) return null;
        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    // "Y-m-d" → "dd/mm/yyyy" for a date box and the filter links.
    public static function input(string $ymd): string
    {
        $date = self::parseInput($ymd);
        return $date === null ? $ymd : substr($date, 8, 2) . '/' . substr($date, 5, 2) . '/' . substr($date, 0, 4);
    }
}
