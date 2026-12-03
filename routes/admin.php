<?php

use App\Http\Controllers\Admin\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Panel Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {

    // مسیرهای لاگین/لاگ‌اوت - بدون نیاز به لاگین بودن قابل دسترسین
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // همه‌ی صفحات پنل - فقط برای ادمین لاگین‌شده
    Route::middleware('auth:admin')->group(function () {

        Route::prefix('ecommerce')->name('ecommerce.')->group(function () {

            Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

            Route::prefix('product')->name('product.')->group(function () {
                Route::get('/list', [\App\Http\Controllers\Admin\ProductController::class, 'index'])->name('list');
                Route::get('/add', [\App\Http\Controllers\Admin\ProductController::class, 'create'])->name('add');
                Route::post('/add', [\App\Http\Controllers\Admin\ProductController::class, 'store'])->name('store');
                Route::get('/edit/{product}', [\App\Http\Controllers\Admin\ProductController::class, 'edit'])->name('edit');
                Route::put('/edit/{product}', [\App\Http\Controllers\Admin\ProductController::class, 'update'])->name('update');
                Route::get('/list/data', [\App\Http\Controllers\Admin\ProductController::class, 'data'])->name('list.data');
                Route::patch('/discount/{product}', [\App\Http\Controllers\Admin\ProductController::class, 'discount'])->name('discount');
            });

            Route::prefix('category')->name('category.')->group(function () {
                Route::get('/list', [\App\Http\Controllers\Admin\CategoryController::class, 'index'])->name('list');
                Route::get('/list/data', [\App\Http\Controllers\Admin\CategoryController::class, 'data'])->name('list.data');
                Route::get('/add', [\App\Http\Controllers\Admin\CategoryController::class, 'create'])->name('add');
                Route::post('/add', [\App\Http\Controllers\Admin\CategoryController::class, 'store'])->name('store');
                Route::get('/edit/{category}', [\App\Http\Controllers\Admin\CategoryController::class, 'edit'])->name('edit');
                Route::put('/edit/{category}', [\App\Http\Controllers\Admin\CategoryController::class, 'update'])->name('update');
                Route::delete('/delete/{category}', [\App\Http\Controllers\Admin\CategoryController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('blog')->name('blog.')->group(function () {
                Route::get('/list', [\App\Http\Controllers\Admin\BlogController::class, 'index'])->name('list');
                Route::get('/list/data', [\App\Http\Controllers\Admin\BlogController::class, 'data'])->name('list.data');
                Route::get('/add', [\App\Http\Controllers\Admin\BlogController::class, 'create'])->name('add');
                Route::post('/add', [\App\Http\Controllers\Admin\BlogController::class, 'store'])->name('store');
                Route::get('/edit/{post}', [\App\Http\Controllers\Admin\BlogController::class, 'edit'])->name('edit');
                Route::put('/edit/{post}', [\App\Http\Controllers\Admin\BlogController::class, 'update'])->name('update');
                Route::delete('/delete/{post}', [\App\Http\Controllers\Admin\BlogController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('homepage')->name('homepage.')->group(function () {
                Route::get('/newest', [\App\Http\Controllers\Admin\HomepageSectionController::class, 'newest'])->name('newest');
                Route::get('/bestseller', [\App\Http\Controllers\Admin\HomepageSectionController::class, 'bestseller'])->name('bestseller');
                Route::get('/special-offer', [\App\Http\Controllers\Admin\HomepageSectionController::class, 'specialOffer'])->name('special-offer');

                Route::post('/add', [\App\Http\Controllers\Admin\HomepageSectionController::class, 'addPick'])->name('add');
                Route::delete('/remove/{pick}', [\App\Http\Controllers\Admin\HomepageSectionController::class, 'removePick'])->name('remove');
                Route::post('/special-offer/ends-at', [\App\Http\Controllers\Admin\HomepageSectionController::class, 'updateEndsAt'])->name('special-offer.ends-at');
            });

            Route::prefix('poster')->name('poster.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\PosterController::class, 'index'])->name('index');
            Route::post('/{slot}', [\App\Http\Controllers\Admin\PosterController::class, 'update'])->name('update');
            Route::delete('/{slot}', [\App\Http\Controllers\Admin\PosterController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('order')->name('order.')->group(function () {
                Route::get('/list', [\App\Http\Controllers\Admin\OrderController::class, 'index'])->name('list');
                Route::get('/list/data', [\App\Http\Controllers\Admin\OrderController::class, 'data'])->name('list.data');
                Route::get('/details/{order}', [\App\Http\Controllers\Admin\OrderController::class, 'show'])->name('details');

                // تغییر وضعیت سفارش پرداخت‌شده (آماده‌سازی / ارسال‌شده + کد رهگیری / تحویل‌داده‌شده)
                Route::patch('/details/{order}/status', [\App\Http\Controllers\Admin\OrderController::class, 'updateStatus'])->name('status');
                // لغو سفارش پرداخت‌شده (مرجوعی/انصراف؛ برای اقساطی لغو در خود درگاه هم انجام می‌شود)
                Route::patch('/details/{order}/cancel', [\App\Http\Controllers\Admin\OrderController::class, 'cancelPaid'])->name('cancel');
                // فاکتور سفارش پرداخت‌شده
                Route::get('/details/{order}/invoice', [\App\Http\Controllers\InvoiceController::class, 'admin'])->name('invoice');
            });

            Route::prefix('gift-box')->name('gift-box.')->group(function () {
                $c = \App\Http\Controllers\Admin\GiftBoxController::class;
                Route::get('/list', [$c, 'index'])->name('list');
                Route::get('/add', [$c, 'create'])->name('create');
                Route::post('/add', [$c, 'store'])->name('store');
                Route::get('/edit/{giftBox}', [$c, 'edit'])->name('edit');
                Route::put('/edit/{giftBox}', [$c, 'update'])->name('update');
                Route::patch('/toggle/{giftBox}', [$c, 'toggle'])->name('toggle');
                Route::delete('/delete/{giftBox}', [$c, 'destroy'])->name('destroy');
                Route::post('/attach/{giftBox}', [$c, 'attach'])->name('attach');
                Route::delete('/detach-all/{giftBox}', [$c, 'detachAll'])->name('detach-all');
            });

            Route::prefix('coupon')->name('coupon.')->group(function () {
                Route::get('/list', [\App\Http\Controllers\Admin\CouponController::class, 'index'])->name('list');
                Route::get('/add', [\App\Http\Controllers\Admin\CouponController::class, 'create'])->name('create');
                Route::post('/add', [\App\Http\Controllers\Admin\CouponController::class, 'store'])->name('store');
                Route::get('/edit/{coupon}', [\App\Http\Controllers\Admin\CouponController::class, 'edit'])->name('edit');
                Route::put('/edit/{coupon}', [\App\Http\Controllers\Admin\CouponController::class, 'update'])->name('update');
                Route::patch('/toggle/{coupon}', [\App\Http\Controllers\Admin\CouponController::class, 'toggle'])->name('toggle');
                Route::delete('/delete/{coupon}', [\App\Http\Controllers\Admin\CouponController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('customer')->name('customer.')->group(function () {
                Route::get('/all', [\App\Http\Controllers\Admin\CustomerController::class, 'index'])->name('all');
                Route::get('/all/data', [\App\Http\Controllers\Admin\CustomerController::class, 'data'])->name('all.data');
                Route::prefix('details')->name('details.')->group(function () {
                    Route::get('/{customer}/overview', [\App\Http\Controllers\Admin\CustomerController::class, 'show'])->name('overview');
                });
            });

            Route::get('/manage/reviews', [\App\Http\Controllers\Admin\ReviewController::class, 'index'])->name('manage.reviews');
            Route::get('/manage/reviews/data', [\App\Http\Controllers\Admin\ReviewController::class, 'data'])->name('manage.reviews.data');
            Route::patch('/manage/reviews/{review}/status', [\App\Http\Controllers\Admin\ReviewController::class, 'updateStatus'])->name('manage.reviews.status');

            Route::prefix('contact')->name('contact.')->group(function () {
                Route::get('/messages', [\App\Http\Controllers\Admin\ContactMessageController::class, 'index'])->name('messages');
                Route::delete('/messages/{message}', [\App\Http\Controllers\Admin\ContactMessageController::class, 'destroy'])->name('messages.destroy');
            });

            Route::prefix('settings')->name('settings.')->group(function () {
                Route::get('/details', [\App\Http\Controllers\Admin\SettingsController::class, 'details'])->name('details');
                Route::post('/details', [\App\Http\Controllers\Admin\SettingsController::class, 'updateDetails'])->name('details.update');
                Route::get('/about', [\App\Http\Controllers\Admin\AboutPageController::class, 'edit'])->name('about');
                Route::post('/about', [\App\Http\Controllers\Admin\AboutPageController::class, 'update'])->name('about.update');

                Route::get('/contact', [\App\Http\Controllers\Admin\ContactPageController::class, 'edit'])->name('contact');
                Route::post('/contact', [\App\Http\Controllers\Admin\ContactPageController::class, 'update'])->name('contact.update');

                Route::get('/gift', [\App\Http\Controllers\Admin\GiftPageController::class, 'edit'])->name('gift');
                Route::post('/gift', [\App\Http\Controllers\Admin\GiftPageController::class, 'update'])->name('gift.update');

                Route::get('/rule', [\App\Http\Controllers\Admin\RulePageController::class, 'edit'])->name('rule');
                Route::post('/rule', [\App\Http\Controllers\Admin\RulePageController::class, 'update'])->name('rule.update');

                Route::get('/payments', [\App\Http\Controllers\Admin\SettingsController::class, 'payments'])->name('payments');
                Route::post('/payments', [\App\Http\Controllers\Admin\SettingsController::class, 'updatePayments'])->name('payments.update');

                Route::get('/checkout', [\App\Http\Controllers\Admin\SettingsController::class, 'checkout'])->name('checkout');
                Route::post('/checkout', [\App\Http\Controllers\Admin\SettingsController::class, 'updateCheckout'])->name('checkout.update');

                Route::get('/shipping', [\App\Http\Controllers\Admin\SettingsController::class, 'shipping'])->name('shipping');
                Route::post('/shipping', [\App\Http\Controllers\Admin\SettingsController::class, 'updateShipping'])->name('shipping.update');

                Route::get('/notifications', [\App\Http\Controllers\Admin\SettingsController::class, 'notifications'])->name('notifications');
                Route::post('/notifications', [\App\Http\Controllers\Admin\SettingsController::class, 'updateNotifications'])->name('notifications.update');

                Route::get('/footer', [\App\Http\Controllers\Admin\FooterPageController::class, 'edit'])->name('footer');
                Route::post('/footer', [\App\Http\Controllers\Admin\FooterPageController::class, 'update'])->name('footer.update');

                Route::get('/map', [\App\Http\Controllers\Admin\MapSettingsController::class, 'edit'])->name('map');
                Route::post('/map', [\App\Http\Controllers\Admin\MapSettingsController::class, 'update'])->name('map.update');

                // تنظیمات فاکتور (نام فروشنده، کد اقتصادی، یادداشت‌ها و ...)
                Route::get('/invoice', [\App\Http\Controllers\Admin\InvoiceSettingsController::class, 'edit'])->name('invoice');
                Route::post('/invoice', [\App\Http\Controllers\Admin\InvoiceSettingsController::class, 'update'])->name('invoice.update');
            });
        });

    });
});
