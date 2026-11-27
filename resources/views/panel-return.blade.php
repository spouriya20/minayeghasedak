@extends('layouts.panel')
 
@section('title', 'مینای قاصدک | انصراف و مرجوعی')
 
@section('panel-content')
 
  <header class="pn-head">
    <h1 class="pn-title">انصراف و مرجوعی</h1>
    <p class="pn-sub">اگر از خریدتان منصرف شده‌اید یا مشکلی با اثر دارید، همین‌جا درخواست بدهید.</p>
  </header>
 
  @if (session('panel_success'))
    <div class="pn-alert pn-alert-success" role="status">{{ session('panel_success') }}</div>
  @endif
 
  <div class="pn-alert pn-alert-info">
    مهلت و شرایط انصراف در صفحه‌ی <a href="{{ route('rule') }}" target="_blank" rel="noopener"><strong>قوانین و شرایط خرید</strong></a> آمده است.
    درخواست شما برای تیم فروشگاه ثبت می‌شود و با شماره‌ی موبایل حسابتان پاسخ می‌دهیم.
  </div>
 
  <section class="pn-card">
    <h2 class="pn-card-title">ثبت درخواست</h2>
    <p class="pn-card-sub">اطلاعات زیر را کامل کنید.</p>
 
    <form method="POST" action="{{ route('panel-return.store') }}" class="pn-form" id="pn-return-form">
      @csrf
 
      <div class="pn-field pn-form-full">
        <label class="pn-label" for="order_number">شماره‌ی سفارش</label>
        <input type="text" id="order_number" name="order_number" maxlength="50"
               class="pn-input pn-input-ltr @error('order_number') is-invalid @enderror"
               value="{{ old('order_number') }}" required>
        @error('order_number') <p class="pn-error">{{ $message }}</p> @enderror
      </div>
 
      <div class="pn-field pn-form-full">
        <span class="pn-label">دلیل درخواست</span>
        <div class="pn-choices">
          @foreach ($reasons as $key => $label)
            <label class="pn-choice">
              <input type="radio" name="reason" value="{{ $key }}" @checked(old('reason') === $key) required>
              <span>{{ $label }}</span>
            </label>
          @endforeach
        </div>
        @error('reason') <p class="pn-error">{{ $message }}</p> @enderror
      </div>
 
      <div class="pn-field pn-form-full">
        <span class="pn-label">روش مورد نظر شما</span>
        <div class="pn-choices">
          @foreach ($resolutions as $key => $label)
            <label class="pn-choice">
              <input type="radio" name="resolution" value="{{ $key }}" @checked(old('resolution') === $key) required>
              <span>{{ $label }}</span>
            </label>
          @endforeach
        </div>
        @error('resolution') <p class="pn-error">{{ $message }}</p> @enderror
      </div>
 
      <div class="pn-field pn-form-full">
        <label class="pn-label" for="description">توضیحات</label>
        <textarea id="description" name="description" rows="5" maxlength="1500"
                  class="pn-textarea @error('description') is-invalid @enderror"
                  placeholder="مشکل یا دلیل درخواستتان را بنویسید." required>{{ old('description') }}</textarea>
        <p class="pn-hint">اگر اثر آسیب دیده است، بنویسید دقیقاً چه آسیبی دیده؛ برای ارسال عکس هم بعد از ثبت درخواست با شما هماهنگ می‌کنیم.</p>
        @error('description') <p class="pn-error">{{ $message }}</p> @enderror
      </div>
 
      <div class="pn-field pn-form-full">
        <label class="pn-check">
          <input type="checkbox" name="accept_rules" value="1" @checked(old('accept_rules')) required>
          <span>
            <a href="{{ route('rule') }}" target="_blank" rel="noopener">قوانین و شرایط خرید</a> را درباره‌ی انصراف و مرجوعی خوانده‌ام.
          </span>
        </label>
        @error('accept_rules') <p class="pn-error">{{ $message }}</p> @enderror
      </div>
 
      <div class="pn-actions pn-form-full">
        <button type="submit" class="pn-btn" id="pn-return-submit">ثبت درخواست</button>
      </div>
    </form>
  </section>
 
  <script>
  document.addEventListener('DOMContentLoaded', function () {
      // جلوگیری از ثبت دوباره‌ی درخواست با دو بار کلیک
      var form = document.getElementById('pn-return-form');
      var btn = document.getElementById('pn-return-submit');
      if (form && btn) {
          form.addEventListener('submit', function () {
              btn.disabled = true;
              btn.textContent = 'در حال ثبت...';
          });
          window.addEventListener('pageshow', function (e) {
              if (e.persisted) { btn.disabled = false; btn.textContent = 'ثبت درخواست'; }
          });
      }
  });
  </script>
 
@endsection
 