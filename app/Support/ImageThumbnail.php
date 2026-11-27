<?php

namespace App\Support;

/**
 * از عکس اصلی هر محصول، چند نسخه‌ی WebP می‌سازد که هرکدام «دقیقاً اندازه‌ی کادر یک جایگاه» است
 * (با GD، بدون پکیج اضافه). عکس اصلی دست‌نخورده می‌ماند.
 *
 *   thumb    ۱:۱ (۷۲۰×۷۲۰)    کارت‌های فروشگاه و صفحه‌ی اصلی، بندانگشتی گالری، جستجو، سبد، لیست ادمین
 *   portrait ۵:۶ (۴۸۰×۵۷۶)    کارت «آثار مشابه»
 *   medium   ۵:۶ (۱۰۰۰×۱۲۰۰)  عکس اصلی گالری صفحه‌ی محصول، اثر منتخب، داستان، هیرو
 *   zoom     ۵:۶ (۱۶۰۰×۱۹۲۰)  زوم موس و لایت‌باکس موبایل (فقط وقت نیاز لود می‌شود)
 *   detail / detailzoom  نسبت واقعی خود عکس (فقط کوچک می‌شود)؛ گالری صفحه‌ی جزئیات محصول
 *
 * هر نسخه با ImageCompose ساخته می‌شود: عکس کشیده نمی‌شود، بریده نمی‌شود و کادر همیشه پر است
 * (جای خالی با نسخه‌ی محوشده‌ی خود عکس پر می‌شود). چون نسبت فایل با نسبت کادر یکی است،
 * مرورگر هم چیزی را برش نمی‌دهد و فقط اندازه‌ی لازم دانلود می‌شود (سرعت بهتر).
 *
 * قرارداد مسیر (بدون ستون جدید در دیتابیس):
 *   images/products/foo-123.webp → images/products/{thumbs|portrait|medium|zoom}/foo-123.webp
 */
class ImageThumbnail
{
    public const VARIANTS = [
        // near: عکس‌هایی که نسبتشان تا ۱۵٪ با کادر فرق دارد (مثلاً ۴:۵ تا ۵:۴) فقط کمی از لبه‌ها بریده می‌شوند، نه نوار محو
        'thumb'    => ['dir' => 'images/products/thumbs',   'w' => 720,  'h' => 720,  'quality' => 80, 'near' => 0.15],
        'portrait' => ['dir' => 'images/products/portrait', 'w' => 480,  'h' => 576,  'quality' => 78, 'near' => 0.15],
        'medium'   => ['dir' => 'images/products/medium',   'w' => 1000, 'h' => 1200, 'quality' => 82],
        'zoom'     => ['dir' => 'images/products/zoom',     'w' => 1600, 'h' => 1920, 'quality' => 80],
        // صفحه‌ی جزئیات محصول: نسبت واقعی خود عکس حفظ می‌شود (بدون حاشیه، بدون برش)؛
        // کادر گالری هم با همین نسبت ساخته می‌شود (ProductImage::detail_ratio)
        'detail'     => ['dir' => 'images/products/detail',     'max' => 1200, 'quality' => 82, 'mode' => 'inside'],
        'detailzoom' => ['dir' => 'images/products/detailzoom', 'max' => 1900, 'quality' => 80, 'mode' => 'inside'],
    ];

    // سازگاری با کدهای قبلی که از این ثابت استفاده می‌کردند
    public const DIR = 'images/products/thumbs';

    /** مسیر (نسبت به public/) یک نسخه از عکس */
    public static function pathFor(string $imagePath, string $variant = 'thumb'): string
    {
        $config = self::VARIANTS[$variant] ?? self::VARIANTS['thumb'];

        return $config['dir'] . '/' . pathinfo($imagePath, PATHINFO_FILENAME) . '.webp';
    }

    /** فقط یک نسخه را می‌سازد و مسیرش را برمی‌گرداند؛ اگر نشد null */
    public static function make(string $imagePath, string $variant = 'thumb'): ?string
    {
        $image = self::load($imagePath);

        if ($image === null) {
            return null;
        }

        $result = self::render($image, $imagePath, $variant);
        imagedestroy($image);

        return $result;
    }

    /**
     * همه‌ی نسخه‌ها را می‌سازد (عکس اصلی فقط یک بار باز می‌شود).
     * خروجی: ['thumb' => مسیر|null, 'portrait' => ..., 'medium' => ..., 'zoom' => ...]
     */
    public static function makeAll(string $imagePath): array
    {
        $result = array_fill_keys(array_keys(self::VARIANTS), null);

        $image = self::load($imagePath);

        if ($image === null) {
            return $result;
        }

        foreach (array_keys(self::VARIANTS) as $variant) {
            $result[$variant] = self::render($image, $imagePath, $variant);
        }

        imagedestroy($image);

        return $result;
    }

    /** همه‌ی نسخه‌های یک عکس (اگر وجود داشتند) پاک می‌شوند */
    public static function delete(string $imagePath): void
    {
        foreach (array_keys(self::VARIANTS) as $variant) {
            $path = public_path(self::pathFor($imagePath, $variant));

            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * عکس اصلی را باز می‌کند (با اصلاح چرخش EXIF) و روی زمینه‌ی سفید صاف می‌کند.
     * null اگر GD/WebP فعال نبود یا فایل خراب بود.
     */
    protected static function load(string $imagePath)
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $source = public_path($imagePath);

        if (! is_file($source)) {
            return null;
        }

        $info = @getimagesize($source);

        if (! $info) {
            return null;
        }

        // باز کردن عکس‌های بزرگ در GD حافظه‌ی زیادی می‌خواهد (عرض × ارتفاع × ۴ بایت)
        @ini_set('memory_limit', '512M');

        [$width, $height, $type] = $info;

        if ($width * $height > 36000000) {
            return null;
        }

        switch ($type) {
            case IMAGETYPE_JPEG:
                $image = @imagecreatefromjpeg($source);
                break;
            case IMAGETYPE_PNG:
                $image = @imagecreatefrompng($source);
                break;
            case IMAGETYPE_WEBP:
                $image = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false;
                break;
            case IMAGETYPE_GIF:
                $image = @imagecreatefromgif($source);
                break;
            default:
                return null;
        }

        if (! $image) {
            return null;
        }

        // عکس‌های موبایل گاهی با «چرخش EXIF» ذخیره می‌شوند (فایل‌های قدیمیِ غیر WebP)
        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($source);
            $angle = [3 => 180, 6 => -90, 8 => 90][is_array($exif) ? ($exif['Orientation'] ?? 1) : 1] ?? 0;

            if ($angle !== 0) {
                $rotated = imagerotate($image, $angle, 0);

                if ($rotated) {
                    $image = $rotated;
                }
            }
        }

        if (function_exists('imagepalettetotruecolor')) {
            @imagepalettetotruecolor($image);
        }

        return ImageCompose::flatten($image);
    }

    /** یک نسخه را از عکس بازشده می‌سازد و روی دیسک می‌نویسد */
    protected static function render($image, string $imagePath, string $variant): ?string
    {
        $config = self::VARIANTS[$variant] ?? null;

        if ($config === null) {
            return null;
        }

        $canvas = ($config['mode'] ?? 'fill') === 'inside'
            ? ImageCompose::inside($image, $config['max'])
            : ImageCompose::fill($image, $config['w'], $config['h'], false, (float) ($config['near'] ?? 0.02));

        $relative = self::pathFor($imagePath, $variant);
        $absolute = public_path($relative);

        if (! is_dir(dirname($absolute))) {
            @mkdir(dirname($absolute), 0755, true);
        }

        $ok = @imagewebp($canvas, $absolute, $config['quality']);
        imagedestroy($canvas);

        return $ok ? $relative : null;
    }
}
