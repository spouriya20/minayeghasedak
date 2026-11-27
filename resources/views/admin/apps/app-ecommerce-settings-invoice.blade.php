@extends('admin.layouts.layoutMaster')

@section('title', 'تنظیمات فاکتور - پنل مدیریت')

@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> تنظیمات
</h4>

<div class="row g-4">

  @include('admin.apps.partials.settings-nav', ['active' => 'invoice'])

  <!-- Options -->
  <div class="col-12 col-lg-8 pt-4 pt-lg-0">

    @if (session('success'))
      <div class="alert alert-success alert-dismissible" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif
    @if ($errors->any())
      <div class="alert alert-danger" role="alert">
        @foreach ($errors->all() as $error)
          <div>{{ $error }}</div>
        @endforeach
      </div>
    @endif

    <form method="POST" action="{{ route('admin.ecommerce.settings.invoice.update') }}">
      @csrf


      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">مشخصات فروشنده روی فاکتور</h5>
          <small class="text-muted">فیلد خالی = مقدار پیش‌فرض (از «اطلاعات فروشگاه»). برای مخفی‌کردن یک مورد در آن فقط «-» بنویسید.</small>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="inv-title">عنوان فاکتور</label>
              <input id="inv-title" name="title" class="form-control" maxlength="60" value="{{ old('title', $values['title']) }}" placeholder="{{ $effective['title'] }}">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="inv-seller">نام فروشنده / نام حقوقی</label>
              <input id="inv-seller" name="seller_name" class="form-control" maxlength="120" value="{{ old('seller_name', $values['seller_name']) }}" placeholder="{{ $effective['seller_name'] }}">
            </div>
            <div class="col-12">
              <label class="form-label" for="inv-address">نشانی</label>
              <input id="inv-address" name="address" class="form-control" maxlength="250" value="{{ old('address', $values['address']) }}" placeholder="{{ $effective['address'] }}">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="inv-phone">تلفن</label>
              <input id="inv-phone" name="phone" class="form-control" dir="ltr" maxlength="40" value="{{ old('phone', $values['phone']) }}" placeholder="{{ $effective['phone'] }}">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="inv-postal">کد پستی (۱۰ رقم)</label>
              <input id="inv-postal" name="postal_code" class="form-control" dir="ltr" maxlength="10" value="{{ old('postal_code', $values['postal_code']) }}" placeholder="{{ $effective['postal_code'] }}">
            </div>
            <div class="col-md-4">
              <label class="form-label" for="inv-eco">کد اقتصادی</label>
              <input id="inv-eco" name="economic_code" class="form-control" dir="ltr" maxlength="14" value="{{ old('economic_code', $values['economic_code']) }}" placeholder="{{ $effective['economic_code'] }}">
            </div>
            <div class="col-md-4">
              <label class="form-label" for="inv-nid">شناسه‌ی ملی</label>
              <input id="inv-nid" name="national_id" class="form-control" dir="ltr" maxlength="11" value="{{ old('national_id', $values['national_id']) }}" placeholder="{{ $effective['national_id'] }}">
            </div>
            <div class="col-md-4">
              <label class="form-label" for="inv-reg">شماره ثبت</label>
              <input id="inv-reg" name="registration_no" class="form-control" dir="ltr" maxlength="15" value="{{ old('registration_no', $values['registration_no']) }}" placeholder="{{ $effective['registration_no'] }}">
            </div>
          </div>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">متن‌های پایین فاکتور</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label" for="inv-price-note">توضیح مبالغ</label>
              <input id="inv-price-note" name="price_note" class="form-control" maxlength="250" value="{{ old('price_note', $values['price_note']) }}" placeholder="{{ $effective['price_note'] }}">
            </div>
            <div class="col-12">
              <label class="form-label" for="inv-footer-note">یادداشت پایانی</label>
              <input id="inv-footer-note" name="footer_note" class="form-control" maxlength="250" value="{{ old('footer_note', $values['footer_note']) }}" placeholder="{{ $effective['footer_note'] }}">
            </div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="inv-logo" name="show_logo" value="1" @checked(old('show_logo', $effective['show_logo'] ? '1' : '0') == '1')>
                <label class="form-check-label" for="inv-logo">لوگوی فروشگاه روی فاکتور چاپ شود</label>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="d-flex justify-content-end gap-3 mb-4">
        <button type="submit" class="btn btn-primary">ذخیره‌ی تنظیمات فاکتور</button>
      </div>
    </form>

    <div class="card mb-4">
        <div class="card-body">
          <h6 class="mb-2">نمونه‌ی فاکتور</h6>
          @if ($sampleOrder)
            <p class="text-muted small">بعد از ذخیره، فاکتور آخرین سفارش پرداخت‌شده را ببینید.</p>
            <a href="{{ route('admin.ecommerce.order.invoice', $sampleOrder) }}" target="_blank" class="btn btn-outline-primary w-100">مشاهده‌ی نمونه</a>
          @else
            <p class="text-muted small mb-0">هنوز سفارش پرداخت‌شده‌ای وجود ندارد.</p>
          @endif
          <hr>
          <p class="text-muted small mb-0">
            این فاکتور «فاکتور فروش» داخلی فروشگاه است و جایگزین فاکتور الکترونیکی سامانه مودیان نیست. درباره‌ی نیاز به صدور
            فاکتور رسمی و کدهای مالیاتی با حسابدار خود مشورت کنید.
          </p>
        </div>
      </div>
  </div>
  <!-- /Options-->
</div>
@endsection
