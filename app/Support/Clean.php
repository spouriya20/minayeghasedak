<?php

namespace App\Support;

/**
 * پاک‌سازی متن ورودی کاربر قبل از ذخیره.
 *
 * خروجی Blade ({{ }}) همیشه escape می‌شود، ولی متن مخرب نباید اصلاً در دیتابیس ذخیره شود:
 * ممکن است بعداً جایی (ایمیل، فاکتور، خروجی اکسل، پیامک، {!! !!}) بدون escape استفاده شود.
 */
class Clean
{
    /** تک‌خطی: تگ‌ها حذف، کاراکترهای کنترلی/جهت‌دهی مخفی حذف، فاصله‌ها یکی می‌شوند */
    public static function text($value, int $max = 255): string
    {
        $value = is_scalar($value) ? (string) $value : '';
        $value = strip_tags($value);
        $value = self::stripInvisible($value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';

        return mb_substr(trim($value), 0, $max);
    }

    /** چندخطی: مثل text ولی خط‌های جدید می‌مانند (حداکثر دو خط خالی پشت‌سرهم) */
    public static function multiline($value, int $max = 1000): string
    {
        $value = is_scalar($value) ? (string) $value : '';
        $value = strip_tags($value);
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = self::stripInvisible($value, true);
        $value = preg_replace("/[ \t]+/u", ' ', $value) ?? '';
        $value = preg_replace("/\n{3,}/", "\n\n", $value) ?? '';

        return mb_substr(trim($value), 0, $max);
    }

    private static function stripInvisible(string $value, bool $keepNewlines = false): string
    {
        // کاراکترهای کنترلی، صفر-عرض و جهت‌دهی مخفی (RLO/LRO و ...) که برای فریب دادن متن استفاده می‌شوند.
        // نیم‌فاصله (U+200C) عمداً می‌ماند چون در فارسی لازم است.
        $pattern = $keepNewlines
            ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{200B}\x{200D}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u'
            : '/[\x00-\x1F\x7F\x{200B}\x{200D}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u';

        return preg_replace($pattern, '', $value) ?? '';
    }
}
