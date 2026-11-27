<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * خطایی که پیامش برای نمایش به مشتری مناسب است (مثلاً «موجودی کافی نیست»).
 * اگر $toCart درست باشد، مشتری به صفحه‌ی سبد خرید برمی‌گردد تا تغییرات را ببیند.
 */
class CheckoutException extends RuntimeException
{
    public bool $toCart;

    public function __construct(string $message, bool $toCart = false)
    {
        parent::__construct($message);
        $this->toCart = $toCart;
    }
}
