<?php
 
namespace App\Support;
 
/**
 * مقدار تنظیمات «واتساپ» (social_whatsapp) ممکنه یک لینک کامل (wa.me/...) یا فقط یک شماره باشه.
 * این کلاس هر دو حالت رو به لینک قابل‌استفاده تبدیل می‌کنه و برای لینک‌هایی که از «متن آماده»
 * پشتیبانی می‌کنن (wa.me و api.whatsapp.com) پیشوند ساخت پیام آماده رو می‌ده.
 */
class WhatsApp
{
    /**
     * لینک قابل‌استفاده‌ی واتساپ؛ اگه تنظیمات خالی یا نامعتبر بود null
     */
    public static function normalize(?string $raw): ?string
    {
        $raw = trim((string) $raw);
 
        if ($raw === '' || $raw === '#') {
            return null;
        }
 
        // لینک کامل (wa.me، api.whatsapp.com، wa.link و ...)
        if (preg_match('#^https?://#i', $raw)) {
            $parts = parse_url($raw);
            $host = strtolower(preg_replace('/^www\./', '', $parts['host'] ?? ''));
 
            // «https://wa.me» بدون شماره، مقدار پیش‌فرضِ تنظیمات بوده یعنی هنوز شماره‌ای ثبت نشده
            if ($host === 'wa.me' && trim($parts['path'] ?? '', '/') === '') {
                return null;
            }
 
            return $raw;
        }
 
        // در غیر این صورت یک شماره‌ی تلفن فرض می‌شه (ارقام فارسی/عربی هم قبول)
        $raw = strtr($raw, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
 
        $digits = preg_replace('/\D+/', '', $raw);
 
        if ($digits === null || $digits === '') {
            return null;
        }
 
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);            // 0098912... → 98912...
        } elseif (str_starts_with($digits, '0')) {
            $digits = '98' . substr($digits, 1);     // 0912... → 98912...
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            $digits = '98' . $digits;                // 912... → 98912...
        }
 
        return 'https://wa.me/' . $digits;
    }
 
    /**
     * پیشوندی که با چسباندن «متنِ URL-encode‌شده» به انتهاش، لینک پیام آماده ساخته می‌شه
     * (مثلاً https://wa.me/98912...?text=). اگه لینک از متن آماده پشتیبانی نکنه
     * (مثل لینک کوتاه wa.link) null برمی‌گردونه و باید خود لینک استفاده بشه.
     */
    public static function textPrefix(?string $raw): ?string
    {
        $url = self::normalize($raw);
 
        if ($url === null) {
            return null;
        }
 
        $parts = parse_url($url);
        $host = strtolower(preg_replace('/^www\./', '', $parts['host'] ?? ''));
 
        if (! in_array($host, ['wa.me', 'api.whatsapp.com'], true)) {
            return null;
        }
 
        // اگه لینک از قبل پارامتر text داشت، حذفش می‌کنیم تا دوبار نیاد
        parse_str($parts['query'] ?? '', $query);
        unset($query['text']);
 
        $base = ($parts['scheme'] ?? 'https') . '://' . $parts['host'] . ($parts['path'] ?? '');
        $queryString = http_build_query($query);
 
        return $base . '?' . ($queryString !== '' ? $queryString . '&' : '') . 'text=';
    }
}
 