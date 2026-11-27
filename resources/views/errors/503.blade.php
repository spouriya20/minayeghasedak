@extends('errors.layout')
 
@php
    // $exception فقط وقتی هست که خطا از handler لاراول آمده؛ در حالت «نمایش از پیش ساخته‌شده»ی
    // php artisan down --render نیست، پس اول وجودش بررسی می‌شود
    $retryAfter = isset($exception) && method_exists($exception, 'getHeaders')
        ? (int) ($exception->getHeaders()['Retry-After'] ?? 0)
        : 0;
@endphp
 
@section('title', 'سایت در حال به‌روزرسانی است')
@section('code', '503')
@section('heading', 'سایت موقتاً در دسترس نیست')
@section('message', 'در حال به‌روزرسانی یا رفع یک مشکل هستیم. چند دقیقه‌ی دیگر دوباره سر بزنید.')
 
@if ($retryAfter > 0)
    @section('extra')
        <p class="er-note">
            حدود {{ $retryAfter >= 60 ? (int) ceil($retryAfter / 60) . ' دقیقه' : $retryAfter . ' ثانیه' }} دیگر دوباره تلاش کنید.
        </p>
    @endsection
@endif
 
{{-- وقتی کل سایت بسته است، لینک فروشگاه و بقیه هم ۵۰۳ می‌دهند؛ نشان‌شان نمی‌دهیم --}}
@section('hide-links', '1')
 
@section('secondary')
    <button type="button" class="er-btn er-btn-ghost" onclick="location.reload()">تلاش دوباره</button>
@endsection
 