<?php
 
namespace App\Support;
 
use App\Models\Category;
use App\Models\StoreSetting;
 
/**
 * متن‌های صفحه‌ی «درباره ما».
 *
 * همه‌ی متن‌ها از پنل ادمین (تنظیمات ← صفحه‌ی درباره ما) ویرایش می‌شن. هر فیلدی که خالی باشه،
 * متن پیش‌فرضِ همین کلاس استفاده می‌شه؛ پس صفحه هیچ‌وقت خالی نمی‌مونه (همون الگوی StoryContent).
 *
 * کلیدها توی جدول store_settings با group = about ذخیره می‌شن:
 *   about_{فیلد}                          فیلدهای متنی (لیست TEXT_FIELDS)
 *   about_values                          ردیف‌های «ویژگی‌ها» (JSON: [{title, text}, ...])
 *   about_craft_{enamel|turquoise}_category_id   دسته‌ی مقصد لینک هر هنر
 *   about_intro_image                     عکس اختیاری به‌جای نقش تزئینی
 *   about_show_{values|crafts|story|cta}  روشن/خاموش بودن هر بخش ('0' = مخفی)
 */
class AboutContent
{
    public const GROUP = 'about';
 
    public const MAX_VALUES = 8;
 
    public const CRAFT_FAMILIES = ['enamel', 'turquoise'];
 
    public const TOGGLES = ['show_values', 'show_crafts', 'show_story', 'show_cta'];
 
    public const TEXT_FIELDS = [
        'meta_description',
        'hero_eyebrow', 'hero_title', 'hero_title_accent', 'hero_subtitle',
        'intro_title', 'intro_text', 'art_seal', 'art_caption',
        'crafts_eyebrow', 'crafts_title',
        'craft_enamel_title', 'craft_enamel_text',
        'craft_turquoise_title', 'craft_turquoise_text',
        'story_eyebrow', 'story_title',
        'cta_title', 'cta_text', 'cta_primary_text', 'cta_secondary_text',
    ];
 
    /** تا وقتی ادمین دسته‌ای انتخاب نکرده، لینک هر هنر به دسته‌ای با این slug می‌ره */
    protected const DEFAULT_CRAFT_SLUGS = [
        'enamel'    => 'میناکاری',
        'turquoise' => 'فیروزهکوبی',
    ];
 
    public static function defaults(): array
    {
        return [
            'meta_description'  => 'آشنایی با مینای قاصدک؛ فروشگاه آثار دست‌ساز میناکاری و فیروزه‌کوبی، با شناسنامه‌ی اصالت و بسته‌بندی مناسب هدیه.',
 
            'hero_eyebrow'      => 'آشنایی با ما',
            'hero_title'        => 'درباره‌ی',
            'hero_title_accent' => 'مینای قاصدک',
            'hero_subtitle'     => 'فروشگاه آثار دست‌ساز میناکاری و فیروزه‌کوبی',
 
            'intro_title'       => 'هنری که با دست و صبر ساخته می‌شود',
            // هر خط = یک پاراگراف
            'intro_text'        => implode("\n", [
                'مینای قاصدک جایی است برای دیدن و داشتن آثار دست‌ساز میناکاری و فیروزه‌کوبی؛ دو هنری که سال‌هاست روی مس، رنگ و نور را کنار هم می‌نشانند.',
                'هر اثر در این فروشگاه با دست ساخته می‌شود. نقش با قلم روی بدنه می‌نشیند، رنگ‌ها در کوره پخته می‌شوند و دانه‌های فیروزه یکی‌یکی جای خود را پیدا می‌کنند. به همین دلیل هیچ دو قطعه‌ای دقیقاً مثل هم نیست.',
                'می‌خواهیم خریدِ یک اثر هنری هم‌اندازه‌ی خودِ اثر دلپذیر باشد: با توضیح روشن، شناسنامه‌ی اصالت، بسته‌بندی مناسب هدیه و پاسخ‌گویی در هر مرحله.',
            ]),
            'art_seal'          => 'ق',
            'art_caption'       => 'هنر دست ایران',
 
            'values' => [
                ['title' => 'ساخت دست', 'text' => 'هر اثر را هنرمند با دست می‌سازد؛ تفاوت‌های ظریف میان قطعه‌ها نشانه‌ی همین دست‌ساز بودن است.'],
                ['title' => 'شناسنامه‌ی اصالت', 'text' => 'هر اثر با کد و شناسنامه‌ی اصالت مینای قاصدک عرضه می‌شود.'],
                ['title' => 'بسته‌بندی مناسب هدیه', 'text' => 'اثر را طوری بسته‌بندی می‌کنیم که برای هدیه دادن آماده باشد.'],
                ['title' => 'همراهی پیش از خرید', 'text' => 'درباره‌ی انتخاب و نگهداری هر اثر هر سؤالی دارید، از پشتیبانی بپرسید.'],
            ],
 
            'crafts_eyebrow'        => 'دو هنر، یک خانه',
            'crafts_title'          => 'آثاری که می‌توانید اینجا بیابید',
            'craft_enamel_title'    => 'میناکاری',
            'craft_enamel_text'     => 'میناکاری، هنرِ نقش‌پردازی با رنگ‌های شیشه‌ای روی بدنه‌ی مسی است. هنرمند طرح را با دقت و صبر اجرا می‌کند و اثر در کوره پخته می‌شود تا رنگ‌ها ماندگار و درخشان بمانند.',
            'craft_turquoise_title' => 'فیروزه‌کوبی',
            'craft_turquoise_text'  => 'در فیروزه‌کوبی، دانه‌های ریز فیروزه یکی‌یکی روی بدنه‌ی مسی نشانده می‌شوند و کم‌کم نقش را می‌سازند. حاصلش اثری پرجزئیات است که از نزدیک هم تماشایی است.',
 
            'story_eyebrow'     => 'از کجا شروع شد',
            'story_title'       => 'قصه‌ی مینای قاصدک',
 
            'cta_title'          => 'آثار را از نزدیک ببینید',
            'cta_text'           => 'مجموعه‌ی میناکاری و فیروزه‌کوبی را مرور کنید؛ اگر سؤالی بود، کنارتان هستیم.',
            'cta_primary_text'   => 'مشاهده‌ی فروشگاه',
            'cta_secondary_text' => 'تماس با ما',
        ];
    }
 
    /**
     * مقدارهای خام ذخیره‌شده (key => value)؛ فقط یک query و توی همان درخواست کش می‌شه
     */
    public static function storedValues(): array
    {
        static $cache = null;
 
        if ($cache === null) {
            $cache = StoreSetting::where('group', self::GROUP)->pluck('value', 'key')->all();
        }
 
        return $cache;
    }
 
    /**
     * محتوای نهایی صفحه: مقدار ذخیره‌شده، یا پیش‌فرض اگر خالی بود
     */
    public static function get(): array
    {
        static $resolved = null;
 
        if ($resolved !== null) {
            return $resolved;
        }
 
        $defaults = self::defaults();
        $stored = self::storedValues();
 
        $about = [];
 
        foreach (self::TEXT_FIELDS as $field) {
            $value = trim((string) ($stored['about_' . $field] ?? ''));
            $about[$field] = $value !== '' ? $value : $defaults[$field];
        }
 
        $about['intro_paragraphs'] = self::lines($about['intro_text']);
        $about['intro_image'] = self::existingImage($stored['about_intro_image'] ?? null);
 
        foreach (self::TOGGLES as $toggle) {
            // فقط '0' یعنی خاموش؛ تا وقتی ادمین چیزی ذخیره نکرده، همه‌ی بخش‌ها روشن‌اند
            $about[$toggle] = (string) ($stored['about_' . $toggle] ?? '1') !== '0';
        }
 
        $about['values'] = self::values($stored, $defaults['values']);
 
        $about['crafts'] = [];
        foreach (self::CRAFT_FAMILIES as $family) {
            $category = self::craftCategory($family);
 
            $about['crafts'][] = [
                'key'   => $family,
                'title' => $about['craft_' . $family . '_title'],
                'text'  => $about['craft_' . $family . '_text'],
                // دسته حذف شده باشد یا وجود نداشته باشد، لینک به‌جای ۴۰۴ به فروشگاه می‌رود
                'url'   => $category ? route('category.show', $category->slug) : route('shop'),
            ];
        }
 
        $resolved = $about;
 
        return $about;
    }
 
    /**
     * دسته‌ی مقصد لینک یک هنر: انتخاب ادمین، وگرنه دسته‌ی پیش‌فرض (از روی slug)
     */
    public static function craftCategory(string $family): ?Category
    {
        $id = (int) (self::storedValues()['about_craft_' . $family . '_category_id'] ?? 0);
 
        if ($id > 0) {
            return Category::find($id);
        }
 
        return Category::where('slug', self::DEFAULT_CRAFT_SLUGS[$family])->first();
    }
 
    protected static function values(array $stored, array $fallback): array
    {
        $raw = trim((string) ($stored['about_values'] ?? ''));
        $rows = $raw !== '' ? json_decode($raw, true) : null;
        $clean = [];
 
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
 
                $title = trim((string) ($row['title'] ?? ''));
                $text = trim((string) ($row['text'] ?? ''));
 
                if ($title === '' && $text === '') {
                    continue;
                }
 
                $clean[] = ['title' => $title, 'text' => $text];
 
                if (count($clean) >= self::MAX_VALUES) {
                    break;
                }
            }
        }
 
        // اگر همه‌ی ردیف‌ها پاک شده باشند، ردیف‌های پیش‌فرض برمی‌گردند
        // (برای مخفی کردن بخش، از کلید روشن/خاموش استفاده می‌شود)
        return $clean ?: $fallback;
    }
 
    /**
     * هر خط یک مورد؛ خط‌های خالی نادیده گرفته می‌شوند
     */
    protected static function lines(string $text): array
    {
        $lines = array_map('trim', preg_split('/\R/u', $text));
 
        return array_values(array_filter($lines, function ($line) {
            return $line !== '';
        }));
    }
 
    /**
     * مسیر عکس فقط وقتی برمی‌گردد که فایلش واقعاً روی دیسک باشد
     */
    protected static function existingImage($path): ?string
    {
        $path = trim((string) $path);
 
        if ($path === '' || ! is_file(public_path($path))) {
            return null;
        }
 
        return $path;
    }
}
 