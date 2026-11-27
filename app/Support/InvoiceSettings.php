<?php

namespace App\Support;

use App\Models\StoreSetting;

/**
 * تنظیمات فاکتور. مقدارهایی که ادمین در «تنظیمات ← فاکتور» وارد می‌کند (جدول store_settings با group = invoice)
 * بر مقدارهای پیش‌فرض (تنظیمات فروشگاه و config/shop.php) اولویت دارد.
 * برای پنهان‌کردن یک متن (مثلاً یادداشت پایین فاکتور) در فیلد آن فقط «-» بنویسید.
 */
class InvoiceSettings
{
    /** کلیدهای قابل ویرایش */
    public const KEYS = [
        'title', 'seller_name', 'address', 'phone', 'postal_code',
        'economic_code', 'national_id', 'registration_no',
        'price_note', 'footer_note', 'show_logo',
    ];

    /** فقط مقدارهایی که ادمین ذخیره کرده (برای پر کردن فرم) */
    public static function stored(): array
    {
        $db = StoreSetting::where('group', 'invoice')->pluck('value', 'key');
        $values = [];

        foreach (self::KEYS as $key) {
            $values[$key] = isset($db['invoice_' . $key]) ? (string) $db['invoice_' . $key] : '';
        }

        return $values;
    }

    /** مقدار نهایی که در فاکتور چاپ می‌شود */
    public static function get(): array
    {
        $store = StoreInfo::contact();
        $cfg = (array) config('shop.invoice', []);
        $db = self::stored();

        $pick = function (string $key, $default) use ($db) {
            $value = trim($db[$key]);

            if ($value === '-') {
                return null; // عمداً مخفی شده
            }

            return $value !== '' ? $value : $default;
        };

        return [
            'title'           => $pick('title', 'فاکتور فروش'),
            'seller_name'     => $pick('seller_name', $store['name']),
            'address'         => $pick('address', $store['address']),
            'phone'           => $pick('phone', $store['phone']),
            'postal_code'     => $pick('postal_code', isset($cfg['postal_code']) ? $cfg['postal_code'] : null),
            'economic_code'   => $pick('economic_code', isset($cfg['economic_code']) ? $cfg['economic_code'] : null),
            'national_id'     => $pick('national_id', isset($cfg['national_id']) ? $cfg['national_id'] : null),
            'registration_no' => $pick('registration_no', isset($cfg['registration_no']) ? $cfg['registration_no'] : null),
            'price_note'      => $pick('price_note', isset($cfg['price_note']) ? $cfg['price_note'] : null),
            'footer_note'     => $pick('footer_note', isset($cfg['footer_note']) ? $cfg['footer_note'] : null),
            'show_logo'       => $db['show_logo'] === '' ? true : $db['show_logo'] === '1',
            'logo'            => $store['logo'],
        ];
    }
}