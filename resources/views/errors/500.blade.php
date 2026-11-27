@extends('errors.layout')
 
@section('title', 'مشکلی پیش آمد')
@section('code', '500')
@section('heading', 'مشکلی در سایت پیش آمد')
@section('message', 'خطایی از سمت ما رخ داد و تقصیر شما نیست. چند لحظه‌ی دیگر دوباره تلاش کنید.')
 
@section('secondary')
    <button type="button" class="er-btn er-btn-ghost" onclick="location.reload()">تلاش دوباره</button>
@endsection
 