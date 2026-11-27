<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\OtpCode;
use App\Support\Clean;
use App\Support\Digits;
use App\Support\SafeImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Ippanel\Client;

class PanelProfileController extends Controller
{
    protected Client $ippanel;

    public function __construct(Client $ippanel)
    {
        $this->ippanel = $ippanel;
    }

    public function index()
    {
        return view('panel-user-info', [
            'customer' => auth('web')->user(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        // پاک‌سازی قبل از اعتبارسنجی: تگ HTML، کاراکترهای کنترلی و جهت‌دهی مخفی از نام حذف می‌شود
        $request->merge(['name' => Clean::text($request->input('name'), 80)]);

        $validated = $request->validate([
            'name'  => 'required|string|min:2|max:80',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=6000,max_height=6000',
        ], [
            'name.required'   => 'نام را وارد کنید.',
            'name.min'        => 'نام خیلی کوتاه است.',
            'image.image'     => 'فایل انتخاب‌شده عکس نیست.',
            'image.mimes'     => 'عکس باید با فرمت jpg، png یا webp باشد.',
            'image.max'       => 'حجم عکس نباید بیشتر از ۲ مگابایت باشد.',
            'image.dimensions' => 'ابعاد عکس بیش از حد بزرگ است.',
        ]);

        $customer = auth('web')->user();
        $customer->name = $validated['name'];

        if ($request->hasFile('image')) {
            // عکس با GD بازسازی می‌شود (هر کد پنهان داخل فایل از بین می‌رود)، مربع و ۴۰۰×۴۰۰ می‌شود
            // و با نام تصادفی و پسوند ثابت webp ذخیره می‌شود؛ نه با پسوندی که کاربر فرستاده.
            $path = SafeImage::store($request->file('image'), 'images/avatars', 'customer-' . $customer->id, [
                'width'  => 400,
                'height' => 400,
                'fit'    => 'cover',
            ]);

            if (! $path) {
                return back()->withErrors(['image' => 'این فایل عکس معتبری نیست یا پردازش نشد. یک عکس jpg، png یا webp دیگر انتخاب کنید.']);
            }

            SafeImage::delete($customer->avatar, 'images/avatars');
            $customer->avatar = $path;
        }

        $customer->save();

        return back()->with('success', 'اطلاعات پروفایل با موفقیت ذخیره شد.');
    }

    /**
     * مرحله ۱ تغییر شماره: شماره‌ی جدید رو می‌گیره، کد OTP می‌فرسته
     */
    public function sendPhoneChangeOtp(Request $request)
    {
        // ارقام فارسی/عربی به لاتین تبدیل می‌شوند (بدون این، «۰۹۱۲...» رد می‌شد)
        $request->merge(['new_phone' => Digits::phone($request->input('new_phone'))]);

        $data = $request->validate([
            'new_phone' => ['required', 'regex:/^09[0-9]{9}$/', 'unique:customers,phone'],
        ], [
            'new_phone.regex'  => 'شماره موبایل باید با 09 شروع شود و 11 رقم باشد.',
            'new_phone.unique' => 'این شماره قبلاً برای یک حساب دیگر ثبت شده است.',
        ]);

        $code = (string) random_int(10000, 99999);

        OtpCode::create([
            'phone'      => $data['new_phone'],
            'code'       => $code,
            'expires_at' => now()->addMinutes(2),
            'is_used'    => false,
        ]);

        if (! $this->sendOtpSms($data['new_phone'], $code)) {
            return back()->withErrors(['new_phone' => 'ارسال پیامک با خطا مواجه شد. لطفاً دوباره تلاش کنید.']);
        }

        session(['phone_change_new_phone' => $data['new_phone']]);

        return redirect()->route('panel-user-info.phone.verify.form');
    }

    public function showPhoneChangeVerifyForm()
    {
        if (! session('phone_change_new_phone')) {
            return redirect()->route('panel-user-info');
        }

        return view('panel-user-info-phone-verify', [
            'newPhone' => session('phone_change_new_phone'),
        ]);
    }

    /**
     * مرحله ۲ تغییر شماره: کد رو چک می‌کنه و در صورت درست بودن، شماره رو واقعاً عوض می‌کنه
     */
    public function verifyPhoneChangeOtp(Request $request)
    {
        $request->merge(['code' => Digits::onlyDigits($request->input('code'))]);

        $data = $request->validate(['code' => ['required', 'digits:5']], [
            'code.required' => 'کد تأیید را وارد کنید.',
            'code.digits'   => 'کد تأیید ۵ رقم است.',
        ]);

        $customer = auth('web')->user();
        $newPhone = session('phone_change_new_phone');

        if (! $newPhone) {
            return redirect()->route('panel-user-info');
        }

        // محدودیت حدس زدن کد: هر کاربر در ۱۰ دقیقه حداکثر ۵ تلاش (کد ۵ رقمی با حدس پشت‌سرهم شکسته می‌شود)
        $limiterKey = 'phone-change-verify:' . $customer->id;

        if (RateLimiter::tooManyAttempts($limiterKey, 5)) {
            session()->forget('phone_change_new_phone');

            return redirect()->route('panel-user-info')
                ->withErrors(['new_phone' => 'تلاش‌های ناموفق زیاد بود. چند دقیقه بعد دوباره شماره را وارد کنید.']);
        }

        $otp = OtpCode::where('phone', $newPhone)
            ->where('code', $data['code'])
            ->where('is_used', false)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otp) {
            RateLimiter::hit($limiterKey, 600);

            return back()->withErrors(['code' => 'کد وارد شده صحیح نیست یا منقضی شده است.']);
        }

        // بین ارسال کد و تأیید ممکن است کسی دیگر همین شماره را برای حساب خودش ثبت کرده باشد
        if (Customer::where('phone', $newPhone)->where('id', '!=', $customer->id)->exists()) {
            session()->forget('phone_change_new_phone');

            return redirect()->route('panel-user-info')
                ->withErrors(['new_phone' => 'این شماره در همین فاصله برای حساب دیگری ثبت شد.']);
        }

        $otp->update(['is_used' => true]);
        RateLimiter::clear($limiterKey);

        $customer->phone = $newPhone;
        $customer->save();

        session()->forget('phone_change_new_phone');

        return redirect()->route('panel-user-info')->with('success', 'شماره موبایل با موفقیت تغییر کرد.');
    }

    /**
     * همون منطق ارسال پیامک OTP که تو AuthController هست - عمداً همینجا هم تکرار شده
     * تا AuthController موجود (که کار می‌کنه) دست‌نخورده بمونه
     */
    protected function sendOtpSms(string $phone, string $code): bool
    {
        $internationalPhone = '+98' . ltrim($phone, '0');

        try {
            $response = $this->ippanel->sendPattern(
                config('services.ippanel.otp_pattern_code'),
                config('services.ippanel.sender_number'),
                $internationalPhone,
                ['code' => $code]
            );

            if (! $response->isSuccessful()) {
                Log::error('IPPanel OTP send failed (phone change)', ['message' => $response->getMessage()]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('IPPanel OTP send exception (phone change): ' . $e->getMessage());
            return false;
        }
    }
}