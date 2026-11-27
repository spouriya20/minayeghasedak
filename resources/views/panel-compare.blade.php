@extends('layouts.panel')

@section('title', 'مارک پرفیوم | مقایسه محصولات ')

@section('panel-styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/panel compare.css') }}" />
@endsection

@section('panel-content')

                    <!-- Left Part -->
                    <div class="left-part">

                        <!-- Panel Compare Layout -->
                        <div class="panel-compare-layout">

                            <div class="top">
                                <p class="psize">مقایسه محصولات</p>
                                <button>حذف لیست مقایسه</button>
                            </div>

                            <div class="bottom">
                                <!-- Item 1 -->
                                <a class="a-unset product-item" href="{{ route('shop') }}">
                                    <img src="{{ asset('assets/assets/photo/product (4).jpg') }}" alt="محصول">
                                    <hr>
                                    <p class="product-title">عطر مردانه Imperial Oud با رایحه شرقی ۹۰ میلی‌لیتر</p>
                                    <hr>
                                    <p class="latin-title">Imperial Oud Eau De Parfum 90ml</p>
                                    <hr>
                                    <div class="btn-price">
                                        <p>6,200,000 تومان</p>
                                        <p>5,700,000 تومان</p>
                                    </div>
                                </a>

                                <!-- Item 2 -->
                                <a class="a-unset product-item" href="{{ route('shop') }}">
                                    <img src="{{ asset('assets/assets/photo/product (5).jpg') }}" alt="محصول">
                                    <hr>
                                    <p class="product-title">ادوپرفیوم Sweet Harmony با رایحه شیرین میوه‌ای ۷۵
                                        میلی‌لیتر</p>
                                    <hr>
                                    <p class="latin-title">Sweet Harmony Eau De Parfum 75ml</p>
                                    <hr>
                                    <div class="btn-price">
                                        <p>2,950,000 تومان</p>
                                        <p>2,480,000 تومان</p>
                                    </div>
                                </a>

                                <!-- Item 3 -->
                                <a class="a-unset product-item" href="{{ route('shop') }}">
                                    <img src="{{ asset('assets/assets/photo/product (6).jpg') }}" alt="محصول">
                                    <hr>
                                    <p class="product-title">عطر مردانه Midnight Rush با پراکندگی قوی ۱۰۰ میلی‌لیتر
                                    </p>
                                    <hr>
                                    <p class="latin-title">Midnight Rush Eau De Parfum 100ml</p>
                                    <hr>
                                    <div class="btn-price">
                                        <p>4,600,000 تومان</p>
                                        <p>4,050,000 تومان</p>
                                    </div>
                                </a>
                            </div>

                        </div>

                    </div>
@endsection