<?php
 
namespace App\Console\Commands;
 
use App\Models\ProductImage;
use App\Support\ImageThumbnail;
use Illuminate\Console\Command;
 
class GenerateProductThumbnails extends Command
{
    protected $signature = 'images:thumbnails {--force : برای عکس‌هایی که نسخه‌های کوچک‌شده دارن هم دوباره بساز}';
 
    protected $description = 'برای عکس‌های فعلی محصولات، نسخه‌های کوچک‌شده‌ی WebP (thumb برای کارت‌ها و medium برای گالری) می‌سازه';
 
    public function handle(): int
    {
        if (! function_exists('imagewebp')) {
            $this->error('GD با پشتیبانی WebP روی این PHP فعال نیست؛ اول extension=gd رو فعال کن.');
 
            return self::FAILURE;
        }
 
        $images = ProductImage::orderBy('id')->get();
        $made = 0;
        $skipped = 0;
        $failed = 0;
 
        $bar = $this->output->createProgressBar($images->count());
        $bar->start();
 
        foreach ($images as $image) {
            $path = (string) $image->image_path;
 
            // لینک خارجی یا مسیر خالی: چیزی برای کوچک‌کردن نیست
            if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                $skipped++;
                $bar->advance();
                continue;
            }
 
            // اگه همه‌ی نسخه‌ها (thumb و medium) از قبل ساخته شده بودن، رد می‌شه
            $missing = false;
            foreach (array_keys(ImageThumbnail::VARIANTS) as $variant) {
                if (! is_file(public_path(ImageThumbnail::pathFor($path, $variant)))) {
                    $missing = true;
                }
            }
 
            if (! $missing && ! $this->option('force')) {
                $skipped++;
                $bar->advance();
                continue;
            }
 
            try {
                $variants = ImageThumbnail::makeAll($path);
                $result = ! in_array(null, $variants, true);
            } catch (\Throwable $e) {
                $result = false;
            }
 
            $result ? $made++ : $failed++;
            $bar->advance();
        }
 
        $bar->finish();
        $this->newLine(2);
        $this->info("ساخته‌شده: {$made} | ردشده (از قبل بود یا لینک خارجی): {$skipped} | ناموفق: {$failed}");
 
        return self::SUCCESS;
    }
}
 