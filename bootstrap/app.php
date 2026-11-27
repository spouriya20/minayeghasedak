<?php

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackPageView;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo(function ($request) {
            return $request->is('admin/*')
                ? route('admin.login')
                : route('login');
        });

        // نکته: قبلاً خط SecurityHeaders داخل همان تابع redirectGuestsTo و «بعد از return» نوشته شده بود،
        // پس هرگز اجرا نمی‌شد و هدرهای امنیتی روی هیچ صفحه‌ای نبود. حالا درست ثبت شده است.
        $middleware->web(append: [
            // ثبت خودکار بازدید صفحات سایت (خود Middleware مسیرهای admin/* رو نادیده می‌گیره)
            TrackPageView::class,
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
