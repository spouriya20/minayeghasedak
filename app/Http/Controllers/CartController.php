<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartService;
use App\Services\OrderService;
use App\Support\ShopSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    private CartService $cart;
    private OrderService $orders;

    public function __construct(CartService $cart, OrderService $orders)
    {
        $this->cart = $cart;
        $this->orders = $orders;
    }

    public function index()
    {
        $this->orders->maybeReconcile();

        return view('cart', ['initial' => $this->payload()]);
    }

    public function summary(): JsonResponse
    {
        return response()->json($this->payload());
    }

    public function add(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'min:1'],
            'quantity'   => ['nullable', 'integer', 'min:1', 'max:' . $this->cart->maxPerItem()],
            // باکس هدیه (اختیاری): فقط شناسه از مرورگر می‌آید؛ اعتبار و قیمتش سمت سرور بررسی می‌شود
            'gift_box_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $product = Product::find($data['product_id']);

        if (! $product) {
            return response()->json($this->payload(false, 'این اثر پیدا نشد.'), 404);
        }

        $result = $this->cart->add($product, (int) ($data['quantity'] ?? 1), isset($data['gift_box_id']) ? (int) $data['gift_box_id'] : null);

        return response()->json($this->payload($result['ok'], $result['message']), $result['ok'] ? 200 : 422);
    }

    /** تغییر تعداد یک «ردیف سبد» (محصول + باکس)؛ فقط ردیف‌های سبدِ خودِ مشتری پیدا می‌شوند */
    public function update(Request $request, int $item): JsonResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:' . $this->cart->maxPerItem()],
        ]);

        $line = $this->cart->findItem($item);

        if (! $line) {
            return response()->json($this->payload(false, 'این ردیف در سبد خرید شما نیست.'), 404);
        }

        $result = $this->cart->setQuantity($line, (int) $data['quantity']);

        return response()->json($this->payload($result['ok'], $result['message']), $result['ok'] ? 200 : 422);
    }

    public function destroy(int $item): JsonResponse
    {
        $line = $this->cart->findItem($item);

        if (! $line) {
            return response()->json($this->payload(true, 'از سبد خرید حذف شد.'));
        }

        $result = $this->cart->remove($line);

        return response()->json($this->payload($result['ok'], $result['message']));
    }

    /**
     * بنر پرداخت اقساطی در سبد: فقط روش‌هایی که فعال‌اند و مبلغ سبد در بازه‌شان است.
     * برآورد هر قسط تقریبی است؛ مبلغ و تعداد دقیق اقساط را خود درگاه در زمان پرداخت نشان می‌دهد.
     */
    private function bnplBanner(int $subtotal): array
    {
        if ($subtotal <= 0 || ! ShopSettings::bnplShowOnCart()) {
            return [];
        }

        $banner = [];

        foreach (ShopSettings::paymentMethods($subtotal) as $method) {
            if ($method['bnpl'] && $method['available']) {
                $banner[] = ['key' => $method['key'], 'label' => $method['label'], 'installment' => $method['installment']];
            }
        }

        return $banner;
    }

    /** پاسخ یکسان همه‌ی عملیات سبد؛ شامل هیچ داده‌ی داخلی (مثل قیمت خرید) نیست */
    private function payload(bool $ok = true, ?string $message = null): array
    {
        $summary = $this->cart->summary();

        return [
            'ok'       => $ok,
            'message'  => $message,
            'lines'    => $summary['lines'],
            'notices'  => $summary['notices'],
            'count'    => $summary['count'],
            'subtotal' => $summary['subtotal'],
            // هزینه‌ی ارسال به روش انتخابی در مرحله‌ی تسویه بستگی دارد؛ اینجا فقط سقف ارسال رایگان و حداقل سفارش را می‌گوییم
            'free_over' => ShopSettings::freeShippingThreshold(),
            'min_order' => ShopSettings::minOrderAmount(),
            'bnpl'      => $this->bnplBanner((int) $summary['subtotal']),
        ];
    }
}
