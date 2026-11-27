@extends('layouts.panel')
 
@section('title', 'مینای قاصدک | حساب کاربری')
 
@section('panel-content')
 
  <header class="pn-head">
    <h1 class="pn-title">
      @if ($hasName)
        سلام، {{ $customer->name }}
      @else
        به حساب کاربری‌تان خوش آمدید
      @endif
    </h1>
    <p class="pn-sub">از اینجا سفارش‌ها، آدرس و اطلاعات حسابتان را مدیریت می‌کنید.</p>
  </header>
 
  {{-- نام و آدرس عمداً موقع ورود پرسیده نمی‌شوند؛ این‌جا (و هنگام تکمیل خرید) گرفته می‌شوند --}}
  @if (! $hasName || ! $hasAddress)
    <section class="pn-card">
      <h2 class="pn-card-title">تکمیل حساب</h2>
      <p class="pn-card-sub">برای ثبت سفارش، این دو مورد لازم است.</p>
 
      <ul class="pn-todo">
        <li class="{{ $hasName ? 'is-done' : '' }}">
          <i class="{{ $hasName ? 'ri-checkbox-circle-fill' : 'ri-checkbox-blank-circle-line' }}"></i>
          نام و نام‌خانوادگی
          @unless ($hasName)
            <a href="{{ route('panel-user-info') }}">تکمیل</a>
          @endunless
        </li>
        <li class="{{ $hasAddress ? 'is-done' : '' }}">
          <i class="{{ $hasAddress ? 'ri-checkbox-circle-fill' : 'ri-checkbox-blank-circle-line' }}"></i>
          آدرس تحویل
          @unless ($hasAddress)
            <a href="{{ route('panel-address') }}">ثبت آدرس</a>
          @endunless
        </li>
      </ul>
    </section>
  @endif
 
  <div class="pn-stats">
    <a href="{{ route('panel-order') }}" class="pn-stat">
      <span class="pn-stat-icon"><i class="ri-shopping-bag-3-line"></i></span>
      <span>
        <span class="pn-stat-value">{{ $ordersCount }}</span>
        <span class="pn-stat-label">سفارش</span>
      </span>
    </a>
 
    <a href="{{ route('panel-favorite') }}" class="pn-stat">
      <span class="pn-stat-icon"><i class="ri-heart-3-line"></i></span>
      <span>
        <span class="pn-stat-value">{{ $favoritesCount }}</span>
        <span class="pn-stat-label">علاقه‌مندی</span>
      </span>
    </a>
 
    <a href="{{ route('panel-comment') }}" class="pn-stat">
      <span class="pn-stat-icon"><i class="ri-chat-1-line"></i></span>
      <span>
        <span class="pn-stat-value">{{ $reviewsCount }}</span>
        <span class="pn-stat-label">دیدگاه</span>
      </span>
    </a>
  </div>
 
@endsection
 