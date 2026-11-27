@extends('layouts.app')
 
@php
    // همه‌ی متن‌های صفحه از پنل ادمین (تنظیمات ← صفحه‌ی قوانین خرید) می‌آیند؛
    // هر فیلد خالی باشد، متن پیش‌فرض RuleContent نمایش داده می‌شود
    $rule = \App\Support\RuleContent::get();
 
    // مشخصات فروشنده (ماده‌ی ۳۳ قانون تجارت الکترونیکی) از «تنظیمات ← اطلاعات فروشگاه»
    $sellerName    = trim((string) ($storeSettings['name'] ?? ''));
    $sellerAddress = trim((string) ($storeSettings['address'] ?? ''));
    $sellerPhone   = trim((string) ($storeSettings['phone'] ?? ''));
    $sellerEmail   = trim((string) ($storeSettings['email'] ?? ''));
    $hasSeller = $sellerName !== '' || $sellerAddress !== '' || $sellerPhone !== '' || $sellerEmail !== '';
@endphp
 
@section('title', 'مینای قاصدک | قوانین و شرایط خرید')
 
@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/static-v2.css') }}" />
  <link rel="stylesheet" href="{{ asset('assets/Css/rule.css') }}" />
 
  <meta name="description" content="{{ $rule['meta_description'] }}">
  <link rel="canonical" href="{{ url()->current() }}">
@endsection
 
@section('content')
    <main class="st ru">
 
        <!-- سرصفحه -->
        <section class="st-hero">
            <div class="st-hero-inner">
                <div class="st-heading">
                    <p class="st-heading-eyebrow">{{ $rule['hero_eyebrow'] }}</p>
                    <h1 class="st-heading-title">{{ $rule['hero_title'] }} <span>{{ $rule['hero_title_accent'] }}</span></h1>
                    <p class="st-heading-subtitle">{{ $rule['hero_subtitle'] }}</p>
                    @if ($rule['updated_at_text'] !== '')
                        <p class="ru-updated">آخرین به‌روزرسانی: {{ $rule['updated_at_text'] }}</p>
                    @endif
                </div>
 
                <nav class="st-hero-crumb" aria-label="مسیر صفحه">
                    <a href="{{ route('home') }}">خانه</a> / قوانین خرید
                </nav>
            </div>
        </section>
 
        <div class="st-wrap">
 
            <!-- مبنای قانونی -->
            <div class="ru-intro">
                <span class="ru-intro-mark">✦</span>
                <p>{{ $rule['intro_text'] }}</p>
            </div>
 
            <div class="ru-layout {{ $rule['show_toc'] ? '' : 'ru-layout-solo' }}">
 
                <article class="ru-article">
 
                    <!-- خلاصه‌ی ارسال و سفارش (از تنظیمات ارسال و تسویه حساب) -->
                    @if (count($rule['facts']))
                        <section class="ru-facts" aria-label="{{ $rule['facts_title'] }}">
                            <p class="ru-facts-title">{{ $rule['facts_title'] }}</p>
                            <dl class="ru-facts-list">
                                @foreach ($rule['facts'] as $fact)
                                    <div class="ru-fact">
                                        <dt>{{ $fact['label'] }}</dt>
                                        <dd>{{ $fact['value'] }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </section>
                    @endif
 
                    <!-- بخش‌های قوانین -->
                    <div class="ru-sections">
                        @foreach ($rule['sections'] as $section)
                            <section class="ru-section" id="rule-{{ $loop->iteration }}">
                                <h2 class="ru-section-title">
                                    <span class="ru-num">{{ $loop->iteration }}</span>
                                    {{ $section['title'] }}
                                </h2>
                                <div class="ru-text">{{ \App\Support\RuleContent::format($section['text']) }}</div>
                            </section>
                        @endforeach
                    </div>
 
                    <!-- مشخصات فروشنده -->
                    @if ($hasSeller)
                        <section class="ru-seller" id="rule-seller">
                            <p class="ru-seller-title">{{ $rule['seller_title'] }}</p>
                            <dl class="ru-seller-list">
                                @if ($sellerName !== '')
                                    <div class="ru-seller-row">
                                        <dt>نام فروشگاه</dt>
                                        <dd>{{ $sellerName }}</dd>
                                    </div>
                                @endif
                                @if ($sellerAddress !== '')
                                    <div class="ru-seller-row">
                                        <dt>نشانی</dt>
                                        <dd>{{ $sellerAddress }}</dd>
                                    </div>
                                @endif
                                @if ($sellerPhone !== '')
                                    <div class="ru-seller-row">
                                        <dt>تلفن</dt>
                                        <dd><a href="tel:{{ preg_replace('/\s+/', '', $sellerPhone) }}" dir="ltr">{{ $sellerPhone }}</a></dd>
                                    </div>
                                @endif
                                @if ($sellerEmail !== '')
                                    <div class="ru-seller-row">
                                        <dt>ایمیل</dt>
                                        <dd><a href="mailto:{{ $sellerEmail }}" dir="ltr">{{ $sellerEmail }}</a></dd>
                                    </div>
                                @endif
                            </dl>
                        </section>
                    @endif
 
                </article>
 
                <!-- فهرست بخش‌ها -->
                @if ($rule['show_toc'])
                    <aside class="ru-toc" aria-label="{{ $rule['toc_title'] }}">
                        <p class="ru-toc-title">{{ $rule['toc_title'] }}</p>
                        <ol class="ru-toc-list">
                            @foreach ($rule['sections'] as $section)
                                <li>
                                    <a href="#rule-{{ $loop->iteration }}">
                                        <span class="ru-toc-num">{{ $loop->iteration }}</span>
                                        {{ $section['title'] }}
                                    </a>
                                </li>
                            @endforeach
                            @if ($hasSeller)
                                <li>
                                    <a href="#rule-seller">
                                        <span class="ru-toc-num">◆</span>
                                        {{ $rule['seller_title'] }}
                                    </a>
                                </li>
                            @endif
                        </ol>
                    </aside>
                @endif
 
            </div>
 
            <!-- نوار تماس -->
            @if ($rule['show_cta'])
                <section class="ru-cta">
                    <div class="ru-cta-text">
                        <h2 class="ru-cta-title">{{ $rule['cta_title'] }}</h2>
                        <p>{{ $rule['cta_text'] }}</p>
                    </div>
                    <a href="{{ route('contactus') }}" class="ru-cta-btn">{{ $rule['cta_button'] }}</a>
                </section>
            @endif
 
        </div>
    </main>
@endsection
 