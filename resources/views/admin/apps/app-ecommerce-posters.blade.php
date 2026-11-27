@extends('admin.layouts.layoutMaster')
 
@section('title', 'پوسترها - پنل مدیریت')
 
@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> پوسترها
</h4>
 
@if (session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif
 
<div class="alert alert-info">
  برای هر جایگاه یک عکس انتخاب کنید. عکس با هر اندازه‌ای قبول است؛ خودکار به اندازه‌ی کادر همان جایگاه درمی‌آید
  (بدون کشیدگی و بدون بریدن). اگر عکس را دقیقاً با «اندازه‌ی پیشنهادی» آماده کنید، هیچ حاشیه‌ی اضافه‌ای ساخته نمی‌شود.
  حذف پوستر، جایگاه را به حالت پیش‌فرض برمی‌گرداند.
</div>
 
<div class="row g-4">
  @foreach ($slots as $slot => $def)
    @php
        $poster = $posters->get($slot);
        $isThis = old('_slot') === $slot;
        $active = $isThis ? (bool) old('is_active') : ($poster ? (bool) $poster->is_active : true);
    @endphp
 
    <div class="col-12 col-xl-6">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="card-title m-0">{{ $def['label'] }}</h5>
          <p class="text-muted small mb-0 mt-1">{{ $def['hint'] }}</p>
          <p class="small mb-0 mt-1">اندازه‌ی پیشنهادی: <span dir="ltr" class="fw-bold">{{ $def['w'] }} × {{ $def['h'] }}</span> پیکسل</p>
        </div>
 
        <div class="card-body">
          @if ($isThis && $errors->any())
            <div class="alert alert-danger py-2">
              <ul class="mb-0">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif
 
          <form method="POST" action="{{ route('admin.ecommerce.poster.update', $slot) }}" enctype="multipart/form-data" class="d-flex flex-column gap-3">
            @csrf
            <input type="hidden" name="_slot" value="{{ $slot }}">
 
            <div style="width:180px; aspect-ratio: {{ $def['w'] }} / {{ $def['h'] }}; overflow:hidden; border-radius:12px; background:#f1f1f5;" class="d-flex align-items-center justify-content-center">
              @if ($poster)
                <img src="{{ $poster->url }}" alt="{{ $poster->title }}" style="width:100%;height:100%;object-fit:cover;">
              @else
                <span class="text-muted small text-center px-2">پوستری گذاشته نشده</span>
              @endif
            </div>
 
            <div>
              <label class="form-label" for="image-{{ $slot }}">{{ $poster ? 'عکس جدید (اختیاری؛ جایگزین عکس فعلی می‌شود)' : 'عکس پوستر' }}</label>
              <input type="file" class="form-control" id="image-{{ $slot }}" name="image" accept="image/png,image/jpeg,image/webp">
              <div class="form-text">jpg، png یا webp؛ حداکثر ۳ مگابایت.</div>
            </div>
 
            <div class="form-floating form-floating-outline">
              <input type="text" class="form-control" id="title-{{ $slot }}" name="title" maxlength="120"
                     value="{{ $isThis ? old('title') : ($poster ? $poster->title : '') }}" placeholder="توضیح عکس">
              <label for="title-{{ $slot }}">توضیح عکس (برای گوگل و نابینایان)</label>
            </div>
 
            @if (str_starts_with($slot, 'home_'))
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="link-{{ $slot }}" name="link" maxlength="500" dir="ltr"
                       value="{{ $isThis ? old('link') : ($poster ? $poster->link : '') }}" placeholder="/shop">
                <label for="link-{{ $slot }}">لینک (اختیاری؛ مثل /shop یا https://...)</label>
              </div>
            @endif
 
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" id="active-{{ $slot }}" name="is_active" value="1" {{ $active ? 'checked' : '' }}>
              <label class="form-check-label" for="active-{{ $slot }}">نمایش داده شود</label>
            </div>
 
            <div>
              <button type="submit" class="btn btn-primary">ذخیره</button>
            </div>
          </form>
 
          @if ($poster)
            <form method="POST" action="{{ route('admin.ecommerce.poster.destroy', $slot) }}" class="mt-3"
                  onsubmit="return confirm('این پوستر حذف شود؟');">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-outline-danger btn-sm">حذف پوستر</button>
            </form>
          @endif
        </div>
      </div>
    </div>
  @endforeach
</div>
@endsection
