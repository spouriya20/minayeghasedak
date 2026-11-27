@extends('admin.layouts.layoutMaster')
 
@section('title', 'تنظیمات صفحه‌ی درباره ما - پنل مدیریت')
 
@section('content')
@php
    // اگر ذخیره به‌خاطر خطای اعتبارسنجی رد شده باشد، مقدارها از old() می‌آیند (تا چیزی که تایپ کرده‌اید نپرد)؛
    // وگرنه از مقدار فعلی صفحه. چک‌باکس‌ها این‌جا خاص‌اند: تیک‌نخورده اصلاً ارسال نمی‌شود،
    // پس باید جدا حساب شوند تا بعد از خطا دوباره تیک نخورند.
    $hadInput = session()->hasOldInput();
    $isOn = function (string $name, bool $current) use ($hadInput) {
        return $hadInput ? (bool) old($name) : $current;
    };
    $valueRows = $hadInput ? array_values((array) old('values', [])) : $about['values'];
 
    // نام ⇒ [برچسب, نوع, حداکثر طول, توضیح, ارتفاع (برای textarea), کلاس ستون]
    $heroFields = [
        'hero_eyebrow'      => ['متن کوچک بالای عنوان', 'input', 80, ''],
        'hero_title'        => ['عنوان صفحه', 'input', 80, 'قسمت اول عنوان؛ مثلاً «درباره‌ی»'],
        'hero_title_accent' => ['بخش رنگی عنوان', 'input', 60, 'این قسمت کنار عنوان با رنگ فیروزه‌ای نمایش داده می‌شود.'],
        'hero_subtitle'     => ['زیرعنوان', 'input', 200, ''],
        'meta_description'  => ['توضیح صفحه برای گوگل', 'textarea', 300, 'متنی که در نتایج گوگل و پیش‌نمایش لینک (تلگرام، واتساپ، ...) دیده می‌شود؛ حدود ۱۵۰ کاراکتر مناسب است.', 90],
    ];
 
    $introFields = [
        'intro_title'  => ['عنوان بخش معرفی', 'input', 150, ''],
        'intro_text'   => ['متن معرفی', 'textarea', 3000, 'هر خط یک پاراگراف است (بین پاراگراف‌ها Enter بزنید).', 220],
        'art_seal'     => ['حرف داخل مهر', 'input', 3, 'یک حرف؛ فقط وقتی عکس نگذاشته باشید نمایش داده می‌شود.', 0, 'col-12 col-md-4'],
        'art_caption'  => ['متن زیر گنبد', 'input', 60, 'بین دو لوزی نمایش داده می‌شود.', 0, 'col-12 col-md-8'],
    ];
 
    $craftsHeadFields = [
        'crafts_eyebrow' => ['متن کوچک بالای عنوان', 'input', 80, ''],
        'crafts_title'   => ['عنوان بخش', 'input', 150, ''],
    ];
 
    $craftFamilies = ['enamel' => 'میناکاری', 'turquoise' => 'فیروزه‌کوبی'];
 
    $storyFields = [
        'story_eyebrow' => ['متن کوچک بالای عنوان', 'input', 80, ''],
        'story_title'   => ['عنوان بخش', 'input', 150, ''],
    ];
 
    $ctaFields = [
        'cta_title'          => ['عنوان', 'input', 150, ''],
        'cta_text'           => ['متن', 'textarea', 300, '', 90],
        'cta_primary_text'   => ['متن دکمه‌ی اول (می‌رود به فروشگاه)', 'input', 40, '', 0, 'col-12 col-md-6'],
        'cta_secondary_text' => ['متن دکمه‌ی دوم (می‌رود به تماس با ما)', 'input', 40, '', 0, 'col-12 col-md-6'],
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
          <a class="nav-link active" href="javascript:void(0);">
            <i class="mdi mdi-information-outline me-2"></i>
            <span class="align-middle">صفحه‌ی درباره ما</span>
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
        <a href="{{ route('aboutus') }}" target="_blank" class="alert-link">مشاهده‌ی صفحه</a>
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
    </div>
 
    <form method="POST" action="{{ route('admin.ecommerce.settings.about.update') }}" enctype="multipart/form-data">
      @csrf
 
      <!-- سرصفحه -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">سرصفحه</h5>
          <p class="text-muted small mb-0 mt-1">عنوان بالای صفحه و توضیحی که گوگل نشان می‌دهد.</p>
        </div>
        <div class="card-body">
          <div class="row g-4">
            @include('admin.apps.partials.about-fields', ['fields' => $heroFields])
          </div>
        </div>
      </div>
 
      <!-- معرفی -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">معرفی و گنبد تزئینی</h5>
          <p class="text-muted small mb-0 mt-1">متن اصلی صفحه و شکل گنبدی کنار آن.</p>
        </div>
        <div class="card-body">
          <div class="row g-4">
            @include('admin.apps.partials.about-fields', ['fields' => $introFields])
 
            <div class="col-12">
              <label class="form-label fw-bold">عکس داخل گنبد (اختیاری)</label>
 
              @if ($about['intro_image'])
                <img src="{{ asset($about['intro_image']) }}" alt="عکس فعلی گنبد" class="d-block mb-3" style="max-width:200px; border-radius:6px;">
                <div class="form-check mb-3">
                  <input class="form-check-input" type="checkbox" id="remove_intro_image" name="remove_intro_image" value="1">
                  <label class="form-check-label" for="remove_intro_image">حذف عکس فعلی (برگشت به نقش تزئینی و مهر)</label>
                </div>
              @else
                <p class="text-muted small">عکسی گذاشته نشده؛ به‌جایش نقش اسلیمی و مهر نمایش داده می‌شود.</p>
              @endif
 
              <input type="file" class="form-control" name="about_intro_image" accept="image/png,image/jpeg,image/webp">
              <div class="form-text">عکس عمودی (نسبت حدود ۵ به ۶) بهتر در گنبد جا می‌شود. حداکثر ۲ مگابایت؛ فقط jpg، png یا webp. آپلود عکس جدید، عکس فعلی را جایگزین می‌کند.</div>
              @error('about_intro_image') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
            </div>
          </div>
        </div>
      </div>
 
      <!-- ویژگی‌ها -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">ویژگی‌ها</h5>
          <p class="text-muted small mb-0 mt-1">نوار ویژگی‌ها زیر معرفی؛ حداکثر {{ \App\Support\AboutContent::MAX_VALUES }} ردیف.</p>
        </div>
        <div class="card-body">
          <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" role="switch" id="about_show_values" name="about_show_values" value="1" {{ $isOn('about_show_values', $about['show_values']) ? 'checked' : '' }}>
            <label class="form-check-label" for="about_show_values">نمایش این بخش در صفحه</label>
          </div>
 
          <div id="about-values-list" class="d-flex flex-column gap-3"></div>
 
          <button type="button" id="about-values-add" class="btn btn-outline-primary mt-3">
            <i class="mdi mdi-plus me-1"></i> افزودن ردیف
          </button>
 
          <div class="form-text mt-3">
            اگر همه‌ی ردیف‌ها را پاک کنید، ردیف‌های پیش‌فرض برمی‌گردند. برای پنهان کردن کل بخش، کلید «نمایش این بخش» را خاموش کنید.
          </div>
        </div>
      </div>
 
      <!-- دو هنر -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">دو هنر</h5>
          <p class="text-muted small mb-0 mt-1">دو کارت میناکاری و فیروزه‌کوبی با لینک به دسته‌ی خودشان.</p>
        </div>
        <div class="card-body">
          <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" role="switch" id="about_show_crafts" name="about_show_crafts" value="1" {{ $isOn('about_show_crafts', $about['show_crafts']) ? 'checked' : '' }}>
            <label class="form-check-label" for="about_show_crafts">نمایش این بخش در صفحه</label>
          </div>
 
          <div class="row g-4">
            @include('admin.apps.partials.about-fields', ['fields' => $craftsHeadFields])
          </div>
 
          @foreach ($craftFamilies as $family => $familyLabel)
            @php
                $categoryField = 'about_craft_' . $family . '_category_id';
                $craftFields = [
                    'craft_' . $family . '_title' => ['عنوان کارت', 'input', 60, ''],
                    'craft_' . $family . '_text'  => ['متن کارت', 'textarea', 600, '', 110],
                ];
            @endphp
 
            <h6 class="mb-3 mt-4 pt-3 border-top">کارت {{ $familyLabel }}</h6>
            <div class="row g-4">
              @include('admin.apps.partials.about-fields', ['fields' => $craftFields])
 
              <div class="col-12">
                <div class="form-floating form-floating-outline">
                  <select class="form-select" id="{{ $categoryField }}" name="{{ $categoryField }}">
                    <option value="">— دسته‌ی پیش‌فرض —</option>
                    @foreach ($categories as $category)
                      <option value="{{ $category->id }}" {{ (string) old($categoryField, $craftCategoryIds[$family] ?? '') === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                    @endforeach
                  </select>
                  <label for="{{ $categoryField }}">لینک «مشاهده‌ی آثار» به کدام دسته برود؟</label>
                </div>
                <div class="form-text">اگر دسته‌ی انتخاب‌شده بعداً حذف شود، لینک به فروشگاه می‌رود و خطا نمی‌دهد.</div>
                @error($categoryField) <p class="text-danger small mt-1">{{ $message }}</p> @enderror
              </div>
            </div>
          @endforeach
        </div>
      </div>
 
      <!-- قصه‌ی فروشگاه -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">قصه‌ی فروشگاه</h5>
        </div>
        <div class="card-body">
          <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" role="switch" id="about_show_story" name="about_show_story" value="1" {{ $isOn('about_show_story', $about['show_story']) ? 'checked' : '' }}>
            <label class="form-check-label" for="about_show_story">نمایش این بخش در صفحه</label>
          </div>
 
          <div class="row g-4">
            @include('admin.apps.partials.about-fields', ['fields' => $storyFields])
          </div>
 
          <div class="alert alert-secondary mt-4 mb-0">
            متن این بخش همان دو پاراگراف فوتر است. آن را از
            <a href="{{ route('admin.ecommerce.settings.details') }}" class="alert-link">اطلاعات فروشگاه ← متن معرفی (فوتر)</a>
            تغییر دهید؛ هر دو جا با هم عوض می‌شود. اگر هر دو پاراگراف خالی باشند، این بخش نمایش داده نمی‌شود.
          </div>
        </div>
      </div>
 
      <!-- نوار دعوت -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">نوار دعوت پایین صفحه</h5>
          <p class="text-muted small mb-0 mt-1">نوار سرمه‌ای آخر صفحه با دو دکمه.</p>
        </div>
        <div class="card-body">
          <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" role="switch" id="about_show_cta" name="about_show_cta" value="1" {{ $isOn('about_show_cta', $about['show_cta']) ? 'checked' : '' }}>
            <label class="form-check-label" for="about_show_cta">نمایش این بخش در صفحه</label>
          </div>
 
          <div class="row g-4">
            @include('admin.apps.partials.about-fields', ['fields' => $ctaFields])
          </div>
        </div>
      </div>
 
      <div class="d-flex justify-content-end gap-3">
        <a href="{{ route('aboutus') }}" target="_blank" class="btn btn-outline-secondary">مشاهده‌ی صفحه</a>
        <button type="submit" class="btn btn-primary">ذخیره</button>
      </div>
    </form>
  </div>
  <!-- /Options-->
</div>
 
{{-- ردیف‌های «ویژگی‌ها»: همه‌ی ردیف‌ها (موجود و جدید) با همین اسکریپت ساخته می‌شوند تا ظاهرشان یکی باشد --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    var MAX = {{ \App\Support\AboutContent::MAX_VALUES }};
    var list = document.getElementById('about-values-list');
    var addBtn = document.getElementById('about-values-add');
    var rows = @json($valueRows);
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
                '<div class="col-12 col-md-4">' +
                    '<div class="form-floating form-floating-outline">' +
                        '<input type="text" class="form-control" maxlength="80">' +
                        '<label>عنوان</label>' +
                    '</div>' +
                '</div>' +
                '<div class="col-12 col-md-7">' +
                    '<div class="form-floating form-floating-outline">' +
                        '<textarea class="form-control" maxlength="300" style="height:90px"></textarea>' +
                        '<label>متن</label>' +
                    '</div>' +
                '</div>' +
                '<div class="col-12 col-md-1 d-flex align-items-start">' +
                    '<button type="button" class="btn btn-outline-danger btn-sm" title="حذف ردیف">' +
                        '<i class="mdi mdi-delete-outline"></i>' +
                    '</button>' +
                '</div>' +
            '</div>';
 
        // مقدارها با .value گذاشته می‌شوند (نه داخل HTML)، پس متن هرچه باشد امن است
        var titleInput = row.querySelector('input');
        titleInput.name = 'values[' + index + '][title]';
        titleInput.value = title || '';
 
        var textArea = row.querySelector('textarea');
        textArea.name = 'values[' + index + '][text]';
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
 