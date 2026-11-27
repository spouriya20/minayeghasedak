<?php

namespace App\Support;

use App\Models\StoreSetting;

/**
 * اطلاعات فروشنده از تنظیمات ادمین (برای صفحه‌ی تسویه، رسید و فاکتور؛ ماده ۳۳ قانون تجارت الکترونیکی).
 */
class StoreInfo
{
    public static function contact(): array
    {
        $settings = StoreSetting::where('group', 'details')->pluck('value', 'key');

        return [
            'name'    => $settings['store_name'] ?? 'مینای قاصدک',
            'phone'   => $settings['store_phone'] ?? '',
            'email'   => $settings['store_email'] ?? '',
            'address' => $settings['store_address'] ?? '',
            'logo'    => $settings['store_logo'] ?? 'assets/assets/photo/logo2.png',
        ];
    }
}
