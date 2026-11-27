@extends('errors.layout')
 
@section('title', 'دسترسی مجاز نیست')
@section('code', '403')
@section('heading', 'دسترسی به این صفحه مجاز نیست')
@section('message', 'شما اجازه‌ی دیدن این صفحه را ندارید. اگر فکر می‌کنید اشتباهی رخ داده، از راه «تماس با ما» به ما خبر بدهید.')
 
@section('secondary')
    <a href="{{ url('/login') }}" class="er-btn er-btn-ghost">ورود به حساب</a>
@endsection
 