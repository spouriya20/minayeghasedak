@extends('admin.layouts.layoutMaster')
 
@section('title', 'تنظیمات ارسال و تحویل - پنل مدیریت')
 
@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> تنظیمات
</h4>
 
<div class="row g-4">

  @include('admin.apps.partials.settings-nav', ['active' => 'shipping'])
 
  <!-- Options -->
  <div class="col-12 col-lg-8 pt-4 pt-lg-0">
 
    @if (session('success'))
      <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
      <div class="alert alert-danger">
        <p class="mb-2 fw-bold">ذخیره نشد؛ لطفاً موارد زیر را اصلاح کنید:</p>
        <ul class="mb-0">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif
 
    <div class="alert alert-info d-flex align-items-center" role="alert">
      <i class="mdi mdi-information-outline me-2"></i>
      <div>
        این تنظیمات مستقیم روی تسویه‌حساب سایت اعمال می‌شود: مشتری فقط روش‌های «فعال» را می‌بیند و هزینه‌ی هر روش همین‌جا حساب می‌شود.
        تا وقتی چیزی ذخیره نکنید، یک روش ارسال ساده با هزینه‌ی پیش‌فرض (ارسال رایگان) استفاده می‌شود.
      </div>
    </div>
 
    <form method="POST" action="{{ route('admin.ecommerce.settings.shipping.update') }}">
      @csrf
 
      <!-- روش‌های ارسال -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">روش‌های ارسال</h5>
          <p class="text-muted small mb-0 mt-1">
            حداقل یک روش باید فعال باشد. هزینه‌ی صفر یعنی ارسال رایگان با آن روش.
            «پس‌کرایه» یعنی مشتری هزینه‌ی ارسال را موقع تحویل به پیک/پست می‌دهد؛ آن مبلغ جزو پرداخت آنلاین یا اقساطی نیست و در سفارش، رسید و فاکتور جدا نوشته می‌شود.
          </p>
        </div>
        <div class="card-body">

          @php
            $methodRows = [
              ['post_pishtaz',  'پست پیشتاز'],
              ['post_normal',   'پست عادی'],
              ['motor_courier', 'پیک موتوری (فقط داخل شهر مبدأ)'],
            ];
          @endphp

          @foreach ($methodRows as $methodRow)
            @php [$key, $label] = $methodRow; @endphp
            <div class="row g-4 align-items-center {{ $loop->last ? '' : 'mb-4 pb-4 border-bottom' }}">
              <div class="col-12 col-md-6">
                <div class="form-check form-switch">
                  <input class="form-check-input" type="checkbox" id="{{ $key }}_enabled" name="{{ $key }}_enabled" value="1"
                         @checked(old($key . '_enabled', ($settings[$key . '_enabled'] ?? '0') == '1'))>
                  <label class="form-check-label" for="{{ $key }}_enabled">{{ $label }}</label>
                </div>
              </div>
              <div class="col-12 col-md-6">
                <div class="form-floating form-floating-outline">
                  <input type="number" min="0" class="form-control" id="{{ $key }}_cost" name="{{ $key }}_cost"
                         value="{{ old($key . '_cost', $settings[$key . '_cost'] ?? '') }}">
                  <label for="{{ $key }}_cost">هزینه (تومان)</label>
                </div>
              </div>
              <div class="col-12">
                <div class="form-check form-switch">
                  <input class="form-check-input" type="checkbox" id="{{ $key }}_postpaid" name="{{ $key }}_postpaid" value="1"
                         @checked(old($key . '_postpaid', ($settings[$key . '_postpaid'] ?? '0') == '1'))>
                  <label class="form-check-label" for="{{ $key }}_postpaid">پس‌کرایه: هزینه‌ی ارسال هنگام تحویل پرداخت شود</label>
                </div>
              </div>
            </div>
          @endforeach
 
        </div>
      </div>
 
      <!-- ارسال رایگان و زمان تحویل -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">ارسال رایگان و زمان‌بندی</h5>
        </div>
        <div class="card-body">
          <div class="row g-4">
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <input type="number" min="0" class="form-control" id="free_shipping_threshold" name="free_shipping_threshold"
                       value="{{ old('free_shipping_threshold', $settings['free_shipping_threshold'] ?? '') }}">
                <label for="free_shipping_threshold">سقف مبلغ برای ارسال رایگان (تومان)</label>
              </div>
              <p class="text-muted small mt-1">سفارش‌هایی که مبلغشان (بعد از کسر تخفیف) به این عدد برسد، با همه‌ی روش‌ها رایگان ارسال می‌شوند. خالی بگذارید اگر ارسال رایگان ندارید. در سبد خرید هم به مشتری می‌گوییم چقدر تا ارسال رایگان مانده.</p>
            </div>
 
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="estimated_delivery_text" name="estimated_delivery_text"
                       value="{{ old('estimated_delivery_text', $settings['estimated_delivery_text'] ?? '') }}"
                       placeholder="مثال: ۳ تا ۵ روز کاری">
                <label for="estimated_delivery_text">زمان تقریبی تحویل</label>
              </div>
              <p class="text-muted small mt-1">در تسویه‌حساب زیر روش‌های ارسال و در صفحه‌ی قوانین نمایش داده می‌شود.</p>
            </div>
 
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="shipping_origin_city" name="shipping_origin_city"
                       value="{{ old('shipping_origin_city', $settings['shipping_origin_city'] ?? '') }}"
                       placeholder="مثال: شیراز">
                <label for="shipping_origin_city">مبدأ ارسال (شهر فروشگاه)</label>
              </div>
              <p class="text-muted small mt-1">«پیک موتوری» فقط برای مشتری‌هایی نمایش داده می‌شود که شهر مقصدشان با این شهر یکی باشد.</p>
            </div>
          </div>
        </div>
      </div>
 
      <div class="d-flex justify-content-end gap-3">
        <button type="submit" class="btn btn-primary">ذخیره</button>
      </div>
    </form>
  </div>
  <!-- /Options-->
</div>
 
@endsection