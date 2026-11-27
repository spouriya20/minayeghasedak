@extends('layouts.auth')
 
@section('title', 'مینای قاصدک | کد تأیید')
 
@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/auth-v2.css') }}" />
@endsection
 
@section('content')
  <main class="au">
    <div class="au-card">
 
      <!-- فرم -->
      <section class="au-form-wrap">
        <p class="au-eyebrow">کد تأیید</p>
        <h1 class="au-title">کد تأیید را وارد کنید</h1>
        <p class="au-sub">
          کد {{ $codeLength }}رقمی به شماره‌ی <span class="au-phone-line" dir="ltr">{{ $maskedPhone }}</span> پیامک شد.
          <a href="{{ route('login') }}" class="au-inline-link">ویرایش شماره</a>
        </p>
 
        @if (session('status'))
          <div class="au-status" role="status">{{ session('status') }}</div>
        @endif
 
        @if ($errors->any())
          <div class="au-alert" role="alert">{{ $errors->first() }}</div>
        @endif
 
        <form action="{{ route('otp.verify') }}" method="POST" class="au-form" id="au-form">
          @csrf
 
          <div class="au-field">
            <label class="au-label" for="au-code">کد تأیید</label>
            {{-- autocomplete=one-time-code: گوشی کد پیامک‌شده را خودش پیشنهاد می‌دهد --}}
            <input type="text" id="au-code" name="code"
                   class="au-input au-code @error('code') is-invalid @enderror"
                   inputmode="numeric" autocomplete="one-time-code" dir="ltr"
                   maxlength="{{ $codeLength }}" placeholder="•••••" autofocus required>
          </div>
 
          <button type="submit" class="au-submit" id="au-submit">ورود</button>
        </form>
 
        <!-- ارسال دوباره‌ی کد: بعد از شمارش معکوس فعال می‌شود -->
        <form action="{{ route('otp.resend') }}" method="POST" class="au-resend" id="au-resend-form" data-seconds="{{ $resendIn }}">
          @csrf
          <button type="submit" class="au-resend-btn" id="au-resend-btn" disabled>ارسال دوباره‌ی کد</button>
          <span class="au-resend-timer" id="au-resend-timer" dir="ltr"></span>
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
      var codeInput = document.getElementById('au-code');
      var LENGTH = {{ $codeLength }};
      var submitting = false;
 
      function lockSubmit() {
          submitting = true;
          submitBtn.disabled = true;
          submitBtn.textContent = 'در حال بررسی...';
      }
 
      if (codeInput && form && submitBtn) {
          // فقط رقم؛ ارقام فارسی و عربی هنگام تایپ لاتین می‌شوند
          codeInput.addEventListener('input', function () {
              var fixed = this.value
                  .replace(/[\u06F0-\u06F9\u0660-\u0669]/g, function (digit) {
                      var code = digit.charCodeAt(0);
                      return String(code >= 0x06F0 ? code - 0x06F0 : code - 0x0660);
                  })
                  .replace(/\D/g, '')
                  .slice(0, LENGTH);
 
              if (fixed !== this.value) this.value = fixed;
 
              // وقتی همه‌ی رقم‌ها وارد شد، خودکار ارسال می‌شود
              if (fixed.length === LENGTH && !submitting) {
                  lockSubmit();
                  form.submit();
              }
          });
 
          // کلیک روی «ورود» (ارسال دستی)؛ ارسال خودکار بالا با form.submit() انجام می‌شود
          // و رویداد submit را فعال نمی‌کند، پس این دو با هم تداخل ندارند
          form.addEventListener('submit', function () {
              if (!submitting) lockSubmit();
          });
 
          // با دکمه‌ی «برگشت» مرورگر، دکمه دوباره فعال شود
          window.addEventListener('pageshow', function (event) {
              if (event.persisted) {
                  submitting = false;
                  submitBtn.disabled = false;
                  submitBtn.textContent = 'ورود';
              }
          });
      }
 
      // شمارش معکوس «ارسال دوباره‌ی کد»
      var resendForm = document.getElementById('au-resend-form');
      var resendBtn = document.getElementById('au-resend-btn');
      var timerEl = document.getElementById('au-resend-timer');
 
      if (resendForm && resendBtn && timerEl) {
          var remaining = parseInt(resendForm.dataset.seconds, 10) || 0;
 
          function paint() {
              if (remaining > 0) {
                  var m = Math.floor(remaining / 60);
                  var s = remaining % 60;
                  timerEl.textContent = m + ':' + (s < 10 ? '0' : '') + s;
                  resendBtn.disabled = true;
              } else {
                  timerEl.textContent = '';
                  resendBtn.disabled = false;
              }
          }
 
          paint();
 
          if (remaining > 0) {
              var tick = setInterval(function () {
                  remaining--;
                  paint();
                  if (remaining <= 0) clearInterval(tick);
              }, 1000);
          }
 
          resendForm.addEventListener('submit', function () {
              resendBtn.disabled = true;
          });
      }
  });
  </script>
@endsection
 