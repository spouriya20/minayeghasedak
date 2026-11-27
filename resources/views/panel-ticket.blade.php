@extends('layouts.panel')

@section('title', 'مارک پرفیوم |  سفارش ها ')

@section('panel-styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/panel ticket.css') }}" />
@endsection

@section('panel-content')
                    <!-- Left Part -->
                    <div class="left-part">

                        <!-- Panel Ticket Layout -->
                        <div class="panel-ticket-layout">

                            <p class="psize title">پیغام‌ها و اطلاعیه‌ها</p>
                            <div class="inner-layout">

                                <!-- Item 1 -->
                                <div class="ticket-item">
                                    <div class="top">
                                        <p>فرصت طلایی</p>
                                        <p class="date">18 فروردین 1405</p>
                                    </div>
                                    <hr>
                                    <div class="bottom">
                                        <p>بیش از 30% تخفیف برای خرید های بالای یک میلیون تومان</p>
                                        <button>مشاهده</button>
                                    </div>
                                </div>

                                <!-- Item 2 -->
                                <div class="ticket-item">
                                    <div class="top">
                                        <p>باشگاه مشتریان </p>
                                        <p class="date">23 فروردین 1405</p>
                                    </div>
                                    <hr>
                                    <div class="bottom">
                                        <p>با عضویت در باشگاه مشتریان کد تخفیف 20% هدیه بگیرید.</p>
                                        <button>مشاهده</button>
                                    </div>
                                </div>

                            </div>

                        </div>

                    </div>
@endsection