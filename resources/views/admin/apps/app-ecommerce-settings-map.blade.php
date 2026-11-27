@extends('admin.layouts.layoutMaster')
 
@section('title', 'موقعیت روی نقشه - پنل مدیریت')
 
@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">تنظیمات /</span> موقعیت روی نقشه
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
 
<div class="row">
  <div class="col-12 col-lg-8">
    <div class="card mb-4">
      <div class="card-header">
        <h5 class="card-title m-0">لینک نقشه</h5>
        <p class="text-muted small mb-0 mt-1">
          این لینک پشت دکمه‌ی «مشاهده روی نقشه» در صفحه‌ی «تماس با ما» و پشت نشانی در فوتر سایت قرار می‌گیرد.
        </p>
      </div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.ecommerce.settings.map.update') }}" class="d-flex flex-column gap-3">
          @csrf
 
          <div class="form-floating form-floating-outline">
            <input type="text" class="form-control" id="store_map_url" name="store_map_url" maxlength="500" dir="ltr"
                   value="{{ old('store_map_url', $mapUrl) }}" placeholder="https://maps.app.goo.gl/...">
            <label for="store_map_url">لینک نقشه (https://...)</label>
          </div>
 
          <div class="form-text">
            در گوگل‌مپ، نشان یا بلد محل فروشگاه را پیدا کنید، «اشتراک‌گذاری» را بزنید، «کپی لینک» را انتخاب کنید و اینجا بچسبانید.
            اگر این کادر خالی بماند، متن نشانی فروشگاه
            @if ($address !== '')
              («{{ $address }}»)
            @endif
            در گوگل‌مپ جستجو می‌شود.
          </div>
 
          @if ($mapUrl !== '')
            <div><a href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm">آزمایش لینک فعلی</a></div>
          @endif
 
          <div>
            <button type="submit" class="btn btn-primary">ذخیره</button>
          </div>
        </form>
      </div>
    </div>
 
    <div class="alert alert-secondary">
      نشانی متنی و تلفن و ایمیل را از
      <a href="{{ route('admin.ecommerce.settings.details') }}" class="alert-link">تنظیمات ← اطلاعات فروشگاه</a>
      تغییر دهید.
    </div>
  </div>
</div>
@endsection
