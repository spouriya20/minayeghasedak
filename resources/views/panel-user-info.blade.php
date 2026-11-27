@extends('layouts.panel')
 
@section('title', 'مینای قاصدک | اطلاعات حساب')
 
@section('panel-content')
  @php
      $avatarUrl = filled($customer->avatar) && is_file(public_path($customer->avatar)) ? asset($customer->avatar) : null;
  @endphp
 
  <header class="pn-head">
    <h1 class="pn-title">اطلاعات حساب</h1>
    <p class="pn-sub">نام و عکس پروفایل، و شماره‌ی موبایلی که با آن وارد می‌شوید.</p>
  </header>
 
  @if (session('success'))
    <div class="pn-alert pn-alert-success" role="status">{{ session('success') }}</div>
  @endif
 
  <!-- پروفایل -->
  <section class="pn-card">
    <h2 class="pn-card-title">پروفایل</h2>
    <p class="pn-card-sub">نام شما روی نظرها و سفارش‌ها (به‌عنوان نام گیرنده) استفاده می‌شود.</p>
 
    <form method="POST" action="{{ route('panel-user-info.update') }}" enctype="multipart/form-data" class="pn-form">
      @csrf
 
      <div class="pn-field pn-form-full">
        <span class="pn-label">عکس پروفایل <small>(اختیاری)</small></span>
        <div class="pn-photo">
          <span class="pn-photo-preview" id="pn-photo-preview">
            @if ($avatarUrl)
              <img src="{{ $avatarUrl }}" alt="عکس پروفایل">
            @else
              <i class="ri-user-3-line"></i>
            @endif
          </span>
          <div>
            <input type="file" id="image" name="image" accept="image/png,image/jpeg,image/webp">
            <p class="pn-hint" style="margin-top:6px;">فقط jpg، png یا webp؛ حداکثر ۲ مگابایت.</p>
            <p class="pn-error" id="pn-photo-error" hidden></p>
          </div>
        </div>
        @error('image') <p class="pn-error">{{ $message }}</p> @enderror
      </div>
 
      <div class="pn-field pn-form-full">
        <label class="pn-label" for="name">نام و نام‌خانوادگی</label>
        <input type="text" id="name" name="name" class="pn-input @error('name') is-invalid @enderror"
               value="{{ old('name', $customer->name) }}" maxlength="255" autocomplete="name" placeholder="مثلاً رضا اسدی">
        @error('name') <p class="pn-error">{{ $message }}</p> @enderror
      </div>
 
      <div class="pn-actions pn-form-full">
        <button type="submit" class="pn-btn">ذخیره‌ی اطلاعات</button>
      </div>
    </form>
  </section>
 
  <!-- شماره‌ی موبایل -->
  <section class="pn-card">
    <h2 class="pn-card-title">شماره‌ی موبایل</h2>
    <p class="pn-card-sub">با این شماره وارد حسابتان می‌شوید و کدهای تأیید به آن پیامک می‌شود.</p>
 
    <div class="pn-phone-current">
      <i class="ri-smartphone-line"></i>
      <span dir="ltr">{{ $customer->phone }}</span>
    </div>
 
    <form method="POST" action="{{ route('panel-user-info.phone.send-otp') }}" class="pn-form">
      @csrf
 
      <div class="pn-field">
        <label class="pn-label" for="new_phone">شماره‌ی موبایل جدید</label>
        <input type="text" id="new_phone" name="new_phone" class="pn-input pn-input-ltr @error('new_phone') is-invalid @enderror"
               value="{{ old('new_phone') }}" inputmode="tel" autocomplete="off" dir="ltr" placeholder="09123456789">
        @error('new_phone') <p class="pn-error">{{ $message }}</p> @enderror
        <p class="pn-hint">کد تأیید به شماره‌ی جدید پیامک می‌شود و فقط بعد از وارد کردن آن، شماره عوض می‌شود.</p>
      </div>
 
      <div class="pn-actions pn-form-full">
        <button type="submit" class="pn-btn pn-btn-ghost" id="pn-phone-submit">ارسال کد تأیید</button>
      </div>
    </form>
  </section>
 
  <script>
  document.addEventListener('DOMContentLoaded', function () {
      // پیش‌نمایش عکس و بررسی حجم پیش از آپلود (سرور هم دوباره بررسی می‌کند)
      var input = document.getElementById('image');
      var preview = document.getElementById('pn-photo-preview');
      var errorEl = document.getElementById('pn-photo-error');
      var MAX = 2 * 1024 * 1024;
 
      if (input && preview && errorEl) {
          input.addEventListener('change', function () {
              errorEl.hidden = true;
              var file = this.files && this.files[0];
              if (!file) return;
 
              if (file.size > MAX) {
                  errorEl.textContent = 'حجم عکس بیشتر از ۲ مگابایت است.';
                  errorEl.hidden = false;
                  this.value = '';
                  return;
              }
 
              var reader = new FileReader();
              reader.onload = function (e) {
                  preview.innerHTML = '';
                  var img = document.createElement('img');
                  img.src = e.target.result;
                  img.alt = 'پیش‌نمایش عکس';
                  preview.appendChild(img);
              };
              reader.readAsDataURL(file);
          });
      }
 
      // شماره‌ی جدید: ارقام فارسی و عربی هنگام تایپ لاتین می‌شوند
      var phone = document.getElementById('new_phone');
      if (phone) {
          phone.addEventListener('input', function () {
              var fixed = this.value.replace(/[\u06F0-\u06F9\u0660-\u0669]/g, function (digit) {
                  var code = digit.charCodeAt(0);
                  return String(code >= 0x06F0 ? code - 0x06F0 : code - 0x0660);
              });
              if (fixed !== this.value) this.value = fixed;
          });
      }
 
      // جلوگیری از ارسال دوباره‌ی کد (هر ارسال یک پیامک است)
      var phoneForm = phone ? phone.closest('form') : null;
      var phoneBtn = document.getElementById('pn-phone-submit');
      if (phoneForm && phoneBtn) {
          phoneForm.addEventListener('submit', function () {
              phoneBtn.disabled = true;
              phoneBtn.textContent = 'در حال ارسال...';
          });
          window.addEventListener('pageshow', function (e) {
              if (e.persisted) { phoneBtn.disabled = false; phoneBtn.textContent = 'ارسال کد تأیید'; }
          });
      }
  });
  </script>
 
@endsection
 