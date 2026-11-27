<?php
 
namespace App\Support;
 
use App\Models\StoreSetting;
 
/**
 * محتوای قابل‌ویرایش فوتر سایت (از پنل ادمین: تنظیمات ← فوتر سایت).
 * مقدارها در جدول store_settings با group = footer ذخیره می‌شوند (مثل صفحه‌های درباره ما و قوانین).
 *
 *  - enamad_input   : لینک یا کد اینماد (هر دو شکل قبول است؛ فقط id و Code از آن خوانده می‌شود)
 *  - designer_label : متن قبل از نام طراح (پیش‌فرض: «طراحی و توسعه»)
 *  - designer_name  : نام طراح (خالی = بخش طراح نمایش داده نمی‌شود)
 *  - designer_url   : لینک طراح (آیدی تلگرام، لینک t.me یا هر آدرس دیگر)
 */
class FooterContent
{
    public const GROUP = 'footer';
 
    public const DEFAULTS = [
        'enamad_input'   => '',
        'designer_label' => 'طراحی و توسعه',
        'designer_name'  => '',
        'designer_url'   => '',
    ];
 
    /** کلیدهایی که ادمین می‌تواند ذخیره کند */
    public const KEYS = ['enamad_input', 'designer_label', 'designer_name', 'designer_url'];
 
    private static ?array $cache = null;
 
    /**
     * همه‌ی مقدارها (ذخیره‌شده روی پیش‌فرض‌ها). در هر درخواست فقط یک‌بار از دیتابیس خوانده می‌شود.
     */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
 
        $stored = [];
 
        try {
            $stored = StoreSetting::where('group', self::GROUP)->pluck('value', 'key')->all();
        } catch (\Throwable $e) {
            // جدول یا دیتابیس در دسترس نیست: با پیش‌فرض‌ها ادامه می‌دهیم تا صفحه خراب نشود
        }
 
        $result = [];
 
        foreach (self::DEFAULTS as $key => $default) {
            $value = isset($stored[$key]) ? trim((string) $stored[$key]) : '';
            $result[$key] = $value !== '' ? $value : $default;
        }
 
        return self::$cache = $result;
    }
 
    /** بعد از ذخیره در پنل، حافظه‌ی درخواست را پاک می‌کند تا مقدار تازه خوانده شود */
    public static function flush(): void
    {
        self::$cache = null;
    }
 
    /**
     * نماد اینماد را از مقدار ذخیره‌شده می‌سازد، یا اگر تنظیم نشده/نامعتبر باشد null.
     * @return array{link:string,logo:string}|null
     */
    public static function enamad(): ?array
    {
        return self::parseEnamad(self::all()['enamad_input']);
    }
 
    /**
     * از لینک (https://trustseal.enamad.ir/?id=123&Code=abc) یا کد HTML کامل اینماد، فقط
     * id (عدد) و Code (حروف و عدد) را بیرون می‌کشد و لینک و تصویر را خودمان می‌سازیم.
     * هیچ HTMLی از ورودی در صفحه چاپ نمی‌شود، پس چیزی (مثلاً اسکریپت) از این راه وارد سایت نمی‌شود.
     * @return array{link:string,logo:string}|null
     */
    public static function parseEnamad(string $input): ?array
    {
        $input = trim($input);
 
        if ($input === '') {
            return null;
        }
 
        // «&amp;» داخل کد HTML هم قبول است (قبل از جستجو به & تبدیل می‌شود)
        $input = str_replace('&amp;', '&', $input);
 
        if (! preg_match('/[?&;]id=(\d{1,12})/i', $input, $idMatch)) {
            return null;
        }
 
        if (! preg_match('/[?&;]Code=([A-Za-z0-9]{6,64})/', $input, $codeMatch)) {
            return null;
        }
 
        $id   = $idMatch[1];
        $code = $codeMatch[1];
 
        return [
            'link' => 'https://trustseal.enamad.ir/?id=' . $id . '&Code=' . $code,
            'logo' => 'https://trustseal.enamad.ir/logo.aspx?id=' . $id . '&Code=' . $code,
        ];
    }
 
    /**
     * معرفی طراح سایت برای نوار پایین فوتر؛ اگر نام خالی باشد null (چیزی نمایش داده نمی‌شود).
     * @return array{label:string,name:string,url:?string}|null
     */
    public static function designer(): ?array
    {
        $all  = self::all();
        $name = $all['designer_name'];
 
        if ($name === '') {
            return null;
        }
 
        return [
            'label' => $all['designer_label'],
            'name'  => $name,
            'url'   => self::normalizeLink($all['designer_url']),
        ];
    }
 
    /**
     * لینک طراح را به یک آدرس امن تبدیل می‌کند. این شکل‌ها قبول است:
     *   @myid  ،  myid  ،  t.me/myid  ،  https://t.me/myid  ،  https://example.com
     * هر چیز دیگری (مثلاً javascript:...) رد می‌شود و null برمی‌گردد.
     */
    public static function normalizeLink(string $value): ?string
    {
        $value = trim($value);
 
        if ($value === '') {
            return null;
        }
 
        // آدرس کامل: فقط http و https
        if (preg_match('#^https?://#i', $value)) {
            return filter_var($value, FILTER_VALIDATE_URL) ? $value : null;
        }
 
        // t.me/... یا telegram.me/... بدون https
        if (preg_match('#^(www\.)?(t\.me|telegram\.me)/[A-Za-z0-9_+/.\-]+$#i', $value)) {
            return 'https://' . preg_replace('#^www\.#i', '', $value);
        }
 
        // @آیدی یا خود آیدی تلگرام
        $handle = ltrim($value, '@');
 
        if (preg_match('/^[A-Za-z0-9_]{4,32}$/', $handle)) {
            return 'https://t.me/' . $handle;
        }
 
        // دامنه‌ی ساده مثل instagram.com/myid
        if (preg_match('#^[A-Za-z0-9.\-]+\.[A-Za-z]{2,}(/[^\s]*)?$#', $value)) {
            return 'https://' . $value;
        }
 
        return null;
    }
}
 