<?php

namespace App\Models;

use App\Support\ImageThumbnail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'image_path', 'order', 'is_primary'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * لینک عکس اصلی (بدون تغییر اندازه): برای og:image، داده‌ی ساختاریافته‌ی گوگل و پیش‌نمایش ادمین.
     * اگه image_path یه لینک کامل خارجی باشه (مثل placeholder)، همون رو برمی‌گردونه.
     */
    public function getUrlAttribute()
    {
        if ($this->isExternal()) {
            return $this->image_path;
        }

        return asset($this->image_path);
    }

    /** ۱:۱ ؛ کارت‌ها، بندانگشتی، جستجو، سبد خرید و لیست ادمین */
    public function getThumbUrlAttribute()
    {
        return $this->variantUrl('thumb');
    }

    /** ۵:۶ کوچک؛ کارت «آثار مشابه» */
    public function getPortraitUrlAttribute()
    {
        return $this->variantUrl('portrait');
    }

    /** ۵:۶ ؛ عکس اصلی گالری، اثر منتخب، داستان و هیرو */
    public function getMediumUrlAttribute()
    {
        return $this->variantUrl('medium');
    }

    /** ۵:۶ بزرگ؛ زوم موس و لایت‌باکس موبایل */
    public function getZoomUrlAttribute()
    {
        return $this->variantUrl('zoom');
    }

    /** نسبت واقعی عکس (بدون حاشیه)؛ عکس اصلی گالری صفحه‌ی جزئیات */
    public function getDetailUrlAttribute()
    {
        return $this->variantUrl('detail');
    }

    /** نسبت واقعی عکس، بزرگ‌تر؛ زوم و لایت‌باکس صفحه‌ی جزئیات */
    public function getDetailZoomUrlAttribute()
    {
        return $this->variantUrl('detailzoom');
    }

    /**
     * نسبت عرض÷ارتفاع واقعی عکس برای کادر گالری (محدود به ۰٫۷ تا ۱٫۴ تا کادر خیلی کشیده نشود).
     * اگر نسخه‌ی detail هنوز ساخته نشده باشد، نسبت ۵ به ۶ برمی‌گردد.
     */
    public function getDetailRatioAttribute(): float
    {
        if (! $this->isExternal()) {
            $path = public_path(ImageThumbnail::pathFor($this->image_path, 'detail'));
            $info = is_file($path) ? @getimagesize($path) : false;

            if ($info && $info[0] > 0 && $info[1] > 0) {
                return round(min(1.4, max(0.7, $info[0] / $info[1])), 4);
            }
        }

        return round(5 / 6, 4);
    }

    /**
     * آدرس یک نسخه؛ اگه هنوز ساخته نشده باشه (یا GD فعال نباشه)، از بزرگ‌تر به کوچک‌تر
     * نزدیک‌ترین نسخه‌ی موجود و در نهایت خود عکس اصلی برمی‌گرده، پس هیچ‌وقت عکس شکسته نمی‌شه.
     */
    private function variantUrl(string $variant): string
    {
        if ($this->isExternal()) {
            return $this->image_path;
        }

        $path = ImageThumbnail::pathFor($this->image_path, $variant);

        return file_exists(public_path($path)) ? asset($path) : $this->url;
    }

    private function isExternal(): bool
    {
        return str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://');
    }
}
