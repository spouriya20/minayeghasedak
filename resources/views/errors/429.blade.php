@extends('errors.layout')
 
@php
    // چند ثانیه‌ی دیگر می‌شود دوباره تلاش کرد (هدر Retry-After که محدودکننده‌ی تعداد درخواست می‌فرستد)
    $retryAfter = isset($exception) && method_exists($exception, 'getHeaders')
        ? (int) ($exception->getHeaders()['Retry-After'] ?? 0)
        : 0;
@endphp
 
@section('title', 'درخواست‌های زیاد')
@section('code', '429')
@section('heading', 'درخواست‌های شما زیاد بود')
@section('message', 'برای امنیت و جلوگیری از سوءاستفاده، تعداد درخواست‌ها محدود است. کمی صبر کنید و دوباره تلاش کنید.')
 
@if ($retryAfter > 0)
    @section('extra')
        <p class="er-note">
            حدود {{ $retryAfter >= 60 ? (int) ceil($retryAfter / 60) . ' دقیقه' : $retryAfter . ' ثانیه' }} دیگر دوباره تلاش کنید.
        </p>
    @endsection
@endif
 