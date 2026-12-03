<?php
 
namespace App\Http\Controllers;
 
use App\Models\Category;
use App\Models\Product;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
 
class ProductController extends Controller
{
    /**
     * صفحه‌ی فروشگاه: لیست محصولات + امکان فیلتر بر اساس دسته‌بندی و جستجو
     */
    public function index(Request $request)
    {
        // همه‌ی عکس‌ها رو با ترتیب می‌گیریم (نه فقط عکس اصلی)، چون کارت
        // محصول برای افکت هاور به عکس دوم هم نیاز داره؛ category هم همراه
        // با والدش (دسته‌ی اصلی) لازمه، چون برچسب کارت اسم دسته‌ی اصلی
        // رو نشون می‌ده و بدون eager-load برای هر کارت query جدا می‌خورد
        $query = Product::with([
            'images' => function ($q) {
                $q->orderBy('order');
            },
            'category.parent',
        ])->where('status', 'active')->inShop();
 
        // اگه کاربر یک یا چند دسته‌بندی رو انتخاب کرده بود، محصولات همون‌ها
        // (و همه‌ی زیردسته‌هاشون) رو فیلتر کن
        if ($request->filled('categories')) {
            $selectedIds = $this->cleanIds($request->input('categories'));
            $allIds = $this->getDescendantCategoryIds($selectedIds);
            $query->whereIn('category_id', $allIds);
        }
 
        // اگه کاربر از جعبه‌ی جستجوی هدر یه عبارتی فرستاده بود: همان جستجوی زنده‌ی هدر
        // («ي/ك» عربی، ارقام فارسی و نیم‌فاصله یکدست می‌شوند؛ نام، توضیح، کد کالا و دسته جستجو می‌شود)
        $rawSearch = $request->query('q', '');
        $searchTerm = SearchText::normalize(is_string($rawSearch) ? $rawSearch : '');
        if ($searchTerm !== '') {
            SearchText::apply($query, $searchTerm, true);
        }
 
        // فیلتر قیمت (price_min / price_max): ارقام فارسی و کاما هم قبول می‌شه
        [$priceMin, $priceMax] = $this->resolvePriceRange($request);
        $this->applyPriceFilter($query, $priceMin, $priceMax);
 
        $this->applySort($query, (string) $request->get('sort', 'default'));
 
        // 12 تا در هر دسته: با 3 ستون دسکتاپ دقیقاً 4 سطر می‌شه
        $products = $query->paginate(12)->withQueryString();
 
        // اسکرول بی‌نهایت: وقتی جاوااسکریپت برای گرفتن صفحه‌ی بعدی درخواست می‌فرسته،
        // فقط HTML کارت‌های همون صفحه رو برمی‌گردونیم، نه کل صفحه رو
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('partials.shop-product-cards-batch', ['products' => $products])->render(),
                'hasMore' => $products->hasMorePages(),
            ]);
        }
 
        // فقط دسته‌های اصلی (سطح ۱) رو می‌گیریم، همراه با زیردسته‌هاشون (سطح ۲)
        // تا توی سایدبار فیلتر نمایش داده بشن
        $categories = Category::whereNull('parent_id')->with('children')->get();
 
        return view('shop', [
            'products' => $products,
            'categories' => $categories,
            'activeCategory' => null,
            'searchTerm' => $searchTerm,
            'priceMin' => $priceMin,
            'priceMax' => $priceMax,
            'priceBounds' => $this->getPriceBounds(),
        ]);
    }
 
    /**
     * صفحه‌ی اختصاصی یک دسته‌بندی خاص (مثلاً «بشقاب میناکاری»)
     * همون ویو فروشگاه رو استفاده می‌کنه، ولی از قبل روی این دسته
     * (و همه‌ی زیردسته‌هاش) فیلتر شده.
     */
    public function byCategory(Request $request, Category $category)
    {
        $descendantIds = $this->getDescendantCategoryIds([$category->id]);
 
        // همه‌ی عکس‌ها با ترتیب (نه فقط عکس اصلی) + category همراه با
        // والدش برای برچسب دسته‌ی اصلی روی کارت
        $query = Product::with([
                'images' => function ($q) {
                    $q->orderBy('order');
                },
                'category.parent',
            ])
            ->where('status', 'active')
            ->inShop()
            ->whereIn('category_id', $descendantIds);
 
        // فیلتر قیمت (price_min / price_max): ارقام فارسی و کاما هم قبول می‌شه
        [$priceMin, $priceMax] = $this->resolvePriceRange($request);
        $this->applyPriceFilter($query, $priceMin, $priceMax);
 
        $this->applySort($query, (string) $request->get('sort', 'default'));
 
        $products = $query->paginate(12)->withQueryString();
 
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('partials.shop-product-cards-batch', ['products' => $products])->render(),
                'hasMore' => $products->hasMorePages(),
            ]);
        }
 
        $categories = Category::whereNull('parent_id')->with('children')->get();
 
        return view('shop', [
            'products' => $products,
            'categories' => $categories,
            'activeCategory' => $category,
            'searchTerm' => '',
            'priceMin' => $priceMin,
            'priceMax' => $priceMax,
            'priceBounds' => $this->getPriceBounds(),
        ]);
    }
 
    /** شناسه‌های دسته‌ی فرستاده‌شده از آدرس: فقط عددهای صحیح مثبت (جلوگیری از ورودی عجیب مثل categories[][]=...) */
    protected function cleanIds($value): array
    {
        $ids = array_map(function ($item) {
            return is_scalar($item) ? (int) $item : 0;
        }, (array) $value);
 
        return array_values(array_unique(array_filter($ids, function ($id) {
            return $id > 0;
        })));
    }
 
    /**
     * بازه‌ی قیمت انتخاب‌شده رو از درخواست می‌خونه و تمیز می‌کنه.
     * - ارقام فارسی/عربی به لاتین تبدیل می‌شن، کاما و هر کاراکتر غیرعددی حذف می‌شه
     * - مقدار خالی یا نامعتبر (مثلاً price_min[]=...) یعنی «بدون محدودیت» (null)
     * - اگه حداقل از حداکثر بزرگ‌تر بود، جاشون عوض می‌شه
     */
    protected function resolvePriceRange(Request $request): array
    {
        $min = $this->parsePrice($request->query('price_min'));
        $max = $this->parsePrice($request->query('price_max'));
 
        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }
 
        return [$min, $max];
    }
 
    protected function parsePrice($value): ?int
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }
 
        $value = strtr((string) $value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
 
        $digits = preg_replace('/\D+/', '', $value);
 
        if ($digits === '' || $digits === null) {
            return null;
        }
 
        // حداکثر ۱۲ رقم، تا عددهای خیلی بزرگ باعث overflow نشن
        return (int) substr($digits, 0, 12);
    }
 
    /** فیلتر قیمت روی «قیمت نهایی» (اگر تخفیف فعال باشد قیمت تخفیف‌خورده) انجام می‌شود، نه قیمت اصلی */
    protected function applyPriceFilter(Builder $query, ?int $min, ?int $max): void
    {
        $finalPrice = Product::finalPriceSql();
 
        if ($min !== null) {
            $query->whereRaw($finalPrice . ' >= ?', [$min]);
        }
 
        if ($max !== null) {
            $query->whereRaw($finalPrice . ' <= ?', [$max]);
        }
    }
 
    /**
     * ارزان‌ترین و گران‌ترین محصول فعال (بر اساس قیمت نهایی)، فقط برای placeholder فیلد قیمت (کش‌شده)
     */
    protected function getPriceBounds(): array
    {
        // هر بار باز شدن صفحه نیازی به query نیست؛ ۱۰ دقیقه کش می‌شه (فقط برای placeholder فیلده)
        return Cache::remember('shop.price_bounds', now()->addMinutes(10), function () {
            $finalPrice = Product::finalPriceSql();
 
            $row = Product::where('status', 'active')->inShop()
                ->selectRaw("MIN({$finalPrice}) as min_price, MAX({$finalPrice}) as max_price")
                ->first();
 
            return [
                'min' => ($row && $row->min_price !== null) ? (int) $row->min_price : null,
                'max' => ($row && $row->max_price !== null) ? (int) $row->max_price : null,
            ];
        });
    }
 
    /**
     * ترتیب محصولات رو روی کوئری اعمال می‌کنه. صرف‌نظر از نوع مرتب‌سازی،
     * محصولات موجود همیشه قبل از ناموجودها میان (تصمیم قبلی که دست‌نخورده می‌مونه).
     */
    protected function applySort(Builder $query, string $sort): void
    {
        $query->orderByDesc('in_stock');
 
        switch ($sort) {
            case 'price_asc':
                $query->orderByRaw(Product::finalPriceSql() . ' asc');
                break;
            case 'price_desc':
                $query->orderByRaw(Product::finalPriceSql() . ' desc');
                break;
            default:
                $query->latest();
                break;
        }
    }
 
    /**
     * صفحه‌ی جزئیات یک محصول خاص
     */
    public function show(Product $product)
    {
        if ($product->status !== 'active') {
            abort(404);
        }
 
        // category.parent: زنجیره‌ی دسته‌بندی (دسته‌ی اصلی ← زیردسته) برای breadcrumb و
        // برچسب «میناکاری / فیروزه‌کوبی» بالای عنوان یک‌جا و بدون query اضافه لود می‌شه
        $product->load([
            'images' => function ($q) {
                $q->orderBy('order');
            },
            'category.parent',
            'attributes',
            'reviews' => function ($q) {
                $q->where('status', 'approved')->with('customer')->latest();
            },
        ]);
 
        // آثار مشابه (۳ تا): اول از همون دسته‌ی محصول؛ اگه کم بود، از بقیه‌ی هنر هم‌خانواده
        // (همون دسته‌ی اصلی: میناکاری یا فیروزه‌کوبی) تکمیل می‌شه
        $relatedLimit = 3;
        $relatedWith = [
            'images' => function ($q) {
                $q->where('is_primary', true);
            },
            'category.parent',
        ];
 
        // مرتبط‌ها هم‌بخش خودِ محصول‌اند: برای محصول هدیه، محصولات هدیه‌ی دیگر؛ برای محصول فروشگاه، محصولات فروشگاه
        $sameSection = fn ($q) => $product->is_gift ? $q->gift() : $q->inShop();

        $relatedProducts = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('status', 'active')
            ->tap($sameSection)
            ->with($relatedWith)
            ->latest()
            ->take($relatedLimit)
            ->get();
 
        if ($relatedProducts->count() < $relatedLimit && $product->category) {
            // دسته‌ی اصلی: والد زیردسته (یا خود دسته، اگه به هر دلیل روی دسته‌ی اصلی بود)
            $root = $product->category->parent ?: $product->category;
 
            $excludeIds = $relatedProducts->pluck('id')->push($product->id)->all();
 
            $more = Product::whereIn('category_id', $this->getDescendantCategoryIds([$root->id]))
                ->where('status', 'active')
                ->tap($sameSection)
                ->whereNotIn('id', $excludeIds)
                ->with($relatedWith)
                ->latest()
                ->take($relatedLimit - $relatedProducts->count())
                ->get();
 
            $relatedProducts = $relatedProducts->concat($more);
        }
 
        // باکس‌های هدیه‌ی معتبر همین محصول (فقط داده‌ی نمایشی؛ قیمت نهایی را همیشه سرور در سبد حساب می‌کند)
        $giftBoxes = $product->quantity > 0 ? app(\App\Services\GiftBoxService::class)->optionsPayload($product) : [];
        $giftText  = \App\Support\GiftSettings::all();

        return view('product-detail', compact('product', 'relatedProducts', 'giftBoxes', 'giftText'));
    }
 
    /**
     * برای یک لیست از شناسه‌های دسته‌بندی انتخاب‌شده (که ممکنه دسته‌ی اصلی یا زیردسته باشن)،
     * شناسه‌ی زیردسته‌ها رو هم اضافه می‌کنه، چون محصولات فقط به زیردسته‌ها (سطح ۲)
     * وصل می‌شن و انتخاب «میناکاری» یعنی همه‌ی زیردسته‌هاش.
     */
    protected function getDescendantCategoryIds(array $selectedIds): array
    {
        $childIds = Category::whereIn('parent_id', $selectedIds)->pluck('id')->toArray();
 
        return array_values(array_unique(array_merge($selectedIds, $childIds)));
    }
}
