@extends('layouts.app')

@section('title', 'مارک پرفیوم | جزئیات محصول')

@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/fail payment.css') }}" />

@endsection

@section('content')
    <!-- Body Part -->
    <main>

        <!-- Fail Payment Layout -->
        <section>

            <div class="container">
                <div class="fail-payment-layout">

                    <!-- Icon Payment Status -->
                    <i class="ri-close-large-line"></i>

                    <!-- Payment Title -->
                    <div class="payment-title">
                        <p class="tsize"> متاسفانه پرداخت انجام نشد ! </p>
                        <p class="psize">Transaction Failed Or Cancelled</p>
                    </div>

                    <!-- Failed Reason -->
                    <div class="fail-reason">
                        <p class="psize">علت احتمالی خطا :</p>
                        <p>موجودی کافی نیست یا تراکنش توسط مبدا بانک متوقف شده است . مبلغی از حساب شما کسر نشده اشت.</p>
                    </div>

                    <!-- Payment Details -->
                    <div class="detail-layout">

                        <!-- Itme 1 -->
                        <div class="detail-item">
                            <p> کد پیگیری تراکنش</p>
                            <p class="psize">MIT-1324212</p>
                        </div>

                        <!-- Item 2 -->
                        <div class="detail-item">
                            <p> زمان وقوع خطا</p>
                            <p class="psize">15 فروردین - 20:15</p>
                        </div>
                    </div>

                    <!-- Warning Layout -->
                    <div class="warning-layout">
                        <i class="ri-file-warning-fill"></i>
                        <p>اگر مبلغی از حساب شما کسر شده حداکثر تا 72 ساعت آینده بر می‌گردد.</p>
                    </div>

                    <!-- Payment Btns -->
                    <div class="payment-btns">
                        <a href="#" class="a-unset">
                            <button class="psize">تلاش مجدد </button>
                        </a>
                        <a href="{{ route('shop') }}" class="a-unset">
                            <button class="psize"> بازگشت به فروشگاه </button>
                        </a>
                    </div>


                </div>
            </div>

        </section>

    </main>
@endsection