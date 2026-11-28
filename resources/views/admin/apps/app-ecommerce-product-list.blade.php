@extends('admin.layouts.layoutMaster')

@section('title', 'لیست محصولات - پنل مدیریت')

@section('vendor-style')
<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css">
@endsection

@section('vendor-script')
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
@endsection

@section('page-script')
<script src="{{asset('admin-assets/js/app-ecommerce-product-list.js')}}"></script>
@endsection

@section('content')
<script>
    window.productListDataUrl = "{{ route('admin.ecommerce.product.list.data') }}";
    window.productEditUrlBase = "{{ url('/admin/ecommerce/product/edit') }}";
    window.productLowStockLimit = {{ (int) $lowStockLimit }};
</script>
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> لیست محصولات
</h4>

<style>
  .product-filter-card { cursor: pointer; transition: box-shadow .15s, transform .15s; }
  .product-filter-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(46, 38, 61, .12); }
  .product-filter-card.is-active { outline: 2px solid #7367f0; }
</style>

<!-- آمار محصولات (واقعی). کلیک روی هر کارت، جدول پایین را فیلتر می‌کند؛ کلیک دوباره = نمایش همه -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body d-flex justify-content-between align-items-start">
        <div>
          <h3 class="mb-1">{{ $stats['total'] }}</h3>
          <p class="mb-0 small">کل محصولات</p>
        </div>
        <div class="avatar">
          <span class="avatar-initial rounded bg-label-primary"><i class="mdi mdi-shape-outline mdi-24px"></i></span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="card h-100 product-filter-card" data-product-filter="on_sale" role="button" tabindex="0" title="نمایش فقط همین محصولات در جدول">
      <div class="card-body d-flex justify-content-between align-items-start">
        <div>
          <h3 class="mb-1">{{ $stats['on_sale'] }}</h3>
          <p class="mb-0 small">تخفیف فعال</p>
        </div>
        <div class="avatar">
          <span class="avatar-initial rounded bg-label-danger"><i class="mdi mdi-tag-outline mdi-24px"></i></span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="card h-100 product-filter-card" data-product-filter="low_stock" role="button" tabindex="0" title="نمایش فقط همین محصولات در جدول">
      <div class="card-body d-flex justify-content-between align-items-start">
        <div>
          <h3 class="mb-1">{{ $stats['low_stock'] }}</h3>
          <p class="mb-0 small">کم‌موجود (۱ تا {{ $lowStockLimit }} عدد)</p>
        </div>
        <div class="avatar">
          <span class="avatar-initial rounded bg-label-warning"><i class="mdi mdi-alert-outline mdi-24px"></i></span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="card h-100 product-filter-card" data-product-filter="out_of_stock" role="button" tabindex="0" title="نمایش فقط همین محصولات در جدول">
      <div class="card-body d-flex justify-content-between align-items-start">
        <div>
          <h3 class="mb-1">{{ $stats['out_of_stock'] }}</h3>
          <p class="mb-0 small">ناموجود</p>
        </div>
        <div class="avatar">
          <span class="avatar-initial rounded bg-label-secondary"><i class="mdi mdi-package-variant-remove mdi-24px"></i></span>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Product List Table -->
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="card-title mb-0">فیلتر</h5>
    <a href="{{ route('admin.ecommerce.product.add') }}" class="btn btn-primary">
      <i class="mdi mdi-plus me-1"></i> افزودن محصول
    </a>
  </div>
  <div class="card-body">
    <div class="row py-3 gap-3 gap-md-0">
      <div class="col-md-4 product_status"></div>
    </div>
  </div>
  <div class="card-datatable table-responsive">
    <table class="datatables-products table">
      <thead class="table-light">
        <tr>
          <th>محصول</th>
          <th>دسته‌بندی</th>
          <th>موجودی</th>
          <th>کد کالا</th>
          <th>قیمت</th>
          <th>تعداد</th>
          <th>وضعیت</th>
          <th>عملیات</th>
        </tr>
      </thead>
    </table>
  </div>
</div>

@endsection
