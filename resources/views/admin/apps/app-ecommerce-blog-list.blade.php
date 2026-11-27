@extends('admin.layouts.layoutMaster')
 
@section('title', 'مدیریت مقالات - پنل مدیریت')
 
@section('vendor-style')
<link rel="stylesheet" href="{{asset('admin-assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css')}}" />
<link rel="stylesheet" href="{{asset('admin-assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css')}}" />
@endsection
 
@section('vendor-script')
<script src="{{asset('admin-assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js')}}"></script>
@endsection
 
@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">بلاگ /</span> مدیریت مقالات
</h4>
 
@if (session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif
 
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="card-title m-0">لیست مقالات</h5>
    <a href="{{ route('admin.ecommerce.blog.add') }}" class="btn btn-primary">
      <i class="mdi mdi-plus me-1"></i>
      افزودن مقاله جدید
    </a>
  </div>
  <div class="table-responsive">
    <table class="table datatables-blog">
      <thead class="table-light">
        <tr>
          <th></th>
          <th>تصویر</th>
          <th>عنوان</th>
          <th>دسته</th>
          <th>وضعیت</th>
          <th>تاریخ انتشار</th>
          <th>عملیات</th>
        </tr>
      </thead>
    </table>
  </div>
</div>
 
<script>
document.addEventListener('DOMContentLoaded', function () {
  const table = $('.datatables-blog').DataTable({
    ajax: '{{ route("admin.ecommerce.blog.list.data") }}',
    dom: 't<"d-flex justify-content-between align-items-center px-3 pb-3"ip>',
    columns: [
      { data: 'id', visible: false },
      {
        data: 'image',
        orderable: false,
        render: function (data) {
          return data
            ? `<img src="${data}" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:6px;">`
            : `<div class="avatar avatar-sm"><div class="avatar-initial bg-label-secondary rounded"><i class="mdi mdi-image-off"></i></div></div>`;
        }
      },
      { data: 'title' },
      { data: 'category' },
      {
        data: 'is_published',
        render: function (data) {
          return data
            ? '<span class="badge rounded-pill bg-label-success">منتشر شده</span>'
            : '<span class="badge rounded-pill bg-label-secondary">پیش‌نویس</span>';
        }
      },
      { data: 'published_at' },
      {
        data: 'id',
        orderable: false,
        render: function (id) {
          return `
            <a href="/admin/ecommerce/blog/edit/${id}" class="btn btn-sm btn-icon">
              <i class="mdi mdi-pencil-outline"></i>
            </a>
            <button type="button" class="btn btn-sm btn-icon delete-post-btn" data-id="${id}">
              <i class="mdi mdi-delete-outline text-danger"></i>
            </button>
          `;
        }
      }
    ],
    order: [[0, 'desc']],
    language: {
      search: 'جستجو:',
      paginate: { next: 'بعدی', previous: 'قبلی' },
      info: 'نمایش _START_ تا _END_ از _TOTAL_ مقاله',
      zeroRecords: 'مقاله‌ای پیدا نشد',
      emptyTable: 'هنوز مقاله‌ای اضافه نشده'
    }
  });
 
  $('.datatables-blog tbody').on('click', '.delete-post-btn', function () {
    const id = $(this).data('id');
    if (!confirm('مطمئنی می‌خوای این مقاله رو حذف کنی؟')) return;
 
    fetch(`/admin/ecommerce/blog/delete/${id}`, {
      method: 'DELETE',
      headers: {
        'X-CSRF-TOKEN': '{{ csrf_token() }}',
        'Accept': 'application/json'
      }
    })
    .then(res => res.json())
    .then(() => table.ajax.reload());
  });
});
</script>
@endsection