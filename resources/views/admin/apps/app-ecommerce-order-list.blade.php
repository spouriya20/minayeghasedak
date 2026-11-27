@extends('admin.layouts.layoutMaster')
 
@section('title', 'لیست سفارشات - پنل مدیریت')
 
@section('vendor-style')
<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css">
@endsection
 
@section('vendor-script')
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
 
<!-- Order List Widget -->
<div class="card mb-4">
  <div class="card-widget-separator-wrapper">
    <div class="card-body card-widget-separator">
      <div class="row gy-4 gy-sm-1">
        <div class="col-sm-6 col-lg-3">
          <div class="d-flex justify-content-between align-items-start card-widget-1 border-end pb-3 pb-sm-0">
            <div>
              <h3 class="mb-2">{{ $counts['pending_payment'] }}</h3>
              <p class="mb-0">در انتظار پرداخت</p>
            </div>
            <div class="avatar me-sm-4">
              <span class="avatar-initial rounded bg-label-secondary">
                <i class="mdi mdi-calendar-month mdi-24px"></i>
              </span>
            </div>
          </div>
          <hr class="d-none d-sm-block d-lg-none me-4">
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="d-flex justify-content-between align-items-start card-widget-2 border-end pb-3 pb-sm-0">
            <div>
              <h3 class="mb-2">{{ $counts['delivered'] }}</h3>
              <p class="mb-0">تحویل‌داده‌شده</p>
            </div>
            <div class="avatar me-lg-4">
              <span class="avatar-initial rounded bg-label-secondary">
                <i class="mdi mdi-check-all mdi-24px"></i>
              </span>
            </div>
          </div>
          <hr class="d-none d-sm-block d-lg-none">
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="d-flex justify-content-between align-items-start border-end pb-3 pb-sm-0 card-widget-3">
            <div>
              <h3 class="mb-2">{{ $counts['cancelled'] }}</h3>
              <p class="mb-0">لغوشده</p>
            </div>
            <div class="avatar me-sm-4">
              <span class="avatar-initial rounded bg-label-secondary">
                <i class="mdi mdi-wallet-outline mdi-24px"></i>
              </span>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <h3 class="mb-2">{{ $counts['failed_payment'] }}</h3>
              <p class="mb-0">پرداخت ناموفق</p>
            </div>
            <div class="avatar">
              <span class="avatar-initial rounded bg-label-secondary">
                <i class="mdi mdi-alert-octagon-outline mdi-24px"></i>
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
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
@endsection
 