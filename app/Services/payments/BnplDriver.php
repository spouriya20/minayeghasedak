<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * پایه‌ی مشترک درگاه‌های «اکنون بخر، بعداً پرداخت کن» (اسنپ‌پی و ترب‌پی).
 *
 * مراحل: دریافت توکن OAuth ← ساخت درخواست پرداخت (برگشت آدرس صفحه‌ی درگاه) ← بازگشت مشتری با callback
 *        ← verify ← settle. نتیجه‌ی callback فقط یک ادعاست؛ پرداخت وقتی قطعی است که verify و settle سمت سرور موفق شوند.
 *
 * آدرس‌ها و کلیدها از config/shop.php (و .env) می‌آیند؛ هیچ‌کدام در پنل ادمین یا کد سمت مرورگر نیستند.
 */
abstract class BnplDriver implements PaymentDriver
{
    /** کلید این درگاه داخل config('shop.bnpl.*') */
    abstract protected function configKey(): string;

    /** بدنه‌ی درخواست ساخت پرداخت (تفاوت‌های دو درگاه اینجاست) */
    abstract protected function buildPaymentBody(Order $order, string $callbackUrl): array;

    public function key(): string
    {
        return $this->configKey();
    }

    protected function cfg(string $key, $default = null)
    {
        return config('shop.bnpl.' . $this->configKey() . '.' . $key, $default);
    }

    public function isConfigured(): bool
    {
        foreach (['base_url', 'client_id', 'client_secret', 'username', 'password'] as $key) {
            if (! filled($this->cfg($key))) {
                return false;
            }
        }

        return true;
    }

    protected function multiplier(): int
    {
        return max(1, (int) $this->cfg('unit_multiplier', 10));
    }

    protected function url(string $path): string
    {
        return rtrim((string) $this->cfg('base_url'), '/') . '/' . ltrim((string) $this->cfg('paths.' . $path), '/');
    }

    /* -----------------------------------------------------------------
     |  توکن دسترسی (OAuth)
     | -----------------------------------------------------------------
     */

    protected function accessToken(bool $fresh = false): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('اطلاعات اتصال ' . $this->configKey() . ' در فایل .env کامل نیست.');
        }

        $cacheKey = 'bnpl-token:' . $this->configKey();

        if ($fresh) {
            Cache::forget($cacheKey);
        }

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $response = Http::asForm()
            ->acceptJson()
            ->withBasicAuth((string) $this->cfg('client_id'), (string) $this->cfg('client_secret'))
            ->timeout((int) $this->cfg('timeout', 15))
            ->post($this->url('token'), array_filter([
                'grant_type' => 'password',
                'scope'      => $this->cfg('scope'),
                'username'   => $this->cfg('username'),
                'password'   => $this->cfg('password'),
            ], fn ($v) => $v !== null && $v !== ''));

        $token = $response->json('access_token');

        if (! $response->successful() || ! is_string($token) || $token === '') {
            Log::warning('BNPL token request failed', ['driver' => $this->configKey(), 'http' => $response->status()]);

            throw new RuntimeException('دریافت توکن ' . $this->configKey() . ' ناموفق بود.');
        }

        $ttl = max(60, (int) $response->json('expires_in', 3600) - 120);
        Cache::put($cacheKey, $token, $ttl);

        return $token;
    }

    /**
     * یک درخواست JSON به درگاه. در صورت منقضی‌بودن توکن (۴۰۱) یک بار توکن تازه می‌گیرد.
     * @return array{state:string, json:array, http:int}   state: ok | error | unknown
     */
    protected function call(string $method, string $path, array $data = []): array
    {
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $request = Http::withToken($this->accessToken($attempt > 0))
                    ->acceptJson()
                    ->timeout((int) $this->cfg('timeout', 15));

                $response = $method === 'GET'
                    ? $request->get($this->url($path), $data)
                    : $request->asJson()->post($this->url($path), $data);
            } catch (\Throwable $e) {
                Log::warning('BNPL call failed (network/config)', ['driver' => $this->configKey(), 'path' => $path, 'error' => $e->getMessage()]);

                return ['state' => 'unknown', 'json' => [], 'http' => 0];
            }

            if ($response->status() === 401 && $attempt === 0) {
                continue;
            }

            $json = $response->json();
            $json = is_array($json) ? $json : [];

            if ($response->status() >= 500 || $response->status() === 429) {
                return ['state' => 'unknown', 'json' => $json, 'http' => $response->status()];
            }

            $ok = $response->successful() && (($json['successful'] ?? true) !== false);

            return ['state' => $ok ? 'ok' : 'error', 'json' => $json, 'http' => $response->status()];
        }

        return ['state' => 'unknown', 'json' => [], 'http' => 401];
    }

    /* -----------------------------------------------------------------
     |  ساخت پرداخت
     | -----------------------------------------------------------------
     */

    public function requestPayment(Order $order): array
    {
        $callback = route('payment.bnpl.callback', $this->configKey());
        $result = $this->call('POST', 'payment_token', $this->buildPaymentBody($order, $callback));

        $token = $result['json']['response']['paymentToken'] ?? ($result['json']['paymentToken'] ?? null);
        $url = $result['json']['response']['paymentPageUrl'] ?? ($result['json']['paymentPageUrl'] ?? ($result['json']['url'] ?? null));

        if ($result['state'] === 'ok' && is_string($token) && $token !== '' && is_string($url) && $url !== '') {
            return ['ok' => true, 'token' => $token, 'url' => $url, 'code' => null];
        }

        Log::warning('BNPL payment request rejected', [
            'driver' => $this->configKey(),
            'order'  => $order->order_number,
            'http'   => $result['http'],
            'error'  => $result['json']['errorData'] ?? ($result['json']['message'] ?? null),
        ]);

        return ['ok' => false, 'token' => null, 'url' => null, 'code' => $result['http'] ?: null];
    }

    /**
     * «امکان‌سنجی» پرداخت اقساطی برای یک مبلغ (تومان). null = نتیجه معلوم نشد (فروشگاه تصمیم می‌گیرد).
     * @return array{eligible:bool, message:?string}|null
     */
    public function eligibility(int $amountToman): ?array
    {
        if (! filled($this->cfg('paths.eligible'))) {
            return null;
        }

        $cacheKey = 'bnpl-eligible:' . $this->configKey() . ':' . $amountToman;

        return Cache::remember($cacheKey, 300, function () use ($amountToman) {
            $result = $this->call('GET', 'eligible', ['amount' => BnplPayload::money($amountToman, $this->multiplier())]);

            if ($result['state'] === 'unknown') {
                return null;
            }

            $data = $result['json']['response'] ?? $result['json'];

            if ($result['state'] === 'error' || ! array_key_exists('eligible', $data)) {
                return null;
            }

            return [
                'eligible' => (bool) $data['eligible'],
                'message'  => $data['title_message'] ?? ($data['description'] ?? null),
            ];
        });
    }

    /* -----------------------------------------------------------------
     |  تأیید پرداخت (verify + settle)
     | -----------------------------------------------------------------
     */

    public function verifyPayment(Order $order): array
    {
        $token = (string) $order->payment_authority;
        $unknown = ['state' => 'unknown', 'code' => null, 'ref_id' => null, 'card_pan' => null];

        if ($token === '') {
            return ['state' => 'failed'] + $unknown;
        }

        $verify = $this->call('POST', 'verify', ['paymentToken' => $token]);

        if ($verify['state'] === 'unknown') {
            return $unknown;
        }

        if ($verify['state'] === 'ok') {
            return $this->settleToken($token);
        }

        // verify خطا داد: ممکن است قبلاً verify/settle شده باشد؛ وضعیت واقعی را از درگاه می‌پرسیم
        return $this->fromStatus($token);
    }

    private function settleToken(string $token): array
    {
        $unknown = ['state' => 'unknown', 'code' => null, 'ref_id' => null, 'card_pan' => null];
        $settle = $this->call('POST', 'settle', ['paymentToken' => $token]);

        if ($settle['state'] === 'ok') {
            return ['state' => 'paid', 'code' => 200, 'ref_id' => $token, 'card_pan' => null];
        }

        if ($settle['state'] === 'unknown') {
            return $unknown;
        }

        return $this->fromStatus($token);
    }

    private function fromStatus(string $token): array
    {
        $unknown = ['state' => 'unknown', 'code' => null, 'ref_id' => null, 'card_pan' => null];
        $status = $this->call('GET', 'status', ['paymentToken' => $token]);

        // خطای پرسش وضعیت (شبکه، دسترسی، محدودیت) هرگز به معنی «پرداخت نشده» نیست
        if ($status['state'] !== 'ok') {
            return $unknown;
        }

        $value = strtoupper((string) ($status['json']['response']['status'] ?? ($status['json']['status'] ?? '')));

        if ($value === 'SETTLE') {
            return ['state' => 'paid', 'code' => 200, 'ref_id' => $token, 'card_pan' => null];
        }

        if ($value === 'VERIFY') {
            // verify شده ولی settle نشده: یک بار دیگر settle
            $settle = $this->call('POST', 'settle', ['paymentToken' => $token]);

            if ($settle['state'] === 'ok') {
                return ['state' => 'paid', 'code' => 200, 'ref_id' => $token, 'card_pan' => null];
            }

            return $unknown;
        }

        if (in_array($value, ['PENDING', 'CANCEL', 'CANCELED', 'CANCELLED', 'REVERT', 'REVERTED', 'ERROR', 'FAILED', 'EXPIRED'], true)) {
            return ['state' => 'failed'] + $unknown;
        }

        return $unknown;
    }

    /** لغو پرداختِ تسویه‌شده (برای مرجوعی/لغو سفارش توسط ادمین). true = درگاه پذیرفت */
    public function cancelPayment(Order $order): bool
    {
        if (! filled($order->payment_authority)) {
            return false;
        }

        $result = $this->call('POST', 'cancel', ['paymentToken' => (string) $order->payment_authority]);

        return $result['state'] === 'ok';
    }

    /* -----------------------------------------------------------------
     |  کمکی برای سازنده‌ی بدنه
     | -----------------------------------------------------------------
     */

    /** اقلام سفارش به شکل ورودی BnplPayload */
    protected function orderItems(Order $order): array
    {
        $items = [];

        foreach ($order->items as $item) {
            $items[] = [
                'id'       => $item->product_id,
                'name'     => ($item->product_name ?: ($item->product ? $item->product->name : 'محصول'))
                    . ($item->has_gift_box ? ' (با باکس هدیه: ' . $item->gift_box_name . ')' : ''),
                'quantity' => (int) $item->quantity,
                // قیمت باکس هم جزو مبلغ پرداختی است؛ مجموع اقلام باید دقیقاً با مبلغ سفارش یکی باشد
                'price'    => (int) $item->unit_total,
            ];
        }

        return $items;
    }
}
