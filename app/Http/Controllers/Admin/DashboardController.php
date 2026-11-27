<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PageView;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
 
class DashboardController extends Controller
{
    /**
     * اسم دو دسته‌ی اصلی سایت - دقیقاً همون‌طور که در جدول categories ثبت شدن.
     */
    private const CATEGORY_ENAMEL = 'میناکاری';
    private const CATEGORY_TURQUOISE = 'فیروزه‌کوبی';
 
    public function index()
    {
        // دو دسته‌ی سطح یک را با تمام نوادگانشان (سطح ۲ و ۳) پیدا می‌کنیم
        $enamelCategoryIds    = $this->getTopCategoryDescendantIds(self::CATEGORY_ENAMEL);
        $turquoiseCategoryIds = $this->getTopCategoryDescendantIds(self::CATEGORY_TURQUOISE);
 
        return view('admin.apps.app-ecommerce-dashboard', [
            'stats'            => $this->getTopStats(),
            'ratings'          => $this->getRatingsStats(),
            'sessions'         => $this->getSessionsStats(),
            'salesThisMonth'   => $this->getSalesThisMonth(),
            'weeklySales'      => $this->getWeeklySalesByCategory($enamelCategoryIds, $turquoiseCategoryIds),
            'totalVisits'      => $this->getTotalVisitsByCategory($enamelCategoryIds, $turquoiseCategoryIds),
            'visitsByDay'      => $this->getVisitsByDay(),
            'onlineVisitors'   => $this->getOnlineVisitorsCount(),
            'impressionOrder'  => $this->getImpressionAndOrderTotals(),
            'topProducts'      => [
                'enamel'    => $this->getTopSellingProducts($enamelCategoryIds),
                'turquoise' => $this->getTopSellingProducts($turquoiseCategoryIds),
            ],
            'marketingProducts' => $this->getMarketingHighlightProducts(),
            'recentOrders'      => $this->getRecentOrders(),
            'recentActivity'    => $this->getRecentActivity(),
        ]);
    }
 
    /* -----------------------------------------------------------------
     |  کارت‌های آماری بالای صفحه (نمای کلی فروش)
     | -----------------------------------------------------------------
     */
    private function getTopStats(): array
    {
        $startOfMonth = now()->startOfMonth();
 
        $newCustomersThisMonth = Customer::where('created_at', '>=', $startOfMonth)->count();
 
        $totalSales = Order::where('payment_status', 'paid')->where('status', '!=', 'cancelled')->sum('total_price');
 
        $totalOrders = Order::where('payment_status', 'paid')->where('status', '!=', 'cancelled')->count();
 
        // سود = مجموع (قیمت فروش - قیمت خرید) × تعداد، فقط برای سفارش‌های پرداخت‌شده
        $totalProfit = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.payment_status', 'paid')->where('orders.status', '!=', 'cancelled')
            ->selectRaw('SUM((order_items.price - order_items.cost_price) * order_items.quantity) as profit')
            ->value('profit') ?? 0;
 
        return [
            'new_customers' => $newCustomersThisMonth,
            'total_sales'   => (int) $totalSales,
            'total_orders'  => $totalOrders,
            'total_profit'  => (int) $totalProfit,
        ];
    }
 
    /* -----------------------------------------------------------------
     |  امتیازها (جایگزین کارت Ratings فیک)
     | -----------------------------------------------------------------
     */
    private function getRatingsStats(): array
    {
        $approved = Review::where('status', 'approved');
 
        $avgRating   = (clone $approved)->avg('rating');
        $totalCount  = (clone $approved)->count();
 
        // رشد نسبت به ماه قبل (تعداد نظرات تایید شده این ماه در مقابل ماه قبل)
        $thisMonthCount = (clone $approved)->where('created_at', '>=', now()->startOfMonth())->count();
        $lastMonthCount = (clone $approved)
            ->whereBetween('created_at', [
                now()->subMonthNoOverflow()->startOfMonth(),
                now()->subMonthNoOverflow()->endOfMonth(),
            ])->count();
 
        $growthPercent = $lastMonthCount > 0
            ? round((($thisMonthCount - $lastMonthCount) / $lastMonthCount) * 100, 1)
            : ($thisMonthCount > 0 ? 100 : 0);
 
        return [
            'average'  => $avgRating ? round($avgRating, 2) : 0,
            'total'    => $totalCount,
            'growth'   => $growthPercent,
        ];
    }
 
    /* -----------------------------------------------------------------
     |  نشست‌ها (Sessions) - تعداد بازدیدکننده‌ی یکتا (بر اساس session)
     | -----------------------------------------------------------------
     */
    private function getSessionsStats(): array
    {
        $thisMonthSessions = PageView::where('visited_at', '>=', now()->startOfMonth())
            ->distinct('session_id')
            ->count('session_id');
 
        $lastMonthSessions = PageView::whereBetween('visited_at', [
                now()->subMonthNoOverflow()->startOfMonth(),
                now()->subMonthNoOverflow()->endOfMonth(),
            ])
            ->distinct('session_id')
            ->count('session_id');
 
        $growthPercent = $lastMonthSessions > 0
            ? round((($thisMonthSessions - $lastMonthSessions) / $lastMonthSessions) * 100, 1)
            : ($thisMonthSessions > 0 ? 100 : 0);
 
        return [
            'total'  => $thisMonthSessions,
            'growth' => $growthPercent,
        ];
    }
 
    /* -----------------------------------------------------------------
     |  فروش این ماه + چارت روند روزانه (برای ApexCharts)
     | -----------------------------------------------------------------
     */
    private function getSalesThisMonth(): array
    {
        $startOfMonth = now()->startOfMonth();
        $today        = now()->endOfDay();
 
        $totalThisMonth = Order::where('payment_status', 'paid')->where('status', '!=', 'cancelled')
            ->where('paid_at', '>=', $startOfMonth)
            ->sum('total_price');
 
        $dailySums = Order::where('payment_status', 'paid')->where('status', '!=', 'cancelled')
            ->whereBetween('paid_at', [$startOfMonth, $today])
            ->selectRaw('DATE(paid_at) as day, SUM(total_price) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day');
 
        // پرکردن روزهای بدون فروش با صفر، تا نمودار پیوسته باشه
        $series = [];
        $labels = [];
        for ($date = $startOfMonth->copy(); $date->lte($today); $date->addDay()) {
            $key      = $date->format('Y-m-d');
            $labels[] = $date->format('j');
            $series[] = (int) ($dailySums[$key] ?? 0);
        }
 
        return [
            'total'  => (int) $totalThisMonth,
            'labels' => $labels,
            'series' => $series,
        ];
    }
 
    /* -----------------------------------------------------------------
     |  فروش هفتگی به تفکیک دو دسته‌ی اصلی (میناکاری / فیروزه‌کوبی)
     | -----------------------------------------------------------------
     */
    private function getWeeklySalesByCategory(array $enamelIds, array $turquoiseIds): array
    {
        $startOfWeek = now()->startOfWeek();
        $endOfWeek   = now()->endOfWeek();
 
        $enamelTotal    = $this->sumCategorySales($enamelIds, $startOfWeek, $endOfWeek);
        $turquoiseTotal = $this->sumCategorySales($turquoiseIds, $startOfWeek, $endOfWeek);
 
        $grandTotal = $enamelTotal + $turquoiseTotal;
 
        // رشد نسبت به هفته‌ی قبل (کل، برای نمایش درصد بالای کارت)
        $lastWeekTotal = Order::where('payment_status', 'paid')->where('status', '!=', 'cancelled')
            ->whereBetween('paid_at', [now()->subWeek()->startOfWeek(), now()->subWeek()->endOfWeek()])
            ->sum('total_price');
 
        $growthPercent = $lastWeekTotal > 0
            ? round((($grandTotal - $lastWeekTotal) / $lastWeekTotal) * 100, 1)
            : ($grandTotal > 0 ? 100 : 0);
 
        return [
            'total'           => (int) $grandTotal,
            'growth'          => $growthPercent,
            'enamel_total'    => (int) $enamelTotal,
            'turquoise_total' => (int) $turquoiseTotal,
            'enamel_items'    => $this->getWeeklyTopProducts($enamelIds, $startOfWeek, $endOfWeek),
            'turquoise_items' => $this->getWeeklyTopProducts($turquoiseIds, $startOfWeek, $endOfWeek),
        ];
    }
 
    /**
     * پرفروش‌ترین محصولات یک دسته در یک بازه‌ی زمانی مشخص (برای سوییپر فروش هفتگی)
     */
    private function getWeeklyTopProducts(array $categoryIds, Carbon $from, Carbon $to, int $limit = 4)
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.payment_status', 'paid')->where('orders.status', '!=', 'cancelled')
            ->whereBetween('orders.paid_at', [$from, $to])
            ->whereIn('products.category_id', $categoryIds)
            ->select('products.name', DB::raw('SUM(order_items.quantity) as qty'))
            ->groupBy('products.name')
            ->orderByDesc('qty')
            ->limit($limit)
            ->get();
    }
 
    /**
     * جمع فروش (مبلغ) محصولاتی که category_id شون داخل لیست داده‌شده است، در یک بازه‌ی زمانی.
     */
    private function sumCategorySales(array $categoryIds, Carbon $from, Carbon $to): float
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.payment_status', 'paid')->where('orders.status', '!=', 'cancelled')
            ->whereBetween('orders.paid_at', [$from, $to])
            ->whereIn('products.category_id', $categoryIds)
            ->sum(DB::raw('order_items.price * order_items.quantity'));
    }
 
    /* -----------------------------------------------------------------
     |  بازدید کل، به تفکیک دو دسته‌ی اصلی (جایگزین موبایل/دسکتاپ)
     | -----------------------------------------------------------------
     */
    private function getTotalVisitsByCategory(array $enamelIds, array $turquoiseIds): array
    {
        $enamelViews = PageView::query()
            ->join('products', 'products.id', '=', 'page_views.product_id')
            ->whereIn('products.category_id', $enamelIds)
            ->count();
 
        $turquoiseViews = PageView::query()
            ->join('products', 'products.id', '=', 'page_views.product_id')
            ->whereIn('products.category_id', $turquoiseIds)
            ->count();
 
        $totalViews = PageView::count(); // شامل بازدیدهای کلی سایت (product_id خالی) هم می‌شود
 
        // رشد بازدید نسبت به ماه قبل
        $thisMonth = PageView::where('visited_at', '>=', now()->startOfMonth())->count();
        $lastMonth = PageView::whereBetween('visited_at', [
            now()->subMonthNoOverflow()->startOfMonth(),
            now()->subMonthNoOverflow()->endOfMonth(),
        ])->count();
 
        $growthPercent = $lastMonth > 0
            ? round((($thisMonth - $lastMonth) / $lastMonth) * 100, 1)
            : ($thisMonth > 0 ? 100 : 0);
 
        $enamelPercent    = $totalViews > 0 ? round(($enamelViews / $totalViews) * 100, 1) : 0;
        $turquoisePercent = $totalViews > 0 ? round(($turquoiseViews / $totalViews) * 100, 1) : 0;
 
        return [
            'total'              => $totalViews,
            'growth'             => $growthPercent,
            'enamel_count'       => $enamelViews,
            'enamel_percent'     => $enamelPercent,
            'turquoise_count'    => $turquoiseViews,
            'turquoise_percent'  => $turquoisePercent,
        ];
    }
 
    /* -----------------------------------------------------------------
     |  بازدید بر اساس روز (۷ روز اخیر) - برای چارت
     | -----------------------------------------------------------------
     */
    private function getVisitsByDay(): array
    {
        $from = now()->subDays(6)->startOfDay();
        $to   = now()->endOfDay();
 
        $dailyCounts = PageView::whereBetween('visited_at', [$from, $to])
            ->selectRaw('DATE(visited_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');
 
        $labels = [];
        $series = [];
        $persianWeekDays = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];
 
        $busiestDay   = null;
        $busiestCount = -1;
 
        for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
            $key   = $date->format('Y-m-d');
            $count = (int) ($dailyCounts[$key] ?? 0);
 
            // Carbon dayOfWeek: 0=یکشنبه در تقویم میلادی پیش‌فرض؛ برای سادگی از اندیس خود Carbon استفاده می‌کنیم
            $labels[] = $persianWeekDays[$date->dayOfWeekIso % 7];
            $series[] = $count;
 
            if ($count > $busiestCount) {
                $busiestCount = $count;
                $busiestDay   = $labels[count($labels) - 1];
            }
        }
 
        return [
            'labels'        => $labels,
            'series'        => $series,
            'total'         => array_sum($series),
            'busiest_day'   => $busiestDay,
            'busiest_count' => max($busiestCount, 0),
        ];
    }
 
    /* -----------------------------------------------------------------
     |  بازدیدکنندگان آنلاین الان (۵ دقیقه‌ی اخیر)
     | -----------------------------------------------------------------
     */
    private function getOnlineVisitorsCount(): int
    {
        return PageView::onlineNow()->distinct('session_id')->count('session_id');
    }
 
    /* -----------------------------------------------------------------
     |  مجموع نمایش (بازدید محصولات) و مجموع سفارش - برای کارت progress دوبخشی
     | -----------------------------------------------------------------
     */
    private function getImpressionAndOrderTotals(): array
    {
        $totalProductViews = PageView::whereNotNull('product_id')->count();
        $totalOrders       = Order::where('payment_status', 'paid')->where('status', '!=', 'cancelled')->count();
 
        $lastMonthViews = PageView::whereNotNull('product_id')
            ->whereBetween('visited_at', [
                now()->subMonthNoOverflow()->startOfMonth(),
                now()->subMonthNoOverflow()->endOfMonth(),
            ])->count();
        $thisMonthViews = PageView::whereNotNull('product_id')
            ->where('visited_at', '>=', now()->startOfMonth())->count();
 
        $viewsGrowth = $lastMonthViews > 0
            ? round((($thisMonthViews - $lastMonthViews) / $lastMonthViews) * 100, 1)
            : ($thisMonthViews > 0 ? 100 : 0);
 
        $lastMonthOrders = Order::where('payment_status', 'paid')->where('status', '!=', 'cancelled')
            ->whereBetween('paid_at', [
                now()->subMonthNoOverflow()->startOfMonth(),
                now()->subMonthNoOverflow()->endOfMonth(),
            ])->count();
        $thisMonthOrders = Order::where('payment_status', 'paid')->where('status', '!=', 'cancelled')
            ->where('paid_at', '>=', now()->startOfMonth())->count();
 
        $ordersGrowth = $lastMonthOrders > 0
            ? round((($thisMonthOrders - $lastMonthOrders) / $lastMonthOrders) * 100, 1)
            : ($thisMonthOrders > 0 ? 100 : 0);
 
        return [
            'views'         => $totalProductViews,
            'views_growth'  => $viewsGrowth,
            'orders'        => $totalOrders,
            'orders_growth' => $ordersGrowth,
        ];
    }
 
    /* -----------------------------------------------------------------
     |  پرفروش‌ترین محصولات هر دسته (جایگزین «منابع ارجاع برتر»)
     | -----------------------------------------------------------------
     */
    private function getTopSellingProducts(array $categoryIds, int $limit = 5)
    {
        $rows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.payment_status', 'paid')->where('orders.status', '!=', 'cancelled')
            ->whereIn('products.category_id', $categoryIds)
            ->select(
                'products.id',
                'products.name',
                'products.slug',
                'products.quantity as stock',
                DB::raw('SUM(order_items.quantity) as sold_count'),
                DB::raw('SUM(order_items.price * order_items.quantity) as revenue')
            )
            ->groupBy('products.id', 'products.name', 'products.slug', 'products.quantity')
            ->orderByDesc('sold_count')
            ->limit($limit)
            ->get();
 
        // به‌جای یک کوئری جدا برای هر محصول (N+1)، همه‌ی تصاویر شاخص را یکجا می‌گیریم
        $productIds = $rows->pluck('id');
 
        $primaryImages = ProductImage::whereIn('product_id', $productIds)
            ->where('is_primary', true)
            ->get()
            ->keyBy('product_id');
 
        return $rows->map(function ($row) use ($primaryImages) {
            $row->image_url = $primaryImages->get($row->id)?->url;
 
            return $row;
        });
    }
 
    /* -----------------------------------------------------------------
     |  محصولات ویژه برای بخش «بازاریابی و فروش» (۳ محصول پرفروش کل سایت)
     | -----------------------------------------------------------------
     */
    private function getMarketingHighlightProducts(int $limit = 3)
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.payment_status', 'paid')->where('orders.status', '!=', 'cancelled')
            ->select(
                'products.id',
                'products.name',
                'products.slug',
                DB::raw('SUM(order_items.quantity) as sold_count'),
                DB::raw('SUM(order_items.price * order_items.quantity) as revenue'),
                DB::raw('COUNT(DISTINCT orders.id) as orders_count')
            )
            ->groupBy('products.id', 'products.name', 'products.slug')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get();
    }
 
    /* -----------------------------------------------------------------
     |  آخرین سفارش‌ها (جایگزین جدول Roles Datatable)
     | -----------------------------------------------------------------
     | فقط سفارش‌های پرداخت‌شده؛ سفارش‌های در انتظار پرداخت یا لغوشده «سفارش جدید» حساب نمی‌شوند.
     */
    private function getRecentOrders(int $limit = 8)
    {
        return Order::with('customer')
            ->where('payment_status', 'paid')->where('status', '!=', 'cancelled')
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
 
    /* -----------------------------------------------------------------
     |  فعالیت‌های اخیر واقعی (سفارش جدید / نظر جدید / مشتری جدید)
     | -----------------------------------------------------------------
     */
    private function getRecentActivity(int $limit = 6): array
    {
        $orders = Order::where('payment_status', 'paid')->where('status', '!=', 'cancelled')
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(function ($order) {
                return [
                    'type'  => 'order',
                    'title' => 'سفارش جدید ثبت شد',
                    'desc'  => 'سفارش ' . $order->display_number . ' به مبلغ ' . number_format($order->total_price) . ' تومان',
                    'date'  => $order->paid_at ?: $order->created_at,
                ];
            });
 
        $reviews = Review::latest('created_at')->limit($limit)->get()->map(function ($review) {
            return [
                'type'  => 'review',
                'title' => 'نظر جدید ثبت شد',
                'desc'  => 'یک نظر ' . $review->rating . ' ستاره برای یک محصول ثبت شد',
                'date'  => $review->created_at,
            ];
        });
 
        $customers = Customer::latest('created_at')->limit($limit)->get()->map(function ($customer) {
            return [
                'type'  => 'customer',
                'title' => 'مشتری جدید عضو شد',
                'desc'  => ($customer->name ?: 'یک مشتری') . ' به جمع مشتریان پیوست',
                'date'  => $customer->created_at,
            ];
        });
 
        return $orders->concat($reviews)->concat($customers)
            ->sortByDesc('date')
            ->take($limit)
            ->values()
            ->all();
    }
 
    /* -----------------------------------------------------------------
     |  هلپرها
     | -----------------------------------------------------------------
     */
 
    /**
     * با گرفتن اسم دسته‌ی سطح یک، آی‌دی خودش + تمام نوادگانش (سطح ۲ و ۳) را برمی‌گرداند.
     */
    private function getTopCategoryDescendantIds(string $categoryName): array
    {
        $topCategory = Category::whereNull('parent_id')
            ->where('name', $categoryName)
            ->first();
 
        if (! $topCategory) {
            return [];
        }
 
        return $this->getDescendantCategoryIds($topCategory->id);
    }
 
    /**
     * آی‌دی یک دسته + تمام نوادگانش را به صورت بازگشتی برمی‌گرداند.
     * (همان الگوی استفاده‌شده در ProductController سایت اصلی)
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
}