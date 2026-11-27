@extends('layouts.app')
 
@php
    // همه‌ی متن‌های صفحه از پنل ادمین (تنظیمات ← صفحه‌ی درباره ما) می‌آیند؛
    // هر فیلد خالی باشد، متن پیش‌فرض AboutContent نمایش داده می‌شود
    $about = \App\Support\AboutContent::get();
 
    // «قصه‌ی مینای قاصدک» از همان دو متن تنظیمات فروشگاه می‌آید که در فوتر هم نمایش داده می‌شود
    // (پنل ادمین ← تنظیمات ← اطلاعات فروشگاه)؛ هر کدام خالی باشد نمایش داده نمی‌شود
    $aboutText1 = trim((string) ($storeSettings['about_text_1'] ?? ''));
    $aboutText2 = trim((string) ($storeSettings['about_text_2'] ?? ''));
@endphp
 
@section('title', 'مینای قاصدک | درباره ما')
 
@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/static-v2.css') }}" />
 
  <meta name="description" content="{{ $about['meta_description'] }}">
  <link rel="canonical" href="{{ url()->current() }}">
@endsection
 
@section('content')
    <main class="st ab">
 
        <!-- سرصفحه -->
        <section class="st-hero">
            <div class="st-hero-inner">
                <div class="st-heading">
                    <p class="st-heading-eyebrow">{{ $about['hero_eyebrow'] }}</p>
                    <h1 class="st-heading-title">{{ $about['hero_title'] }} <span>{{ $about['hero_title_accent'] }}</span></h1>
                    <p class="st-heading-subtitle">{{ $about['hero_subtitle'] }}</p>
                </div>
 
                <nav class="st-hero-crumb" aria-label="مسیر صفحه">
                    <a href="{{ route('home') }}">خانه</a> / درباره ما
                </nav>
            </div>
        </section>
 
        <div class="st-wrap">
 
            <!-- معرفی + گنبد -->
            <section class="ab-intro">
                <div class="ab-intro-text">
                    <h2 class="ab-intro-title">{{ $about['intro_title'] }}</h2>
 
                    @foreach ($about['intro_paragraphs'] as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>
 
                <!-- گنبد: عکسی که ادمین گذاشته، یا (پیش‌فرض) نقش اسلیمی و مهر -->
                <div class="ab-art">
                    @if ($about['intro_image'])
                        <img class="ab-art-image" src="{{ asset($about['intro_image']) }}" alt="{{ $about['intro_title'] }}" loading="lazy" decoding="async">
                    @else
                        <svg class="ab-art-ornament" viewBox="0 0 300 300" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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
                        <span class="ab-art-seal" aria-hidden="true">{{ $about['art_seal'] }}</span>
                    @endif
                    <span class="ab-art-caption" aria-hidden="true">◆ {{ $about['art_caption'] }} ◆</span>
                </div>
            </section>
 
            <!-- ویژگی‌ها -->
            @if ($about['show_values'] && count($about['values']))
                <section class="ab-values" aria-label="ویژگی‌های مینای قاصدک">
                    @foreach ($about['values'] as $value)
                        <div class="ab-value">
                            @if ($value['title'] !== '')
                                <p class="ab-value-title">{{ $value['title'] }}</p>
                            @endif
                            @if ($value['text'] !== '')
                                <p class="ab-value-text">{{ $value['text'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </section>
            @endif
 
            <!-- دو هنر -->
            @if ($about['show_crafts'])
                <section class="ab-crafts">
                    <p class="st-section-eyebrow">{{ $about['crafts_eyebrow'] }}</p>
                    <h2 class="st-section-title">{{ $about['crafts_title'] }}</h2>
 
                    <div class="ab-crafts-grid">
                        @foreach ($about['crafts'] as $craft)
                            <article class="ab-craft ab-craft-{{ $craft['key'] }}">
                                <h3 class="ab-craft-title">{{ $craft['title'] }}</h3>
                                <p class="ab-craft-text">{{ $craft['text'] }}</p>
                                <a href="{{ $craft['url'] }}" class="ab-craft-link">
                                    مشاهده‌ی آثار {{ $craft['title'] }}
                                    <i class="ri-arrow-left-line"></i>
                                </a>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
 
            <!-- قصه‌ی فروشگاه (از تنظیمات اطلاعات فروشگاه) -->
            @if ($about['show_story'] && ($aboutText1 !== '' || $aboutText2 !== ''))
                <div class="st-divider"></div>
 
                <section class="ab-story">
                    <div>
                        <p class="st-section-eyebrow">{{ $about['story_eyebrow'] }}</p>
                        <h2 class="st-section-title">{{ $about['story_title'] }}</h2>
                    </div>
 
                    <div class="ab-story-text">
                        @if ($aboutText1 !== '')
                            <p>{{ $aboutText1 }}</p>
                        @endif
                        @if ($aboutText2 !== '')
                            <p>{{ $aboutText2 }}</p>
                        @endif
                    </div>
                </section>
            @endif
 
            <!-- دعوت به فروشگاه -->
            @if ($about['show_cta'])
                <section class="ab-cta">
                    <div class="ab-cta-text">
                        <h2 class="ab-cta-title">{{ $about['cta_title'] }}</h2>
                        <p>{{ $about['cta_text'] }}</p>
                    </div>
                    <div class="ab-cta-actions">
                        <a href="{{ route('shop') }}" class="ab-cta-btn">{{ $about['cta_primary_text'] }}</a>
                        <a href="{{ route('contactus') }}" class="ab-cta-btn ab-cta-btn-ghost">{{ $about['cta_secondary_text'] }}</a>
                    </div>
                </section>
            @endif
 
        </div>
    </main>
@endsection
 