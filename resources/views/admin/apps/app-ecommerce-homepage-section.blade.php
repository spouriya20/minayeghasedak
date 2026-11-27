@extends('admin.layouts.layoutMaster')
 
@section('title', $label . ' (صفحه اصلی) - پنل مدیریت')
 
@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">صفحه اصلی /</span> {{ $label }}
</h4>
 
@if (session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif
 
@if ($section === 'special_offer')
  <!-- تنظیم زمان پایان -->
  <div class="card mb-4">
    <div class="card-header">
      <h5 class="card-title m-0">زمان پایان پیشنهاد</h5>
    </div>
    <div class="card-body">
      <form method="POST" action="{{ route('admin.ecommerce.homepage.special-offer.ends-at') }}" class="row g-3 align-items-end">
        @csrf
        <div class="col-12 col-md-6">
          <div class="form-floating form-floating-outline">
            <input type="datetime-local" class="form-control" id="ends_at" name="ends_at"
                   value="{{ $endsAt ? \Carbon\Carbon::parse($endsAt)->format('Y-m-d\TH:i') : '' }}">
            <label for="ends_at">تاریخ و ساعت پایان</label>
          </div>
        </div>
        <div class="col-12 col-md-3">
          <button type="submit" class="btn btn-primary">ذخیره زمان</button>
        </div>
      </form>
    </div>
  </div>
@endif
 
<div class="row">
 
  <!-- پیشنهاد خودکار -->
  <div class="col-12 col-lg-4">
    <div class="card mb-4">
      <div class="card-header">
        <h5 class="card-title m-0">پیشنهاد خودکار</h5>
        <p class="text-muted small mb-0 mt-1">
          اگه هیچی دستی انتخاب نکنی، این‌ها به‌صورت خودکار توی صفحه اصلی نمایش داده می‌شن.
        </p>
      </div>
      <div class="card-body" style="max-height:480px; overflow-y:auto;">
        @forelse ($suggestedProducts as $product)
          @php $image = $product->images->first(); @endphp
          <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom">
            <div class="d-flex align-items-center gap-3">
              <img src="{{ $image ? $image->url : 'https://placehold.co/60x60?text=' . urlencode($product->name) }}"
                   alt="{{ $product->name }}" style="width:44px;height:44px;object-fit:cover;border-radius:6px;">
              <div>
                <p class="mb-0 fw-medium small">{{ $product->name }}</p>
                <small class="text-muted">{{ number_format($product->price) }} تومان</small>
              </div>
            </div>
            <form method="POST" action="{{ route('admin.ecommerce.homepage.add') }}">
              @csrf
              <input type="hidden" name="section" value="{{ $section }}">
              <input type="hidden" name="product_id" value="{{ $product->id }}">
              <button type="submit" class="btn btn-sm btn-icon" title="افزودن به انتخاب دستی">
                <i class="mdi mdi-plus-circle-outline text-success"></i>
              </button>
            </form>
          </div>
        @empty
          <p class="text-muted mb-0">فعلاً پیشنهادی موجود نیست.</p>
        @endforelse
      </div>
    </div>
  </div>
 
  <!-- انتخاب‌های دستی فعلی -->
  <div class="col-12 col-lg-4">
    <div class="card mb-4">
      <div class="card-header">
        <h5 class="card-title m-0">انتخاب‌های دستی من ({{ $picks->count() }})</h5>
        <p class="text-muted small mb-0 mt-1">
          اگه اینجا محصولی باشه، به‌جای پیشنهاد خودکار همین‌ها نشون داده می‌شن.
        </p>
      </div>
      <div class="card-body" style="max-height:480px; overflow-y:auto;">
        @forelse ($picks as $pick)
          @php $product = $pick->product; @endphp
          @if ($product)
            @php $image = $product->images->first(); @endphp
            <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom">
              <div class="d-flex align-items-center gap-3">
                <img src="{{ $image ? $image->url : 'https://placehold.co/60x60?text=' . urlencode($product->name) }}"
                     alt="{{ $product->name }}" style="width:44px;height:44px;object-fit:cover;border-radius:6px;">
                <div>
                  <p class="mb-0 fw-medium small">{{ $product->name }}</p>
                  <small class="text-muted">{{ number_format($product->price) }} تومان</small>
                </div>
              </div>
              <form method="POST" action="{{ route('admin.ecommerce.homepage.remove', $pick->id) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-icon" title="حذف از انتخاب دستی">
                  <i class="mdi mdi-close text-danger"></i>
                </button>
              </form>
            </div>
          @endif
        @empty
          <p class="text-muted mb-0">هنوز چیزی دستی انتخاب نکردی.</p>
        @endforelse
      </div>
    </div>
  </div>
 
  <!-- افزودن از کل محصولات - دسته‌بندی‌شده -->
  <div class="col-12 col-lg-4">
    <div class="card mb-4">
      <div class="card-header">
        <h5 class="card-title m-0">افزودن از کل محصولات سایت</h5>
        <input type="text" id="product-search-input" class="form-control form-control-sm mt-2"
               placeholder="جستجوی نام محصول...">
      </div>
      <div class="card-body p-0">
 
        <!-- تب دسته‌بندی‌ها -->
        <ul class="nav nav-tabs px-3 pt-3" role="tablist">
          @foreach ($categorizedProducts as $index => $group)
            <li class="nav-item">
              <button class="nav-link {{ $index === 0 ? 'active' : '' }}"
                      data-bs-toggle="tab"
                      data-bs-target="#cat-tab-{{ $group['category']->id }}"
                      type="button">
                {{ $group['category']->name }}
                <span class="badge bg-label-secondary ms-1">{{ $group['products']->count() }}</span>
              </button>
            </li>
          @endforeach
        </ul>
 
        <div class="tab-content" style="max-height:440px; overflow-y:auto;">
          @foreach ($categorizedProducts as $index => $group)
            <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }} p-3"
                 id="cat-tab-{{ $group['category']->id }}">
 
              @forelse ($group['products'] as $product)
                @php $image = $product->images->first(); @endphp
                <div class="product-search-row d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom"
                     data-name="{{ $product->name }}">
                  <div class="d-flex align-items-center gap-3">
                    <img src="{{ $image ? $image->url : 'https://placehold.co/60x60?text=' . urlencode($product->name) }}"
                         alt="{{ $product->name }}" style="width:44px;height:44px;object-fit:cover;border-radius:6px;">
                    <div>
                      <p class="mb-0 fw-medium small">{{ $product->name }}</p>
                      <small class="text-muted">{{ number_format($product->price) }} تومان</small>
                    </div>
                  </div>
                  <form method="POST" action="{{ route('admin.ecommerce.homepage.add') }}">
                    @csrf
                    <input type="hidden" name="section" value="{{ $section }}">
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <button type="submit" class="btn btn-sm btn-outline-primary">افزودن</button>
                  </form>
                </div>
              @empty
                <p class="text-muted mb-0">محصولی توی این دسته نمونده.</p>
              @endforelse
 
            </div>
          @endforeach
        </div>
 
      </div>
    </div>
  </div>
 
</div>
 
<script>
document.addEventListener('DOMContentLoaded', function () {
  const searchInput = document.getElementById('product-search-input');
  if (!searchInput) return;
 
  searchInput.addEventListener('input', function () {
    const query = this.value.trim();
    document.querySelectorAll('.product-search-row').forEach(function (row) {
      const name = row.dataset.name || '';
      const match = query === '' || name.indexOf(query) !== -1;
      row.style.display = match ? '' : 'none';
    });
  });
});
</script>
@endsection
 