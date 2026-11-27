@extends('errors.layout')
 
@section('title', 'صفحه پیدا نشد')
@section('code', '404')
@section('heading', 'صفحه‌ای که دنبالش بودید پیدا نشد')
@section('message', 'ممکن است آدرس را اشتباه نوشته باشید یا این صفحه جابه‌جا یا حذف شده باشد. می‌توانید آثار را جستجو کنید یا به صفحه‌ی اصلی برگردید.')
 
@section('extra')
    {{-- فرم جستجو (GET): همان q که جستجوی کشوی موبایل هم به فروشگاه می‌فرستد؛ نه نشست لازم دارد نه توکن --}}
    <form action="{{ url('/shop') }}" method="GET" class="er-search" role="search">
        <input type="text" name="q" placeholder="جستجوی اثر..." aria-label="جستجوی اثر">
        <button type="submit">جستجو</button>
    </form>
@endsection
 