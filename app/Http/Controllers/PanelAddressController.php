<?php

namespace App\Http\Controllers;

use App\Support\Clean;
use App\Support\Digits;
use App\Support\IranProvinces;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PanelAddressController extends Controller
{
    public function index()
    {
        return view('panel-address', [
            'customer' => auth('web')->user(),
        ]);
    }

    public function update(Request $request)
    {
        // پاک‌سازی قبل از اعتبارسنجی: تگ HTML و کاراکترهای کنترلی/جهت‌دهی مخفی حذف می‌شود؛
        // کد پستی فقط رقم لاتین می‌ماند (همان قاعده‌ی صفحه‌ی تسویه‌حساب).
        $request->merge([
            'province'    => Clean::text($request->input('province'), 60),
            'city'        => Clean::text($request->input('city'), 60),
            'address'     => Clean::multiline($request->input('address'), 250),
            'postal_code' => Digits::onlyDigits($request->input('postal_code')),
        ]);

        $validated = $request->validate([
            'province'    => ['required', Rule::in(IranProvinces::all())],
            'city'        => ['required', 'string', 'min:2', 'max:60'],
            'address'     => ['required', 'string', 'min:10', 'max:250'],
            'postal_code' => ['required', 'digits:10'],
        ], [
            'province.required'    => 'استان را انتخاب کنید.',
            'province.in'          => 'استان انتخاب‌شده معتبر نیست.',
            'city.required'        => 'شهر را وارد کنید.',
            'address.required'     => 'آدرس کامل را وارد کنید.',
            'address.min'          => 'آدرس را کامل‌تر بنویسید (حداقل ۱۰ حرف).',
            'postal_code.required' => 'کد پستی را وارد کنید.',
            'postal_code.digits'   => 'کد پستی باید ۱۰ رقم باشد.',
        ]);

        auth('web')->user()->update($validated);

        return back()->with('success', 'آدرس با موفقیت ذخیره شد.');
    }
}
