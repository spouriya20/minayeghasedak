@extends('layouts.app')

@section('title', 'مارک پرفیوم | فروشگاه')

@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/send status.css') }}" />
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
                        <button class=" active">
                            <i class="ri-truck-line"></i>
                            نحوه ارسال
                        </button>
                    </a>

                    <!-- Border -->
                    <div class="border"></div>

                    <!-- Pay -->
                    <a class="a-unset" href="{{ route('payment') }}">
                        <button>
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

                        <!-- Address -->
                        <div class="address-part">

                            <!-- Address Right Part -->
                            <div class="address-right">
                                <a class="a-unset" href="#">آدرس تحویل سفارش</a>
                                <div>
                                    <i class="ri-map-pin-2-line"></i>
                                    <p class="psize">تهران، خیابان ولی‌عصر، پلاک 45، واحد 12</p>
                                </div>
                                <p class="psize">یوسف بشیری</p>
                            </div>

                            <!-- Address Left Part -->
                            <a href="#" class="a-unset address-left">
                                <p>تغییر | ویرایش</p>
                                <i class="ri-arrow-left-double-line"></i>
                            </a>
                        </div>

                        <!-- Date Layout -->
                        <div class="date-layout">

                            <!-- Usual Send -->
                            <div class="usual-send-layout">

                                <!-- Title -->
                                <div class="title">

                                    <div>
                                        <i class="ri-truck-line"></i>
                                        <p>ارسال عادی</p>
                                    </div>

                                    <div>
                                        <i class="ri-time-line"></i>
                                        <p>انتخاب زمان ارسال </p>
                                    </div>

                                </div>

                                <!-- Choose Time -->
                                <div class="choose-time-layout">

                                    <!-- Date Layout -->
                                    <div class="date-layout">

                                        <!-- Item 1 -->
                                        <div>
                                            <p>سه شنبه</p>
                                            <p>25</p>
                                        </div>

                                        <!-- Item 2 -->
                                        <div class="active">
                                            <p>چهارشنبه </p>
                                            <p>26</p>
                                        </div>

                                        <!-- Item 3 -->
                                        <div>
                                            <p> پنج شنبه</p>
                                            <p>27</p>
                                        </div>

                                        <!-- Item 4 -->
                                        <div>
                                            <p> شنبه</p>
                                            <p>29</p>
                                        </div>

                                        <!-- Item 5 -->
                                        <div>
                                            <p>یک شنبه</p>
                                            <p>30</p>
                                        </div>

                                        <!-- Item 6 -->
                                        <div>
                                            <p>دو شنبه</p>
                                            <p>31</p>
                                        </div>
                                    </div>

                                    <!-- Time Layout -->
                                    <div class="time-layout">

                                        <!-- Item 1 -->
                                        <div>
                                            <input checked type="radio" name="send-time-usual" id="9to12">
                                            <label for="9to12"> ساعت 9 تا 12</label>
                                        </div>

                                        <!-- Item 2 -->
                                        <div>
                                            <input type="radio" name="send-time-usual" id="13to16">
                                            <label for="13to16"> ساعت 13 تا 16</label>
                                        </div>

                                        <!-- Item 3 -->
                                        <div>
                                            <input type="radio" name="send-time-usual" id="17to20">
                                            <label for="17to20"> ساعت 17 تا 20</label>
                                        </div>

                                    </div>
                                </div>

                            </div>

                            <!-- Special Send -->
                            <div class="special-send-layout">

                                <!-- Title -->
                                <div class="title">

                                    <div>
                                        <i class="ri-rocket-line"></i>
                                        <p>ارسال ویژه</p>
                                    </div>

                                    <div>
                                        <i class="ri-time-line"></i>
                                        <p>انتخاب زمان ارسال </p>
                                    </div>

                                </div>

                                <!-- Choose Time -->
                                <div class="choose-time-layout">

                                    <!-- Date Layout -->
                                    <div class="date-layout">

                                        <!-- Item 1 -->
                                        <div>
                                            <p>سه شنبه</p>
                                            <p>10</p>
                                        </div>

                                        <!-- Item 2 -->
                                        <div class="active">
                                            <p>چهارشنبه </p>
                                            <p>11</p>
                                        </div>

                                        <!-- Item 3 -->
                                        <div>
                                            <p> پنج شنبه</p>
                                            <p>12</p>
                                        </div>

                                        <!-- Item 4 -->
                                        <div>
                                            <p> شنبه</p>
                                            <p>14</p>
                                        </div>

                                        <!-- Item 5 -->
                                        <div>
                                            <p>یک شنبه</p>
                                            <p>15</p>
                                        </div>

                                        <!-- Item 6 -->
                                        <div>
                                            <p>دو شنبه</p>
                                            <p>16</p>
                                        </div>
                                    </div>

                                    <!-- Time Layout -->
                                    <div class="time-layout">

                                        <!-- Item 1 -->
                                        <div>
                                            <input type="radio" name="send-time" id="9to10">
                                            <label for="9to10"> ساعت 9 تا 10</label>
                                        </div>

                                        <!-- Item 2 -->
                                        <div>
                                            <input checked type="radio" name="send-time" id="10to11">
                                            <label for="10to11"> ساعت 10 تا 11</label>
                                        </div>

                                        <!-- Item 3 -->
                                        <div>
                                            <input type="radio" name="send-time" id="11to12">
                                            <label for="11to12"> ساعت 11 تا 12</label>
                                        </div>

                                    </div>
                                </div>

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