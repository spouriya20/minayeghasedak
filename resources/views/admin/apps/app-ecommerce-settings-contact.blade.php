@extends('admin.layouts.layoutMaster')
 
@section('title', 'تنظیمات صفحه‌ی تماس با ما - پنل مدیریت')
 
@section('content')
@php
    // اگر ذخیره به‌خاطر خطای اعتبارسنجی رد شده باشد، مقدارها از old() می‌آیند (تا چیزی که تایپ کرده‌اید نپرد)؛
    // وگرنه از مقدار فعلی صفحه. چک‌باکس‌ها خاص‌اند: تیک‌نخورده اصلاً ارسال نمی‌شود،
    // پس باید جدا حساب شوند تا بعد از خطا دوباره تیک نخورند.
    $hadInput = session()->hasOldInput();
    $isOn = function (string $name, bool $current) use ($hadInput) {
        return $hadInput ? (bool) old($name) : $current;
    };
    $faqRows = $hadInput ? array_values((array) old('faq', [])) : $contact['faq'];
 
    // نام ⇒ [برچسب, نوع, حداکثر طول, توضیح, ارتفاع (برای textarea), کلاس ستون]
    $heroFields = [
        'hero_eyebrow'      => ['متن کوچک بالای عنوان', 'input', 80, ''],
        'hero_title'        => ['عنوان صفحه', 'input', 80, 'قسمت اول عنوان؛ مثلاً «تماس با»'],
        'hero_title_accent' => ['بخش رنگی عنوان', 'input', 60, 'این قسمت کنار عنوان با رنگ فیروزه‌ای نمایش داده می‌شود.'],
        'hero_subtitle'     => ['زیرعنوان', 'input', 200, ''],
        'meta_description'  => ['توضیح صفحه برای گوگل', 'textarea', 300, 'متنی که در نتایج گوگل و پیش‌نمایش لینک (تلگرام، واتساپ، ...) دیده می‌شود؛ حدود ۱۵۰ کاراکتر مناسب است.', 90],
    ];
 
    $infoFields = [
        'info_title' => ['عنوان پنل', 'input', 80, ''],
        'info_text'  => ['متن زیر عنوان', 'textarea', 300, '', 90],
        'map_label'  => ['متن دکمه‌ی نقشه', 'input', 60, 'دکمه فقط وقتی دیده می‌شود که «آدرس» در اطلاعات فروشگاه پر شده باشد.'],
    ];
 
    $formFields = [
        'form_title'           => ['عنوان فرم', 'input', 100, ''],
        'form_sub'             => ['توضیح زیر عنوان', 'textarea', 300, '', 90],
        'form_submit_text'     => ['متن دکمه‌ی ارسال', 'input', 30, '', 0, 'col-12 col-md-6'],
        'form_success_message' => ['پیام بعد از ثبت موفق', 'input', 200, 'همین پیام بعد از فرستادن پیام توسط کاربر بالای فرم نشان داده می‌شود.', 0, 'col-12 col-md-6'],
    ];
 
    $faqHeadFields = [
        'faq_eyebrow' => ['متن کوچک بالای عنوان', 'input', 80, ''],
        'faq_title'   => ['عنوان بخش', 'input', 150, ''],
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
          <a class="nav-link active" href="javascript:void(0);">
            <i class="mdi mdi-phone-outline me-2"></i>
            <span class="align-middle">صفحه‌ی تماس با ما</span>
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
        <a href="{{ route('contactus') }}" target="_blank" class="alert-link">مشاهده‌ی صفحه</a>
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
      هر فیلدی را خالی کنید و ذخیره بزنید، متن پیش‌فرض صفحه برمی‌گردد.
      <br>
      تلفن، ایمیل، آدرس و لینک شبکه‌های اجتماعی این صفحه از
      <a href="{{ route('admin.ecommerce.settings.details') }}" class="alert-link">اطلاعات فروشگاه</a>
      می‌آید؛ آن‌ها را همان‌جا تغییر دهید تا فوتر هم هماهنگ بماند.
    </div>
 
    <form method="POST" action="{{ route('admin.ecommerce.settings.contact.update') }}">
      @csrf
 
      <!-- سرصفحه -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">سرصفحه</h5>
          <p class="text-muted small mb-0 mt-1">عنوان بالای صفحه و توضیحی که گوگل نشان می‌دهد.</p>
        </div>
        <div class="card-body">
          <div class="row g-4">
            @include('admin.apps.partials.contact-fields', ['fields' => $heroFields])
          </div>
        </div>
      </div>
 
      <!-- پنل راه‌های ارتباطی -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">پنل راه‌های ارتباطی</h5>
          <p class="text-muted small mb-0 mt-1">کادر سرمه‌ای کنار فرم که تلفن، ایمیل، آدرس و شبکه‌ها در آن است.</p>
        </div>
        <div class="card-body">
          <div class="row g-4">
            @include('admin.apps.partials.contact-fields', ['fields' => $infoFields])
 
            <div class="col-12">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="contact_show_map" name="contact_show_map" value="1" {{ $isOn('contact_show_map', $contact['show_map']) ? 'checked' : '' }}>
                <label class="form-check-label" for="contact_show_map">نمایش دکمه‌ی «مشاهده روی نقشه»</label>
              </div>
            </div>
          </div>
        </div>
      </div>
 
      <!-- فرم پیام -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">فرم پیام</h5>
          <p class="text-muted small mb-0 mt-1">
            پیام‌هایی که کاربران می‌فرستند را در
            <a href="{{ route('admin.ecommerce.contact.messages') }}">پیام‌های تماس</a>
            می‌بینید.
          </p>
        </div>
        <div class="card-body">
          <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" role="switch" id="contact_show_form" name="contact_show_form" value="1" {{ $isOn('contact_show_form', $contact['show_form']) ? 'checked' : '' }}>
            <label class="form-check-label" for="contact_show_form">نمایش فرم در صفحه</label>
          </div>
          <div class="form-text mb-4">
            اگر خاموشش کنید، فرم از صفحه برداشته می‌شود و ارسال پیام هم کاملاً بسته می‌شود؛ فقط پنل راه‌های ارتباطی می‌ماند.
          </div>
 
          <div class="row g-4">
            @include('admin.apps.partials.contact-fields', ['fields' => $formFields])
          </div>
        </div>
      </div>
 
      <!-- پرسش‌های پرتکرار -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">پرسش‌های پرتکرار</h5>
          <p class="text-muted small mb-0 mt-1">حداکثر {{ \App\Support\ContactContent::MAX_FAQ }} پرسش؛ اولی در صفحه باز نمایش داده می‌شود.</p>
        </div>
        <div class="card-body">
          <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" role="switch" id="contact_show_faq" name="contact_show_faq" value="1" {{ $isOn('contact_show_faq', $contact['show_faq']) ? 'checked' : '' }}>
            <label class="form-check-label" for="contact_show_faq">نمایش این بخش در صفحه</label>
          </div>
 
          <div class="row g-4 mb-4">
            @include('admin.apps.partials.contact-fields', ['fields' => $faqHeadFields])
          </div>
 
          <div id="contact-faq-list" class="d-flex flex-column gap-3"></div>
 
          <button type="button" id="contact-faq-add" class="btn btn-outline-primary mt-3">
            <i class="mdi mdi-plus me-1"></i> افزودن پرسش
          </button>
 
          <div class="form-text mt-3">
            هر خط جدید در پاسخ، در صفحه هم خط جدید می‌شود. برای لینک دادن داخل پاسخ بنویسید:
            <span dir="ltr" class="d-inline-block">[متن لینک](/rule)</span>
            برای صفحه‌ی داخلی سایت، یا
            <span dir="ltr" class="d-inline-block">[متن لینک](https://example.com)</span>
            برای آدرس بیرونی. نوشته‌ی دیگری (مثل HTML) به‌عنوان کد اجرا نمی‌شود.
            <br>
            ردیفی که پرسشش خالی باشد ذخیره نمی‌شود. اگر همه‌ی ردیف‌ها را پاک کنید، پرسش‌های پیش‌فرض برمی‌گردند؛ برای پنهان کردن کل بخش، کلید «نمایش این بخش» را خاموش کنید.
          </div>
        </div>
      </div>
 
      <div class="d-flex justify-content-end gap-3">
        <a href="{{ route('contactus') }}" target="_blank" class="btn btn-outline-secondary">مشاهده‌ی صفحه</a>
        <button type="submit" class="btn btn-primary">ذخیره</button>
      </div>
    </form>
  </div>
  <!-- /Options-->
</div>
 
{{-- ردیف‌های «پرسش‌های پرتکرار»: همه‌ی ردیف‌ها (موجود و جدید) با همین اسکریپت ساخته می‌شوند تا ظاهرشان یکی باشد --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    var MAX = {{ \App\Support\ContactContent::MAX_FAQ }};
    var list = document.getElementById('contact-faq-list');
    var addBtn = document.getElementById('contact-faq-add');
    var rows = @json($faqRows);
    var counter = 0;
 
    if (!list || !addBtn) return;
 
    function refreshAddButton() {
        addBtn.disabled = list.children.length >= MAX;
    }
 
    function addRow(question, answer) {
        var index = counter++;
        var row = document.createElement('div');
        row.className = 'border rounded p-3';
        row.innerHTML =
            '<div class="row g-3">' +
                '<div class="col-12 col-md-11">' +
                    '<div class="form-floating form-floating-outline">' +
                        '<input type="text" class="form-control" maxlength="200">' +
                        '<label>پرسش</label>' +
                    '</div>' +
                '</div>' +
                '<div class="col-12 col-md-1 d-flex align-items-start">' +
                    '<button type="button" class="btn btn-outline-danger btn-sm" title="حذف پرسش">' +
                        '<i class="mdi mdi-delete-outline"></i>' +
                    '</button>' +
                '</div>' +
                '<div class="col-12">' +
                    '<div class="form-floating form-floating-outline">' +
                        '<textarea class="form-control" maxlength="1500" style="height:130px"></textarea>' +
                        '<label>پاسخ</label>' +
                    '</div>' +
                '</div>' +
            '</div>';
 
        // مقدارها با .value گذاشته می‌شوند (نه داخل HTML)، پس متن هرچه باشد امن است
        var questionInput = row.querySelector('input');
        questionInput.name = 'faq[' + index + '][question]';
        questionInput.value = question || '';
 
        var answerArea = row.querySelector('textarea');
        answerArea.name = 'faq[' + index + '][answer]';
        answerArea.value = answer || '';
 
        row.querySelector('button').addEventListener('click', function () {
            row.remove();
            refreshAddButton();
        });
 
        list.appendChild(row);
        refreshAddButton();
    }
 
    rows.forEach(function (row) {
        addRow(row && row.question, row && row.answer);
    });
 
    addBtn.addEventListener('click', function () {
        if (list.children.length < MAX) addRow('', '');
    });
 
    refreshAddButton();
});
</script>
@endsection
 