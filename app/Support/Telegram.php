<?php
 
namespace App\Support;
 
/**
 * مقدار تنظیمات «تلگرام» (social_telegram) ممکنه یک لینک کامل (https://t.me/نام‌کاربری)
 * یا فقط نام‌کاربری (با @ یا بدون @) باشه؛ این کلاس هر دو رو به لینک قابل‌استفاده تبدیل می‌کنه.
 */
class Telegram
{
    /**
     * لینک تلگرام؛ اگه تنظیمات خالی یا نامعتبر بود null
     */
    public static function url(?string $raw): ?string
    {
        $raw = trim((string) $raw);
 
        if ($raw === '' || $raw === '#') {
            return null;
        }
 
        // لینک کامل (t.me، telegram.me و ...): همون‌طور که هست
        if (preg_match('#^https?://#i', $raw)) {
            return $raw;
        }
 
        // t.me/name یا telegram.me/name یا @name یا name
        $raw = preg_replace('#^(www\.)?(t\.me|telegram\.me)/#i', '', $raw);
        $username = ltrim(trim((string) $raw), '@');
 
        // نام‌کاربری تلگرام: ۵ تا ۳۲ کاراکتر، حروف انگلیسی، عدد و زیرخط
        if (! preg_match('/^[A-Za-z0-9_]{5,32}$/', $username)) {
            return null;
        }
 
        return 'https://t.me/' . $username;
    }
}
 