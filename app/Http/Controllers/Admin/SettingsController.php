<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Services\Payments\PaymentManager;
use App\Support\Digits;
use App\Support\ShopSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SettingsController extends Controller
{
    /* -----------------------------------------------------------------
     |  اطلاعات فروشگاه
     | -----------------------------------------------------------------
     */
 
    public function details()
    {
        $settings = StoreSetting::where('group', 'details')->pluck('value', 'key');
 
        // برای انتخاب «اثر منتخب صفحه‌ی اصلی»: فقط محصولات فعال
        $products = Product::where('status', 'active')->orderBy('name')->get(['id', 'name']);
 
        return view('admin.apps.app-ecommerce-settings-details', [
            'settings' => $settings,
            'products' => $products,
        ]);
    }
 
    public function updateDetails(Request $request)
    {
        $validated = $request->validate($this->storyRules() + [
            'store_name'          => 'required|string|max:255',
            'store_phone'         => 'nullable|string|max:20',
            'store_email'         => 'nullable|email|max:255',
            'store_address'       => 'nullable|string|max:1000',
            'footer_about_text_1' => 'nullable|string|max:2000',
            'footer_about_text_2' => 'nullable|string|max:2000',
            'social_instagram'    => 'nullable|url|max:255',
            // واتساپ: لینک (https://wa.me/...) یا فقط شماره‌ی موبایل. قوانین به‌صورت آرایه نوشته شده
            // چون الگوی regex شامل | هست و توی رشته‌ی معمولی قوانین رو تکه‌تکه می‌کرد
            'social_whatsapp'     => ['nullable', 'string', 'max:255', 'regex:/^(https?:\/\/\S+|\+?[0-9۰-۹٠-٩\s\-]{10,16})$/u'],
            // تلگرام: آیدی (با @ یا بدون @) یا لینک t.me
            'social_telegram'     => ['nullable', 'string', 'max:255', 'regex:/^(https?:\/\/\S+|@?[A-Za-z0-9_]{5,32})$/'],
            // ایتا: آیدی (با @ یا بدون @) یا لینک eitaa.com
            'social_eitaa'        => ['nullable', 'string', 'max:255', 'regex:/^(https?:\/\/\S+|@?[A-Za-z0-9_]{3,})$/'],
            'social_linkedin'     => 'nullable|url|max:255',
            // صفحه‌ی اصلی: نوار اعلان (متن خالی = نوار خاموش) و اثر منتخب
            'home_announcement_text'   => 'nullable|string|max:160',
            'home_announcement_link'   => ['nullable', 'string', 'max:255', 'regex:/^(\/|https?:\/\/)\S*$/'],
            'home_featured_product_id' => 'nullable|integer|exists:products,id',
            'footer_copyright'    => 'nullable|string|max:500',
            'store_logo'          => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'footer_logo'         => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'license_image_1'     => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'license_image_2'     => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
        ], [
            'home_announcement_link.regex' => 'لینک نوار اعلان باید با / (مثل /shop) یا https:// شروع شود.',
            'social_whatsapp.regex' => 'واتس‌اپ را به‌صورت لینک (مثل https://wa.me/989121234567) یا فقط شماره‌ی موبایل (مثل 09121234567) وارد کنید.',
            'social_telegram.regex' => 'تلگرام را به‌صورت آیدی (مثل @minayeghasedak، حداقل ۵ کاراکتر انگلیسی) یا لینک t.me وارد کنید.',
            'social_eitaa.regex'    => 'ایتا را به‌صورت آیدی (مثل @Minayeghasedak) یا لینک eitaa.com وارد کنید.',
        ]);
 
        // لوگوی هدر، لوگوی فوتر، و نمادهای اعتماد - هرکدوم فایل جدا و مستقل
        $imageKeys = ['store_logo', 'footer_logo', 'license_image_1', 'license_image_2'];
 
        foreach ($validated as $key => $value) {
            if (in_array($key, $imageKeys)) {
                continue;
            }
            StoreSetting::updateOrCreate(
                ['key' => $key],
                ['group' => 'details', 'value' => $value]
            );
        }
 
        foreach ($imageKeys as $key) {
            $this->handleImageUpload($request, $key, 'details');
        }
 
        return back()->with('success', 'اطلاعات فروشگاه با موفقیت ذخیره شد.');
    }
 
    /**
     * قوانین فیلدهای «روایت اثر» (هر هنر: ۵ فیلد) + نکات نگهداری.
     * فیلد خالی یعنی «از متن پیش‌فرض استفاده شود».
     */
    private function storyRules(): array
    {
        $rules = ['story_care_tips' => 'nullable|string|max:1000'];
 
        foreach (['turquoise', 'enamel'] as $family) {
            $rules["story_{$family}_highlight_title"] = 'nullable|string|max:80';
            $rules["story_{$family}_highlight_text"]  = 'nullable|string|max:400';
            $rules["story_{$family}_story_title"]     = 'nullable|string|max:120';
            $rules["story_{$family}_story_text"]      = 'nullable|string|max:1500';
            $rules["story_{$family}_short_text"]      = 'nullable|string|max:300';
        }
 
        return $rules;
    }

    /* -----------------------------------------------------------------
     |  ارسال و تحویل
     | -----------------------------------------------------------------
     | روش‌های فعال و هزینه‌ها مستقیم در تسویه‌حساب مشتری استفاده می‌شوند (ShopSettings).
     */

    public function shipping()
    {
        return view('admin.apps.app-ecommerce-settings-shipping', [
            'settings' => StoreSetting::where('group', 'shipping')->pluck('value', 'key'),
        ]);
    }

    public function updateShipping(Request $request)
    {
        $request->merge([
            'estimated_delivery_text' => Digits::text($request->input('estimated_delivery_text'), 255),
            'shipping_origin_city'    => Digits::text($request->input('shipping_origin_city'), 100),
        ]);

        $validated = $request->validate([
            'post_pishtaz_cost'       => 'nullable|integer|min:0|max:100000000',
            'post_normal_cost'        => 'nullable|integer|min:0|max:100000000',
            'motor_courier_cost'      => 'nullable|integer|min:0|max:100000000',
            'free_shipping_threshold' => 'nullable|integer|min:0|max:100000000000',
            'estimated_delivery_text' => 'nullable|string|max:255',
            'shipping_origin_city'    => 'nullable|string|max:100',
        ], [
            '*.integer' => 'مبلغ‌ها فقط عدد (تومان) و بدون حرف و جداکننده باشند.',
            '*.min'     => 'مبلغ نمی‌تواند منفی باشد.',
        ]);

        $enabled = [];
        foreach (array_keys(ShopSettings::METHODS) as $method) {
            $enabled[$method] = $request->boolean($method . '_enabled');
            $validated[$method . '_enabled'] = $enabled[$method];
            // پس‌کرایه: هزینه‌ی ارسال هنگام تحویل پرداخت شود
            $validated[$method . '_postpaid'] = $request->boolean($method . '_postpaid');
        }

        // اگر هیچ روشی فعال نباشد مشتری نمی‌تواند سفارش بدهد؛ پس اجازه‌ی ذخیره نمی‌دهیم
        if (! in_array(true, $enabled, true)) {
            return back()->withInput()->withErrors(['post_pishtaz_enabled' => 'حداقل یک روش ارسال باید فعال باشد، وگرنه مشتری نمی‌تواند سفارش بدهد.']);
        }

        // پیک موتوری فقط «داخل شهر مبدأ» معنی دارد
        if ($enabled['motor_courier'] && ! filled($validated['shipping_origin_city'] ?? null)) {
            return back()->withInput()->withErrors(['shipping_origin_city' => 'برای پیک موتوری، «مبدأ ارسال» (شهر فروشگاه) را وارد کنید تا فقط برای همان شهر نمایش داده شود.']);
        }

        $this->saveGroup('shipping', $validated);

        return back()->with('success', 'تنظیمات ارسال و تحویل ذخیره شد و همین حالا در تسویه‌حساب اعمال می‌شود.');
    }

    /* -----------------------------------------------------------------
     |  تسویه‌حساب و سفارش
     | -----------------------------------------------------------------
     */

    public function checkout()
    {
        return view('admin.apps.app-ecommerce-settings-checkout', [
            'settings' => StoreSetting::where('group', 'checkout')->pluck('value', 'key'),
        ]);
    }

    public function updateCheckout(Request $request)
    {
        $request->merge([
            'order_success_message' => Digits::text($request->input('order_success_message'), 1000),
            'warranty_text'         => Digits::text($request->input('warranty_text'), 600),
            'order_number_prefix'   => trim((string) $request->input('order_number_prefix')),
        ]);

        $validated = $request->validate([
            'min_order_amount'      => 'nullable|integer|min:0|max:100000000000',
            'order_success_message' => 'nullable|string|max:1000',
            'order_number_prefix'   => ['nullable', 'regex:/^[A-Za-z0-9\-_]{0,10}$/'],
            'reservation_minutes'   => 'required|integer|min:5|max:180',
            'max_qty_per_item'      => 'required|integer|min:1|max:50',
            'withdrawal_days'       => 'required|integer|min:1|max:30',
            'warranty_text'         => 'nullable|string|max:600',
        ], [
            'order_number_prefix.regex'    => 'پیشوند فقط حرف انگلیسی، عدد، خط تیره و حداکثر ۱۰ کاراکتر باشد (مثل MQ-).',
            'reservation_minutes.required' => 'مهلت پرداخت را وارد کنید.',
            'reservation_minutes.min'      => 'مهلت پرداخت حداقل ۵ دقیقه است.',
            'reservation_minutes.max'      => 'مهلت پرداخت حداکثر ۱۸۰ دقیقه است.',
            'max_qty_per_item.min'         => 'حداکثر تعداد هر اثر حداقل ۱ است.',
            'max_qty_per_item.max'         => 'حداکثر تعداد هر اثر حداکثر ۵۰ است.',
            'withdrawal_days.min'          => 'مهلت انصراف حداقل ۱ روز است.',
            'withdrawal_days.max'          => 'مهلت انصراف حداکثر ۳۰ روز است.',
        ]);

        $validated['require_terms_acceptance'] = $request->boolean('require_terms_acceptance');

        $this->saveGroup('checkout', $validated);

        return back()->with('success', 'تنظیمات تسویه‌حساب و سفارش ذخیره شد و همین حالا اعمال می‌شود.');
    }

    /* -----------------------------------------------------------------
     |  پرداخت‌ها
     | -----------------------------------------------------------------
     | مرچنت‌کد زرین‌پال عمداً در پنل ذخیره نمی‌شود و فقط از فایل .env سرور خوانده می‌شود:
     | اگر کسی به پنل ادمین نفوذ کند، نباید به کلید پرداخت دسترسی پیدا کند.
     */

    public function payments()
    {
        $settings = StoreSetting::where('group', 'payments')->pluck('value', 'key');

        return view('admin.apps.app-ecommerce-settings-payments', [
            'settings'           => $settings,
            'merchantConfigured' => (bool) preg_match('/^[0-9a-fA-F\-]{36}$/', (string) config('shop.zarinpal.merchant_id')),
            'sandbox'            => (bool) config('shop.zarinpal.sandbox'),
            'isProduction'       => app()->environment('production'),
            // مقدارهای قدیمی که در نسخه‌ی قبلی این صفحه ذخیره شده‌اند
            'hasStoredMerchant'  => filled($settings['merchant_id'] ?? null),
            'bnpl'               => collect(ShopSettings::BNPL_KEYS)->mapWithKeys(fn ($key) => [$key => [
                'label'      => PaymentManager::label($key),
                'configured' => ShopSettings::bnplConfigured($key),
                'callback'   => route('payment.bnpl.callback', $key),
                'env_prefix' => strtoupper($key),
            ]])->all(),
        ]);
    }

    public function updatePayments(Request $request)
    {
        $validated = $request->validate([
            'snapppay_min_amount' => 'nullable|integer|min:0|max:100000000000',
            'snapppay_max_amount' => 'nullable|integer|min:0|max:100000000000',
            'torobpay_min_amount' => 'nullable|integer|min:0|max:100000000000',
            'torobpay_max_amount' => 'nullable|integer|min:0|max:100000000000',
        ], [
            '*.integer' => 'مبلغ‌ها فقط عدد (تومان) و بدون حرف و جداکننده باشند.',
            '*.min'     => 'مبلغ نمی‌تواند منفی باشد.',
        ]);

        foreach (ShopSettings::BNPL_KEYS as $key) {
            $min = (int) ($validated[$key . '_min_amount'] ?? 0);
            $max = (int) ($validated[$key . '_max_amount'] ?? 0);

            if ($min > 0 && $max > 0 && $max < $min) {
                return back()->withInput()->withErrors([$key . '_max_amount' => 'حداکثر مبلغ نمی‌تواند از حداقل کمتر باشد (' . PaymentManager::label($key) . ').']);
            }
        }

        $flags = [
            'online_payment_enabled' => $request->boolean('online_payment_enabled'),
            'snapppay_enabled'       => $request->boolean('snapppay_enabled'),
            'torobpay_enabled'       => $request->boolean('torobpay_enabled'),
            'bnpl_show_on_cart'      => $request->boolean('bnpl_show_on_cart'),
        ];

        // حداقل یک روش پرداخت باید فعال باشد، وگرنه مشتری نمی‌تواند خرید را کامل کند
        if (! in_array(true, [$flags['online_payment_enabled'], $flags['snapppay_enabled'], $flags['torobpay_enabled']], true)) {
            return back()->withInput()->withErrors(['online_payment_enabled' => 'حداقل یک روش پرداخت باید فعال باشد، وگرنه مشتری نمی‌تواند خرید را کامل کند.']);
        }

        $this->saveGroup('payments', $flags + array_map(fn ($v) => (string) ($v ?? ''), $validated));

        $notReady = [];
        foreach (ShopSettings::BNPL_KEYS as $key) {
            if ($flags[$key . '_enabled'] && ! ShopSettings::bnplConfigured($key)) {
                $notReady[] = PaymentManager::label($key);
            }
        }

        // پاک‌سازی کلیدهای نسخه‌ی قبلی (از جمله مرچنت‌کدی که ممکن است در دیتابیس مانده باشد)
        StoreSetting::where('group', 'payments')
            ->whereIn('key', ['payment_gateway', 'merchant_id', 'sandbox_mode', 'cod_enabled'])
            ->delete();

        if ($notReady) {
            return back()->with('success', 'تنظیمات پرداخت ذخیره شد.')
                ->with('warning', 'اطلاعات اتصال این روش‌ها هنوز در فایل .env کامل نیست و تا کامل نشود به مشتری نمایش داده نمی‌شوند: ' . implode('، ', $notReady));
        }

        return back()->with('success', 'تنظیمات پرداخت ذخیره شد.');
    }

    /* -----------------------------------------------------------------
     |  اعلان‌ها
     | -----------------------------------------------------------------
     */

    public function notifications()
    {
        return view('admin.apps.app-ecommerce-settings-notifications', [
            'settings' => StoreSetting::where('group', 'notifications')->pluck('value', 'key'),
        ]);
    }

    public function updateNotifications(Request $request)
    {
        $request->merge(['admin_notification_phone' => Digits::phone($request->input('admin_notification_phone'))]);

        $validated = $request->validate([
            'admin_notification_phone' => ['nullable', 'regex:/^09[0-9]{9}$/'],
            'admin_notification_email' => 'nullable|email|max:255',
        ], [
            'admin_notification_phone.regex' => 'شماره موبایل باید با 09 شروع شود و 11 رقم باشد.',
        ]);

        foreach ([
            'sms_notify_order_placed',
            'sms_notify_order_shipped',
            'sms_notify_order_delivered',
            'sms_notify_order_cancelled',
            'sms_send_invoice_link',
        ] as $checkbox) {
            $validated[$checkbox] = $request->boolean($checkbox);
        }

        $this->saveGroup('notifications', $validated);

        return back()->with('success', 'تنظیمات اعلان‌ها ذخیره شد.');
    }

    /* -----------------------------------------------------------------
     |  هلپرهای مشترک
     | -----------------------------------------------------------------
     */
 
    private function saveGroup(string $group, array $data): void
    {
        foreach ($data as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }
 
            StoreSetting::updateOrCreate(
                ['key' => $key],
                ['group' => $group, 'value' => $value]
            );
        }
    }
 
    private function handleImageUpload(Request $request, string $key, string $group)
    {
        if (! $request->hasFile($key)) {
            return;
        }
 
        $file = $request->file($key);

        // پسوند از «محتوای واقعی فایل» تعیین می‌شود نه از اسمی که کاربر فرستاده (جلوگیری از آپلود shell.php با ظاهر عکس)
        $extension = strtolower((string) $file->extension());
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return;
        }

        $filename = $key . '-' . Str::random(16) . '.' . $extension;
        $file->move(public_path('images/settings'), $filename);
 
        StoreSetting::updateOrCreate(
            ['key' => $key],
            ['group' => $group, 'value' => 'images/settings/' . $filename]
        );
    }
}
