<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\GiftSettings;
use App\Support\SearchText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * صفحه‌ی «هدیه» (/gift): دقیقاً همان صفحه‌ی فروشگاه (فیلتر دسته، فیلتر قیمت، مرتب‌سازی، جستجو و اسکرول بی‌نهایت)،
 * ولی فقط با محصولاتی که ادمین «نمایش در صفحه‌ی هدیه» را برایشان روشن کرده است.
 * صفحه‌ی جزئیات این محصولات همان صفحه‌ی عادی محصول است. متن‌ها و روشن/خاموش‌بودن صفحه از پنل ادمین می‌آید.
 */
class GiftController extends ProductController
{
    public function index(Request $request)
    {
        abort_unless(GiftSettings::pageEnabled(), 404);

        $query = Product::with([
            'images' => function ($q) {
                $q->orderBy('order');
            },
            'category.parent',
        ])->where('status', 'active')->where('is_gift', true);

        if ($request->filled('categories')) {
            $selectedIds = $this->cleanIds($request->input('categories'));
            $query->whereIn('category_id', $this->getDescendantCategoryIds($selectedIds));
        }

        $rawSearch = $request->query('q', '');
        $searchTerm = SearchText::normalize(is_string($rawSearch) ? $rawSearch : '');
        if ($searchTerm !== '') {
            SearchText::apply($query, $searchTerm, true);
        }

        [$priceMin, $priceMax] = $this->resolvePriceRange($request);
        $this->applyPriceFilter($query, $priceMin, $priceMax);
        $this->applySort($query, (string) $request->get('sort', 'default'));

        $products = $query->paginate(12)->withQueryString();

        $text = GiftSettings::all();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html'    => view('partials.shop-product-cards-batch', ['products' => $products, 'giftCards' => true, 'giftBadge' => $text['card_badge']])->render(),
                'hasMore' => $products->hasMorePages(),
            ]);
        }

        // فقط دسته‌هایی که محصول هدیه دارند در فیلتر کناری می‌آیند (دسته‌ی بدون محصول، نتیجه‌ی خالی می‌داد)
        $giftCategoryIds = Product::where('status', 'active')->where('is_gift', true)->pluck('category_id')->unique()->values()->all();

        $categories = Category::whereNull('parent_id')
            ->whereHas('children', fn ($q) => $q->whereIn('id', $giftCategoryIds))
            ->with(['children' => fn ($q) => $q->whereIn('id', $giftCategoryIds)])
            ->get();

        return view('shop', [
            'products'       => $products,
            'categories'     => $categories,
            'activeCategory' => null,
            'searchTerm'     => $searchTerm,
            'priceMin'       => $priceMin,
            'priceMax'       => $priceMax,
            'priceBounds'    => $this->giftPriceBounds(),
            // پارامترهای صفحه‌ی هدیه برای ویوی مشترک فروشگاه
            'giftPage'       => true,
            'giftText'       => $text,
            'shopUrl'        => route('gift'),
        ]);
    }

    /** کمترین/بیشترین قیمت محصولات هدیه (فقط برای placeholder فیلد قیمت؛ کوتاه‌مدت کش می‌شود) */
    private function giftPriceBounds(): array
    {
        return Cache::remember('gift.price_bounds', now()->addMinutes(10), function () {
            $finalPrice = Product::finalPriceSql();

            $row = Product::where('status', 'active')->where('is_gift', true)
                ->selectRaw("MIN({$finalPrice}) as min_price, MAX({$finalPrice}) as max_price")
                ->first();

            return [
                'min' => ($row && $row->min_price !== null) ? (int) $row->min_price : null,
                'max' => ($row && $row->max_price !== null) ? (int) $row->max_price : null,
            ];
        });
    }
}
