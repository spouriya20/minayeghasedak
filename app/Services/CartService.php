<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Support\ShopSettings;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * سبد خرید سمت سرور.
 *
 * اصل امنیتی: در سبد فقط «شناسه‌ی محصول + تعداد» ذخیره می‌شود. قیمت، موجودی و فعال‌بودن محصول
 * هر بار از دیتابیس خوانده می‌شود؛ پس مشتری هیچ راهی برای دست‌بردن در قیمت ندارد.
 * قیمت هر محصول «قیمت نهایی» است (Product::final_price)؛ یعنی اگر تخفیف فعال باشد قیمت تخفیف‌خورده.
 */
class CartService
{
    private const SESSION_KEY = 'mq_cart_token';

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
                $existing = $cart->items()->where('product_id', $guestItem->product_id)->first();

                if ($existing) {
                    $existing->update([
                        'quantity' => min($this->maxPerItem(), (int) $existing->quantity + (int) $guestItem->quantity),
                    ]);
                } else {
                    $cart->items()->create([
                        'product_id' => $guestItem->product_id,
                        'quantity'   => min($this->maxPerItem(), (int) $guestItem->quantity),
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

    public function add(Product $product, int $qty): array
    {
        $qty = max(1, $qty);
        $stock = $this->stockFor($product);

        if ($stock < 1) {
            return ['ok' => false, 'message' => 'این اثر در حال حاضر ناموجود است.'];
        }

        $limit = min($stock, $this->maxPerItem());
        $cart = $this->current(true);
        $item = $cart->items()->where('product_id', $product->id)->first();
        $inCart = $item ? (int) $item->quantity : 0;

        if ($inCart + $qty > $limit) {
            if ($inCart >= $limit) {
                $message = $limit === 1
                    ? 'از این اثر فقط ۱ عدد موجود است و در سبد خرید شماست.'
                    : "حداکثر تعداد قابل سفارش از این اثر {$limit} عدد است و در سبد شماست.";
            } else {
                $message = "حداکثر تعداد قابل سفارش از این اثر {$limit} عدد است.";
            }

            return ['ok' => false, 'message' => $message];
        }

        if ($item) {
            $item->update(['quantity' => $inCart + $qty]);
        } else {
            $cart->items()->create(['product_id' => $product->id, 'quantity' => $qty]);
        }

        $cart->touch();

        return ['ok' => true, 'message' => 'به سبد خرید اضافه شد.'];
    }

    public function setQuantity(Product $product, int $qty): array
    {
        $cart = $this->current();
        $item = $cart ? $cart->items()->where('product_id', $product->id)->first() : null;

        if (! $item) {
            return ['ok' => false, 'message' => 'این اثر در سبد خرید شما نیست.'];
        }

        if ($qty <= 0) {
            $item->delete();
            $cart->touch();

            return ['ok' => true, 'message' => 'از سبد خرید حذف شد.'];
        }

        $limit = min($this->stockFor($product), $this->maxPerItem());

        if ($limit < 1) {
            $item->delete();

            return ['ok' => false, 'message' => 'این اثر ناموجود شد و از سبد حذف شد.'];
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

    public function remove(Product $product): array
    {
        $cart = $this->current();

        if ($cart) {
            $cart->items()->where('product_id', $product->id)->delete();
            $cart->touch();
        }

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
                $qty = (int) $item->quantity;

                if ($qty > $limit) {
                    $qty = $limit;
                    $item->update(['quantity' => $qty]);
                    $notices[] = "تعداد «{$product->name}» با موجودی فعلی ({$limit} عدد) هماهنگ شد.";
                }

                $root = $product->category;
                while ($root && $root->parent) {
                    $root = $root->parent;
                }

                $image = $product->images->first();

                // قیمت نهایی: اگر تخفیف فعال باشد قیمت تخفیف‌خورده؛ همیشه از دیتابیس و سمت سرور
                $price = (int) $product->final_price;
                $oldPrice = $product->is_on_sale ? (int) round((float) $product->price) : null;

                $lines[] = [
                    'id'         => $product->id,
                    'name'       => $product->name,
                    'url'        => route('product-detail', $product->slug),
                    'image'      => $image ? $image->thumb_url : null,
                    'category'   => $root ? $root->name : null,
                    'price'      => $price,
                    'old_price'  => $oldPrice,
                    'qty'        => $qty,
                    'max'        => $limit,
                    'stock'      => $stock,
                    'line_total' => $price * $qty,
                ];

                $subtotal += $price * $qty;
                $count += $qty;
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
