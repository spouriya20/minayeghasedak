<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * تبدیل تاریخ میلادی به شمسی (بدون نیاز به پکیج اضافه).
 * همه‌ی خروجی‌ها به وقت تهران تبدیل می‌شوند، حتی اگر منطقه‌ی زمانی برنامه UTC باشد.
 */
class Jalali
{
    private const TZ = 'Asia/Tehran';

    private const MONTHS = [
        1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور',
        7 => 'مهر', 8 => 'آبان', 9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
    ];

    private static function local(CarbonInterface $date): CarbonInterface
    {
        return $date->copy()->setTimezone(self::TZ);
    }

    /** 1405/08/21 14:35 */
    public static function format(CarbonInterface $date, bool $withTime = true): string
    {
        $local = self::local($date);
        [$jy, $jm, $jd] = self::fromGregorian((int) $local->format('Y'), (int) $local->format('n'), (int) $local->format('j'));

        $text = sprintf('%04d/%02d/%02d', $jy, $jm, $jd);

        return $withTime ? $text . ' ' . $local->format('H:i') : $text;
    }

    /** 21 آبان 1405 */
    public static function long(CarbonInterface $date): string
    {
        $local = self::local($date);
        [$jy, $jm, $jd] = self::fromGregorian((int) $local->format('Y'), (int) $local->format('n'), (int) $local->format('j'));

        return $jd . ' ' . self::MONTHS[$jm] . ' ' . $jy;
    }

    /** فقط ساعت به وقت تهران: 14:35 */
    public static function time(CarbonInterface $date): string
    {
        return self::local($date)->format('H:i');
    }

    /**
     * متن شمسی مثل «1405/09/01» یا «1405/09/01 14:30» (ارقام فارسی هم قبول است) را به Carbon (به منطقه‌ی زمانی برنامه) تبدیل می‌کند.
     * null = فرمت یا تاریخ نامعتبر. اگر ساعت نیامده باشد: ابتدای روز، یا با $endOfDay انتهای روز.
     */
    public static function parse(?string $input, bool $endOfDay = false): ?\Carbon\CarbonInterface
    {
        $input = trim(Digits::toLatin((string) $input));

        if ($input === '') {
            return null;
        }

        if (! preg_match('#^(\d{4})[/\-](\d{1,2})[/\-](\d{1,2})(?:\s+(\d{1,2}):(\d{2}))?$#', $input, $m)) {
            return null;
        }

        [$jy, $jm, $jd] = [(int) $m[1], (int) $m[2], (int) $m[3]];

        if ($jy < 1300 || $jy > 1600 || $jm < 1 || $jm > 12 || $jd < 1 || $jd > ($jm <= 6 ? 31 : 30)) {
            return null;
        }

        [$gy, $gm, $gd] = self::toGregorian($jy, $jm, $jd);

        $hour = isset($m[4]) ? (int) $m[4] : ($endOfDay ? 23 : 0);
        $minute = isset($m[5]) ? (int) $m[5] : ($endOfDay ? 59 : 0);

        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return \Illuminate\Support\Carbon::create($gy, $gm, $gd, $hour, $minute, 0, self::TZ)->setTimezone(config('app.timezone'));
    }

    /** @return array{0:int,1:int,2:int} */
    public static function toGregorian(int $jy, int $jm, int $jd): array
    {
        $jy += 1595;
        $days = -355668 + (365 * $jy) + intdiv($jy, 33) * 8 + intdiv(($jy % 33) + 3, 4) + $jd
            + ($jm < 7 ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);

        $gy = 400 * intdiv($days, 146097);
        $days %= 146097;

        if ($days > 36524) {
            $days--;
            $gy += 100 * intdiv($days, 36524);
            $days %= 36524;

            if ($days >= 365) {
                $days++;
            }
        }

        $gy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $gy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        $gd = $days + 1;
        $leap = (($gy % 4 === 0 && $gy % 100 !== 0) || $gy % 400 === 0) ? 29 : 28;
        $monthDays = [0, 31, $leap, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];

        $gm = 1;
        while ($gm < 13 && $gd > $monthDays[$gm]) {
            $gd -= $monthDays[$gm];
            $gm++;
        }

        return [$gy, $gm, $gd];
    }

    /** @return array{0:int,1:int,2:int} */
    public static function fromGregorian(int $gy, int $gm, int $gd): array
    {
        $offsets = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = $gm > 2 ? $gy + 1 : $gy;

        $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $offsets[$gm - 1];

        $jy = -1595 + (33 * intdiv($days, 12053));
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }

        return [$jy, $jm, $jd];
    }
}