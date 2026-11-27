@extends('admin.layouts.layoutMaster')
 
@section('title', 'لیست دسته‌بندی‌ها - پنل مدیریت')
 
@section('vendor-style')
<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css">
@endsection
 
@section('vendor-script')
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
@endsection
 
@section('page-script')
<script src="{{asset('admin-assets/js/app-ecommerce-category-list.js')}}"></script>
@endsection
 
@section('content')
<script>
    window.categoryListDataUrl   = "{{ route('admin.ecommerce.category.list.data') }}";
    window.categoryEditUrlBase   = "{{ url('/admin/ecommerce/category/edit') }}";
    window.categoryDeleteUrlBase = "{{ url('/admin/ecommerce/category/delete') }}";
</script>
 
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> لیست دسته‌بندی‌ها
</h4>
 
@if (session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if (session('error'))
  <div class="alert alert-danger">{{ session('error') }}</div>
@endif
 
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0">دسته‌بندی‌ها</h5>
    <a href="{{ route('admin.ecommerce.category.add') }}" class="btn btn-primary">
      <i class="mdi mdi-plus me-1"></i> افزودن دسته‌بندی
    </a>
  </div>
  <div class="card-datatable table-responsive">
    <table class="datatables-category-list table">
      <thead class="table-light">
        <tr>
          <th>دسته‌بندی</th>
          <th>دسته‌ی والد</th>
          <th class="text-nowrap text-sm-end">تعداد محصولات</th>
          <th class="text-lg-center">عملیات</th>
        </tr>
      </thead>
    </table>
  </div>
</div>
@endsection
 