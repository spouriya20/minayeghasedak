@extends('layouts.panel')

@section('title', 'مارک پرفیوم |   کیف پول ')

@section('panel-styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/panel wallet.css') }}" />
@endsection

@section('panel-content')
                    <!-- Left Part -->
                    <div class="overflow-status">

                        <!-- User Info Layout -->
                        <div class="panel-wallet-layout">

                            <!-- Title -->
                            <p class="title psize">
                                کیف پول من
                            </p>

                            <!-- Top Part -->
                            <div class="wallet-top">
                                <p>موجودی کیف پول : 200,000 تومان</p>
                                <button>افزایش موجودی</button>
                            </div>

                            <!-- History -->
                            <div class="wallet-history-layout">
                                <div class="wallet-search">
                                    <div>
                                        <label for="search"> جستجو کنید:</label>
                                        <input id="search" type="search">
                                    </div>

                                    <div>
                                        نمایش
                                        <select name="" id="">
                                            <option value="">5</option>
                                            <option value="">10</option>
                                            <option selected value="">20</option>
                                            <option value="">50</option>
                                            <option value="">100</option>
                                        </select>
                                        تایی
                                    </div>
                                </div>

                                <!-- Wallet Table -->
                                <div class="wallet-table-layout">

                                    <!-- Table Title -->
                                    <div class="table-title">
                                        <p>شماره</p>
                                        <p>شماره ثبت</p>
                                        <p>تاریخ ثبت </p>
                                        <p>مبلغ پرداختی</p>
                                        <p>وضعیت ثبت</p>
                                        <p>جزئیات </p>
                                    </div>

                                    <!-- Item 1 -->
                                    <div class="table-item">
                                        <p>1</p>
                                        <p>392874934</p>
                                        <p> 1405/1/10 --8:24</p>
                                        <p>500,000 تومان</p>
                                        <p class="completing">در حال انجام</p>
                                        <i class="ri-add-circle-line"></i>
                                    </div>

                                    <!-- Item 2 -->
                                    <div class="table-item">
                                        <p>2</p>
                                        <p>897028002</p>
                                        <p> 1405/1/01 --9:25</p>
                                        <p>400,000 تومان</p>
                                        <p class="complete">تکمیل شده</p>
                                        <i class="ri-add-circle-line"></i>
                                    </div>

                                    <!-- Item 3 -->
                                    <div class="table-item">
                                        <p>3</p>
                                        <p>984500465</p>
                                        <p> 1405/1/03 --20:34</p>
                                        <p>350,000 تومان</p>
                                        <p class="canceled">لغو شده</p>
                                        <i class="ri-add-circle-line"></i>
                                    </div>

                                    <!-- Item 4 -->
                                    <div class="table-item">
                                        <p>4</p>
                                        <p>902679264</p>
                                        <p> 1405/1/20 --7:28</p>
                                        <p>530,000 تومان</p>
                                        <p class="completing">در حال انجام</p>
                                        <i class="ri-add-circle-line"></i>
                                    </div>

                                    <!-- Item 5 -->
                                    <div class="table-item">
                                        <p>5</p>
                                        <p>768006875</p>
                                        <p> 1405/1/08 --17:15</p>
                                        <p>290,000 تومان</p>
                                        <p class="complete">تکمیل شده</p>
                                        <i class="ri-add-circle-line"></i>
                                    </div>
                                </div>

                                <!-- Wallet Table Pagination -->
                                <div class="wallet-table-pagination">
                                    <span>قبلی</span>
                                    <span class="active">1</span>
                                    <span>2</span>
                                    <span>3</span>
                                    <span>....</span>
                                    <span>بعدی</span>
                                </div>

                            </div>

                        </div>

                    </div>
@endsection