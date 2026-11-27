@extends('admin.layouts.layoutMaster')

@section('title', ($coupon ? 'ویرایش' : 'ساخت') . ' کد تخفیف - پنل مدیریت')

@section('content')
@php
    $isEdit = (bool) $coupon;
    $v = fn (string $key, $default = '') => old($key, $coupon ? ($coupon->{$key} ?? $default) : $default);
    $type = old('type', $coupon ? $coupon->type : 'percentage');
    $startsText = old('starts_at', ($coupon && $coupon->starts_at) ? \App\Support\Jalali::format($coupon->starts_at, true) : '');
    $expiresText = old('expires_at', ($coupon && $coupon->expires_at) ? \App\Support\Jalali::format($coupon->expires_at, true) : '');
    $active = old('is_active', $coupon ? ($coupon->is_active ? '1' : '0') : '1') == '1';
@endphp

<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه / کدهای تخفیف /</span> {{ $isEdit ? 'ویرایش «' . $coupon->code . '»' : 'ساخت کد جدید' }}
</h4>

@if (session('success'))
  <div class="alert alert-success alert-dismissible" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
@endif
@if ($errors->any())
  <div class="alert alert-danger" role="alert">
    <p class="mb-2 fw-bold">ذخیره نشد؛ لطفاً موارد زیر را اصلاح کنید:</p>
    <ul class="mb-0">
      @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
  </div>
@endif

<form method="POST" action="{{ $isEdit ? route('admin.ecommerce.coupon.update', $coupon) : route('admin.ecommerce.coupon.store') }}">
  @csrf
  @if ($isEdit) @method('PUT') @endif

  <div class="row">
    <div class="col-12 col-lg-8">

      <div class="card mb-4">
        <div class="card-header"><h5 class="card-title m-0">مشخصات کد</h5></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="c-code">کد تخفیف</label>
              <input id="c-code" name="code" class="form-control" dir="ltr" maxlength="30" value="{{ $v('code') }}" placeholder="NOROUZ25" required>
              <div class="form-text">حرف انگلیسی، عدد، خط تیره و زیرخط. حروف خودکار بزرگ می‌شوند. مشتری بدون حساسیت به بزرگی و کوچکی حروف می‌نویسد.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="c-desc">توضیح داخلی (مشتری نمی‌بیند)</label>
              <input id="c-desc" name="description" class="form-control" maxlength="255" value="{{ $v('description') }}" placeholder="مثلاً: جشنواره‌ی نوروز">
            </div>

            <div class="col-md-4">
              <label class="form-label" for="c-type">نوع تخفیف</label>
              <select id="c-type" name="type" class="form-select">
                <option value="percentage" @selected($type === 'percentage')>درصدی</option>
                <option value="fixed" @selected($type === 'fixed')>مبلغ ثابت (تومان)</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="c-value"><span id="c-value-label">{{ $type === 'percentage' ? 'درصد تخفیف' : 'مبلغ تخفیف (تومان)' }}</span></label>
              <input id="c-value" name="value" type="text" inputmode="numeric" class="form-control" dir="ltr" value="{{ $v('value') }}" required>
            </div>
            <div class="col-md-4" id="c-max-wrap">
              <label class="form-label" for="c-max">سقف مبلغ تخفیف (تومان)</label>
              <input id="c-max" name="max_discount_amount" type="text" inputmode="numeric" class="form-control" dir="ltr" value="{{ $v('max_discount_amount') }}">
              <div class="form-text">فقط برای کد درصدی؛ خالی = بدون سقف.</div>
            </div>
          </div>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header"><h5 class="card-title m-0">شرایط و محدودیت‌ها</h5></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label" for="c-min">حداقل مبلغ سفارش (تومان)</label>
              <input id="c-min" name="min_order_amount" type="text" inputmode="numeric" class="form-control" dir="ltr" value="{{ $v('min_order_amount') }}">
              <div class="form-text">بر اساس جمع اقلام سبد؛ خالی = بدون حداقل.</div>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="c-limit">سقف کل استفاده</label>
              <input id="c-limit" name="usage_limit" type="text" inputmode="numeric" class="form-control" dir="ltr" value="{{ $v('usage_limit') }}">
              <div class="form-text">مثلاً ۱۰۰ نفر اول؛ خالی = نامحدود.</div>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="c-per">سقف هر مشتری</label>
              <input id="c-per" name="usage_limit_per_customer" type="text" inputmode="numeric" class="form-control" dir="ltr" value="{{ $v('usage_limit_per_customer') }}">
              <div class="form-text">مثلاً ۱ = هر مشتری یک بار؛ خالی = نامحدود.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="c-start">شروع اعتبار (شمسی)</label>
              <input id="c-start" name="starts_at" type="text" class="form-control" dir="ltr" value="{{ $startsText }}" placeholder="1405/09/01 یا 1405/09/01 14:30">
              <div class="form-text">خالی = از همین حالا.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="c-end">پایان اعتبار (شمسی)</label>
              <input id="c-end" name="expires_at" type="text" class="form-control" dir="ltr" value="{{ $expiresText }}" placeholder="1405/09/30 یا 1405/09/30 23:59">
              <div class="form-text">بدون ساعت = تا پایان همان روز؛ خالی = بدون پایان. ساعت‌ها به وقت تهران است.</div>
            </div>
            <div class="col-12">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="c-active" name="is_active" value="1" @checked($active)>
                <label class="form-check-label" for="c-active">فعال باشد</label>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="d-flex gap-3 mb-4">
        <button type="submit" class="btn btn-primary">{{ $isEdit ? 'ذخیره‌ی تغییرات' : 'ساخت کد' }}</button>
        <a href="{{ route('admin.ecommerce.coupon.list') }}" class="btn btn-outline-secondary">بازگشت به لیست</a>
      </div>
    </div>

    <div class="col-12 col-lg-4">
      <div class="card mb-4">
        <div class="card-body">
          <h6 class="mb-2">نکته‌های امنیتی و کاربردی</h6>
          <ul class="small text-muted ps-3 mb-0">
            <li>تخفیف و همه‌ی شرط‌ها هنگام ثبت سفارش دوباره سمت سرور بررسی می‌شوند؛ مشتری نمی‌تواند مبلغ را دستکاری کند.</li>
            <li>ظرفیت کد هنگام شروع پرداخت رزرو می‌شود و اگر پرداخت انجام نشد برمی‌گردد.</li>
            <li>برای کد ساده و قابل‌حدس (مثل OFF10) حتماً «سقف هر مشتری» و «سقف کل» بگذارید.</li>
            <li>تخفیف پرداخت اقساطی هم اعمال می‌شود؛ قیمت اقساطی و نقدی یکی می‌ماند.</li>
          </ul>
        </div>
      </div>

      @if ($isEdit)
        <div class="card mb-4">
          <div class="card-body">
            <h6 class="mb-3">آمار استفاده</h6>
            <p class="mb-1">رزرو یا استفاده (شامل در انتظار پرداخت): <b>{{ $coupon->used_count }}</b></p>
            <h6 class="mt-4 mb-2">آخرین استفاده‌ها</h6>
            @forelse ($recentUsages as $usage)
              <div class="d-flex justify-content-between border-bottom py-2 small">
                <span>
                  @if ($usage->order)
                    <a href="{{ route('admin.ecommerce.order.details', $usage->order) }}" dir="ltr">{{ $usage->order->display_number }}</a>
                    <span class="text-muted">({{ $usage->order->payment_status === 'paid' ? 'پرداخت‌شده' : 'پرداخت‌نشده' }})</span>
                  @else — @endif
                </span>
                <span class="text-muted">{{ $usage->created_at ? \App\Support\Jalali::format($usage->created_at, false) : '' }}</span>
              </div>
            @empty
              <p class="text-muted small mb-0">هنوز استفاده‌ای ثبت نشده است.</p>
            @endforelse
          </div>
        </div>
      @endif
    </div>
  </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var type = document.getElementById('c-type');
  var label = document.getElementById('c-value-label');
  var maxWrap = document.getElementById('c-max-wrap');

  function sync() {
    var pct = type.value === 'percentage';
    label.textContent = pct ? 'درصد تخفیف' : 'مبلغ تخفیف (تومان)';
    maxWrap.style.display = pct ? '' : 'none';
  }

  type.addEventListener('change', sync);
  sync();
});
</script>
@endsection