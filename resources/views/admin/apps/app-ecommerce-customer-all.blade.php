@extends('admin.layouts.layoutMaster')
 
@section('title', 'همه مشتریان - پنل مدیریت')
 
@section('vendor-style')
<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css">
@endsection
 
@section('vendor-script')
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
@endsection
 
@section('page-script')
<script src="{{asset('admin-assets/js/app-ecommerce-customer-all.js')}}"></script>
@endsection
 
@section('content')
<script>
    window.customerListDataUrl = "{{ route('admin.ecommerce.customer.all.data') }}";
window.customerDetailsUrlBase = "{{ url('/admin/ecommerce/customer/details') }}";
</script>
 
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> همه مشتریان
</h4>
 
<div class="card">
  <div class="card-datatable table-responsive">
    <table class="datatables-customers table">
      <thead class="table-light">
        <tr>
          <th>مشتری</th>
          <th>شهر / استان</th>
          <th class="text-nowrap">تعداد سفارش</th>
          <th class="text-nowrap">مجموع خرید</th>
          <th class="text-center">عملیات</th>
        </tr>
      </thead>
    </table>
  </div>
</div>
@endsection
 