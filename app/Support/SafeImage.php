<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * ذخیره‌ی امن عکس آپلودشده.
 *
 * چرا؟ ذخیره با پسوندی که کاربر خودش فرستاده (getClientOriginalExtension) خطرناک است:
 * فایلی مثل shell.php که محتوایش یک عکس معتبر + کد PHP است، از اعتبارسنجی «image» رد می‌شود و
 * با پسوند .php داخل public ذخیره می‌شود، یعنی اجرای کد دلخواه روی سرور.
 *
 * این کلاس فایل را اصلاً «کپی» نمی‌کند: عکس را با GD باز می‌کند (اگر عکس واقعی نباشد باز نمی‌شود)،
 * بازسازی پیکسل‌به‌پیکسل می‌کند (هر کد پنهان داخل فایل از بین می‌رود)، اندازه‌اش را متناسب می‌کند
 * و با نام تصادفی و پسوند ثابت .webp ذخیره می‌کند. اطلاعات EXIF (مثل موقعیت جغرافیایی) هم حذف می‌شود.
 *
 * گزینه‌ها ($options):
 *   width, height : ابعاد هدف (پیکسل)
 *   fit           : 'inside' = کل عکس داخل کادر می‌ماند، بدون برش و بدون کشیدگی (پیش‌فرض)
 *                   'cover'  = کادر دقیقاً پر می‌شود، از وسط (یا focus) برش می‌خورد، بدون کشیدگی
 *                   'pad'    = کادر دقیقاً پر می‌شود، کل عکس سالم می‌ماند و جای خالی با نسخه‌ی محوشده‌ی خود عکس پر می‌شود
 *   focus_x/y     : نقطه‌ی تمرکز برش برای cover، عدد ۰ تا ۱ (پیش‌فرض ۰٫۵ = وسط)
 *   quality       : کیفیت WebP (پیش‌فرض ۸۲)
 *   upscale       : اگر true باشد عکس کوچک‌تر از هدف بزرگ می‌شود (پیش‌فرض false)
 */
class SafeImage
{
    private const MAX_PIXELS = 36000000; // ۳۶ مگاپیکسل؛ بالاتر از این حافظه‌ی GD را پر می‌کند

    /** @return string|null مسیر نسبت به public/ ، یا null اگر فایل عکس معتبر نبود */
    public static function store(UploadedFile $file, string $dir, string $prefix, array $options = []): ?string
    {
        if (! function_exists('imagecreatetruecolor') || ! function_exists('imagewebp')) {
            return null;
        }

        $dir = trim(str_replace('\\', '/', $dir), '/');

        if ($dir === '' || str_contains($dir, '..')) {
            return null;
        }

        $source = $file->getRealPath();

        if (! $source || ! is_file($source)) {
            return null;
        }

        $info = @getimagesize($source);

        if (! $info) {
            return null;
        }

        [$width, $height, $type] = $info;

        $allowed = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF];

        if (! in_array($type, $allowed, true) || $width < 1 || $height < 1 || $width * $height > self::MAX_PIXELS) {
            return null;
        }

        @ini_set('memory_limit', '512M');

        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG  => @imagecreatefrompng($source),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            IMAGETYPE_GIF  => @imagecreatefromgif($source),
            default        => false,
        };

        if (! $image) {
            return null;
        }

        if (function_exists('imagepalettetotruecolor')) {
            @imagepalettetotruecolor($image);
        }

        // عکس‌های موبایل با «چرخش EXIF» ذخیره می‌شوند؛ قبل از حذف EXIF چرخش را اعمال می‌کنیم
        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($source);
            $orientation = is_array($exif) ? ($exif['Orientation'] ?? 1) : 1;
            $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

            if ($angle !== 0) {
                $rotated = imagerotate($image, $angle, 0);

                if ($rotated) {
                    $image = $rotated;
                }
            }
        }

        if (($options['fit'] ?? 'inside') === 'pad') {
            // «کادر دقیق»: کل عکس سالم می‌ماند و جای خالی با نسخه‌ی محوشده‌ی خود عکس پر می‌شود (ImageCompose)
            $canvas = ImageCompose::fill(
                ImageCompose::flatten($image),
                (int) ($options['width'] ?? 1200),
                (int) ($options['height'] ?? 1200),
                (bool) ($options['upscale'] ?? false)
            );
        } else {
            $srcW = imagesx($image);
            $srcH = imagesy($image);

            [$dstW, $dstH, $cropX, $cropY, $cropW, $cropH] = self::plan($srcW, $srcH, $options);

            $canvas = imagecreatetruecolor($dstW, $dstH);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, imagecolorallocatealpha($canvas, 255, 255, 255, 127));
            imagecopyresampled($canvas, $image, 0, 0, $cropX, $cropY, $dstW, $dstH, $cropW, $cropH);
        }

        $safePrefix = preg_replace('/[^A-Za-z0-9_-]/', '', $prefix) ?: 'img';
        $name = $safePrefix . '-' . time() . '-' . Str::lower(Str::random(8)) . '.webp';
        $relative = $dir . '/' . $name;
        $absolute = public_path($relative);

        if (! is_dir(dirname($absolute))) {
            @mkdir(dirname($absolute), 0755, true);
        }

        $ok = @imagewebp($canvas, $absolute, (int) ($options['quality'] ?? 82));

        imagedestroy($image);
        imagedestroy($canvas);

        return $ok ? $relative : null;
    }

    /**
     * فقط فایل‌هایی که زیر پوشه‌ی مجاز هستند پاک می‌شوند، تا یک مقدار دستکاری‌شده در دیتابیس
     * نتواند باعث حذف فایل دیگری شود.
     */
    public static function delete(?string $relative, string $allowedDir): void
    {
        if (! $relative) {
            return;
        }

        $relative = str_replace('\\', '/', $relative);
        $allowedDir = trim(str_replace('\\', '/', $allowedDir), '/') . '/';

        if (! str_starts_with($relative, $allowedDir) || str_contains($relative, '..')) {
            return;
        }

        $path = public_path($relative);

        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * ابعاد نهایی و ناحیه‌ی برش را حساب می‌کند.
     * @return array{0:int,1:int,2:int,3:int,4:int,5:int} [عرض‌هدف، ارتفاع‌هدف، x برش، y برش، عرض برش، ارتفاع برش]
     */
    private static function plan(int $srcW, int $srcH, array $options): array
    {
        $maxW = (int) ($options['width'] ?? 1600);
        $maxH = (int) ($options['height'] ?? 1600);
        $fit = $options['fit'] ?? 'inside';
        $upscale = (bool) ($options['upscale'] ?? false);

        if ($fit === 'cover') {
            $scale = max($maxW / $srcW, $maxH / $srcH);

            if (! $upscale && $scale > 1) {
                // عکس کوچک‌تر از کادر است: نسبت کادر را حفظ می‌کنیم ولی بزرگ نمی‌کنیم
                $ratio = $maxW / $maxH;
                $dstW = (int) min($srcW, round($srcH * $ratio));
                $dstH = (int) round($dstW / $ratio);
            } else {
                $dstW = $maxW;
                $dstH = $maxH;
            }

            $ratio = $dstW / $dstH;

            if ($srcW / $srcH > $ratio) {
                $cropH = $srcH;
                $cropW = (int) round($srcH * $ratio);
            } else {
                $cropW = $srcW;
                $cropH = (int) round($srcW / $ratio);
            }

            $fx = min(1, max(0, (float) ($options['focus_x'] ?? 0.5)));
            $fy = min(1, max(0, (float) ($options['focus_y'] ?? 0.5)));
            $cropX = (int) round(($srcW - $cropW) * $fx);
            $cropY = (int) round(($srcH - $cropH) * $fy);

            return [max(1, $dstW), max(1, $dstH), $cropX, $cropY, max(1, $cropW), max(1, $cropH)];
        }

        // inside: کل عکس می‌ماند
        $scale = min($maxW / $srcW, $maxH / $srcH);

        if (! $upscale) {
            $scale = min(1, $scale);
        }

        return [
            max(1, (int) round($srcW * $scale)),
            max(1, (int) round($srcH * $scale)),
            0,
            0,
            $srcW,
            $srcH,
        ];
    }
}
