@extends('layouts.panel')
 
@section('title', 'مینای قاصدک | سفارش‌ها')
 
@section('panel-content')

  <style>
    .po-list { display: grid; gap: 18px; }
    .po-card { background: #fff; border: 1px solid #e6e3eb; border-radius: 20px; padding: 20px; }
    .po-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 14px; }
    .po-num { margin: 0 0 2px; font-weight: 800; font-size: 16px; color: #241C58; }
    .po-date { margin: 0; font-size: 13px; color: #6d6a85; }
    .po-total { text-align: left; }
    .po-total span { display: block; font-size: 12px; color: #6d6a85; }
    .po-total strong { font-size: 16px; color: #076C83; }
    .po-items { list-style: none; margin: 0 0 14px; padding: 12px 14px; background: #f6f4fb; border-radius: 12px; display: grid; gap: 6px; font-size: 13.5px; }
    .po-items li { display: flex; justify-content: space-between; gap: 12px; }
    .po-items b { white-space: nowrap; color: #241C58; }
    .po-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 14px; }
    .po-btn { display: inline-flex; align-items: center; gap: 6px; padding: 9px 20px; border-radius: 999px; border: 1.5px solid #241C58; background: #241C58; color: #fff; text-decoration: none; font-weight: 700; font-size: 13.5px; }
    .po-btn:hover { background: #087D99; border-color: #087D99; }
    .po-btn-outline { background: transparent; color: #241C58; }
    .po-btn-outline:hover { color: #fff; }
    .po-closed { margin-top: 24px; }
    .po-closed > summary { cursor: pointer; font-weight: 700; color: #6d6a85; padding: 10px 0; }
    .po-closed .po-list { margin-top: 12px; }
  </style>
 
  <header class="pn-head">
    <h1 class="pn-title">سفارش‌ها</h1>
    <p class="pn-sub">سفارش‌های شما و اینکه هر کدام دقیقاً در چه مرحله‌ای است.</p>
  </header>
 
  @if ($orders->isEmpty())
 
    <section class="pn-card pn-empty">
      <div class="pn-empty-art"><i class="ri-shopping-bag-3-line"></i></div>
      <h2 class="pn-empty-title">هنوز سفارشی ثبت نکرده‌اید</h2>
      <p class="pn-empty-text">
        بعد از اولین خرید، سفارش‌هایتان با وضعیت هر کدام اینجا نشان داده می‌شود.
      </p>
      <a href="{{ route('shop') }}" class="pn-btn">مشاهده‌ی فروشگاه</a>
    </section>
 
  @else

    @if ($active->isNotEmpty())
      <div class="po-list">
        @foreach ($active as $order)
          @include('partials.panel-order-card', ['order' => $order])
        @endforeach
      </div>
    @else
      <section class="pn-card pn-empty">
        <div class="pn-empty-art"><i class="ri-shopping-bag-3-line"></i></div>
        <h2 class="pn-empty-title">سفارش فعالی ندارید</h2>
        <p class="pn-empty-text">سفارش‌های لغوشده یا پرداخت‌نشده‌ی شما در پایین همین صفحه آمده است.</p>
        <a href="{{ route('shop') }}" class="pn-btn">مشاهده‌ی فروشگاه</a>
      </section>
    @endif

    @if ($closed->isNotEmpty())
      <details class="po-closed">
        <summary>سفارش‌های لغوشده یا پرداخت‌نشده ({{ $closed->count() }})</summary>
        <div class="po-list">
          @foreach ($closed as $order)
            @include('partials.panel-order-card', ['order' => $order])
          @endforeach
        </div>
      </details>
    @endif
 
  @endif
 
@endsection
