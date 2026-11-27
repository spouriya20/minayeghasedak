<?php
 
namespace App\Support;
 
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use RuntimeException;
 
/**
 * پردازش عکس‌های آپلودی:
 *   ۱) تبدیل به WebP
 *   ۲) اصلاح چرخش عکس‌های موبایل (EXIF)
 *   ۳) کوچک‌کردن عکس‌های خیلی بزرگ (حداکثر ضلع ۲۴۰۰ پیکسل)
 *   ۴) چسباندن لوگو پایین سمت چپ، «داخل خودِ فایل»
 *
 * چون لوگو داخل پیکسل‌های فایل ذخیره می‌شود (نه با CSS روی عکس)، هر کسی عکس را
 * دانلود کند، لوگو همراهش هست.
 *
 * فایل لوگو: public/images/watermark.png (PNG با پس‌زمینه‌ی شفاف).
 * اگر این فایل وجود نداشته باشد، عکس فقط به WebP تبدیل می‌شود و لوگو نمی‌خورد.
 */
class ImageProcessor
{
    public const MAX_SIDE       = 2400;
    public const WEBP_QUALITY   = 85;
    public const WATERMARK_PATH = 'images/watermark.png'; // نسبت به پوشه‌ی public
 
    /**
     * اندازه و فاصله‌ی لوگو نسبت به عرض عکس (مثل لوگوی دستی روی «بشقاب میناکاری»):
     *   LOGO_WIDTH_RATIO = عرض لوگو ۱۴٪ عرض عکس (کوچک)
     *   MARGIN_RATIO     = فاصله از لبه‌ی چپ و پایین ۲٫۵٪ عرض عکس (تا حد ممکن در گوشه)
     */
    public const LOGO_WIDTH_RATIO = 0.14;
    public const MARGIN_RATIO     = 0.025;
 
    /**
     * نسبت عرض÷ارتفاع کادرهایی که عکس داخلشان با object-fit: cover (پرکردن و برش) نمایش داده می‌شود
     * و لوگو نباید در آن‌ها بریده شود:
     *   1 = تصویر مربعی کارت محصول در فروشگاه/صفحه‌ی اصلی و بندانگشتی‌ها
     * برای عکس مربع هیچ برشی پیش نمی‌آید و لوگو دقیقاً در گوشه می‌نشیند؛ فقط عکس‌های
     * پهن یا بلند (که کادر مربعی بخشی از لبه‌هایشان را می‌برد) لوگو را کمی به داخل می‌برند.
     * کادر گنبدی صفحه‌ی جزئیات (۵ به ۶) با object-position در CSS طوری تنظیم شده که
     * گوشه‌ی پایین‌چپ را نبرد، پس اینجا لازم نیست.
     */
    public const FRAME_RATIOS = [1];
 
    // حداکثر سهمی از هر سمت عکس که برای جا باز کردن به‌خاطر برش کادرها کنار می‌گذاریم
    private const MAX_SAFE_INSET = 0.22;
 
    /**
     * فایل آپلودشده را WebP می‌کند و داخل public/{directory} ذخیره می‌کند.
     * مسیر نسبی فایل ذخیره‌شده را برمی‌گرداند (مثلاً images/products/x.webp).
     *
     * اگر تبدیل به هر دلیلی شکست خورد (مثلاً GD فعال نبود یا فایل SVG بود)،
     * آپلود خراب نمی‌شود و فایل اصلی بدون تغییر ذخیره می‌شود.
     */
    public static function storeAsWebp(UploadedFile $file, string $directory, string $baseName, bool $watermark = true): string
    {
        $relativeDir = trim($directory, '/');
        $targetDir   = public_path($relativeDir);
 
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
 
        $relative = $relativeDir . '/' . $baseName . '.webp';
 
        try {
            self::convertFile($file->getRealPath(), public_path($relative), $watermark);
 
            return $relative;
        } catch (\Throwable $e) {
            report($e);
        }
 
        // راه جایگزین: فایل اصلی همان‌طور که هست ذخیره شود
        $fallbackName = $baseName . '.' . $file->getClientOriginalExtension();
        $file->move($targetDir, $fallbackName);
 
        return $relativeDir . '/' . $fallbackName;
    }
 
    /**
     * یک فایل عکس روی دیسک را به WebP تبدیل می‌کند (و در صورت درخواست لوگو می‌چسباند).
     * اگر شکست بخورد استثنا (Exception) می‌اندازد.
     */
    public static function convertFile(string $sourcePath, string $targetPath, bool $watermark = true): void
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            throw new RuntimeException('پسوند GD با پشتیبانی از WebP فعال نیست.');
        }
 
        $data = @file_get_contents($sourcePath);
        if ($data === false) {
            throw new RuntimeException('فایل عکس خوانده نشد: ' . $sourcePath);
        }
 
        $image = @imagecreatefromstring($data);
        unset($data);
 
        if (! $image) {
            throw new RuntimeException('فرمت عکس پشتیبانی نمی‌شود: ' . $sourcePath);
        }
 
        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
 
        $image = self::fixOrientation($image, $sourcePath);
        $image = self::limitSize($image);
 
        if ($watermark) {
            self::applyWatermark($image);
        }
 
        imagealphablending($image, false);
        imagesavealpha($image, true);
 
        if (! imagewebp($image, $targetPath, self::WEBP_QUALITY)) {
            throw new RuntimeException('ذخیره‌ی WebP ناموفق بود: ' . $targetPath);
        }
    }
 
    /**
     * عکس‌های موبایل اغلب «خوابیده» ذخیره می‌شوند و جهت درست داخل EXIF است.
     * GD آن را نمی‌خواند، پس اگر اینجا اصلاح نکنیم عکس چرخیده نمایش داده می‌شود.
     */
    private static function fixOrientation($image, string $sourcePath)
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }
 
        $exif = @exif_read_data($sourcePath);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
 
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
 
        if ($angle !== 0) {
            $rotated = imagerotate($image, $angle, 0);
            if ($rotated) {
                return $rotated;
            }
        }
 
        return $image;
    }
 
    /**
     * عکس‌های خیلی بزرگ (مثلاً ۶۰۰۰ پیکسلی دوربین) را کوچک می‌کند تا هم سایت سبک بماند
     * و هم حافظه‌ی PHP موقع پردازش پر نشود.
     */
    private static function limitSize($image)
    {
        $width  = imagesx($image);
        $height = imagesy($image);
        $longest = max($width, $height);
 
        if ($longest <= self::MAX_SIDE) {
            return $image;
        }
 
        $scale = self::MAX_SIDE / $longest;
        $newW  = (int) round($width * $scale);
        $newH  = (int) round($height * $scale);
 
        $resized = imagecreatetruecolor($newW, $newH);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagefilledrectangle($resized, 0, 0, $newW, $newH, imagecolorallocatealpha($resized, 0, 0, 0, 127));
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newW, $newH, $width, $height);
 
        return $resized;
    }
 
    /**
     * لوگو را پایین سمت چپ می‌چسباند: عرضش حدود ۱۴٪ عرض عکس (هیچ‌وقت بزرگ‌تر از
     * اندازه‌ی اصلی خود لوگو نمی‌شود تا تار نشود) و با فاصله‌ی ۲٫۵٪ از لبه‌ها.
     */
    private static function applyWatermark($image): void
    {
        $logoPath = public_path(self::WATERMARK_PATH);
 
        if (! is_file($logoPath)) {
            Log::warning('watermark: فایل لوگو پیدا نشد، لوگو نچسبید: ' . $logoPath);
 
            return;
        }
 
        $logo = @imagecreatefromstring((string) @file_get_contents($logoPath));
        if (! $logo) {
            Log::warning('watermark: فایل لوگو توسط GD خوانده نشد (فرمت یا فایل خراب): ' . $logoPath);
 
            return;
        }
 
        $width  = imagesx($image);
        $height = imagesy($image);
        $logoW  = imagesx($logo);
        $logoH  = imagesy($logo);
 
        if ($logoW < 1 || $logoH < 1) {
            Log::warning('watermark: ابعاد لوگو نامعتبر است.');
 
            return;
        }
 
        $targetW = (int) max(40, min(round($width * self::LOGO_WIDTH_RATIO), $logoW));
        $targetH = (int) round($logoH * $targetW / $logoW);
        $margin  = (int) max(8, round($width * self::MARGIN_RATIO));
 
        // کادرهای نمایش عکس (با cover) بخشی از لبه‌ها را می‌برند؛ لوگو را به‌اندازه‌ی بدترین
        // برش از گوشه‌ی پایین‌چپ به داخل می‌بریم تا در هیچ کادری بریده نشود.
        [$insetX, $insetY] = self::safeInsets($width, $height);
 
        $x = (int) round($width * $insetX) + $margin;
        $y = $height - (int) round($height * $insetY) - $targetH - $margin;
 
        // عکس خیلی کوچک یا جای ناکافی: لوگو را نچسبان
        if ($targetW > $width * 0.5 || $x + $targetW > $width || $y < 0) {
            Log::notice("watermark: عکس {$width}×{$height} برای لوگو کوچک است، نچسبید.");
 
            return;
        }
 
        $scaled = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($scaled, false);
        imagesavealpha($scaled, true);
        imagefilledrectangle($scaled, 0, 0, $targetW, $targetH, imagecolorallocatealpha($scaled, 0, 0, 0, 127));
        imagecopyresampled($scaled, $logo, 0, 0, 0, 0, $targetW, $targetH, $logoW, $logoH);
 
        // alphablending روشن یعنی قسمت‌های شفاف لوگو با عکس زیرش ترکیب می‌شوند
        imagealphablending($image, true);
        imagecopy($image, $scaled, $x, $y, 0, 0, $targetW, $targetH);
    }
 
    /**
     * بررسی سلامت فایل لوگو (برای دستور images:check-watermark).
     * اگر مشکلی نباشد null برمی‌گرداند، وگرنه توضیح مشکل را.
     */
    public static function watermarkProblem(): ?string
    {
        $path = public_path(self::WATERMARK_PATH);
 
        if (! is_file($path)) {
            return 'فایل لوگو در این مسیر پیدا نشد: ' . $path;
        }
 
        $logo = @imagecreatefromstring((string) @file_get_contents($path));
 
        if (! $logo) {
            return 'فایل هست ولی GD نمی‌تواند آن را به‌عنوان عکس بخواند (فرمت یا فایل خراب است): ' . $path;
        }
 
        return null;
    }
 
    /**
     * وقتی عکسی با نسبت a داخل کادری با نسبت f با cover نمایش داده می‌شود:
     *   - اگر عکس پهن‌تر از کادر باشد (a > f)، از چپ و راست هرکدام (1 - f/a)/2 عرض بریده می‌شود
     *   - اگر عکس بلندتر از کادر باشد (a < f)، از بالا و پایین هرکدام (1 - a/f)/2 ارتفاع بریده می‌شود
     * بدترین برش را بین همه‌ی کادرها (FRAME_RATIOS) برمی‌گرداند: [سهم افقی هر سمت، سهم عمودی هر سمت]
     */
    private static function safeInsets(int $width, int $height): array
    {
        $imageRatio = $width / max(1, $height);
        $insetX = 0.0;
        $insetY = 0.0;
 
        foreach (self::FRAME_RATIOS as $frame) {
            if ($imageRatio > $frame) {
                $insetX = max($insetX, (1 - $frame / $imageRatio) / 2);
            } elseif ($imageRatio < $frame) {
                $insetY = max($insetY, (1 - $imageRatio / $frame) / 2);
            }
        }
 
        return [
            min($insetX, self::MAX_SAFE_INSET),
            min($insetY, self::MAX_SAFE_INSET),
        ];
    }
}
 