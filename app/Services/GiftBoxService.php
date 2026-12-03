<?php

namespace App\Services;

use App\Models\GiftBox;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * تنها منبع حقیقت برای «کدام باکس برای کدام محصول معتبر است و قیمتش چند است».
 *
 * یک باکس برای یک محصول فقط وقتی معتبر است که هر چهار شرط برقرار باشد:
 *   ۱) محصول: «محصول فروشگاه» باشد (نه محصول هدیه) و gift_boxes_enabled روشن باشد
 *   ۲) باکس: is_active روشن باشد
 *   ۳) باکس به همین محصول وصل شده باشد (جدول gift_box_product)
 *   ۴) قیمت = قیمت اختصاصی همین محصول (price_override) یا در غیر این صورت قیمت پایه‌ی باکس
 * قیمت باکس هرگز از مرورگر نمی‌آید؛ فقط شناسه‌ی باکس از مرورگر می‌آید و همه‌چیز از دیتابیس خوانده می‌شود.
 */
class GiftBoxService
{
    /** @return Collection<int, GiftBox> باکس‌های معتبر یک محصول؛ هر کدام attribute به نام unit_price دارند */
    public function optionsFor(Product $product): Collection
    {
        if (! $this->boxesAllowed($product)) {
            return collect();
        }

        return $product->giftBoxes()
            ->where('gift_boxes.is_active', true)
            ->with('images')
            ->orderBy('gift_boxes.sort_order')
            ->orderBy('gift_boxes.id')
            ->get()
            ->each(function (GiftBox $box) {
                $box->setAttribute('unit_price', $this->unitPrice($box, $box->pivot->price_override ?? null));
            })
            ->values();
    }

    /** ساختار آماده‌ی JSON برای صفحه‌ی محصول (بدون هیچ داده‌ی داخلی مثل cost_price) */
    public function optionsPayload(Product $product): array
    {
        return $this->optionsFor($product)->map(fn (GiftBox $box) => [
            'id'          => $box->id,
            'name'        => $box->name,
            'description' => $box->description,
            'price'       => (int) $box->unit_price,
            'thumb'       => $box->images->first() ? $box->images->first()->thumb_url : null,
            'images'      => $box->images->map(fn ($image) => $image->url)->values()->all(),
        ])->values()->all();
    }

    /**
     * اعتبارسنجی یک باکس برای یک محصول. اگر معتبر نبود null.
     *
     * @return array{box: GiftBox, price: int}|null
     */
    public function find(Product $product, ?int $boxId): ?array
    {
        if (! $boxId || ! $this->boxesAllowed($product)) {
            return null;
        }

        $box = $product->giftBoxes()
            ->where('gift_boxes.id', $boxId)
            ->where('gift_boxes.is_active', true)
            ->first();

        if (! $box) {
            return null;
        }

        return ['box' => $box, 'price' => $this->unitPrice($box, $box->pivot->price_override ?? null)];
    }

    /**
     * اعتبارسنجی دسته‌ای برای خلاصه‌ی سبد (بدون N+1).
     *
     * @param  array<int, array{0:int,1:int}>  $pairs  هر عضو: [productId, boxId]
     * @param  Collection<int, Product>  $products  محصولات با کلید id (برای خواندن gift_boxes_enabled)
     * @return array<string, array{box: GiftBox, price: int}>  کلید: "productId:boxId"
     */
    public function findMany(array $pairs, Collection $products): array
    {
        if (! $pairs) {
            return [];
        }

        $boxIds = array_values(array_unique(array_map(fn ($pair) => (int) $pair[1], $pairs)));
        $productIds = array_values(array_unique(array_map(fn ($pair) => (int) $pair[0], $pairs)));

        $boxes = GiftBox::active()->with('images')->whereIn('id', $boxIds)->get()->keyBy('id');

        $overrides = DB::table('gift_box_product')
            ->whereIn('gift_box_id', $boxIds)
            ->whereIn('product_id', $productIds)
            ->get()
            ->keyBy(fn ($row) => $row->product_id . ':' . $row->gift_box_id);

        $found = [];

        foreach ($pairs as [$productId, $boxId]) {
            $key = $productId . ':' . $boxId;
            $product = $products->get($productId);

            if (! $product || ! $this->boxesAllowed($product) || ! isset($boxes[$boxId]) || ! isset($overrides[$key])) {
                continue;
            }

            $found[$key] = [
                'box'   => $boxes[$boxId],
                'price' => $this->unitPrice($boxes[$boxId], $overrides[$key]->price_override),
            ];
        }

        return $found;
    }

    /**
     * باکس فقط برای «محصول فروشگاه» انتخاب می‌شود. محصول هدیه از اول همراه باکس خودش فروخته می‌شود
     * و انتخاب یا خرید باکس جداگانه برایش وجود ندارد (سمت سرور هم رد می‌شود، نه فقط پنهان‌شدن در صفحه).
     */
    public function boxesAllowed(Product $product): bool
    {
        return (bool) $product->gift_boxes_enabled && ! $product->is_gift;
    }

    public function unitPrice(GiftBox $box, $override): int
    {
        return max(0, (int) ($override !== null && $override !== '' ? $override : $box->price));
    }
}
