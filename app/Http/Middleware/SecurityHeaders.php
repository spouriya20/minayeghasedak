<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * هدرهای امنیتی و سئوی همه‌ی پاسخ‌های سایت.
 *  - جلوگیری از قرارگرفتن سایت داخل iframe سایت دیگر (clickjacking)
 *  - جلوگیری از حدس‌زدن نوع فایل توسط مرورگر
 *  - محدودکردن ارسال آدرس (Referer) به سایت‌های دیگر
 *  - بستن دسترسی دوربین/میکروفون/موقعیت
 *  - اجبار HTTPS در محیط واقعی (HSTS)
 *  - صفحه‌های شخصی (سبد، تسویه، سفارش، فاکتور، پنل) در کش مرورگر/پراکسی ذخیره نمی‌شوند
 *  - سئو: صفحه‌های بی‌ارزش برای گوگل (سبد، ورود، پنل، نتیجه‌ی جستجو و فیلتر، خطاها) با
 *    هدر X-Robots-Tag از ایندکس خارج می‌شوند تا بودجه‌ی خزش گوگل صرف صفحه‌های واقعی (محصول، دسته، مقاله) شود
 */
class SecurityHeaders
{
    private const NO_STORE_PATHS = [
        'cart', 'cart/*', 'checkout', 'checkout/*', 'order/*', 'invoice/*', 'i/*', 'payment/*',
        'dashboard', 'panel-*', 'admin', 'admin/*',
    ];

    /** صفحه‌های خصوصی یا بی‌ارزش برای گوگل: نه ایندکس شوند، نه لینک‌هایشان دنبال شود */
    private const PRIVATE_PATHS = [
        'cart', 'cart/*', 'checkout', 'checkout/*', 'order/*', 'invoice/*', 'i/*', 'payment/*',
        'dashboard', 'panel-*', 'admin', 'admin/*', 'login', 'otp-verify', 'otp-resend', 'register', 'logout',
        'favorites', 'search/*', 'empty-cart', 'send-status', 'success-payment', 'fail-payment',
    ];

    /** پارامترهایی که از یک صفحه، نسخه‌ی تکراری می‌سازند (نتیجه‌ی جستجو، مرتب‌سازی، فیلتر قیمت و دسته) */
    private const FACET_PARAMS = ['q', 'sort', 'price_min', 'price_max', 'categories', 'page'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Frame-Options'        => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy'        => 'strict-origin-when-cross-origin',
            'Permissions-Policy'     => 'camera=(), microphone=(), geolocation=(), usb=(), payment=()',
            // فقط قواعد کم‌ریسک (اسکریپت‌های داخل صفحه‌ها را نمی‌بندد)
            'Content-Security-Policy' => "frame-ancestors 'self'; base-uri 'self'; object-src 'none'",
        ];

        if ($request->isSecure() && app()->isProduction()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        if ($request->is(...self::NO_STORE_PATHS)) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('Pragma', 'no-cache');
        }

        if (! $response->headers->has('X-Robots-Tag')) {
            if ($request->is(...self::PRIVATE_PATHS) || $response->getStatusCode() >= 400) {
                $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            } elseif ($request->is('shop', 'category/*') && $this->hasFacetParams($request)) {
                // نتیجه‌ی جستجو/فیلتر: ایندکس نشود، ولی لینک محصول‌هایش دنبال شود
                $response->headers->set('X-Robots-Tag', 'noindex, follow');
            }
        }

        return $response;
    }

    private function hasFacetParams(Request $request): bool
    {
        return count(array_intersect(array_keys($request->query()), self::FACET_PARAMS)) > 0;
    }
}
