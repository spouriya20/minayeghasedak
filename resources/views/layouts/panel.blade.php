@extends('layouts.app')
 
@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/panel-v2.css') }}" />
  {{-- استایل اختصاصی بعضی صفحه‌ها (مثل علاقه‌مندی‌ها که کارت محصول فروشگاه را دارد) --}}
  @yield('panel-styles')
@endsection
 
@section('content')
  @php
      $panelUser   = auth('web')->user();
      $panelName   = $panelUser && filled($panelUser->name) ? $panelUser->name : null;
      // عکس فقط وقتی نشان داده می‌شود که فایلش واقعاً روی دیسک باشد؛ وگرنه حرف اول نام (یا آیکن)
      $panelAvatar = $panelUser && filled($panelUser->avatar) && is_file(public_path($panelUser->avatar))
          ? asset($panelUser->avatar)
          : null;
      $panelInitial = $panelName ? mb_substr($panelName, 0, 1) : null;
 
      // [نام مسیر، آیکن، برچسب، الگوی مسیرهایی که این آیتم را «فعال» می‌کنند]
      $panelNav = [
          ['dashboard',       'ri-dashboard-line',        'داشبورد',          ['dashboard']],
          ['panel-order',     'ri-shopping-bag-3-line',   'سفارش‌ها',         ['panel-order', 'panel-tracking']],
          ['panel-favorite',  'ri-heart-3-line',          'علاقه‌مندی‌ها',    ['panel-favorite']],
          ['panel-comment',   'ri-chat-1-line',           'دیدگاه‌ها',        ['panel-comment']],
          ['panel-address',   'ri-map-pin-line',          'آدرس‌ها',          ['panel-address']],
          ['panel-return',    'ri-arrow-go-back-line',    'انصراف و مرجوعی',  ['panel-return', 'panel-return.*']],
          ['panel-user-info', 'ri-user-3-line',           'اطلاعات حساب',     ['panel-user-info', 'panel-user-info.*']],
      ];
  @endphp
 
  <main class="pn">
    <div class="pn-wrap">
      <div class="pn-layout">
 
        <!-- منوی کناری (یک بار، برای همه‌ی صفحه‌های پنل) -->
        <aside class="pn-side">
          <div class="pn-user">
            <span class="pn-avatar">
              @if ($panelAvatar)
                <img src="{{ $panelAvatar }}" alt="عکس پروفایل">
              @elseif ($panelInitial)
                {{ $panelInitial }}
              @else
                <i class="ri-user-3-line"></i>
              @endif
            </span>
            <div class="pn-user-text">
              <p class="pn-user-name">{{ $panelName ?? 'کاربر مینای قاصدک' }}</p>
              <p class="pn-user-phone" dir="ltr">{{ $panelUser->phone }}</p>
            </div>
          </div>
 
          <nav class="pn-nav" aria-label="منوی حساب کاربری">
            @foreach ($panelNav as [$routeName, $icon, $label, $patterns])
              @php $isActive = request()->routeIs(...$patterns); @endphp
              <a href="{{ route($routeName) }}" class="pn-nav-link {{ $isActive ? 'is-active' : '' }}" @if ($isActive) aria-current="page" @endif>
                <i class="{{ $icon }}"></i>
                <span>{{ $label }}</span>
              </a>
            @endforeach
 
            {{-- خروج واقعی: درخواست POST با توکن امنیتی (لینک ساده‌ی قبلی فقط به صفحه‌ی اصلی می‌رفت و خارج نمی‌کرد) --}}
            <form method="POST" action="{{ route('logout') }}" class="pn-logout-form">
              @csrf
              <button type="submit" class="pn-nav-link pn-nav-logout">
                <i class="ri-logout-box-r-line"></i>
                <span>خروج از حساب</span>
              </button>
            </form>
          </nav>
        </aside>
 
        <!-- محتوای هر صفحه -->
        <section class="pn-main">
          @yield('panel-content')
        </section>
 
      </div>
    </div>
  </main>
@endsection
 