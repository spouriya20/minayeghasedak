@extends('layouts.auth')
 
@section('title', 'مینای قاصدک | ثبت‌نام')
 
@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/auth-v2.css') }}" />
@endsection
 
@section('content')
  @php
      // لوگو و نام از «تنظیمات ← اطلاعات فروشگاه»؛ اگر این صفحه آن‌ها را نداشت، مقدار پیش‌فرض
      $brandLogo = $storeSettings['logo'] ?? 'assets/assets/photo/logo2.png';
      $brandName = $storeSettings['name'] ?? 'مینای قاصدک';
  @endphp
 
  <main class="au">
    <div class="au-card">
 
      <!-- فرم -->
      <section class="au-form-wrap">
        <p class="au-eyebrow">ثبت‌نام</p>
        <h1 class="au-title">به <span>{{ $brandName }}</span> خوش آمدید</h1>
        <p class="au-sub">
          فقط نام و شماره‌ی موبایلتان را بنویسید؛ کد تأیید برایتان پیامک می‌شود. رمز عبور لازم نیست.
        </p>
 
        @if ($errors->any())
          <div class="au-alert" role="alert">{{ $errors->first() }}</div>
        @endif
 
        <form action="{{ route('customer.register.send') }}" method="POST" class="au-form" id="au-form">
          @csrf
 
          <div class="au-field">
            <label class="au-label" for="au-name">نام و نام‌خانوادگی</label>
            <div class="au-input-wrap">
              <i class="ri-user-line"></i>
              <input type="text" id="au-name" name="name" class="au-input @error('name') is-invalid @enderror"
                     value="{{ old('name') }}" autocomplete="name" placeholder="مثلاً رضا اسدی" required>
            </div>
          </div>
 
          <div class="au-field">
            <label class="au-label" for="au-phone">شماره‌ی موبایل</label>
            <div class="au-input-wrap">
              <i class="ri-smartphone-line"></i>
              <input type="text" id="au-phone" name="phone" class="au-input au-input-ltr @error('phone') is-invalid @enderror"
                     value="{{ old('phone') }}" inputmode="tel" autocomplete="tel" dir="ltr" placeholder="09123456789" required>
            </div>
          </div>
 
          <button type="submit" class="au-submit" id="au-submit">ارسال کد تأیید</button>
 
          <p class="au-note">
            پیش از ثبت‌نام، <a href="{{ route('rule') }}" target="_blank" rel="noopener">قوانین و شرایط خرید</a> را بخوانید.
          </p>
        </form>
 
        <p class="au-switch">
          حساب کاربری دارید؟
          <a href="{{ route('login') }}">ورود</a>
        </p>
        <p class="au-back">
          <a href="{{ route('home') }}">بازگشت به صفحه‌ی اصلی</a>
        </p>
      </section>
 
      <!-- پنل برند -->
      <aside class="au-brand">
        <a href="{{ route('home') }}" class="au-brand-logo">
          <span class="au-brand-logo-box">
            <img src="{{ asset($brandLogo) }}" alt="لوگوی {{ $brandName }}">
          </span>
          <span>
            <span class="au-brand-name">{{ $brandName }}</span>
            <span class="au-brand-slogan">به زیبایی گل، به ظرافت قاصدک</span>
          </span>
        </a>
 
        <div class="au-dome" aria-hidden="true">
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
          <span class="au-dome-seal">ق</span>
        </div>
 
        <p class="au-brand-text">آثار دست‌ساز میناکاری و فیروزه‌کوبی</p>
      </aside>
 
    </div>
  </main>
 
  <script>
  document.addEventListener('DOMContentLoaded', function () {
      var form = document.getElementById('au-form');
      var submitBtn = document.getElementById('au-submit');
      var phone = document.getElementById('au-phone');
 
      // ارقام فارسی و عربی هنگام تایپ به لاتین تبدیل می‌شوند تا «۰۹۱۲...» هم کار کند
      // (سرور هم باید همین را بررسی کند؛ این فقط برای راحتی کاربر است)
      if (phone) {
          phone.addEventListener('input', function () {
              var fixed = this.value.replace(/[\u06F0-\u06F9\u0660-\u0669]/g, function (digit) {
                  var code = digit.charCodeAt(0);
                  return String(code >= 0x06F0 ? code - 0x06F0 : code - 0x0660);
              });
              if (fixed !== this.value) this.value = fixed;
          });
      }
 
      // جلوگیری از ارسال دوباره‌ی کد با دو بار کلیک (هر ارسال یک پیامک است)
      if (form && submitBtn) {
          form.addEventListener('submit', function () {
              submitBtn.disabled = true;
              submitBtn.textContent = 'در حال ارسال...';
          });
 
          // با دکمه‌ی «برگشت» مرورگر، دکمه دوباره فعال شود
          window.addEventListener('pageshow', function (event) {
              if (event.persisted) {
                  submitBtn.disabled = false;
                  submitBtn.textContent = 'ارسال کد تأیید';
              }
          });
      }
  });
  </script>
@endsection
 