<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutException;
use App\Services\CartService;
use App\Services\OrderService;
use App\Support\Digits;
use App\Support\IranProvinces;
use App\Support\ShopSettings;
use App\Support\StoreInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    private const COUPON_SESSION_KEY = 'checkout_coupon';

    private OrderService $orders;
    private CartService $cart;

    public function __construct(OrderService $orders, CartService $cart)
    {
        $this->orders = $orders;
        $this->cart = $cart;
    }

    public function show(Request $request)
    {
        $customer = Auth::guard('web')->user();

        $this->orders->maybeReconcile();

        $quote = $this->orders->quote($customer, session(self::COUPON_SESSION_KEY), $request->old('shipping_method'));

        if (! empty($quote['summary']['notices'])) {
            return redirect()->route('cart')->with('cart_notice', implode(' ', $quote['summary']['notices']));
        }

        if (empty($quote['summary']['lines'])) {
            return redirect()->route('cart');
        }

        // حداقل مبلغ سفارش (تنظیمات «تسویه‌حساب» ادمین)
        $minOrder = ShopSettings::minOrderAmount();
        if ($minOrder > 0 && $quote['subtotal'] < $minOrder) {
            return redirect()->route('cart')->with('cart_notice', 'حداقل مبلغ سفارش ' . number_format($minOrder) . ' تومان است. اقلام بیشتری به سبد خرید اضافه کنید.');
        }

        // کد تخفیفی که دیگر معتبر نیست از session پاک می‌شود
        if ($quote['coupon_error']) {
            session()->forget(self::COUPON_SESSION_KEY);
        }

        return view('checkout', [
            'customer'  => $customer,
            'quote'     => $quote,
            'provinces' => IranProvinces::all(),
            'store'     => StoreInfo::contact(),
            'minTotal'  => (int) config('shop.min_payable_toman', 1000),
            'originCity'        => ShopSettings::originCity(),
            'estimatedDelivery' => ShopSettings::estimatedDelivery(),
            'requireTerms'      => ShopSettings::requireTerms(),
            'paymentMethods'    => ShopSettings::paymentMethods((int) $quote['total']),
            'oldPayment'        => $request->old('payment_method'),
        ]);
    }

    /** اعمال کد تخفیف (AJAX). فقط «پیش‌نمایش» است؛ مبلغ نهایی موقع ثبت سفارش دوباره از دیتابیس حساب می‌شود. */
    public function applyCoupon(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);
        $customer = Auth::guard('web')->user();

        $quote = $this->orders->quote($customer, Digits::text($data['code'], 40));

        if ($quote['coupon_error'] || ! $quote['coupon']) {
            return response()->json(['ok' => false, 'message' => $quote['coupon_error'] ?: 'کد تخفیف معتبر نیست.'] + $this->totals($quote), 422);
        }

        session([self::COUPON_SESSION_KEY => $quote['coupon']->code]);

        return response()->json(['ok' => true, 'message' => 'کد تخفیف اعمال شد.', 'code' => $quote['coupon']->code] + $this->totals($quote));
    }

    public function removeCoupon(): JsonResponse
    {
        session()->forget(self::COUPON_SESSION_KEY);

        $quote = $this->orders->quote(Auth::guard('web')->user(), null);

        return response()->json(['ok' => true, 'message' => 'کد تخفیف حذف شد.'] + $this->totals($quote));
    }

    /** ثبت سفارش و انتقال به درگاه */
    public function store(Request $request)
    {
        $customer = Auth::guard('web')->user();

        // پاک‌سازی ورودی‌ها قبل از اعتبارسنجی
        $request->merge([
            'name'           => Digits::text($request->input('name'), 80),
            'phone'          => Digits::phone($request->input('phone')),
            'province'       => Digits::text($request->input('province'), 60),
            'city'           => Digits::text($request->input('city'), 60),
            'address'        => Digits::text($request->input('address'), 250),
            'postal_code'    => Digits::onlyDigits($request->input('postal_code')),
            'expected_total' => Digits::onlyDigits($request->input('expected_total')),
            'shipping_method' => Digits::text($request->input('shipping_method'), 40),
            'payment_method'  => Digits::text($request->input('payment_method'), 20),
        ]);

        $data = $request->validate([
            'name'           => ['required', 'string', 'min:3', 'max:80'],
            'phone'          => ['required', 'regex:/^09[0-9]{9}$/'],
            'province'       => ['required', Rule::in(IranProvinces::all())],
            'city'           => ['required', 'string', 'min:2', 'max:60'],
            'address'        => ['required', 'string', 'min:10', 'max:250'],
            'postal_code'    => ['required', 'digits:10'],
            'accepted'       => ShopSettings::requireTerms() ? ['accepted'] : ['nullable'],
            'shipping_method' => ['required', 'string', 'max:40'],
            'payment_method'  => ['required', 'string', 'max:20'],
            'expected_total' => ['required', 'integer', 'min:0'],
            'save_address'   => ['nullable'],
        ], [
            'name.required'        => 'نام و نام خانوادگی گیرنده را وارد کنید.',
            'name.min'             => 'نام گیرنده خیلی کوتاه است.',
            'phone.required'       => 'شماره موبایل گیرنده را وارد کنید.',
            'phone.regex'          => 'شماره موبایل باید با 09 شروع شود و 11 رقم باشد.',
            'province.required'    => 'استان را انتخاب کنید.',
            'province.in'          => 'استان انتخاب‌شده معتبر نیست.',
            'city.required'        => 'شهر را وارد کنید.',
            'address.required'     => 'آدرس کامل را وارد کنید.',
            'address.min'          => 'آدرس را کامل‌تر بنویسید (حداقل ۱۰ حرف).',
            'postal_code.required' => 'کد پستی را وارد کنید.',
            'postal_code.digits'   => 'کد پستی باید ۱۰ رقم باشد.',
            'accepted.accepted'    => 'برای ادامه باید قوانین و شرایط خرید را بپذیرید.',
            'shipping_method.required' => 'روش ارسال را انتخاب کنید.',
            'payment_method.required'  => 'روش پرداخت را انتخاب کنید.',
        ]);

        // ذخیره‌ی آدرس در حساب مشتری (اگر خواسته باشد)؛ نام اگر هنوز ثبت نشده همیشه ذخیره می‌شود
        $profile = [];
        if ($request->boolean('save_address')) {
            $profile = [
                'province'    => $data['province'],
                'city'        => $data['city'],
                'address'     => $data['address'],
                'postal_code' => $data['postal_code'],
            ];
        }
        if (! filled($customer->name)) {
            $profile['name'] = $data['name'];
        }
        if ($profile) {
            $customer->update($profile);
        }

        try {
            $result = $this->orders->placeOrder(
                $customer,
                [
                    'name'        => $data['name'],
                    'phone'       => $data['phone'],
                    'province'    => $data['province'],
                    'city'        => $data['city'],
                    'address'     => $data['address'],
                    'postal_code' => $data['postal_code'],
                ],
                session(self::COUPON_SESSION_KEY),
                $data['shipping_method'],
                $data['payment_method'],
                $request->boolean('accepted'),
                (int) $data['expected_total'],
                $request->ip()
            );
        } catch (CheckoutException $e) {
            if ($e->toCart) {
                // سبد را ترمیم و ذخیره می‌کنیم (تراکنش ناموفق تغییراتش را برگردانده بود) تا مشتری وضعیت درست را ببیند
                $this->cart->summary();

                return redirect()->route('cart')->with('cart_notice', $e->getMessage());
            }

            return redirect()->route('checkout')->withInput()->withErrors(['checkout' => $e->getMessage()]);
        } catch (\Throwable $e) {
            Log::error('Checkout failed unexpectedly: ' . $e->getMessage(), ['customer' => $customer->id]);

            return redirect()->route('checkout')->withInput()
                ->withErrors(['checkout' => 'مشکلی در ثبت سفارش پیش آمد. لطفاً دوباره تلاش کنید؛ اگر ادامه داشت با پشتیبانی تماس بگیرید.']);
        }

        session()->forget(self::COUPON_SESSION_KEY);

        // به آدرس بیرونیِ درگاه می‌رویم
        return redirect()->away($result['url']);
    }

    private function totals(array $quote): array
    {
        return [
            'subtotal' => $quote['subtotal'],
            'discount' => $quote['discount'],
            'shipping' => $quote['shipping'],
            'shipping_postpaid' => $quote['shipping_postpaid'],
            'total'    => $quote['total'],
            // هزینه‌ی هر روش ارسال (برای نمایش لحظه‌ای در صفحه؛ مبلغ نهایی همیشه سمت سرور حساب می‌شود)
            'methods'  => array_map(fn ($method) => $method['price'], $quote['methods']),
        ];
    }
}