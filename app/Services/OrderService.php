<?php

namespace App\Services;

use App\Exceptions\CheckoutException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\Payments\BnplDriver;
use App\Services\Payments\PaymentManager;
use App\Support\ShopSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * قلب سیستم سفارش و پرداخت.
 *
 * اصول امنیتی این کلاس:
 *  ۱) مبلغ سفارش فقط از دیتابیس محاسبه می‌شود؛ هیچ قیمت/مبلغی از مرورگر پذیرفته نمی‌شود.
 *  ۲) کم‌کردن موجودی با یک دستور اتمیک انجام می‌شود (دو نفر هم‌زمان آخرین اثر را نمی‌خرند).
 *  ۳) پرداخت فقط وقتی «موفق» حساب می‌شود که verify سمت سرور (با مبلغ دیتابیس) تأیید کند.
 *  ۴) هر مرحله تکرارپذیر (idempotent) است: دوبار برگشت از درگاه، سفارش را دوبار نمی‌پردازد.
 */
class OrderService
{
    private CartService $carts;
    private PaymentManager $payments;

    public function __construct(CartService $carts, PaymentManager $payments)
    {
        $this->carts = $carts;
        $this->payments = $payments;
    }

    /* =================================================================
     |  محاسبه‌ی مبلغ (فقط خواندنی)
     | =================================================================
     */

    /**
     * روش‌های ارسال فعال با هزینه‌ی همین سفارش (از تنظیمات «ارسال و تحویل» ادمین).
     * @return array<string, array{key:string,label:string,cost:int,city_only:bool,price:int}>
     */
    public function shippingOptions(int $payableAfterDiscount): array
    {
        $options = [];

        foreach (ShopSettings::shippingMethods() as $key => $method) {
            $options[$key] = $method + ['price' => ShopSettings::shippingCost($method, $payableAfterDiscount)];
        }

        return $options;
    }

    /**
     * قیمت‌گذاری سبد فعلی مشتری: جمع، تخفیف، ارسال و مبلغ نهایی.
     */
    public function quote(Customer $customer, ?string $couponCode = null, ?string $method = null): array
    {
        $summary = $this->carts->summary();
        $subtotal = $summary['subtotal'];

        $coupon = null;
        $discount = 0;
        $couponError = null;

        if ($couponCode !== null && trim($couponCode) !== '' && $subtotal > 0) {
            [$coupon, $discount, $couponError] = $this->evaluateCoupon($couponCode, $customer, $subtotal);
        }

        $payable = max(0, $subtotal - $discount);

        // روش‌های ارسال و روش انتخاب‌شده (اگر نامعتبر باشد، اولین روش فعال)
        $options = $subtotal > 0 ? $this->shippingOptions($payable) : [];
        $chosen = ($method !== null && isset($options[$method])) ? $method : (empty($options) ? null : array_key_first($options));
        $shipping = $chosen !== null ? $options[$chosen]['price'] : 0;

        // پس‌کرایه: هزینه‌ی ارسال هنگام تحویل پرداخت می‌شود و جزو مبلغ پرداخت آنلاین/اقساطی نیست
        $postpaid = $chosen !== null && $shipping > 0 && ! empty($options[$chosen]['postpaid']);

        return [
            'summary'      => $summary,
            'subtotal'     => $subtotal,
            'discount'     => $discount,
            'methods'      => $options,
            'method'       => $chosen,
            'shipping'     => $shipping,
            'shipping_postpaid' => $postpaid,
            // مبلغی که همین حالا آنلاین پرداخت می‌شود (بدون پس‌کرایه)
            'total'        => $payable + ($postpaid ? 0 : $shipping),
            'coupon'       => $coupon,
            'coupon_error' => $couponError,
        ];
    }

    /** @return array{0: ?Coupon, 1: int, 2: ?string} */
    private function evaluateCoupon(string $code, Customer $customer, int $subtotal): array
    {
        $code = trim($code);
        $coupon = Coupon::whereRaw('lower(code) = ?', [mb_strtolower($code)])->first();

        if (! $coupon || ! $coupon->is_active) {
            return [null, 0, 'کد تخفیف معتبر نیست.'];
        }

        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            return [null, 0, 'این کد تخفیف هنوز فعال نشده است.'];
        }

        if ($coupon->expires_at && $coupon->expires_at->isPast()) {
            return [null, 0, 'مهلت استفاده از این کد تخفیف تمام شده است.'];
        }

        if ($coupon->usage_limit !== null && (int) $coupon->used_count >= (int) $coupon->usage_limit) {
            return [null, 0, 'ظرفیت استفاده از این کد تخفیف تمام شده است.'];
        }

        if ($coupon->usage_limit_per_customer !== null) {
            $used = CouponUsage::where('coupon_id', $coupon->id)->where('customer_id', $customer->id)->count();

            if ($used >= (int) $coupon->usage_limit_per_customer) {
                return [null, 0, 'شما قبلاً از این کد تخفیف استفاده کرده‌اید.'];
            }
        }

        if ($coupon->min_order_amount && $subtotal < (int) $coupon->min_order_amount) {
            return [null, 0, 'حداقل مبلغ سفارش برای این کد ' . number_format((int) $coupon->min_order_amount) . ' تومان است.'];
        }

        if ($coupon->type === 'percentage') {
            $discount = intdiv($subtotal * min(100, (int) $coupon->value), 100);

            // سقف مبلغ تخفیف برای کدهای درصدی
            if ($coupon->max_discount_amount) {
                $discount = min($discount, (int) $coupon->max_discount_amount);
            }
        } else {
            $discount = (int) $coupon->value;
        }

        $discount = min($discount, $subtotal);

        if ($discount <= 0) {
            return [null, 0, 'این کد تخفیف برای سبد شما قابل استفاده نیست.'];
        }

        return [$coupon, $discount, null];
    }

    /* =================================================================
     |  ثبت سفارش و رفتن به درگاه
     | =================================================================
     */

    /**
     * @param  array $address  name, phone, province, city, address, postal_code (قبلاً اعتبارسنجی و پاک‌سازی شده)
     * @return array{order: Order, url: string}
     */
    public function placeOrder(Customer $customer, array $address, ?string $couponCode, string $method, string $paymentMethod, bool $accepted, int $expectedTotal, ?string $ip): array
    {
        // هر مشتری هم‌زمان فقط یک بار می‌تواند سفارش بسازد (جلوی دوبار کلیک و حمله‌ی هم‌زمان)
        $lock = Cache::lock('checkout:' . $customer->id, 30);

        if (! $lock->get()) {
            throw new CheckoutException('درخواست قبلی شما هنوز در حال پردازش است. چند لحظه صبر کنید.');
        }

        try {
            // سفارش‌های پرداخت‌نشده‌ی قبلیِ همین مشتری اول تعیین‌تکلیف می‌شوند (موجودی‌شان آزاد می‌شود).
            // مشتری نمی‌تواند با ساختن سفارش‌های پشت‌سرهم، موجودی انبار را گروگان بگیرد.
            $this->settleStalePending($customer);

            // پرداخت اقساطی: پیش از رزرو موجودی، آماده‌بودن درگاه و «امکان‌سنجی» مبلغ بررسی می‌شود (تماس شبکه‌ای، نه داخل تراکنش)
            if (PaymentManager::isBnpl($paymentMethod)) {
                $this->assertBnplUsable($customer, $couponCode, $method, $paymentMethod);
            }

            $order = DB::transaction(function () use ($customer, $address, $couponCode, $method, $paymentMethod, $accepted, $expectedTotal, $ip) {
                return $this->createPendingOrder($customer, $address, $couponCode, $method, $paymentMethod, $accepted, $expectedTotal, $ip);
            });
        } finally {
            $lock->release();
        }

        // از اینجا به بعد سفارش در دیتابیس هست و موجودی رزرو شده؛ هر شکستی باید موجودی را برگرداند
        try {
            $result = $this->payments->driver($order->payment_gateway)->requestPayment($order);
        } catch (\Throwable $e) {
            Log::error('Gateway request exception: ' . $e->getMessage());
            $result = ['ok' => false, 'token' => null, 'url' => null, 'code' => null];
        }

        if (! $result['ok']) {
            $this->release($order, 'gateway_request_failed', ['code' => $result['code']]);

            $label = PaymentManager::label($order->payment_gateway);

            if ($result['code'] === -12) {
                // محدودیت تعداد درخواست درگاه (معمولاً در تست‌های پشت‌سرهم)
                throw new CheckoutException($label . ' به‌خاطر درخواست‌های پشت‌سرهم موقتاً پاسخ نمی‌دهد. چند دقیقه صبر کنید و دوباره تلاش کنید. مبلغی از حساب شما کسر نشده است.');
            }

            throw new CheckoutException('ارتباط با ' . $label . ' برقرار نشد. مبلغی از حساب شما کسر نشده است؛ لطفاً دوباره تلاش کنید یا روش پرداخت دیگری انتخاب کنید.');
        }

        // آدرس درگاه باید https و از دامنه‌های مجاز باشد؛ وگرنه مشتری را به آن‌جا نمی‌فرستیم
        if (! PaymentManager::isTrustedUrl($result['url'])) {
            Log::critical('Untrusted gateway URL blocked', ['order' => $order->order_number, 'gateway' => $order->payment_gateway]);
            $this->release($order, 'untrusted_gateway_url');

            throw new CheckoutException('آدرس درگاه پرداخت معتبر نبود و پرداخت متوقف شد. مبلغی از حساب شما کسر نشده است؛ لطفاً با پشتیبانی تماس بگیرید.');
        }

        $order->forceFill(['payment_authority' => $result['token']])->save();
        $this->logEvent($order, 'redirected_to_gateway', 'انتقال به ' . PaymentManager::label($order->payment_gateway));

        return ['order' => $order, 'url' => $result['url']];
    }

    /**
     * پیش‌شرط‌های پرداخت اقساطی: فعال‌بودن در تنظیمات، کامل‌بودن اطلاعات اتصال و امکان‌سنجی مبلغ از سمت درگاه.
     * اگر درگاه اعلام کند مشتری/مبلغ مجاز نیست، سفارش اصلاً ساخته نمی‌شود.
     */
    private function assertBnplUsable(Customer $customer, ?string $couponCode, string $method, string $paymentMethod): void
    {
        if (! ShopSettings::bnplEnabled($paymentMethod)) {
            throw new CheckoutException('این روش پرداخت در حال حاضر فعال نیست.');
        }

        $driver = $this->payments->driver($paymentMethod);

        if (! ($driver instanceof BnplDriver) || ! $driver->isConfigured()) {
            throw new CheckoutException('این روش پرداخت هنوز راه‌اندازی نشده است. لطفاً روش دیگری انتخاب کنید.');
        }

        $quote = $this->quote($customer, $couponCode, $method);
        $this->assertBnplLimits($paymentMethod, (int) $quote['total']);

        $eligibility = $driver->eligibility((int) $quote['total']);

        if ($eligibility !== null && ! $eligibility['eligible']) {
            throw new CheckoutException(($eligibility['message'] ?: 'برای این مبلغ یا این حساب، پرداخت اقساطی در دسترس نیست.') . ' می‌توانید روش پرداخت دیگری انتخاب کنید.');
        }
    }

    private function assertBnplLimits(string $paymentMethod, int $total): void
    {
        $label = PaymentManager::label($paymentMethod);
        $min = ShopSettings::bnplMin($paymentMethod);
        $max = ShopSettings::bnplMax($paymentMethod);

        if ($min > 0 && $total < $min) {
            throw new CheckoutException($label . ' برای سفارش‌های حداقل ' . number_format($min) . ' تومان است.');
        }

        if ($max > 0 && $total > $max) {
            throw new CheckoutException($label . ' برای سفارش‌های حداکثر ' . number_format($max) . ' تومان است.');
        }
    }

    private function createPendingOrder(Customer $customer, array $address, ?string $couponCode, string $method, string $paymentMethod, bool $accepted, int $expectedTotal, ?string $ip): Order
    {
        $quote = $this->quote($customer, $couponCode, $method);
        $summary = $quote['summary'];

        if (! empty($summary['notices'])) {
            throw new CheckoutException('موجودی یا وضعیت برخی آثار تغییر کرده است. لطفاً سبد خرید را دوباره بررسی کنید.', true);
        }

        if (empty($summary['lines'])) {
            throw new CheckoutException('سبد خرید شما خالی است.', true);
        }

        if ($couponCode !== null && trim($couponCode) !== '' && $quote['coupon_error']) {
            throw new CheckoutException($quote['coupon_error']);
        }

        // حداقل مبلغ سفارش (تنظیمات «تسویه‌حساب» ادمین)
        $minOrder = ShopSettings::minOrderAmount();
        if ($minOrder > 0 && $quote['subtotal'] < $minOrder) {
            throw new CheckoutException('حداقل مبلغ سفارش ' . number_format($minOrder) . ' تومان است. اقلام بیشتری به سبد خرید اضافه کنید.', true);
        }

        // روش ارسال: باید فعال باشد و برای شهر مقصد مجاز باشد (پیک موتوری فقط داخل شهر مبدأ)
        if (empty($quote['methods'])) {
            throw new CheckoutException('در حال حاضر هیچ روش ارسالی فعال نیست. لطفاً بعداً تلاش کنید یا با پشتیبانی تماس بگیرید.');
        }

        if (! isset($quote['methods'][$method])) {
            throw new CheckoutException('روش ارسال انتخاب‌شده معتبر نیست.');
        }

        if (! ShopSettings::methodAvailableFor($quote['methods'][$method], $address['city'])) {
            throw new CheckoutException('«' . $quote['methods'][$method]['label'] . '» فقط برای سفارش‌های داخل شهر ' . ShopSettings::originCity() . ' ممکن است. روش دیگری انتخاب کنید.');
        }

        // مبلغی که مشتری در صفحه دید باید با مبلغ واقعیِ الان یکی باشد (مبلغ کلاینت فقط «مقایسه» می‌شود، هرگز استفاده نمی‌شود)
        if ($expectedTotal !== $quote['total']) {
            throw new CheckoutException('قیمت یا هزینه‌ی ارسال نسبت به صفحه‌ی قبل تغییر کرده است. مبلغ جدید را بررسی و دوباره تأیید کنید.');
        }

        if ($quote['total'] < (int) config('shop.min_payable_toman', 1000)) {
            throw new CheckoutException('مبلغ سفارش کمتر از حداقل قابل پرداخت است.', true);
        }

        // روش پرداخت: باید شناخته‌شده و برای این مبلغ مجاز باشد (سمت سرور؛ مرورگر فقط «درخواست» می‌دهد)
        if (! PaymentManager::isKnown($paymentMethod)) {
            throw new CheckoutException('روش پرداخت انتخاب‌شده معتبر نیست.');
        }

        if ($paymentMethod === PaymentManager::ONLINE) {
            if (! ShopSettings::onlinePaymentEnabled()) {
                throw new CheckoutException('پرداخت آنلاین موقتاً غیرفعال است.');
            }
        } else {
            if (! ShopSettings::bnplEnabled($paymentMethod)) {
                throw new CheckoutException('این روش پرداخت در حال حاضر فعال نیست.');
            }

            $this->assertBnplLimits($paymentMethod, (int) $quote['total']);
        }

        $coupon = $quote['coupon'];

        // رزرو ظرفیت کد تخفیف به‌صورت اتمیک
        if ($coupon) {
            $reserved = Coupon::where('id', $coupon->id)
                ->where(function ($query) {
                    $query->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit');
                })
                ->update(['used_count' => DB::raw('used_count + 1')]);

            if (! $reserved) {
                throw new CheckoutException('ظرفیت استفاده از این کد تخفیف همین الان تمام شد.');
            }
        }

        // کم‌کردن موجودی: هر دستور فقط وقتی اجرا می‌شود که موجودی کافی باشد (اتمیک)
        foreach ($summary['lines'] as $line) {
            $affected = Product::where('id', $line['product_id'])
                ->where('status', 'active')
                ->where('quantity', '>=', $line['qty'])
                ->decrement('quantity', $line['qty']);

            if (! $affected) {
                throw new CheckoutException('موجودی «' . $line['name'] . '» همین الان تغییر کرد. لطفاً سبد خرید را بررسی کنید.', true);
            }
        }

        $ids = array_values(array_unique(array_column($summary['lines'], 'product_id')));
        Product::whereIn('id', $ids)->where('quantity', '<=', 0)->update(['in_stock' => false]);

        $order = Order::create([
            'order_number'         => $this->newOrderNumber(),
            'customer_id'          => $customer->id,
            'coupon_id'            => $coupon ? $coupon->id : null,
            'status'               => 'pending',
            'total_price'          => $quote['total'],
            'discount_amount'      => $quote['discount'],
            'shipping_cost'        => $quote['shipping'],
            'shipping_method'      => $method,
            'shipping_postpaid'    => $quote['shipping_postpaid'],
            'shipping_name'        => $address['name'],
            'shipping_province'    => $address['province'],
            'shipping_city'        => $address['city'],
            'shipping_address'     => $address['address'],
            'shipping_postal_code' => $address['postal_code'],
            'shipping_phone'       => $address['phone'],
            'payment_gateway'      => $paymentMethod,
            'payment_status'       => 'pending',
            'expires_at'           => now()->addMinutes(ShopSettings::reservationMinutes()),
            'terms_accepted_at'    => $accepted ? now() : null,
            'ip_address'           => $ip,
        ]);

        // عکس لحظه‌ی خرید: قیمت و نام همان لحظه (حتی اگر بعداً محصول تغییر کند)
        $meta = Product::whereIn('id', $ids)->get(['id', 'sku', 'cost_price'])->keyBy('id');
        $boxIds = array_values(array_filter(array_unique(array_column($summary['lines'], 'box_id'))));
        $boxCosts = $boxIds ? \App\Models\GiftBox::whereIn('id', $boxIds)->pluck('cost_price', 'id')->all() : [];

        foreach ($summary['lines'] as $line) {
            $m = isset($meta[$line['product_id']]) ? $meta[$line['product_id']] : null;

            // قیمت محصول و باکس جدا ذخیره می‌شوند: «price» فقط قیمت خودِ محصول است (مثل قبل)
            // و باکس هدیه با اسنپ‌شات نام/قیمت/قیمت‌تمام‌شده کنارش می‌آید؛ جمع هر ردیف = (price + gift_box_price) × تعداد
            $productPrice = (int) $line['product_price'];
            $boxPrice = (int) $line['box_price'];
            $productOld = ! empty($line['old_price']) ? (int) $line['old_price'] - $boxPrice : null;

            OrderItem::create([
                'order_id'     => $order->id,
                'product_id'   => $line['product_id'],
                'quantity'     => $line['qty'],
                'price'        => $productPrice,
                // قیمت قبل از تخفیف همان لحظه (فقط اگر محصول واقعاً تخفیف داشت) برای «سود شما» در فاکتور
                'original_price' => ($productOld && $productOld > $productPrice) ? $productOld : null,
                'cost_price'   => $m ? (int) $m->cost_price : 0,
                'product_name' => $line['name'],
                'product_sku'  => $m ? $m->sku : null,
                'gift_box_id'    => $line['box_id'],
                'gift_box_name'  => $line['box_id'] ? $line['box_name'] : null,
                'gift_box_price' => $boxPrice,
                'gift_box_cost'  => $line['box_id'] && isset($boxCosts[$line['box_id']]) ? (int) $boxCosts[$line['box_id']] : 0,
            ]);
        }

        if ($coupon) {
            CouponUsage::create(['coupon_id' => $coupon->id, 'customer_id' => $customer->id, 'order_id' => $order->id]);
        }

        $this->logEvent($order, 'created', 'سفارش ثبت و موجودی رزرو شد', ['total' => $quote['total']]);

        return $order;
    }

    private function newOrderNumber(): string
    {
        do {
            $number = (string) random_int(10000000, 99999999);
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }

    /**
     * سفارش‌های «در انتظار پرداخت» قبلیِ مشتری را تعیین‌تکلیف می‌کند.
     * اگر پرداختی واقعاً انجام شده باشد، همان‌جا نهایی می‌شود و مشتری سفارش تکراری نمی‌سازد.
     */
    private function settleStalePending(Customer $customer): void
    {
        $stale = Order::where('customer_id', $customer->id)
            ->where('payment_status', 'pending')
            ->whereNull('stock_released_at')
            ->get();

        foreach ($stale as $old) {
            if (! $old->payment_authority) {
                $this->release($old, 'replaced_by_new_checkout');
                continue;
            }

            $verify = $this->payments->driver($old->payment_gateway)->verifyPayment($old);

            if ($verify['state'] === 'paid') {
                $this->markPaid($old, $verify);

                throw new CheckoutException('پرداخت سفارش قبلی شما تأیید شد. سفارش را در بخش «سفارش‌های من» ببینید.');
            }

            if ($verify['state'] === 'failed') {
                $this->release($old, 'replaced_by_new_checkout');
                continue;
            }

            throw new CheckoutException('وضعیت پرداخت قبلی شما در حال بررسی است. چند دقیقه‌ی دیگر دوباره تلاش کنید.');
        }
    }

    /* =================================================================
     |  بازگشت از درگاه
     | =================================================================
     */

    /**
     * @param bool $gatewayOk  آیا درگاه Status=OK فرستاده (فقط یک «ادعاست»، تا verify نشود معتبر نیست)
     * @param bool $isOwner    آیا درخواست‌دهنده همان مشتری صاحب سفارش است
     */
    public function handleCallback(Order $order, bool $gatewayOk, bool $isOwner): void
    {
        if ($order->payment_status === 'paid') {
            return;
        }

        if (! $gatewayOk) {
            // انصراف/ناموفق بودن را فقط خود مشتری می‌تواند ثبت کند؛ کس دیگری با دانستن Authority نمی‌تواند سفارش را خراب کند
            if ($isOwner) {
                $this->release($order, 'gateway_cancelled');
            }

            return;
        }

        // اگر سفارش بین‌راه منقضی و موجودی‌اش آزاد شده، اول دوباره رزرو می‌کنیم.
        // اگر نشد، verify نمی‌کنیم تا طبق قوانین درگاه مبلغ به حساب مشتری برگردد.
        if ($order->stock_released_at !== null && ! $this->reserveAgain($order)) {
            $this->logEvent($order, 'late_payment_no_stock', 'پرداخت دیرهنگام و نبود موجودی؛ تأیید نشد');

            return;
        }

        $this->settle($order, $isOwner);
    }

    /** نتیجه: paid | failed | unknown */
    private function settle(Order $order, bool $mayFail): string
    {
        $verify = $this->payments->driver($order->payment_gateway)->verifyPayment($order);

        if ($verify['state'] === 'paid') {
            $this->markPaid($order, $verify);

            return 'paid';
        }

        if ($verify['state'] === 'failed') {
            if ($mayFail) {
                $this->release($order, 'verify_failed', ['code' => $verify['code']]);
            }

            return 'failed';
        }

        // نامعلوم: سفارش و موجودی را نگه می‌داریم و بعداً دوباره بررسی می‌شود
        $order->forceFill(['expires_at' => now()->addMinutes(10)])->save();
        $this->logEvent($order, 'verify_unknown', 'نتیجه‌ی تأیید پرداخت نامعلوم بود؛ بررسی مجدد زمان‌بندی شد');

        return 'unknown';
    }

    /** برای صفحه‌ی نتیجه: اگر هنوز نامعلوم است، حداکثر هر ۲۰ ثانیه یک بار دوباره verify می‌کند */
    public function retryPending(Order $order): void
    {
        if ($order->payment_status !== 'pending' || ! $order->payment_authority || $order->stock_released_at !== null) {
            return;
        }

        if (! Cache::add('verify-retry:' . $order->id, 1, 20)) {
            return;
        }

        $this->settle($order, true);
    }

    /**
     * نهایی‌کردن پرداخت موفق. فقط «اولین» فراخوانی اثر می‌گذارد (UPDATE شرطی).
     */
    public function markPaid(Order $order, array $verify): bool
    {
        return DB::transaction(function () use ($order, $verify) {
            $won = Order::where('id', $order->id)
                ->where('payment_status', '!=', 'paid')
                ->update([
                    'payment_status'    => 'paid',
                    'status'            => 'processing',
                    'paid_at'           => now(),
                    'transaction_id'    => $verify['ref_id'],
                    'payment_card_pan'  => $verify['card_pan'],
                    'stock_released_at' => null,
                    'updated_at'        => now(),
                ]);

            if (! $won) {
                return false;
            }

            // اگر کد تخفیفِ این سفارش در لغو قبلی آزاد شده بود، دوباره ثبت می‌شود (پرداخت واقعی انجام شده)
            if ($order->coupon_id && ! CouponUsage::where('order_id', $order->id)->exists()) {
                CouponUsage::create(['coupon_id' => $order->coupon_id, 'customer_id' => $order->customer_id, 'order_id' => $order->id]);
                Coupon::where('id', $order->coupon_id)->increment('used_count');
            }

            // اقلام خریداری‌شده از سبد مشتری برداشته می‌شود
            $cart = Cart::where('customer_id', $order->customer_id)->first();

            if ($cart) {
                // فقط ردیف‌هایی که واقعاً در این سفارش بودند (محصول + باکس) پاک می‌شوند؛ اگر مشتری
                // در این فاصله همان محصول را با باکس دیگری به سبد اضافه کرده، آن ردیف سر جایش می‌ماند
                foreach (OrderItem::where('order_id', $order->id)->get(['product_id', 'gift_box_id']) as $bought) {
                    CartItem::where('cart_id', $cart->id)
                        ->where('product_id', $bought->product_id)
                        ->where('box_key', (int) $bought->gift_box_id)
                        ->delete();
                }
            }

            $this->logEvent($order, 'paid', 'پرداخت تأیید شد (' . PaymentManager::label($order->payment_gateway) . ')', [
                'ref_id' => $verify['ref_id'],
                'code'   => isset($verify['code']) ? $verify['code'] : null,
            ]);

            return true;
        });
    }

    /* =================================================================
     |  آزادسازی موجودی
     | =================================================================
     */

    /**
     * سفارش پرداخت‌نشده را لغو و موجودی (و ظرفیت کد تخفیف) را برمی‌گرداند.
     * با یک UPDATE شرطی «ادعا» می‌شود؛ پس حتی با اجرای هم‌زمان، موجودی فقط یک بار برمی‌گردد.
     * سفارش پرداخت‌شده هرگز آزاد نمی‌شود.
     */
    public function release(Order $order, string $reason, array $meta = []): void
    {
        DB::transaction(function () use ($order, $reason, $meta) {
            $claimed = Order::where('id', $order->id)
                ->whereNull('stock_released_at')
                ->where('payment_status', '!=', 'paid')
                ->update([
                    'stock_released_at' => now(),
                    'status'            => 'cancelled',
                    'payment_status'    => 'failed',
                    'updated_at'        => now(),
                ]);

            if (! $claimed) {
                return;
            }

            $items = OrderItem::where('order_id', $order->id)->get();

            foreach ($items as $item) {
                Product::where('id', $item->product_id)->increment('quantity', $item->quantity);
            }

            Product::whereIn('id', $items->pluck('product_id'))->where('quantity', '>', 0)->update(['in_stock' => true]);

            if ($order->coupon_id) {
                $deleted = CouponUsage::where('order_id', $order->id)->delete();

                if ($deleted) {
                    Coupon::where('id', $order->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
                }
            }

            $this->logEvent($order, 'released', 'سفارش لغو و موجودی آزاد شد (' . $reason . ')', $meta);
        });
    }

    /**
     * لغو سفارشِ پرداخت‌شده توسط ادمین. وضعیت «لغوشده» می‌شود (از فروش داشبورد کم می‌شود) و
     * اگر هنوز ارسال نشده باشد موجودی به انبار برمی‌گردد. بازگشت وجه جداست:
     * اقساطی را خود درگاه برمی‌گرداند (cancel)، پرداخت آنلاین را باید از پنل زرین‌پال برگرداند.
     */
    public function cancelPaid(Order $order, ?string $note, ?int $adminId): bool
    {
        return DB::transaction(function () use ($order, $note, $adminId) {
            $before = Order::where('id', $order->id)->value('status');

            $claimed = Order::where('id', $order->id)
                ->where('payment_status', 'paid')
                ->whereNotIn('status', ['cancelled', 'delivered'])
                ->update(['status' => 'cancelled', 'updated_at' => now()]);

            if (! $claimed) {
                return false;
            }

            $restocked = false;

            // کالا هنوز بسته‌بندی/ارسال نشده (در حال آماده‌سازی)؛ موجودی برمی‌گردد
            if ($before === 'processing') {
                $items = OrderItem::where('order_id', $order->id)->get();

                foreach ($items as $item) {
                    Product::where('id', $item->product_id)->increment('quantity', $item->quantity);
                }

                Product::whereIn('id', $items->pluck('product_id'))->where('quantity', '>', 0)->update(['in_stock' => true]);
                $restocked = true;
            }

            $this->logEvent($order, 'cancelled_paid', 'سفارش پرداخت‌شده توسط ادمین لغو شد' . ($note ? ': ' . $note : ''), [
                'admin_id'  => $adminId,
                'restocked' => $restocked,
                'gateway'   => $order->payment_gateway,
            ]);

            return true;
        });
    }

    /** رزرو دوباره‌ی موجودی برای سفارشی که قبلاً آزاد شده بود (پرداخت دیرهنگام) */
    private function reserveAgain(Order $order): bool
    {
        try {
            DB::transaction(function () use ($order) {
                $items = OrderItem::where('order_id', $order->id)->get();

                foreach ($items as $item) {
                    $affected = Product::where('id', $item->product_id)
                        ->where('status', 'active')
                        ->where('quantity', '>=', $item->quantity)
                        ->decrement('quantity', $item->quantity);

                    if (! $affected) {
                        throw new CheckoutException('stock');
                    }
                }

                Product::whereIn('id', $items->pluck('product_id'))->where('quantity', '<=', 0)->update(['in_stock' => false]);

                Order::where('id', $order->id)->update([
                    'stock_released_at' => null,
                    'status'            => 'pending',
                    'payment_status'    => 'pending',
                ]);
            });
        } catch (CheckoutException $e) {
            return false;
        }

        $order->refresh();
        $this->logEvent($order, 'reserved_again', 'موجودی دوباره رزرو شد');

        return true;
    }

    /* =================================================================
     |  سفارش‌های منقضی
     | =================================================================
     */

    /** هر چند دقیقه (دستور orders:expire-pending) اجرا می‌شود */
    public function reconcileExpired(int $limit = 50): int
    {
        $orders = Order::where('payment_status', 'pending')
            ->whereNull('stock_released_at')
            ->where('expires_at', '<', now())
            ->orderBy('id')
            ->limit($limit)
            ->get();

        foreach ($orders as $order) {
            if ($order->payment_authority) {
                $verify = $this->payments->driver($order->payment_gateway)->verifyPayment($order);

                if ($verify['state'] === 'paid') {
                    $this->markPaid($order, $verify);
                    continue;
                }

                if ($verify['state'] === 'unknown' && $order->created_at && $order->created_at->gt(now()->subHours(3))) {
                    $order->forceFill(['expires_at' => now()->addMinutes(10)])->save();
                    continue;
                }
            }

            $this->release($order, 'expired');
        }

        return $orders->count();
    }

    /** اگر دستور زمان‌بندی‌شده اجرا نشود، سبد/تسویه‌حساب هم حداکثر دقیقه‌ای یک بار این کار را انجام می‌دهد */
    public function maybeReconcile(): void
    {
        if (Cache::add('mq:reconcile-expired', 1, 60)) {
            try {
                $this->reconcileExpired(5);
            } catch (\Throwable $e) {
                Log::warning('Lazy reconcile failed: ' . $e->getMessage());
            }
        }
    }

    /* =================================================================
     |  دفتر رویدادها
     | =================================================================
     */

    public function logEvent(Order $order, string $type, ?string $message = null, array $meta = []): void
    {
        OrderEvent::create([
            'order_id'   => $order->id,
            'type'       => $type,
            'message'    => $message,
            'meta'       => $meta ?: null,
            'ip'         => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
