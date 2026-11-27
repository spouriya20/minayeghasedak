<?php

namespace App\Support;

use App\Models\StoreSetting;

/**
 * تنظیمات فروشگاه که ادمین در پنل (ارسال و تحویل، تسویه‌حساب، پرداخت‌ها) وارد می‌کند.
 * سیستم سبد خرید، تسویه‌حساب و رسید فقط از همین کلاس می‌خوانند؛ اگر ادمین چیزی ذخیره نکرده باشد،
 * مقدار پیش‌فرض از config/shop.php می‌آید.
 */
class ShopSettings
{
    /** روش‌های ارسال قابل تنظیم (کلید = پیشوند کلیدهای تنظیمات در گروه shipping) */
    public const METHODS = [
        'post_pishtaz'  => 'پست پیشتاز',
        'post_normal'   => 'پست عادی',
        'motor_courier' => 'پیک موتوری (داخل شهر)',
    ];

    /** روش پیش‌فرض وقتی ادمین هنوز هیچ تنظیم ارسالی ذخیره نکرده */
    public const FALLBACK_METHOD = 'standard';

    private static array $cache = [];

    /* -----------------------------------------------------------------
     |  خواندن مقدارها
     | -----------------------------------------------------------------
     */

    private static function group(string $group): array
    {
        if (! isset(self::$cache[$group])) {
            self::$cache[$group] = StoreSetting::where('group', $group)->pluck('value', 'key')->all();
        }

        return self::$cache[$group];
    }

    public static function flush(): void
    {
        self::$cache = [];
    }

    private static function value(string $group, string $key, $default = null)
    {
        $values = self::group($group);

        if (! array_key_exists($key, $values) || $values[$key] === null || trim((string) $values[$key]) === '') {
            return $default;
        }

        return $values[$key];
    }

    private static function flag(string $group, string $key, bool $default): bool
    {
        $value = self::value($group, $key);

        if ($value === null) {
            return $default;
        }

        return in_array((string) $value, ['1', 'true', 'on'], true);
    }

    /* -----------------------------------------------------------------
     |  ارسال و تحویل
     | -----------------------------------------------------------------
     */

    private static function shippingConfigured(): bool
    {
        return self::group('shipping') !== [];
    }

    /**
     * روش‌های ارسال فعال.
     * @return array<string, array{key:string,label:string,cost:int,city_only:bool,postpaid:bool}>
     */
    public static function shippingMethods(): array
    {
        if (! self::shippingConfigured()) {
            return [self::FALLBACK_METHOD => [
                'key'       => self::FALLBACK_METHOD,
                'label'     => 'ارسال سفارش',
                'cost'      => max(0, (int) config('shop.shipping_cost', 0)),
                'city_only' => false,
                'postpaid'  => false,
            ]];
        }

        $methods = [];

        foreach (self::METHODS as $key => $label) {
            if (! self::flag('shipping', $key . '_enabled', false)) {
                continue;
            }

            $methods[$key] = [
                'key'       => $key,
                'label'     => $label,
                'cost'      => max(0, (int) self::value('shipping', $key . '_cost', 0)),
                'city_only' => $key === 'motor_courier',
                // پس‌کرایه: هزینه‌ی ارسال هنگام تحویل پرداخت می‌شود
                'postpaid'  => self::flag('shipping', $key . '_postpaid', false),
            ];
        }

        return $methods;
    }

    public static function methodLabel(?string $key): string
    {
        if ($key === null || $key === '') {
            return '';
        }

        return $key === self::FALLBACK_METHOD ? 'ارسال سفارش' : (self::METHODS[$key] ?? '');
    }

    /** سقف مبلغ (تومان) برای ارسال رایگان؛ null یعنی ارسال رایگان نداریم */
    public static function freeShippingThreshold(): ?int
    {
        if (self::shippingConfigured()) {
            $value = (int) self::value('shipping', 'free_shipping_threshold', 0);

            return $value > 0 ? $value : null;
        }

        $fallback = config('shop.free_shipping_over');

        return $fallback !== null ? (int) $fallback : null;
    }

    /** هزینه‌ی نهایی یک روش برای سفارشی با این مبلغ (بعد از تخفیف) */
    public static function shippingCost(array $method, int $payableAfterDiscount): int
    {
        $threshold = self::freeShippingThreshold();

        if ($threshold !== null && $payableAfterDiscount >= $threshold) {
            return 0;
        }

        return (int) $method['cost'];
    }

    public static function estimatedDelivery(): ?string
    {
        $text = self::value('shipping', 'estimated_delivery_text');

        return $text !== null ? trim((string) $text) : null;
    }

    public static function originCity(): ?string
    {
        $city = self::value('shipping', 'shipping_origin_city');

        return $city !== null ? trim((string) $city) : null;
    }

    /** مقایسه‌ی نام شهر بدون حساسیت به فاصله، نیم‌فاصله و ی/ک عربی */
    public static function sameCity(?string $a, ?string $b): bool
    {
        $normalize = function ($text) {
            $text = mb_strtolower(trim((string) $text));
            $text = strtr($text, ['ي' => 'ی', 'ك' => 'ک', 'ة' => 'ه']);

            return preg_replace('/[\s\x{200C}\x{200B}\-_.]+/u', '', $text);
        };

        $a = $normalize($a);

        return $a !== '' && $a === $normalize($b);
    }

    /** پیک موتوری فقط برای شهر مبدأ ارسال است */
    public static function methodAvailableFor(array $method, ?string $city): bool
    {
        if (empty($method['city_only'])) {
            return true;
        }

        $origin = self::originCity();

        return $origin !== null && self::sameCity($origin, $city);
    }

    /* -----------------------------------------------------------------
     |  سبد و تسویه‌حساب
     | -----------------------------------------------------------------
     */

    public static function minOrderAmount(): int
    {
        return max(0, (int) self::value('checkout', 'min_order_amount', 0));
    }

    public static function requireTerms(): bool
    {
        return self::flag('checkout', 'require_terms_acceptance', true);
    }

    public static function orderPrefix(): string
    {
        $prefix = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) self::value('checkout', 'order_number_prefix', 'MQ-'));

        return $prefix !== '' ? $prefix : 'MQ-';
    }

    public static function successMessage(): ?string
    {
        $text = self::value('checkout', 'order_success_message');

        return $text !== null ? trim((string) $text) : null;
    }

    public static function reservationMinutes(): int
    {
        return min(180, max(5, (int) self::value('checkout', 'reservation_minutes', config('shop.reservation_minutes', 30))));
    }

    public static function maxQtyPerItem(): int
    {
        return min(50, max(1, (int) self::value('checkout', 'max_qty_per_item', config('shop.max_qty_per_item', 10))));
    }

    public static function withdrawalDays(): int
    {
        return min(30, max(1, (int) self::value('checkout', 'withdrawal_days', config('shop.legal.withdrawal_days', 7))));
    }

    public static function warrantyText(): string
    {
        return (string) self::value('checkout', 'warranty_text', config('shop.legal.warranty_text', ''));
    }

    /* -----------------------------------------------------------------
     |  پرداخت
     | -----------------------------------------------------------------
     */

    /** ادمین می‌تواند پرداخت آنلاین را موقتاً ببندد (مثلاً هنگام تعمیر) */
    public static function onlinePaymentEnabled(): bool
    {
        return self::flag('payments', 'online_payment_enabled', true);
    }

    /* -----------------------------------------------------------------
     |  پرداخت اقساطی (اسنپ‌پی و ترب‌پی)
     | -----------------------------------------------------------------
     */

    public const BNPL_KEYS = ['snapppay', 'torobpay'];

    public static function bnplEnabled(string $key): bool
    {
        return in_array($key, self::BNPL_KEYS, true) && self::flag('payments', $key . '_enabled', false);
    }

    /** حداقل مبلغ سفارش (تومان) برای این درگاه؛ ۰ = بدون حداقل */
    public static function bnplMin(string $key): int
    {
        return max(0, (int) self::value('payments', $key . '_min_amount', 0));
    }

    /** حداکثر مبلغ سفارش (تومان) برای این درگاه؛ ۰ = بدون سقف */
    public static function bnplMax(string $key): int
    {
        return max(0, (int) self::value('payments', $key . '_max_amount', 0));
    }

    /** آیا اطلاعات اتصال این درگاه (در .env) کامل است؟ درگاهِ ناقص به مشتری نشان داده نمی‌شود */
    public static function bnplConfigured(string $key): bool
    {
        foreach (['base_url', 'client_id', 'client_secret', 'username', 'password'] as $field) {
            if (! filled(config('shop.bnpl.' . $key . '.' . $field))) {
                return false;
            }
        }

        return true;
    }

    /** نمایش بنر پرداخت اقساطی در سبد خرید */
    public static function bnplShowOnCart(): bool
    {
        return self::flag('payments', 'bnpl_show_on_cart', true);
    }

    /**
     * روش‌های پرداخت قابل نمایش در تسویه‌حساب برای مبلغ آنلاین این سفارش (تومان).
     * available=false یعنی فعال است ولی برای این مبلغ مجاز نیست (با دلیل نمایش داده می‌شود).
     *
     * @return array<string, array{key:string,label:string,bnpl:bool,available:bool,reason:?string,installment:?int}>
     */
    public static function paymentMethods(int $totalToman): array
    {
        $methods = [];

        if (self::onlinePaymentEnabled()) {
            $methods['zarinpal'] = [
                'key' => 'zarinpal', 'label' => 'پرداخت آنلاین (کارت بانکی)', 'bnpl' => false,
                'available' => true, 'reason' => null, 'installment' => null,
            ];
        }

        $labels = ['snapppay' => 'پرداخت اقساطی اسنپ‌پی', 'torobpay' => 'پرداخت اقساطی ترب‌پی'];

        foreach (self::BNPL_KEYS as $key) {
            if (! self::bnplEnabled($key) || ! self::bnplConfigured($key)) {
                continue;
            }

            $min = self::bnplMin($key);
            $max = self::bnplMax($key);
            $reason = null;

            if ($min > 0 && $totalToman < $min) {
                $reason = 'برای سفارش‌های حداقل ' . number_format($min) . ' تومان';
            } elseif ($max > 0 && $totalToman > $max) {
                $reason = 'برای سفارش‌های حداکثر ' . number_format($max) . ' تومان';
            }

            $methods[$key] = [
                'key' => $key, 'label' => $labels[$key], 'bnpl' => true,
                'available' => $reason === null, 'reason' => $reason,
                // برآورد تقریبی هر قسط (۴ قسط مساوی)؛ مبلغ و تعداد دقیق را خود درگاه تعیین می‌کند
                'installment' => $totalToman > 0 ? (int) ceil($totalToman / 4) : null,
            ];
        }

        return $methods;
    }
}