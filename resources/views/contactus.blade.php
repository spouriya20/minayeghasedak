@extends('layouts.app')
 
@php
    // همه‌ی متن‌های صفحه از پنل ادمین (تنظیمات ← صفحه‌ی تماس با ما) می‌آیند؛
    // هر فیلد خالی باشد، متن پیش‌فرض ContactContent نمایش داده می‌شود
    $contact = \App\Support\ContactContent::get();
 
    // اطلاعات تماس از «تنظیمات ← اطلاعات فروشگاه» می‌آید (همان که فوتر و دکمه‌ی پشتیبانی هم استفاده می‌کنند)
    $phone     = trim((string) ($storeSettings['phone'] ?? ''));
    $email     = trim((string) ($storeSettings['email'] ?? ''));
    $address   = trim((string) ($storeSettings['address'] ?? ''));
    $phoneHref = preg_replace('/\s+/', '', $phone);
 
    // کامپوزر وقتی واتساپ تنظیم نشده باشد، آدرس بی‌مقصدِ https://wa.me را می‌گذارد؛ چنین لینکی نشان داده نمی‌شود
    $whatsappUrl = trim((string) ($storeSettings['social_whatsapp'] ?? ''));
    $hasWhatsapp = $whatsappUrl !== '' && rtrim($whatsappUrl, '/') !== 'https://wa.me';
    $telegramUrl = trim((string) ($storeSettings['social_telegram'] ?? ''));
    $eitaaUrl    = trim((string) ($storeSettings['social_eitaa'] ?? ''));
    $instagramUrl = trim((string) ($storeSettings['social_instagram'] ?? ''));
    $linkedinUrl  = trim((string) ($storeSettings['social_linkedin'] ?? ''));
 
    // لینک نقشه: اگر ادمین در «تنظیمات ← موقعیت روی نقشه» لینکی گذاشته باشد همان، وگرنه جستجوی نشانی در گوگل‌مپ
    $mapUrl = null;
    if ($contact['show_map']) {
        if (filled($storeSettings['map_url'] ?? null)) {
            $mapUrl = $storeSettings['map_url'];
        } elseif ($address !== '') {
            $mapUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($address);
        }
    }
@endphp
 
@section('title', 'مینای قاصدک | تماس با ما')
 
@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/static-v2.css') }}" />
  <link rel="stylesheet" href="{{ asset('assets/Css/contactus.css') }}" />
 
  <meta name="description" content="{{ $contact['meta_description'] }}">
  <link rel="canonical" href="{{ url()->current() }}">
@endsection
 
@section('content')
    <main class="st ct">
 
        <!-- سرصفحه -->
        <section class="st-hero">
            <div class="st-hero-inner">
                <div class="st-heading">
                    <p class="st-heading-eyebrow">{{ $contact['hero_eyebrow'] }}</p>
                    <h1 class="st-heading-title">{{ $contact['hero_title'] }} <span>{{ $contact['hero_title_accent'] }}</span></h1>
                    <p class="st-heading-subtitle">{{ $contact['hero_subtitle'] }}</p>
                </div>
 
                <nav class="st-hero-crumb" aria-label="مسیر صفحه">
                    <a href="{{ route('home') }}">خانه</a> / تماس با ما
                </nav>
            </div>
        </section>
 
        <div class="st-wrap">
 
            {{-- اگر فرم از پنل خاموش شده باشد، فقط پنل راه‌های ارتباطی (وسط‌چین) نمایش داده می‌شود --}}
            <div class="ct-layout {{ $contact['show_form'] ? '' : 'ct-layout-solo' }}">
 
                <!-- راه‌های ارتباطی -->
                <aside class="ct-info">
                    <h2 class="ct-info-title">{{ $contact['info_title'] }}</h2>
                    <p class="ct-info-text">{{ $contact['info_text'] }}</p>
 
                    <div class="ct-ways">
                        @if ($phone !== '')
                            <a class="ct-way" href="tel:{{ $phoneHref }}">
                                <span class="ct-way-icon"><i class="ri-phone-line"></i></span>
                                <span class="ct-way-body">
                                    <span class="ct-way-label">تلفن</span>
                                    <span class="ct-way-value" dir="ltr">{{ $phone }}</span>
                                </span>
                            </a>
                        @endif
 
                        @if ($email !== '')
                            <a class="ct-way" href="mailto:{{ $email }}">
                                <span class="ct-way-icon"><i class="ri-mail-line"></i></span>
                                <span class="ct-way-body">
                                    <span class="ct-way-label">ایمیل</span>
                                    <span class="ct-way-value" dir="ltr">{{ $email }}</span>
                                </span>
                            </a>
                        @endif
 
                        @if ($address !== '')
                            <div class="ct-way">
                                <span class="ct-way-icon"><i class="ri-map-pin-line"></i></span>
                                <span class="ct-way-body">
                                    <span class="ct-way-label">آدرس</span>
                                    <span class="ct-way-value">{{ $address }}</span>
                                </span>
                            </div>
                        @endif
                    </div>
 
                    @if ($hasWhatsapp || $telegramUrl !== '' || $eitaaUrl !== '' || $instagramUrl !== '' || $linkedinUrl !== '')
                        <div class="ct-channels">
                            @if ($hasWhatsapp)
                                <a class="ct-channel" href="{{ $whatsappUrl }}" target="_blank" rel="noopener" aria-label="واتساپ" title="واتساپ">
                                    @include('partials.icon-whatsapp')
                                </a>
                            @endif
                            @if ($telegramUrl !== '')
                                <a class="ct-channel" href="{{ $telegramUrl }}" target="_blank" rel="noopener" aria-label="تلگرام" title="تلگرام">
                                    @include('partials.icon-telegram')
                                </a>
                            @endif
                            @if ($eitaaUrl !== '')
                                <a class="ct-channel" href="{{ $eitaaUrl }}" target="_blank" rel="noopener" aria-label="ایتا" title="ایتا">
                                    @include('partials.icon-eitaa')
                                </a>
                            @endif
                            @if ($instagramUrl !== '')
                                <a class="ct-channel" href="{{ $instagramUrl }}" target="_blank" rel="noopener" aria-label="اینستاگرام" title="اینستاگرام">
                                    <i class="ri-instagram-line"></i>
                                </a>
                            @endif
                            @if ($linkedinUrl !== '')
                                <a class="ct-channel" href="{{ $linkedinUrl }}" target="_blank" rel="noopener" aria-label="لینکدین" title="لینکدین">
                                    <i class="ri-linkedin-line"></i>
                                </a>
                            @endif
                        </div>
                    @endif
 
                    @if ($mapUrl)
                        <a href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer" class="ct-map-btn">
                            <i class="ri-map-2-line"></i>
                            {{ $contact['map_label'] }}
                        </a>
                    @endif
                </aside>
 
                <!-- فرم پیام -->
                @if ($contact['show_form'])
                    <section class="ct-form-card" id="contact-form">
                        <h2 class="ct-form-title">{{ $contact['form_title'] }}</h2>
                        <p class="ct-form-sub">{{ $contact['form_sub'] }}</p>
 
                        @if (session('contact_success'))
                            <div class="ct-alert ct-alert-success" role="status">{{ session('contact_success') }}</div>
                        @endif
 
                        @if ($errors->any())
                            <div class="ct-alert ct-alert-error" role="alert">پیام ثبت نشد؛ لطفاً موارد مشخص‌شده را اصلاح کنید.</div>
                        @endif
 
                        <form method="POST" action="{{ route('contactus.store') }}" class="ct-form" id="ct-form">
                            @csrf
 
                            <div class="ct-field">
                                <label class="ct-label" for="ct-name">نام و نام‌خانوادگی</label>
                                <input type="text" id="ct-name" name="name" class="ct-input @error('name') is-invalid @enderror"
                                       value="{{ old('name') }}" maxlength="100" autocomplete="name" required>
                                @error('name') <p class="ct-error">{{ $message }}</p> @enderror
                            </div>
 
                            <div class="ct-field">
                                <label class="ct-label" for="ct-phone">شماره‌ی موبایل <small>(یا ایمیل)</small></label>
                                <input type="text" id="ct-phone" name="phone" class="ct-input ct-input-ltr @error('phone') is-invalid @enderror"
                                       value="{{ old('phone') }}" maxlength="20" inputmode="tel" autocomplete="tel" dir="ltr" placeholder="09123456789">
                                @error('phone') <p class="ct-error">{{ $message }}</p> @enderror
                            </div>
 
                            <div class="ct-field">
                                <label class="ct-label" for="ct-email">ایمیل <small>(یا موبایل)</small></label>
                                <input type="email" id="ct-email" name="email" class="ct-input ct-input-ltr @error('email') is-invalid @enderror"
                                       value="{{ old('email') }}" maxlength="255" autocomplete="email" dir="ltr">
                                @error('email') <p class="ct-error">{{ $message }}</p> @enderror
                            </div>
 
                            <div class="ct-field">
                                <label class="ct-label" for="ct-subject">موضوع <small>(اختیاری)</small></label>
                                <input type="text" id="ct-subject" name="subject" class="ct-input @error('subject') is-invalid @enderror"
                                       value="{{ old('subject') }}" maxlength="150">
                                @error('subject') <p class="ct-error">{{ $message }}</p> @enderror
                            </div>
 
                            <div class="ct-field ct-field-full">
                                <label class="ct-label" for="ct-message">متن پیام</label>
                                <textarea id="ct-message" name="message" rows="6" class="ct-input ct-textarea @error('message') is-invalid @enderror"
                                          maxlength="2000" required>{{ old('message') }}</textarea>
                                @error('message') <p class="ct-error">{{ $message }}</p> @enderror
                            </div>
 
                            {{-- تله‌ی ربات‌ها: انسان این فیلد را نمی‌بیند و پر نمی‌کند --}}
                            <div class="ct-hp" aria-hidden="true">
                                <label>وب‌سایت
                                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                                </label>
                            </div>
 
                            <div class="ct-field ct-field-full ct-actions">
                                <button type="submit" class="ct-submit" id="ct-submit" data-label="{{ $contact['form_submit_text'] }}">{{ $contact['form_submit_text'] }}</button>
                            </div>
                        </form>
                    </section>
                @endif
 
            </div>
 
            <!-- پرسش‌های پرتکرار -->
            @if ($contact['show_faq'] && count($contact['faq']))
                <section class="ct-faq">
                    <div>
                        <p class="st-section-eyebrow">{{ $contact['faq_eyebrow'] }}</p>
                        <h2 class="st-section-title">{{ $contact['faq_title'] }}</h2>
                    </div>
 
                    <div class="ct-faq-list">
                        @foreach ($contact['faq'] as $faq)
                            <details class="ct-faq-item" @if ($loop->first) open @endif>
                                <summary>{{ $faq['question'] }}</summary>
                                @if ($faq['answer'] !== '')
                                    <div class="ct-faq-answer">
                                        <p>{{ \App\Support\ContactContent::formatAnswer($faq['answer']) }}</p>
                                    </div>
                                @endif
                            </details>
                        @endforeach
                    </div>
                </section>
            @endif
 
        </div>
    </main>
 
    @if ($contact['show_form'])
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            // جلوگیری از ارسال دوباره‌ی پیام با دو بار کلیک
            var form = document.getElementById('ct-form');
            var submitBtn = document.getElementById('ct-submit');
 
            if (form && submitBtn) {
                form.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'در حال ارسال...';
                });
            }
        });
        </script>
    @endif
@endsection
