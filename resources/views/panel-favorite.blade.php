@extends('layouts.panel')
 
@section('title', 'مینای قاصدک | علاقه‌مندی‌ها')
 
@section('panel-styles')
  {{-- کارت محصول و حالت خالی از همان استایل فروشگاه و علاقه‌مندی‌ها می‌آید تا ظاهرشان دقیقاً یکی باشد --}}
  <link rel="stylesheet" href="{{ asset('assets/Css/shop-v2.css') }}" />
  <link rel="stylesheet" href="{{ asset('assets/Css/favorites-v2.css') }}" />
@endsection
 
@section('panel-content')
 
  <header class="pn-head">
    <h1 class="pn-title">علاقه‌مندی‌ها</h1>
    <p class="pn-sub" id="fav-subtitle" @if ($products->isEmpty()) hidden @endif>
      <span id="fav-count">{{ $products->count() }}</span> اثر در فهرست شما
    </p>
  </header>
 
  @include('partials.favorites-grid')
 
@endsection
 