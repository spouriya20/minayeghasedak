@extends('admin.layouts.layoutMaster')
 
@section('title', 'تنظیمات فوتر سایت - پنل مدیریت')
 
@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> تنظیمات
</h4>
 
<div class="row g-4">
 
  <!-- Navigation -->
  <div class="col-12 col-lg-4">
    <div class="d-flex justify-content-between flex-column mb-3 mb-md-0">
      <ul class="nav nav-align-left nav-pills flex-column">
        <li class="nav-item mb-1">
          <a class="nav-link" href="{{ route('admin.ecommerce.settings.details') }}">
            <i class="mdi mdi-storefront-outline me-2"></i>
            <span class="align-middle">اطلاعات فروشگاه</span>
          </a>
        </li>
        <li class="nav-item mb-1">
          <a class="nav-link" href="{{ route('admin.ecommerce.settings.about') }}">
            <i class="mdi mdi-information-outline me-2"></i>
            <span class="align-middle">صفحه‌ی درباره ما</span>
          </a>
        </li>
        <li class="nav-item mb-1">
          <a class="nav-link" href="{{ route('admin.ecommerce.settings.contact') }}">
            <i class="mdi mdi-phone-outline me-2"></i>
            <span class="align-middle">صفحه‌ی تماس با ما</span>
          </a>
        </li>
        <li class="nav-item mb-1">
          <a class="nav-link" href="{{ route('admin.ecommerce.settings.rule') }}">
            <i class="mdi mdi-file-document-outline me-2"></i>
            <span class="align-middle">صفحه‌ی قوانین خرید</span>
          </a>
        </li>
        <li class="nav-item mb-1">
          <a class="nav-link active" href="javascript:void(0);">
            <i class="mdi mdi-page-layout-footer me-2"></i>
            <span class="align-middle">فوتر سایت</span>
          </a>
        </li>
        <li class="nav-item mb-1">
          <a class="nav-link" href="{{ route('admin.ecommerce.settings.payments') }}">
            <i class="mdi mdi-credit-card-outline me-2"></i>
            <span class="align-middle">پرداخت‌ها</span>
          </a>
        </li>
        <li class="nav-item mb-1">
          <a class="nav-link" href="{{ route('admin.ecommerce.settings.checkout') }}">
            <i class="mdi mdi-cart-outline me-2"></i>
            <span class="align-middle">تسویه حساب</span>
          </a>
        </li>
        <li class="nav-item mb-1">
          <a class="nav-link" href="{{ route('admin.ecommerce.settings.shipping') }}">
            <i class="mdi mdi-package-variant-closed me-2"></i>
            <span class="align-middle">ارسال و تحویل</span>
          </a>
        </li>
        <li class="nav-item mb-1">
          <a class="nav-link" href="{{ route('admin.ecommerce.settings.locations') }}">
            <i class="mdi mdi-map-marker-outline me-2"></i>
            <span class="align-middle">مکان‌ها</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="{{ route('admin.ecommerce.settings.notifications') }}">
            <i class="mdi mdi-bell-outline me-2"></i>
            <span class="align-middle">اعلان‌ها</span>
          </a>
        </li>
      </ul>
    </div>
  </div>
  <!-- /Navigation -->
 
  <!-- Options -->
  <div class="col-12 col-lg-8 pt-4 pt-lg-0">
 
    @if (session('success'))
      <div class="alert alert-success d-flex justify-content-between align-items-center">
        <span>{{ session('success') }}</span>
        <a href="{{ route('home') }}" target="_blank" class="alert-link">مشاهده‌ی سایت</a>
      </div>
    @endif
 
    @if ($errors->any())
      <div class="alert alert-danger">
        <p class="mb-2 fw-bold">ذخیره نشد؛ لطفاً موارد زیر را اصلاح کنید:</p>
        <ul class="mb-0">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif
 
    <div class="alert alert-info">
      لوگو، متن معرفی، تلفن، ایمیل، آدرس، شبکه‌های اجتماعی و عکس مجوزها هنوز از
      <a href="{{ route('admin.ecommerce.settings.details') }}" class="alert-link">اطلاعات فروشگاه</a>
      خوانده می‌شود؛ این صفحه فقط دو بخش جدید فوتر را تنظیم می‌کند.
    </div>
 
    <form method="POST" action="{{ route('admin.ecommerce.settings.footer.update') }}">
      @csrf
 
      <!-- اینماد -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">نماد اعتماد الکترونیکی (اینماد)</h5>
          <p class="text-muted small mb-0 mt-1">
            لینک یا کدی که سایت enamad.ir برای دامنه‌ی شما ساخته را اینجا بگذارید تا نماد واقعی (قابل کلیک و استعلام) در فوتر نمایش داده شود.
          </p>
        </div>
        <div class="card-body">
          <div class="form-floating form-floating-outline">
            <textarea class="form-control" id="enamad_input" name="enamad_input" dir="ltr"
                      style="height:130px; text-align:left" maxlength="2000"
                      placeholder="https://trustseal.enamad.ir/?id=123456&Code=AbCdEf123456">{{ old('enamad_input', $footer['enamad_input']) }}</textarea>
            <label for="enamad_input">لینک یا کد اینماد</label>
          </div>
          <div class="form-text">
            هر کدام را بزنید قبول است: یا فقط لینک
            <span dir="ltr" class="d-inline-block">https://trustseal.enamad.ir/?id=...&amp;Code=...</span>
            یا همان کد HTML کاملی که اینماد می‌دهد (با تگ‌های a و img). فقط شماره‌ی id و مقدار Code از آن برداشته می‌شود.
            خالی بگذارید تا نماد اینماد نمایش داده نشود (به‌جایش عکس مجوز اول از «اطلاعات فروشگاه» نمایش داده می‌شود).
          </div>
 
          @if ($enamad)
            <div class="mt-4 d-flex align-items-center gap-3">
              <span class="text-success"><i class="mdi mdi-check-circle-outline"></i> لینک اینماد شناخته شد</span>
              <a href="{{ $enamad['link'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">باز کردن صفحه‌ی استعلام</a>
            </div>
            <div class="form-text">
              اینماد تصویر نماد را فقط روی دامنه‌ی ثبت‌شده‌ی شما نشان می‌دهد؛ روی سیستم خودتان (127.0.0.1) به‌جای تصویر
              نوشته‌ی «نماد اعتماد الکترونیکی» دیده می‌شود، و روی سرور واقعی تصویر اصلی می‌آید.
            </div>
          @endif
        </div>
      </div>
 
      <!-- طراح سایت -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">معرفی طراح سایت</h5>
          <p class="text-muted small mb-0 mt-1">
            در نوار پایین فوتر، کنار حق کپی‌رایت نمایش داده می‌شود. اگر نام را خالی بگذارید، این بخش اصلاً نمایش داده نمی‌شود.
          </p>
        </div>
        <div class="card-body">
          <div class="row g-4">
            <div class="col-12 col-md-4">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="designer_label" name="designer_label" maxlength="60"
                       value="{{ old('designer_label', $footer['designer_label']) }}" placeholder="طراحی و توسعه">
                <label for="designer_label">متن قبل از نام</label>
              </div>
            </div>
 
            <div class="col-12 col-md-8">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="designer_name" name="designer_name" maxlength="80"
                       value="{{ old('designer_name', $footer['designer_name']) }}" placeholder="نام طراح">
                <label for="designer_name">نام طراح یا تیم طراحی</label>
              </div>
            </div>
 
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="designer_url" name="designer_url" maxlength="200" dir="ltr"
                       style="text-align:left"
                       value="{{ old('designer_url', $footer['designer_url']) }}" placeholder="@myid">
                <label for="designer_url">لینک طراح (اختیاری)</label>
              </div>
              <div class="form-text">
                آیدی تلگرام مثل
                <span dir="ltr" class="d-inline-block">@myid</span>
                یا لینک
                <span dir="ltr" class="d-inline-block">https://t.me/myid</span>
                یا هر آدرسی که با https شروع شود. خالی بگذارید تا نام بدون لینک نمایش داده شود.
              </div>
            </div>
          </div>
        </div>
      </div>
 
      <div class="d-flex justify-content-end gap-3">
        <a href="{{ route('home') }}" target="_blank" class="btn btn-outline-secondary">مشاهده‌ی سایت</a>
        <button type="submit" class="btn btn-primary">ذخیره</button>
      </div>
    </form>
  </div>
  <!-- /Options-->
</div>
@endsection
 