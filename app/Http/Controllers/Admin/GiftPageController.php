<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Support\Clean;
use App\Support\GiftSettings;
use Illuminate\Http\Request;

/**
 * تنظیمات «صفحه‌ی هدیه» و متن‌های بخش انتخاب باکس (تنظیمات ← صفحه‌ی هدیه).
 * محصولات صفحه‌ی هدیه «محصول هدیه»‌های مستقل‌اند که از فرم افزودن محصول ساخته می‌شوند (نوع: محصول هدیه).
 */
class GiftPageController extends Controller
{
    public function edit()
    {
        return view('admin.apps.app-ecommerce-settings-gift', [
            'values'        => GiftSettings::all(),
            'fields'        => GiftSettings::fields(),
            'giftProducts'  => Product::gift()->orderBy('name')->get(['id', 'name', 'status', 'quantity', 'show_in_shop']),
        ]);
    }

    public function update(Request $request)
    {
        $rules = ['page_enabled' => 'nullable|boolean'];
        $clean = [];

        foreach (GiftSettings::fields() as $key => [$label, $type, $max]) {
            $clean[$key] = $type === 'textarea'
                ? Clean::multiline($request->input($key), $max)
                : Clean::text($request->input($key), $max);
            $rules[$key] = 'nullable|string|max:' . $max;
        }

        $request->merge($clean);
        $request->validate($rules);

        StoreSetting::updateOrCreate(
            ['key' => 'gift_page_enabled'],
            ['group' => GiftSettings::GROUP, 'value' => $request->boolean('page_enabled') ? '1' : '0']
        );

        foreach ($clean as $key => $value) {
            StoreSetting::updateOrCreate(
                ['key' => 'gift_' . $key],
                ['group' => GiftSettings::GROUP, 'value' => $value]
            );
        }

        return back()->with('success', 'تنظیمات صفحه‌ی هدیه ذخیره شد و همین حالا روی سایت اعمال می‌شود.');
    }
}
