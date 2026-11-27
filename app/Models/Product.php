<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id', 'name', 'slug', 'description', 'price', 'sale_price', 'sale_ends_at',
        'cost_price', 'quantity', 'sku', 'in_stock', 'status',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function attributes()
    {
        return $this->hasMany(ProductAttribute::class)->orderBy('sort_order');
    }

    /* -----------------------------------------------------------------
     |  تخفیف
     | -----------------------------------------------------------------
     | قیمت اصلی: ستون price. قیمت تخفیف‌خورده: sale_price (باید کمتر از price باشد).
     | پایان تخفیف (sale_ends_at) به وقت UTC در دیتابیس ذخیره می‌شود و عمداً cast نشده،
     | تا تنظیم منطقه‌ی زمانی برنامه روی آن اثر نگذارد و مقایسه‌ها همیشه دقیق باشند.
     | قیمت نهایی فقط از اینجا (سمت سرور) حساب می‌شود؛ سبد و سفارش هم از همین استفاده می‌کنند.
     */

    /** فقط محصولاتی که همین الان تخفیف فعال دارند */
    public function scopeOnSale(Builder $query): Builder
    {
        $now = Carbon::now('UTC')->format('Y-m-d H:i:s');

        return $query->where('sale_price', '>', 0)
            ->whereColumn('sale_price', '<', 'price')
            ->where(function ($group) use ($now) {
                $group->whereNull('sale_ends_at')->orWhere('sale_ends_at', '>', $now);
            });
    }

    /** پایان تخفیف به‌صورت Carbon (UTC)؛ بدون پایان: null */
    public function getSaleEndsAtUtcAttribute(): ?Carbon
    {
        $value = $this->attributes['sale_ends_at'] ?? null;

        return $value ? Carbon::parse($value, 'UTC') : null;
    }

    /** پایان تخفیف به تاریخ شمسی و وقت ایران، برای نمایش */
    public function getSaleEndsAtFaAttribute(): ?string
    {
        $end = $this->sale_ends_at_utc;

        return $end ? Jalalian::fromCarbon($end->copy()->setTimezone('Asia/Tehran'))->format('Y/m/d H:i') : null;
    }

    public function getIsOnSaleAttribute(): bool
    {
        $price = (int) round((float) ($this->attributes['price'] ?? 0));
        $sale = (int) ($this->attributes['sale_price'] ?? 0);

        if ($sale <= 0 || $sale >= $price) {
            return false;
        }

        $end = $this->sale_ends_at_utc;

        return $end === null || $end->isFuture();
    }

    /** قیمتی که مشتری واقعاً می‌پردازد (تومان) */
    public function getFinalPriceAttribute(): int
    {
        return $this->is_on_sale
            ? (int) ($this->attributes['sale_price'] ?? 0)
            : (int) round((float) ($this->attributes['price'] ?? 0));
    }

    /** درصد تخفیف (۱ تا ۹۹)؛ بدون تخفیف: ۰ */
    public function getDiscountPercentAttribute(): int
    {
        if (! $this->is_on_sale) {
            return 0;
        }

        $price = (float) $this->attributes['price'];

        return max(1, min(99, (int) round((1 - ((int) $this->attributes['sale_price']) / $price) * 100)));
    }

    /**
     * عبارت SQL «قیمت نهایی» برای فیلتر و مرتب‌سازی قیمت در فروشگاه (بدون ورودی کاربر، پس امن است).
     */
    public static function finalPriceSql(): string
    {
        $now = Carbon::now('UTC')->format('Y-m-d H:i:s');

        return "(CASE WHEN sale_price > 0 AND sale_price < price AND (sale_ends_at IS NULL OR sale_ends_at > '{$now}') THEN sale_price ELSE price END)";
    }
}
