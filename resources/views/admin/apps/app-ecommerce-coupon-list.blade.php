@extends('admin.layouts.layoutMaster')

@section('title', 'کدهای تخفیف - پنل مدیریت')

@section('content')
@php
    $statusBadges = [
        'active'    => ['فعال', 'bg-label-success'],
        'scheduled' => ['زمان‌بندی‌شده', 'bg-label-info'],
        'expired'   => ['منقضی', 'bg-label-secondary'],
        'exhausted' => ['ظرفیت تمام', 'bg-label-warning'],
        'inactive'  => ['غیرفعال', 'bg-label-danger'],
    ];
    $statusFilters = ['all' => 'همه', 'active' => 'فعال', 'scheduled' => 'زمان‌بندی‌شده', 'expired' => 'منقضی', 'exhausted' => 'ظرفیت تمام', 'inactive' => 'غیرفعال'];
@endphp

<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> کدهای تخفیف
</h4>

@if (session('success'))
  <div class="alert alert-success alert-dismissible" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
@endif

<div class="card mb-4">
  <div class="card-body">
    <form method="GET" action="{{ route('admin.ecommerce.coupon.list') }}" class="row g-3 align-items-end">
      <div class="col-12 col-md-5">
        <label class="form-label" for="coupon-q">جست‌وجو (کد یا توضیح)</label>
        <input id="coupon-q" type="text" name="q" class="form-control" value="{{ $search }}" placeholder="مثال: NOROUZ">
      </div>
      <div class="col-12 col-md-4">
        <label class="form-label" for="coupon-status">وضعیت</label>
        <select id="coupon-status" name="status" class="form-select">
          @foreach ($statusFilters as $key => $label)
            <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-12 col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-outline-primary flex-fill">فیلتر</button>
        <a href="{{ route('admin.ecommerce.coupon.create') }}" class="btn btn-primary flex-fill">ساخت کد جدید</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table">
      <thead class="table-light">
        <tr>
          <th>کد</th>
          <th>تخفیف</th>
          <th>شرایط</th>
          <th>استفاده</th>
          <th>اعتبار</th>
          <th>وضعیت</th>
          <th class="text-center">عملیات</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($coupons as $coupon)
          @php $badge = $statusBadges[$coupon->status_key]; @endphp
          <tr>
            <td>
              <span class="fw-medium" dir="ltr">{{ $coupon->code }}</span>
              @if ($coupon->description)<br><small class="text-muted">{{ $coupon->description }}</small>@endif
            </td>
            <td>
              @if ($coupon->type === 'percentage')
                {{ $coupon->value }}٪
                @if ($coupon->max_discount_amount)<br><small class="text-muted">حداکثر {{ number_format($coupon->max_discount_amount) }} تومان</small>@endif
              @else
                {{ number_format($coupon->value) }} تومان
              @endif
            </td>
            <td>
              <small>
                حداقل سفارش: {{ $coupon->min_order_amount ? number_format($coupon->min_order_amount) . ' تومان' : '—' }}<br>
                سقف هر مشتری: {{ $coupon->usage_limit_per_customer ?: '—' }}
              </small>
            </td>
            <td>
              <small>
                {{ $coupon->paid_usages_count }} پرداخت‌شده
                @if ($coupon->usage_limit) از {{ $coupon->usage_limit }} @endif
                @if ($coupon->used_count > $coupon->paid_usages_count)<br><span class="text-muted">{{ $coupon->used_count - $coupon->paid_usages_count }} در انتظار پرداخت</span>@endif
              </small>
            </td>
            <td>
              <small>
                از: {{ $coupon->starts_at ? \App\Support\Jalali::format($coupon->starts_at, false) : 'همین حالا' }}<br>
                تا: {{ $coupon->expires_at ? \App\Support\Jalali::format($coupon->expires_at, false) : 'بدون پایان' }}
              </small>
            </td>
            <td><span class="badge rounded-pill {{ $badge[1] }}">{{ $badge[0] }}</span></td>
            <td class="text-center text-nowrap">
              <a href="{{ route('admin.ecommerce.coupon.edit', $coupon) }}" class="btn btn-sm btn-icon" title="ویرایش"><i class="mdi mdi-pencil-outline"></i></a>
              <form method="POST" action="{{ route('admin.ecommerce.coupon.toggle', $coupon) }}" class="d-inline">
                @csrf @method('PATCH')
                <button type="submit" class="btn btn-sm btn-icon" title="{{ $coupon->is_active ? 'غیرفعال کردن' : 'فعال کردن' }}">
                  <i class="mdi {{ $coupon->is_active ? 'mdi-toggle-switch' : 'mdi-toggle-switch-off-outline' }}"></i>
                </button>
              </form>
              <form method="POST" action="{{ route('admin.ecommerce.coupon.destroy', $coupon) }}" class="d-inline"
                    onsubmit="return confirm('این کد حذف شود؟ (اگر قبلاً استفاده شده باشد فقط غیرفعال می‌شود)');">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-sm btn-icon text-danger" title="حذف"><i class="mdi mdi-delete-outline"></i></button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted py-4">کد تخفیفی پیدا نشد.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if ($coupons->hasPages())
    <div class="card-footer">{{ $coupons->links('pagination::bootstrap-5') }}</div>
  @endif
</div>
@endsection