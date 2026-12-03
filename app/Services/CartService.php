<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Support\ShopSettings;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * سبد خرید سمت سرور.
 *
 * اصل امنیتی: در سبد فقط «شناسه‌ی محصول + شناسه‌ی باکس هدیه (اختیاری) + تعداد» ذخیره می‌شود. قیمت، موجودی و فعال‌بودن محصول
 * هر بار از دیتابیس خوانده می‌شود؛ پس مشتری هیچ راهی برای دست‌بردن در قیمت ندارد.
 * قیمت هر محصول «قیمت نهایی» است (Product::final_price)؛ یعنی اگر تخفیف فعال باشد قیمت تخفیف‌خورده.
 *
 * باکس هدیه: هر ردیف سبد = «محصول + باکس» (یا محصول بدون باکس). یک محصول می‌تواند با باکس‌های
 * مختلف چند ردیف جدا داشته باشد؛ ولی سقف موجودی و سقف تعداد برای «جمع همه‌ی ردیف‌های آن محصول»
 * حساب می‌شود. قیمت باکس (قیمت پایه یا اختصاصی همان محصول) به قیمت هر عدد محصول اضافه می‌شود،
 * پس کد تخفیف و حداقل سفارش خودبه‌خود روی باکس هم اعمال می‌شوند. باکس هیچ‌وقت جدا خریده نمی‌شود.
 */
class CartService
{
    private const SESSION_KEY = 'mq_cart_token';

    public function __construct(private GiftBoxService $giftBoxes)
    {
    }

    public function maxPerItem(): int
    {
        return ShopSettings::maxQtyPerItem();
    }

    /* -----------------------------------------------------------------
     |  پیدا کردن سبد فعلی (مهمان یا مشتری)
     | -----------------------------------------------------------------
     */

    public function current(bool $create = false): ?Cart
    {
        $customerId = Auth::guard('web')->id();

        if ($customerId) {
            $cart = Cart::where('customer_id', $customerId)->first();

            // سبد مهمان (قبل از ورود) به سبد حساب کاربری منتقل می‌شود
            $guest = $this->guestCart();
            if ($guest) {
                $cart = $this->mergeGuestInto($guest, $cart, (int) $customerId);
            }

            if (! $cart && $create) {
                $cart = $this->createCustomerCart((int) $customerId);
            }

            return $cart;
        }

        $cart = $this->guestCart();

        if (! $cart && $create) {
            $token = Str::random(48);
            $cart = Cart::create(['token' => $token]);
            session([self::SESSION_KEY => $token]);
        }

        return $cart;
    }

    private function guestCart(): ?Cart
    {
        $token = session(self::SESSION_KEY);

        if (! is_string($token) || $token === '') {
            return null;
        }

        return Cart::whereNull('customer_id')->where('token', $token)->first();
    }

    private function createCustomerCart(int $customerId): Cart
    {
        try {
            return Cart::create(['customer_id' => $customerId]);
        } catch (QueryException $e) {
            // دو درخواست هم‌زمان: ستون customer_id یکتاست و سبد را همان یکی ساخته
            return Cart::where('customer_id', $customerId)->firstOrFail();
        }
    }

    private function mergeGuestInto(Cart $guest, ?Cart $cart, int $customerId): Cart
    {
        return DB::transaction(function () use ($guest, $cart, $customerId) {
            if (! $cart) {
                $guest->forceFill(['customer_id' => $customerId, 'token' => null])->save();
                session()->forget(self::SESSION_KEY);

                return $guest;
            }

            foreach ($guest->items as $guestItem) {
                $existing = $cart->items()
                    ->where('product_id', $guestItem->product_id)
                    ->where('box_key', (int) $guestItem->box_key)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'quantity' => min($this->maxPerItem(), (int) $existing->quantity + (int) $guestItem->quantity),
                    ]);
                } else {
                    $cart->items()->create([
                        'product_id'  => $guestItem->product_id,
                        'gift_box_id' => $guestItem->gift_box_id,
                        'quantity'    => min($this->maxPerItem(), (int) $guestItem->quantity),
                    ]);
                }
            }

            $guest->delete();
            session()->forget(self::SESSION_KEY);
            $cart->touch();

            return $cart;
        });
    }

    /* -----------------------------------------------------------------
     |  عملیات سبد
     | -----------------------------------------------------------------
     */

    /** موجودی قابل فروشِ یک محصول (۰ اگر غیرفعال یا ناموجود باشد) */
    public function stockFor(Product $product): int
    {
        if ($product->status !== 'active' || ! $product->in_stock) {
            return 0;
        }

        return max(0, (int) $product->quantity);
    }

    /** تعداد کل اقلام (برای نشانگر هدر) */
    public function count(): int
    {
        $cart = $this->current();

        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    /** ردیف سبد را فقط داخل سبد «همین مشتری» پیدا می‌کند (جلوگیری از دست‌بردن در سبد دیگران) */
    public function findItem(int $itemId): ?CartItem
    {
        $cart = $this->current();

        return $cart ? $cart->items()->with('product')->where('id', $itemId)->first() : null;
    }

    /** جمع تعداد یک محصول در همه‌ی ردیف‌هایش (با باکس‌های مختلف)، به‌جز یک ردیف دلخواه */
    private function qtyOfProduct(Cart $cart, int $productId, ?int $exceptItemId = null): int
    {
        $query = $cart->items()->where('product_id', $productId);

        if ($exceptItemId) {
            $query->where('id', '!=', $exceptItemId);
        }

        return (int) $query->sum('quantity');
    }

    public function add(Product $product, int $qty, ?int $giftBoxId = null): array
    {
        $qty = max(1, $qty);
        $stock = $this->stockFor($product);

        if ($stock < 1) {
            return ['ok' => false, 'message' => 'این اثر در حال حاضر ناموجود است.'];
        }

        // باکس فقط وقتی پذیرفته می‌شود که برای همین محصول معتبر باشد؛ در غیر این صورت چیزی به سبد اضافه نمی‌شود
        // (بی‌صدا بدون باکس اضافه‌کردن، مشتری را با قیمتی غیر از انتظارش مواجه می‌کرد)
        if ($giftBoxId) {
            if (! $this->giftBoxes->find($product, $giftBoxId)) {
                return ['ok' => false, 'message' => 'این باکس هدیه برای این اثر در دسترس نیست. صفحه را تازه کنید و دوباره انتخاب کنید.'];
            }
        }

        $limit = min($stock, $this->maxPerItem());
        $cart = $this->current(true);
        $item = $cart->items()->where('product_id', $product->id)->where('box_key', (int) $giftBoxId)->first();
        $inThisLine = $item ? (int) $item->quantity : 0;
        $inCartTotal = $this->qtyOfProduct($cart, $product->id);

        if ($inCartTotal + $qty > $limit) {
            if ($inCartTotal >= $limit) {
                $message = $limit === 1
                    ? 'از این اثر فقط ۱ عدد موجود است و در سبد خرید شماست.'
                    : "حداکثر تعداد قابل سفارش از این اثر {$limit} عدد است و در سبد شماست.";
            } else {
                $message = "حداکثر تعداد قابل سفارش از این اثر {$limit} عدد است.";
            }

            return ['ok' => false, 'message' => $message];
        }

        if ($item) {
            $item->update(['quantity' => $inThisLine + $qty]);
        } else {
            try {
                $cart->items()->create([
                    'product_id'  => $product->id,
                    'gift_box_id' => $giftBoxId ?: null,
                    'quantity'    => $qty,
                ]);
            } catch (QueryException $e) {
                // دو درخواست هم‌زمان برای همین ردیف: ایندکس یکتا دومی را رد کرده؛ به همان ردیف اضافه می‌کنیم
                $item = $cart->items()->where('product_id', $product->id)->where('box_key', (int) $giftBoxId)->first();

                if (! $item) {
                    throw $e;
                }

                $item->update(['quantity' => min($limit, (int) $item->quantity + $qty)]);
            }
        }

        $cart->touch();

        return ['ok' => true, 'message' => 'به سبد خرید اضافه شد.'];
    }

    public function setQuantity(CartItem $item, int $qty): array
    {
        $cart = $item->cart;
        $product = $item->product;

        if ($qty <= 0 || ! $product) {
            $item->delete();
            $cart->touch();

            return ['ok' => true, 'message' => 'از سبد خرید حذف شد.'];
        }

        // سقف برای «کل محصول» است؛ تعدادِ ردیف‌های دیگرِ همین محصول (با باکس دیگر) از سقف کم می‌شود
        $others = $this->qtyOfProduct($cart, $product->id, $item->id);
        $limit = min($this->stockFor($product), $this->maxPerItem()) - $others;

        if ($limit < 1) {
            $item->delete();
            $cart->touch();

            return ['ok' => false, 'message' => 'بیشتر از موجودی این اثر در سبد نمی‌شود گذاشت؛ این ردیف حذف شد.'];
        }

        if ($qty > $limit) {
            $item->update(['quantity' => $limit]);
            $cart->touch();

            return ['ok' => false, 'message' => "حداکثر تعداد قابل سفارش از این اثر {$limit} عدد است."];
        }

        $item->update(['quantity' => $qty]);
        $cart->touch();

        return ['ok' => true, 'message' => 'تعداد به‌روز شد.'];
    }

    public function remove(CartItem $item): array
    {
        $cart = $item->cart;
        $item->delete();
        $cart->touch();

        return ['ok' => true, 'message' => 'از سبد خرید حذف شد.'];
    }

    /* -----------------------------------------------------------------
     |  خلاصه‌ی سبد با قیمت و موجودی زنده (و ترمیم خودکار سبد)
     | -----------------------------------------------------------------
     | محصول حذف‌شده/غیرفعال/ناموجود از سبد برداشته می‌شود و تعدادِ بیش از موجودی کم می‌شود؛
     | هر تغییر در notices می‌آید تا به مشتری نشان داده شود.
     | خروجی عمداً شامل cost_price یا هر داده‌ی داخلی نیست (به مرورگر فرستاده می‌شود).
     */

    public function summary(): array
    {
        $cart = $this->current();
        $lines = [];
        $notices = [];
        $subtotal = 0;
        $count = 0;

        if ($cart) {
            $items = $cart->items()
                ->with([
                    'product.images' => fn ($query) => $query->orderBy('order'),
                    'product.category.parent',
                ])
                ->orderBy('id')
                ->get();

            $products = $items->pluck('product')->filter()->keyBy('id');

            // اعتبارسنجی همه‌ی باکس‌های داخل سبد با یک بار خواندن از دیتابیس
            $pairs = [];
            foreach ($items as $item) {
                if ($item->gift_box_id && $item->product) {
                    $pairs[] = [(int) $item->product_id, (int) $item->gift_box_id];
                }
            }
            $boxMap = $this->giftBoxes->findMany($pairs, $products);

            // ترمیم: باکسی که پاک/غیرفعال شده یا دیگر به این محصول وصل نیست، از ردیف برداشته می‌شود.
            // اگر همان محصول بدون باکس هم در سبد باشد، تعدادها ادغام می‌شوند (ایندکس یکتا اجازه‌ی دو ردیف مشابه را نمی‌دهد).
            foreach ($items as $item) {
                if (! $item->gift_box_id || ! $item->product || isset($boxMap[$item->product_id . ':' . $item->gift_box_id])) {
                    continue;
                }

                $notices[] = "باکس هدیه‌ی «{$item->product->name}» دیگر در دسترس نیست و از سبد برداشته شد.";

                $plain = $items->first(fn ($other) => $other->id !== $item->id
                    && (int) $other->product_id === (int) $item->product_id
                    && ! $other->gift_box_id);

                if ($plain) {
                    $plain->quantity = min(65000, (int) $plain->quantity + (int) $item->quantity);
                    $plain->save();
                    $item->delete();
                    $item->deleted_in_repair = true;
                } else {
                    $item->gift_box_id = null;
                    $item->save();
                }
            }

            $items = $items->reject(fn ($item) => ! empty($item->deleted_in_repair))->values();

            $used = []; // محصول => مجموع تعداد در همه‌ی ردیف‌ها (برای سقف موجودی)

            foreach ($items as $item) {
                $product = $item->product;

                if (! $product || $product->status !== 'active') {
                    $item->delete();
                    $notices[] = 'یکی از آثار سبد خرید دیگر در دسترس نبود و حذف شد.';
                    continue;
                }

                $stock = $this->stockFor($product);

                if ($stock < 1) {
                    $item->delete();
                    $notices[] = "«{$product->name}» ناموجود شد و از سبد خرید حذف شد.";
                    continue;
                }

                $limit = min($stock, $this->maxPerItem());
                $remaining = $limit - ($used[$product->id] ?? 0);
                $qty = (int) $item->quantity;

                if ($remaining < 1) {
                    $item->delete();
                    $notices[] = "تعداد «{$product->name}» با موجودی فعلی ({$limit} عدد) هماهنگ شد.";
                    continue;
                }

                if ($qty > $remaining) {
                    $qty = $remaining;
                    $item->update(['quantity' => $qty]);
                    $notices[] = "تعداد «{$product->name}» با موجودی فعلی ({$limit} عدد) هماهنگ شد.";
                }

                $used[$product->id] = ($used[$product->id] ?? 0) + $qty;

                $root = $product->category;
                while ($root && $root->parent) {
                    $root = $root->parent;
                }

                $image = $product->images->first();
                $boxInfo = $item->gift_box_id ? ($boxMap[$product->id . ':' . $item->gift_box_id] ?? null) : null;
                $boxPrice = $boxInfo ? (int) $boxInfo['price'] : 0;
                $boxImage = $boxInfo ? $boxInfo['box']->images->first() : null;

                // قیمت نهایی محصول (اگر تخفیف فعال باشد تخفیف‌خورده) + قیمت باکس؛ همیشه از دیتابیس و سمت سرور
                $productPrice = (int) $product->final_price;
                $price = $productPrice + $boxPrice;
                $oldPrice = $product->is_on_sale ? (int) round((float) $product->price) + $boxPrice : null;

                $lines[] = [
                    'id'            => $item->id,           // شناسه‌ی ردیف سبد (برای تغییر تعداد/حذف)
                    'product_id'    => $product->id,
                    'name'          => $product->name,
                    'url'           => route('product-detail', $product->slug),
                    'image'         => $image ? $image->thumb_url : null,
                    'category'      => $root ? $root->name : null,
                    'box_id'        => $boxInfo ? $boxInfo['box']->id : null,
                    'box_name'      => $boxInfo ? $boxInfo['box']->name : null,
                    'box_price'     => $boxPrice,
                    'box_image'     => $boxImage ? $boxImage->url : null,
                    'product_price' => $productPrice,
                    'price'         => $price,               // قیمت هر عدد = محصول + باکس
                    'old_price'     => $oldPrice,
                    'qty'           => $qty,
                    'max'           => $limit,
                    'stock'         => $stock,
                    'line_total'    => $price * $qty,
                ];

                $subtotal += $price * $qty;
                $count += $qty;
            }

            // سقف هر ردیف = سقف محصول منهای تعداد ردیف‌های دیگرِ همان محصول
            foreach ($lines as $index => $line) {
                $lines[$index]['max'] = max($line['qty'], $line['max'] - (($used[$line['product_id']] ?? 0) - $line['qty']));
            }
        }

        return [
            'lines'    => $lines,
            'notices'  => array_values(array_unique($notices)),
            'subtotal' => $subtotal,
            'count'    => $count,
        ];
    }
}
