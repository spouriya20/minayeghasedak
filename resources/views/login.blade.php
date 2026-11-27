@extends('layouts.auth')
 
@section('title', 'مینای قاصدک | ورود')
 
@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/auth-v2.css') }}" />
@endsection
 
@section('content')
  @php
      $brandName = $storeSettings['name'] ?? 'مینای قاصدک';
  @endphp
 
  <main class="au">
    <div class="au-card">
 
      <!-- فرم -->
      <section class="au-form-wrap">
        <p class="au-eyebrow">ورود</p>
        <h1 class="au-title">ورود به <span>{{ $brandName }}</span></h1>
        <p class="au-sub">
          شماره‌ی موبایلتان را بنویسید؛ کد تأیید برایتان پیامک می‌شود. اگر هنوز حساب نداشته باشید،
          همین‌جا ساخته می‌شود و رمز عبور لازم نیست.
        </p>
 
        @if ($errors->any())
          <div class="au-alert" role="alert">{{ $errors->first() }}</div>
        @endif
 
        <form action="{{ route('customer.login.send') }}" method="POST" class="au-form" id="au-form">
          @csrf
 
          <div class="au-field">
            <label class="au-label" for="au-phone">شماره‌ی موبایل</label>
            <div class="au-input-wrap">
              <i class="ri-smartphone-line"></i>
              <input type="text" id="au-phone" name="phone" class="au-input au-input-ltr @error('phone') is-invalid @enderror"
                     value="{{ old('phone') }}" inputmode="tel" autocomplete="tel" dir="ltr" placeholder="09123456789" autofocus required>
            </div>
          </div>
 
          <button type="submit" class="au-submit" id="au-submit">ارسال کد تأیید</button>
 
          <p class="au-note">
            با ورود، <a href="{{ route('rule') }}" target="_blank" rel="noopener">قوانین و شرایط خرید</a> را می‌پذیرید.
          </p>
        </form>
 
        <p class="au-back">
          <a href="{{ route('home') }}">بازگشت به صفحه‌ی اصلی</a>
        </p>
      </section>
 
      @include('partials.auth-brand')
 
    </div>
  </main>
 
  <script>
  document.addEventListener('DOMContentLoaded', function () {
      var form = document.getElementById('au-form');
      var submitBtn = document.getElementById('au-submit');
      var phone = document.getElementById('au-phone');
 
      // ارقام فارسی و عربی هنگام تایپ به لاتین تبدیل می‌شوند تا «۰۹۱۲...» هم کار کند
      // (سرور هم همین را بررسی می‌کند؛ این فقط برای راحتی کاربر است)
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
 