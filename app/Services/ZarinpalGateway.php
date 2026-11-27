<?php

namespace App\Services;

use App\Models\Order;
use App\Services\Payments\PaymentDriver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * ارتباط با درگاه زرین‌پال (API نسخه ۴).
 *
 * - مبلغ‌ها در برنامه «تومان» هستند و موقع ارسال به درگاه ×۱۰ (ریال) می‌شوند.
 * - مرچنت‌کد فقط از config/.env خوانده می‌شود و در لاگ‌ها نمی‌آید.
 */
class ZarinpalGateway implements PaymentDriver
{
    /** کدهای تأیید که قطعاً یعنی پرداخت انجام نشده: ۵۰- مبلغ نامطابق، ۵۱- پرداخت ناموفق، ۵۳/۵۴- شناسه‌ی تراکنش نامعتبر */
    private const DEFINITELY_NOT_PAID = [-50, -51, -53, -54];

    public function key(): string
    {
        return 'zarinpal';
    }

    /** قرارداد مشترک درایورها: ساخت پرداخت برای یک سفارش */
    public function requestPayment(Order $order): array
    {
        $result = $this->request(
            (int) $order->total_price,
            'پرداخت سفارش ' . $order->display_number . ' از مینای قاصدک',
            route('payment.callback'),
            $order->shipping_phone,
            (string) $order->order_number
        );

        return [
            'ok'    => $result['ok'],
            'token' => $result['authority'],
            'url'   => $result['ok'] ? $this->startUrl($result['authority']) : null,
            'code'  => $result['code'],
        ];
    }

    /** قرارداد مشترک درایورها: تأیید پرداخت سفارش با مبلغ ذخیره‌شده در دیتابیس */
    public function verifyPayment(Order $order): array
    {
        return $this->verify((string) $order->payment_authority, (int) $order->total_price);
    }

    private function sandbox(): bool
    {
        return (bool) config('shop.zarinpal.sandbox');
    }

    private function apiBase(): string
    {
        return $this->sandbox() ? 'https://sandbox.zarinpal.com' : 'https://payment.zarinpal.com';
    }

    public function startUrl(string $authority): string
    {
        return $this->apiBase() . '/pg/StartPay/' . rawurlencode($authority);
    }

    private function merchantId(): string
    {
        $id = (string) config('shop.zarinpal.merchant_id');

        // مرچنت‌کد زرین‌پال یک UUID ۳۶ کاراکتری است
        if (! preg_match('/^[0-9a-fA-F\-]{36}$/', $id)) {
            throw new RuntimeException('ZARINPAL_MERCHANT_ID در فایل .env تنظیم نشده یا معتبر نیست.');
        }

        return $id;
    }

    /**
     * درخواست پرداخت.
     * خروجی: ['ok' => bool, 'authority' => ?string, 'code' => ?int]
     */
    public function request(int $amountToman, string $description, string $callbackUrl, ?string $mobile, string $orderNumber): array
    {
        $metadata = ['order_id' => $orderNumber];

        if ($mobile && preg_match('/^09[0-9]{9}$/', $mobile)) {
            $metadata['mobile'] = $mobile;
        }

        // اگر مرچنت‌کد تنظیم نباشد همین‌جا استثنا می‌دهد (OrderService آن را مدیریت می‌کند)
        $merchantId = $this->merchantId();

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout((int) config('shop.zarinpal.timeout', 15))
                ->post($this->apiBase() . '/pg/v4/payment/request.json', [
                    'merchant_id'  => $merchantId,
                    'amount'       => $amountToman * 10,
                    'callback_url' => $callbackUrl,
                    'description'  => $description,
                    'metadata'     => $metadata,
                ]);
        } catch (\Throwable $e) {
            Log::warning('Zarinpal request failed (network)', ['order' => $orderNumber, 'error' => $e->getMessage()]);

            return ['ok' => false, 'authority' => null, 'code' => null];
        }

        $json = $response->json();
        $data = is_array($json) && isset($json['data']) && is_array($json['data']) ? $json['data'] : [];
        $code = isset($data['code']) ? (int) $data['code'] : null;

        if ($response->successful() && $code === 100 && ! empty($data['authority'])) {
            return ['ok' => true, 'authority' => (string) $data['authority'], 'code' => 100];
        }

        $errors = is_array($json) && isset($json['errors']) && is_array($json['errors']) ? $json['errors'] : [];
        $errorCode = isset($errors['code']) ? (int) $errors['code'] : $code;

        Log::warning('Zarinpal request rejected', ['order' => $orderNumber, 'http' => $response->status(), 'code' => $errorCode]);

        return ['ok' => false, 'authority' => null, 'code' => $errorCode];
    }

    /**
     * تأیید (verify) یک پرداخت.
     * state:
     *   paid    → پرداخت قطعاً موفق است (کد ۱۰۰، یا ۱۰۱ یعنی قبلاً تأیید شده)
     *   failed  → درگاه صریحاً می‌گوید پرداخت انجام نشده
     *   unknown → نتیجه معلوم نشد (قطعی شبکه/خطای موقت)؛ نباید سفارش را ناموفق کرد، بعداً دوباره بررسی می‌شود
     */
    public function verify(string $authority, int $amountToman): array
    {
        $unknown = ['state' => 'unknown', 'code' => null, 'ref_id' => null, 'card_pan' => null];

        try {
            $merchantId = $this->merchantId();
        } catch (RuntimeException $e) {
            Log::error('Zarinpal verify misconfigured: ' . $e->getMessage());

            return $unknown;
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout((int) config('shop.zarinpal.timeout', 15))
                ->post($this->apiBase() . '/pg/v4/payment/verify.json', [
                    'merchant_id' => $merchantId,
                    'amount'      => $amountToman * 10,
                    'authority'   => $authority,
                ]);
        } catch (\Throwable $e) {
            Log::warning('Zarinpal verify failed (network)', ['error' => $e->getMessage()]);

            return $unknown;
        }

        // خطای سمت سرور زرین‌پال یا محدودیت نرخ: نتیجه نامعلوم است
        if ($response->status() >= 500 || $response->status() === 429) {
            return $unknown;
        }

        $json = $response->json();

        if (! is_array($json)) {
            return $unknown;
        }

        $data = isset($json['data']) && is_array($json['data']) ? $json['data'] : [];
        $code = isset($data['code']) ? (int) $data['code'] : null;

        if (in_array($code, [100, 101], true)) {
            return [
                'state'    => 'paid',
                'code'     => $code,
                'ref_id'   => isset($data['ref_id']) ? (string) $data['ref_id'] : null,
                'card_pan' => isset($data['card_pan']) ? (string) $data['card_pan'] : null,
            ];
        }

        $errors = isset($json['errors']) && is_array($json['errors']) ? $json['errors'] : [];
        $errorCode = isset($errors['code']) ? (int) $errors['code'] : $code;

        // فقط این کدها «قطعاً پرداخت نشده» هستند. هر کد دیگر (محدودیت تعداد درخواست -۱۲، خطای تنظیمات پذیرنده، خطای غیرمنتظره و ...)
        // موقتی یا مربوط به فروشگاه است و نباید باعث ناموفق‌شدن سفارشی شود که شاید مشتری پولش را داده است.
        if ($errorCode === null || ! in_array($errorCode, self::DEFINITELY_NOT_PAID, true)) {
            Log::warning('Zarinpal verify inconclusive', ['code' => $errorCode]);

            return $unknown;
        }

        Log::info('Zarinpal verify not paid', ['code' => $errorCode]);

        return ['state' => 'failed', 'code' => $errorCode, 'ref_id' => null, 'card_pan' => null];
    }
}