@extends('admin.layouts.layoutMaster')
 
@section('title', 'تنظیمات پرداخت - پنل مدیریت')
 
@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> تنظیمات
</h4>
 
<div class="row g-4">

  @include('admin.apps.partials.settings-nav', ['active' => 'payments'])
 
  <!-- Options -->
  <div class="col-12 col-lg-8 pt-4 pt-lg-0">
 
    @if (session('success'))
      <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('warning'))
      <div class="alert alert-warning">{{ session('warning') }}</div>
    @endif
    @if ($errors->any())
      <div class="alert alert-danger">
        <ul class="mb-0">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    @if ($hasStoredMerchant)
      <div class="alert alert-warning" role="alert">
        در نسخه‌ی قبلی این صفحه یک «مرچنت‌کد» در پایگاه داده ذخیره شده بود. با زدن «ذخیره» در همین صفحه از پایگاه داده پاک می‌شود؛ مرچنت‌کد واقعی فقط باید در فایل <span dir="ltr">.env</span> سرور باشد.
      </div>
    @endif
 
    <!-- وضعیت زرین‌پال -->
    <div class="card mb-4">
      <div class="card-header">
        <h5 class="card-title m-0">پرداخت آنلاین: زرین‌پال</h5>
      </div>
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
          <span>مرچنت‌کد (در فایل <span dir="ltr">.env</span>)</span>
          @if ($merchantConfigured)
            <span class="badge bg-label-success rounded-pill">تنظیم شده</span>
          @else
            <span class="badge bg-label-danger rounded-pill">تنظیم نشده</span>
          @endif
        </div>
        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
          <span>حالت آزمایشی (Sandbox)</span>
          @if ($sandbox)
            <span class="badge bg-label-warning rounded-pill">روشن (پرداخت واقعی انجام نمی‌شود)</span>
          @else
            <span class="badge bg-label-success rounded-pill">خاموش (پرداخت واقعی)</span>
          @endif
        </div>
        <div class="d-flex justify-content-between align-items-center py-2">
          <span>محیط برنامه</span>
          <span class="badge {{ $isProduction ? 'bg-label-success' : 'bg-label-secondary' }} rounded-pill" dir="ltr">{{ app()->environment() }}</span>
        </div>

        <p class="text-muted small mt-3 mb-0">
          مرچنت‌کد و حالت آزمایشی به‌دلایل امنیتی از پنل قابل تغییر نیستند و فقط در فایل <span dir="ltr">.env</span> سرور
          (<span dir="ltr">ZARINPAL_MERCHANT_ID</span> و <span dir="ltr">ZARINPAL_SANDBOX</span>) تنظیم می‌شوند.
          روی سرور واقعی (<span dir="ltr">APP_ENV=production</span>) حالت آزمایشی خودکار خاموش است.
        </p>
      </div>
    </div>

    <form method="POST" action="{{ route('admin.ecommerce.settings.payments.update') }}">
      @csrf

      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">روش‌های پرداخت قابل نمایش به مشتری</h5>
          <p class="text-muted small mb-0 mt-1">حداقل یک روش باید فعال باشد.</p>
        </div>
        <div class="card-body">
          <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" id="online_payment_enabled" name="online_payment_enabled" value="1"
                   @checked(old('online_payment_enabled', ($settings['online_payment_enabled'] ?? '1') == '1'))>
            <label class="form-check-label" for="online_payment_enabled">پرداخت آنلاین با کارت بانکی (زرین‌پال)</label>
          </div>
          <p class="text-muted small mb-0">
            اگر خاموش باشد (مثلاً هنگام مشکل درگاه)، این روش به مشتری نشان داده نمی‌شود. پرداخت در محل (کالا) پشتیبانی نمی‌شود؛ برای «پس‌کرایه» (هزینه‌ی ارسال هنگام تحویل) به
            <a href="{{ route('admin.ecommerce.settings.shipping') }}">ارسال و تحویل</a> بروید.
          </p>
        </div>
      </div>

      @foreach ($bnpl as $key => $info)
        <div class="card mb-4">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title m-0">{{ $info['label'] }}</h5>
            @if ($info['configured'])
              <span class="badge bg-label-success rounded-pill">اطلاعات اتصال کامل است</span>
            @else
              <span class="badge bg-label-danger rounded-pill">اطلاعات اتصال (.env) کامل نیست</span>
            @endif
          </div>
          <div class="card-body">
            <div class="form-check form-switch mb-4">
              <input class="form-check-input" type="checkbox" id="{{ $key }}_enabled" name="{{ $key }}_enabled" value="1"
                     @checked(old($key . '_enabled', ($settings[$key . '_enabled'] ?? '0') == '1'))>
              <label class="form-check-label" for="{{ $key }}_enabled">فعال باشد (در سبد خرید و تسویه‌حساب نمایش داده شود)</label>
            </div>

            <div class="row g-4">
              <div class="col-12 col-md-6">
                <div class="form-floating form-floating-outline">
                  <input type="number" min="0" class="form-control" id="{{ $key }}_min_amount" name="{{ $key }}_min_amount"
                         value="{{ old($key . '_min_amount', $settings[$key . '_min_amount'] ?? '') }}">
                  <label for="{{ $key }}_min_amount">حداقل مبلغ سفارش (تومان)</label>
                </div>
              </div>
              <div class="col-12 col-md-6">
                <div class="form-floating form-floating-outline">
                  <input type="number" min="0" class="form-control" id="{{ $key }}_max_amount" name="{{ $key }}_max_amount"
                         value="{{ old($key . '_max_amount', $settings[$key . '_max_amount'] ?? '') }}">
                  <label for="{{ $key }}_max_amount">حداکثر مبلغ سفارش (تومان)</label>
                </div>
              </div>
            </div>
            <p class="text-muted small mt-2">
              مبلغ بر اساس «مبلغ پرداخت آنلاین» سفارش است (بعد از تخفیف و بدون پس‌کرایه). خالی یا صفر = بدون محدودیت. سقف و کف دقیق را قرارداد شما با {{ $info['label'] }} تعیین می‌کند؛ همان را اینجا بنویسید.
            </p>

            <hr>
            <p class="small mb-1"><b>آدرس بازگشت (Callback)</b> که باید به درگاه اعلام شود:</p>
            <p class="small mb-3"><span dir="ltr" class="user-select-all">{{ $info['callback'] }}</span></p>

            <p class="small mb-1"><b>کلیدهای لازم در فایل <span dir="ltr">.env</span> سرور</b> (بعد از دریافت از درگاه؛ هرگز در پنل نوشته نمی‌شوند):</p>
            <p class="small text-muted mb-0" dir="ltr" style="text-align:left">
              {{ $info['env_prefix'] }}_BASE_URL<br>
              {{ $info['env_prefix'] }}_CLIENT_ID<br>
              {{ $info['env_prefix'] }}_CLIENT_SECRET<br>
              {{ $info['env_prefix'] }}_USERNAME<br>
              {{ $info['env_prefix'] }}_PASSWORD
            </p>
          </div>
        </div>
      @endforeach

      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">نمایش در سبد خرید</h5>
        </div>
        <div class="card-body">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="bnpl_show_on_cart" name="bnpl_show_on_cart" value="1"
                   @checked(old('bnpl_show_on_cart', ($settings['bnpl_show_on_cart'] ?? '1') == '1'))>
            <label class="form-check-label" for="bnpl_show_on_cart">در سبد خرید، امکان پرداخت اقساطی و مبلغ تقریبی هر قسط نشان داده شود</label>
          </div>
        </div>
      </div>

      <div class="alert alert-info">
        <b>یادآوری قوانین پرداخت اقساطی:</b> قیمت اقساطی باید با قیمت نقدی یکی باشد و نباید بابت پرداخت اقساطی مبلغی به مشتری اضافه شود.
        درگاه‌ها پیش از فعال‌سازی، قرارداد، بررسی مستندات فنی و ثبت IP سرور و آدرس بازگشت را لازم دارند؛ تا آن موقع روش را فعال نکنید.
        سفارش پرداخت‌شده با اقساط را فقط از «لغو سفارش» در جزئیات سفارش برگردانید تا اقساط مشتری هم در درگاه لغو شود.
      </div>
 
      <div class="d-flex justify-content-end gap-3">
        <button type="submit" class="btn btn-primary">ذخیره</button>
      </div>
    </form>
  </div>
  <!-- /Options-->
</div>
 
@endsection