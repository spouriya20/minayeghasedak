<?php

namespace App\Support;

use App\Models\StoreSetting;

/**
 * تنها منبع لوگوی سایت.
 *
 * لوگو همیشه همان «لوگوی هدر» است که ادمین در تنظیمات ← اطلاعات فروشگاه آپلود کرده (کلید store_logo).
 * هر صفحه‌ای که لوگو لازم دارد (ورود، خطاها، فاکتور و ...) باید فقط از همین‌جا بخواند:
 *
 *     <img src="{{ \App\Support\SiteLogo::url() }}" alt="">
 *
 * اگر دیتابیس در دسترس نباشد (مثلاً خود خطا از دیتابیس باشد) یا فایل روی دیسک نباشد، لوگوی پیش‌فرض برمی‌گردد.
 */
class SiteLogo
{
    public const DEFAULT = 'assets/assets/photo/logo2.png';

    private static ?string $cached = null;

    /** مسیر نسبت به public/ */
    public static function path(): string
    {
        if (self::$cached !== null) {
            return self::$cached;
        }

        $path = self::DEFAULT;

        try {
            $stored = StoreSetting::where('key', 'store_logo')->value('value');

            $stored = is_string($stored) ? trim($stored) : '';

            if ($stored !== '' && (str_starts_with($stored, 'http') || is_file(public_path(ltrim($stored, '/'))))) {
                $path = ltrim($stored, '/');

                if (str_starts_with($stored, 'http')) {
                    $path = $stored;
                }
            }
        } catch (\Throwable $e) {
            // بی‌صدا: لوگوی پیش‌فرض می‌ماند
        }

        return self::$cached = $path;
    }

    /** آدرس کامل برای src */
    public static function url(): string
    {
        $path = self::path();

        return str_starts_with($path, 'http') ? $path : asset($path);
    }
}
