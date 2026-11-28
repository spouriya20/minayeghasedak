@extends('admin.layouts.layoutMaster')
 
@section('title', 'جزئیات مشتری - پنل مدیریت')
 
@section('content')
@php
    $statusLabels = [
        'pending'    => ['title' => 'در انتظار', 'class' => 'bg-label-secondary'],
        'processing' => ['title' => 'در حال پردازش', 'class' => 'bg-label-warning'],
        'shipped'    => ['title' => 'ارسال‌شده', 'class' => 'bg-label-primary'],
        'delivered'  => ['title' => 'تحویل‌داده‌شده', 'class' => 'bg-label-success'],
        'cancelled'  => ['title' => 'لغوشده', 'class' => 'bg-label-danger'],
    ];
 
    // مشتری‌ای که با کد پیامکی ثبت‌نام خودکار شده هنوز نام ندارد؛ به‌جایش «بدون نام» و آیکن نشان داده می‌شود
    $hasName     = filled($customer->name);
    $displayName = $hasName ? $customer->name : 'مشتری بدون نام';
@endphp
 
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه / جزئیات مشتری /</span> نمای کلی
</h4>
 
<div class="row">
  <!-- سایدبار مشتری -->
  <div class="col-xl-4 col-lg-5 col-md-5 order-1 order-md-0">
    <div class="card mb-4">
      <div class="card-body">
        <div class="d-flex align-items-center flex-column">
          <div class="avatar avatar-xl bg-label-secondary rounded-circle d-flex align-items-center justify-content-center mb-3 mt-4" style="width:90px;height:90px;">
            @if ($hasName)
              <span class="fs-2">{{ mb_substr($customer->name, 0, 1) }}</span>
            @else
              <i class="mdi mdi-account-outline mdi-36px"></i>
            @endif
          </div>
          <div class="text-center mb-4">
            <h5 class="mb-1">{{ $displayName }}</h5>
            <span>شناسه مشتری #{{ $customer->id }}</span>
          </div>
        </div>
 
        <div class="d-flex justify-content-around flex-wrap mb-4">
          <div class="d-flex align-items-center gap-2">
            <div class="avatar me-1">
              <div class="avatar-initial rounded bg-label-primary"><i class='mdi mdi-cart-plus mdi-20px'></i></div>
            </div>
            <div>
              <h5 class="mb-0">{{ $paidOrdersCount }}</h5>
              <span>سفارش پرداخت‌شده</span>
            </div>
          </div>
          <div class="d-flex align-items-center gap-2">
            <div class="avatar me-1">
              <div class="avatar-initial rounded bg-label-primary"><i class='mdi mdi-currency-usd mdi-20px'></i></div>
            </div>
            <div>
              <h5 class="mb-0">{{ number_format($totalSpent) }}</h5>
              <span>تومان خرید</span>
            </div>
          </div>
        </div>
 
        <div class="info-container">
          <h5 class="border-bottom text-uppercase pb-3">اطلاعات</h5>
          <ul class="list-unstyled mb-0">
            <li class="mb-2">
              <span class="h6 me-1">موبایل:</span>
              <span>{{ $customer->phone }}</span>
            </li>
            @if($customer->email)
            <li class="mb-2">
              <span class="h6 me-1">ایمیل:</span>
              <span>{{ $customer->email }}</span>
            </li>
            @endif
            @if($customer->province || $customer->city)
            <li class="mb-2">
              <span class="h6 me-1">شهر / استان:</span>
              <span>{{ $customer->city }}{{ $customer->city && $customer->province ? '، ' : '' }}{{ $customer->province }}</span>
            </li>
            @endif
            @if($customer->address)
            <li class="mb-2">
              <span class="h6 me-1">آدرس:</span>
              <span>{{ $customer->address }}</span>
            </li>
            @endif
            @if($customer->postal_code)
            <li class="mb-2">
              <span class="h6 me-1">کد پستی:</span>
              <span>{{ $customer->postal_code }}</span>
            </li>
            @endif
            <li>
              <span class="h6 me-1">تاریخ عضویت:</span>
              <span>{{ \App\Support\Jalali::format($customer->created_at, false) }}</span>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>
  <!--/ سایدبار مشتری -->
 
  <!-- محتوای اصلی -->
  <div class="col-xl-8 col-lg-7 col-md-7 order-0 order-md-1">
    <!-- تب‌ها -->
    <ul class="nav nav-pills flex-column flex-md-row mb-3">
      <li class="nav-item"><a class="nav-link active" href="javascript:void(0);"><i class="mdi mdi-account-outline mdi-20px me-1"></i>نمای کلی</a></li>
      <li class="nav-item"><a class="nav-link" href="{{ route('admin.ecommerce.customer.details.billing') }}"><i class="mdi mdi-bookmark-outline mdi-20px me-1"></i>آدرس و صورتحساب</a></li>
      <li class="nav-item"><a class="nav-link" href="{{ route('admin.ecommerce.customer.details.notifications') }}"><i class="mdi mdi-bell-outline mdi-20px me-1"></i>اعلان‌ها</a></li>
    </ul>
    <!--/ تب‌ها -->
 
    <!-- کارت‌های خلاصه -->
    <div class="row text-nowrap">
      <div class="col-md-6 mb-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="avatar mb-3">
              <div class="avatar-initial rounded bg-label-primary"><i class='mdi mdi-cart-outline mdi-24px'></i></div>
            </div>
            <h4 class="card-title mb-3">سفارش‌های پرداخت‌شده</h4>
            <h4 class="text-primary mb-0">{{ $paidOrdersCount }}</h4>
          </div>
        </div>
      </div>
      <div class="col-md-6 mb-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="avatar mb-3">
              <div class="avatar-initial rounded bg-label-warning"><i class='mdi mdi-star-outline mdi-24px'></i></div>
            </div>
            <h4 class="card-title mb-3">نظرات ثبت‌شده</h4>
            <h4 class="text-warning mb-0">{{ $reviewsCount }}</h4>
          </div>
        </div>
      </div>
    </div>
    <!--/ کارت‌های خلاصه -->
 
    <!-- جدول سفارش‌ها -->
    <div class="card mb-4">
      <div class="card-header">
        <h5 class="card-title mb-0">سفارش‌های ثبت‌شده</h5>
      </div>
      <div class="table-responsive">
        <table class="table">
          <thead class="table-light">
            <tr>
              <th>سفارش</th>
              <th>تاریخ</th>
              <th>وضعیت</th>
              <th>مبلغ</th>
            </tr>
          </thead>
          <tbody>
            @forelse($customer->orders as $order)
              @php $s = $statusLabels[$order->status] ?? ['title' => $order->status, 'class' => 'bg-label-secondary']; @endphp
              <tr>
                <td><a href="{{ route('admin.ecommerce.order.details', $order->id) }}">#{{ $order->id }}</a></td>
                <td>{{ \App\Support\Jalali::format($order->created_at, false) }}</td>
                <td><span class="badge rounded-pill {{ $s['class'] }}">{{ $s['title'] }}</span></td>
                <td>{{ number_format($order->total_price) }} تومان</td>
              </tr>
            @empty
              <tr>
                <td colspan="4" class="text-center text-muted">این مشتری هنوز سفارشی ثبت نکرده</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
    <!-- /جدول سفارش‌ها -->
  </div>
  <!--/ محتوای اصلی -->
</div>
@endsection
 