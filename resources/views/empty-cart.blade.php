@extends('layouts.app')

@section('title', 'مارک پرفیوم |  فراموشی رمز عبور')

@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/empty cart.css') }}" />
@endsection

@section('content')
    <!-- Body Part -->
    <main>

        <!-- Emty Cart Layout -->
        <section>

            <div class="container">

                <div class="emty-cart-layout">

                    <!-- Emty Cart Image -->
                    <img src="{{ asset('assets/assets/photo/empty-cart.svg') }}" alt="سبد خرید خالیست">

                    <div>
                        <!-- Title -->
                        <p class="psize">سبد خرید خالی می‌باشد !</p>
                        <p class="psize">
                            سبد خرید شما در حال حاضر خالی است. در صورت تمایل، می‌توانید برای مشاهده محصولات و افزودن
                            آن‌ها
                            به سبد خرید خود، روی دکمه زیر کلیک کنید.
                        </p>
                    </div>

                    <a class="a-unset" href="{{ route('shop') }}">
                        <button class="psize">فروشگاه</button>
                    </a>

                </div>

            </div>

        </section>

    </main>
@endsection