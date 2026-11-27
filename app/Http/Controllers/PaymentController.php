<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use App\Support\Jalali;
use App\Support\ShopSettings;
use App\Support\StoreInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    private OrderService $orders;

    public function __construct(OrderService $orders)
    {
        $this->orders = $orders;
    }

    /**
     * بازگشت مشتری از درگاه (زرین‌پال: ?Authority=...&Status=OK|NOK).
     * این آدرس بدون ورود هم کار می‌کند (ممکن است نشست مشتری در طول پرداخت منقضی شده باشد)،
     * ولی هیچ‌چیز از پارامترهای آدرس پذیرفته نمی‌شود: سفارش با Authority پیدا می‌شود و مبلغ از دیتابیس می‌آید.
     */
    public function callback(Request $request)
    {
        $authority = (string) $request->query('Authority', '');
        $status = strtoupper((string) $request->query('Status', ''));

        if (! preg_match('/^[A-Za-z0-9]{10,64}$/', $authority)) {
            return redirect()->route('home');
        }

        $order = Order::where('payment_authority', $authority)->first();

        if (! $order) {
            return redirect()->route('home');
        }

        $isOwner = (int) Auth::guard('web')->id() === (int) $order->customer_id;

        $this->orders->handleCallback($order, $status === 'OK', $isOwner);

        return redirect()->route('order.result', $order->order_number);
    }

    /**
     * بازگشت مشتری از درگاه اقساطی (اسنپ‌پی / ترب‌پی). ممکن است GET یا POST باشد، پس CSRF برای این مسیر خاموش است
     * (در routes/web.php). این درخواست هیچ اعتباری ندارد: سفارش با شماره‌ی تراکنش (transactionId = شماره‌ی سفارش)
     * پیدا می‌شود و پرداخت فقط وقتی «موفق» است که verify و settle سمت سرور از خود درگاه تأیید شوند.
     */
    public function bnplCallback(Request $request, string $driver)
    {
        if (! in_array($driver, ShopSettings::BNPL_KEYS, true)) {
            abort(404);
        }

        $transactionId = (string) ($request->input('transactionId') ?? $request->input('transaction_id') ?? $request->input('orderId') ?? '');
        $token = (string) ($request->input('paymentToken') ?? $request->input('payment_token') ?? '');
        $state = strtoupper((string) ($request->input('state') ?? $request->input('status') ?? ''));

        $order = null;

        if (preg_match('/^[0-9]{5,12}$/', $transactionId)) {
            $order = Order::where('order_number', $transactionId)->where('payment_gateway', $driver)->first();
        }

        if (! $order && preg_match('/^[A-Za-z0-9\-_]{10,128}$/', $token)) {
            $order = Order::where('payment_authority', $token)->where('payment_gateway', $driver)->first();
        }

        if (! $order) {
            return redirect()->route('home');
        }

        // کوکی نشست روی بازگشتِ POST از سایت دیگر فرستاده نمی‌شود؛ پس «مالک‌بودن» همیشه قابل تشخیص نیست.
        // ناموفق‌شدن فقط وقتی فوری ثبت می‌شود که مالک سفارش شناخته شود؛ وگرنه با انقضای مهلت پرداخت بسته می‌شود.
        $isOwner = (int) Auth::guard('web')->id() === (int) $order->customer_id;

        $this->orders->handleCallback($order, $state === 'OK', $isOwner);

        return redirect()->route('order.result', $order->order_number);
    }

    /** صفحه‌ی نتیجه‌ی سفارش؛ فقط برای صاحب سفارش */
    public function result(Order $order)
    {
        // به‌جای 403، 404 می‌دهیم تا وجود سفارش دیگران لو نرود
        if ((int) $order->customer_id !== (int) Auth::guard('web')->id()) {
            abort(404);
        }

        $this->orders->retryPending($order);
        $order->refresh()->load('items');

        if ($order->payment_status === 'paid') {
            $state = 'paid';
        } elseif ($order->payment_status === 'pending' && $order->stock_released_at === null) {
            $state = 'pending';
        } else {
            $state = 'failed';
        }

        return view('order-result', [
            'order'   => $order,
            'state'   => $state,
            'store'   => StoreInfo::contact(),
            'dateFa'  => Jalali::format($order->created_at),
            'paidFa'  => $order->paid_at ? Jalali::format($order->paid_at) : null,
            'legal'   => ['withdrawal_days' => ShopSettings::withdrawalDays(), 'warranty_text' => ShopSettings::warrantyText()],
            'successMessage' => ShopSettings::successMessage(),
        ]);
    }
}
