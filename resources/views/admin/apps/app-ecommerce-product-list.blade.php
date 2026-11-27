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
</script>
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> لیست محصولات
</h4>

<!-- Product List Widget -->

<div class="card mb-4">
  <div class="card-widget-separator-wrapper">
    <div class="card-body card-widget-separator">
      <div class="row gy-4 gy-sm-1">
        <div class="col-sm-6 col-lg-3">
          <div class="d-flex justify-content-between align-items-start card-widget-1 border-end pb-3 pb-sm-0">
            <div>
              <p class="mb-2">فروش حضوری</p>
              <h4 class="mb-2">$5,345.43</h4>
              <p class="mb-0"><span class="me-2">۵۰۰۰ سفارش</span><span class="badge rounded-pill bg-label-success">+5.7%</span></p>
            </div>
            <div class="avatar me-sm-4">
              <span class="avatar-initial rounded bg-label-secondary">
                <i class="mdi mdi-home-outline mdi-24px"></i>
              </span>
            </div>
          </div>
          <hr class="d-none d-sm-block d-lg-none me-4">
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="d-flex justify-content-between align-items-start card-widget-2 border-end pb-3 pb-sm-0">
            <div>
              <p class="mb-2">فروش اینترنتی</p>
              <h4 class="mb-2">$674,347.12</h4>
              <p class="mb-0"><span class="me-2">۲۱۰۰۰ سفارش</span><span class="badge rounded-pill bg-label-success">+12.4%</span></p>
            </div>
            <div class="avatar me-lg-4">
              <span class="avatar-initial rounded bg-label-secondary">
                <i class="mdi mdi-laptop mdi-24px"></i>
              </span>
            </div>
          </div>
          <hr class="d-none d-sm-block d-lg-none">
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="d-flex justify-content-between align-items-start border-end pb-3 pb-sm-0 card-widget-3">
            <div>
              <p class="mb-2">تخفیف</p>
              <h4 class="mb-2">$14,235.12</h4>
              <p class="mb-0">۶۰۰۰ سفارش</p>
            </div>
            <div class="avatar me-sm-4">
              <span class="avatar-initial rounded bg-label-secondary">
                <i class="mdi mdi-wallet-giftcard mdi-24px"></i>
              </span>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <p class="mb-2">همکاری در فروش</p>
              <h4 class="mb-2">$8,345.23</h4>
              <p class="mb-0"><span class="me-2">۱۵۰ سفارش</span><span class="badge rounded-pill bg-label-danger">-3.5%</span></p>
            </div>
            <div class="avatar">
              <span class="avatar-initial rounded bg-label-secondary">
                <i class="mdi mdi-currency-usd mdi-24px"></i>
              </span>
            </div>
          </div>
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
