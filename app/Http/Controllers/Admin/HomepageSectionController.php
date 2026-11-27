<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\HomepageProductPick;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StoreSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
 
class HomepageSectionController extends Controller
{
    public function newest()
    {
        return $this->renderSection('newest', 'جدیدترین محصولات');
    }
 
    public function bestseller()
    {
        return $this->renderSection('bestseller', 'محصولات پرفروش');
    }
 
    /**
     * «پیشنهاد ویژه» دیگر دستی انتخاب نمی‌شود: خودکار همه‌ی محصولات دارای تخفیف فعال نمایش داده می‌شوند.
     * این صفحه فقط کلید روشن/خاموش، زمان پایان گروهی و فهرست محصولات تخفیف‌دار را دارد.
     */
    public function specialOffer()
    {
        $withImage = function ($q) {
            $q->where('is_primary', true);
        };
 
        $onSale = Product::onSale()->with(['images' => $withImage])->orderBy('sale_ends_at')->get();
 
        $expired = Product::where('sale_price', '>', 0)
            ->whereNotIn('id', $onSale->pluck('id'))
            ->with(['images' => $withImage])
            ->get();
 
        return view('admin.apps.app-ecommerce-homepage-special-offer', [
            'enabled' => StoreSetting::where('group', 'special_offer')->where('key', 'enabled')->value('value') !== '0',
            'onSale'  => $onSale,
            'expired' => $expired,
        ]);
    }
 
    private function renderSection(string $section, string $label)
    {
        $withImage = function ($q) {
            $q->where('is_primary', true);
        };
 
        // ۱) انتخاب‌های دستی فعلی ادمین
        $picks = HomepageProductPick::forSection($section)
            ->with(['product.images' => $withImage])
            ->get();
 
        $pickedProductIds = $picks->pluck('product_id')->toArray();
 
        // ۲) پیشنهاد خودکار واقعی (بر اساس نوع بخش)
        $suggestedProducts = $this->getSuggestedProducts($section, $withImage);
 
        // ۳) کل محصولات سایت، دسته‌بندی‌شده بر اساس دسته‌ی اصلی (میناکاری/فیروزه‌کوبی)
        //    بدون فیلتر روی status، چون ادمین باید بتونه هر محصولی رو انتخاب کنه
        $categorizedProducts = $this->getCategorizedProducts($pickedProductIds, $withImage);
 
        return view('admin.apps.app-ecommerce-homepage-section', [
            'section'             => $section,
            'label'               => $label,
            'picks'               => $picks,
            'suggestedProducts'   => $suggestedProducts,
            'categorizedProducts' => $categorizedProducts,
            'endsAt'              => null,
        ]);
    }
 
    /**
     * محصولات سایت رو بر اساس دسته‌ی اصلی (سطح یک) گروه‌بندی می‌کنه.
     * هر گروه شامل خودِ دسته + همه‌ی محصولات زیرمجموعه‌ش (سطح دو و سه) هست.
     */
    private function getCategorizedProducts(array $excludeProductIds, \Closure $withImage): array
    {
        $topCategories = Category::whereNull('parent_id')->orderBy('name')->get();
 
        $groups = [];
 
        foreach ($topCategories as $topCategory) {
            $categoryIds = $this->getDescendantCategoryIds($topCategory->id);
 
            $products = Product::whereIn('category_id', $categoryIds)
                ->whereNotIn('id', $excludeProductIds)
                ->with(['images' => $withImage])
                ->orderBy('name')
                ->get();
 
            $groups[] = [
                'category' => $topCategory,
                'products' => $products,
            ];
        }
 
        return $groups;
    }
 
    /**
     * آی‌دی یک دسته + تمام نوادگانش رو به‌صورت بازگشتی برمی‌گردونه
     * (همون الگوی استفاده‌شده در DashboardController)
     */
    private function getDescendantCategoryIds(int $categoryId): array
    {
        $ids = [$categoryId];
 
        $childIds = Category::where('parent_id', $categoryId)->pluck('id');
 
        foreach ($childIds as $childId) {
            $ids = array_merge($ids, $this->getDescendantCategoryIds($childId));
        }
 
        return $ids;
    }
 
    private function getSuggestedProducts(string $section, \Closure $withImage, int $limit = 8)
    {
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
                $products = Product::whereIn('id', $productIds)
                    ->with(['images' => $withImage])
                    ->get();
 
                return $productIds->map(fn ($id) => $products->firstWhere('id', $id))->filter()->values();
            }
        }
 
        return Product::where('status', 'active')
            ->with(['images' => $withImage])
            ->latest()
            ->take($limit)
            ->get();
    }
 
    public function addPick(Request $request)
    {
        $validated = $request->validate([
            'section'    => 'required|in:newest,bestseller',
            'product_id' => 'required|exists:products,id',
        ]);
 
        $maxOrder = HomepageProductPick::forSection($validated['section'])->max('sort_order') ?? 0;
 
        HomepageProductPick::firstOrCreate(
            [
                'section'    => $validated['section'],
                'product_id' => $validated['product_id'],
            ],
            [
                'sort_order' => $maxOrder + 1,
            ]
        );
 
        return back()->with('success', 'محصول به لیست اضافه شد.');
    }
 
    public function removePick(HomepageProductPick $pick)
    {
        $pick->delete();
 
        return back()->with('success', 'محصول از لیست حذف شد.');
    }
 
    /**
     * همان مسیر قبلی «special-offer/ends-at» که حالا سه کار می‌کند (با فیلد hidden به نام action):
     *   enabled  : روشن/خاموش‌کردن بخش «پیشنهاد ویژه» در صفحه‌ی اصلی
     *   ends_at  : یک زمان پایان برای همه‌ی محصولات دارای تخفیف فعال (به وقت ایران)
     *   clear    : برداشتن زمان پایان از همه (تخفیف‌ها تا برداشتن دستی می‌مانند)
     */
    public function updateEndsAt(Request $request)
    {
        $action = $request->input('action', 'ends_at');
 
        if ($action === 'enabled') {
            StoreSetting::updateOrCreate(
                ['key' => 'enabled'],
                ['group' => 'special_offer', 'value' => $request->boolean('enabled') ? '1' : '0']
            );
 
            return back()->with('success', $request->boolean('enabled')
                ? 'بخش «پیشنهاد ویژه» در صفحه‌ی اصلی روشن شد.'
                : 'بخش «پیشنهاد ویژه» از صفحه‌ی اصلی پنهان شد.');
        }
 
        if ($action === 'clear') {
            $count = Product::onSale()->update(['sale_ends_at' => null]);
 
            return back()->with('success', "زمان پایان از {$count} محصول برداشته شد.");
        }
 
        $validated = $request->validate([
            'ends_at' => 'required|date',
        ], [
            'ends_at.required' => 'تاریخ و ساعت پایان را وارد کنید.',
            'ends_at.date'     => 'تاریخ پایان معتبر نیست.',
        ]);
 
        // ورودی به وقت ایران است؛ در دیتابیس UTC ذخیره می‌شود
        $ends = Carbon::parse($validated['ends_at'], 'Asia/Tehran')->utc();
 
        if ($ends->isPast()) {
            return back()->withErrors(['ends_at' => 'پایان تخفیف باید در آینده باشد.'])->withInput();
        }
 
        $count = Product::onSale()->update(['sale_ends_at' => $ends->format('Y-m-d H:i:s')]);
 
        return back()->with('success', "پایان تخفیف برای {$count} محصول ثبت شد. با رسیدن این زمان، قیمت‌ها خودکار به حالت عادی برمی‌گردند و بخش «پیشنهاد ویژه» محو می‌شود.");
    }
}
