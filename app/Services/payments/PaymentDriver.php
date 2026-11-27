<?php

namespace App\Services\Payments;

use App\Models\Order;

/**
 * قرارداد مشترک همه‌ی روش‌های پرداخت (زرین‌پال، اسنپ‌پی، ترب‌پی).
 * سیستم سفارش فقط با همین دو متد کار می‌کند و نمی‌داند پشت آن کدام درگاه است.
 */
interface PaymentDriver
{
    public function key(): string;

    /**
     * ساخت درخواست پرداخت برای یک سفارش (مبلغ و اقلام از خود سفارش خوانده می‌شود).
     * @return array{ok:bool, token:?string, url:?string, code:?int}
     */
    public function requestPayment(Order $order): array;

    /**
     * تأیید قطعی پرداخت از سمت سرور.
     * state: paid | failed | unknown (unknown = قطعی شبکه/خطای موقت؛ سفارش را ناموفق نکنید)
     * @return array{state:string, code:?int, ref_id:?string, card_pan:?string}
     */
    public function verifyPayment(Order $order): array;
}