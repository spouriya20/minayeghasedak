@extends('layouts.panel')

@section('title', 'مارک پرفیوم | آدرس های من')

@section('panel-styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/panel comment.css') }}" />
@endsection

@section('panel-content')
        <!-- Dashboard Layout -->
        <section>

            <div class="container">

                <div class="dashboard-layout">

                    <!-- Right Part -->
                    <div class="right-part">

                        <!-- User Image -->
                        <img src="{{ asset('assets/assets/photo/user dashboard.jpg') }}" alt="تصویر کاربر">

                        <!-- User Name -->
                        <p class="psize user-name">یوسف بشیری</p>

                        <!-- Dashboard Item -->
                        <a href="{{ route('dashboard') }}" class="a-unset dashboard-item ">
                            <i class="ri-dashboard-2-line"></i>
                            <p>داشبورد</p>
                        </a>

                        <a href="{{ route('panel-order') }}" class="a-unset dashboard-item">
                            <i class="ri-list-ordered"></i>
                            <p>سفارش‌ها</p>
                        </a>

                        <a href="{{ route('panel-tracking') }}" class="a-unset dashboard-item">
                            <i class="ri-search-2-line"></i>
                            <p>پیگیری سفارش</p>
                        </a>

                        <a href="{{ route('panel-return') }}" class="a-unset dashboard-item ">
                            <i class="ri-delete-back-2-line"></i>
                            <p>مرجوع کردن</p>
                        </a>

                        <a href="{{ route('panel-favorite') }}" class="a-unset dashboard-item">
                            <i class="ri-heart-3-line"></i>
                            <p>علاقه مندی‌ها</p>
                        </a>

                        <a href="{{ route('panel-compare') }}" class="a-unset dashboard-item">
                            <i class="ri-line-chart-line"></i>
                            <p>مقایسه‌ها</p>
                        </a>

                        <a href="{{ route('panel-comment') }}" class="a-unset dashboard-item">
                            <i class="ri-chat-1-line"></i>
                            <p>دیدگاه‌ها</p>
                        </a>

                        <a href="{{ route('panel-address') }}" class="a-unset dashboard-item">
                            <i class="ri-map-2-line"></i>
                            <p>آدرس‌ها</p>
                        </a>

                        <a href="{{ route('panel-ticket') }}" class="a-unset dashboard-item">
                            <i class="ri-notification-2-line"></i>
                            <p>تیکت‌ها</p>
                        </a>

                        <a href="{{ route('panel-wallet') }}" class="a-unset dashboard-item">
                            <i class="ri-wallet-2-line"></i>
                            <p>کیف پول</p>
                        </a>

                        <a href="{{ route('panel-user-info') }}" class="a-unset dashboard-item">
                            <i class="ri-user-3-line"></i>
                            <p>اطلاعات حساب کاربری</p>
                        </a>

                        <a href="{{ route('home') }}" class="a-unset dashboard-item">
                            <i class="ri-door-open-line"></i>
                            <p>خروج از حساب</p>
                        </a>

                    </div>

                    <!-- Left Part -->
                    <div class="left-part">
                        <div class="empty-comment-panel">
                            <p class="title psize">دیدگاه های من</p>
                            <img src="{{ asset('assets/assets/photo/order-empty.svg') }}" alt="">
                            <p class="text">هنوز هیچ نظری ندارید.</p>
                        </div>
                    </div>

                </div>

            </div>

        </section>
@endsection