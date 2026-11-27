@extends('layouts.panel')
 
@section('title', 'مینای قاصدک | تأیید شماره‌ی جدید')
 
@section('panel-content')
 
  <header class="pn-head">
    <h1 class="pn-title">تأیید شماره‌ی جدید</h1>
    <p class="pn-sub">
      کد تأیید به شماره‌ی <bdi dir="ltr">{{ $newPhone }}</bdi> پیامک شد.
      <a href="{{ route('panel-user-info') }}" class="pn-hint" style="font-size:inherit;">اصلاح شماره</a>
    </p>
  </header>
 
  <section class="pn-card">
    <form method="POST" action="{{ route('panel-user-info.phone.verify') }}" class="pn-form" id="pn-verify-form">
      @csrf
 
      <div class="pn-field pn-form-full">
        <label class="pn-label" for="code">کد تأیید</label>
        <input type="text" id="code" name="code" maxlength="5" dir="ltr"
               class="pn-input pn-code-input @error('code') is-invalid @enderror"
               inputmode="numeric" autocomplete="one-time-code" placeholder="•••••" autofocus required>
        @error('code') <p class="pn-error">{{ $message }}</p> @enderror
        <p class="pn-hint">تا وقتی کد را درست وارد نکنید، شماره‌ی حسابتان تغییر نمی‌کند.</p>
      </div>
 
      <div class="pn-actions pn-form-full">
        <button type="submit" class="pn-btn" id="pn-verify-submit">تأیید و تغییر شماره</button>
        <a href="{{ route('panel-user-info') }}" class="pn-btn pn-btn-ghost">انصراف</a>
      </div>
    </form>
  </section>
 
  <script>
  document.addEventListener('DOMContentLoaded', function () {
      var form = document.getElementById('pn-verify-form');
      var btn = document.getElementById('pn-verify-submit');
      var code = document.getElementById('code');
 
      // فقط رقم؛ ارقام فارسی و عربی هنگام تایپ لاتین می‌شوند
      if (code) {
          code.addEventListener('input', function () {
              var fixed = this.value
                  .replace(/[\u06F0-\u06F9\u0660-\u0669]/g, function (digit) {
                      var c = digit.charCodeAt(0);
                      return String(c >= 0x06F0 ? c - 0x06F0 : c - 0x0660);
                  })
                  .replace(/\D/g, '')
                  .slice(0, 5);
              if (fixed !== this.value) this.value = fixed;
          });
      }
 
      if (form && btn) {
          form.addEventListener('submit', function () {
              btn.disabled = true;
              btn.textContent = 'در حال بررسی...';
          });
          window.addEventListener('pageshow', function (e) {
              if (e.persisted) { btn.disabled = false; btn.textContent = 'تأیید و تغییر شماره'; }
          });
      }
  });
  </script>
 
@endsection
 