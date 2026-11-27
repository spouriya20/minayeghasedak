<?php
 
namespace App\Support;
 
use App\Models\StoreSetting;
 
/**
 * متن‌های «روایت اثر» که توی صفحه‌ی هر محصول (و کارت‌های هنر توی صفحه‌ی اصلی) نمایش داده می‌شن.
 *
 * این متن‌ها برای هر «هنر» (فیروزه‌کوبی / میناکاری) یکیه و از پنل ادمین
 * (تنظیمات ← اطلاعات فروشگاه ← «روایت اثر») ویرایش می‌شه. هر فیلدی که خالی باشه،
 * متن پیش‌فرضِ همین کلاس استفاده می‌شه؛ پس سایت هیچ‌وقت خالی نمی‌مونه.
 *
 * کلیدهای تنظیمات (group = details):
 *   story_{turquoise|enamel}_{highlight_title|highlight_text|story_title|story_text|short_text}
 *   story_care_tips   (هر خط = یک نکته‌ی نگهداری)
 */
class StoryContent
{
    public const FAMILIES = ['turquoise', 'enamel'];
 
    public const FIELDS = ['highlight_title', 'highlight_text', 'story_title', 'story_text', 'short_text'];
 
    public static function defaults(): array
    {
        return [
            'turquoise' => [
                'highlight_title' => 'سنگچینی و پرداخت دستی',
                'highlight_text'  => 'قطعه‌های فیروزه یکی‌یکی و با دست روی بدنه‌ی مسی نشانده می‌شوند؛ رگه و رنگ طبیعی هر سنگ فرق می‌کند، پس هر اثر امضای یکتای خودش را دارد.',
                'story_title'     => 'قصه‌ای از آتش، رنگ و دست هنرمند',
                'story_text'      => 'پس از فرم‌دهی و پرداخت بدنه‌ی مسی، قطعه‌های کوچک فیروزه با دقت در کنار هم نشانده می‌شوند. فاصله‌ها با لاک مخصوص پر و سطح اثر صیقل داده می‌شود تا درخشش طبیعی سنگ و گرمای مس کنار هم دیده شوند. نتیجه، قطعه‌ای کاربردی و در عین حال هنری است که می‌تواند سال‌ها بخشی از خانه‌ی شما باشد.',
                'short_text'      => 'قطعه‌های فیروزه یکی‌یکی و با دست روی بدنه‌ی مسی نشانده می‌شوند و سطح اثر صیقل داده می‌شود تا درخشش طبیعی سنگ دیده شود.',
            ],
            'enamel' => [
                'highlight_title' => 'نقش‌پردازی و پخت دستی',
                'highlight_text'  => 'طرح با دست و قلم روی بدنه‌ی مسی نقش می‌شود و اثر در کوره پخته می‌شود تا رنگ‌ها ماندگار و درخشان بمانند؛ هر نقش با دقت و دست هنرمند کار شده و همین، هر قطعه را اثری یگانه می‌کند.',
                'story_title'     => 'قصه‌ای از رنگ، آتش و دست هنرمند',
                'story_text'      => 'میناکاری، هنرِ نقش‌پردازی با رنگ‌های شیشه‌ای روی بدنه‌ی مسی است. هنرمند طرح را با دقت و صبر اجرا می‌کند و اثر در کوره پخته می‌شود تا رنگ‌ها ماندگار و درخشان شوند. هر نقش با دست کار می‌شود و به همین دلیل هیچ دو قطعه‌ای دقیقاً مثل هم نیست.',
                'short_text'      => 'طرح با دست و قلم روی بدنه‌ی مسی نقش می‌شود و اثر در کوره پخته می‌شود تا رنگ‌ها ماندگار و درخشان بمانند.',
            ],
        ];
    }
 
    public static function defaultCareTips(): array
    {
        return [
            'با پارچه‌ی نرم و خشک تمیز شود.',
            'از مواد شوینده و اجسام زبر استفاده نشود.',
            'برای حفظ درخشش، دور از رطوبت مداوم نگهداری شود.',
        ];
    }
 
    /**
     * همه‌ی تنظیمات «روایت» رو با یک query می‌خونه (و توی همون درخواست کش می‌کنه)
     */
    protected static function stored(): array
    {
        static $cache = null;
 
        if ($cache === null) {
            $cache = StoreSetting::where('key', 'like', 'story_%')->pluck('value', 'key')->all();
        }
 
        return $cache;
    }
 
    /**
     * متن‌های یک هنر؛ کلیدها: highlight_title, highlight_text, story_title, story_text, short_text
     */
    public static function forFamily(bool $isTurquoise): array
    {
        $family = $isTurquoise ? 'turquoise' : 'enamel';
        $content = self::defaults()[$family];
        $stored = self::stored();
 
        foreach (self::FIELDS as $field) {
            $value = trim((string) ($stored['story_' . $family . '_' . $field] ?? ''));
 
            if ($value !== '') {
                $content[$field] = $value;
            }
        }
 
        return $content;
    }
 
    /**
     * نکات نگهداری: هر خط = یک نکته (حداکثر ۸ تا)
     */
    public static function careTips(): array
    {
        $raw = (string) (self::stored()['story_care_tips'] ?? '');
 
        $tips = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw)), function ($line) {
            return $line !== '';
        }));
 
        return $tips ? array_slice($tips, 0, 8) : self::defaultCareTips();
    }
}
 