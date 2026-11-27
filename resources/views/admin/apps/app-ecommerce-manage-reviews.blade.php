@extends('admin.layouts.layoutMaster')
 
@section('title', 'مدیریت نظرات - پنل مدیریت')
 
@section('vendor-style')
<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css">
@endsection
 
@section('vendor-script')
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
@endsection
 
@section('page-script')
<script src="{{asset('admin-assets/js/app-ecommerce-reviews.js')}}"></script>
@endsection
 
@section('content')
<script>
    window.reviewListDataUrl  = "{{ route('admin.ecommerce.manage.reviews.data') }}";
    window.reviewStatusUrlBase = "{{ url('/admin/ecommerce/manage/reviews') }}";
</script>
 
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه / </span>مدیریت نظرات
</h4>
 
<div class="row mb-4 g-4">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-body row widget-separator">
        <div class="col-sm-5 border-shift border-end">
          <div class="d-flex align-items-center mb-3">
            <span class="text-primary display-5 fw-normal">{{ $averageRating }}</span>
            <span class='mdi mdi-star mdi-24px ms-1 text-primary'></span>
          </div>
          <h6>مجموع {{ $totalApproved }} نظر تأییدشده</h6>
          <p>میانگین از نظرات واقعی مشتریان</p>
        </div>
 
        <div class="col-sm-7 g-2 text-nowrap d-flex flex-column justify-content-between px-4 gap-3">
          @foreach($distribution as $star => $info)
            <div class="d-flex align-items-center gap-3">
              <small>{{ $star }} ستاره</small>
              <div class="progress w-100 rounded" style="height:10px;">
                <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $info['percent'] }}%"></div>
              </div>
              <small class="w-px-20 text-end">{{ $info['count'] }}</small>
            </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>
 
  <div class="col-md-6">
    <div class="row g-4 h-100">
      <div class="col-6">
        <div class="card h-100">
          <div class="card-body">
            <div class="avatar mb-3">
              <div class="avatar-initial rounded bg-label-warning"><i class='mdi mdi-clock-outline mdi-24px'></i></div>
            </div>
            <h6 class="card-title mb-2">در انتظار تأیید</h6>
            <h4 class="text-warning mb-0">{{ $pendingCount }}</h4>
          </div>
        </div>
      </div>
      <div class="col-6">
        <div class="card h-100">
          <div class="card-body">
            <div class="avatar mb-3">
              <div class="avatar-initial rounded bg-label-danger"><i class='mdi mdi-close-circle-outline mdi-24px'></i></div>
            </div>
            <h6 class="card-title mb-2">ردشده</h6>
            <h4 class="text-danger mb-0">{{ $rejectedCount }}</h4>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
 
<!-- review List Table -->
<div class="card">
  <div class="card-datatable table-responsive">
    <table class="datatables-review table">
      <thead class="table-light">
        <tr>
          <th>محصول</th>
          <th class="text-nowrap">نظردهنده</th>
          <th>نظر</th>
          <th>امتیاز</th>
          <th>تاریخ</th>
          <th class="text-nowrap">وضعیت</th>
          <th class="text-center">عملیات</th>
        </tr>
      </thead>
    </table>
  </div>
</div>
 
@endsection