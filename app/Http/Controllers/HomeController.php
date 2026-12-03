<?php
 
namespace App\Http\Controllers;
 
use App\Models\Category;
use App\Models\HomepageProductPick;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StoreSetting;
 
class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::whereNull('parent_id')->take(4)->get();
 
        [$specialProducts, $specialEndsAt] = $this->specialOffer();
 
        return view('index', [
            'newestProducts'       => $this->getSectionProducts('newest'),
            'bestSellerProducts'   => $this->getSectionProducts('bestseller'),
            'specialOfferProducts' => $specialProducts,
            'specialOfferEndsAt'   => $specialEndsAt,
            'categories'           => $categories,
        ]);
    }
 
    /**
     * «پیشنهاد ویژه»: فقط محصولات فعال و موجودی که همین الان تخفیف فعال دارند.
     * - اگر ادمین بخش را خاموش کرده باشد (پنل ← صفحه اصلی ← پیشنهاد ویژه)، یا هیچ محصول تخفیف‌داری نباشد، خالی برمی‌گردد
     *   و بخش اصلاً در صفحه نمی‌آید.
     * - زمان شمارش معکوس نزدیک‌ترین پایان تخفیف بین همین محصولات است (UTC و ISO)؛ اگر هیچ‌کدام پایان نداشته باشند، null.
     *   وقتی پایان یک تخفیف برسد، قیمت آن محصول خودکار به حالت عادی برمی‌گردد و از این بخش حذف می‌شود.
     *
     * @return array{0: \Illuminate\Support\Collection, 1: ?string}
     */
    private function specialOffer(): array
    {
        $enabled = StoreSetting::where('group', 'special_offer')->where('key', 'enabled')->value('value');
 
        if ($enabled === '0') {
            return [collect(), null];
        }
 
        $products = Product::query()
            ->where('status', 'active')
            ->inShop()
            ->where('in_stock', true)
            ->onSale()
            ->with(['images' => function ($q) {
                $q->where('is_primary', true);
            }])
            ->latest('updated_at')
            ->take(8)
            ->get();
 
        $nearestEnd = $products
            ->map(function ($product) {
                return $product->sale_ends_at_utc;
            })
            ->filter()
            ->sortBy(function ($end) {
                return $end->getTimestamp();
            })
            ->first();
 
        return [$products, $nearestEnd ? $nearestEnd->toIso8601String() : null];
    }
 
    /**
     * اگه ادمین برای این بخش محصول دستی انتخاب کرده باشه، همون‌ها رو برمی‌گردونه.
     * وگرنه یه پیش‌فرض منطقی و واقعی (بر اساس نوع بخش) محاسبه می‌کنه.
     */
    private function getSectionProducts(string $section, int $limit = 8)
    {
        $picks = HomepageProductPick::forSection($section)
            ->with(['product.images' => function ($q) {
                $q->where('is_primary', true);
            }])
            ->get()
            ->pluck('product')
            ->filter() // اگه محصولی حذف شده بود، null رو کنار می‌ذاریم
            ->values();
 
        if ($picks->isNotEmpty()) {
            return $picks;
        }
 
        return $this->getDefaultProducts($section, $limit);
    }
 
    private function getDefaultProducts(string $section, int $limit)
    {
        $withImages = function ($query) {
            $query->where('status', 'active')->with(['images' => function ($q) {
                $q->where('is_primary', true);
            }]);
        };
 
        if ($section === 'bestseller') {
            $productIds = OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.payment_status', 'paid')
                ->selectRaw('order_items.product_id, SUM(order_items.quantity) as total_qty')
                ->groupBy('order_items.product_id')
                ->orderByDesc('total_qty')
                ->limit($limit)
                ->pluck('order_items.product_id');
 
            if ($productIds->isNotEmpty()) {
                return Product::whereIn('id', $productIds)
                    ->inShop()
                    ->tap($withImages)
                    ->get()
                    ->sortBy(fn ($p) => array_search($p->id, $productIds->toArray()))
                    ->values();
            }
 
            // اگه هنوز هیچ سفارش پرداخت‌شده‌ای نداریم، به جدیدترین‌ها برمی‌گردیم
        }
 
        // برای 'newest' (و fallback نهایی 'bestseller')
        return Product::query()
            ->inShop()
            ->tap($withImages)
            ->latest()
            ->take($limit)
            ->get();
    }
}
