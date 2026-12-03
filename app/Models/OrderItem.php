<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = ['order_id', 'product_id', 'quantity', 'price', 'original_price', 'cost_price', 'product_name', 'product_sku',
        'gift_box_id', 'gift_box_name', 'gift_box_price', 'gift_box_cost'];

    /** قیمت یک عدد محصول + باکس هدیه‌اش (آنچه مشتری برای یک واحد می‌پردازد) */
    public function getUnitTotalAttribute(): int
    {
        return (int) $this->price + (int) $this->gift_box_price;
    }

    /** جمع این ردیف (محصول + باکس) × تعداد */
    public function getLineTotalAttribute(): int
    {
        return $this->unit_total * (int) $this->quantity;
    }

    public function getHasGiftBoxAttribute(): bool
    {
        return (string) $this->gift_box_name !== '';
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
