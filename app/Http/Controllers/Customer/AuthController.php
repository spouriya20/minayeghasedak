<?php
 
namespace App\Http\Controllers\Customer;
 
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerProductList;
use App\Models\OtpCode;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Ippanel\Client;
 
/**
 * ورود مشتری: فقط شماره‌ی موبایل + کد تأیید پیامکی.
 *
 * ثبت‌نام جداگانه‌ای وجود ندارد. کاربر شماره‌اش را می‌نویسد و کد را وارد می‌کند؛
 * اگر آن شماره حساب داشت وارد همان حساب می‌شود، وگرنه همان لحظه یک حساب (بدون نام) برایش ساخته می‌شود.
 * نام بعداً در پنل کاربری یا هنگام تکمیل خرید گرفته می‌شود.
 */
class AuthController extends Controller
{
    private const CODE_LENGTH = 5;
    private const CODE_TTL_MINUTES = 2;
 
    /** حداقل فاصله بین دو ارسال کد به یک شماره */
    private const RESEND_SECONDS = 60;
 
    /** سقف ارسال کد در یک ساعت (هر پیامک هزینه دارد) */
    private const SENDS_PER_HOUR_PER_PHONE = 5;
    private const SENDS_PER_HOUR_PER_IP = 10;
 
    /** بعد از این‌همه کد اشتباه، کد فعلی باطل می‌شود و باید کد جدید گرفت */
    private const MAX_WRONG_ATTEMPTS = 5;
 
    protected Client $ippanel;
 
    public function __construct(Client $ippanel)
    {
        $this->ippanel = $ippanel;
    }
 
    /* -----------------------------------------------------------------
     |  صفحه‌ی ورود و ارسال کد
     | -----------------------------------------------------------------
     */
 
    public function showLoginForm()
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('home');
        }
 
        return view('login');
    }
 
    public function sendOtp(Request $request)
    {
        // «۰۹۱۲...» و «+98912...» هم قبول است: قبل از اعتبارسنجی یکدست می‌شود
        $request->merge(['phone' => $this->normalizePhone($request->input('phone'))]);
 
        $data = $request->validate([
            'phone' => ['required', 'regex:/^09[0-9]{9}$/'],
        ], [
            'phone.required' => 'شماره موبایل را وارد کنید.',
            'phone.regex'    => 'شماره موبایل باید با 09 شروع شود و 11 رقم باشد (مثال: 09123456789).',
        ]);
 
        // کد چند لحظه پیش فرستاده شده؛ دوباره پیامک نمی‌زنیم، کاربر را به صفحه‌ی کد می‌بریم
        // (همین جلوی دو بار کلیک و برگشتن به صفحه‌ی ورود و ارسال دوباره‌ی پیامک را می‌گیرد)
        if (RateLimiter::tooManyAttempts($this->cooldownKey($data['phone']), 1)) {
            session(['otp_phone' => $data['phone']]);
 
            return redirect()->route('otp.verify.form');
        }
 
        return $this->issueCode($request, $data['phone'], 'phone');
    }
 
    public function resendOtp(Request $request)
    {
        $phone = session('otp_phone');
 
        if (! $phone) {
            return redirect()->route('login');
        }
 
        $cooldownKey = $this->cooldownKey($phone);
 
        if (RateLimiter::tooManyAttempts($cooldownKey, 1)) {
            $seconds = RateLimiter::availableIn($cooldownKey);
 
            return back()->withErrors([
                'code' => "برای دریافت دوباره‌ی کد، {$seconds} ثانیه‌ی دیگر صبر کنید.",
            ]);
        }
 
        return $this->issueCode($request, $phone, 'code');
    }
 
    /**
     * یک کد تصادفی می‌سازد، به‌صورت رمزشده در دیتابیس نگه می‌دارد و با پترن IPPanel پیامک می‌کند.
     */
    protected function issueCode(Request $request, string $phone, string $errorKey)
    {
        $hourKey = 'otp-hour:' . $phone;
        $ipKey = 'otp-ip:' . $request->ip();
 
        // سقف ساعتی برای هر شماره و هر IP (جلوگیری از پیامک‌بارانِ ربات‌ها)
        $wait = 0;
        foreach ([[$hourKey, self::SENDS_PER_HOUR_PER_PHONE], [$ipKey, self::SENDS_PER_HOUR_PER_IP]] as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $wait = max($wait, RateLimiter::availableIn($key));
            }
        }
 
        if ($wait > 0) {
            $minutes = max(1, (int) ceil($wait / 60));
 
            return back()->withErrors([
                $errorKey => "تعداد درخواست کد زیاد بود. حدود {$minutes} دقیقه‌ی دیگر دوباره تلاش کنید.",
            ])->onlyInput('phone');
        }
 
        // کدهای قبلیِ هنوز معتبر باطل می‌شوند؛ فقط آخرین کد کار می‌کند
        OtpCode::where('phone', $phone)->where('is_used', false)->update(['is_used' => true]);
 
        $code = (string) random_int(10 ** (self::CODE_LENGTH - 1), (10 ** self::CODE_LENGTH) - 1);
 
        $otp = OtpCode::create([
            'phone'      => $phone,
            'code'       => $this->hashCode($phone, $code),
            'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
            'is_used'    => false,
        ]);
 
        // هر تلاش برای ارسال حساب می‌شود، حتی اگر پیامک خطا بدهد (تا خطاها هم راهی برای سوءاستفاده نشوند)
        RateLimiter::hit($hourKey, 3600);
        RateLimiter::hit($ipKey, 3600);
 
        if (! $this->sendOtpSms($phone, $code)) {
            $otp->update(['is_used' => true]);
 
            return back()->withErrors([
                $errorKey => 'ارسال پیامک با خطا مواجه شد. لطفاً دوباره تلاش کنید.',
            ])->onlyInput('phone');
        }
 
        // فاصله‌ی ۶۰ ثانیه فقط وقتی شروع می‌شود که پیامک واقعاً رفته باشد
        RateLimiter::hit($this->cooldownKey($phone), self::RESEND_SECONDS);
        // کد جدید، شمارنده‌ی تلاش‌های اشتباهِ کد قبلی را صفر می‌کند
        RateLimiter::clear($this->wrongKey($phone));
 
        session(['otp_phone' => $phone]);
 
        return redirect()->route('otp.verify.form')->with('status', 'کد تأیید برای شما پیامک شد.');
    }
 
    /**
     * کد OTP را از طریق پترن پیامکی IPPanel ارسال می‌کند.
     * خروجی true/false برمی‌گرداند تا مشخص شود ارسال موفق بوده یا نه.
     */
    protected function sendOtpSms(string $phone, string $code): bool
    {
        // شماره را از فرمت 09xxxxxxxxx به +989xxxxxxxxx تبدیل می‌کنیم
        // چون IPPanel فرمت بین‌المللی می‌خواهد
        $internationalPhone = '+98' . ltrim($phone, '0');
 
        try {
            $response = $this->ippanel->sendPattern(
                config('services.ippanel.otp_pattern_code'),
                config('services.ippanel.sender_number'),
                $internationalPhone,
                ['code' => $code]
            );
 
            if (! $response->isSuccessful()) {
                Log::error('IPPanel OTP send failed', ['message' => $response->getMessage()]);
 
                return false;
            }
 
            return true;
        } catch (\Throwable $e) {
            Log::error('IPPanel OTP send exception: ' . $e->getMessage());
 
            return false;
        }
    }
 
    /* -----------------------------------------------------------------
     |  صفحه‌ی کد تأیید
     | -----------------------------------------------------------------
     */
 
    public function showOtpForm()
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('home');
        }
 
        $phone = session('otp_phone');
 
        if (! $phone) {
            return redirect()->route('login');
        }
 
        return view('otp-verify', [
            'maskedPhone' => substr($phone, 0, 4) . '***' . substr($phone, -4),
            // چند ثانیه‌ی دیگر می‌شود دوباره کد خواست (برای شمارش معکوس صفحه)
            'resendIn'    => RateLimiter::availableIn($this->cooldownKey($phone)),
            'codeLength'  => self::CODE_LENGTH,
        ]);
    }
 
    public function verifyOtp(Request $request)
    {
        $phone = session('otp_phone');
 
        if (! $phone) {
            return redirect()->route('login');
        }
 
        $request->merge(['code' => $this->normalizeDigits($request->input('code'), true)]);
 
        $request->validate([
            'code' => ['required', 'digits:' . self::CODE_LENGTH],
        ], [
            'code.required' => 'کد تأیید را وارد کنید.',
            'code.digits'   => 'کد تأیید باید ' . self::CODE_LENGTH . ' رقم باشد.',
        ]);
 
        $wrongKey = $this->wrongKey($phone);
 
        // بعد از چند حدس اشتباه، کد فعلی باطل می‌شود؛ جلوی حدس زدنِ کد با آزمون و خطا
        if (RateLimiter::tooManyAttempts($wrongKey, self::MAX_WRONG_ATTEMPTS)) {
            OtpCode::where('phone', $phone)->where('is_used', false)->update(['is_used' => true]);
 
            return back()->withErrors(['code' => 'تعداد تلاش‌های اشتباه زیاد بود. لطفاً کد جدید بخواهید.']);
        }
 
        // فقط آخرین کدِ ارسال‌شده و منقضی‌نشده
        $otp = OtpCode::where('phone', $phone)
            ->where('is_used', false)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();
 
        if (! $otp || ! hash_equals((string) $otp->code, $this->hashCode($phone, $request->input('code')))) {
            RateLimiter::hit($wrongKey, 600);
 
            return back()->withErrors(['code' => 'کد وارد شده صحیح نیست یا منقضی شده است.']);
        }
 
        $otp->update(['is_used' => true]);
        RateLimiter::clear($wrongKey);
 
        $customer = $this->findOrCreateCustomer($phone);
 
        // شناسه‌ی نشستِ مهمان را قبل از ورود نگه می‌داریم تا علاقه‌مندی‌هایش به حساب منتقل شود
        $guestSessionId = $request->session()->getId();
 
        Auth::guard('web')->login($customer);
 
        $this->mergeGuestFavorites($guestSessionId, $customer);
 
        // شناسه‌ی نشست بعد از ورود عوض می‌شود (جلوگیری از session fixation)
        $request->session()->regenerate();
        $request->session()->forget('otp_phone');
 
        // اگر کاربر از یک صفحه‌ی نیازمند ورود (مثل خرید) آمده بود، به همان‌جا برمی‌گردد؛
        // ولی هرگز به پنل ادمین یا صفحه‌های ورود (به‌توضیح تابع safeIntendedUrl)
        return redirect()->to($this->safeIntendedUrl($request));
    }
 
    /**
     * آدرس «بعد از ورود» را از session برمی‌دارد، ولی فقط اگر امن باشد.
     *
     * چرا لازم است: لاراول برای هر دو بخش (مشتری و ادمین) از یک کلید session به اسم
     * url.intended استفاده می‌کند. اگر قبلاً در همین مرورگر بدون ورود به آدرسی مثل
     * /admin/... رفته بودید، آن آدرس ذخیره می‌شود و ورود مشتری (ریدایرکت «intended» ساده)
     * او را به همان صفحه‌ی ادمین می‌برد. اینجا آدرس‌های زیر قبول نمی‌شوند و به صفحه‌ی اصلی می‌رویم:
     *  - آدرس سایت دیگر (open redirect)
     *  - هرچه زیر /admin باشد
     *  - صفحه‌های خود ورود (login، otp-verify، otp-resend، logout، register)
     */
    private function safeIntendedUrl(Request $request): string
    {
        $home = route('home');
        $intended = $request->session()->pull('url.intended');
 
        if (! is_string($intended) || $intended === '') {
            return $home;
        }
 
        $parts = parse_url($intended);
 
        if ($parts === false) {
            return $home;
        }
 
        // آدرس سایت دیگر
        if (isset($parts['host']) && strcasecmp($parts['host'], $request->getHost()) !== 0) {
            return $home;
        }
 
        $path = '/' . ltrim(isset($parts['path']) ? $parts['path'] : '/', '/');
 
        $blocked = ['/admin', '/login', '/otp-verify', '/otp-resend', '/logout', '/register'];
 
        foreach ($blocked as $prefix) {
            if ($path === $prefix || strpos($path, $prefix . '/') === 0) {
                return $home;
            }
        }
 
        return $intended;
    }
 
    /**
     * حساب مشتری با این شماره را برمی‌گرداند؛ اگر نبود می‌سازد (بدون نام).
     */
    protected function findOrCreateCustomer(string $phone): Customer
    {
        try {
            return Customer::firstOrCreate(['phone' => $phone]);
        } catch (QueryException $e) {
            // دو درخواست هم‌زمان برای یک شماره‌ی تازه: ستون phone یکتاست، پس یکی خطا می‌گیرد
            // و حساب را همان یکی ساخته است
            $existing = Customer::where('phone', $phone)->first();
 
            if ($existing) {
                return $existing;
            }
 
            throw $e;
        }
    }
 
    /**
     * علاقه‌مندی‌های مهمان (که با session_id ذخیره شده بودند) را به حساب مشتری منتقل می‌کند؛
     * اگر همان محصول از قبل در علاقه‌مندی‌های حساب باشد، نسخه‌ی مهمان حذف می‌شود.
     */
    protected function mergeGuestFavorites(string $sessionId, Customer $customer): void
    {
        $guestItems = CustomerProductList::where('type', 'favorite')
            ->whereNull('customer_id')
            ->where('session_id', $sessionId)
            ->get();
 
        foreach ($guestItems as $item) {
            $alreadyFavorited = CustomerProductList::where('type', 'favorite')
                ->where('customer_id', $customer->id)
                ->where('product_id', $item->product_id)
                ->exists();
 
            if ($alreadyFavorited) {
                $item->delete();
            } else {
                $item->update(['customer_id' => $customer->id, 'session_id' => null]);
            }
        }
    }
 
    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
 
        return redirect()->route('home');
    }
 
    /* -----------------------------------------------------------------
     |  هلپرها
     | -----------------------------------------------------------------
     */
 
    private function cooldownKey(string $phone): string
    {
        return 'otp-cooldown:' . $phone;
    }
 
    private function wrongKey(string $phone): string
    {
        return 'otp-wrong:' . $phone;
    }
 
    /**
     * کد را قبل از ذخیره رمز می‌کند تا اگر دیتابیس لو رفت، کدهای معتبر دیده نشوند.
     * شماره هم در رمزکردن دخیل است، پس کدِ یک شماره برای شماره‌ی دیگر معتبر نیست.
     */
    private function hashCode(string $phone, string $code): string
    {
        return hash_hmac('sha256', $phone . '|' . $code, (string) config('app.key'));
    }
 
    /**
     * ارقام فارسی و عربی را لاتین می‌کند؛ $digitsOnly باشد، هر چیز غیر از رقم را هم حذف می‌کند.
     */
    private function normalizeDigits($value, bool $digitsOnly = false): string
    {
        $text = strtr((string) $value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
 
        return $digitsOnly ? preg_replace('/[^0-9]/', '', $text) : $text;
    }
 
    /**
     * «+98 912 123 4567»، «۰۹۱۲۱۲۳۴۵۶۷» و «9121234567» همه به 09121234567 تبدیل می‌شوند.
     */
    private function normalizePhone($value): string
    {
        $digits = $this->normalizeDigits($value, true);
 
        if (strpos($digits, '0098') === 0) {
            $digits = '0' . substr($digits, 4);
        } elseif (strpos($digits, '98') === 0 && strlen($digits) === 12) {
            $digits = '0' . substr($digits, 2);
        } elseif (strlen($digits) === 10 && strpos($digits, '9') === 0) {
            $digits = '0' . $digits;
        }
 
        return $digits;
    }
}
 