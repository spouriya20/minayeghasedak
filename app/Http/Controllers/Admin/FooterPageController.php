<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Support\FooterContent;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
 
/**
 * تنظیمات فوتر سایت: لینک اینماد و معرفی طراح سایت.
 * مقدارها در store_settings (group = footer) ذخیره می‌شوند و فوتر از FooterContent می‌خواندشان.
 */
class FooterPageController extends Controller
{
    public function edit()
    {
        return view('admin.apps.app-ecommerce-settings-footer', [
            'footer' => FooterContent::all(),
            'enamad' => FooterContent::enamad(),
        ]);
    }
 
    public function update(Request $request)
    {
        $data = $request->validate([
            'enamad_input'   => 'nullable|string|max:2000',
            'designer_label' => 'nullable|string|max:60',
            'designer_name'  => 'nullable|string|max:80',
            'designer_url'   => 'nullable|string|max:200',
        ], [
            'enamad_input.max'   => 'متن اینماد خیلی طولانی است.',
            'designer_label.max' => 'متن قبل از نام طراح حداکثر ۶۰ کاراکتر باشد.',
            'designer_name.max'  => 'نام طراح حداکثر ۸۰ کاراکتر باشد.',
            'designer_url.max'   => 'لینک طراح حداکثر ۲۰۰ کاراکتر باشد.',
        ]);
 
        $enamadInput = trim((string) ($data['enamad_input'] ?? ''));
        $designerUrl = trim((string) ($data['designer_url'] ?? ''));
 
        // اگر چیزی نوشته شده، باید واقعاً لینک/کد اینماد قابل‌خواندن باشد (نه متن اشتباه)
        if ($enamadInput !== '' && FooterContent::parseEnamad($enamadInput) === null) {
            throw ValidationException::withMessages([
                'enamad_input' => 'لینک یا کد اینماد معتبر نیست؛ باید شامل id و Code باشد، مثل: https://trustseal.enamad.ir/?id=123456&Code=AbCdEf123456',
            ]);
        }
 
        if ($designerUrl !== '' && FooterContent::normalizeLink($designerUrl) === null) {
            throw ValidationException::withMessages([
                'designer_url' => 'لینک طراح معتبر نیست. آیدی تلگرام (مثل @myid)، لینک t.me/myid یا آدرسی که با https شروع شود بنویسید.',
            ]);
        }
 
        $values = [
            'enamad_input'   => $enamadInput,
            'designer_label' => trim((string) ($data['designer_label'] ?? '')),
            'designer_name'  => trim((string) ($data['designer_name'] ?? '')),
            'designer_url'   => $designerUrl,
        ];
 
        foreach (FooterContent::KEYS as $key) {
            StoreSetting::updateOrCreate(
                ['group' => FooterContent::GROUP, 'key' => $key],
                ['value' => $values[$key]]
            );
        }
 
        FooterContent::flush();
 
        return redirect()
            ->route('admin.ecommerce.settings.footer')
            ->with('success', 'تنظیمات فوتر ذخیره شد.');
    }
}
 