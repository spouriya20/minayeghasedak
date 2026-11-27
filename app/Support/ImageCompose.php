<?php

namespace App\Support;

/**
 * ساخت تصویری که «دقیقاً» اندازه‌ی کادر یک جایگاه باشد، بدون کشیدگی و بدون بریدن بخشی از عکس.
 *
 * - اگر نسبت عکس تقریباً با کادر یکی باشد (اختلاف کمتر از ۲٪)، فقط کمی از لبه‌ها بریده می‌شود.
 * - در غیر این صورت کل عکس سالم وسط کادر می‌نشیند و جای خالی کادر با «نسخه‌ی محوشده‌ی خود همان عکس»
 *   پر می‌شود (نه نوار سفید یا سیاه)؛ پس کادر هیچ‌وقت به‌هم نمی‌ریزد.
 * - عکس هیچ‌وقت بزرگ‌تر از اندازه‌ی اصلی‌اش نمی‌شود (تار نمی‌شود، حجم فایل بی‌خود زیاد نمی‌شود).
 */
class ImageCompose
{
    private const NEAR_RATIO = 0.02;

    /** شفافیت (PNG) روی زمینه‌ی سفید صاف می‌شود تا پس‌زمینه‌ی محو سیاه نشود */
    public static function flatten($image)
    {
        $w = imagesx($image);
        $h = imagesy($image);

        $flat = imagecreatetruecolor($w, $h);
        imagealphablending($flat, true);
        imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $image, 0, 0, 0, 0, $w, $h);
        imagedestroy($image);

        return $flat;
    }

    /**
     * @param \GdImage $src  عکس مبدأ (قبلاً با flatten() صاف شده)
     * @return \GdImage      تصویر آماده‌ی ذخیره؛ اندازه‌اش نسبت $targetW:$targetH را دارد
     */
    public static function fill($src, int $targetW, int $targetH, bool $upscale = false, float $near = self::NEAR_RATIO)
    {
        $sw = imagesx($src);
        $sh = imagesy($src);

        $isNear = abs(($sw / $sh) / ($targetW / $targetH) - 1) <= $near;

        $scale = $isNear
            ? max($targetW / $sw, $targetH / $sh)
            : min($targetW / $sw, $targetH / $sh);

        // عکس کوچک: کادر هم‌نسبت کوچک می‌شود تا عکس بزرگ‌تر از اصل نشود
        if (! $upscale && $scale > 1) {
            $targetW = max(64, (int) round($targetW / $scale));
            $targetH = max(64, (int) round($targetH / $scale));
        }

        $canvas = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));

        if ($isNear) {
            self::copyCover($canvas, $src, $sw, $sh, $targetW, $targetH);

            return $canvas;
        }

        // ۱) زمینه: نسخه‌ی کوچک و پرکننده‌ی عکس، چند بار محو می‌شود و بعد بزرگ می‌شود
        $bgW = max(8, (int) round($targetW / 16));
        $bgH = max(8, (int) round($targetH / 16));
        $bg = imagecreatetruecolor($bgW, $bgH);
        imagealphablending($bg, true);
        imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255));
        self::copyCover($bg, $src, $sw, $sh, $bgW, $bgH);

        for ($i = 0; $i < 3; $i++) {
            imagefilter($bg, IMG_FILTER_GAUSSIAN_BLUR);
        }

        imagecopyresampled($canvas, $bg, 0, 0, 0, 0, $targetW, $targetH, $bgW, $bgH);
        imagedestroy($bg);

        // کمی روشن‌تر، تا حاشیه حالت «قاب نرم» داشته باشد و روی عکس غلبه نکند
        @imagefilter($canvas, IMG_FILTER_BRIGHTNESS, 16);

        // ۲) روی زمینه، کل عکس سالم و وسط‌چین
        $fg = min($targetW / $sw, $targetH / $sh);
        $nw = max(1, (int) round($sw * $fg));
        $nh = max(1, (int) round($sh * $fg));
        $x = (int) floor(($targetW - $nw) / 2);
        $y = (int) floor(($targetH - $nh) / 2);
        imagecopyresampled($canvas, $src, $x, $y, 0, 0, $nw, $nh, $sw, $sh);

        return $canvas;
    }

    /**
     * فقط کوچک‌کردن با حفظ نسبت واقعی عکس (بدون برش، بدون حاشیه، بدون کشیدگی).
     * ضلع بلندتر حداکثر $max می‌شود و عکس هیچ‌وقت بزرگ‌تر از اندازه‌ی اصلی نمی‌شود.
     */
    public static function inside($src, int $max)
    {
        $sw = imagesx($src);
        $sh = imagesy($src);
        $scale = min(1, $max / max($sw, $sh));
        $nw = max(1, (int) round($sw * $scale));
        $nh = max(1, (int) round($sh * $scale));

        $canvas = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($canvas, $src, 0, 0, 0, 0, $nw, $nh, $sw, $sh);

        return $canvas;
    }

    private static function copyCover($dst, $src, int $sw, int $sh, int $dw, int $dh): void
    {
        $ratio = $dw / $dh;

        if ($sw / $sh > $ratio) {
            $cropH = $sh;
            $cropW = (int) round($sh * $ratio);
        } else {
            $cropW = $sw;
            $cropH = (int) round($sw / $ratio);
        }

        $cropX = (int) floor(($sw - $cropW) / 2);
        $cropY = (int) floor(($sh - $cropH) / 2);

        imagecopyresampled($dst, $src, 0, 0, $cropX, $cropY, $dw, $dh, max(1, $cropW), max(1, $cropH));
    }
}
