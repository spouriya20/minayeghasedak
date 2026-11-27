<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Ippanel\Client;

/**
 * عیب‌یابی ارسال پیامک: دقیقاً همان کاری را می‌کند که صفحه‌ی ورود می‌کند، ولی علت خطا را نشان می‌دهد.
 *
 *   php artisan sms:test 09123456789
 *
 * توجه: یک پیامک واقعی (با کد 12345) به همان شماره ارسال می‌شود.
 */
class SmsTest extends Command
{
    protected $signature = 'sms:test {phone : شماره‌ی موبایل، مثل 09123456789}';

    protected $description = 'ارسال یک پیامک آزمایشی با پترن ورود و نمایش دقیق علت خطا (IPPanel)';

    public function handle(): int
    {
        $phone = preg_replace('/\D/', '', (string) $this->argument('phone'));

        if (! preg_match('/^09[0-9]{9}$/', (string) $phone)) {
            $this->error('شماره باید با 09 شروع شود و 11 رقم باشد.');

            return self::FAILURE;
        }

        $this->info('۱) تنظیمات services.ippanel (مقدارهای محرمانه نمایش داده نمی‌شوند):');
        $config = (array) config('services.ippanel', []);

        if (! $config) {
            $this->error('   بخش ippanel در config/services.php پیدا نشد.');
        }

        foreach ($config as $key => $value) {
            $show = in_array($key, ['otp_pattern_code', 'sender_number'], true) ? (string) $value : '(پر است)';
            $this->line('   - ' . $key . ': ' . (filled($value) ? $show : '*** خالی است ***'));
        }

        $this->newLine();
        $this->info('۲) ارسال به ' . $phone . ' ...');

        try {
            $client = app(Client::class);

            $response = $client->sendPattern(
                config('services.ippanel.otp_pattern_code'),
                config('services.ippanel.sender_number'),
                '+98' . ltrim($phone, '0'),
                ['code' => '12345']
            );

            $this->line('   موفق؟ ' . ($response->isSuccessful() ? 'بله' : 'خیر'));
            $this->line('   پیام درگاه: ' . $response->getMessage());

            foreach (['getStatus', 'getStatusCode', 'getCode', 'getData'] as $method) {
                if (method_exists($response, $method)) {
                    $this->line('   ' . $method . ': ' . json_encode($response->{$method}(), JSON_UNESCAPED_UNICODE));
                }
            }

            if ($response->isSuccessful()) {
                $this->info('پیامک ارسال شد؛ مشکل از ارسال نیست.');

                return self::SUCCESS;
            }

            $this->hint((string) $response->getMessage());
        } catch (\Throwable $e) {
            $this->error('   استثنا: ' . get_class($e));
            $this->error('   ' . $e->getMessage());
            $this->hint($e->getMessage());
        }

        return self::FAILURE;
    }

    private function hint(string $message): void
    {
        $m = mb_strtolower($message);
        $this->newLine();
        $this->warn('راهنمای احتمالی:');

        if (str_contains($m, 'curl error 60') || str_contains($m, 'ssl certificate')) {
            $this->line(' • گواهی SSL ویندوز/Laragon: فایل cacert.pem را دانلود و curl.cainfo را در php.ini تنظیم کنید.');
        } elseif (str_contains($m, 'could not resolve') || str_contains($m, 'timed out') || str_contains($m, 'connection')) {
            $this->line(' • ارتباط اینترنتی/DNS یا فیلترشکن/VPN مشکل دارد؛ دسترسی به آدرس IPPanel را در مرورگر امتحان کنید.');
        } elseif (str_contains($m, 'unauthor') || str_contains($m, 'token') || str_contains($m, 'api') || str_contains($m, 'key')) {
            $this->line(' • کلید API (token) در .env اشتباه یا منقضی است.');
        } elseif (str_contains($m, 'ip') || str_contains($m, 'آی‌پی') || str_contains($m, 'آیپی')) {
            $this->line(' • احتمالاً IP فعلی شما در پنل IPPanel مجاز (whitelist) نیست؛ IP اینترنت خانه/دفتر عوض شده است.');
        } elseif (str_contains($m, 'credit') || str_contains($m, 'balance') || str_contains($m, 'اعتبار')) {
            $this->line(' • اعتبار پنل پیامک تمام شده است.');
        } elseif (str_contains($m, 'pattern') || str_contains($m, 'الگو') || str_contains($m, 'پترن')) {
            $this->line(' • کد پترن یا نام متغیر آن (code) با پترن تأییدشده در پنل یکی نیست یا پترن هنوز تأیید/فعال نشده.');
        } elseif (str_contains($m, 'sender') || str_contains($m, 'line') || str_contains($m, 'خط')) {
            $this->line(' • شماره‌ی ارسال‌کننده (sender) در پنل فعال نیست یا اشتباه است.');
        } else {
            $this->line(' • متن بالا را برای بررسی بفرستید. خطای کامل در storage/logs/laravel.log (جستجوی IPPanel) هم هست.');
        }
    }
}
