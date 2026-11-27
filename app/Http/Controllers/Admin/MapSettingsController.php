<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\Request;

/**
 * لینک «مشاهده روی نقشه» که هم در صفحه‌ی «تماس با ما» و هم در فوتر استفاده می‌شود.
 * خالی بماند، نشانی فروشگاه در گوگل‌مپ جستجو می‌شود.
 */
class MapSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.apps.app-ecommerce-settings-map', [
            'mapUrl'  => (string) StoreSetting::where('key', 'store_map_url')->value('value'),
            'address' => (string) StoreSetting::where('key', 'store_address')->value('value'),
        ]);
    }

    public function update(Request $request)
    {
        $request->merge(['store_map_url' => trim((string) $request->input('store_map_url'))]);

        $data = $request->validate([
            // فقط https (جلوگیری از javascript: و آدرس‌های ناامن)؛ هر نقشه‌ای قابل قبول است
            'store_map_url' => ['nullable', 'string', 'max:500', 'regex:/^https:\/\/[^\s]+$/u'],
        ], [
            'store_map_url.regex' => 'لینک باید با https:// شروع شود (مثلاً لینکی که گوگل‌مپ، نشان یا بلد در «اشتراک‌گذاری» می‌دهد).',
        ]);

        StoreSetting::updateOrCreate(
            ['key' => 'store_map_url'],
            ['group' => 'details', 'value' => (string) ($data['store_map_url'] ?? '')]
        );

        return back()->with('success', 'لینک نقشه ذخیره شد و همین حالا در صفحه‌ی تماس با ما و فوتر اعمال می‌شود.');
    }
}
