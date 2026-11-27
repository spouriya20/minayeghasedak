@extends('errors.layout')
 
@section('title', 'مدت اعتبار صفحه تمام شد')
@section('code', '419')
@section('heading', 'مدت اعتبار این صفحه تمام شد')
@section('message', 'برای امنیت شما، صفحه‌ای که مدتی باز مانده منقضی می‌شود. دوباره وارد شوید یا صفحه را از اول باز کنید و فرم را دوباره پر کنید؛ اطلاعات شما ثبت نشده است.')
 
@section('secondary')
    <a href="{{ url('/login') }}" class="er-btn er-btn-ghost">ورود به حساب</a>
@endsection
 