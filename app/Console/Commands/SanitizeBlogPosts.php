<?php

namespace App\Console\Commands;

use App\Models\BlogPost;
use App\Support\HtmlSanitizer;
use Illuminate\Console\Command;

class SanitizeBlogPosts extends Command
{
    protected $signature = 'blog:sanitize {--dry-run : فقط نشان بده چه مقاله‌هایی تغییر می‌کنند، ذخیره نکن}';

    protected $description = 'محتوای همه‌ی مقاله‌های بلاگ را با لیست سفید HTML پاک‌سازی می‌کند (حذف اسکریپت و کد مخرب)';

    public function handle(): int
    {
        $changed = 0;
        $total = 0;

        BlogPost::orderBy('id')->chunkById(50, function ($posts) use (&$changed, &$total) {
            foreach ($posts as $post) {
                $total++;
                $clean = HtmlSanitizer::clean($post->content);

                if ($clean === trim((string) $post->content)) {
                    continue;
                }

                $changed++;
                $this->line('تغییر می‌کند: #' . $post->id . ' ' . $post->title);

                if (! $this->option('dry-run')) {
                    $post->content = $clean;
                    $post->save();
                }
            }
        });

        $this->info("بررسی‌شده: {$total} | تغییرکرده: {$changed}" . ($this->option('dry-run') ? ' (آزمایشی، چیزی ذخیره نشد)' : ''));

        return self::SUCCESS;
    }
}
