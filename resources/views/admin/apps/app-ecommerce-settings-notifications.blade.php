@extends('admin.layouts.layoutMaster')
 
@section('title', 'تنظیمات اعلان‌ها - پنل مدیریت')
 
@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> تنظیمات
</h4>
 
<div class="row g-4">

  @include('admin.apps.partials.settings-nav', ['active' => 'notifications'])
 
  <!-- Options -->
  <div class="col-12 col-lg-8 pt-4 pt-lg-0">
 
    @if (session('success'))
      <div class="alert alert-success">{{ session('success') }}</div>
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
 
    <div class="alert alert-info d-flex align-items-center" role="alert">
      <i class="mdi mdi-information-outline me-2"></i>
      <div>
        انتخاب‌های این صفحه ذخیره می‌شوند، ولی پیامک واقعی بعد از خرید و اتصال «پنل پیامکی سفارش‌ها» ارسال خواهد شد.
        فعلاً فقط پیامک ورود (کد تأیید) فعال است.
      </div>
    </div>
 
    <form method="POST" action="{{ route('admin.ecommerce.settings.notifications.update') }}">
      @csrf
 
      <!-- پیامک‌های سفارش -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">پیامک‌های وضعیت سفارش (برای مشتری)</h5>
        </div>
        <div class="card-body">
          <div class="row g-4">
            @foreach ([
              ['sms_notify_order_placed',    'ارسال پیامک بعد از پرداخت موفق و ثبت سفارش'],
              ['sms_send_invoice_link',      'ارسال لینک فاکتور در همان پیامک'],
              ['sms_notify_order_shipped',   'ارسال پیامک هنگام ارسال سفارش (همراه کد رهگیری)'],
              ['sms_notify_order_delivered', 'ارسال پیامک هنگام تحویل سفارش'],
              ['sms_notify_order_cancelled', 'ارسال پیامک هنگام لغو سفارش'],
            ] as $notifyRow)
              @php [$key, $label] = $notifyRow; @endphp
              <div class="col-12">
                <div class="form-check form-switch">
                  <input class="form-check-input" type="checkbox" id="{{ $key }}" name="{{ $key }}" value="1"
                         @checked(old($key, ($settings[$key] ?? '0') == '1'))>
                  <label class="form-check-label" for="{{ $key }}">{{ $label }}</label>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
 
      <!-- اطلاع‌رسانی به ادمین -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">اطلاع‌رسانی سفارش جدید به ادمین</h5>
        </div>
        <div class="card-body">
          <div class="row g-4">
            <div class="col-12 col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="admin_notification_phone" name="admin_notification_phone" dir="ltr"
                       value="{{ old('admin_notification_phone', $settings['admin_notification_phone'] ?? '') }}"
                       placeholder="09xxxxxxxxx">
                <label for="admin_notification_phone">شماره موبایل ادمین</label>
              </div>
            </div>
            <div class="col-12 col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="email" class="form-control" id="admin_notification_email" name="admin_notification_email" dir="ltr"
                       value="{{ old('admin_notification_email', $settings['admin_notification_email'] ?? '') }}">
                <label for="admin_notification_email">ایمیل ادمین (اختیاری)</label>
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
