<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /** حداکثر تلاش ناموفق برای هر ترکیب «ایمیل + IP» قبل از قفل موقت */
    private const MAX_ATTEMPTS = 5;

    /** مدت قفل (ثانیه) */
    private const LOCK_SECONDS = 300;

    public function showLoginForm()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.ecommerce.dashboard');
        }

        return view('admin.authentications.auth-login-basic');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        // جلوگیری از حدس زدن رمز با تلاش‌های پشت‌سرهم (brute force)
        $key = 'admin-login:' . Str::lower($credentials['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            return back()->withErrors([
                'email' => 'تلاش‌های ناموفق زیاد بود. ' . ceil($seconds / 60) . ' دقیقه‌ی دیگر دوباره تلاش کنید.',
            ])->onlyInput('email');
        }

        if (Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($key);
            $request->session()->regenerate();

            return redirect()->route('admin.ecommerce.dashboard');
        }

        RateLimiter::hit($key, self::LOCK_SECONDS);

        // پیام عمداً کلی است: مشخص نمی‌کند ایمیل غلط بوده یا رمز
        return back()->withErrors([
            'email' => 'ایمیل یا رمز عبور اشتباه است.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
