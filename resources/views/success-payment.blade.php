@extends('layouts.app')

@section('title', 'مارک پرفیوم | پرداخت موفق')

@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/success payment.css') }}" />
@endsection

@section('content')
    <!-- Body Part -->
    <main>

        <!-- Success Payment Layout -->
        <section>

            <div class="container">
                <div class="success-payment-layout">

                    <!-- Icon Payment Status -->
                    <i class="ri-check-line"></i>

                    <!-- Payment Title -->
                    <div class="payment-title">
                        <p class="tsize">پرداخت با موفقیت انجام شد ! </p>
                        <p class="psize">Order Confirmed Successfully</p>
                    </div>

                    <!-- Payment Details -->
                    <div class="detail-layout">

                        <!-- Itme 1 -->
                        <div class="detail-item">
                            <p>شماره پیگیری</p>
                            <p class="psize">MIT-1324212</p>
                        </div>

                        <!-- Item 2 -->
                        <div class="detail-item">
                            <p>تاریخ ثبت</p>
                            <p class="psize">15 فروردین 1405</p>
                        </div>

                        <!-- Item 3 -->
                        <div class="detail-item">
                            <p>مبلغ پرداختی</p>
                            <p class="psize">20,000,000 تومان</p>
                        </div>
                    </div>

                    <!-- Send Product -->
                    <div class="send-layout">

                        <!-- Right-part -->
                        <div class="right-part">
                            <i class="ri-box-3-line"></i>
                            <div>
                                <p>آماده سازی برای ارسال</p>
                                <p>بسته بندی شما طبق زمان‌بندی تحیل داده می‌شود</p>
                            </div>
                        </div>

                        <!-- Left Part -->
                        <p class="left-part">
                            مشاهده جزئیات سفارش
                        </p>

                    </div>

                    <!-- Payment Btns -->
                    <div class="payment-btns">
                        <a href="#" class="a-unset">
                            <button class="psize">پیگیری سفارش</button>
                        </a>
                        <a href="{{ route('shop') }}" class="a-unset">
                            <button class="psize">بازگشت به فروشگاه</button>
                        </a>
                    </div>


                </div>
            </div>

        </section>

    </main>
@endsection