<?php
 
namespace App\Console\Commands;
 
use App\Models\ProductImage;
use App\Support\ImageProcessor;
use App\Support\ImageThumbnail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
 
/**
 * عکس‌های محصولی که قبل از این سیستم آپلود شده‌اند (JPG/PNG بدون لوگو) را
 * به WebP تبدیل می‌کند و لوگو را روی آن‌ها می‌چسباند.
 *
 * اجرا:
 *   php artisan images:convert-existing --dry-run   (فقط نشان می‌دهد چه می‌شود، چیزی تغییر نمی‌کند)
 *   php artisan images:convert-existing             (اجرای واقعی)
 *
 * ایمنی:
 *   - فایل اصلی حذف نمی‌شود؛ به storage/app/image-backups منتقل می‌شود.
 *   - عکس‌هایی که از قبل .webp هستند رد می‌شوند. چون همه‌ی عکس‌های جدید هم WebP و
 *     دارای لوگو هستند، اجرای دوباره‌ی دستور هرگز لوگو را دوبار نمی‌چسباند.
 */
class ConvertExistingImages extends Command
{
    protected $signature = 'images:convert-existing
                            {--dry-run : فقط گزارش بده، چیزی را تغییر نده}
                            {--no-watermark : فقط به WebP تبدیل کن، لوگو نچسبان}';
 
    protected $description = 'تبدیل عکس‌های قدیمی محصولات به WebP و چسباندن لوگوی فروشگاه (با نگه‌داشتن نسخه‌ی پشتیبان)';
 
    public function handle(): int
    {
        $dryRun        = (bool) $this->option('dry-run');
        $withWatermark = ! $this->option('no-watermark');
        $backupRoot    = storage_path('app/image-backups');
 
        if ($withWatermark && ! is_file(public_path(ImageProcessor::WATERMARK_PATH))) {
            $this->error('فایل لوگو پیدا نشد: public/' . ImageProcessor::WATERMARK_PATH);
            $this->line('اول لوگوی شفاف (PNG) را با همین نام در public/images بگذارید، یا با --no-watermark فقط تبدیل به WebP را انجام دهید.');
 
            return self::FAILURE;
        }
 
        $converted = 0;
        $skipped   = 0;
        $failed    = 0;
 
        foreach (ProductImage::orderBy('id')->get() as $image) {
            $relative = $image->image_path;
 
            if (! $relative) {
                $skipped++;
                continue;
            }
 
            if (strtolower(pathinfo($relative, PATHINFO_EXTENSION)) === 'webp') {
                $skipped++;
                continue;
            }
 
            $source = public_path($relative);
 
            if (! is_file($source)) {
                $this->warn("فایل پیدا نشد (رد شد): {$relative}");
                $failed++;
                continue;
            }
 
            $newRelative = preg_replace('/\.[^.\/]+$/', '', $relative) . '.webp';
            $target      = public_path($newRelative);
 
            if (is_file($target)) {
                $this->warn("فایل مقصد از قبل وجود دارد (رد شد): {$newRelative}");
                $failed++;
                continue;
            }
 
            if ($dryRun) {
                $this->line("[آزمایشی] {$relative}  →  {$newRelative}");
                $converted++;
                continue;
            }
 
            try {
                // ۱) فایل جدید ساخته می‌شود (اگر شکست بخورد هیچ چیز تغییر نکرده)
                ImageProcessor::convertFile($source, $target, $withWatermark);
 
                // ۲) نسخه‌های کوچک قدیمی پاک می‌شوند (از روی فایل اصلی قدیمی شناخته می‌شوند)
                try {
                    ImageThumbnail::delete($relative);
                } catch (\Throwable $e) {
                    report($e);
                }
 
                // ۳) دیتابیس به فایل جدید اشاره می‌کند
                $image->update(['image_path' => $newRelative]);
 
                // ۴) فایل اصلی قدیمی به پوشه‌ی پشتیبان می‌رود (حذف نمی‌شود)
                $backupPath = $backupRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                File::ensureDirectoryExists(dirname($backupPath));
                File::move($source, $backupPath);
 
                // ۵) نسخه‌های کوچک از روی فایل جدید (با لوگو) ساخته می‌شوند
                try {
                    ImageThumbnail::makeAll($newRelative);
                } catch (\Throwable $e) {
                    report($e);
                }
 
                $this->info("تبدیل شد: {$relative}  →  {$newRelative}");
                $converted++;
            } catch (\Throwable $e) {
                report($e);
                $this->error("شکست خورد ({$relative}): " . $e->getMessage());
                $failed++;
            }
        }
 
        $this->newLine();
        $this->line(($dryRun ? 'پیش‌بینی' : 'نتیجه') . ": {$converted} عکس تبدیل" . ($dryRun ? ' می‌شود' : ' شد')
            . "، {$skipped} عکس رد شد (از قبل WebP)، {$failed} مورد مشکل‌دار.");
 
        if (! $dryRun && $converted > 0) {
            $this->line('نسخه‌های اصلی قدیمی در ' . $backupRoot . ' نگه‌داری شده‌اند.');
        }
 
        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
 