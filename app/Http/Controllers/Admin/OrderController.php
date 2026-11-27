<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\Payments\BnplDriver;
use App\Services\Payments\PaymentManager;
use App\Support\Digits;
use App\Support\Jalali;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /** برچسب فارسی وضعیت سفارش (برای پیام‌ها و دفتر رویدادها) */
    private const STATUS_LABELS = [
        'pending'    => 'در انتظار',
        'processing' => 'در حال آماده‌سازی',
        'shipped'    => 'ارسال‌شده',
        'delivered'  => 'تحویل‌داده‌شده',
        'cancelled'  => 'لغوشده',
    ];

    public function index()
    {
        $counts = [
            'pending_payment' => Order::where('payment_status', 'pending')->count(),
            'delivered'       => Order::where('status', 'delivered')->count(),
            'cancelled'       => Order::where('status', 'cancelled')->count(),
            'failed_payment'  => Order::where('payment_status', 'failed')->count(),
        ];

        return view('admin.apps.app-ecommerce-order-list', compact('counts'));
    }

    public function data()
    {
        $orders = Order::with('customer')->orderByDesc('created_at')->get();

        $data = $orders->map(function ($order) {
            return [
                'id'             => $order->id,
                'number'         => $order->display_number,
                // تاریخ و ساعت به وقت تهران
                'date'           => Jalali::format($order->created_at),
                'customer_name'  => $order->customer->name ?? 'مهمان',
                'customer_phone' => $order->customer->phone ?? '-',
                'total_price'    => number_format($order->total_price) . ' تومان',
                'payment_status' => $order->payment_status,
                'status'         => $order->status,
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function show(Order $order)
    {
        $order->load([
            'customer',
            'items.product.images' => function ($q) {
                $q->where('is_primary', true);
            },
            'events',
        ]);

        $customerOrdersCount = $order->customer
            ? $order->customer->orders()->count()
            : 0;

        return view('admin.apps.app-ecommerce-order-details', [
            'order'               => $order,
            'customerOrdersCount' => $customerOrdersCount,
        ]);
    }

    /**
     * لغو سفارش پرداخت‌شده (مرجوعی/انصراف). برای پرداخت اقساطی، اول لغو در خود درگاه انجام می‌شود
     * (اقساط مشتری برمی‌گردد)؛ فقط اگر موفق بود وضعیت سفارش عوض می‌شود.
     */
    public function cancelPaid(Request $request, Order $order)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:200']], [
            'reason.max' => 'دلیل لغو نباید بیشتر از ۲۰۰ کاراکتر باشد.',
        ]);

        if ($order->payment_status !== 'paid' || in_array($order->status, ['cancelled', 'delivered'], true)) {
            return back()->with('error', 'این سفارش قابل لغو نیست (فقط سفارش پرداخت‌شده‌ی لغو/تحویل‌نشده).');
        }

        $manager = app(PaymentManager::class);
        $label = PaymentManager::label($order->payment_gateway);

        if (PaymentManager::isBnpl($order->payment_gateway)) {
            $driver = $manager->driver($order->payment_gateway);

            if (! ($driver instanceof BnplDriver) || ! $driver->cancelPayment($order)) {
                return back()->with('error', 'لغو در ' . $label . ' انجام نشد و وضعیت سفارش تغییری نکرد. دوباره تلاش کنید یا لغو را از پنل پذیرنده‌ی ' . $label . ' انجام دهید.');
            }
        }

        $done = app(OrderService::class)->cancelPaid($order, isset($data['reason']) ? Digits::text($data['reason'], 200) : null, Auth::guard('admin')->id());

        if (! $done) {
            return back()->with('error', 'وضعیت سفارش در همین فاصله عوض شده بود؛ صفحه را تازه کنید.');
        }

        $message = PaymentManager::isBnpl($order->payment_gateway)
            ? 'سفارش لغو و پرداخت اقساطی در ' . $label . ' برگشت داده شد.'
            : 'سفارش لغو شد. بازگشت وجه به مشتری را باید خودتان از پنل زرین‌پال انجام دهید.';

        return back()->with('success', $message);
    }

    /**
     * تغییر وضعیت سفارش پرداخت‌شده: در حال آماده‌سازی ← ارسال‌شده ← تحویل‌داده‌شده.
     * ارسال‌شده کد رهگیری می‌خواهد. هر تغییر در دفتر رویدادهای سفارش ثبت می‌شود.
     */
    public function updateStatus(Request $request, Order $order)
    {
        if ($order->payment_status !== 'paid') {
            return back()->with('error', 'وضعیت فقط برای سفارش‌های پرداخت‌شده قابل تغییر است.');
        }

        $request->merge([
            'tracking_code' => Digits::toLatin(trim((string) $request->input('tracking_code'))),
        ]);

        $needsCode = $request->input('status') === 'shipped' && ! filled($order->tracking_code);

        $data = $request->validate([
            'status'        => ['required', Rule::in(['processing', 'shipped', 'delivered'])],
            'tracking_code' => [
                $needsCode ? 'required' : 'nullable',
                'regex:/^[A-Za-z0-9\-]{5,40}$/',
            ],
        ], [
            'status.required'        => 'وضعیت جدید را انتخاب کنید.',
            'status.in'              => 'وضعیت انتخاب‌شده معتبر نیست.',
            'tracking_code.required' => 'برای وضعیت «ارسال‌شده» کد رهگیری پست را وارد کنید.',
            'tracking_code.regex'    => 'کد رهگیری فقط می‌تواند حرف انگلیسی، عدد و خط تیره باشد (۵ تا ۴۰ کاراکتر).',
        ]);

        $oldStatus = $order->status;
        $oldCode = $order->tracking_code;
        $newCode = filled($data['tracking_code'] ?? null) ? $data['tracking_code'] : $oldCode;

        if ($oldStatus === $data['status'] && $oldCode === $newCode) {
            return back()->with('error', 'تغییری برای ذخیره وجود نداشت.');
        }

        $order->forceFill(['status' => $data['status'], 'tracking_code' => $newCode])->save();

        app(OrderService::class)->logEvent(
            $order,
            'status_changed',
            'وضعیت از «' . (self::STATUS_LABELS[$oldStatus] ?? $oldStatus) . '» به «' . self::STATUS_LABELS[$data['status']] . '» تغییر کرد',
            ['admin_id' => Auth::guard('admin')->id(), 'tracking_code' => $newCode]
        );

        // اینجا بعداً (بعد از خرید پنل پیامکی) پیامک «سفارش شما ارسال شد» با کد رهگیری فرستاده می‌شود.

        return back()->with('success', 'وضعیت سفارش به «' . self::STATUS_LABELS[$data['status']] . '» تغییر کرد.');
    }
}