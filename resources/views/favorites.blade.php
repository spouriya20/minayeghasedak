@extends('layouts.app')
 
@section('title', 'مینای قاصدک | علاقه‌مندی‌ها')
 
@section('styles')
  {{-- استایل کارت محصول و سرصفحه از همان فایل فروشگاه می‌آید تا ظاهر کارت‌ها دقیقاً یکی باشد --}}
  <link rel="stylesheet" href="{{ asset('assets/Css/shop-v2.css') }}" />
  <link rel="stylesheet" href="{{ asset('assets/Css/favorites-v2.css') }}" />
@endsection
 
@section('content')
    <main class="fav">
 
        <!-- سرصفحه (همان الگوی صفحه‌ی فروشگاه) -->
        <section class="shop-hero">
            <div class="shop-hero-inner">
                <div class="shop-heading">
                    <p class="shop-heading-eyebrow">آثار مورد علاقه‌ی شما</p>
                    <h1 class="shop-heading-title">علاقه‌مندی‌های <span>من</span></h1>
                    <p class="shop-heading-subtitle" id="fav-subtitle" @if ($products->isEmpty()) hidden @endif>
                        <span id="fav-count">{{ $products->count() }}</span> اثر در فهرست شما
                    </p>
                </div>
 
                <nav class="shop-breadcrumb-v2" aria-label="مسیر صفحه">
                    <a href="{{ route('home') }}">خانه</a> / علاقه‌مندی‌ها
                </nav>
            </div>
        </section>
 
        <div class="fav-wrap">
 
            {{-- مهمان: فهرستش به همین مرورگر وصل است؛ با ورود، به حسابش منتقل می‌شود --}}
            @guest('web')
                @if ($products->isNotEmpty())
                    <div class="fav-note" id="fav-guest-note">
                        <span class="fav-note-mark">◆</span>
                        <p>
                            این فهرست فقط روی همین مرورگر ذخیره شده است.
                            <a href="{{ route('login') }}">وارد حساب کاربری شوید</a>
                            تا روی همه‌ی دستگاه‌ها همراهتان باشد.
                        </p>
                    </div>
                @endif
            @endguest
 
            @include('partials.favorites-grid')
 
        </div>
    </main>
@endsection
 