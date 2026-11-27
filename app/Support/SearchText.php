<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * کمک‌کننده‌ی جستجوی فارسی.
 *
 * دو مشکل جستجوی ساده‌ی LIKE را حل می‌کند:
 *  ۱) «ي» و «ك» عربی با «ی» و «ک» فارسی یکی حساب می‌شوند، ارقام عربی/فارسی لاتین می‌شوند
 *     و نیم‌فاصله و کشیده (ـ) نادیده گرفته می‌شود؛ هم روی متن کاربر هم روی ستون دیتابیس.
 *  ۲) کاراکترهای ویژه‌ی LIKE (% و _) در متن کاربر escape می‌شوند تا کاربر نتواند الگوی دلخواه بسازد.
 *
 * جستجو روی نام محصول، کد کالا (sku) و نام دسته انجام می‌شود و هر کلمه‌ی جستجو باید جایی پیدا شود.
 */
class SearchText
{
    private const ZWNJ = "\u{200C}";

    /** متن جستجو را یکدست می‌کند (حداکثر ۶۰ حرف) */
    public static function normalize(string $text): string
    {
        $text = strip_tags($text);
        $text = strtr($text, [
            'ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک', 'ة' => 'ه',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        // نیم‌فاصله، کشیده، اعراب و کاراکترهای نامرئی
        $text = preg_replace('/[\x{200C}\x{200B}\x{200D}\x{200E}\x{200F}\x{FEFF}\x{0640}\x{064B}-\x{065F}]/u', '', $text) ?? '';
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return mb_substr(trim($text), 0, 60);
    }

    /** escape کاراکترهای ویژه‌ی LIKE؛ کاراکتر escape همان «!» است (ESCAPE '!') */
    public static function escapeLike(string $text): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text);
    }

    /** عبارت SQL که یک ستون را با همان قاعده‌ی normalize یکدست می‌کند (سازگار با SQLite و MySQL) */
    private static function sqlNormalized(string $column): string
    {
        return "REPLACE(REPLACE(REPLACE(REPLACE({$column}, 'ي', 'ی'), 'ك', 'ک'), '" . self::ZWNJ . "', ''), 'ى', 'ی')";
    }

    /**
     * شرط جستجو را روی کوئری محصولات اعمال می‌کند.
     * جدول products باید همان جدول اصلی کوئری باشد.
     */
    public static function apply(Builder $query, string $term, bool $withDescription = false): Builder
    {
        $term = self::normalize($term);

        if ($term === '') {
            return $query;
        }

        $words = array_slice(preg_split('/\s+/u', $term) ?: [], 0, 5);

        foreach ($words as $word) {
            if ($word === '') {
                continue;
            }

            $like = '%' . self::escapeLike($word) . '%';

            $query->where(function ($group) use ($like, $withDescription) {
                $group->whereRaw(self::sqlNormalized('products.name') . " LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("products.sku LIKE ? ESCAPE '!'", [$like])
                    ->when($withDescription, function ($q) use ($like) {
                        $q->orWhereRaw(self::sqlNormalized('products.description') . " LIKE ? ESCAPE '!'", [$like]);
                    })
                    ->orWhereHas('category', function ($category) use ($like) {
                        $category->whereRaw(self::sqlNormalized('categories.name') . " LIKE ? ESCAPE '!'", [$like]);
                    });
            });
        }

        return $query;
    }
}
