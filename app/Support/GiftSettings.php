<?php

namespace App\Support;

use App\Models\StoreSetting;

/**
 * متن‌ها و تنظیمات «صفحه‌ی هدیه» و «انتخابگر باکس هدیه» (صفحه‌ی محصول).
 *
 * همه‌ی مقدارها از پنل ادمین (تنظیمات ← صفحه‌ی هدیه) ویرایش می‌شوند و در جدول store_settings
 * (group = gift) ذخیره می‌شوند. هر فیلدی که خالی باشد، مقدار پیش‌فرض همین کلاس استفاده می‌شود،
 * پس سایت هیچ‌وقت متن خالی نشان نمی‌دهد.
 */
class GiftSettings
{
    public const GROUP = 'gift';

    public static function defaults(): array
    {
        return [
            'page_enabled'     => '1',
            'nav_label'        => 'هدیه',
            'eyebrow'          => 'هدیه‌ای ماندگار، از دل هنر ایران',
            'title'            => 'هدیه‌های مینای قاصدک',
            'subtitle'         => 'اثرهایی دست‌ساز که با بسته‌بندی زیبا، آماده‌ی هدیه‌دادن‌اند',
            'intro'            => '',
            'meta_title'       => 'هدیه‌های میناکاری و فیروزه‌کوبی | مینای قاصدک',
            'meta_description' => 'مجموعه‌ی هدیه‌های دست‌ساز میناکاری و فیروزه‌کوبی با بسته‌بندی زیبا؛ مناسب سالگرد، تولد، عروسی و هدیه‌ی رسمی. ارسال به سراسر ایران.',
            'empty_text'       => 'هنوز اثری برای این بخش اضافه نشده است. به‌زودی هدیه‌های تازه می‌رسند.',
            'card_badge'       => 'مناسب هدیه',
            'included_title'   => 'همراه با باکس هدیه',
            'included_note'    => 'این اثر از اول در باکس مخصوص هدیه بسته‌بندی می‌شود و آماده‌ی هدیه‌دادن است.',
            'picker_title'     => 'بسته‌بندی هدیه',
            'picker_help'      => 'اگر این اثر هدیه است، یکی از باکس‌های زیر را انتخاب کنید. قیمت باکس به قیمت اثر اضافه می‌شود.',
            'no_box_label'     => 'بدون باکس هدیه',
            'no_box_note'      => 'بسته‌بندی استاندارد و محافظ',
            'box_note'         => '',
        ];
    }

    /** برچسب‌ها برای فرم ادمین: کلید => [برچسب، نوع، حداکثر طول] */
    public static function fields(): array
    {
        return [
            'nav_label'        => ['عنوان لینک در منوی سایت', 'text', 30],
            'eyebrow'          => ['جمله‌ی کوچک بالای عنوان', 'text', 120],
            'title'            => ['عنوان اصلی صفحه', 'text', 120],
            'subtitle'         => ['زیرعنوان', 'text', 200],
            'intro'            => ['متن معرفی زیر عنوان (برای سئو؛ اختیاری)', 'textarea', 1500],
            'meta_title'       => ['عنوان صفحه در گوگل (Title)', 'text', 70],
            'meta_description' => ['توضیح صفحه در گوگل (Description)', 'textarea', 170],
            'empty_text'       => ['متن وقتی هنوز محصولی نیست', 'text', 200],
            'card_badge'       => ['برچسب روی کارت محصولات این صفحه', 'text', 24],
            'included_title'   => ['عنوان بخش «همراه با باکس» در صفحه‌ی محصول هدیه', 'text', 60],
            'included_note'    => ['توضیح بخش «همراه با باکس» در صفحه‌ی محصول هدیه', 'textarea', 220],
            'picker_title'     => ['عنوان بخش انتخاب باکس (محصولات فروشگاه)', 'text', 60],
            'picker_help'      => ['توضیح زیر عنوان بخش باکس', 'textarea', 220],
            'no_box_label'     => ['عنوان گزینه‌ی «بدون باکس»', 'text', 40],
            'no_box_note'      => ['توضیح گزینه‌ی «بدون باکس»', 'text', 80],
            'box_note'         => ['یادداشت زیر باکس‌ها، مثلاً «کارت تبریک رایگان» (اختیاری)', 'text', 160],
        ];
    }

    protected static function stored(): array
    {
        // یک بار در هر درخواست از دیتابیس خوانده می‌شود (لایه‌ی منو، صفحه و فوتر هر کدام چند بار می‌پرسند)؛
        // کش به «درخواست» وصل است نه به پروسه، پس بعد از ذخیره‌ی ادمین همان لحظه اعمال می‌شود.
        $bag = request()->attributes;

        if (! $bag->has('gift_settings')) {
            $bag->set('gift_settings', StoreSetting::where('group', self::GROUP)->pluck('value', 'key')->all());
        }

        return $bag->get('gift_settings');
    }

    /** همه‌ی مقدارها (پیش‌فرض + ذخیره‌شده‌ی ادمین) */
    public static function all(): array
    {
        $values = self::defaults();
        $stored = self::stored();

        foreach ($values as $key => $default) {
            if ($key === 'page_enabled') {
                if (array_key_exists('gift_page_enabled', $stored)) {
                    $values[$key] = (string) $stored['gift_page_enabled'] === '1' ? '1' : '0';
                }
                continue;
            }

            $value = trim((string) ($stored['gift_' . $key] ?? ''));

            // متن‌های اختیاری (intro و box_note) پیش‌فرضشان خالی است؛ بقیه اگر خالی بود پیش‌فرض می‌آید
            if ($value !== '') {
                $values[$key] = $value;
            }
        }

        return $values;
    }

    public static function get(string $key): string
    {
        return (string) (self::all()[$key] ?? '');
    }

    public static function pageEnabled(): bool
    {
        return self::get('page_enabled') === '1';
    }
}
