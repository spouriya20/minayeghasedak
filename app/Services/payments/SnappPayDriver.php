<?php

namespace App\Services\Payments;

use App\Models\Order;

/**
 * اسنپ‌پی (پرداخت اقساطی). ساختار درخواست بر اساس «مستندات فنی Self-CMS نسخه ۲.۱» اسنپ‌پی است.
 * مبالغ به ریال؛ transactionId همان شماره‌ی سفارش (۸ رقمی) است.
 */
class SnappPayDriver extends BnplDriver
{
    protected function configKey(): string
    {
        return 'snapppay';
    }

    protected function buildPaymentBody(Order $order, string $callbackUrl): array
    {
        $m = $this->multiplier();
        $shippingOnline = (! $order->shipping_postpaid && (int) $order->shipping_cost > 0) ? (int) $order->shipping_cost : 0;
        $items = BnplPayload::cartItems($this->orderItems($order), $m, (int) $this->cfg('commission_type', 100), (string) $this->cfg('category', 'handicraft'));

        $itemsTotal = 0;
        foreach ($items as $item) {
            $itemsTotal += $item['amount'] * $item['count'];
        }

        $discount = BnplPayload::money((int) $order->discount_amount, $m);
        $shipping = BnplPayload::money($shippingOnline, $m);

        return [
            // مبلغ نهایی = جمع اقلام + ارسال (اگر آنلاین است) − تخفیف
            'amount'               => (int) $order->total_price * $m,
            'discountAmount'       => $discount,
            'externalSourceAmount' => 0,
            'mobile'               => BnplPayload::mobile($order->shipping_phone),
            'paymentMethodTypeDto' => 'INSTALLMENT',
            'transactionId'        => (string) $order->order_number,
            'returnURL'            => $callbackUrl,
            'cartList'             => [[
                'cartId'             => (string) $order->order_number,
                'cartItems'          => $items,
                'totalAmount'        => $itemsTotal + $shipping,
                'isShipmentIncluded' => $shipping > 0,
                'isTaxIncluded'      => false,
                'shippingAmount'     => $shipping,
                'taxAmount'          => 0,
            ]],
        ];
    }
}