<?php

namespace App\Services\Payments;

use App\Models\Order;

/**
 * ترب‌پی (پرداخت اقساطی). ساختار درخواست بر اساس مستندات منتشرشده‌ی کتابخانه‌های متن‌باز ترب‌پی است.
 * این درگاه فیلد جداگانه‌ی تخفیف ندارد، پس تخفیف روی قیمت اقلام پخش می‌شود تا جمع اقلام با مبلغ نهایی یکی باشد.
 */
class TorobPayDriver extends BnplDriver
{
    protected function configKey(): string
    {
        return 'torobpay';
    }

    protected function buildPaymentBody(Order $order, string $callbackUrl): array
    {
        $m = $this->multiplier();
        $shippingOnline = (! $order->shipping_postpaid && (int) $order->shipping_cost > 0) ? (int) $order->shipping_cost : 0;

        $items = BnplPayload::spreadDiscount($this->orderItems($order), (int) $order->discount_amount);
        $cartItems = BnplPayload::cartItems($items, $m, (int) $this->cfg('commission_type', 0), (string) $this->cfg('category', 'other'));

        $itemsTotal = 0;
        foreach ($cartItems as $item) {
            $itemsTotal += $item['amount'] * $item['count'];
        }

        $shipping = BnplPayload::money($shippingOnline, $m);

        return [
            'amount'         => (int) $order->total_price * $m,
            'mobile'         => BnplPayload::mobile($order->shipping_phone),
            'paymentMethod'  => 'ONLINE_CREDIT',
            'transactionId'  => (string) $order->order_number,
            'returnURL'      => $callbackUrl,
            'fullName'       => (string) $order->shipping_name,
            'province'       => (string) $order->shipping_province,
            'city'           => (string) $order->shipping_city,
            'address'        => (string) $order->shipping_address,
            'postalCode'     => (string) $order->shipping_postal_code,
            'cartList'       => [[
                'cartId'             => (string) $order->order_number,
                'cartItems'          => $cartItems,
                'totalAmount'        => $itemsTotal + $shipping,
                'isShipmentIncluded' => $shipping > 0,
                'isTaxIncluded'      => false,
                'shippingAmount'     => $shipping,
                'taxAmount'          => 0,
            ]],
        ];
    }
}