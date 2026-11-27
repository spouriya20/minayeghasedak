<?php
 
namespace App\Http\Controllers;
 
use App\Models\CustomerProductList;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
 
class FavoriteController extends Controller
{
    public function showFavorites()
    {
        $products = $this->loadProducts();
 
        return view('favorites', [
            'products'           => $products,
            // همه‌ی کارت‌های این صفحه علاقه‌مندی هستن؛ پارشیال کارت از این برای قلبِ پر استفاده می‌کنه
            'favoriteProductIds' => $products->pluck('id')->all(),
        ]);
    }
 
    /**
     * همین فهرست، ولی داخل پنل کاربری (با منوی کناری پنل). فقط برای کاربر واردشده؛
     * مسیرش در routes/web.php پشت middleware «auth:web» است.
     */
    public function showPanelFavorites()
    {
        $products = $this->loadProducts();
 
        return view('panel-favorite', [
            'products'           => $products,
            'favoriteProductIds' => $products->pluck('id')->all(),
        ]);
    }
 
    /**
     * محصولاتِ علاقه‌مندیِ این بازدیدکننده (مشتری یا مهمان)، با عکس و دسته برای کارت.
     */
    private function loadProducts()
    {
        $items = CustomerProductList::favorites()
            ->forOwner($this->customerId(), $this->sessionId())
            ->with([
                // عکس‌ها مرتب‌شده بر اساس order (اولی = عکس اصلی، دومی = عکس هاور)
                'product.images' => fn ($query) => $query->orderBy('order'),
                // زنجیره‌ی دسته‌بندی تا ریشه، برای برچسب «میناکاری / فیروزه‌کوبی» روی کارت
                'product.category.parent.parent.parent',
            ])
            ->latest()
            ->get()
            // محصول پاک‌شده (ردیف علاقه‌مندی‌ش بدون محصول می‌مونه) و محصول غیرفعال نشون داده نمی‌شن؛
            // محصول غیرفعال توی صفحه‌ی خودش هم ۴۰۴ می‌ده، پس لینکش بی‌فایده است
            ->filter(fn ($item) => $item->product !== null && $item->product->status === 'active');
 
        return $items->pluck('product')->values();
    }
 
    public function toggleFavorite(Product $product): JsonResponse
    {
        $existing = $this->findItem($product);
 
        if ($existing) {
            $existing->delete();
            $added = false;
        } else {
            $this->createItem($product);
            $added = true;
        }
 
        return response()->json([
            'added' => $added,
            'count' => $this->countItems(),
        ]);
    }
 
    /**
     * حذف مطمئن از علاقه‌مندی‌ها (برای صفحه‌ی علاقه‌مندی‌ها).
     * برخلاف toggle، اگه محصول از قبل (مثلاً توی یه تب دیگه) حذف شده باشه، دوباره اضافه‌ش نمی‌کنه.
     */
    public function removeFavorite(Product $product): JsonResponse
    {
        $existing = $this->findItem($product);
 
        if ($existing) {
            $existing->delete();
        }
 
        return response()->json([
            'removed' => true,
            'count'   => $this->countItems(),
        ]);
    }
 
    private function findItem(Product $product): ?CustomerProductList
    {
        return CustomerProductList::where('type', 'favorite')
            ->where('product_id', $product->id)
            ->forOwner($this->customerId(), $this->sessionId())
            ->first();
    }
 
    private function createItem(Product $product): void
    {
        CustomerProductList::create([
            'customer_id' => $this->customerId(),
            'session_id'  => $this->customerId() ? null : $this->sessionId(),
            'product_id'  => $product->id,
            'type'        => 'favorite',
        ]);
    }
 
    private function countItems(): int
    {
        return CustomerProductList::where('type', 'favorite')
            ->forOwner($this->customerId(), $this->sessionId())
            ->count();
    }
 
    private function customerId(): ?int
    {
        return Auth::guard('web')->id();
    }
 
    private function sessionId(): string
    {
        return session()->getId();
    }
}
 