<?php
 
namespace App\Console\Commands;
 
use App\Support\ImageProcessor;
use Illuminate\Console\Command;
 
/**
 * اگر لوگو روی عکس‌ها نمی‌افتد، این دستور دلیلش را نشان می‌دهد:
 *   php artisan images:check-watermark
 *
 * فایل لوگو را بررسی می‌کند و یک عکس آزمایشی (خاکستری) با لوگو می‌سازد
 * که در مرورگر می‌توانید ببینید: /images/watermark-test.webp
 */
class CheckWatermark extends Command
{
    protected $signature = 'images:check-watermark';
 
    protected $description = 'بررسی فایل لوگو (watermark) و ساخت یک عکس آزمایشی';
 
    public function handle(): int
    {
        $path = public_path(ImageProcessor::WATERMARK_PATH);
        $this->line('مسیر مورد انتظار لوگو: ' . $path);
 
        $problem = ImageProcessor::watermarkProblem();
 
        if ($problem !== null) {
            $this->error($problem);
            $this->line('نکته‌ی ویندوز: اگر پسوندها پنهان‌اند، ممکن است اسم فایل در واقع watermark.png.png باشد.');
            $this->line('با این دستور فایل‌های پوشه را ببینید:  dir public\\images');
 
            return self::FAILURE;
        }
 
        [$logoW, $logoH] = getimagesize($path);
        $this->info("فایل لوگو سالم است ({$logoW}×{$logoH} پیکسل).");
 
        // عکس آزمایشی ۱۲۰۰×۹۰۰ با پس‌زمینه‌ی خاکستری متوسط، تا هم لوگوی روشن و هم تیره دیده شود
        $source = tempnam(sys_get_temp_dir(), 'wm') . '.png';
        $canvas = imagecreatetruecolor(1200, 900);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 128, 128, 128));
        imagepng($canvas, $source);
 
        $target = public_path('images/watermark-test.webp');
 
        try {
            ImageProcessor::convertFile($source, $target, true);
        } catch (\Throwable $e) {
            $this->error('ساخت عکس آزمایشی شکست خورد: ' . $e->getMessage());
 
            return self::FAILURE;
        } finally {
            @unlink($source);
        }
 
        $this->info('عکس آزمایشی ساخته شد. در مرورگر باز کنید:  /images/watermark-test.webp');
        $this->line('لوگو باید پایین سمت چپ دیده شود. اگر دیده نمی‌شود، آخرین خط‌های storage/logs/laravel.log را بخوانید.');
 
        return self::SUCCESS;
    }
}
 