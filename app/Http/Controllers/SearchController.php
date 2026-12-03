<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\SearchText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class SearchController extends Controller
{
    /**
     * جستجوی زنده برای پنل جستجوی هدر: چند نتیجه‌ی سریع، نه کل لیست.
     * فهرست کامل با Enter در صفحه‌ی فروشگاه (/shop?q=...) نمایش داده می‌شود.
     */
    public function suggest(Request $request)
    {
        // هر IP در دقیقه حداکثر ۹۰ درخواست (جلوگیری از فشار روی دیتابیس)
        $key = 'search-suggest:' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 90)) {
            return response()->json(['results' => [], 'total' => 0], 429);
        }

        RateLimiter::hit($key, 60);

        $raw = $request->query('q', '');
        $query = SearchText::normalize(is_string($raw) ? $raw : '');

        if (mb_strlen($query) < 2) {
            return response()->json(['results' => [], 'total' => 0]);
        }

        $base = SearchText::apply(Product::query()->where('status', 'active')->inShop(), $query);

        $total = (clone $base)->count();

        $products = $base
            ->with(['images' => function ($q) {
                $q->orderBy('order');
            }])
            ->orderByDesc('in_stock')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $results = $products->map(function ($product) {
            $image = $product->images->first();

            return [
                'name'     => $product->name,
                // محصول ناموجود قیمت نشان نمی‌دهد (همان قاعده‌ی بقیه‌ی سایت)
                'price'     => $product->in_stock ? number_format($product->final_price) . ' تومان' : null,
                'old_price' => ($product->in_stock && $product->is_on_sale) ? number_format($product->price) . ' تومان' : null,
                'in_stock' => (bool) $product->in_stock,
                'image'    => $image ? $image->thumb_url : null,
                'url'      => route('product-detail', $product->slug),
            ];
        })->values();

        // ۶۰ ثانیه کش مرورگر: تایپ و پاک‌کردن پشت‌سرهم یک عبارت، دوباره به سرور و دیتابیس نمی‌رسد
        return response()->json(['results' => $results, 'total' => $total])
            ->header('Cache-Control', 'private, max-age=60');
    }
}
