<?php
 
namespace App\Http\Middleware;
 
use App\Models\PageView;
use App\Models\Product;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
 
class TrackPageView
{
    /**
     * فاصله زمانی (به ثانیه) که یک session نباید بازدید تکراری برای همون صفحه ثبت کنه.
     * جلوی باد کردن الکی آمار با رفرش پی‌درپی رو می‌گیره.
     */
    private const THROTTLE_SECONDS = 30;
 
    public function handle(Request $request, Closure $next): Response
    {
        // پنل ادمین ردیابی نمی‌شه؛ فقط بازدید سایت مشتری برامون مهمه
        $isAdminArea = $request->is('admin/*') || $request->is('admin');
 
        // فقط ریکوئست‌های GET صفحات معمولی رو ردیابی می‌کنیم (نه AJAX/API/POST)
        if (! $isAdminArea && $request->isMethod('get') && ! $request->ajax() && ! $request->wantsJson()) {
            $this->recordView($request);
        }
 
        return $next($request);
    }
 
    private function recordView(Request $request): void
    {
        $sessionId = $request->session()->getId();
 
        // اگر route روی یک محصول bind شده (Route Model Binding با :slug) بازدید رو به همون محصول وصل می‌کنیم
        $product = $request->route() ? $request->route()->parameter('product') : null;
        $productId = ($product instanceof Product) ? $product->id : null;
 
        // کلید throttle: هر session + هر صفحه (یا بازدید کلی) فقط هر ۳۰ ثانیه یک بار ثبت می‌شه
        $throttleKey = 'page_view_throttle_' . $sessionId . '_' . ($productId ?? 'general');
 
        if (Cache::has($throttleKey)) {
            return;
        }
 
        Cache::put($throttleKey, true, self::THROTTLE_SECONDS);
 
        PageView::create([
            'product_id' => $productId,
            'session_id' => $sessionId,
            'visited_at' => now(),
        ]);
    }
}