<?php

namespace App\View\Composers;

use App\Models\StoreSetting;
use App\Support\Eitaa;
use App\Support\SiteLogo;
use App\Support\Telegram;
use App\Support\WhatsApp;
use Illuminate\View\View;

class StoreSettingsComposer
{
    /** یک بار در هر درخواست ساخته می‌شود؛ ثبت کامپوزر روی چند ویو، کوئری اضافه نمی‌زند */
    private static ?array $memo = null;

    public function compose(View $view): void
    {
        $view->with('storeSettings', self::settings());
    }

    /**
     * تنظیمات فروشگاه (تلفن، ایمیل، نشانی، لوگو، شبکه‌های اجتماعی و ...).
     * از هر جایی (کنترلر، مسیر، ویو) می‌شود صدایش زد و نتیجه در همان درخواست کش می‌شود.
     */
    public static function settings(): array
    {
        if (self::$memo === null) {
            self::$memo = (new self())->build();
        }

        return self::$memo;
    }

    private function build(): array
    {
        $settings = StoreSetting::where('group', 'details')->pluck('value', 'key');

        // واتساپ: ادمین می‌تونه لینک یا فقط شماره وارد کنه؛ این‌جا همیشه به لینک تبدیل می‌شه
        // تا فوتر و منوی موبایل (که مستقیم از این مقدار توی href استفاده می‌کنن) خراب نشن
        $whatsapp = WhatsApp::normalize($settings['social_whatsapp'] ?? null) ?? 'https://wa.me';

        // ایتا: نام‌کاربری یا لینک → لینک استاندارد eitaa.com. اگه ادمین فیلد رو خالی ذخیره کرده باشه
        // مقدارش خالی می‌مونه (یعنی ایتا از دکمه‌ی پشتیبانی حذف می‌شه)؛ فقط وقتی هنوز هیچ‌وقت
        // ذخیره نشده، مقدار پیش‌فرض (آیدی فعلی فروشگاه) استفاده می‌شه
        $eitaa = $settings->has('social_eitaa')
            ? (Eitaa::url($settings['social_eitaa']) ?? '')
            : 'https://eitaa.com/Minayeghasedak';

        // تلگرام: نام‌کاربری یا لینک → لینک t.me. پیش‌فرض نداره؛ تا ادمین وارد نکنه نمایش داده نمی‌شه
        $telegram = Telegram::url($settings['social_telegram'] ?? null) ?? '';

        // لوگو همیشه «لوگوی هدر» است و از یک منبع واحد (SiteLogo) می‌آید.
        $logo = SiteLogo::path();

        // مقادیر پیش‌فرض همون‌هایی هستن که قبلاً تو فوتر/هدر هاردکد بودن -
        // یعنی تا وقتی ادمین از پنل چیزی وارد نکرده، سایت خراب/خالی نمی‌شه
        return [
            'name'             => $settings['store_name']          ?? 'مینای قاصدک',
            'phone'            => $settings['store_phone']         ?? '0912222222222',
            'email'            => $settings['store_email']         ?? 'info@markperfume.ir',
            'address'          => $settings['store_address']       ?? 'شیراز، معالی آباد پلاک 2',
            // لینک نقشه (گوگل‌مپ، نشان، بلد ...) که ادمین در «تنظیمات ← موقعیت روی نقشه» می‌گذارد؛ خالی = جستجوی همان نشانی در گوگل‌مپ
            'map_url'          => filled($settings['store_map_url'] ?? null) ? $settings['store_map_url'] : null,
            'logo'             => $logo,
            // اگه ادمین لوگوی جدا برای فوتر آپلود نکرده باشه، همون لوگوی هدر استفاده می‌شه
            'footer_logo'      => $settings['footer_logo']         ?? $logo,
            'about_text_1'     => $settings['footer_about_text_1'] ?? 'ایده‌ی راه‌اندازی مینای قاصدک از علاقه‌ی عمیق ما به صنایع‌دستی ایرانی و تجربه‌ی خریدی امن و لذت‌بخش شکل گرفت.',
            'about_text_2'     => $settings['footer_about_text_2'] ?? 'امروز خوشحالیم که توانسته‌ایم اعتماد مشتریان زیادی را جلب کنیم و در مسیر رشد و گسترش این فروشگاه گام برداریم.',
            'social_instagram' => $settings['social_instagram']    ?? 'https://www.instagram.com',
            'social_whatsapp'  => $whatsapp,
            'social_eitaa'     => $eitaa,
            'social_telegram'  => $telegram,
            'social_linkedin'  => $settings['social_linkedin']     ?? 'https://www.linkedin.com',
            'copyright'        => $settings['footer_copyright']    ?? 'تمامی حقوق مادی و معنوی این سایت متعلق به من می باشد',
            'license_image_1'  => $settings['license_image_1']     ?? 'assets/assets/photo/rezi.webp',
            'license_image_2'  => $settings['license_image_2']     ?? 'assets/assets/photo/namad3.png',
        ];
    }
}
