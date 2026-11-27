@extends('admin.layouts.layoutMaster')
 
@section('title', 'داشبورد - پنل مدیریت')
 
@section('vendor-style')
<link rel="stylesheet" href="{{asset('admin-assets/vendor/libs/apex-charts/apex-charts.css')}}" />
<link rel="stylesheet" href="{{asset('admin-assets/vendor/libs/swiper/swiper.css')}}" />
@endsection
 
@section('page-style')
<link rel="stylesheet" href="{{asset('admin-assets/vendor/css/pages/cards-statistics.css')}}" />
@endsection
 
@section('vendor-script')
<script src="{{asset('admin-assets/vendor/libs/apex-charts/apexcharts.js')}}"></script>
<script src="{{asset('admin-assets/vendor/libs/swiper/swiper.js')}}"></script>
@endsection
 
@section('page-script')
<script src="{{asset('admin-assets/js/app-ecommerce-dashboard.js')}}"></script>
@endsection
 
@section('content')
 
<div class="row gy-4 mb-4">
  <!-- Sales Overview-->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <div class="d-flex justify-content-between">
          <h4 class="mb-2">نمای کلی فروش</h4>
        </div>
        <div class="d-flex align-items-center">
          <small class="me-2 text-body">مجموع فروش {{ number_format($stats['total_sales']) }} تومان</small>
          <div class="d-flex align-items-center text-success">
            <p class="mb-0">{{ $stats['total_orders'] }} سفارش</p>
          </div>
        </div>
      </div>
      <div class="card-body d-flex justify-content-between flex-wrap gap-3">
        <div class="d-flex gap-3">
          <div class="avatar">
            <div class="avatar-initial bg-label-primary rounded">
              <i class="mdi mdi-account-outline mdi-24px"></i>
            </div>
          </div>
          <div class="card-info">
            <h4 class="mb-0">{{ number_format($stats['new_customers']) }}</h4>
            <small>مشتریان جدید این ماه</small>
          </div>
        </div>
        <div class="d-flex gap-3">
          <div class="avatar">
            <div class="avatar-initial bg-label-warning rounded">
              <i class="mdi mdi-poll mdi-24px"></i>
            </div>
          </div>
          <div class="card-info">
            <h4 class="mb-0">{{ number_format($stats['total_profit']) }}</h4>
            <small>سود کل (تومان)</small>
          </div>
        </div>
        <div class="d-flex gap-3">
          <div class="avatar">
            <div class="avatar-initial bg-label-info rounded">
              <i class="mdi mdi-trending-up mdi-24px"></i>
            </div>
          </div>
          <div class="card-info">
            <h4 class="mb-0">{{ number_format($stats['total_orders']) }}</h4>
            <small>سفارش‌های پرداخت‌شده</small>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Sales Overview-->
 
  <!-- Ratings -->
  <div class="col-lg-3 col-sm-6">
    <div class="card h-100">
      <div class="row">
        <div class="col-6">
          <div class="card-body">
            <div class="card-info mb-3 py-2 mb-lg-1 mb-xl-3">
              <h5 class="mb-3 mb-lg-2 mb-xl-3 text-nowrap">امتیازها</h5>
              <div class="badge bg-label-primary rounded-pill lh-xs">{{ $ratings['total'] }} نظر</div>
            </div>
            <div class="d-flex align-items-end flex-wrap gap-1">
              <h4 class="mb-0 me-2">{{ $ratings['average'] }}</h4>
              <small class="{{ $ratings['growth'] >= 0 ? 'text-success' : 'text-danger' }}">
                {{ $ratings['growth'] >= 0 ? '+' : '' }}{{ $ratings['growth'] }}٪
              </small>
            </div>
          </div>
        </div>
        <div class="col-6 text-end d-flex align-items-end justify-content-center">
          <div class="card-body pb-0 pt-3 position-absolute bottom-0">
            <img src="{{asset('admin-assets/img/illustrations/card-ratings-illustration.png')}}" alt="Ratings" width="95">
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Ratings -->
 
  <!-- Sessions -->
  <div class="col-lg-3 col-sm-6">
    <div class="card h-100">
      <div class="row">
        <div class="col-6">
          <div class="card-body">
            <div class="card-info mb-3 py-2 mb-lg-1 mb-xl-3">
              <h5 class="mb-3 mb-lg-2 mb-xl-3 text-nowrap">نشست‌ها</h5>
              <div class="badge bg-label-success rounded-pill lh-xs">این ماه</div>
            </div>
            <div class="d-flex align-items-end flex-wrap gap-1">
              <h4 class="mb-0 me-2">{{ number_format($sessions['total']) }}</h4>
              <small class="{{ $sessions['growth'] >= 0 ? 'text-success' : 'text-danger' }}">
                {{ $sessions['growth'] >= 0 ? '+' : '' }}{{ $sessions['growth'] }}٪
              </small>
            </div>
          </div>
        </div>
        <div class="col-6 text-end d-flex align-items-end justify-content-center">
          <div class="card-body pb-0 pt-3 position-absolute bottom-0">
            <img src="{{asset('admin-assets/img/illustrations/card-session-illustration.png')}}" alt="Sessions" width="81">
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Sessions -->
 
  <!-- Weekly Sales with bg-->
  <div class="col-lg-6">
    <div class="swiper-container swiper-container-horizontal swiper text-bg-primary" id="swiper-weekly-sales-with-bg">
      <div class="swiper-wrapper">
 
        <!-- اسلاید میناکاری -->
        <div class="swiper-slide">
          <div class="row">
            <div class="col-12">
              <h5 class="text-white mb-2">فروش هفتگی میناکاری</h5>
              <div class="d-flex align-items-center gap-2">
                <small>مجموع فروش {{ number_format($weeklySales['enamel_total']) }} تومان</small>
                <div class="d-flex text-success">
                  <small class="fw-medium">{{ $weeklySales['growth'] >= 0 ? '+' : '' }}{{ $weeklySales['growth'] }}٪</small>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-12">
                <h6 class="text-white mt-0 mt-md-3 mb-3 py-1">پرفروش‌ترین‌های این هفته</h6>
                <div class="row">
                  @forelse ($weeklySales['enamel_items'] as $item)
                    <div class="col-6">
                      <ul class="list-unstyled mb-0">
                        <li class="d-flex mb-3 align-items-center">
                          <p class="mb-0 me-2 weekly-sales-text-bg-primary">{{ $item->qty }}</p>
                          <p class="mb-0">{{ $item->name }}</p>
                        </li>
                      </ul>
                    </div>
                  @empty
                    <div class="col-12">
                      <p class="mb-0 text-white-50">این هفته فروشی برای میناکاری ثبت نشده</p>
                    </div>
                  @endforelse
                </div>
              </div>
            </div>
          </div>
        </div>
 
        <!-- اسلاید فیروزه‌کوبی -->
        <div class="swiper-slide">
          <div class="row">
            <div class="col-12">
              <h5 class="text-white mb-2">فروش هفتگی فیروزه‌کوبی</h5>
              <div class="d-flex align-items-center gap-2">
                <small>مجموع فروش {{ number_format($weeklySales['turquoise_total']) }} تومان</small>
                <div class="d-flex text-success">
                  <small class="fw-medium">{{ $weeklySales['growth'] >= 0 ? '+' : '' }}{{ $weeklySales['growth'] }}٪</small>
                </div>
              </div>
            </div>
            <div class="col-12">
              <h6 class="text-white mt-0 mt-md-3 mb-3 py-1">پرفروش‌ترین‌های این هفته</h6>
              <div class="row">
                @forelse ($weeklySales['turquoise_items'] as $item)
                  <div class="col-6">
                    <ul class="list-unstyled mb-0">
                      <li class="d-flex mb-3 align-items-center">
                        <p class="mb-0 me-2 weekly-sales-text-bg-primary">{{ $item->qty }}</p>
                        <p class="mb-0">{{ $item->name }}</p>
                      </li>
                    </ul>
                  </div>
                @empty
                  <div class="col-12">
                    <p class="mb-0 text-white-50">این هفته فروشی برای فیروزه‌کوبی ثبت نشده</p>
                  </div>
                @endforelse
              </div>
            </div>
          </div>
        </div>
 
      </div>
      <div class="swiper-pagination"></div>
    </div>
  </div>
  <!--/ Weekly Sales with bg-->
 
  <!-- Total Visits -->
  <div class="col-lg-3 col-sm-6">
    <div class="card">
      <div class="card-header pb-0">
        <div class="d-flex justify-content-between flex-wrap gap-2">
          <p class="d-block mb-2 text-body">بازدید کل</p>
          <div class="d-flex {{ $totalVisits['growth'] >= 0 ? 'text-success' : 'text-danger' }}">
            <p class="me-1">{{ $totalVisits['growth'] >= 0 ? '+' : '' }}{{ $totalVisits['growth'] }}٪</p>
          </div>
        </div>
        <h4 class="mb-1">{{ number_format($totalVisits['total']) }}</h4>
      </div>
      <div class="card-body pt-0">
        <div class="row mt-3">
          <div class="col-5">
            <div class="d-flex gap-2 align-items-center mb-2">
              <div class="avatar avatar-xs flex-shrink-0">
                <div class="avatar-initial rounded bg-label-warning">
                  <i class="mdi mdi-ring mdi-14px"></i>
                </div>
              </div>
              <p class="mb-0">میناکاری</p>
            </div>
            <h4 class="mb-0 pt-1 text-nowrap">{{ $totalVisits['enamel_percent'] }}٪</h4>
            <small class="text-muted">{{ number_format($totalVisits['enamel_count']) }}</small>
          </div>
          <div class="col-2">
            <div class="divider divider-vertical">
              <div class="divider-text">
                <span class="badge-divider-bg bg-label-secondary">VS</span>
              </div>
            </div>
          </div>
          <div class="col-5 text-end pe-lg-0 pe-xl-2">
            <div class="d-flex gap-2 justify-content-end align-items-center mb-2">
              <p class="mb-0">فیروزه‌کوبی</p>
              <div class="avatar avatar-xs flex-shrink-0">
                <div class="avatar-initial rounded bg-label-primary">
                  <i class="mdi mdi-diamond-stone mdi-14px"></i>
                </div>
              </div>
            </div>
            <h4 class="mb-0 pt-1 text-nowrap">{{ $totalVisits['turquoise_percent'] }}٪</h4>
            <small class="text-muted">{{ number_format($totalVisits['turquoise_count']) }}</small>
          </div>
        </div>
        <div class="d-flex align-items-center mt-2 pt-1">
          <div class="progress w-100 rounded" style="height: 10px;">
            <div class="progress-bar bg-warning" style="width: {{ $totalVisits['enamel_percent'] }}%" role="progressbar"></div>
            <div class="progress-bar bg-primary" style="width: {{ $totalVisits['turquoise_percent'] }}%" role="progressbar"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Total Visits -->
 
  <!-- Sales This Months -->
  <div class="col-lg-3 col-sm-6">
    <div class="card">
      <div class="card-header">
        <h5 class="mb-0">فروش این ماه</h5>
      </div>
      <div class="card-body pt-0">
        <div class="card-info">
          <p class="mb-2">مجموع فروش این ماه</p>
          <h5 class="mb-0">{{ number_format($salesThisMonth['total']) }} تومان</h5>
        </div>
        <div id="saleThisMonth"
             data-labels="{{ json_encode($salesThisMonth['labels']) }}"
             data-series="{{ json_encode($salesThisMonth['series']) }}"></div>
      </div>
    </div>
  </div>
  <!--/ Sales This Months -->
 
</div>
 
<div class="row gy-4 mb-4">
  <!-- Activity Timeline -->
  <div class="col-12 col-lg-6">
    <div class="card">
      <div class="card-header">
        <div class="d-flex justify-content-between">
          <h5 class="mb-1">فعالیت‌های اخیر</h5>
        </div>
      </div>
      <div class="card-body pt-4 pb-1">
        <ul class="timeline card-timeline mb-0">
          @forelse ($recentActivity as $activity)
            @php
              $pointColor = match ($activity['type']) {
                  'order'    => 'primary',
                  'review'   => 'info',
                  'customer' => 'success',
                  default    => 'secondary',
              };
            @endphp
            <li class="timeline-item timeline-item-transparent">
              <span class="timeline-point timeline-point-{{ $pointColor }}"></span>
              <div class="timeline-event">
                <div class="timeline-header mb-1">
                  <h6 class="mb-2">{{ $activity['title'] }}</h6>
                  <small class="text-muted">{{ $activity['date']->locale('fa')->diffForHumans() }}</small>
                </div>
                <p class="mb-2">{{ $activity['desc'] }}</p>
              </div>
            </li>
          @empty
            <li class="timeline-item timeline-item-transparent border-transparent">
              <div class="timeline-event pb-1">
                <p class="mb-0 text-muted">هنوز فعالیتی ثبت نشده است.</p>
              </div>
            </li>
          @endforelse
        </ul>
      </div>
    </div>
  </div>
  <!--/ Activity Timeline -->
 
  <!-- Top Selling Products (جایگزین منابع ارجاع برتر) -->
  <div class="col-12 col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between">
        <div class="card-title m-0">
          <h5 class="mb-1">پرفروش‌ترین محصولات</h5>
          <p class="text-body mb-0">بر اساس تعداد فروش هر دسته</p>
        </div>
      </div>
      <div class="card-body py-0">
        <ul class="nav nav-tabs nav-tabs-widget pb-3 gap-4 mx-1 d-flex flex-nowrap" role="tablist">
          <li class="nav-item">
            <a href="javascript:void(0);" class="nav-link btn active d-flex flex-column align-items-center justify-content-center" role="tab" data-bs-toggle="tab" data-bs-target="#navs-enamel-id" aria-controls="navs-enamel-id" aria-selected="true">
              <div class="avatar">
                <div class="avatar-initial bg-label-secondary rounded">
                  <i class="mdi mdi-ring"></i>
                </div>
              </div>
            </a>
          </li>
          <li class="nav-item">
            <a href="javascript:void(0);" class="nav-link btn d-flex flex-column align-items-center justify-content-center" role="tab" data-bs-toggle="tab" data-bs-target="#navs-turquoise-id" aria-controls="navs-turquoise-id" aria-selected="false">
              <div class="avatar">
                <div class="avatar-initial bg-label-secondary rounded">
                  <i class="mdi mdi-diamond-stone"></i>
                </div>
              </div>
            </a>
          </li>
        </ul>
        <div class="tab-content p-0 ms-0 ms-sm-2">
 
          <!-- تب میناکاری -->
          <div class="tab-pane fade show active" id="navs-enamel-id" role="tabpanel">
            <div class="table-responsive text-nowrap">
              <table class="table table-borderless">
                <thead class="border-bottom">
                  <tr>
                    <th class="ps-0 fw-medium text-heading">تصویر</th>
                    <th class="fw-medium ps-0 text-heading">نام محصول</th>
                    <th class="pe-0 fw-medium text-end text-heading">وضعیت</th>
                    <th class="pe-0 fw-medium text-end text-heading">درآمد</th>
                    <th class="pe-0 text-end fw-medium text-heading">تعداد فروش</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($topProducts['enamel'] as $product)
                    <tr>
                      <td class="ps-0">
                        @if ($product->image_url)
                          <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="rounded" height="34">
                        @else
                          <div class="avatar avatar-sm"><div class="avatar-initial bg-label-secondary rounded"><i class="mdi mdi-image-off"></i></div></div>
                        @endif
                      </td>
                      <td class="h6 ps-0">{{ $product->name }}</td>
                      <td class="text-heading text-end pe-0">
                        @if ($product->stock > 0)
                          <span class="badge rounded-pill bg-label-success">موجود</span>
                        @else
                          <span class="badge rounded-pill bg-label-danger">ناموجود</span>
                        @endif
                      </td>
                      <td class="h6 mb-0 text-end pe-0">{{ number_format($product->revenue) }} تومان</td>
                      <td class="pe-0 text-end fw-medium h6 text-success">{{ $product->sold_count }} عدد</td>
                    </tr>
                  @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">هنوز فروشی ثبت نشده</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
 
          <!-- تب فیروزه‌کوبی -->
          <div class="tab-pane fade" id="navs-turquoise-id" role="tabpanel">
            <div class="table-responsive text-nowrap">
              <table class="table table-borderless">
                <thead class="border-bottom">
                  <tr>
                    <th class="ps-0 fw-medium text-heading">تصویر</th>
                    <th class="fw-medium ps-0 text-heading">نام محصول</th>
                    <th class="pe-0 fw-medium text-end text-heading">وضعیت</th>
                    <th class="pe-0 fw-medium text-end text-heading">درآمد</th>
                    <th class="pe-0 text-end fw-medium text-heading">تعداد فروش</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($topProducts['turquoise'] as $product)
                    <tr>
                      <td class="ps-0">
                        @if ($product->image_url)
                          <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="rounded" height="34">
                        @else
                          <div class="avatar avatar-sm"><div class="avatar-initial bg-label-secondary rounded"><i class="mdi mdi-image-off"></i></div></div>
                        @endif
                      </td>
                      <td class="h6 ps-0">{{ $product->name }}</td>
                      <td class="text-heading text-end pe-0">
                        @if ($product->stock > 0)
                          <span class="badge rounded-pill bg-label-success">موجود</span>
                        @else
                          <span class="badge rounded-pill bg-label-danger">ناموجود</span>
                        @endif
                      </td>
                      <td class="h6 mb-0 text-end pe-0">{{ number_format($product->revenue) }} تومان</td>
                      <td class="pe-0 text-end fw-medium h6 text-success">{{ $product->sold_count }} عدد</td>
                    </tr>
                  @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">هنوز فروشی ثبت نشده</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
 
        </div>
      </div>
    </div>
  </div>
  <!--/ Top Selling Products -->
 
  <!-- Total Impression & Order Chart -->
  <div class="col-lg-3 col-sm-6 order-sm-1 order-lg-0">
    <div class="card">
      <div class="card-body pb-0 pt-3">
        <div class="row d-flex align-items-center">
          <div class="col-5 col-lg-6 col-xl-5">
            <div class="chart-progress" data-color="primary" data-series="{{ max(0, min(100, $impressionOrder['views_growth'])) }}" data-icon="{{asset('admin-assets/img/icons/misc/card-icon-laptop.png')}}"></div>
          </div>
          <div class="col-7 col-lg-6 col-xl-7">
            <div class="card-info">
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <h5 class="mb-0">{{ number_format($impressionOrder['views']) }}</h5>
                <div class="d-flex {{ $impressionOrder['views_growth'] >= 0 ? 'text-success' : 'text-danger' }}">
                  <p class="mb-0">{{ $impressionOrder['views_growth'] >= 0 ? '+' : '' }}{{ $impressionOrder['views_growth'] }}٪</p>
                </div>
              </div>
              <p class="mb-0 mt-1">مجموع بازدید محصولات</p>
            </div>
          </div>
        </div>
      </div>
      <hr class="my-2">
      <div class="card-body pt-0 pb-3">
        <div class="row d-flex align-items-center">
          <div class="col-5 col-lg-6 col-xl-5">
            <div class="chart-progress" data-color="warning" data-series="{{ max(0, min(100, $impressionOrder['orders_growth'])) }}" data-icon="{{asset('admin-assets/img/icons/misc/card-icon-bag.png')}}"></div>
          </div>
          <div class="col-7 col-lg-6 col-xl-7">
            <div class="card-info">
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <h5 class="mb-0">{{ number_format($impressionOrder['orders']) }}</h5>
                <div class="d-flex {{ $impressionOrder['orders_growth'] >= 0 ? 'text-success' : 'text-danger' }}">
                  <p class="mb-0">{{ $impressionOrder['orders_growth'] >= 0 ? '+' : '' }}{{ $impressionOrder['orders_growth'] }}٪</p>
                </div>
              </div>
              <p class="mb-0 mt-1">مجموع سفارش</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--/ Total Impression & Order Chart -->
 
  <!-- Marketing & Sales (محصولات پرفروش کل سایت) -->
  <div class="col-lg-5">
    <div class="swiper-container swiper-container-horizontal swiper swiper-sales" id="swiper-marketing-sales">
      <div class="swiper-wrapper">
        @forelse ($marketingProducts as $product)
          <div class="swiper-slide pb-3">
            <h5 class="mb-2">{{ $product->name }}</h5>
            <div class="d-flex align-items-center gap-2">
              <small>مجموع فروش {{ number_format($product->revenue) }} تومان</small>
            </div>
            <div class="d-flex align-items-center mt-3">
              <div class="avatar avatar-lg">
                <div class="avatar-initial bg-label-primary rounded">
                  <i class="mdi mdi-basket mdi-36px"></i>
                </div>
              </div>
              <div class="d-flex flex-column w-100 ms-4">
                <h6 class="mb-3">جزئیات فروش</h6>
                <div class="row d-flex flex-wrap justify-content-between">
                  <div class="col-6">
                    <ul class="list-unstyled mb-0">
                      <li class="d-flex mb-2 pb-1 align-items-center">
                        <small class="mb-0 me-2 sales-text-bg bg-label-secondary">{{ $product->sold_count }}</small>
                        <small class="mb-0 text-truncate">تعداد فروخته‌شده</small>
                      </li>
                      <li class="d-flex align-items-center">
                        <small class="mb-0 me-2 sales-text-bg bg-label-secondary">{{ $product->orders_count }}</small>
                        <small class="mb-0 text-truncate">تعداد سفارش</small>
                      </li>
                    </ul>
                  </div>
                  <div class="col-6">
                    <ul class="list-unstyled mb-0">
                      <li class="d-flex mb-2 pb-1 align-items-center">
                        <small class="mb-0 me-2 sales-text-bg bg-label-secondary">
                          {{ $product->orders_count > 0 ? number_format($product->revenue / $product->orders_count) : 0 }}
                        </small>
                        <small class="mb-0 text-truncate">میانگین هر سفارش</small>
                      </li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
            <div class="mt-3 pt-1">
              <a href="{{ route('admin.ecommerce.product.edit', $product->id) }}" class="btn btn-sm btn-outline-primary me-3">جزئیات محصول</a>
            </div>
          </div>
        @empty
          <div class="swiper-slide pb-3">
            <p class="text-muted mb-0">هنوز فروشی ثبت نشده است.</p>
          </div>
        @endforelse
      </div>
      <div class="swiper-pagination"></div>
    </div>
  </div>
  <!--/ Marketing & Sales-->
 
  <!-- Live Visitors-->
  <div class="col-lg-4 col-sm-6 order-sm-2 order-lg-0">
    <div class="card">
      <div class="card-header pb-0">
        <div class="d-flex justify-content-between mb-1">
          <h4 class="mb-0">بازدیدکنندگان آنلاین</h4>
        </div>
        <small class="text-body">{{ number_format($onlineVisitors) }} بازدیدکننده اکنون آنلاین هستند (۵ دقیقه‌ی اخیر)</small>
      </div>
      <div class="card-body pt-0">
        <div id="liveVisitors" data-count="{{ $onlineVisitors }}"></div>
      </div>
    </div>
  </div>
  <!--/ Live Visitors-->
</div>
 
<div class="row gy-4">
 
  <!-- آخرین سفارش‌ها (جایگزین Roles Datatable) -->
  <div class="col-lg-8 col-12">
    <div class="card">
      <div class="card-header">
        <h5 class="mb-0">آخرین سفارش‌ها</h5>
      </div>
      <div class="table-responsive rounded-3">
        <table class="table">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>مشتری</th>
              <th>مبلغ</th>
              <th>وضعیت پرداخت</th>
              <th>تاریخ ثبت</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($recentOrders as $order)
              <tr>
                <td>{{ $order->id }}</td>
                <td>{{ $order->customer->name ?? 'مهمان' }}</td>
                <td>{{ number_format($order->total_price) }} تومان</td>
                <td>
                  @if ($order->payment_status === 'paid')
                    <span class="badge rounded-pill bg-label-success">پرداخت‌شده</span>
                  @else
                    <span class="badge rounded-pill bg-label-warning">در انتظار پرداخت</span>
                  @endif
                </td>
                <td>{{ $order->created_at->locale('fa')->diffForHumans() }}</td>
              </tr>
            @empty
              <tr><td colspan="5" class="text-center text-muted py-3">هنوز سفارشی ثبت نشده</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <!--/ آخرین سفارش‌ها -->
 
  <!-- visits By Day Chart-->
  <div class="col-12 col-xl-4 col-lg-4">
    <div class="card">
      <div class="card-header pb-1">
        <div class="d-flex justify-content-between">
          <h5 class="mb-1">بازدید بر اساس روز</h5>
        </div>
        <p class="mb-0 text-body">مجموع بازدید {{ number_format($visitsByDay['total']) }} (۷ روز اخیر)</p>
      </div>
      <div class="card-body pt-0">
        <div id="visitsByDayChart"
             data-labels="{{ json_encode($visitsByDay['labels']) }}"
             data-series="{{ json_encode($visitsByDay['series']) }}"></div>
        <div class="d-flex justify-content-between mt-3">
          <div>
            <h6 class="mb-1">پربازدیدترین روز</h6>
            <p class="mb-0">{{ number_format($visitsByDay['busiest_count']) }} بازدید در {{ $visitsByDay['busiest_day'] ?? '—' }}</p>
          </div>
          <div class="avatar">
            <div class="avatar-initial bg-label-primary rounded">
              <i class="mdi mdi-chevron-right mdi-24px scaleX-n1-rtl"></i>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--/ visits By Day Chart-->
</div>
@endsection