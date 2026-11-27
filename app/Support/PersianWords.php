<?php

namespace App\Support;

/**
 * نوشتن عدد به حروف فارسی (برای «مبلغ به حروف» در فاکتور).
 */
class PersianWords
{
    private const ONES = ['', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه', 'ده', 'یازده', 'دوازده',
        'سیزده', 'چهارده', 'پانزده', 'شانزده', 'هفده', 'هجده', 'نوزده'];

    private const TENS = [2 => 'بیست', 3 => 'سی', 4 => 'چهل', 5 => 'پنجاه', 6 => 'شصت', 7 => 'هفتاد', 8 => 'هشتاد', 9 => 'نود'];

    private const HUNDREDS = [1 => 'صد', 2 => 'دویست', 3 => 'سیصد', 4 => 'چهارصد', 5 => 'پانصد', 6 => 'ششصد', 7 => 'هفتصد', 8 => 'هشتصد', 9 => 'نهصد'];

    private const SCALES = ['', 'هزار', 'میلیون', 'میلیارد', 'هزار میلیارد'];

    public static function number(int $n): string
    {
        if ($n === 0) {
            return 'صفر';
        }

        if ($n < 0) {
            return 'منفی ' . self::number(-$n);
        }

        $groups = [];
        $i = 0;

        while ($n > 0) {
            $chunk = $n % 1000;
            if ($chunk > 0) {
                $words = self::threeDigits($chunk);
                $groups[] = self::SCALES[$i] !== '' ? $words . ' ' . self::SCALES[$i] : $words;
            }
            $n = intdiv($n, 1000);
            $i++;
        }

        return implode(' و ', array_reverse($groups));
    }

    public static function toman(int $amount): string
    {
        return self::number($amount) . ' تومان';
    }

    private static function threeDigits(int $n): string
    {
        $parts = [];

        if ($n >= 100) {
            $parts[] = self::HUNDREDS[intdiv($n, 100)];
            $n %= 100;
        }

        if ($n >= 20) {
            $parts[] = self::TENS[intdiv($n, 10)];
            $n %= 10;
        }

        if ($n > 0) {
            $parts[] = self::ONES[$n];
        }

        return implode(' و ', $parts);
    }
}
