<?php

namespace App\Support;

/**
 * ابزارهای پاک‌سازی ورودی کاربر: ارقام فارسی/عربی → لاتین، شماره موبایل، متن ساده.
 */
class Digits
{
    public static function toLatin($value): string
    {
        return strtr((string) $value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }

    /** فقط رقم‌ها (لاتین) */
    public static function onlyDigits($value): string
    {
        return preg_replace('/[^0-9]/', '', self::toLatin($value));
    }

    /** «+98 912 123 4567» و «۰۹۱۲۱۲۳۴۵۶۷» همه می‌شوند 09121234567 */
    public static function phone($value): string
    {
        $digits = self::onlyDigits($value);

        if (strpos($digits, '0098') === 0) {
            $digits = '0' . substr($digits, 4);
        } elseif (strpos($digits, '98') === 0 && strlen($digits) === 12) {
            $digits = '0' . substr($digits, 2);
        } elseif (strlen($digits) === 10 && strpos($digits, '9') === 0) {
            $digits = '0' . $digits;
        }

        return $digits;
    }

    /** متن ساده: تگ‌های HTML و کاراکترهای کنترلی حذف، فاصله‌ها یکدست و طول محدود می‌شود */
    public static function text($value, int $max = 255): string
    {
        $text = strip_tags((string) $value);
        $text = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text) ?? '';
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return trim(mb_substr($text, 0, $max));
    }
}
