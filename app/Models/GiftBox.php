<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * باکس هدیه. هرگز جداگانه فروخته نمی‌شود؛ فقط به‌عنوان گزینه‌ی یک محصول انتخاب می‌شود.
 * قیمت پایه همین‌جاست و هر محصول می‌تواند (در pivot) قیمت اختصاصی داشته باشد.
 */
class GiftBox extends Model
{
    protected $fillable = ['name', 'description', 'price', 'cost_price', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean'];

    public function images()
    {
        return $this->hasMany(GiftBoxImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'gift_box_product')->withPivot('price_override');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
