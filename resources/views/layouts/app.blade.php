@php
    // لینک «هدیه» در منو فقط وقتی صفحه‌ی هدیه در پنل ادمین فعال باشد نشان داده می‌شود
    $giftNavLabel = \App\Support\GiftSettings::pageEnabled() ? \App\Support\GiftSettings::get('nav_label') : null;
@endphp
<!DOCTYPE html>
<html dir="rtl" lang="fa">
 
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ \App\Support\SiteLogo::url() }}" />
    <link rel="apple-touch-icon" href="{{ \App\Support\SiteLogo::url() }}" />
    {{-- فونت‌های اصلی از قبل لود می‌شن (همزمان با CSS) تا متن با فونت پیش‌فرض نپره --}}
    <link rel="preload" href="{{ asset('assets/assets/fonts/Vazirmatn-FD-Regular.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('assets/assets/fonts/Vazirmatn-FD-Bold.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('assets/assets/fonts/Vazirmatn-FD-ExtraBold.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/swiper/swiper-bundle.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/remixicon/remixicon.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/Css/header-v2.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/Css/header-account.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/Css/design-v2.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/main.css') }}" />
    {{-- فوتر جدید: آخر از همه‌ی استایل‌های سراسری لود می‌شود تا روی قاعده‌های قدیمی .site-footer بنشیند --}}
    <link rel="stylesheet" href="{{ asset('assets/Css/footer-v3.css') }}" />
    {{-- سبد خرید، تسویه‌حساب و پیام‌های شناور --}}
    <link rel="stylesheet" href="{{ asset('assets/Css/cart-v2.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/Css/gift-v2.css') }}" />
    {{-- استاندارد فونت و دکمه‌ها + پنل جستجو + کلیدهای صفحه‌کلید (آخر از همه تا روی بقیه بنشیند) --}}
    <link rel="stylesheet" href="{{ asset('assets/Css/ui-standard.css') }}" />
    @yield('styles')
    {{-- تنظیمات سبد خرید برای cart.js: فقط آدرس‌ها و توکن امنیتی (هیچ قیمتی اینجا نیست) --}}
    <script>
      window.MQ_CART = {
        csrf: @json(csrf_token()),
        urls: {
          summary:  @json(route('cart.summary')),
          add:      @json(route('cart.add')),
          update:   @json(url('/cart/items/:id')),
          remove:   @json(url('/cart/items/:id')),
          cart:     @json(route('cart')),
          checkout: @json(route('checkout')),
          shop:     @json(route('shop')),
          rule:     @json(route('rule'))
        }
      };
      // آدرس‌های جستجو برای site-keys.js
      window.MQ_SEARCH = {
        suggest: @json(route('search.suggest')),
        shop:    @json(route('shop'))
      };
    </script>
    <script src="{{ asset('assets/jquery/jquery.min.js') }}" defer></script>
    <script src="{{ asset('assets/swiper/swiper-bundle.min.js') }}" defer></script>
    <script src="{{ asset('assets/main.js') }}" defer></script>
    <script src="{{ asset('assets/js/cart.js') }}" defer></script>
    <script src="{{ asset('assets/js/site-keys.js') }}" defer></script>
    <title>@yield('title', 'مینا قاصدک')</title>
    {{-- سئو: معرفی کسب‌وکار برای گوگل (نام، لوگو، تلفن، ایمیل، نشانی، شبکه‌های اجتماعی) فقط در صفحه‌ی اصلی و تماس با ما --}}
    @if (request()->routeIs('home', 'contactus'))
        @php
            $orgPhone = preg_replace('/\D+/', '', (string) ($storeSettings['phone'] ?? ''));
            if ($orgPhone !== '' && str_starts_with($orgPhone, '0')) {
                $orgPhone = '+98' . substr($orgPhone, 1);
            }
            $orgPhone = preg_match('/^\+98[0-9]{9,11}$/', $orgPhone) ? $orgPhone : null;

            // لینک شبکه‌ی اجتماعی فقط وقتی معتبر است که بیشتر از آدرس خالی سایت باشد (نه https://www.instagram.com ی پیش‌فرض)
            $orgReal = function ($url) {
                $parts = parse_url((string) $url);
                return ! empty($parts['host']) && trim($parts['path'] ?? '', '/') !== '';
            };
            $orgSame = array_values(array_filter([
                $storeSettings['social_instagram'] ?? null,
                $storeSettings['social_telegram'] ?? null,
                $storeSettings['social_eitaa'] ?? null,
                $storeSettings['social_linkedin'] ?? null,
            ], $orgReal));

            $orgSchema = array_filter([
                '@context'  => 'https://schema.org',
                '@type'     => 'Organization',
                'name'      => $storeSettings['name'] ?? null,
                'url'       => url('/'),
                'logo'      => asset($storeSettings['logo']),
                'telephone' => $orgPhone,
                'email'     => filled($storeSettings['email'] ?? null) ? $storeSettings['email'] : null,
                'address'   => filled($storeSettings['address'] ?? null)
                    ? ['@type' => 'PostalAddress', 'streetAddress' => $storeSettings['address'], 'addressCountry' => 'IR']
                    : null,
                'sameAs'    => $orgSame ?: null,
            ]);
        @endphp
        <script type="application/ld+json">{!! json_encode($orgSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
</head>
<body>
    {{-- لینک «پرش به محتوا» برای کاربران صفحه‌کلید (با اولین Tab دیده می‌شود) --}}
    <a href="#mq-main" class="mq-skip">پرش به محتوای صفحه</a>

    @php
        // کاربر واردشده (یا null برای مهمان): برای دکمه‌ی «ورود / ثبت‌نام» یا منوی «حساب کاربری» در هدر
        $headerUser    = auth('web')->user();
        $headerName    = $headerUser && filled($headerUser->name) ? $headerUser->name : null;
        // عکس فقط وقتی نشان داده می‌شود که فایلش واقعاً روی دیسک باشد؛ وگرنه حرف اول نام (یا آیکن)
        $headerAvatar  = $headerUser && filled($headerUser->avatar) && is_file(public_path($headerUser->avatar))
            ? asset($headerUser->avatar)
            : null;
        $headerInitial = $headerName ? mb_substr($headerName, 0, 1) : null;

        // تعداد اقلام سبد خرید برای نشانگر هدر (قیمت و جزئیات با JS و از سرور گرفته می‌شود)
        $cartCount = app(\App\Services\CartService::class)->count();
    @endphp
 
    <!-- Header Part  -->
    <header>
 
        <!-- Desktop Header -->
        <div class="site-header" id="site-header">
            <div class="site-header-row">
 
                <!-- لوگو: کادر گرد لوگو + اسم برند + شعار (طبق طرح فیگما) -->
                <a href="{{ route('home') }}" class="site-header-logo a-unset">
                    <span class="site-header-logo-box">
                        <img src="{{ asset($storeSettings['logo']) }}" alt="لوگو مینای قاصدک">
                    </span>
                    <span class="site-header-brand">
                        <span class="site-header-brand-name">مینای قاصدک</span>
                        <span class="site-header-brand-slogan">به زیبایی گل، به ظرافت قاصدک</span>
                    </span>
                </a>
 
                <!-- ناوبری مرکزی -->
                <ul class="site-nav">
                    <li>
                        <a href="{{ route('home') }}" class="site-nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}">خانه</a>
                    </li>
                    <li class="site-nav-categories">
                        {{-- دکمه (نه span): با Tab فوکوس می‌گیرد، با Enter/فلش پایین باز می‌شود --}}
                        <button type="button" class="site-nav-categories-trigger" aria-haspopup="true" aria-expanded="false">
                            دسته‌بندی‌ها
                            <i class="ri-arrow-down-s-line"></i>
                        </button>
 
                        <!-- مگامنو: شبکه‌ی چندستونه، همه‌ی دسته‌ها یک‌جا -->
                        <div class="site-megamenu">
                            @foreach ($menuCategories as $topCategory)
                                <div>
                                    <a href="{{ route('category.show', $topCategory->slug) }}" class="site-megamenu-col-title">
                                        {{ $topCategory->name }}
                                    </a>
                                    @foreach ($topCategory->children as $group)
                                        <a href="{{ route('category.show', $group->slug) }}" class="site-megamenu-item">
                                            {{ $group->name }}
                                        </a>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </li>
                    <li>
                        <a href="{{ route('shop') }}" class="site-nav-link {{ request()->routeIs('shop', 'category.show', 'product-detail') ? 'is-active' : '' }}">فروشگاه</a>
                    </li>
                    @if ($giftNavLabel)
                    <li>
                        <a href="{{ route('gift') }}" class="site-nav-link {{ request()->routeIs('gift') ? 'is-active' : '' }}">{{ $giftNavLabel }}</a>
                    </li>
                    @endif
                    <li>
                        <a href="{{ route('blogs') }}" class="site-nav-link {{ request()->routeIs('blogs', 'blog-detail') ? 'is-active' : '' }}">مقالات</a>
                    </li>
                    <li>
                        <a href="{{ route('rule') }}" class="site-nav-link {{ request()->routeIs('rule') ? 'is-active' : '' }}">قوانین خرید</a>
                    </li>
                    <li>
                        <a href="{{ route('contactus') }}" class="site-nav-link {{ request()->routeIs('contactus') ? 'is-active' : '' }}">تماس با ما</a>
                    </li>
                    <li>
                        <a href="{{ route('aboutus') }}" class="site-nav-link {{ request()->routeIs('aboutus') ? 'is-active' : '' }}">درباره ما</a>
                    </li>
                </ul>
 
                <!-- آیکون‌های سمت دیگر -->
                <div class="site-header-actions">
 
                    <!-- جستجو: فقط یک دکمه؛ خود پنل جستجو بیرون از هدر و به‌صورت لایه‌ی شناور باز می‌شود
                         (پایین همین فایل)، پس باز شدنش هیچ‌وقت ردیف هدر را کش نمی‌دهد یا به‌هم نمی‌ریزد -->
                    <button type="button" class="site-header-icon-btn" id="site-search-toggle" data-open-search aria-label="جستجو" title="جستجو ( / )">
                        <i class="ri-search-2-line"></i>
                    </button>
 
                    <!-- علاقه‌مندی -->
                    <a href="{{ route('favorites') }}" class="site-header-icon-btn favorite-count-wrapper">
                        <i class="ri-heart-line"></i>
                        @if ($favoriteCount > 0)
                            <span class="site-header-badge favorite-count-number">{{ $favoriteCount }}</span>
                        @else
                            <span class="site-header-badge favorite-count-number" style="display:none;">{{ $favoriteCount }}</span>
                        @endif
                    </a>
 
                    <!-- سبد خرید -->
                    <div id="open-cart" class="site-header-icon-btn site-header-cart-btn" style="cursor:pointer;" role="button" tabindex="0" aria-label="سبد خرید">
                        <i class="ri-shopping-bag-3-line"></i>
                        <span class="site-header-badge" data-cart-count style="{{ $cartCount > 0 ? '' : 'display:none;' }}">{{ $cartCount }}</span>
                    </div>
 
                    <!-- حساب کاربری: مهمان دکمه‌ی «ورود / ثبت‌نام» می‌بیند، کاربر واردشده منوی «حساب کاربری» -->
                    <div class="site-account" id="site-account">
                        @if ($headerUser)
                            <button type="button" class="site-account-btn" id="open-account" aria-haspopup="true" aria-expanded="false" aria-controls="header-account-drop">
                                <span class="site-account-avatar">
                                    @if ($headerAvatar)
                                        <img src="{{ $headerAvatar }}" alt="">
                                    @elseif ($headerInitial)
                                        {{ $headerInitial }}
                                    @else
                                        <i class="ri-user-3-line"></i>
                                    @endif
                                </span>
                                <span class="site-account-label">حساب کاربری</span>
                                <i class="ri-arrow-down-s-line"></i>
                            </button>
                            <div class="site-account-drop" id="header-account-drop">
                                <div class="site-account-drop-head">
                                    <span class="site-account-drop-name">{{ $headerName ?? 'کاربر مینای قاصدک' }}</span>
                                    <span class="site-account-drop-phone" dir="ltr">{{ $headerUser->phone }}</span>
                                </div>
                                <a href="{{ route('dashboard') }}">داشبورد <i class="ri-arrow-left-s-line"></i></a>
                                <a href="{{ route('panel-order') }}">سفارش‌ها <i class="ri-arrow-left-s-line"></i></a>
                                <a href="{{ route('panel-favorite') }}">علاقه‌مندی‌ها <i class="ri-arrow-left-s-line"></i></a>
                                <a href="{{ route('panel-comment') }}">دیدگاه‌ها <i class="ri-arrow-left-s-line"></i></a>
                                <a href="{{ route('panel-address') }}">آدرس‌ها <i class="ri-arrow-left-s-line"></i></a>
                                <a href="{{ route('panel-user-info') }}">اطلاعات حساب <i class="ri-arrow-left-s-line"></i></a>
                                <hr>
                                {{-- خروج واقعی: درخواست POST با توکن امنیتی --}}
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="site-account-logout">
                                        خروج از حساب کاربری <i class="ri-logout-box-r-line"></i>
                                    </button>
                                </form>
                            </div>
                        @else
                            <a href="{{ route('login') }}" class="site-login-btn">
                                <i class="ri-user-3-line"></i>
                                <span>ورود / ثبت‌نام</span>
                            </a>
                        @endif
                    </div>
 
                </div>
 
            </div>
        </div>
 
        <!-- Mobile Header -->
        <div class="mobile-site-header">
            <button type="button" class="site-header-icon-btn" id="mobile-nav-open" aria-label="منو">
                <i class="ri-menu-line"></i>
            </button>
 
            <!-- لوگوی موبایل: همون کادر + اسم برند + شعار، کوچک‌تر -->
            <a href="{{ route('home') }}" class="mobile-site-header-logo a-unset">
                <span class="site-header-logo-box">
                    <img src="{{ asset($storeSettings['logo']) }}" alt="لوگو مینای قاصدک">
                </span>
                <span class="site-header-brand">
                    <span class="site-header-brand-name">مینای قاصدک</span>
                    <span class="site-header-brand-slogan">به زیبایی گل، به ظرافت قاصدک</span>
                </span>
            </a>
 
            <div class="mobile-site-header-actions">
                <button type="button" class="site-header-icon-btn" data-open-search aria-label="جستجو">
                    <i class="ri-search-2-line"></i>
                </button>
                <a href="{{ route('favorites') }}" class="site-header-icon-btn favorite-count-wrapper">
                    <i class="ri-heart-line"></i>
                    <span class="site-header-badge favorite-count-number" style="{{ $favoriteCount > 0 ? '' : 'display:none;' }}">{{ $favoriteCount }}</span>
                </a>
                <div id="open-cart-mobile" class="site-header-icon-btn site-header-cart-btn" style="cursor:pointer;" role="button" tabindex="0" aria-label="سبد خرید">
                    <i class="ri-shopping-bag-3-line"></i>
                    <span class="site-header-badge" data-cart-count style="{{ $cartCount > 0 ? '' : 'display:none;' }}">{{ $cartCount }}</span>
                </div>
                {{-- حساب: مهمان آیکن ورود، کاربر واردشده آواتارش (هر دو به صفحه‌ی مقصدشان می‌روند) --}}
                @if ($headerUser)
                    <a href="{{ route('dashboard') }}" class="site-header-icon-btn" aria-label="حساب کاربری">
                        <span class="site-account-avatar">
                            @if ($headerAvatar)
                                <img src="{{ $headerAvatar }}" alt="">
                            @elseif ($headerInitial)
                                {{ $headerInitial }}
                            @else
                                <i class="ri-user-3-line"></i>
                            @endif
                        </span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="site-header-icon-btn" aria-label="ورود / ثبت‌نام">
                        <i class="ri-user-3-line"></i>
                    </a>
                @endif
            </div>
        </div>
 
        <!-- Mobile Nav Drawer -->
        <div class="mobile-nav-drawer" id="mobile-nav-drawer">
            <div class="mobile-nav-drawer-overlay" id="mobile-nav-overlay"></div>
            <div class="mobile-nav-drawer-panel">
                <button type="button" class="mobile-nav-drawer-close" id="mobile-nav-close">&times;</button>
 
                {{-- بالای کشو: مهمان دکمه‌ی ورود، کاربر واردشده کارت حساب کاربری --}}
                @if ($headerUser)
                    <a href="{{ route('dashboard') }}" class="mobile-nav-account">
                        <span class="site-account-avatar">
                            @if ($headerAvatar)
                                <img src="{{ $headerAvatar }}" alt="">
                            @elseif ($headerInitial)
                                {{ $headerInitial }}
                            @else
                                <i class="ri-user-3-line"></i>
                            @endif
                        </span>
                        <span class="mobile-nav-account-text">
                            <strong>{{ $headerName ?? 'کاربر مینای قاصدک' }}</strong>
                            <small>مشاهده‌ی حساب کاربری</small>
                        </span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="mobile-nav-login">
                        <i class="ri-user-3-line"></i>
                        ورود / ثبت‌نام
                    </a>
                @endif
 
                <form class="mobile-nav-search" method="GET" action="{{ route('shop') }}" role="search">
                    <i class="ri-search-2-line"></i>
                    <input type="search" name="q" id="open-search-drop-mobile" maxlength="60" placeholder="جستجوی محصول..." enterkeyhint="search">
                </form>
 
                <a href="{{ route('home') }}" class="mobile-nav-link">خانه</a>
                <a href="{{ route('shop') }}" class="mobile-nav-link">فروشگاه</a>
                @if ($giftNavLabel)
                    <a href="{{ route('gift') }}" class="mobile-nav-link">{{ $giftNavLabel }}</a>
                @endif
 
                @foreach ($menuCategories as $topCategory)
                    <button type="button" class="mobile-nav-accordion-btn" data-target="mobile-cat-{{ $topCategory->id }}">
                        {{ $topCategory->name }}
                        <i class="ri-arrow-down-s-line"></i>
                    </button>
                    <div class="mobile-nav-accordion-panel" id="mobile-cat-{{ $topCategory->id }}">
                        @foreach ($topCategory->children as $group)
                            <a href="{{ route('category.show', $group->slug) }}">{{ $group->name }}</a>
                        @endforeach
                    </div>
                @endforeach
 
                <a href="{{ route('blogs') }}" class="mobile-nav-link">مقالات</a>
                <a href="{{ route('rule') }}" class="mobile-nav-link">قوانین خرید</a>
                <a href="{{ route('contactus') }}" class="mobile-nav-link">تماس با ما</a>
                <a href="{{ route('aboutus') }}" class="mobile-nav-link">درباره ما</a>
 
                <div class="mobile-nav-social">
                    <a href="{{ $storeSettings['social_instagram'] }}" target="_blank" rel="noopener"><i class="ri-instagram-line"></i></a>
                    <a href="{{ $storeSettings['social_whatsapp'] }}" target="_blank" rel="noopener"><i class="ri-whatsapp-line"></i></a>
                    <a href="{{ $storeSettings['social_linkedin'] }}" target="_blank" rel="noopener"><i class="ri-linkedin-line"></i></a>
                </div>
 
                @if ($headerUser)
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="mobile-nav-logout">خروج از حساب</button>
                    </form>
                @endif
            </div>
        </div>
 
        <!-- Header Cart Canvas: محتوای واقعی را cart.js از سرور می‌گیرد و اینجا می‌چیند -->
        <div id="cart-canvas" class="header-cart-canvas">
            <div class="inner-layout">
 
                <!-- First Part -->
                <div class="header-cart-first-part">
                    <span id="mq-cart-title">سبد خرید</span>
                    <i id="close-cart-canvas" class="ri-close-line" role="button" tabindex="0" aria-label="بستن"></i>
                </div>
 
                <!-- Product Part -->
                <div class="product-part" id="mq-cart-items">
                    <div class="mq-cart-empty"><p>در حال بارگذاری…</p></div>
                </div>
 
                <!-- Cart Payment -->
                <div class="cart-payment" id="mq-cart-footer" style="display:none;">
                    <p class="mq-cart-total-line"><span>جمع اقلام:</span> <strong id="mq-cart-total">0 تومان</strong></p>
                    <div class="button-layout">
                        <a class="a-unset" href="{{ route('checkout') }}">
                            <button type="button">ثبت سفارش </button>
                        </a>
                        <a href="{{ route('cart') }}" class="a-unset">
                            <button type="button">مشاهده سبد خرید</button>
                        </a>
                    </div>
                </div>
 
            </div>
        </div>
 
        <!-- Header Cart Overlay -->
        <div id="cart-overlay" class="header-cart-overlay">
 
        </div>
 
    </header>
 
    {{-- پنل جستجو: لایه‌ی شناور روی صفحه (position: fixed)، بیرون از هدر.
         Enter → صفحه‌ی همه‌ی نتیجه‌ها (/shop?q=...) ، ↑ ↓ بین نتیجه‌های زنده ، Esc بستن.
         شناسه‌های open-search-drop / search-drop-content / search-drop-results عمداً همان قبلی‌اند. --}}
    <div class="mq-search-backdrop" id="mq-search-backdrop" hidden></div>
    <div class="mq-search" id="mq-search" role="dialog" aria-modal="true" aria-label="جستجوی آثار" hidden>
        <div class="mq-search-inner">
            <form class="mq-search-form" id="mq-search-form" method="GET" action="{{ route('shop') }}" role="search" autocomplete="off">
                <i class="ri-search-2-line mq-search-ic" aria-hidden="true"></i>
                <input type="search" name="q" id="open-search-drop" class="mq-search-input" maxlength="60"
                       placeholder="جستجوی اثر..." aria-label="جستجوی اثر" aria-controls="search-drop-results"
                       aria-autocomplete="list" aria-expanded="false" role="combobox" enterkeyhint="search">
                <button type="submit" class="mq-search-submit">جستجو</button>
                <button type="button" class="mq-search-close" id="mq-search-close" aria-label="بستن جستجو"><i class="ri-close-line"></i></button>
            </form>
            <div class="mq-search-drop" id="search-drop-content">
                <div id="search-drop-results" role="listbox" aria-label="نتیجه‌های جستجو"></div>
            </div>
            <p class="mq-search-hint">با ↑ ↓ بین نتیجه‌ها حرکت کنید، با Enter باز کنید، با Esc ببندید.</p>
        </div>
    </div>

    @yield('content')
 
    {{-- اطلاعات تماس و شبکه‌های اجتماعی: یک‌بار اینجا حساب می‌شود و هم فوتر هم دکمه‌ی شناور پشتیبانی از آن استفاده می‌کنند.
         هر راه ارتباطی که تنظیم نشده باشد نشان داده نمی‌شود. --}}
    @php
        $waUrl        = \App\Support\WhatsApp::normalize($storeSettings['social_whatsapp'] ?? null);
        $waPrefix     = \App\Support\WhatsApp::textPrefix($storeSettings['social_whatsapp'] ?? null);
        // اگه composer هنوز کلید social_eitaa رو نمی‌فرسته (یعنی فایل StoreSettingsComposer.php جدید
        // جایگزین نشده)، آیدی پیش‌فرض فروشگاه استفاده می‌شه تا گزینه‌ی ایتا حداقل نمایش داده بشه
        $eitaaUrl     = array_key_exists('social_eitaa', $storeSettings)
            ? \App\Support\Eitaa::url($storeSettings['social_eitaa'])
            : 'https://eitaa.com/Minayeghasedak';
        // تلگرام: فقط وقتی نشون داده می‌شه که ادمین آیدی‌ش رو توی تنظیمات وارد کرده باشه
        $telegramUrl  = \App\Support\Telegram::url($storeSettings['social_telegram'] ?? null);
        $supportPhone = trim((string) ($storeSettings['phone'] ?? ''));
 
        // محتوای فوتر که از پنل ادمین (تنظیمات ← فوتر سایت) می‌آید: نماد اینماد و معرفی طراح سایت
        $enamad   = \App\Support\FooterContent::enamad();
        $designer = \App\Support\FooterContent::designer();
 
        // لینک معتبر؟ (خالی یا فقط «#» یعنی هنوز تنظیم نشده)
        $isRealLink = function ($value) {
            return filled($value) && trim((string) $value) !== '#';
        };
    @endphp
 
    <!-- Footer Part  -->
    <footer class="site-footer mq-footer">
 
        <div class="mq-footer-inner">
 
            <!-- ستون برند: لوگو داخل باکس + نام با فونت سنتی + متن کوتاه + شبکه‌های اجتماعی -->
            <div class="mq-footer-brand">
                <a href="{{ route('home') }}" class="mq-footer-logo" aria-label="مینای قاصدک">
                    <span class="mq-footer-logo-box">
                        <img src="{{ asset($storeSettings['logo']) }}" alt="لوگو مینای قاصدک">
                    </span>
                    <span class="mq-footer-brand-name">صنایع دستی مینای قاصدک</span>
                </a>
 
                <p class="mq-footer-about">{{ trim($storeSettings['about_text_1'] . ' ' . $storeSettings['about_text_2']) }}</p>
 
                <div class="mq-footer-social">
                    @if ($isRealLink($storeSettings['social_instagram'] ?? null))
                        <a class="mq-footer-social-btn" href="{{ $storeSettings['social_instagram'] }}" target="_blank" rel="noopener" aria-label="اینستاگرام" title="اینستاگرام"><i class="ri-instagram-line"></i></a>
                    @endif
                    @if ($waUrl)
                        <a class="mq-footer-social-btn" href="{{ $waUrl }}" target="_blank" rel="noopener" aria-label="واتساپ" title="واتساپ"><i class="ri-whatsapp-line"></i></a>
                    @endif
                    @if ($telegramUrl)
                        <a class="mq-footer-social-btn" href="{{ $telegramUrl }}" target="_blank" rel="noopener" aria-label="تلگرام" title="تلگرام"><i class="ri-telegram-line"></i></a>
                    @endif
                    @if ($eitaaUrl)
                        <a class="mq-footer-social-btn" href="{{ $eitaaUrl }}" target="_blank" rel="noopener" aria-label="ایتا" title="ایتا">@include('partials.icon-eitaa')</a>
                    @endif
                    @if ($isRealLink($storeSettings['social_linkedin'] ?? null))
                        <a class="mq-footer-social-btn" href="{{ $storeSettings['social_linkedin'] }}" target="_blank" rel="noopener" aria-label="لینکدین" title="لینکدین"><i class="ri-linkedin-line"></i></a>
                    @endif
                </div>
            </div>
 
            <!-- لینک‌های مفید -->
            <nav class="mq-footer-col" aria-label="لینک‌های مفید">
                <p class="mq-footer-heading">لینک‌های مفید</p>
                <div class="mq-footer-links">
                    <a class="mq-footer-link" href="{{ route('home') }}">خانه</a>
                    <a class="mq-footer-link" href="{{ route('shop') }}">فروشگاه</a>
                    @if ($giftNavLabel)
                        <a class="mq-footer-link" href="{{ route('gift') }}">{{ $giftNavLabel }}</a>
                    @endif
                    <a class="mq-footer-link" href="{{ route('blogs') }}">مقالات</a>
                    <a class="mq-footer-link" href="{{ route('contactus') }}">تماس با ما</a>
                    <a class="mq-footer-link" href="{{ route('aboutus') }}">درباره ما</a>
                    <a class="mq-footer-link" href="{{ route('rule') }}">قوانین و شرایط خرید</a>
                </div>
            </nav>
 
            <!-- اطلاعات تماس -->
            <div class="mq-footer-col">
                <p class="mq-footer-heading">تماس با ما</p>
                <div class="mq-footer-contact">
                    @if (filled($storeSettings['phone'] ?? null))
                        <a class="mq-footer-contact-item" href="tel:{{ $storeSettings['phone'] }}">
                            <span class="mq-footer-contact-ic"><i class="ri-phone-line"></i></span>
                            <span dir="ltr">{{ $storeSettings['phone'] }}</span>
                        </a>
                    @endif
                    @if (filled($storeSettings['email'] ?? null))
                        <a class="mq-footer-contact-item" href="mailto:{{ $storeSettings['email'] }}">
                            <span class="mq-footer-contact-ic"><i class="ri-mail-line"></i></span>
                            <span dir="ltr">{{ $storeSettings['email'] }}</span>
                        </a>
                    @endif
                    @if (filled($storeSettings['address'] ?? null))
                        <a class="mq-footer-contact-item" target="_blank" rel="noopener"
                           href="{{ $storeSettings['map_url'] ?? ('https://www.google.com/maps/search/?api=1&query=' . urlencode($storeSettings['address'])) }}">
                            <span class="mq-footer-contact-ic"><i class="ri-map-pin-line"></i></span>
                            <span>{{ $storeSettings['address'] }}</span>
                        </a>
                    @endif
                </div>
            </div>
 
            <!-- نمادها: اینماد واقعی (لینک از پنل ادمین) و مجوزها -->
            @if ($enamad || filled($storeSettings['license_image_1'] ?? null) || filled($storeSettings['license_image_2'] ?? null))
                <div class="mq-footer-col mq-footer-col-badges">
                    <p class="mq-footer-heading">نمادها و مجوزها</p>
                    <div class="mq-footer-badges">
                        @if ($enamad)
                            {{-- نماد واقعی اینماد: همان لینک و تصویری که اینماد برای سایت شما ساخته. اگر تصویر
                                 بارگذاری نشود (مثلاً روی سیستم خودتان)، نوشته‌ی جایگزین نشان داده می‌شود --}}
                            <a class="mq-footer-badge" href="{{ $enamad['link'] }}" target="_blank" rel="noopener" referrerpolicy="origin" title="نماد اعتماد الکترونیکی">
                                <img src="{{ $enamad['logo'] }}" alt="نماد اعتماد الکترونیکی" referrerpolicy="origin" loading="lazy" data-badge-img>
                                <span class="mq-footer-badge-fallback">نماد اعتماد<br>الکترونیکی</span>
                            </a>
                        @elseif (filled($storeSettings['license_image_1'] ?? null))
                            <span class="mq-footer-badge">
                                <img src="{{ asset($storeSettings['license_image_1']) }}" alt="نماد مجوز" loading="lazy">
                            </span>
                        @endif
 
                        @if (filled($storeSettings['license_image_2'] ?? null))
                            <span class="mq-footer-badge">
                                <img src="{{ asset($storeSettings['license_image_2']) }}" alt="نماد مجوز" loading="lazy">
                            </span>
                        @endif
                    </div>
                </div>
            @endif
 
        </div>
 
        <!-- نوار پایین: کپی‌رایت + طراح سایت (از پنل ادمین) -->
        <div class="mq-footer-bottom">
            <div class="mq-footer-bottom-inner">
                <div class="mq-footer-copyright">{{ $storeSettings['copyright'] }}</div>
 
                @if ($designer)
                    <div class="mq-footer-designer">
                        <span>{{ $designer['label'] }}</span>
                        @if ($designer['url'])
                            <a class="mq-footer-designer-link" href="{{ $designer['url'] }}" target="_blank" rel="noopener">
                                @if (str_contains($designer['url'], 't.me/') || str_contains($designer['url'], 'telegram.me/'))
                                    <i class="ri-telegram-line"></i>
                                @endif
                                {{ $designer['name'] }}
                            </a>
                        @else
                            <span class="mq-footer-designer-name">{{ $designer['name'] }}</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </footer>
 
    {{-- پشتیبانی (دکمه‌ی شناور): اطلاعات تماس از تنظیمات فروشگاه. هر راه ارتباطی که تنظیم نشده باشه
         نشون داده نمی‌شه، و اگه هیچ‌کدوم تنظیم نشده باشه کل دکمه ساخته نمی‌شه --}}
    @if ($waUrl || $telegramUrl || $eitaaUrl || $supportPhone)
        <div id="mq-contact" hidden
             data-wa-url="{{ $waUrl }}"
             data-wa-prefix="{{ $waPrefix }}"
             data-telegram-url="{{ $telegramUrl }}"
             data-eitaa-url="{{ $eitaaUrl }}"
             data-phone="{{ $supportPhone }}"></div>
 
        {{-- این تابع قبل از همه‌ی اسکریپت‌های صفحه (از جمله صفحه‌ی محصول) در دسترسه --}}
        <script>
          window.mqWhatsAppLink = function (text) {
              var el = document.getElementById('mq-contact');
              if (!el) return '';
              var prefix = el.dataset.waPrefix;
              var url = el.dataset.waUrl;
              if (prefix) return prefix + encodeURIComponent(text);
              return url || '';
          };
        </script>
 
        <div class="support-widget" id="support-widget">
            <div class="support-panel" id="support-panel" hidden>
                <div class="support-head">
                    <span class="support-head-seal">ق</span>
                    <div class="support-head-text">
                        <p class="support-head-title">ارتباط با پشتیبانی</p>
                        @if ($supportPhone)
                            <p class="support-head-phone">{{ $supportPhone }}</p>
                        @endif
                    </div>
                    <button type="button" class="support-close" id="support-close" aria-label="بستن">
                        <i class="ri-close-line"></i>
                    </button>
                </div>
 
                <div class="support-body">
                    <p class="support-sub">برای راهنمایی و خرید، یکی از روش‌های زیر را انتخاب کنید.</p>
 
                    <div class="support-list">
                        @if ($waUrl)
                            <a class="support-item" id="support-wa" href="{{ $waUrl }}" target="_blank" rel="noopener">
                                <span class="support-item-icon support-item-icon-wa">@include('partials.icon-whatsapp')</span>
                                <span class="support-item-text">
                                    <strong>گفتگو در واتساپ</strong>
                                    <small id="support-wa-hint">ارتباط سریع با پشتیبانی</small>
                                </span>
                                <i class="ri-arrow-left-s-line support-item-chevron"></i>
                            </a>
                        @endif
 
                        @if ($telegramUrl)
                            <a class="support-item" href="{{ $telegramUrl }}" target="_blank" rel="noopener">
                                <span class="support-item-icon support-item-icon-telegram">@include('partials.icon-telegram')</span>
                                <span class="support-item-text">
                                    <strong>گفتگو در تلگرام</strong>
                                    <small>پیام به حساب تلگرام فروشگاه</small>
                                </span>
                                <i class="ri-arrow-left-s-line support-item-chevron"></i>
                            </a>
                        @endif
 
                        @if ($eitaaUrl)
                            <a class="support-item" href="{{ $eitaaUrl }}" target="_blank" rel="noopener">
                                <span class="support-item-icon support-item-icon-eitaa">@include('partials.icon-eitaa')</span>
                                <span class="support-item-text">
                                    <strong>گفتگو در ایتا</strong>
                                    <small>پیام به حساب ایتای فروشگاه</small>
                                </span>
                                <i class="ri-arrow-left-s-line support-item-chevron"></i>
                            </a>
                        @endif
 
                        @if ($supportPhone)
                            <a class="support-item" href="tel:{{ $supportPhone }}">
                                <span class="support-item-icon support-item-icon-tel"><i class="ri-phone-line"></i></span>
                                <span class="support-item-text">
                                    <strong>تماس با پشتیبانی</strong>
                                    <small>تماس مستقیم با فروشگاه</small>
                                </span>
                                <i class="ri-arrow-left-s-line support-item-chevron"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
 
            <button type="button" class="support-fab" id="support-fab" aria-expanded="false" aria-controls="support-panel" aria-label="پشتیبانی" title="پشتیبانی">
                <span class="support-fab-dot"></span>
                <i class="ri-customer-service-2-line"></i>
                <span class="support-fab-label">پشتیبانی</span>
            </button>
        </div>
    @endif
 
    <script>
    document.addEventListener('DOMContentLoaded', function () {
 
        // ---------- سایه‌ی هدر موقع اسکرول ----------
        var siteHeader = document.getElementById('site-header');
        if (siteHeader) {
            window.addEventListener('scroll', function () {
                siteHeader.classList.toggle('is-scrolled', window.scrollY > 12);
            }, { passive: true });
        }
 
        // (جستجو: باز و بسته شدن پنل، نتیجه‌های زنده و کلیدها در assets/js/site-keys.js است)
 
        // ---------- کشوی موبایل ----------
        var mobileDrawer = document.getElementById('mobile-nav-drawer');
        var mobileOpenBtn = document.getElementById('mobile-nav-open');
        var mobileCloseBtn = document.getElementById('mobile-nav-close');
        var mobileOverlay = document.getElementById('mobile-nav-overlay');
 
        function openMobileDrawer() {
            mobileDrawer.classList.add('is-open');
            document.body.style.overflow = 'hidden';
        }
        function closeMobileDrawer() {
            mobileDrawer.classList.remove('is-open');
            document.body.style.overflow = '';
        }
 
        if (mobileOpenBtn) mobileOpenBtn.addEventListener('click', openMobileDrawer);
        if (mobileCloseBtn) mobileCloseBtn.addEventListener('click', closeMobileDrawer);
        if (mobileOverlay) mobileOverlay.addEventListener('click', closeMobileDrawer);
 
        // ---------- آکاردئون دسته‌بندی‌های موبایل ----------
        document.querySelectorAll('.mobile-nav-accordion-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var panel = document.getElementById(this.dataset.target);
                var isOpen = this.classList.contains('is-open');
 
                // بقیه‌ی آکاردئون‌ها رو می‌بندیم تا لیست شلوغ نشه
                document.querySelectorAll('.mobile-nav-accordion-btn').forEach(function (b) {
                    b.classList.remove('is-open');
                });
                document.querySelectorAll('.mobile-nav-accordion-panel').forEach(function (p) {
                    p.classList.remove('is-open');
                });
 
                if (!isOpen) {
                    this.classList.add('is-open');
                    panel.classList.add('is-open');
                }
            });
        });
 
        // ---------- باز/بسته شدن دراپ‌داون حساب کاربری ----------
        var accountBtn = document.getElementById('open-account');
        var accountDrop = document.getElementById('header-account-drop');
        if (accountBtn && accountDrop) {
            var setAccountOpen = function (open) {
                accountDrop.classList.toggle('active', open);
                accountBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            };
 
            accountBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                setAccountOpen(!accountDrop.classList.contains('active'));
            });
            document.addEventListener('click', function (e) {
                if (!accountDrop.contains(e.target) && !accountBtn.contains(e.target)) {
                    setAccountOpen(false);
                }
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') setAccountOpen(false);
            });
        }
 
        // ---------- باز/بسته شدن سبد خرید کشویی ----------
        // خود منطق باز/بسته‌شدن و پر کردن سبد در cart.js است (assets/js/cart.js)
        var openCartBtn = document.getElementById('open-cart');
        var openCartMobileBtn = document.getElementById('open-cart-mobile');
        var closeCartBtn = document.getElementById('close-cart-canvas');
        var cartOverlay = document.getElementById('cart-overlay');

        function openCart() { if (window.mqCart) window.mqCart.open(); }
        function closeCart() { if (window.mqCart) window.mqCart.close(); }

        if (openCartBtn) openCartBtn.addEventListener('click', openCart);
        if (openCartMobileBtn) openCartMobileBtn.addEventListener('click', openCart);
        if (closeCartBtn) closeCartBtn.addEventListener('click', closeCart);
        if (cartOverlay) cartOverlay.addEventListener('click', closeCart);

        // دکمه‌های سبد (div با role=button) با Enter و Space هم کار کنند
        [openCartBtn, openCartMobileBtn, closeCartBtn].forEach(function (el) {
            if (!el) return;
            el.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    el.click();
                }
            });
        });
 
        // ---------- نشونگر تعداد علاقه‌مندی‌های هدر ----------
        // وقتی تعداد صفره، نشونگر با display:none مخفیه. هر صفحه‌ای (فروشگاه، جزئیات محصول، ...)
        // که فقط متن عدد رو عوض کنه، قبلاً نشونگر مخفی می‌موند تا رفرش بشه. این‌جا هر تغییر متن
        // رو زیر نظر می‌گیریم و نمایش/مخفی‌بودن رو خودکار با عدد هماهنگ می‌کنیم.
        document.querySelectorAll('.favorite-count-number').forEach(function (el) {
            var sync = function () {
                var n = parseInt((el.textContent || '').replace(/\D/g, ''), 10) || 0;
                el.style.display = n > 0 ? '' : 'none';
            };
            new MutationObserver(sync).observe(el, { childList: true, characterData: true, subtree: true });
        });
 
        // ---------- نماد اینماد: اگر تصویرش بارگذاری نشد، نوشته‌ی جایگزین نشان بده ----------
        // (اینماد فقط روی دامنه‌ی ثبت‌شده تصویر را می‌دهد؛ روی سیستم خودتان معمولاً خالی می‌ماند)
        document.querySelectorAll('.mq-footer-badge img[data-badge-img]').forEach(function (img) {
            var showFallback = function () {
                img.closest('.mq-footer-badge').classList.add('is-fallback');
            };
            img.addEventListener('error', showFallback);
            if (img.complete && img.naturalWidth === 0) showFallback();
        });
 
        // ---------- پشتیبانی (دکمه‌ی شناور) ----------
        var supportFab = document.getElementById('support-fab');
        var supportPanel = document.getElementById('support-panel');
        var supportClose = document.getElementById('support-close');
        var supportWa = document.getElementById('support-wa');
        var supportWaHint = document.getElementById('support-wa-hint');
 
        if (supportFab && supportPanel) {
            // پیام آماده‌ی واتساپ، لحظه‌ی باز شدن ساخته می‌شه: توی صفحه‌ی محصول درباره‌ی همون اثره
            // (صفحه‌ی محصول window.mqSupportContext رو می‌ذاره)، جاهای دیگه عمومیه
            var refreshSupportLink = function () {
                if (!supportWa || typeof window.mqWhatsAppLink !== 'function') return;
                var ctx = window.mqSupportContext;
                var text = ctx
                    ? 'سلام، درباره‌ی این اثر سؤال دارم:\n' + ctx.name + '\n' + ctx.url
                    : 'سلام، یک سؤال دارم.';
                var link = window.mqWhatsAppLink(text);
                if (link) supportWa.href = link;
                if (supportWaHint) {
                    supportWaHint.textContent = ctx ? 'سؤال درباره‌ی همین اثر' : 'ارتباط سریع با پشتیبانی';
                }
            };
 
            // با اسکرول، دکمه به آیکن جمع می‌شه تا روی محتوا (مثلاً دکمه‌ی خرید) نیفته
            var updateFabCompact = function () {
                supportFab.classList.toggle('is-compact', window.scrollY > 160 && supportPanel.hidden);
            };
 
            var setSupportOpen = function (open) {
                supportPanel.hidden = !open;
                supportFab.setAttribute('aria-expanded', open ? 'true' : 'false');
                supportFab.classList.toggle('is-open', open);
                if (open) refreshSupportLink();
                updateFabCompact();
            };
 
            supportFab.addEventListener('click', function (e) {
                e.stopPropagation();
                setSupportOpen(supportPanel.hidden);
            });
 
            if (supportClose) {
                supportClose.addEventListener('click', function () { setSupportOpen(false); });
            }
 
            document.addEventListener('click', function (e) {
                if (!supportPanel.hidden && !supportPanel.contains(e.target)) {
                    setSupportOpen(false);
                }
            });
 
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') setSupportOpen(false);
            });
 
            window.addEventListener('scroll', updateFabCompact, { passive: true });
            updateFabCompact();
        }
    });
    </script>
</body>
</html>
