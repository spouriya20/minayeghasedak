<?php
 
namespace App\Support;
 
use App\Models\StoreSetting;
use Illuminate\Support\HtmlString;
 
/**
 * متن‌های صفحه‌ی «تماس با ما».
 *
 * همه‌ی متن‌ها از پنل ادمین (تنظیمات ← صفحه‌ی تماس با ما) ویرایش می‌شن. هر فیلدی که خالی باشه،
 * متن پیش‌فرضِ همین کلاس استفاده می‌شه (همون الگوی AboutContent و StoryContent).
 *
 * خودِ اطلاعات تماس (تلفن، ایمیل، آدرس، شبکه‌های اجتماعی) این‌جا نیست؛
 * اون‌ها از «تنظیمات ← اطلاعات فروشگاه» می‌آن تا فوتر و دکمه‌ی پشتیبانی هم‌زمان عوض بشن.
 *
 * کلیدها توی جدول store_settings با group = contact ذخیره می‌شن:
 *   contact_{فیلد}                         فیلدهای متنی (لیست TEXT_FIELDS)
 *   contact_faq                            پرسش‌های پرتکرار (JSON: [{question, answer}, ...])
 *   contact_show_{form|map|faq}            روشن/خاموش بودن هر بخش ('0' = مخفی)
 */
class ContactContent
{
    public const GROUP = 'contact';
 
    public const MAX_FAQ = 12;
 
    public const TOGGLES = ['show_form', 'show_map', 'show_faq'];
 
    public const TEXT_FIELDS = [
        'meta_description',
        'hero_eyebrow', 'hero_title', 'hero_title_accent', 'hero_subtitle',
        'info_title', 'info_text', 'map_label',
        'form_title', 'form_sub', 'form_submit_text', 'form_success_message',
        'faq_eyebrow', 'faq_title',
    ];
 
    public static function defaults(): array
    {
        return [
            'meta_description'     => 'راه‌های ارتباط با مینای قاصدک؛ فرم پیام، تلفن، ایمیل و آدرس، و پاسخ پرسش‌های پرتکرار درباره‌ی آثار دست‌ساز میناکاری و فیروزه‌کوبی.',
 
            'hero_eyebrow'         => 'با ما در ارتباط باشید',
            'hero_title'           => 'تماس با',
            'hero_title_accent'    => 'مینای قاصدک',
            'hero_subtitle'        => 'درباره‌ی آثار، سفارش یا همکاری، هر سؤالی دارید بپرسید',
 
            'info_title'           => 'راه‌های ارتباطی',
            'info_text'            => 'تیم مینای قاصدک پاسخ‌گوی سؤال‌های شما درباره‌ی آثار، سفارش و همکاری است.',
            'map_label'            => 'مشاهده‌ی آدرس روی نقشه',
 
            'form_title'           => 'برای ما پیام بگذارید',
            'form_sub'             => 'پیام شما برای تیم فروشگاه ثبت می‌شود. برای اینکه بتوانیم پاسخ بدهیم، شماره‌ی تماس یا ایمیلتان را هم بنویسید.',
            'form_submit_text'     => 'ارسال پیام',
            'form_success_message' => 'پیام شما ثبت شد. در اولین فرصت پاسخ می‌دهیم.',
 
            'faq_eyebrow'          => 'پرسش‌های پرتکرار',
            'faq_title'            => 'پیش از پرسیدن، شاید پاسخش اینجا باشد',
 
            'faq' => self::defaultFaq(),
        ];
    }
 
    /**
     * پرسش‌های پیش‌فرض. فقط چیزهایی که خود سایت قبلاً می‌گوید؛ برای مرجوعی و ارسال
     * عدد و مهلتی نوشته نشده و به «قوانین خرید» ارجاع داده می‌شه.
     * نکات نگهداری و زمان تحویل از تنظیمات ادمین خونده می‌شن؛ بعد از اولین ذخیره‌ی فرم،
     * متن همان لحظه ثابت می‌شه.
     */
    protected static function defaultFaq(): array
    {
        $careTips = array_map(function ($tip) {
            return '• ' . $tip;
        }, StoryContent::careTips());
 
        $deliveryText = trim((string) StoreSetting::where('key', 'estimated_delivery_text')->value('value'));
 
        $shipping = 'بسته‌بندی آثار مناسب هدیه دادن است.';
        if ($deliveryText !== '') {
            $shipping .= ' زمان تحویل: ' . $deliveryText . '.';
        }
        $shipping .= ' برای اطلاع از روش‌ها و هزینه‌ی ارسال، صفحه‌ی [قوانین خرید](/rule) را ببینید یا از ما بپرسید.';
 
        return [
            [
                'question' => 'آثار واقعاً دست‌ساز هستند؟',
                'answer'   => 'بله. هر اثر با دست ساخته می‌شود؛ نقش با قلم روی بدنه می‌نشیند، رنگ‌ها در کوره پخته می‌شوند و دانه‌های فیروزه یکی‌یکی جای خود را پیدا می‌کنند. به همین دلیل هیچ دو قطعه‌ای دقیقاً مثل هم نیست.',
            ],
            [
                'question' => 'شناسنامه‌ی اصالت چیست؟',
                'answer'   => 'هر اثر با کد و شناسنامه‌ی اصالت مینای قاصدک عرضه می‌شود. کد اثر را در صفحه‌ی خودِ همان اثر می‌بینید.',
            ],
            [
                'question' => 'از اثر چطور نگهداری کنم؟',
                'answer'   => implode("\n", $careTips),
            ],
            [
                'question' => 'چطور سفارش بدهم یا درباره‌ی یک اثر سؤال بپرسم؟',
                'answer'   => 'هر اثر صفحه‌ی خودش را دارد. اگر در آن صفحه دکمه‌ی «سفارش از طریق واتساپ» را می‌بینید، همان‌جا با یک پیام آماده سفارش بدهید. برای هر سؤالی هم می‌توانید از دکمه‌ی «پشتیبانی» پایین صفحه یا همین فرم استفاده کنید.',
            ],
            [
                'question' => 'ارسال و بسته‌بندی چگونه است؟',
                'answer'   => $shipping,
            ],
            [
                'question' => 'شرایط مرجوعی و تعویض چیست؟',
                'answer'   => 'شرایط مرجوعی و تعویض در صفحه‌ی [قوانین خرید](/rule) آمده است.',
            ],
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
 
        $contact = [];
 
        foreach (self::TEXT_FIELDS as $field) {
            $value = trim((string) ($stored['contact_' . $field] ?? ''));
            $contact[$field] = $value !== '' ? $value : $defaults[$field];
        }
 
        foreach (self::TOGGLES as $toggle) {
            // فقط '0' یعنی خاموش؛ تا وقتی ادمین چیزی ذخیره نکرده، همه‌ی بخش‌ها روشن‌اند
            $contact[$toggle] = (string) ($stored['contact_' . $toggle] ?? '1') !== '0';
        }
 
        $contact['faq'] = self::faq($stored, $defaults['faq']);
 
        $resolved = $contact;
 
        return $contact;
    }
 
    /**
     * متن پاسخ را امن و قابل‌نمایش می‌کند:
     *  - همه‌چیز اول escape می‌شود (هیچ HTMLی از ورودی اجرا نمی‌شود)
     *  - [متن](/مسیر-داخلی) یا [متن](https://...) به لینک تبدیل می‌شود
     *  - خط جدید به شکستن خط تبدیل می‌شود
     */
    public static function formatAnswer(string $text): HtmlString
    {
        $escaped = e($text);
 
        $linked = preg_replace_callback(
            // آدرس داخلی (فقط با یک /) یا https://؛ آدرس‌های دیگر (مثل javascript:) لینک نمی‌شوند
            '/\[([^\]\r\n]+)\]\((\/(?!\/)[^\s)]*|https?:\/\/[^\s)]+)\)/u',
            function ($match) {
                $external = strpos($match[2], 'http') === 0;
 
                return '<a href="' . $match[2] . '"' . ($external ? ' target="_blank" rel="noopener"' : '') . '>' . $match[1] . '</a>';
            },
            $escaped
        );
 
        return new HtmlString(nl2br($linked));
    }
 
    protected static function faq(array $stored, array $fallback): array
    {
        $raw = trim((string) ($stored['contact_faq'] ?? ''));
        $rows = $raw !== '' ? json_decode($raw, true) : null;
        $clean = [];
 
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
 
                $question = trim((string) ($row['question'] ?? ''));
                $answer = trim((string) ($row['answer'] ?? ''));
 
                // ردیفِ بدون پرسش بی‌معنی است
                if ($question === '') {
                    continue;
                }
 
                $clean[] = ['question' => $question, 'answer' => $answer];
 
                if (count($clean) >= self::MAX_FAQ) {
                    break;
                }
            }
        }
 
        // اگر همه‌ی ردیف‌ها پاک شده باشند، پرسش‌های پیش‌فرض برمی‌گردند
        // (برای مخفی کردن بخش، از کلید روشن/خاموش استفاده می‌شود)
        return $clean ?: $fallback;
    }
}
 