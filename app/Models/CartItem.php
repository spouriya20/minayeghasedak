<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    protected $fillable = ['cart_id', 'product_id', 'quantity', 'gift_box_id', 'box_key'];

    protected static function booted(): void
    {
        // box_key همیشه از gift_box_id ساخته می‌شود تا ایندکس یکتا (سبد + محصول + باکس) درست کار کند
        static::saving(function (CartItem $item) {
            $item->box_key = (int) ($item->gift_box_id ?: 0);
        });
    }

    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
