<?php
namespace MotoParts\App\Core;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// Phase 56: store contact details for the footer, read from backend/config/store.php. Values are returned raw;
// the view escapes them. Phone and email links are only built when the value is a real phone number / email
// (not a "[ĐIỀN ...]" placeholder), so a placeholder is shown as text without a broken tel:/mailto: link.
final class StoreInfo
{
    public static function contact(): array
    {
        require_once dirname(__DIR__) . '/config/store.php';
        $address = (string) \STORE_ADDRESS;
        $phone = (string) \STORE_PHONE;
        $email = (string) \STORE_EMAIL;
        $dial = preg_replace('/[^0-9+]/', '', $phone);
        return [
            'name' => (string) \STORE_NAME,
            'address' => $address,
            'phone' => $phone,
            'email' => $email,
            'hours' => (string) \STORE_HOURS,
            'phoneHref' => preg_match('/\A\+?[0-9]{8,15}\z/', $dial) ? 'tel:' . $dial : null,
            'emailHref' => filter_var($email, FILTER_VALIDATE_EMAIL) ? 'mailto:' . $email : null,
            'mapUrl' => $address !== '' && !self::placeholder($address)
                ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($address) : null,
        ];
    }

    // "[ĐIỀN ĐỊA CHỈ]" style values not yet replaced in the config file.
    public static function placeholder(string $value): bool
    {
        return (bool) preg_match('/\A\[ĐIỀN\b/u', trim($value));
    }
}
