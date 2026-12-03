@extends('admin.layouts.layoutMaster')

@section('title', 'باکس‌های هدیه - پنل مدیریت')

@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> باکس‌های هدیه
</h4>

@if (session('success'))
  <div class="alert alert-success alert-dismissible" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
@endif

<div class="alert alert-info d-flex" role="alert">
  <i class="mdi mdi-information-outline me-2"></i>
  <div>
    باکس هدیه جداگانه فروخته نمی‌شود؛ فقط روی صفحه‌ی هر محصول (که باکس برایش فعال باشد) انتخاب می‌شود و قیمتش به قیمت هر عدد آن محصول اضافه می‌شود.
    هر باکس را یک بار اینجا بسازید و بعد از صفحه‌ی ویرایش باکس (اتصال به یک دسته) یا از فرم هر محصول به محصولات وصل کنید.
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="card-title m-0">همه‌ی باکس‌ها ({{ $boxes->count() }})</h5>
    <a href="{{ route('admin.ecommerce.gift-box.create') }}" class="btn btn-primary">
      <i class="mdi mdi-plus me-1"></i> ساخت باکس جدید
    </a>
  </div>

  <div class="table-responsive">
    <table class="table align-middle">
      <thead class="table-light">
        <tr>
          <th>باکس</th>
          <th>قیمت</th>
          <th>قیمت تمام‌شده</th>
          <th>محصولات متصل</th>
          <th>وضعیت</th>
          <th class="text-center">عملیات</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($boxes as $box)
          @php $first = $box->images->first(); @endphp
          <tr>
            <td>
              <div class="d-flex align-items-center gap-3">
                <div style="width:52px;height:52px;border-radius:10px;overflow:hidden;background:#f1f1f5;flex:none" class="d-flex align-items-center justify-content-center">
                  @if ($first)
                    <img src="{{ $first->thumb_url }}" alt="{{ $box->name }}" style="width:100%;height:100%;object-fit:cover">
                  @else
                    <i class="mdi mdi-gift-outline text-muted"></i>
                  @endif
                </div>
                <div>
                  <span class="fw-medium d-block">{{ $box->name }}</span>
                  <small class="text-muted">{{ $box->images->count() }} عکس</small>
                </div>
              </div>
            </td>
            <td>{{ $box->price > 0 ? number_format($box->price) . ' تومان' : 'رایگان' }}</td>
            <td class="text-muted">{{ $box->cost_price > 0 ? number_format($box->cost_price) . ' تومان' : '—' }}</td>
            <td>{{ $box->products_count }} محصول</td>
            <td>
              <form method="POST" action="{{ route('admin.ecommerce.gift-box.toggle', $box) }}">
                @csrf @method('PATCH')
                <button type="submit" class="btn btn-sm {{ $box->is_active ? 'btn-label-success' : 'btn-label-secondary' }}">
                  {{ $box->is_active ? 'فعال' : 'غیرفعال' }}
                </button>
              </form>
            </td>
            <td class="text-center text-nowrap">
              <a href="{{ route('admin.ecommerce.gift-box.edit', $box) }}" class="btn btn-sm btn-outline-primary">ویرایش</a>
              <form method="POST" action="{{ route('admin.ecommerce.gift-box.destroy', $box) }}" class="d-inline"
                    onsubmit="return confirm('این باکس حذف شود؟ از همه‌ی محصولات و سبدهای باز برداشته می‌شود. فاکتورهای قبلی تغییری نمی‌کنند.');">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger">حذف</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center text-muted py-5">هنوز باکسی نساخته‌اید. «ساخت باکس جدید» را بزنید.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
