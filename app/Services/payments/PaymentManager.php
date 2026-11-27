<?php

namespace App\Services\Payments;

use App\Services\ZarinpalGateway;
use InvalidArgumentException;

/**
 * انتخاب درایور پرداخت با کلید روش (zarinpal | snapppay | torobpay).
 */
class PaymentManager
{
    public const ONLINE = 'zarinpal';
    public const SNAPPPAY = 'snapppay';
    public const TOROBPAY = 'torobpay';

    public const LABELS = [
        self::ONLINE   => 'پرداخت آنلاین (کارت بانکی)',
        self::SNAPPPAY => 'پرداخت اقساطی اسنپ‌پی',
        self::TOROBPAY => 'پرداخت اقساطی ترب‌پی',
    ];

    /**
     * آدرس صفحه‌ی پرداختی که درگاه برمی‌گرداند فقط وقتی باور می‌شود که https باشد و دامنه‌اش در فهرست مجاز باشد.
     * (جلوگیری از انتقال مشتری به سایت جعلی اگر پاسخ درگاه دستکاری شود.) فهرست در config('shop.gateway_hosts') است.
     */
    public static function isTrustedUrl(?string $url): bool
    {
        $parts = parse_url((string) $url);

        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user'])) {
            return false;
        }

        $host = strtolower($parts['host']);

        foreach ((array) config('shop.gateway_hosts', []) as $allowed) {
            $allowed = strtolower(trim((string) $allowed));

            if ($allowed !== '' && ($host === $allowed || str_ends_with($host, '.' . $allowed))) {
                return true;
            }
        }

        return false;
    }

    public static function isKnown(string $key): bool
    {
        return isset(self::LABELS[$key]);
    }

    public static function isBnpl(string $key): bool
    {
        return in_array($key, [self::SNAPPPAY, self::TOROBPAY], true);
    }

    public static function label(?string $key): string
    {
        return ($key !== null && isset(self::LABELS[$key])) ? self::LABELS[$key] : '';
    }

    public function driver(?string $key): PaymentDriver
    {
        switch ($key ?: self::ONLINE) {
            case self::ONLINE:
                return app(ZarinpalGateway::class);
            case self::SNAPPPAY:
                return app(SnappPayDriver::class);
            case self::TOROBPAY:
                return app(TorobPayDriver::class);
        }

        throw new InvalidArgumentException('روش پرداخت ناشناخته: ' . $key);
    }
}