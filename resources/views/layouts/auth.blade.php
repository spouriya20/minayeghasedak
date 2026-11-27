<!DOCTYPE html>
<html dir="rtl" lang="fa">
 
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    {{-- صفحه‌ی ورود نباید در نتایج گوگل بیاید --}}
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" href="{{ asset('assets/assets/photo/mark-perfume-favicon.png') }}" />
    {{-- فونت‌های اصلی از قبل لود می‌شن (همزمان با CSS) تا متن با فونت پیش‌فرض نپره --}}
    <link rel="preload" href="{{ asset('assets/assets/fonts/Vazirmatn-FD-Regular.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('assets/assets/fonts/Vazirmatn-FD-Bold.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('assets/assets/fonts/Vazirmatn-FD-ExtraBold.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/remixicon/remixicon.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/main.css') }}" />
    {{-- استاندارد فونت و دکمه‌ها (آخر از همه) --}}
    <link rel="stylesheet" href="{{ asset('assets/Css/ui-standard.css') }}" />
    @yield('styles')
    {{-- jQuery و main.js اینجا لازم نیستند: main.js کدِ اسلایدرهای صفحه‌های دیگر را اجرا می‌کند
         و چون Swiper اینجا لود نمی‌شود، فقط در کنسول خطا می‌ساخت --}}
    <title>@yield('title', 'مینا قاصدک')</title>
</head>
 
<body>
    @yield('content')
</body>
 
</html>
