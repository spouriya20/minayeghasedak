@extends('layouts.app')

@section('title', 'مارک پرفیوم |  فراموشی رمز عبور')

@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/register.css') }}" />
@endsection

@section('content')
    <!-- Body Part -->
    <main>
        <section>
            <!-- Whole Layout -->
            <div class="register-layout">
                <div class="register-container">
                    <!-- Inputs & Logo  -->
                    <div class="register-right">
                        <form action="">
                            <!-- Logo -->
                            <a href="{{ route('home') }}">
                                <img src="{{ asset('assets/assets/photo/logo.png') }}" alt="لوگو" />
                            </a>

                            <!-- Account -->
                            <p class="register-login">
                                برای تغییر رمز عبور شماره موبایل خود را وارد کنید.
                            </p>

                            <!-- Inputs -->
                            <div class="input-group">
                                <input type="text" id="phoneNumber" placeholder=" " autocomplete="off" />
                                <label class="psize" for="phoneNumber">شماره موبایل </label>
                                <i class="ri-phone-fill"></i>
                            </div>

                            <!-- Submit -->
                            <button class="psize" type="submit"> تایید</button>

                        </form>
                    </div>

                    <!-- Leftside Image -->
                    <div style="background-image: url('{{ asset('assets/assets/photo/register.jpg') }}');" class="register-left"></div>
                </div>
            </div>
        </section>
    </main>
@endsection