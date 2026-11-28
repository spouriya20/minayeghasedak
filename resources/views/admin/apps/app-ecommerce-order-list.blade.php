@extends('admin.layouts.layoutMaster')
 
@section('title', 'لیست سفارشات - پنل مدیریت')
 
@section('vendor-style')
<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="{{asset('admin-assets/vendor/libs/apex-charts/apex-charts.css')}}" />
@endsection
 
@section('vendor-script')
<script src="{{asset('admin-assets/vendor/libs/apex-charts/apexcharts.js')}}"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
@endsection
 
@section('page-script')
<script src="{{asset('admin-assets/js/app-ecommerce-order-list.js')}}"></script>
@endsection
 
@section('content')
<script>
    window.orderListDataUrl = "{{ route('admin.ecommerce.order.list.data') }}";
window.orderDetailsUrlBase = "{{ url('/admin/ecommerce/order/details') }}";
</script>
 
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> لیست سفارشات
</h4>
 
<style>
  .order-filter-card { cursor: pointer; transition: box-shadow .15s, transform .15s; }
  .order-filter-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(46, 38, 61, .12); }
  .order-filter-card.is-active { outline: 2px solid #7367f0; }
</style>

<!-- آمار سفارش‌ها (همه از دیتابیس). کلیک روی هر کارت، جدول را فیلتر می‌کند -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl-2">
    <div class="card h-100 order-filter-card" data-order-filter="pending_payment" role="button" tabindex="0" title="نمایش فقط همین سفارش‌ها در جدول">
      <div class="card-body d-flex justify-content-between align-items-start">
        <div>
          <h3 class="mb-1">{{ $counts['pending_payment'] }}</h3>
          <p class="mb-0 small">در انتظار پرداخت</p>
        </div>
        <div class="avatar">
          <span class="avatar-initial rounded bg-label-warning"><i class="mdi mdi-clock-outline mdi-24px"></i></span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="card h-100 order-filter-card" data-order-filter="awaiting_shipment" role="button" tabindex="0" title="نمایش فقط همین سفارش‌ها در جدول">
      <div class="card-body d-flex justify-content-between align-items-start">
        <div>
          <h3 class="mb-1">{{ $counts['awaiting_shipment'] }}</h3>
          <p class="mb-0 small">منتظر ارسال</p>
        </div>
        <div class="avatar">
          <span class="avatar-initial rounded bg-label-info"><i class="mdi mdi-package-variant-closed mdi-24px"></i></span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="card h-100 order-filter-card" data-order-filter="shipped" role="button" tabindex="0" title="نمایش فقط همین سفارش‌ها در جدول">
      <div class="card-body d-flex justify-content-between align-items-start">
        <div>
          <h3 class="mb-1">{{ $counts['shipped'] }}</h3>
          <p class="mb-0 small">ارسال‌شده</p>
        </div>
        <div class="avatar">
          <span class="avatar-initial rounded bg-label-primary"><i class="mdi mdi-truck-delivery-outline mdi-24px"></i></span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="card h-100 order-filter-card" data-order-filter="delivered" role="button" tabindex="0" title="نمایش فقط همین سفارش‌ها در جدول">
      <div class="card-body d-flex justify-content-between align-items-start">
        <div>
          <h3 class="mb-1">{{ $counts['delivered'] }}</h3>
          <p class="mb-0 small">تحویل‌داده‌شده</p>
        </div>
        <div class="avatar">
          <span class="avatar-initial rounded bg-label-success"><i class="mdi mdi-check-all mdi-24px"></i></span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="card h-100 order-filter-card" data-order-filter="cancelled" role="button" tabindex="0" title="نمایش فقط همین سفارش‌ها در جدول">
      <div class="card-body d-flex justify-content-between align-items-start">
        <div>
          <h3 class="mb-1">{{ $counts['cancelled'] }}</h3>
          <p class="mb-0 small">لغوشده</p>
        </div>
        <div class="avatar">
          <span class="avatar-initial rounded bg-label-danger"><i class="mdi mdi-close-circle-outline mdi-24px"></i></span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="card h-100 order-filter-card" data-order-filter="failed_payment" role="button" tabindex="0" title="نمایش فقط همین سفارش‌ها در جدول">
      <div class="card-body d-flex justify-content-between align-items-start">
        <div>
          <h3 class="mb-1">{{ $counts['failed_payment'] }}</h3>
          <p class="mb-0 small">پرداخت ناموفق</p>
        </div>
        <div class="avatar">
          <span class="avatar-initial rounded bg-label-secondary"><i class="mdi mdi-alert-octagon-outline mdi-24px"></i></span>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- نمودار واقعی: سفارش‌های پرداخت‌شده در ۱۴ روز اخیر -->
<div class="card mb-4">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <h5 class="mb-0">سفارش‌های پرداخت‌شده در {{ $chart['days'] }} روز اخیر</h5>
      <small class="text-muted">
        {{ number_format($chart['total_orders']) }} سفارش · مجموع {{ number_format($chart['total_revenue']) }} تومان (سفارش‌های لغوشده حساب نمی‌شوند)
      </small>
    </div>
  </div>
  <div class="card-body">
    @if ($chart['total_orders'] > 0)
      <div id="orders-recent-chart"></div>
    @else
      <p class="text-muted mb-0">در {{ $chart['days'] }} روز اخیر سفارش پرداخت‌شده‌ای ثبت نشده است.</p>
    @endif
  </div>
</div>

<!-- Order List Table -->
<div class="card">
  <div class="card-datatable table-responsive">
    <table class="datatables-order table">
      <thead class="table-light">
        <tr>
          <th>سفارش</th>
          <th>تاریخ</th>
          <th>مشتری</th>
          <th>مبلغ</th>
          <th>پرداخت</th>
          <th>وضعیت سفارش</th>
          <th class="text-center">عملیات</th>
        </tr>
      </thead>
    </table>
  </div>
</div>
@if ($chart['total_orders'] > 0)
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var el = document.getElementById('orders-recent-chart');
    if (!el || typeof ApexCharts === 'undefined') return;

    var data = @json($chart);
    var fa = function (n) { return Number(n || 0).toLocaleString('fa-IR'); };

    new ApexCharts(el, {
      chart: { height: 320, type: 'line', toolbar: { show: false }, fontFamily: 'inherit' },
      series: [
        { name: 'تعداد سفارش', type: 'column', data: data.orders },
        { name: 'مبلغ فروش (تومان)', type: 'line', data: data.revenue }
      ],
      stroke: { width: [0, 3], curve: 'smooth' },
      plotOptions: { bar: { columnWidth: '42%', borderRadius: 4 } },
      colors: ['#7367f0', '#28c76f'],
      dataLabels: { enabled: false },
      legend: { position: 'top' },
      xaxis: { categories: data.labels, labels: { rotate: -45, rotateAlways: data.labels.length > 10 } },
      yaxis: [
        { min: 0, forceNiceScale: true, title: { text: 'تعداد' }, labels: { formatter: function (v) { return fa(Math.round(v)); } } },
        { opposite: true, min: 0, title: { text: 'تومان' }, labels: { formatter: function (v) { return fa(Math.round(v)); } } }
      ],
      tooltip: {
        shared: true,
        y: { formatter: function (v, o) { return o.seriesIndex === 1 ? fa(v) + ' تومان' : fa(v) + ' سفارش'; } }
      }
    }).render();
  });
</script>
@endif
@endsection
