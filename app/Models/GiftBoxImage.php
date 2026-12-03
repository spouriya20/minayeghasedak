<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiftBoxImage extends Model
{
    protected $fillable = ['gift_box_id', 'path', 'thumb_path', 'sort_order'];

    public function box()
    {
        return $this->belongsTo(GiftBox::class, 'gift_box_id');
    }

    public function getUrlAttribute(): string
    {
        return asset($this->path);
    }

    /** نسخه‌ی کوچک؛ اگر نبود (عکس قدیمی) همان عکس اصلی */
    public function getThumbUrlAttribute(): string
    {
        return asset($this->thumb_path ?: $this->path);
    }
}
