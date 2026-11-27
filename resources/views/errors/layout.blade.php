{{--
    قالب مشترک همه‌ی صفحه‌های خطا (resources/views/errors/layout.blade.php).

    عمداً «مستقل» است و layouts.app را به ارث نمی‌برد:
      - هدر سایت از session (auth)، توکن CSRF و دیتابیس استفاده می‌کند. صفحه‌ی خطا باید حتی وقتی
        خودِ خطا از دیتابیس یا نشست آمده باشد درست نمایش داده شود، وگرنه خطا توی خطا می‌افتد.
      - برای آدرس‌هایی که اصلاً مسیر ندارند (۴۰۴)، نشست شروع نمی‌شود و auth() در هدر قدیمی خطا می‌داد.
    پس این‌جا فقط HTML ثابت، CSS و لینک‌های ساده با url() است.
--}}
@php
    // لوگو همیشه «لوگوی هدر» از تنظیمات است (SiteLogo خودش اگر دیتابیس در دسترس نبود لوگوی پیش‌فرض می‌دهد)
    $errorLogo = \App\Support\SiteLogo::path();
    // پوستر صفحه‌های خطا (پنل ادمین ← پوسترها)؛ اگر نبود یا دیتابیس در دسترس نبود، نقش اسلیمی پیش‌فرض
    $errorPoster = \App\Support\PosterSlots::poster('error_pages');
@endphp
<!DOCTYPE html>
<html dir="rtl" lang="fa">
 
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    {{-- صفحه‌ی خطا نباید در نتایج گوگل بیاید --}}
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" href="{{ asset('assets/assets/photo/mark-perfume-favicon.png') }}" />
    <link rel="stylesheet" href="{{ asset('assets/main.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/Css/errors-v2.css') }}" />
    {{-- استاندارد فونت و دکمه‌ها (آخر از همه) --}}
    <link rel="stylesheet" href="{{ asset('assets/Css/ui-standard.css') }}" />
    <title>@yield('title') | مینای قاصدک</title>
</head>
 
<body>
    <main class="er">
 
        <a href="{{ url('/') }}" class="er-brand">
            <span class="er-brand-box">
                <img src="{{ asset($errorLogo) }}" alt="">
            </span>
            <span class="er-brand-name">مینای قاصدک</span>
        </a>
 
        <section class="er-card">
 
            <!-- گنبد تزئینی (همان شکل کارت‌های سایت) -->
            @if ($errorPoster)
                <div class="er-dome has-poster">
                    <img src="{{ $errorPoster->url }}" alt="{{ $errorPoster->title }}" width="660" height="740" decoding="async">
                </div>
            @else
            <div class="er-dome" aria-hidden="true">
                <svg viewBox="0 0 300 300" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M60,220 C40,180 45,120 90,80 C120,55 165,50 190,70 C210,86 205,110 185,118 C165,126 150,112 155,95 C158,84 170,80 178,86" />
                    <path d="M178,86 C186,90 188,100 180,104 C174,107 168,102 170,96" />
                    <path d="M60,220 C30,215 10,195 15,165 C18,145 38,135 52,145 C64,153 62,168 50,172 C42,175 35,169 37,161" />
                    <path d="M95,130 C85,120 85,105 98,98 C108,93 118,100 116,112 C114,122 102,126 95,130 Z" />
                    <path d="M130,150 C118,145 112,132 122,122 C130,114 142,118 142,130 C142,140 138,146 130,150 Z" />
                    <path d="M45,190 C33,187 26,175 34,164 C41,155 53,158 54,169 C55,178 51,185 45,190 Z" />
                    <g transform="translate(20,155)">
                        <path d="M0,-10 C4,-6 4,4 0,10 C-4,4 -4,-6 0,-10 Z" />
                        <path d="M0,-10 C4,-6 4,4 0,10 C-4,4 -4,-6 0,-10 Z" transform="rotate(72)" />
                        <path d="M0,-10 C4,-6 4,4 0,10 C-4,4 -4,-6 0,-10 Z" transform="rotate(144)" />
                        <path d="M0,-10 C4,-6 4,4 0,10 C-4,4 -4,-6 0,-10 Z" transform="rotate(216)" />
                        <path d="M0,-10 C4,-6 4,4 0,10 C-4,4 -4,-6 0,-10 Z" transform="rotate(288)" />
                        <circle cx="0" cy="0" r="3" />
                    </g>
                    <circle cx="220" cy="60" r="2" />
                    <circle cx="235" cy="80" r="1.6" />
                    <circle cx="205" cy="45" r="1.6" />
                </svg>
            </div>
            @endif
 
            <p class="er-code" dir="ltr">@yield('code')</p>
            <h1 class="er-title">@yield('heading')</h1>
            <p class="er-text">@yield('message')</p>
 
            @yield('extra')
 
            <div class="er-actions">
                <a href="{{ url('/') }}" class="er-btn">بازگشت به صفحه‌ی اصلی</a>
                @hasSection('secondary')
                    @yield('secondary')
                @else
                    <a href="{{ url('/shop') }}" class="er-btn er-btn-ghost">مشاهده‌ی فروشگاه</a>
                @endif
            </div>
 
            @hasSection('hide-links')
            @else
                <nav class="er-links" aria-label="پیوندهای مفید">
                    <a href="{{ url('/shop') }}">فروشگاه</a>
                    <a href="{{ url('/blogs') }}">مقالات</a>
                    <a href="{{ url('/contactus') }}">تماس با ما</a>
                    <a href="{{ url('/rule') }}">قوانین خرید</a>
                </nav>
            @endif
 
        </section>
    </main>
</body>
 
</html>
