<?php
 
namespace App\Support;
 
/**
 * مقدار تنظیمات «ایتا» (social_eitaa) ممکنه یک لینک کامل (https://eitaa.com/نام‌کاربری)
 * یا فقط نام‌کاربری (با @ یا بدون @) باشه؛ این کلاس هر دو رو به لینک قابل‌استفاده تبدیل می‌کنه.
 */
class Eitaa
{
    /**
     * لینک ایتا؛ اگه تنظیمات خالی یا نامعتبر بود null
     */
    public static function url(?string $raw): ?string
    {
        $raw = trim((string) $raw);
 
        if ($raw === '' || $raw === '#') {
            return null;
        }
 
        // لینک کامل
        if (preg_match('#^https?://#i', $raw)) {
            // لینک نسخه‌ی وب (web.eitaa.com/#@name) به لینک استاندارد eitaa.com/name تبدیل می‌شه
            if (preg_match('#^https?://web\.eitaa\.com/?\#@?([A-Za-z0-9_]{3,})#i', $raw, $m)) {
                return 'https://eitaa.com/' . $m[1];
            }
 
            return $raw;
        }
 
        // eitaa.com/name یا @name یا name
        $raw = preg_replace('#^(www\.)?eitaa\.com/#i', '', $raw);
        $username = ltrim(trim((string) $raw), '@');
 
        // نام‌کاربری ایتا: حروف انگلیسی، عدد و زیرخط
        if (! preg_match('/^[A-Za-z0-9_]{3,}$/', $username)) {
            return null;
        }
 
        return 'https://eitaa.com/' . $username;
    }
}
 