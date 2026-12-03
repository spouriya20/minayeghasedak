@extends('admin.layouts.layoutMaster')

@section('title', 'صفحه‌ی هدیه - پنل مدیریت')

@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> تنظیمات
</h4>

<div class="row g-4">

  @include('admin.apps.partials.settings-nav', ['active' => 'gift'])

  <div class="col-12 col-lg-8 pt-4 pt-lg-0">

    @if (session('success'))
      <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
      <div class="alert alert-danger">
        <p class="mb-2 fw-bold">ذخیره نشد؛ لطفاً موارد زیر را اصلاح کنید:</p>
        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
      </div>
    @endif

    <div class="alert alert-info d-flex" role="alert">
      <i class="mdi mdi-information-outline me-2"></i>
      <div>
        این متن‌ها مستقیم روی صفحه‌ی <span dir="ltr">/gift</span> و بخش «باکس هدیه» صفحه‌ی محصول اعمال می‌شود. فیلدی که خالی بماند، متن پیش‌فرض سایت نمایش داده می‌شود.
        باکس‌ها (قیمت و عکس) را از «فروشگاه ← باکس‌های هدیه» مدیریت کنید.
      </div>
    </div>

    <form method="POST" action="{{ route('admin.ecommerce.settings.gift.update') }}">
      @csrf

      <div class="card mb-4">
        <div class="card-header"><h5 class="card-title m-0">نمایش صفحه‌ی هدیه</h5></div>
        <div class="card-body">
          <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="page_enabled" name="page_enabled" value="1"
                   @checked(old('page_enabled', $values['page_enabled']) == '1')>
            <label class="form-check-label" for="page_enabled">صفحه‌ی هدیه و لینک آن در منو و فوتر فعال باشد</label>
          </div>
          <p class="text-muted small mt-2 mb-0">اگر خاموش شود، آدرس <span dir="ltr">/gift</span> «صفحه پیدا نشد» می‌دهد. باکس‌های صفحه‌ی محصول جداگانه با «فعال بودن باکس» و تیک هر محصول کنترل می‌شوند.</p>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header"><h5 class="card-title m-0">متن‌های صفحه‌ی هدیه و بخش باکس</h5></div>
        <div class="card-body">
          <div class="row g-4">
            @foreach ($fields as $key => [$label, $type, $max])
              <div class="col-12">
                <div class="form-floating form-floating-outline">
                  @if ($type === 'textarea')
                    <textarea class="form-control" id="{{ $key }}" name="{{ $key }}" maxlength="{{ $max }}" style="height:110px">{{ old($key, $values[$key]) }}</textarea>
                  @else
                    <input type="text" class="form-control" id="{{ $key }}" name="{{ $key }}" maxlength="{{ $max }}" value="{{ old($key, $values[$key]) }}">
                  @endif
                  <label for="{{ $key }}">{{ $label }}</label>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>

      <button type="submit" class="btn btn-primary mb-4">ذخیره‌ی تنظیمات</button>
    </form>

    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <h5 class="card-title m-0">محصولات هدیه ({{ $giftProducts->count() }})</h5>
          <p class="text-muted small mb-0 mt-1">محصول هدیه یک محصول جدید و مستقل است (عکس و قیمت خودش) که همراه باکس فروخته می‌شود.</p>
        </div>
        <a href="{{ route('admin.ecommerce.product.add', ['type' => 'gift']) }}" class="btn btn-primary">
          <i class="mdi mdi-plus me-1"></i> ساخت محصول هدیه جدید
        </a>
      </div>
      <div class="card-body">
        @forelse ($giftProducts as $p)
          <div class="d-flex justify-content-between align-items-center border-bottom py-2">
            <div>
              <span class="fw-medium">{{ $p->name }}</span>
              @if ($p->status !== 'active')<span class="badge bg-label-secondary ms-2">غیرفعال</span>@endif
              @if ($p->show_in_shop)<span class="badge bg-label-info ms-2">در فروشگاه هم نمایش داده می‌شود</span>@endif
            </div>
            <a href="{{ route('admin.ecommerce.product.edit', $p) }}" class="btn btn-sm btn-outline-primary">ویرایش</a>
          </div>
        @empty
          <p class="text-muted mb-0">هنوز محصول هدیه‌ای نساخته‌اید.</p>
        @endforelse
      </div>
    </div>
  </div>
</div>
@endsection
