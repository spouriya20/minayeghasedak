<?php
 
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Customer\AuthController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use App\View\Composers\StoreSettingsComposer;
use Illuminate\Support\Facades\Route;
 
/*
|--------------------------------------------------------------------------
| فروشگاه و محتوا
|--------------------------------------------------------------------------
*/
 
Route::get('/', [HomeController::class, 'index'])->name('home');
 
Route::get('/shop', [ProductController::class, 'index'])->name('shop');
Route::get('/gift', [\App\Http\Controllers\GiftController::class, 'index'])->name('gift');
Route::get('/category/{category:slug}', [ProductController::class, 'byCategory'])->name('category.show');
 
Route::get('/product/{product:slug}', [ProductController::class, 'show'])->name('product-detail');
Route::post('/product/{product:slug}/review', [\App\Http\Controllers\ReviewController::class, 'store'])
    ->middleware('auth:web')
    ->name('review.store');
 
// بلاگ: اسم blog-detail فقط باید یک بار تعریف شود (همین‌جا). اگر دوباره جای دیگری با همین اسم
// مسیری ساخته شود، Laravel آن را به‌جای این یکی می‌شناسد و لینک مقاله‌ها خراب می‌شود.
Route::get('/blogs', [\App\Http\Controllers\BlogController::class, 'index'])->name('blogs');
Route::get('/blog/{slug}', [\App\Http\Controllers\BlogController::class, 'show'])->name('blog-detail');
 
Route::get('/search/suggest', [SearchController::class, 'suggest'])->name('search.suggest');
 
/*
|--------------------------------------------------------------------------
| علاقه‌مندی‌ها (برای مهمان هم کار می‌کند، پس بیرون از گروه auth است)
|--------------------------------------------------------------------------
*/
 
Route::get('/favorites', [FavoriteController::class, 'showFavorites'])->name('favorites');
Route::post('/favorite/toggle/{product}', [FavoriteController::class, 'toggleFavorite'])->name('favorite.toggle');
Route::delete('/favorite/{product}', [FavoriteController::class, 'removeFavorite'])->name('favorite.remove');
 
/*
|--------------------------------------------------------------------------
| صفحه‌های ثابت
|--------------------------------------------------------------------------
| این سه صفحه در بالای فایل خودشان از $storeSettings (تلفن، ایمیل، نشانی و ...) استفاده می‌کنند.
| تنظیمات اینجا مستقیم به ویو داده می‌شود تا به زمان‌بندی کامپوزر layout وابسته نباشند.
*/
 
Route::get('/aboutus', function () {
    return view('aboutus', ['storeSettings' => StoreSettingsComposer::settings()]);
})->name('aboutus');
 
Route::get('/contactus', function () {
    return view('contactus', ['storeSettings' => StoreSettingsComposer::settings()]);
})->name('contactus');
 
Route::post('/contactus', [\App\Http\Controllers\ContactController::class, 'store'])
    ->middleware('throttle:5,10')
    ->name('contactus.store');
 
Route::get('/rule', function () {
    return view('rule', ['storeSettings' => StoreSettingsComposer::settings()]);
})->name('rule');
 
/*
|--------------------------------------------------------------------------
| سبد خرید (برای مهمان هم کار می‌کند)
|--------------------------------------------------------------------------
| قیمت و موجودی هر بار سمت سرور حساب می‌شود؛ از مرورگر فقط شناسه‌ی محصول و تعداد می‌آید.
*/
 
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::get('/cart/summary', [CartController::class, 'summary'])->name('cart.summary');
Route::post('/cart/items', [CartController::class, 'add'])->middleware('throttle:60,1')->name('cart.add');
Route::patch('/cart/items/{item}', [CartController::class, 'update'])->whereNumber('item')->middleware('throttle:90,1')->name('cart.update');
Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->whereNumber('item')->middleware('throttle:90,1')->name('cart.remove');
 
/*
|--------------------------------------------------------------------------
| تسویه‌حساب، پرداخت و فاکتور
|--------------------------------------------------------------------------
| تسویه‌حساب و نتیجه‌ی سفارش و فاکتور فقط برای کاربر واردشده‌اند (فاکتور فقط برای صاحب سفارش).
| بازگشت از درگاه (payment.callback) بدون ورود هم کار می‌کند، ولی هیچ مبلغی از آدرس پذیرفته نمی‌شود؛
| سفارش با Authority پیدا می‌شود و مبلغ از دیتابیس خوانده و از درگاه verify می‌شود.
| /i/{token}: لینک کوتاه فاکتور با توکن تصادفی (برای پیامک).
*/
 
Route::middleware('auth:web')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::post('/checkout/coupon', [CheckoutController::class, 'applyCoupon'])->middleware('throttle:15,1')->name('checkout.coupon.apply');
    Route::delete('/checkout/coupon', [CheckoutController::class, 'removeCoupon'])->middleware('throttle:15,1')->name('checkout.coupon.remove');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
 
    Route::get('/order/{order:order_number}/result', [PaymentController::class, 'result'])->name('order.result');
    Route::get('/invoice/{order:order_number}', [InvoiceController::class, 'customer'])->name('invoice.show');
});
 
Route::get('/payment/callback', [PaymentController::class, 'callback'])->middleware('throttle:60,1')->name('payment.callback');

// بازگشت از درگاه اقساطی (اسنپ‌پی / ترب‌پی): ممکن است POST از سایت دیگر باشد، پس CSRF فقط برای همین مسیر خاموش است.
// (نام کلاس CSRF بسته به نسخه‌ی لاراول فرق می‌کند؛ هر سه نام اینجا آمده‌اند.) هیچ داده‌ای از این درخواست باور نمی‌شود؛ پرداخت با verify سمت سرور تأیید می‌شود.
Route::match(['get', 'post'], '/payment/bnpl/{driver}/callback', [PaymentController::class, 'bnplCallback'])
    ->whereIn('driver', ['snapppay', 'torobpay'])
    ->middleware('throttle:60,1')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ])
    ->name('payment.bnpl.callback');
 
Route::get('/i/{token}', [InvoiceController::class, 'publicLink'])
    ->where('token', '[A-Za-z0-9]{24}')
    ->middleware('throttle:30,1')
    ->name('invoice.public');
 
// صفحه‌های نمایشی قدیمی حذف شدند؛ اسم مسیرها می‌ماند تا لینک‌های قدیمی خراب نشوند
Route::redirect('/empty-cart', '/cart')->name('empty-cart');
Route::redirect('/payment', '/checkout')->name('payment');
Route::redirect('/send-status', '/panel-order')->name('send-status');
Route::redirect('/success-payment', '/panel-order')->name('success-payment');
Route::redirect('/fail-payment', '/cart')->name('fail-payment');
 
/*
|--------------------------------------------------------------------------
| پیش‌نمایش صفحه‌های خطا (فقط روی سیستم خودت، APP_ENV=local)
|--------------------------------------------------------------------------
| /_preview-error/404 ، 403 ، 405 ، 419 ، 429 ، 500 ، 503 : خطای واقعی با همان کد وضعیت می‌سازد
| /_preview-error/crash : یک استثنای واقعی (باگ) می‌اندازد؛ صفحه‌ی ۵۰۰ فقط وقتی APP_DEBUG=false باشد
|                         نشان داده می‌شود (با APP_DEBUG=true لاراول صفحه‌ی اشکال‌یابی را نشان می‌دهد).
| روی سرور واقعی (APP_ENV=production) این مسیر اصلاً ثبت نمی‌شود.
*/
 
if (app()->environment('local')) {
    Route::get('/_preview-error/{code}', function (string $code) {
        if ($code === 'crash') {
            throw new \RuntimeException('خطای آزمایشی برای دیدن صفحه‌ی ۵۰۰');
        }
 
        $status = (int) $code;
        abort(
            in_array($status, [403, 404, 405, 419, 429, 500, 503], true) ? $status : 404,
            '',
            in_array($status, [429, 503], true) ? ['Retry-After' => 90] : []
        );
    })->where('code', '[a-z0-9]+');
}
 
/*
|--------------------------------------------------------------------------
| پنل مشتری (فقط برای کاربر واردشده)
|--------------------------------------------------------------------------
| middleware «auth:web»: مهمان به /login فرستاده می‌شود و بعد از ورود به همین صفحه برمی‌گردد.
| قبلاً این مسیرها بازِ همه بود و مهمان هم داشبورد را می‌دید.
*/
 
Route::middleware('auth:web')->group(function () {
 
    Route::get('/dashboard', [PanelController::class, 'dashboard'])->name('dashboard');
    Route::get('/panel-order', [PanelController::class, 'orders'])->name('panel-order');
    Route::get('/panel-comment', [PanelController::class, 'comments'])->name('panel-comment');
    Route::get('/panel-favorite', [FavoriteController::class, 'showPanelFavorites'])->name('panel-favorite');
 
    // درخواست انصراف/مرجوعی (۵ درخواست در ساعت برای هر کاربر)
    Route::get('/panel-return', [PanelController::class, 'returns'])->name('panel-return');
    Route::post('/panel-return', [PanelController::class, 'storeReturn'])
        ->middleware('throttle:5,60')
        ->name('panel-return.store');
 
    Route::get('/panel-address', [\App\Http\Controllers\PanelAddressController::class, 'index'])->name('panel-address');
    Route::post('/panel-address', [\App\Http\Controllers\PanelAddressController::class, 'update'])->name('panel-address.update');
 
    Route::get('/panel-user-info', [\App\Http\Controllers\PanelProfileController::class, 'index'])->name('panel-user-info');
    Route::post('/panel-user-info', [\App\Http\Controllers\PanelProfileController::class, 'updateProfile'])->name('panel-user-info.update');
 
    // تغییر شماره‌ی موبایل: هر ارسال کد یک پیامک است، پس محدودیت دارد
    Route::post('/panel-user-info/phone/send-otp', [\App\Http\Controllers\PanelProfileController::class, 'sendPhoneChangeOtp'])
        ->middleware('throttle:5,10')
        ->name('panel-user-info.phone.send-otp');
    Route::get('/panel-user-info/phone/verify', [\App\Http\Controllers\PanelProfileController::class, 'showPhoneChangeVerifyForm'])->name('panel-user-info.phone.verify.form');
    Route::post('/panel-user-info/phone/verify', [\App\Http\Controllers\PanelProfileController::class, 'verifyPhoneChangeOtp'])
        ->middleware('throttle:10,1')
        ->name('panel-user-info.phone.verify');
});
 
// صفحه‌هایی که حذف یا ادغام شدند؛ اسم مسیرها می‌ماند تا لینک‌های قدیمی (مثل منوی هدر) خراب نشوند
Route::redirect('/panel-tracking', '/panel-order')->name('panel-tracking');
Route::redirect('/panel-ticket', '/dashboard')->name('panel-ticket');
Route::redirect('/panel-wallet', '/dashboard')->name('panel-wallet');
 
/*
|--------------------------------------------------------------------------
| ورود مشتری (فقط موبایل + کد تأیید؛ ثبت‌نام جدا وجود ندارد)
|--------------------------------------------------------------------------
| اگر شماره حساب نداشته باشد، بعد از وارد کردن درست کد، حسابش خودکار ساخته می‌شود.
| throttle: سقف درخواست در دقیقه برای هر IP (هر ارسال کد یک پیامک و هزینه است)؛
| محدودیت‌های دقیق‌تر هر شماره و هر ساعت داخل خود AuthController است.
*/
 
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'sendOtp'])->middleware('throttle:10,1')->name('customer.login.send');
 
Route::get('/otp-verify', [AuthController::class, 'showOtpForm'])->name('otp.verify.form');
Route::post('/otp-verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('otp.verify');
Route::post('/otp-resend', [AuthController::class, 'resendOtp'])->middleware('throttle:5,1')->name('otp.resend');
 
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
 
// صفحه‌ی ثبت‌نام حذف شده؛ آدرس و اسمش می‌ماند تا لینک‌های قدیمی خراب نشوند
Route::redirect('/register', '/login')->name('register');
 
/*
|--------------------------------------------------------------------------
| پنل ادمین
|--------------------------------------------------------------------------
*/
 
require base_path('routes/admin.php');
