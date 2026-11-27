<?php

namespace App\Console\Commands;

use App\Support\ShopSettings;
use Illuminate\Console\Command;

class SecurityCheck extends Command
{
    protected $signature = 'security:check';

    protected $description = 'تنظیمات امنیتی سایت (محیط، نشست، کوکی، پرداخت، فایل‌های حساس) را بررسی و گزارش می‌دهد';

    private int $fails = 0;
    private int $warns = 0;

    public function handle(): int
    {
        $production = app()->environment('production');

        $this->line('');
        $this->info('بررسی امنیتی سایت — محیط فعلی: ' . app()->environment());
        $this->line(str_repeat('-', 70));

        // ---- محیط و کلید ----
        $this->check('APP_DEBUG خاموش باشد', ! config('app.debug'), $production ? 'fail' : 'warn', 'در سرور واقعی حتماً APP_DEBUG=false (وگرنه خطاها اطلاعات حساس نشان می‌دهند)');
        $this->check('APP_ENV برابر production باشد', $production, 'warn', 'روی سرور واقعی APP_ENV=production بگذارید');
        $this->check('APP_KEY تنظیم شده و قوی است', strlen((string) config('app.key')) >= 32, 'fail', 'php artisan key:generate (فقط یک بار، پیش از راه‌اندازی)');
        $this->check('APP_URL با https شروع شود', str_starts_with((string) config('app.url'), 'https://'), $production ? 'fail' : 'warn', 'روی هاست واقعی APP_URL=https://دامنه‌ی-شما');

        // ---- نشست و کوکی ----
        $this->check('کوکی نشست فقط روی HTTPS (SESSION_SECURE_COOKIE=true)', (bool) config('session.secure'), $production ? 'fail' : 'warn', 'در .env سرور: SESSION_SECURE_COOKIE=true');
        $this->check('کوکی نشست HttpOnly', (bool) config('session.http_only'), 'fail', 'SESSION_HTTP_ONLY=true');
        $this->check('SameSite کوکی = lax (نه none/strict)', config('session.same_site') === 'lax', 'warn', 'SESSION_SAME_SITE=lax (strict بازگشت از درگاه را خراب می‌کند)');
        $this->check('نشست رمزنگاری شود (SESSION_ENCRYPT=true)', (bool) config('session.encrypt'), 'warn', 'در .env: SESSION_ENCRYPT=true');
        $this->check('مدت نشست معقول (≤ ۱۲۰ دقیقه)', (int) config('session.lifetime') <= 120, 'warn', 'SESSION_LIFETIME=120');

        // ---- پایگاه داده ----
        $this->check('پایگاه داده‌ی تولید، SQLite نباشد', ! ($production && config('database.default') === 'sqlite'), 'warn', 'برای پرداخت واقعی و کاربران هم‌زمان MySQL/MariaDB بهتر است');

        // ---- پرداخت ----
        $merchant = (string) config('shop.zarinpal.merchant_id');
        $this->check('مرچنت‌کد زرین‌پال در .env تنظیم شده', (bool) preg_match('/^[0-9a-fA-F\-]{36}$/', $merchant), $production ? 'fail' : 'warn', 'ZARINPAL_MERCHANT_ID را در .env سرور بگذارید');
        $this->check('حالت آزمایشی زرین‌پال در سرور واقعی خاموش است', ! ($production && config('shop.zarinpal.sandbox')), 'fail', 'ZARINPAL_SANDBOX=false');
        foreach (ShopSettings::BNPL_KEYS as $key) {
            if (ShopSettings::bnplEnabled($key)) {
                $this->check("اطلاعات اتصال $key کامل است (چون فعال شده)", ShopSettings::bnplConfigured($key), 'fail', 'کلیدهای .env این درگاه را کامل کنید یا آن را در پنل خاموش کنید');
            }
        }

        // ---- فایل‌های حساس ----
        $this->check('فایل .env داخل پوشه‌ی public نیست', ! file_exists(public_path('.env')), 'fail', 'فایل .env باید فقط ریشه‌ی پروژه باشد، نه public');
        foreach (['phpinfo.php', 'info.php', 'test.php', 'adminer.php', 'database.sqlite'] as $risky) {
            $this->check("public/$risky وجود ندارد", ! file_exists(public_path($risky)), 'fail', "فایل $risky را از public پاک کنید");
        }
        $this->check('پوشه‌ی storage و bootstrap/cache قابل نوشتن است', is_writable(storage_path()) && is_writable(base_path('bootstrap/cache')), 'warn', 'دسترسی نوشتن را درست کنید (بدون 777)');

        // ---- لاگ ----
        $this->check('لاگ روی single/daily است (نه stderr عمومی)', in_array(config('logging.default'), ['single', 'daily', 'stack'], true), 'warn', 'LOG_CHANNEL را بررسی کنید');

        $this->line(str_repeat('-', 70));
        $this->line("خطاهای مهم: {$this->fails}   |   هشدارها: {$this->warns}");
        $this->line('یادآوری: به‌صورت دوره‌ای «composer audit» را اجرا کنید تا آسیب‌پذیری پکیج‌ها دیده شود.');

        return $this->fails > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function check(string $title, bool $ok, string $level, string $hint): void
    {
        if ($ok) {
            $this->line("  <fg=green>[ OK ]</>   $title");

            return;
        }

        if ($level === 'fail') {
            $this->fails++;
            $this->line("  <fg=red>[خطا]</>   $title");
        } else {
            $this->warns++;
            $this->line("  <fg=yellow>[هشدار]</> $title");
        }

        $this->line("           ← $hint");
    }
}
