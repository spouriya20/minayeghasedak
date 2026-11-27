<?php

namespace App\Support;

use App\Models\Poster;
use Illuminate\Support\Facades\Cache;

/**
 * جایگاه‌های پوستر سایت. برای اضافه‌کردن یک جایگاه جدید فقط یک خط به SLOTS اضافه کن
 * (صفحه‌ی مدیریت پوسترها در پنل ادمین خودکار آن را نشان می‌دهد) و در ویو بنویس:
 *
 *     @php $poster = \App\Support\PosterSlots::poster('slot_key'); @endphp
 *
 * w و h اندازه‌ی کادر آن جایگاه‌اند؛ هر عکسی که آپلود شود دقیقاً به همین اندازه درمی‌آید
 * (بدون کشیدگی و بدون بریدن، جای خالی با نسخه‌ی محوشده‌ی خود عکس پر می‌شود).
 */
class PosterSlots
{
    public const SLOTS = [
        'home_enamel' => [
            'label' => 'صفحه‌ی اصلی ← کاشی «میناکاری»',
            'hint'  => 'جایگزین عکس دسته‌ی میناکاری در بخش «دسته‌بندی آثار». اگر لینک نگذاری، به صفحه‌ی همان دسته می‌رود.',
            'w'     => 960,
            'h'     => 1200,
        ],
        'home_turquoise' => [
            'label' => 'صفحه‌ی اصلی ← کاشی «فیروزه‌کوبی»',
            'hint'  => 'جایگزین عکس دسته‌ی فیروزه‌کوبی در بخش «دسته‌بندی آثار». اگر لینک نگذاری، به صفحه‌ی همان دسته می‌رود.',
            'w'     => 960,
            'h'     => 1200,
        ],
        'auth_panel' => [
            'label' => 'صفحه‌ی ورود و کد تأیید ← گنبد کنار فرم',
            'hint'  => 'به‌جای نقش اسلیمی داخل گنبد پنل سرمه‌ای نمایش داده می‌شود. لینک ندارد.',
            'w'     => 600,
            'h'     => 720,
        ],
        'error_pages' => [
            'label' => 'صفحه‌های خطا (۴۰۴، ۵۰۰ و ...) ← گنبد بالای متن',
            'hint'  => 'به‌جای نقش اسلیمی گنبد بالای کد خطا نمایش داده می‌شود. لینک ندارد.',
            'w'     => 660,
            'h'     => 740,
        ],
    ];

    private const CACHE_KEY = 'posters.active';

    /** پوستر فعال یک جایگاه، یا null. نتیجه کش می‌شود و اگر دیتابیس در دسترس نباشد (مثلاً صفحه‌ی خطا) null برمی‌گردد. */
    public static function poster(string $slot): ?Poster
    {
        try {
            $all = Cache::remember(self::CACHE_KEY, 86400, function () {
                return Poster::where('is_active', true)->get()->keyBy('slot')->all();
            });

            return $all[$slot] ?? null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** بعد از هر تغییر در پنل ادمین صدا زده می‌شود */
    public static function forget(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable $e) {
            // مهم نیست
        }
    }
}
