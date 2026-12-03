@extends('admin.layouts.layoutMaster')

@php $editing = (bool) $box; @endphp

@section('title', ($editing ? 'ویرایش باکس هدیه' : 'ساخت باکس هدیه') . ' - پنل مدیریت')

@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه / باکس‌های هدیه /</span> {{ $editing ? 'ویرایش «' . $box->name . '»' : 'ساخت باکس جدید' }}
</h4>

@if (session('success'))
  <div class="alert alert-success alert-dismissible" role="alert">{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
@endif
@if (session('warning'))
  <div class="alert alert-warning alert-dismissible" role="alert">{{ session('warning') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
@endif

@if ($errors->any())
  <div class="alert alert-danger">
    <p class="mb-2 fw-bold">ذخیره نشد؛ لطفاً موارد زیر را اصلاح کنید:</p>
    <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
  </div>
@endif

<div class="row g-4">
  <div class="col-12 col-xl-8">
    <form method="POST" enctype="multipart/form-data"
          action="{{ $editing ? route('admin.ecommerce.gift-box.update', $box) : route('admin.ecommerce.gift-box.store') }}">
      @csrf
      @if ($editing) @method('PUT') @endif

      <div class="card mb-4">
        <div class="card-header"><h5 class="card-title m-0">مشخصات باکس</h5></div>
        <div class="card-body">
          <div class="row g-4">
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="gb-name" name="name" maxlength="120" required
                       value="{{ old('name', $box->name ?? '') }}" placeholder="مثال: باکس چوبی با ساتن">
                <label for="gb-name">نام باکس</label>
              </div>
            </div>

            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <textarea class="form-control" id="gb-desc" name="description" maxlength="500" style="height:90px"
                          placeholder="توضیح کوتاه">{{ old('description', $box->description ?? '') }}</textarea>
                <label for="gb-desc">توضیح کوتاه (اختیاری؛ زیر نام باکس نمایش داده می‌شود)</label>
              </div>
            </div>

            <div class="col-12 col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="text" inputmode="numeric" class="form-control" id="gb-price" name="price" required
                       value="{{ old('price', $box->price ?? '') }}" placeholder="0">
                <label for="gb-price">قیمت باکس (تومان)</label>
              </div>
              <p class="text-muted small mt-1">به قیمت «هر عدد» محصول اضافه می‌شود. برای باکس رایگان ۰ بگذارید. هر محصول می‌تواند قیمت اختصاصی هم داشته باشد (در فرم همان محصول).</p>
            </div>

            <div class="col-12 col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="text" inputmode="numeric" class="form-control" id="gb-cost" name="cost_price"
                       value="{{ old('cost_price', $box->cost_price ?? '') }}" placeholder="0">
                <label for="gb-cost">قیمت تمام‌شده‌ی باکس (اختیاری)</label>
              </div>
              <p class="text-muted small mt-1">فقط برای محاسبه‌ی سود در گزارش‌ها؛ هرگز به مشتری نمایش داده نمی‌شود.</p>
            </div>

            <div class="col-12 col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="text" inputmode="numeric" class="form-control" id="gb-sort" name="sort_order"
                       value="{{ old('sort_order', $box->sort_order ?? 0) }}">
                <label for="gb-sort">ترتیب نمایش (عدد کمتر = بالاتر)</label>
              </div>
            </div>

            <div class="col-12 col-md-6 d-flex align-items-center">
              <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" role="switch" id="gb-active" name="is_active" value="1"
                       @checked(old('is_active', $editing ? $box->is_active : true))>
                <label class="form-check-label" for="gb-active">باکس فعال باشد</label>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">عکس‌های باکس</h5>
          <p class="text-muted small mb-0 mt-1">حداکثر ۸ عکس. عکس اصلی در لیست انتخاب نمایش داده می‌شود و بقیه در پنجره‌ی «مشاهده تصاویر». عکس‌ها خودکار بهینه (WebP) می‌شوند.</p>
        </div>
        <div class="card-body">
          @if ($editing && $box->images->isNotEmpty())
            <div class="row g-3 mb-4">
              @foreach ($box->images as $image)
                <div class="col-6 col-md-4 col-lg-3">
                  <div class="border rounded p-2 h-100">
                    <div style="aspect-ratio:1/1;border-radius:8px;overflow:hidden;background:#f1f1f5">
                      <img src="{{ $image->thumb_url }}" alt="" style="width:100%;height:100%;object-fit:cover">
                    </div>
                    <div class="form-check mt-2">
                      <input class="form-check-input" type="radio" name="main_image" id="gb-main-{{ $image->id }}" value="{{ $image->id }}" @checked($loop->first)>
                      <label class="form-check-label small" for="gb-main-{{ $image->id }}">عکس اصلی</label>
                    </div>
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" name="delete_images[]" id="gb-del-{{ $image->id }}" value="{{ $image->id }}">
                      <label class="form-check-label small text-danger" for="gb-del-{{ $image->id }}">حذف</label>
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          @endif

          <label class="form-label" for="gb-images">افزودن عکس (می‌توانید چند عکس را با هم انتخاب کنید)</label>
          <input type="file" class="form-control" id="gb-images" name="images[]" accept="image/png,image/jpeg,image/webp" multiple>
          <p class="text-muted small mt-1">فرمت jpg / png / webp، حداکثر ۴ مگابایت برای هر عکس.</p>
        </div>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ $editing ? 'ذخیره‌ی تغییرات' : 'ساخت باکس' }}</button>
        <a href="{{ route('admin.ecommerce.gift-box.list') }}" class="btn btn-outline-secondary">بازگشت به لیست</a>
      </div>
    </form>
  </div>

  @if ($editing)
    <div class="col-12 col-xl-4">
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">اتصال به محصولات</h5>
          <p class="text-muted small mb-0 mt-1">اکنون به <b>{{ $box->products_count }}</b> محصول وصل است.</p>
        </div>
        <div class="card-body">
          <p class="small text-muted">برای وصل‌کردن به تک‌تک محصولات، از صفحه‌ی ویرایش همان محصول (بخش «باکس هدیه») استفاده کنید. برای اتصال گروهی، دسته‌ها را انتخاب کنید:</p>

          <form method="POST" action="{{ route('admin.ecommerce.gift-box.attach', $box) }}">
            @csrf
            <div class="border rounded p-3 mb-3" style="max-height:220px;overflow:auto">
              @forelse ($categories as $category)
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="categories[]" id="gb-cat-{{ $category->id }}" value="{{ $category->id }}">
                  <label class="form-check-label" for="gb-cat-{{ $category->id }}">
                    {{ $category->name }}
                    @if ($category->parent)<small class="text-muted">({{ $category->parent->name }})</small>@endif
                  </label>
                </div>
              @empty
                <p class="small text-muted mb-0">دسته‌ای وجود ندارد.</p>
              @endforelse
            </div>
            <button type="submit" class="btn btn-outline-primary w-100">وصل‌کردن به همه‌ی محصولات فروشگاه این دسته‌ها</button>
          </form>

          @if ($box->products_count > 0)
            <form method="POST" action="{{ route('admin.ecommerce.gift-box.detach-all', $box) }}" class="mt-3"
                  onsubmit="return confirm('باکس از همه‌ی محصولات جدا شود؟');">
              @csrf @method('DELETE')
              <button type="submit" class="btn btn-outline-danger w-100">جدا کردن از همه‌ی محصولات</button>
            </form>
          @endif
        </div>
      </div>
    </div>
  @endif
</div>
@endsection
