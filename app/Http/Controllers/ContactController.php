<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Support\Clean;
use App\Support\ContactContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        // اگر ادمین فرم را از پنل خاموش کرده باشد، ارسال پیام هم کاملاً بسته است
        // (وگرنه ربات‌ها می‌توانستند مستقیم به آدرس فرم پیام بفرستند)
        if (! ContactContent::get()['show_form']) {
            abort(404);
        }

        // تله‌ی ربات‌ها: فیلد «website» برای انسان مخفی است. اگر پر شده بود، وانمود می‌کنیم
        // پیام ثبت شد (تا ربات متوجه نشود)، ولی چیزی ذخیره نمی‌کنیم.
        if (filled($request->input('website'))) {
            return $this->successRedirect();
        }

        // پاک‌سازی قبل از اعتبارسنجی: تگ HTML و کاراکترهای کنترلی/جهت‌دهی مخفی حذف می‌شود
        // (این پیام‌ها در پنل ادمین و شاید ایمیل/پیامک نمایش داده می‌شوند).
        // موبایل هم یکدست می‌شود: ارقام فارسی و عربی، فاصله، خط تیره و +98
        $request->merge([
            'name'    => Clean::text($request->input('name'), 100),
            'phone'   => $this->normalizePhone($request->input('phone')),
            'email'   => Clean::text($request->input('email'), 255) ?: null,
            'subject' => Clean::text($request->input('subject'), 150) ?: null,
            'message' => Clean::multiline($request->input('message'), 2000),
        ]);

        $validator = Validator::make($request->all(), [
            'name'    => 'required|string|min:2|max:100',
            // حداقل یکی از موبایل یا ایمیل لازم است، وگرنه راهی برای پاسخ دادن نداریم
            'phone'   => ['nullable', 'required_without:email', 'regex:/^09[0-9]{9}$/'],
            'email'   => 'nullable|required_without:phone|email|max:255',
            'subject' => 'nullable|string|max:150',
            'message' => 'required|string|min:10|max:2000',
        ], [
            'name.required'          => 'نام خود را وارد کنید.',
            'phone.required_without' => 'شماره‌ی موبایل یا ایمیل را وارد کنید تا بتوانیم پاسخ بدهیم.',
            'phone.regex'            => 'شماره‌ی موبایل باید با 09 شروع شود و ۱۱ رقم باشد.',
            'email.required_without' => 'شماره‌ی موبایل یا ایمیل را وارد کنید تا بتوانیم پاسخ بدهیم.',
            'email.email'            => 'ایمیل واردشده معتبر نیست.',
            'message.required'       => 'متن پیام را بنویسید.',
            'message.min'            => 'متن پیام باید حداقل ۱۰ کاراکتر باشد.',
            'message.max'            => 'متن پیام نباید بیشتر از ۲۰۰۰ کاراکتر باشد.',
            '*.max'                  => 'یکی از فیلدها از حد مجاز طولانی‌تر است.',
        ]);

        if ($validator->fails()) {
            // با #contact-form صفحه مستقیم روی فرم و خطاها باز می‌شود
            return redirect(route('contactus') . '#contact-form')
                ->withErrors($validator)
                ->withInput($request->except('website'));
        }

        $data = $validator->validated();

        ContactMessage::create([
            'name'    => $data['name'],
            'phone'   => $data['phone'] ?? null,
            'email'   => $data['email'] ?? null,
            'subject' => $data['subject'] ?? null,
            'message' => $data['message'],
        ]);

        return $this->successRedirect();
    }

    private function successRedirect()
    {
        return redirect(route('contactus') . '#contact-form')
            ->with('contact_success', ContactContent::get()['form_success_message']);
    }

    /**
     * ارقام فارسی/عربی را لاتین می‌کند، هر چیز غیر از رقم را حذف می‌کند
     * و +98 / 0098 ابتدای شماره را به 0 تبدیل می‌کند. خالی بماند، null برمی‌گرداند.
     */
    private function normalizePhone($value): ?string
    {
        $digits = strtr(is_scalar($value) ? (string) $value : '', [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        $digits = preg_replace('/[^0-9]/', '', $digits);

        if (strpos($digits, '0098') === 0) {
            $digits = '0' . substr($digits, 4);
        } elseif (strpos($digits, '98') === 0 && strlen($digits) === 12) {
            $digits = '0' . substr($digits, 2);
        }

        return $digits !== '' ? $digits : null;
    }
}
