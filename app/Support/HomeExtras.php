<?php
 
namespace App\Support;
 
use App\Models\Product;
use App\Models\StoreSetting;
 
/**
 * دو موردِ قابل‌تنظیم از پنل ادمین برای صفحه‌ی اصلی:
 *  - نوار اعلان (متن + لینک اختیاری)
 *  - اثر منتخب (یک محصول فعال که ادمین انتخاب می‌کنه)
 *
 * مقدارها توی جدول store_settings (گروه details) ذخیره می‌شن:
 *   home_announcement_text / home_announcement_link / home_featured_product_id
 */
class HomeExtras
{
    protected static function setting(string $key): ?string
    {
        $value = StoreSetting::where('key', $key)->value('value');
 
        if ($value === null) {
            return null;
        }
 
        $value = trim((string) $value);
 
        return $value === '' ? null : $value;
    }
 
    /**
     * نوار اعلان؛ اگه متن خالی باشه (یعنی ادمین نوار رو خاموش کرده) null
     * خروجی: ['text' => ..., 'url' => لینک یا null]
     */
    public static function announcement(): ?array
    {
        $text = self::setting('home_announcement_text');
 
        if ($text === null) {
            return null;
        }
 
        $url = self::setting('home_announcement_link');
 
        // فقط مسیر داخلی (/shop) یا آدرس http(s)؛ هر چیز دیگه (مثل javascript:) رد می‌شه
        if ($url !== null && ! preg_match('#^(/|https?://)#i', $url)) {
            $url = null;
        }
 
        return ['text' => $text, 'url' => $url];
    }
 
    /**
     * اثر منتخب؛ اگه چیزی انتخاب نشده یا محصول دیگه فعال نیست null
     * (همراه با عکس‌ها و زنجیره‌ی دسته‌بندی، بدون query اضافه)
     */
    public static function featuredProduct(): ?Product
    {
        $id = self::setting('home_featured_product_id');
 
        if ($id === null || ! ctype_digit($id)) {
            return null;
        }
 
        return Product::with([
                'images' => function ($q) {
                    $q->orderBy('order');
                },
                'category.parent.parent.parent',
            ])
            ->where('status', 'active')
            ->find((int) $id);
    }
}
 