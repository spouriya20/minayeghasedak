@extends('admin.layouts.layoutMaster')
 
@section('title', 'پیشنهاد ویژه (صفحه اصلی) - پنل مدیریت')
 
@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">صفحه اصلی /</span> پیشنهاد ویژه
</h4>
 
@if (session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif
 
@if ($errors->any())
  <div class="alert alert-danger">
    <ul class="mb-0">
      @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif
 
<div class="alert alert-info">
  این بخش خودکار همه‌ی محصولات <b>دارای تخفیف فعال</b> را نشان می‌دهد؛ دیگر لازم نیست دستی انتخاب کنید.
  تخفیف را از «لیست محصولات» (دکمه‌ی برچسب) یا فرم ویرایش محصول بگذارید.
  وقتی هیچ محصول تخفیف‌داری نباشد (یا زمان پایان‌شان برسد)، این بخش خودکار از صفحه‌ی اصلی محو می‌شود.
</div>
 
<div class="row g-4 mb-4">
  <!-- روشن / خاموش -->
  <div class="col-12 col-lg-6">
    <div class="card h-100">
      <div class="card-header"><h5 class="card-title m-0">نمایش در صفحه‌ی اصلی</h5></div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.ecommerce.homepage.special-offer.ends-at') }}" class="d-flex flex-column gap-3">
          @csrf
          <input type="hidden" name="action" value="enabled">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="enabled" name="enabled" value="1" {{ $enabled ? 'checked' : '' }}>
            <label class="form-check-label" for="enabled">بخش «پیشنهاد ویژه» در صفحه‌ی اصلی نمایش داده شود</label>
          </div>
          <div><button type="submit" class="btn btn-primary">ذخیره</button></div>
        </form>
      </div>
    </div>
  </div>
 
  <!-- زمان پایان گروهی -->
  <div class="col-12 col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title m-0">زمان پایان (همه‌ی تخفیف‌های فعال)</h5>
        <p class="text-muted small mb-0 mt-1">
          تایمر صفحه‌ی اصلی به نزدیک‌ترین پایان تخفیف می‌شمارد. پایان هر محصول را جدا هم می‌شود تنظیم کرد.
        </p>
      </div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.ecommerce.homepage.special-offer.ends-at') }}" class="row g-3 align-items-end">
          @csrf
          <input type="hidden" name="action" value="ends_at">
          <div class="col-12 col-md-8">
            <div class="form-floating form-floating-outline">
              <input type="datetime-local" class="form-control" id="ends_at" name="ends_at" value="{{ old('ends_at') }}">
              <label for="ends_at">تاریخ و ساعت پایان (به وقت ایران)</label>
            </div>
          </div>
          <div class="col-12 col-md-4"><button type="submit" class="btn btn-primary w-100">ثبت برای همه</button></div>
        </form>
 
        <form method="POST" action="{{ route('admin.ecommerce.homepage.special-offer.ends-at') }}" class="mt-3"
              onsubmit="return confirm('زمان پایان از همه‌ی تخفیف‌های فعال برداشته شود؟');">
          @csrf
          <input type="hidden" name="action" value="clear">
          <button type="submit" class="btn btn-outline-secondary btn-sm">برداشتن زمان پایان از همه</button>
        </form>
      </div>
    </div>
  </div>
</div>
 
<!-- محصولات تخفیف‌دار فعال -->
<div class="card mb-4">
  <div class="card-header"><h5 class="card-title m-0">محصولات دارای تخفیف فعال ({{ $onSale->count() }})</h5></div>
  <div class="card-body">
    @forelse ($onSale as $product)
      @php $image = $product->images->first(); @endphp
      <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
          @if ($image)
            <img src="{{ $image->thumb_url }}" alt="{{ $product->name }}" style="width:44px;height:44px;object-fit:cover;border-radius:6px;">
          @endif
          <div>
            <p class="mb-0 fw-medium small">{{ $product->name }}</p>
            <small class="text-muted">
              <del>{{ number_format($product->price) }}</del>
              <span class="text-success fw-bold">{{ number_format($product->final_price) }}</span> تومان
              <span class="badge bg-label-danger">{{ $product->discount_percent }}٪</span>
              @if ($product->sale_ends_at_fa) · تا {{ $product->sale_ends_at_fa }} @else · بدون پایان @endif
              @if (! $product->in_stock) · <span class="text-danger">ناموجود (در صفحه‌ی اصلی نمایش داده نمی‌شود)</span> @endif
              @if ($product->status !== 'active') · <span class="text-danger">غیرفعال</span> @endif
            </small>
          </div>
        </div>
        <a href="{{ route('admin.ecommerce.product.edit', $product->id) }}#discount-card" class="btn btn-sm btn-outline-primary">ویرایش تخفیف</a>
      </div>
    @empty
      <p class="text-muted mb-0">فعلاً هیچ محصولی تخفیف فعال ندارد؛ پس بخش «پیشنهاد ویژه» در صفحه‌ی اصلی نمایش داده نمی‌شود.</p>
    @endforelse
  </div>
</div>
 
@if ($expired->isNotEmpty())
  <div class="card mb-4">
    <div class="card-header">
      <h5 class="card-title m-0">تخفیف‌های پایان‌یافته ({{ $expired->count() }})</h5>
      <p class="text-muted small mb-0 mt-1">قیمت این محصولات به حالت عادی برگشته. برای فعال‌کردن دوباره، پایان تازه بگذارید.</p>
    </div>
    <div class="card-body">
      @foreach ($expired as $product)
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="small">{{ $product->name }}</span>
          <a href="{{ route('admin.ecommerce.product.edit', $product->id) }}#discount-card" class="btn btn-sm btn-outline-secondary">ویرایش</a>
        </div>
      @endforeach
    </div>
  </div>
@endif
@endsection
