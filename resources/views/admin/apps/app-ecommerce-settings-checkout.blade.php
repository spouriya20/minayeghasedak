@extends('admin.layouts.layoutMaster')
 
@section('title', 'تنظیمات تسویه‌حساب - پنل مدیریت')
 
@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> تنظیمات
</h4>
 
<div class="row g-4">

  @include('admin.apps.partials.settings-nav', ['active' => 'checkout'])
 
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
      <div>این تنظیمات مستقیم روی سبد خرید، تسویه‌حساب، صفحه‌ی نتیجه‌ی سفارش و رسید اعمال می‌شود.</div>
    </div>
 
    <form method="POST" action="{{ route('admin.ecommerce.settings.checkout.update') }}">
      @csrf
 
      <!-- قوانین سفارش -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">قوانین ثبت سفارش</h5>
        </div>
        <div class="card-body">
          <div class="row g-4">
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <input type="number" min="0" class="form-control" id="min_order_amount" name="min_order_amount"
                       value="{{ old('min_order_amount', $settings['min_order_amount'] ?? '') }}">
                <label for="min_order_amount">حداقل مبلغ سفارش (تومان)</label>
              </div>
              <p class="text-muted small mt-1">مجموع اقلام سبد (پیش از تخفیف و ارسال) باید به این مبلغ برسد. خالی بگذارید اگر محدودیتی نمی‌خواهید.</p>
            </div>

            <div class="col-12 col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="number" min="1" max="50" class="form-control" id="max_qty_per_item" name="max_qty_per_item"
                       value="{{ old('max_qty_per_item', $settings['max_qty_per_item'] ?? config('shop.max_qty_per_item', 10)) }}">
                <label for="max_qty_per_item">حداکثر تعداد از هر اثر در یک سفارش</label>
              </div>
              <p class="text-muted small mt-1">سقف دیگر، موجودی انبار است.</p>
            </div>

            <div class="col-12 col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="number" min="5" max="180" class="form-control" id="reservation_minutes" name="reservation_minutes"
                       value="{{ old('reservation_minutes', $settings['reservation_minutes'] ?? config('shop.reservation_minutes', 30)) }}">
                <label for="reservation_minutes">مهلت پرداخت (دقیقه)</label>
              </div>
              <p class="text-muted small mt-1">اثر برای مشتری رزرو می‌شود؛ اگر در این مدت پرداخت تأیید نشود، سفارش لغو و اثر آزاد می‌شود.</p>
            </div>
 
            <div class="col-12">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="require_terms_acceptance" name="require_terms_acceptance" value="1"
                       @checked(old('require_terms_acceptance', ($settings['require_terms_acceptance'] ?? '1') == '1'))>
                <label class="form-check-label" for="require_terms_acceptance">
                  الزام به تأیید «قوانین و شرایط خرید» قبل از پرداخت
                </label>
              </div>
              <p class="text-muted small mt-1">توصیه می‌شود روشن بماند؛ زمان تأیید قوانین برای هر سفارش ثبت می‌شود و در اختلاف‌ها مدرک است.</p>
            </div>
 
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="order_number_prefix" name="order_number_prefix" maxlength="10" dir="ltr"
                       value="{{ old('order_number_prefix', $settings['order_number_prefix'] ?? 'MQ-') }}"
                       placeholder="MQ-">
                <label for="order_number_prefix">پیشوند شماره سفارش</label>
              </div>
              <p class="text-muted small mt-1">فقط حرف انگلیسی، عدد و خط تیره (حداکثر ۱۰ کاراکتر). با تغییر آن، نمایش شماره‌ی همه‌ی سفارش‌ها (حتی قبلی‌ها) عوض می‌شود.</p>
            </div>
          </div>
        </div>
      </div>
 
      <!-- پیام موفقیت -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">پیام بعد از ثبت سفارش</h5>
        </div>
        <div class="card-body">
          <div class="form-floating form-floating-outline">
            <textarea class="form-control" id="order_success_message" name="order_success_message" style="height:100px">{{ old('order_success_message', $settings['order_success_message'] ?? '') }}</textarea>
            <label for="order_success_message">متنی که بعد از پرداخت موفق به مشتری نشان داده می‌شود</label>
          </div>
          <p class="text-muted small mt-1">خالی بگذارید تا متن پیش‌فرض نمایش داده شود.</p>
        </div>
      </div>

      <!-- متن‌های حقوقی -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">متن‌های حقوقی رسید</h5>
          <p class="text-muted small mb-0 mt-1">این‌ها بعد از پرداخت موفق در صفحه‌ی رسید دیده می‌شوند (ماده ۳۴ قانون تجارت الکترونیکی). پیش از راه‌اندازی، یک بار مشاور حقوقی متن را ببیند.</p>
        </div>
        <div class="card-body">
          <div class="row g-4">
            <div class="col-12 col-md-4">
              <div class="form-floating form-floating-outline">
                <input type="number" min="1" max="30" class="form-control" id="withdrawal_days" name="withdrawal_days"
                       value="{{ old('withdrawal_days', $settings['withdrawal_days'] ?? config('shop.legal.withdrawal_days', 7)) }}">
                <label for="withdrawal_days">مهلت انصراف (روز)</label>
              </div>
            </div>
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <textarea class="form-control" id="warranty_text" name="warranty_text" style="height:110px">{{ old('warranty_text', $settings['warranty_text'] ?? config('shop.legal.warranty_text')) }}</textarea>
                <label for="warranty_text">متن ضمانت و خدمات پس از فروش</label>
              </div>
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
