<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\InvoiceSettings;
use App\Support\Jalali;
use App\Support\PersianWords;
use Illuminate\Support\Facades\Auth;

/**
 * فاکتور سفارش‌های پرداخت‌شده.
 *  - customer(): داخل پنل مشتری (فقط صاحب سفارش)
 *  - publicLink(): لینک کوتاه بدون ورود با توکن تصادفی (برای پیامک)
 *  - admin(): برای پنل ادمین (مسیرش داخل گروه middleware ادمین ثبت می‌شود)
 * محتوای ثابت فاکتور (نام فروشنده، کد اقتصادی، یادداشت‌ها و ...) از «تنظیمات ← فاکتور» در پنل ادمین می‌آید.
 */
class InvoiceController extends Controller
{
    public function customer(Order $order)
    {
        // 404 به‌جای 403 تا وجود سفارش دیگران لو نرود
        if ((int) $order->customer_id !== (int) Auth::guard('web')->id()) {
            abort(404);
        }

        return $this->render($order, route('panel-order'));
    }

    public function publicLink(string $token)
    {
        $order = Order::where('invoice_token', $token)->firstOrFail();

        return $this->render($order, null);
    }

    public function admin(Order $order)
    {
        return $this->render($order, route('admin.ecommerce.order.details', $order));
    }

    private function render(Order $order, ?string $backUrl)
    {
        // فاکتور فقط برای سفارش پرداخت‌شده صادر می‌شود
        if ($order->payment_status !== 'paid') {
            abort(404);
        }

        $order->load(['items.product', 'customer']);

        $subtotal = 0;
        $saleSavings = 0; // سود مشتری از تخفیف خودِ محصولات (قیمت اصلی منهای قیمت پرداخت‌شده)
        foreach ($order->items as $item) {
            $subtotal += (int) $item->line_total; // محصول + باکس هدیه

            if ($item->original_price && (int) $item->original_price > (int) $item->price) {
                $saleSavings += ((int) $item->original_price - (int) $item->price) * (int) $item->quantity;
            }
        }

        $response = response()->view('invoices.show', [
            'order'     => $order,
            'seller'    => InvoiceSettings::get(),
            'subtotal'  => $subtotal,
            'saleSavings' => $saleSavings,
            'totalSavings' => $saleSavings + (int) $order->discount_amount,
            'dateFa'    => Jalali::long($order->paid_at ?: $order->created_at),
            'orderedFa' => Jalali::format($order->created_at),
            'paidFa'    => $order->paid_at ? Jalali::format($order->paid_at) : null,
            'words'     => PersianWords::toman((int) $order->total_price),
            'backUrl'   => $backUrl,
        ]);

        // فاکتور اطلاعات شخصی دارد: نه در کش بماند، نه در موتورهای جست‌وجو
        return $response->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}