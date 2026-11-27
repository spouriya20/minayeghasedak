@extends('layouts.app')

@section('title', 'مارک پرفیوم | جزئیات محصول')

@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/payment.css') }}" />
@endsection

@section('content')
    <!-- Body Part -->
    <main>

        <!-- Payment Status Layout -->
        <section>

            <div class="container">

                <div class="payment-status">

                    <!-- Cart -->
                    <a class="a-unset" href="{{ route('cart') }}">
                        <button>
                            <i class="ri-shopping-cart-2-line"></i>
                            سبد خرید
                        </button>
                    </a>

                    <!-- Border -->
                    <div class="border"></div>

                    <!-- Transport -->
                    <a class="a-unset" href="{{ route('send-status') }}">
                        <button>
                            <i class="ri-truck-line"></i>
                            نحوه ارسال
                        </button>
                    </a>

                    <!-- Border -->
                    <div class="border"></div>

                    <!-- Pay -->
                    <a class="a-unset" href="{{ route('payment') }}">
                        <button class=" active">
                            <i class="ri-bank-card-2-line"></i>
                            پرداخت
                        </button>
                    </a>

                </div>

            </div>

        </section>

        <!-- Cart Layout -->
        <section>

            <div class="container">

                <div class="cart-layout">

                    <!-- Right Part -->
                    <div class="right-part">

                        <!-- Pay Method Layout -->
                        <div class="pay-method-layout">

                            <!-- Title -->
                            <p class="psize">انتخاب روش پرداخت</p>

                            <!-- Card -->
                            <div class="card">

                                <div>
                                    <input checked type="radio" name="pay-method" id="bank-card">
                                    <label for="bank-card" class="psize">
                                        <i class="ri-bank-card-line"></i>
                                        کارت بانکی
                                    </label>
                                </div>

                                <p>
                                    20,000,000 تومان
                                </p>
                            </div>

                            <!-- Card -->
                            <div class="card">

                                <div>
                                    <input type="radio" name="pay-method" id="wallet">
                                    <label for="wallet" class="psize">
                                        <i class="ri-wallet-2-line"></i>
                                        کیف پول
                                    </label>
                                </div>

                                <p>
                                    20,000,000 تومان
                                </p>
                            </div>

                        </div>

                        <!-- Discount Code Layout -->
                        <div class="discount-code-layout">
                            <p>کد تخفیف</p>
                            <div>
                                <input placeholder="اگر کد تخفیف دارید وارد کنید." type="text" name="" id="">
                                <button class="psize"> ثبت</button>
                            </div>
                        </div>

                        <!-- Discount Code Layout -->
                        <div class="discount-code-layout">
                            <p>کد هدیه</p>
                            <div>
                                <input placeholder="اگر کد هدیه دارید وارد کنید." type="text" name="" id="">
                                <button class="psize"> ثبت</button>
                            </div>
                        </div>

                        <!-- Order Detail Layout -->
                        <div class="order-detail-layout">
                            <p>خلاصه سفارش </p>
                            <div>
                                <div>
                                    <i class="ri-rocket-line"></i>
                                    شنبه 15 فروردین - بازه 10 - 11
                                </div>
                                <p>ارسال ویژه - 39,000 تومان</p>
                            </div>
                        </div>

                    </div>

                    <!-- Left Part -->
                    <div class="left-part">

                        <div class="price-part">
                            <p>قیمت کالاها (3)</p>
                            <p>16,400,000 تومان</p>
                        </div>

                        <div class="price-part">
                            <p>جمع سبد خرید</p>
                            <p>13,730,000 تومان</p>
                        </div>

                        <div class="price-part">
                            <p>سود شما از خرید</p>
                            <p>2,670,000 تومان</p>
                        </div>

                        <button>ثبت سفارش</button>

                        <hr>

                        <p class="score">150 امتیاز پرفیوم کلاب</p>

                    </div>
                </div>

            </div>

        </section>

    </main>

@endsection