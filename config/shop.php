<?php

/*
|--------------------------------------------------------------------------
| تنظیمات فروشگاه (سبد خرید، ارسال، پرداخت)
|--------------------------------------------------------------------------
| مقدارهای حساس (مرچنت‌کد) فقط از فایل .env خوانده می‌شوند و هرگز داخل کد یا صفحه نمی‌آیند.
*/

return [

    // حداکثر تعداد از هر محصول در یک سفارش (سقف دیگر موجودی انبار است)
    'max_qty_per_item' => 10,

    // مدت نگه‌داشتن موجودی برای سفارشِ «در انتظار پرداخت» (دقیقه).
    // بعد از این مدت، اگر پرداخت تأیید نشده باشد موجودی آزاد می‌شود.
    'reservation_minutes' => 30,

    // هزینه ارسال (تومان). ۰ یعنی ارسال رایگان.
    // اگر فروشگاه هزینه‌ی ارسال می‌گیرد، در .env بنویسید: SHOP_SHIPPING_COST=50000
    'shipping_cost' => (int) env('SHOP_SHIPPING_COST', 0),

    // سفارش‌های بالاتر از این مبلغ (تومان) ارسال رایگان می‌شوند؛ خالی = بدون سقف رایگان
    'free_shipping_over' => env('SHOP_FREE_SHIPPING_OVER') !== null && env('SHOP_FREE_SHIPPING_OVER') !== ''
        ? (int) env('SHOP_FREE_SHIPPING_OVER')
        : null,

    // حداقل مبلغ قابل پرداخت (تومان). حداقل زرین‌پال ۱۰٬۰۰۰ ریال یعنی ۱٬۰۰۰ تومان است.
    'min_payable_toman' => 1000,

    'zarinpal' => [
        'merchant_id' => env('ZARINPAL_MERCHANT_ID'),
        // محیط آزمایشی فقط وقتی کار می‌کند که APP_ENV برابر production نباشد؛
        // یعنی اگر اشتباهاً روی سرور واقعی هم true بماند، پرداخت آزمایشی (جعلی) پذیرفته نمی‌شود.
        'sandbox' => filter_var(env('ZARINPAL_SANDBOX', false), FILTER_VALIDATE_BOOLEAN)
            && env('APP_ENV') !== 'production',
        'timeout' => 15,
    ],

    // متن‌های قانونی نمایش‌داده‌شده بعد از سفارش (ماده ۳۴ قانون تجارت الکترونیکی).
    // پیش از راه‌اندازی، یک بار وکیل یا مشاور حقوقی این متن‌ها را ببیند.
    'legal' => [
        'withdrawal_days' => 7,
        'warranty_text'   => 'تمام آثار با تضمین اصالت عرضه می‌شوند. در صورت هرگونه مشکل در کیفیت یا آسیب‌دیدگی در مسیر ارسال، از طریق راه‌های ارتباطی فروشگاه پیگیری کنید.',
    ],

    // دامنه‌هایی که مشتری مجاز است به آن‌ها منتقل شود (صفحه‌ی پرداخت درگاه‌ها). دامنه‌ی دیگری در .env اضافه کنید:
    // GATEWAY_EXTRA_HOSTS=pay.example.ir,other.example.com
    'gateway_hosts' => array_values(array_filter(array_merge(
        ['zarinpal.com', 'snapppay.ir', 'torobpay.com', 'torob.com'],
        array_map('trim', explode(',', (string) env('GATEWAY_EXTRA_HOSTS', '')))
    ))),

    // درگاه‌های پرداخت اقساطی. اطلاعات اتصال (کلید و رمز) را فقط در فایل .env بگذارید؛ هرگز در پنل ادمین ذخیره نمی‌شود.
    // آدرس‌ها و نام فیلدها بر اساس مستندات منتشرشده‌ی هر درگاه است؛ بعد از دریافت مستندات رسمی پذیرنده (پرتال اسنپ‌پی/ترب‌پی)
    // یک بار با محیط آزمایشی تطبیق دهید و در صورت تفاوت، همین‌جا اصلاح کنید.
    'bnpl' => [
        'snapppay' => [
            'base_url'        => env('SNAPPPAY_BASE_URL'),
            'client_id'       => env('SNAPPPAY_CLIENT_ID'),
            'client_secret'   => env('SNAPPPAY_CLIENT_SECRET'),
            'username'        => env('SNAPPPAY_USERNAME'),
            'password'        => env('SNAPPPAY_PASSWORD'),
            'scope'           => env('SNAPPPAY_SCOPE', 'online-merchant'),
            // نوع کمیسیون هر دسته را مسئول حساب اسنپ‌پی شما اعلام می‌کند
            'commission_type' => (int) env('SNAPPPAY_COMMISSION_TYPE', 100),
            'category'        => env('SNAPPPAY_CATEGORY', 'handicraft'),
            'unit_multiplier' => 10, // تومان ← ریال
            'timeout'         => 15,
            'paths' => [
                'token'         => '/api/online/v1/oauth/token',
                'eligible'      => '/api/online/offer/v1/eligible',
                'payment_token' => '/api/online/payment/v1/token',
                'verify'        => '/api/online/payment/v1/verify',
                'settle'        => '/api/online/payment/v1/settle',
                'status'        => '/api/online/payment/v1/status',
                'cancel'        => '/api/online/payment/v1/cancel',
            ],
        ],
        'torobpay' => [
            'base_url'        => env('TOROBPAY_BASE_URL'),
            'client_id'       => env('TOROBPAY_CLIENT_ID'),
            'client_secret'   => env('TOROBPAY_CLIENT_SECRET'),
            'username'        => env('TOROBPAY_USERNAME'),
            'password'        => env('TOROBPAY_PASSWORD'),
            'scope'           => env('TOROBPAY_SCOPE'),
            'commission_type' => (int) env('TOROBPAY_COMMISSION_TYPE', 0),
            'category'        => env('TOROBPAY_CATEGORY', 'handicraft'),
            'unit_multiplier' => (int) env('TOROBPAY_UNIT_MULTIPLIER', 10),
            'timeout'         => 15,
            // مسیرهای ترب‌پی را از مستندات رسمی پذیرنده تأیید کنید (اینجا مشابه اسنپ‌پی فرض شده‌اند)
            'paths' => [
                'token'         => '/api/online/v1/oauth/token',
                'eligible'      => '',
                'payment_token' => '/api/online/payment/v1/token',
                'verify'        => '/api/online/payment/v1/verify',
                'settle'        => '/api/online/payment/v1/settle',
                'status'        => '/api/online/payment/v1/status',
                'cancel'        => '/api/online/payment/v1/cancel',
            ],
        ],
    ],

    // اطلاعات فاکتور فروش. موارد خالی در فاکتور چاپ نمی‌شوند.
    // کد اقتصادی، شناسه‌ی ملی و ... را در فایل .env بنویسید (مثلاً SELLER_ECONOMIC_CODE=1234567890).
    'invoice' => [
        'economic_code'   => env('SELLER_ECONOMIC_CODE'),
        'national_id'     => env('SELLER_NATIONAL_ID'),
        'registration_no' => env('SELLER_REGISTRATION_NO'),
        'postal_code'     => env('SELLER_POSTAL_CODE'),
        'price_note'      => 'کلیه‌ی مبالغ به تومان است.',
        'footer_note'     => 'این فاکتور پس از پرداخت موفق به‌صورت خودکار صادر شده است.',
    ],
];
