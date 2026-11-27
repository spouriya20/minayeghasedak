@extends('layouts.panel')
 
@section('title', 'مینای قاصدک | آدرس‌ها')
 
@section('panel-content')
  @php
      $hasAddress = filled($customer->address);
 
      $provinces = [
          'آذربایجان شرقی', 'آذربایجان غربی', 'اردبیل', 'اصفهان', 'البرز', 'ایلام', 'بوشهر', 'تهران',
          'چهارمحال و بختیاری', 'خراسان جنوبی', 'خراسان رضوی', 'خراسان شمالی', 'خوزستان', 'زنجان', 'سمنان',
          'سیستان و بلوچستان', 'فارس', 'قزوین', 'قم', 'کردستان', 'کرمان', 'کرمانشاه', 'کهگیلویه و بویراحمد',
          'گلستان', 'گیلان', 'لرستان', 'مازندران', 'مرکزی', 'هرمزگان', 'همدان', 'یزد',
      ];
 
      $selectedProvince = old('province', $customer->province);
 
      // اگر قبلاً استان را آزاد تایپ کرده و در این فهرست نیست، همان مقدار هم گزینه می‌شود تا از دست نرود
      if (filled($selectedProvince) && ! in_array($selectedProvince, $provinces, true)) {
          array_unshift($provinces, $selectedProvince);
      }
  @endphp
 
  <header class="pn-head">
    <h1 class="pn-title">آدرس</h1>
    <p class="pn-sub">آدرسی که سفارش‌هایتان به آن ارسال می‌شود.</p>
  </header>
 
  @if (session('success'))
    <div class="pn-alert pn-alert-success" role="status">{{ session('success') }}</div>
  @endif
 
  @if ($errors->any())
    <div class="pn-alert pn-alert-error" role="alert">آدرس ذخیره نشد؛ لطفاً موارد مشخص‌شده را اصلاح کنید.</div>
  @endif
 
  @if ($hasAddress)
    <section class="pn-card">
      <h2 class="pn-card-title">آدرس فعلی</h2>
 
      <div class="pn-address">
        <p class="pn-address-main">{{ $customer->address }}</p>
        <div class="pn-address-meta">
          @if (filled($customer->city) || filled($customer->province))
            <span><i class="ri-map-pin-line"></i>{{ collect([$customer->city, $customer->province])->filter()->implode('، ') }}</span>
          @endif
          @if (filled($customer->postal_code))
            <span><i class="ri-mail-send-line"></i><bdi>{{ $customer->postal_code }}</bdi></span>
          @endif
          <span><i class="ri-user-3-line"></i>{{ filled($customer->name) ? $customer->name : 'نام ثبت نشده' }}</span>
          <span><i class="ri-phone-line"></i><bdi>{{ $customer->phone }}</bdi></span>
        </div>
      </div>
 
      @unless (filled($customer->name))
        <p class="pn-hint" style="margin-top:12px;">
          نام گیرنده‌ی سفارش از نام حساب شما خوانده می‌شود؛ <a href="{{ route('panel-user-info') }}">نامتان را کامل کنید</a>.
        </p>
      @endunless
    </section>
  @endif
 
  <section class="pn-card">
    <h2 class="pn-card-title">{{ $hasAddress ? 'ویرایش آدرس' : 'ثبت آدرس' }}</h2>
    <p class="pn-card-sub">
      {{ $hasAddress ? 'اطلاعات را تغییر دهید و ذخیره کنید.' : 'هنوز آدرسی ثبت نکرده‌اید. اطلاعات زیر را کامل کنید.' }}
    </p>
 
    <form method="POST" action="{{ route('panel-address.update') }}" class="pn-form">
      @csrf
 
      <div class="pn-field">
        <label class="pn-label" for="province">استان</label>
        <select id="province" name="province" class="pn-select @error('province') is-invalid @enderror" required>
          <option value="">انتخاب کنید</option>
          @foreach ($provinces as $province)
            <option value="{{ $province }}" @selected($selectedProvince === $province)>{{ $province }}</option>
          @endforeach
        </select>
        @error('province') <p class="pn-error">{{ $message }}</p> @enderror
      </div>
 
      <div class="pn-field">
        <label class="pn-label" for="city">شهر</label>
        <input type="text" id="city" name="city" class="pn-input @error('city') is-invalid @enderror"
               value="{{ old('city', $customer->city) }}" placeholder="مثلاً شیراز" autocomplete="address-level2" required>
        @error('city') <p class="pn-error">{{ $message }}</p> @enderror
      </div>
 
      <div class="pn-field pn-form-full">
        <label class="pn-label" for="address">آدرس دقیق</label>
        <textarea id="address" name="address" rows="3" class="pn-textarea @error('address') is-invalid @enderror"
                  style="min-height:100px;" placeholder="خیابان، کوچه، پلاک، واحد" autocomplete="street-address" required>{{ old('address', $customer->address) }}</textarea>
        @error('address') <p class="pn-error">{{ $message }}</p> @enderror
      </div>
 
      <div class="pn-field">
        <label class="pn-label" for="postal_code">کد پستی <small>(۱۰ رقم)</small></label>
        <input type="text" id="postal_code" name="postal_code" class="pn-input pn-input-ltr @error('postal_code') is-invalid @enderror"
               value="{{ old('postal_code', $customer->postal_code) }}" inputmode="numeric" maxlength="10"
               autocomplete="postal-code" dir="ltr">
        @error('postal_code') <p class="pn-error">{{ $message }}</p> @enderror
      </div>
 
      <div class="pn-actions pn-form-full">
        <button type="submit" class="pn-btn">{{ $hasAddress ? 'ذخیره‌ی تغییرات' : 'ثبت آدرس' }}</button>
      </div>
    </form>
  </section>
 
  <script>
  document.addEventListener('DOMContentLoaded', function () {
      // کد پستی: ارقام فارسی و عربی هنگام تایپ لاتین می‌شوند و غیر از رقم پاک می‌شود
      var postal = document.getElementById('postal_code');
      if (postal) {
          postal.addEventListener('input', function () {
              var fixed = this.value
                  .replace(/[\u06F0-\u06F9\u0660-\u0669]/g, function (digit) {
                      var code = digit.charCodeAt(0);
                      return String(code >= 0x06F0 ? code - 0x06F0 : code - 0x0660);
                  })
                  .replace(/\D/g, '')
                  .slice(0, 10);
              if (fixed !== this.value) this.value = fixed;
          });
      }
  });
  </script>
 
@endsection
 