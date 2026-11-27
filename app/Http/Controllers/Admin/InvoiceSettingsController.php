<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\StoreSetting;
use App\Support\Digits;
use App\Support\InvoiceSettings;
use Illuminate\Http\Request;

/**
 * تنظیمات فاکتور: هر چه اینجا ذخیره شود در فاکتور مشتری و ادمین چاپ می‌شود.
 */
class InvoiceSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.apps.app-ecommerce-settings-invoice', [
            'values'      => InvoiceSettings::stored(),
            'effective'   => InvoiceSettings::get(),
            // برای دکمه‌ی «نمونه‌ی فاکتور»: آخرین سفارش پرداخت‌شده
            'sampleOrder' => Order::where('payment_status', 'paid')->latest('id')->first(),
        ]);
    }

    public function update(Request $request)
    {
        // ارقام فارسی به لاتین و پاک‌سازی متن‌ها قبل از اعتبارسنجی
        $clean = [
            'title'           => Digits::text($request->input('title'), 60),
            'seller_name'     => Digits::text($request->input('seller_name'), 120),
            'address'         => Digits::text($request->input('address'), 250),
            'phone'           => Digits::text(Digits::toLatin($request->input('phone')), 40),
            'postal_code'     => Digits::onlyDigits($request->input('postal_code')),
            'economic_code'   => Digits::onlyDigits($request->input('economic_code')),
            'national_id'     => Digits::onlyDigits($request->input('national_id')),
            'registration_no' => Digits::onlyDigits($request->input('registration_no')),
            'price_note'      => Digits::text($request->input('price_note'), 250),
            'footer_note'     => Digits::text($request->input('footer_note'), 250),
        ];

        validator($clean, [
            'postal_code'     => ['nullable', 'digits:10'],
            'economic_code'   => ['nullable', 'regex:/^[0-9]{10,14}$/'],
            'national_id'     => ['nullable', 'regex:/^[0-9]{10,11}$/'],
            'registration_no' => ['nullable', 'regex:/^[0-9]{1,15}$/'],
        ], [
            'postal_code.digits'      => 'کد پستی باید ۱۰ رقم باشد.',
            'economic_code.regex'     => 'کد اقتصادی باید بین ۱۰ تا ۱۴ رقم باشد.',
            'national_id.regex'       => 'شناسه‌ی ملی باید ۱۰ یا ۱۱ رقم باشد.',
            'registration_no.regex'   => 'شماره ثبت فقط عدد و حداکثر ۱۵ رقم است.',
        ])->validate();

        $clean['show_logo'] = $request->boolean('show_logo') ? '1' : '0';

        foreach (InvoiceSettings::KEYS as $key) {
            StoreSetting::updateOrCreate(
                ['key' => 'invoice_' . $key],
                ['group' => 'invoice', 'value' => (string) ($clean[$key] ?? '')]
            );
        }

        return redirect()->route('admin.ecommerce.settings.invoice')->with('success', 'تنظیمات فاکتور ذخیره شد.');
    }
}