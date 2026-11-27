@extends('admin.layouts.layoutMaster')
 
@section('title', 'تنظیمات صفحه‌ی قوانین خرید - پنل مدیریت')
 
@section('content')
@php
    // اگر ذخیره به‌خاطر خطای اعتبارسنجی رد شده باشد، مقدارها از old() می‌آیند (تا چیزی که تایپ کرده‌اید نپرد)؛
    // وگرنه از مقدار فعلی صفحه. چک‌باکس‌ها خاص‌اند: تیک‌نخورده اصلاً ارسال نمی‌شود،
    // پس باید جدا حساب شوند تا بعد از خطا دوباره تیک نخورند.
    $hadInput = session()->hasOldInput();
    $isOn = function (string $name, bool $current) use ($hadInput) {
        return $hadInput ? (bool) old($name) : $current;
    };
    $sectionRows = $hadInput ? array_values((array) old('sections', [])) : $rule['sections'];
 
    // نام ⇒ [برچسب, نوع, حداکثر طول, توضیح, ارتفاع (برای textarea), کلاس ستون]
    $heroFields = [
        'hero_eyebrow'      => ['متن کوچک بالای عنوان', 'input', 80, ''],
        'hero_title'        => ['عنوان صفحه', 'input', 80, ''],
        'hero_title_accent' => ['بخش رنگی عنوان', 'input', 60, 'این قسمت کنار عنوان با رنگ فیروزه‌ای نمایش داده می‌شود.'],
        'hero_subtitle'     => ['زیرعنوان', 'input', 200, ''],
        'updated_at_text'   => ['تاریخ آخرین به‌روزرسانی', 'input', 60, 'مثلاً «آبان ۱۴۰۵». هر بار متن قوانین را عوض کردید، این را هم به‌روز کنید. خالی بگذارید تا نمایش داده نشود.'],
        'intro_text'        => ['جمله‌ی مبنای قانونی (زیر عنوان)', 'textarea', 500, 'کادر کوتاهی که مبنای این شرایط را می‌گوید.', 80],
        'meta_description'  => ['توضیح صفحه برای گوگل', 'textarea', 300, 'متنی که در نتایج گوگل و پیش‌نمایش لینک دیده می‌شود؛ حدود ۱۵۰ کاراکتر مناسب است.', 90],
    ];
 
    $labelFields = [
        'toc_title'    => ['عنوان فهرست بخش‌ها', 'input', 60, '', 0, 'col-12 col-md-4'],
        'facts_title'  => ['عنوان کادر خلاصه‌ی ارسال و سفارش', 'input', 80, '', 0, 'col-12 col-md-4'],
        'seller_title' => ['عنوان مشخصات فروشنده', 'input', 80, '', 0, 'col-12 col-md-4'],
    ];
 
    $ctaFields = [
        'cta_title'  => ['عنوان', 'input', 150, ''],
        'cta_text'   => ['متن', 'textarea', 300, '', 80],
        'cta_button' => ['متن دکمه (می‌رود به تماس با ما)', 'input', 40, ''],
    ];
@endphp
 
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
          <a class="nav-link active" href="javascript:void(0);">
            <i class="mdi mdi-file-document-outline me-2"></i>
            <span class="align-middle">صفحه‌ی قوانین خرید</span>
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
            <i class="mdi mdi-cart-outline me-2 me-2"></i>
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
        <a href="{{ route('rule') }}" target="_blank" class="alert-link">مشاهده‌ی صفحه</a>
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
      هر فیلد یا بخشی را خالی کنید و ذخیره بزنید، متن پیش‌فرض برمی‌گردد.
      <br>
      مشخصات فروشنده‌ی انتهای صفحه (نام، آدرس، تلفن، ایمیل) و «خلاصه‌ی ارسال و سفارش» از
      <a href="{{ route('admin.ecommerce.settings.details') }}" class="alert-link">اطلاعات فروشگاه</a>،
      <a href="{{ route('admin.ecommerce.settings.shipping') }}" class="alert-link">ارسال و تحویل</a>
      و
      <a href="{{ route('admin.ecommerce.settings.checkout') }}" class="alert-link">تسویه حساب</a>
      خوانده می‌شود؛ همان‌جا تغییرشان بدهید.
    </div>
 
    <form method="POST" action="{{ route('admin.ecommerce.settings.rule.update') }}">
      @csrf
 
      <!-- سرصفحه -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">سرصفحه</h5>
          <p class="text-muted small mb-0 mt-1">عنوان بالای صفحه، تاریخ به‌روزرسانی و جمله‌ی مبنای قانونی.</p>
        </div>
        <div class="card-body">
          <div class="row g-4">
            @include('admin.apps.partials.rule-fields', ['fields' => $heroFields])
          </div>
        </div>
      </div>
 
      <!-- بخش‌های قوانین -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">بخش‌های قوانین</h5>
          <p class="text-muted small mb-0 mt-1">
            حداکثر {{ \App\Support\RuleContent::MAX_SECTIONS }} بخش؛ به همین ترتیب شماره‌گذاری می‌شوند و در فهرست کناری می‌آیند.
          </p>
        </div>
        <div class="card-body">
          <div id="rule-sections-list" class="d-flex flex-column gap-3"></div>
 
          <button type="button" id="rule-sections-add" class="btn btn-outline-primary mt-3">
            <i class="mdi mdi-plus me-1"></i> افزودن بخش
          </button>
 
          <div class="form-text mt-3">
            بین پاراگراف‌ها یک خط خالی بگذارید. هر خط جدید معمولی در صفحه هم خط جدید می‌شود. برای لینک دادن بنویسید:
            <span dir="ltr" class="d-inline-block">[متن لینک](/contactus)</span>
            برای صفحه‌ی داخلی سایت، یا
            <span dir="ltr" class="d-inline-block">[متن لینک](https://example.com)</span>
            برای آدرس بیرونی. نوشته‌ی دیگری (مثل HTML) به‌عنوان کد اجرا نمی‌شود.
            <br>
            بخشی که عنوانش خالی باشد ذخیره نمی‌شود. اگر همه‌ی بخش‌ها را پاک کنید، بخش‌های پیش‌فرض برمی‌گردند.
          </div>
        </div>
      </div>
 
      <!-- نمایش -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">فهرست و کادرها</h5>
        </div>
        <div class="card-body">
          <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" id="rule_show_toc" name="rule_show_toc" value="1" {{ $isOn('rule_show_toc', $rule['show_toc']) ? 'checked' : '' }}>
            <label class="form-check-label" for="rule_show_toc">نمایش فهرست بخش‌ها (ستون کناری)</label>
          </div>
          <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" role="switch" id="rule_show_facts" name="rule_show_facts" value="1" {{ $isOn('rule_show_facts', $rule['show_facts']) ? 'checked' : '' }}>
            <label class="form-check-label" for="rule_show_facts">نمایش کادر «خلاصه‌ی ارسال و سفارش»</label>
          </div>
          <div class="form-text mb-4">
            کادر خلاصه فقط وقتی دیده می‌شود که در تنظیمات ارسال و تسویه حساب چیزی (زمان تحویل، حد ارسال رایگان یا حداقل سفارش) پر شده باشد.
          </div>
 
          <div class="row g-4">
            @include('admin.apps.partials.rule-fields', ['fields' => $labelFields])
          </div>
          <div class="form-text mt-3">
            مشخصات فروشنده را قانون (ماده‌ی ۳۳ قانون تجارت الکترونیکی) لازم می‌داند، پس همیشه نمایش داده می‌شود؛ فقط عنوانش قابل تغییر است.
          </div>
        </div>
      </div>
 
      <!-- نوار تماس -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">نوار تماس پایین صفحه</h5>
        </div>
        <div class="card-body">
          <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" role="switch" id="rule_show_cta" name="rule_show_cta" value="1" {{ $isOn('rule_show_cta', $rule['show_cta']) ? 'checked' : '' }}>
            <label class="form-check-label" for="rule_show_cta">نمایش این بخش در صفحه</label>
          </div>
 
          <div class="row g-4">
            @include('admin.apps.partials.rule-fields', ['fields' => $ctaFields])
          </div>
        </div>
      </div>
 
      <div class="d-flex justify-content-end gap-3">
        <a href="{{ route('rule') }}" target="_blank" class="btn btn-outline-secondary">مشاهده‌ی صفحه</a>
        <button type="submit" class="btn btn-primary">ذخیره</button>
      </div>
    </form>
  </div>
  <!-- /Options-->
</div>
 
{{-- بخش‌های قوانین: همه‌ی بخش‌ها (موجود و جدید) با همین اسکریپت ساخته می‌شوند تا ظاهرشان یکی باشد --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    var MAX = {{ \App\Support\RuleContent::MAX_SECTIONS }};
    var list = document.getElementById('rule-sections-list');
    var addBtn = document.getElementById('rule-sections-add');
    var rows = @json($sectionRows);
    var counter = 0;
 
    if (!list || !addBtn) return;
 
    function refreshAddButton() {
        addBtn.disabled = list.children.length >= MAX;
    }
 
    function addRow(title, text) {
        var index = counter++;
        var row = document.createElement('div');
        row.className = 'border rounded p-3';
        row.innerHTML =
            '<div class="row g-3">' +
                '<div class="col-12 col-md-11">' +
                    '<div class="form-floating form-floating-outline">' +
                        '<input type="text" class="form-control" maxlength="120">' +
                        '<label>عنوان بخش</label>' +
                    '</div>' +
                '</div>' +
                '<div class="col-12 col-md-1 d-flex align-items-start">' +
                    '<button type="button" class="btn btn-outline-danger btn-sm" title="حذف بخش">' +
                        '<i class="mdi mdi-delete-outline"></i>' +
                    '</button>' +
                '</div>' +
                '<div class="col-12">' +
                    '<div class="form-floating form-floating-outline">' +
                        '<textarea class="form-control" maxlength="4000" style="height:220px"></textarea>' +
                        '<label>متن بخش</label>' +
                    '</div>' +
                '</div>' +
            '</div>';
 
        // مقدارها با .value گذاشته می‌شوند (نه داخل HTML)، پس متن هرچه باشد امن است
        var titleInput = row.querySelector('input');
        titleInput.name = 'sections[' + index + '][title]';
        titleInput.value = title || '';
 
        var textArea = row.querySelector('textarea');
        textArea.name = 'sections[' + index + '][text]';
        textArea.value = text || '';
 
        row.querySelector('button').addEventListener('click', function () {
            row.remove();
            refreshAddButton();
        });
 
        list.appendChild(row);
        refreshAddButton();
    }
 
    rows.forEach(function (row) {
        addRow(row && row.title, row && row.text);
    });
 
    addBtn.addEventListener('click', function () {
        if (list.children.length < MAX) addRow('', '');
    });
 
    refreshAddButton();
});
</script>
@endsection
 