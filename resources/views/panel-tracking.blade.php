@extends('layouts.panel')

@section('title', 'مارک پرفیوم |   پیگیری ')

@section('panel-styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/panel tracking.css') }}" />
@endsection

@section('panel-content')
                    <!-- Left Part -->
                    <div class="left-part ">

                        <!-- Order Tracking -->
                        <div class="order-tracking-layout">

                            <!-- Title -->
                            <p class="psize title">
                                پیگیری سفارش
                            </p>

                            <!-- Text -->
                            <p class="text">
                                کاربران گرامی لطفا اطلاعات مربوطه را تکمیل نمایید تا روند پیگیری کالا برای شما ارسال
                                شود.
                            </p>

                            <!-- Tracking Form -->
                            <form class="tracking-form">

                                <div class="input-style">
                                    <label for="number">شماره سفارش</label>
                                    <input id="number" type="text">
                                </div>

                                <div class="input-style">
                                    <label for="phone">شماره موبایل</label>
                                    <input id="phone" type="text">
                                </div>

                                <button type="submit">
                                    پیگیری وضعیت
                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        </section>
@endsection