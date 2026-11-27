@extends('admin.layouts.layoutMaster')
 
@section('title', 'تنظیمات اطلاعات فروشگاه - پنل مدیریت')
 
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
          <a class="nav-link active" href="javascript:void(0);">
            <i class="mdi mdi-storefront-outline me-2"></i>
            <span class="align-middle">اطلاعات فروشگاه</span>
          </a>
        </li>
        <li class="nav-item mb-1">
          <a class="nav-link" href="{{route('admin.ecommerce.settings.payments')}}">
            <i class="mdi mdi-credit-card-outline me-2"></i>
            <span class="align-middle">پرداخت‌ها</span>
          </a>
        </li>
        <li class="nav-item mb-1">
          <a class="nav-link" href="{{route('admin.ecommerce.settings.checkout')}}">
            <i class="mdi mdi-cart-outline me-2 me-2"></i>
            <span class="align-middle">تسویه حساب</span>
          </a>
        </li>
        <li class="nav-item mb-1">
          <a class="nav-link" href="{{route('admin.ecommerce.settings.shipping')}}">
            <i class="mdi mdi-package-variant-closed me-2"></i>
            <span class="align-middle">ارسال و تحویل</span>
          </a>
        </li>
        <li class="nav-item mb-1">
          <a class="nav-link" href="{{route('admin.ecommerce.settings.locations')}}">
            <i class="mdi mdi-map-marker-outline me-2"></i>
            <span class="align-middle">مکان‌ها</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="{{route('admin.ecommerce.settings.notifications')}}">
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
      <div class="alert alert-success">{{ session('success') }}</div>
    @endif
 
    {{-- اگه اعتبارسنجی هر فیلدی رد بشه، این‌جا لیست کامل خطاها دیده می‌شه
         (قبلاً فقط بعضی فیلدها زیر خودشون خطا نشون می‌دادن و بقیه بی‌صدا ذخیره نمی‌شدن) --}}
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
 
    <form method="POST" action="{{ route('admin.ecommerce.settings.details.update') }}" enctype="multipart/form-data">
      @csrf
 
      <!-- اطلاعات پایه -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">اطلاعات فروشگاه</h5>
        </div>
        <div class="card-body">
          <div class="row mb-4 g-4">
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="store_name" name="store_name" value="{{ old('store_name', $settings['store_name'] ?? '') }}">
                <label for="store_name">نام فروشگاه</label>
              </div>
              @error('store_name') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
            </div>
 
            <div class="col-12 col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="store_phone" name="store_phone" value="{{ old('store_phone', $settings['store_phone'] ?? '') }}">
                <label for="store_phone">تلفن تماس</label>
              </div>
              <div class="form-text">این شماره در فوتر و در دکمه‌ی «پشتیبانی» سایت (تماس تلفنی) نمایش داده می‌شود.</div>
              @error('store_phone') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
            </div>
 
            <div class="col-12 col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="email" class="form-control" id="store_email" name="store_email" value="{{ old('store_email', $settings['store_email'] ?? '') }}">
                <label for="store_email">ایمیل تماس</label>
              </div>
            </div>
 
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <textarea class="form-control" id="store_address" name="store_address" style="height:100px">{{ old('store_address', $settings['store_address'] ?? '') }}</textarea>
                <label for="store_address">آدرس فروشگاه</label>
              </div>
            </div>
          </div>
        </div>
      </div>
 
      <!-- لوگوی هدر -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">لوگوی هدر (بالای سایت)</h5>
        </div>
        <div class="card-body">
          @if(!empty($settings['store_logo']))
            <img src="{{ asset($settings['store_logo']) }}" alt="لوگوی فعلی هدر" class="mb-3" style="max-width:150px; background:#f5f5f5; padding:8px; border-radius:6px;">
            <p class="text-muted small">آپلود عکس جدید، لوگوی فعلی هدر رو جایگزین می‌کنه.</p>
          @endif
          <input type="file" class="form-control" name="store_logo" accept="image/*">
          @error('store_logo') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
        </div>
      </div>
 
      <!-- لوگوی فوتر -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">لوگوی فوتر (پایین سایت)</h5>
        </div>
        <div class="card-body">
          @if(!empty($settings['footer_logo']))
            <img src="{{ asset($settings['footer_logo']) }}" alt="لوگوی فعلی فوتر" class="mb-3" style="max-width:150px; background:#173A8F; padding:8px; border-radius:6px;">
            <p class="text-muted small">آپلود عکس جدید، لوگوی فعلی فوتر رو جایگزین می‌کنه.</p>
          @else
            <p class="text-muted small mb-3">هنوز لوگوی جدایی برای فوتر آپلود نشده — فعلاً همون لوگوی هدر استفاده می‌شه.</p>
          @endif
          <input type="file" class="form-control" name="footer_logo" accept="image/*">
          @error('footer_logo') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
          <p class="text-muted small mt-2">
            چون پس‌زمینه‌ی فوتر تیره‌ست، بهتره یه نسخه‌ی روشن/سفید از لوگو اینجا آپلود کنی.
          </p>
        </div>
      </div>
 
      <!-- متن معرفی فوتر -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">متن معرفی (فوتر)</h5>
        </div>
        <div class="card-body">
          <div class="row g-4">
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <textarea class="form-control" id="footer_about_text_1" name="footer_about_text_1" style="height:100px">{{ old('footer_about_text_1', $settings['footer_about_text_1'] ?? '') }}</textarea>
                <label for="footer_about_text_1">پاراگراف اول</label>
              </div>
            </div>
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <textarea class="form-control" id="footer_about_text_2" name="footer_about_text_2" style="height:100px">{{ old('footer_about_text_2', $settings['footer_about_text_2'] ?? '') }}</textarea>
                <label for="footer_about_text_2">پاراگراف دوم</label>
              </div>
            </div>
          </div>
        </div>
      </div>
 
      <!-- صفحه‌ی اصلی سایت -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">صفحه‌ی اصلی سایت</h5>
          <p class="text-muted small mb-0 mt-1">نوار اعلان و اثر منتخبی که در صفحه‌ی اصلی نمایش داده می‌شود.</p>
        </div>
        <div class="card-body">
          <div class="row g-4">
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="home_announcement_text" name="home_announcement_text" maxlength="160" value="{{ old('home_announcement_text', $settings['home_announcement_text'] ?? '') }}">
                <label for="home_announcement_text">متن نوار اعلان</label>
              </div>
              <div class="form-text">مثلاً «ارسال رایگان برای سفارش‌های بالای ۳ میلیون تومان». اگر خالی بگذارید، نوار نمایش داده نمی‌شود.</div>
              @error('home_announcement_text') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
            </div>
 
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="home_announcement_link" name="home_announcement_link" dir="ltr" value="{{ old('home_announcement_link', $settings['home_announcement_link'] ?? '') }}">
                <label for="home_announcement_link">لینک نوار اعلان (اختیاری)</label>
              </div>
              <div class="form-text">مسیر داخلی مثل /shop یا آدرس کامل مثل https://... . اگر خالی بماند، نوار فقط متن است.</div>
              @error('home_announcement_link') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
            </div>
 
            <div class="col-12">
              <div class="form-floating form-floating-outline">
                <select class="form-select" id="home_featured_product_id" name="home_featured_product_id">
                  <option value="">— بدون اثر منتخب (بخش نمایش داده نمی‌شود) —</option>
                  @foreach (($products ?? []) as $featuredOption)
                    <option value="{{ $featuredOption->id }}" {{ (string) old('home_featured_product_id', $settings['home_featured_product_id'] ?? '') === (string) $featuredOption->id ? 'selected' : '' }}>{{ $featuredOption->name }}</option>
                  @endforeach
                </select>
                <label for="home_featured_product_id">اثر منتخب صفحه‌ی اصلی</label>
              </div>
              <div class="form-text">این اثر با عکس درشت و توضیح در صفحه‌ی اصلی نمایش داده می‌شود. فقط محصولات فعال در لیست هستند.</div>
              @error('home_featured_product_id') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
            </div>
          </div>
        </div>
      </div>
 
      <!-- روایت اثر -->
      @php
          $storyDefaults = \App\Support\StoryContent::defaults();
          $storyFamilies = ['turquoise' => 'فیروزه‌کوبی', 'enamel' => 'میناکاری'];
          $storyFields = [
              'highlight_title' => ['عنوان کادر برجسته', 'input'],
              'highlight_text'  => ['متن کادر برجسته', 'textarea'],
              'story_title'     => ['عنوان «روایت این اثر»', 'input'],
              'story_text'      => ['متن «روایت این اثر»', 'textarea'],
              'short_text'      => ['متن کوتاه (کارت هنر در صفحه‌ی اصلی)', 'textarea'],
          ];
          $careDefault = implode("\n", \App\Support\StoryContent::defaultCareTips());
      @endphp
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">روایت اثر</h5>
          <p class="text-muted small mb-0 mt-1">این متن‌ها برای همه‌ی محصولات یک هنر یکسان است و در صفحه‌ی هر محصول (کادر برجسته و بخش «روایت این اثر») و کارت هنر صفحه‌ی اصلی نمایش داده می‌شود. هر فیلدی را خالی کنید، متن پیش‌فرض استفاده می‌شود.</p>
        </div>
        <div class="card-body">
          @foreach ($storyFamilies as $familyKey => $familyLabel)
            <h6 class="mb-3 {{ $loop->first ? '' : 'mt-4 pt-3 border-top' }}">{{ $familyLabel }}</h6>
            <div class="row g-4">
              @foreach ($storyFields as $field => $meta)
                @php
                    $fieldName  = "story_{$familyKey}_{$field}";
                    $stored     = $settings[$fieldName] ?? '';
                    $fieldValue = old($fieldName, $stored !== '' && $stored !== null ? $stored : $storyDefaults[$familyKey][$field]);
                @endphp
                <div class="col-12">
                  <div class="form-floating form-floating-outline">
                    @if ($meta[1] === 'input')
                      <input type="text" class="form-control" id="{{ $fieldName }}" name="{{ $fieldName }}" value="{{ $fieldValue }}">
                    @else
                      <textarea class="form-control" id="{{ $fieldName }}" name="{{ $fieldName }}" style="height:110px">{{ $fieldValue }}</textarea>
                    @endif
                    <label for="{{ $fieldName }}">{{ $meta[0] }}</label>
                  </div>
                  @error($fieldName) <p class="text-danger small mt-1">{{ $message }}</p> @enderror
                </div>
              @endforeach
            </div>
          @endforeach
 
          <h6 class="mb-3 mt-4 pt-3 border-top">نگهداری از اثر (هر دو هنر)</h6>
          <div class="form-floating form-floating-outline">
            <textarea class="form-control" id="story_care_tips" name="story_care_tips" style="height:130px">{{ old('story_care_tips', ($settings['story_care_tips'] ?? '') !== '' ? $settings['story_care_tips'] : $careDefault) }}</textarea>
            <label for="story_care_tips">نکات نگهداری</label>
          </div>
          <div class="form-text">هر خط یک نکته است (حداکثر ۸ نکته).</div>
          @error('story_care_tips') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
        </div>
      </div>
 
      <!-- شبکه‌های اجتماعی و راه‌های ارتباط -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">شبکه‌های اجتماعی و راه‌های ارتباط</h5>
          <p class="text-muted small mb-0 mt-1">واتس‌اپ، تلگرام و ایتا در دکمه‌ی «پشتیبانی» سایت هم نمایش داده می‌شوند. هر فیلدی که خالی بماند، همان گزینه نشان داده نمی‌شود.</p>
        </div>
        <div class="card-body">
          <div class="row g-4">
            <div class="col-12 col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="url" class="form-control" id="social_instagram" name="social_instagram" dir="ltr" value="{{ old('social_instagram', $settings['social_instagram'] ?? '') }}">
                <label for="social_instagram">اینستاگرام</label>
              </div>
              @error('social_instagram') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
            </div>
 
            <div class="col-12 col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="social_whatsapp" name="social_whatsapp" dir="ltr" value="{{ old('social_whatsapp', $settings['social_whatsapp'] ?? '') }}">
                <label for="social_whatsapp">واتس‌اپ</label>
              </div>
              <div class="form-text">لینک (مثل https://wa.me/989121234567) یا فقط شماره‌ی موبایل (مثل 09121234567). دکمه‌ی «سفارش از طریق واتساپ» با پیام آماده فقط با این دو حالت کار می‌کند، نه لینک کوتاه.</div>
              @error('social_whatsapp') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
            </div>
 
            <div class="col-12 col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="social_telegram" name="social_telegram" dir="ltr" value="{{ old('social_telegram', $settings['social_telegram'] ?? '') }}">
                <label for="social_telegram">تلگرام</label>
              </div>
              <div class="form-text">آیدی (مثل @minayeghasedak) یا لینک t.me. اگر خالی بماند، گزینه‌ی تلگرام در پشتیبانی نشان داده نمی‌شود.</div>
              @error('social_telegram') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
            </div>
 
            <div class="col-12 col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="text" class="form-control" id="social_eitaa" name="social_eitaa" dir="ltr" value="{{ old('social_eitaa', $settings['social_eitaa'] ?? '') }}">
                <label for="social_eitaa">ایتا</label>
              </div>
              <div class="form-text">آیدی (مثل @Minayeghasedak) یا لینک eitaa.com. اگر خالی ذخیره کنید، گزینه‌ی ایتا از پشتیبانی حذف می‌شود.</div>
              @error('social_eitaa') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
            </div>
 
            <div class="col-12 col-md-6">
              <div class="form-floating form-floating-outline">
                <input type="url" class="form-control" id="social_linkedin" name="social_linkedin" dir="ltr" value="{{ old('social_linkedin', $settings['social_linkedin'] ?? '') }}">
                <label for="social_linkedin">لینکدین</label>
              </div>
              @error('social_linkedin') <p class="text-danger small mt-1">{{ $message }}</p> @enderror
            </div>
          </div>
        </div>
      </div>
 
      <!-- مجوزها -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">نمادهای اعتماد / مجوزها</h5>
        </div>
        <div class="card-body">
          <div class="row g-4">
            <div class="col-12 col-md-6">
              @if(!empty($settings['license_image_1']))
                <img src="{{ asset($settings['license_image_1']) }}" alt="نماد ۱" class="d-block mb-2" style="max-width:100px;">
              @endif
              <label class="form-label">نماد اول</label>
              <input type="file" class="form-control" name="license_image_1" accept="image/*">
            </div>
            <div class="col-12 col-md-6">
              @if(!empty($settings['license_image_2']))
                <img src="{{ asset($settings['license_image_2']) }}" alt="نماد ۲" class="d-block mb-2" style="max-width:100px;">
              @endif
              <label class="form-label">نماد دوم</label>
              <input type="file" class="form-control" name="license_image_2" accept="image/*">
            </div>
          </div>
        </div>
      </div>
 
      <!-- کپی‌رایت -->
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title m-0">متن کپی‌رایت</h5>
        </div>
        <div class="card-body">
          <div class="form-floating form-floating-outline">
            <input type="text" class="form-control" id="footer_copyright" name="footer_copyright" value="{{ old('footer_copyright', $settings['footer_copyright'] ?? '') }}">
            <label for="footer_copyright">متن پایین فوتر</label>
          </div>
        </div>
      </div>
 
      <div class="d-flex justify-content-end gap-3">
        <button type="submit" class="btn btn-primary">ذخیره</button>
      </div>
    </form>
  </div>
  <!-- /Options-->
</div>
 
@endsection
 