@extends('admin.layouts.layoutMaster')
 
@section('title', ($product ? 'ویرایش محصول' : 'افزودن محصول') . ' - پنل مدیریت')
 
@section('content')
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span>
  <span>{{ $product ? 'ویرایش محصول' : 'افزودن محصول' }}</span>
</h4>
 
<form action="{{ $product ? route('admin.ecommerce.product.update', $product->id) : route('admin.ecommerce.product.store') }}" method="POST" enctype="multipart/form-data">
  @csrf
  @if($product)
    @method('PUT')
  @endif
 
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3">
    <div class="d-flex flex-column justify-content-center">
      <h4 class="mb-1 mt-3">{{ $product ? 'ویرایش محصول' : 'افزودن محصول جدید' }}</h4>
    </div>
    <div class="d-flex align-content-center flex-wrap gap-3">
      <a href="{{ route('admin.ecommerce.product.list') }}" class="btn btn-outline-secondary">انصراف</a>
      <button type="submit" class="btn btn-primary">{{ $product ? 'ذخیره تغییرات' : 'انتشار محصول' }}</button>
    </div>
  </div>
 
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
    <!-- ستون اول -->
    <div class="col-12 col-lg-8">
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title mb-0">اطلاعات محصول</h5>
        </div>
        <div class="card-body">
          <div class="form-floating form-floating-outline mb-4">
            <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $product->name ?? '') }}" placeholder="عنوان محصول">
            <label for="name">نام محصول</label>
          </div>
 
          @if($product)
<div class="form-floating form-floating-outline mb-4">
    <input type="text" class="form-control" value="{{ $product->sku }}" disabled>
    <label>کد کالا (خودکار)</label>
</div>
@endif
 
          <div class="form-floating form-floating-outline">
            <textarea class="form-control" id="description" name="description" style="height:120px" placeholder="توضیحات محصول">{{ old('description', $product->description ?? '') }}</textarea>
            <label for="description">توضیحات <span class="text-muted">(اختیاری)</span></label>
          </div>
        </div>
      </div>
 
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title mb-0">روایت این اثر</h5>
          <p class="text-muted small mb-0 mt-1">
            داستان و توضیح اختصاصی همین اثر که در بخش «روایت این اثر» صفحه‌ی محصول نمایش داده می‌شود.
            اگر خالی بگذارید، متن عمومی
            <a href="{{ route('admin.ecommerce.settings.details') }}" target="_blank">تنظیمات فروشگاه</a>
            (برای میناکاری یا فیروزه‌کوبی) نمایش داده می‌شود.
          </p>
        </div>
        <div class="card-body">
          <div class="form-floating form-floating-outline mb-4">
            <input type="text" class="form-control" id="story_title" name="story_title" maxlength="150"
                   value="{{ old('story_title', $product->story_title ?? '') }}" placeholder="عنوان روایت">
            <label for="story_title">عنوان روایت <span class="text-muted">(اختیاری)</span></label>
          </div>
 
          <div class="form-floating form-floating-outline">
            <textarea class="form-control" id="story_text" name="story_text" maxlength="5000"
                      style="height:200px" placeholder="متن روایت">{{ old('story_text', $product->story_text ?? '') }}</textarea>
            <label for="story_text">متن روایت <span class="text-muted">(اختیاری)</span></label>
          </div>
          <div class="form-text">بین پاراگراف‌ها Enter بزنید؛ در صفحه‌ی محصول همان خط‌ها و پاراگراف‌ها نمایش داده می‌شوند.</div>
        </div>
      </div>
 
      @php
        // عکس‌ها بر اساس order مرتب می‌شن: اولی = عکس اصلی، دومی = عکس هاور، بقیه = سایر عکس‌ها
        $sortedImages   = $product ? $product->images->sortBy('order')->values() : null;
        $primaryImage   = $sortedImages ? $sortedImages->get(0) : null;
        $secondaryImage = $sortedImages ? $sortedImages->get(1) : null;
        $otherImages    = $sortedImages ? $sortedImages->slice(2) : collect();
      @endphp
 
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title mb-0">تصاویر محصول</h5>
        </div>
        <div class="card-body">
 
          {{-- عکس اصلی --}}
          <div class="mb-4">
            <label class="form-label fw-bold d-block">عکس اصلی</label>
            <p class="text-muted small mb-2">همون عکسیه که همه‌جا (کارت فروشگاه، محصولات مرتبط، پیش‌فرض صفحه‌ی محصول) دیده می‌شه. هر عکسی با هر اندازه‌ای قبول است؛ سایت خودکار آن را برای هر کادر آماده می‌کند.</p>
            @if($primaryImage)
              <img src="{{ $primaryImage->thumb_url }}" alt="عکس اصلی فعلی" class="rounded mb-2 d-block" style="width:100px;height:100px;object-fit:cover;">
              <p class="text-muted small">آپلود عکس جدید، این عکس رو جایگزین می‌کنه.</p>
            @endif
            <input type="file" class="form-control" name="primary_image" accept="image/*" {{ $product ? '' : 'required' }}>
          </div>
 
          <hr class="my-4">
 
          {{-- عکس دوم / هاور --}}
          <div class="mb-4">
            <label class="form-label fw-bold d-block">عکس دوم <span class="text-muted fw-normal">(برای هاور کارت فروشگاه)</span></label>
            <p class="text-muted small mb-2">وقتی موس روی کارت این محصول توی فروشگاه بره، به‌جای عکس اصلی این عکس نشون داده می‌شه.</p>
            @if($secondaryImage)
              <img src="{{ $secondaryImage->thumb_url }}" alt="عکس دوم فعلی" class="rounded mb-2 d-block" style="width:100px;height:100px;object-fit:cover;">
              <p class="text-muted small">آپلود عکس جدید، این عکس رو جایگزین می‌کنه.</p>
            @endif
            <input type="file" class="form-control" name="secondary_image" accept="image/*">
          </div>
 
          <hr class="my-4">
 
          {{-- سایر عکس‌ها --}}
          <div>
            <label class="form-label fw-bold d-block">سایر عکس‌ها <span class="text-muted fw-normal">(فقط توی گالری صفحه‌ی محصول دیده می‌شن)</span></label>
 
            @if($otherImages->isNotEmpty())
              <div class="d-flex flex-wrap gap-3 mb-3">
                @foreach($otherImages as $img)
                  <div class="text-center">
                    <img src="{{ $img->thumb_url }}" class="rounded mb-1 d-block" style="width:80px;height:80px;object-fit:cover;">
                    <div class="form-check d-flex justify-content-center gap-1">
                      <input class="form-check-input" type="checkbox" name="delete_images[]" value="{{ $img->id }}" id="del-img-{{ $img->id }}">
                      <label class="form-check-label small text-danger" for="del-img-{{ $img->id }}">حذف</label>
                    </div>
                  </div>
                @endforeach
              </div>
            @endif
 
            <input type="file" class="form-control" name="other_images[]" accept="image/*" multiple>
            <p class="text-muted small mt-2 mb-0">می‌تونی چند عکس رو هم‌زمان انتخاب کنی؛ به عکس‌های فعلی اضافه می‌شن (عکس‌هایی که تیک «حذف» بخورن، موقع ذخیره پاک می‌شن).</p>
          </div>
 
        </div>
      </div>
 
      <!-- ویژگی‌های محصول -->
      <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0">ویژگی‌های محصول</h5>
          <button type="button" id="add-attribute-row" class="btn btn-sm btn-outline-primary">
            <i class="mdi mdi-plus"></i> افزودن ویژگی
          </button>
        </div>
        <div class="card-body">
 
          <div id="attributes-container">
            @php
              $existingAttributes = old(
                  'attributes',
                  $product ? $product->attributes->map(fn ($a) => ['label' => $a->label, 'value' => $a->value])->toArray() : []
              );
            @endphp
 
            @foreach ($existingAttributes as $index => $attr)
              <div class="row g-2 mb-2 attribute-row">
                <div class="col-5">
                  <input type="text" class="form-control" name="attributes[{{ $index }}][label]"
                         value="{{ $attr['label'] ?? '' }}" list="attribute-suggestions" placeholder="مثلاً جنس بدنه">
                </div>
                <div class="col-6">
                  <input type="text" class="form-control" name="attributes[{{ $index }}][value]"
                         value="{{ $attr['value'] ?? '' }}" placeholder="مثلاً مس و برنج">
                </div>
                <div class="col-1 d-flex align-items-center">
                  <button type="button" class="btn btn-sm btn-icon remove-attribute-row">
                    <i class="mdi mdi-close text-danger"></i>
                  </button>
                </div>
              </div>
            @endforeach
          </div>
 
          <datalist id="attribute-suggestions">
            <option value="جنس بدنه">
            <option value="جنس تزئین">
            <option value="ابعاد (طول×عرض×ارتفاع)">
            <option value="قطر">
            <option value="وزن">
            <option value="رنگ غالب">
            <option value="کاربرد">
            <option value="شهر/منطقه ساخت">
            <option value="نوع بسته‌بندی">
            <option value="دست‌ساز">
            <option value="قابلیت شست‌وشو">
          </datalist>
 
          <p class="text-muted small mb-0 mt-2">
            وقتی توی اسم ویژگی تایپ می‌کنی، چندتا پیشنهاد رایج نشون داده می‌شه؛ ولی می‌تونی هر اسم دلخواهی هم بنویسی.
            فقط ویژگی‌هایی که هم اسم هم مقدارشون پر باشه، توی صفحه محصول نشون داده می‌شن.
          </p>
        </div>
      </div>
    </div>
 
    <!-- ستون دوم -->
    <div class="col-12 col-lg-4">
      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title mb-0">قیمت و موجودی</h5>
        </div>
        <div class="card-body">
          <div class="form-floating form-floating-outline mb-4">
            <input type="number" class="form-control" id="price" name="price" value="{{ old('price', $product ? (int) $product->price : '') }}" placeholder="قیمت">
            <label for="price">قیمت اصلی (تومان)</label>
          </div>
 
          <div class="form-floating form-floating-outline">
            <input type="number" class="form-control" id="quantity" name="quantity" value="{{ old('quantity', $product->quantity ?? 0) }}" placeholder="تعداد">
            <label for="quantity">تعداد موجودی</label>
          </div>
        </div>
      </div>
 
      @php
        // مقدارهای فعلی تخفیف (برای ویرایش). پایان تخفیف به وقت ایران نمایش داده می‌شود.
        $curSale = $product && (int) $product->sale_price > 0 ? (int) $product->sale_price : null;
        $curPrice = $product ? (int) round($product->price) : 0;
        $curPercent = ($curSale && $curPrice > $curSale) ? (int) round((1 - $curSale / $curPrice) * 100) : null;
        $curEnds = $product && $product->sale_ends_at_utc
            ? $product->sale_ends_at_utc->copy()->setTimezone('Asia/Tehran')->format('Y-m-d\TH:i')
            : '';
      @endphp
 
      <div class="card mb-4" id="discount-card">
        <div class="card-header">
          <h5 class="card-title mb-0">تخفیف</h5>
          <p class="text-muted small mb-0 mt-1">
            درصد یا قیمت پس از تخفیف را وارد کنید؛ دیگری خودکار حساب می‌شود. هر دو خالی = بدون تخفیف.
            محصول تخفیف‌خورده در «پیشنهاد ویژه»ی صفحه‌ی اصلی نمایش داده می‌شود.
          </p>
        </div>
        <div class="card-body">
          @if ($product && $curSale && ! $product->is_on_sale)
            <div class="alert alert-warning py-2 small">تخفیف قبلی این محصول تمام شده است. برای فعال‌کردن دوباره، پایان تازه بگذارید یا خالی بگذارید.</div>
          @endif
 
          <div class="form-floating form-floating-outline mb-3">
            <input type="number" min="0" max="95" step="1" class="form-control" id="discount_percent" name="discount_percent"
                   value="{{ old('discount_percent', $curPercent) }}" placeholder="درصد">
            <label for="discount_percent">درصد تخفیف</label>
          </div>
 
          <div class="form-floating form-floating-outline mb-3">
            <input type="number" min="1" class="form-control" id="sale_price" name="sale_price"
                   value="{{ old('sale_price', $curSale) }}" placeholder="قیمت پس از تخفیف">
            <label for="sale_price">قیمت پس از تخفیف (تومان)</label>
          </div>
 
          <div class="form-floating form-floating-outline">
            <input type="datetime-local" class="form-control" id="sale_ends_at" name="sale_ends_at"
                   value="{{ old('sale_ends_at', $curEnds) }}">
            <label for="sale_ends_at">پایان تخفیف (اختیاری، به وقت ایران)</label>
          </div>
          <div class="form-text">خالی = تخفیف تا وقتی خودتان برندارید می‌ماند. با رسیدن به زمان پایان، قیمت خودکار به حالت عادی برمی‌گردد.</div>
 
          <p id="discount-preview" class="small mt-3 mb-0 text-success" hidden></p>
        </div>
      </div>
 
      @php
        $isEdit  = (bool) $product;
        $curType = old('product_type', $productType ?? 'shop');
      @endphp
      <div class="card mb-4" id="gift-card">
        <div class="card-header">
          <h5 class="card-title mb-0">نوع محصول و باکس هدیه</h5>
        </div>
        <div class="card-body">
          <input type="hidden" name="gift_form" value="1">

          @if ($isEdit)
            {{-- نوع محصول بعد از ساخت عوض نمی‌شود: محصول فروشگاه به صفحه‌ی هدیه نمی‌آید و برعکس --}}
            <input type="hidden" name="product_type" value="{{ $curType }}">
            <div class="alert {{ $curType === 'gift' ? 'alert-warning' : 'alert-secondary' }} small mb-3">
              @if ($curType === 'gift')
                <b>محصول هدیه</b> — از اول همراه باکس خودش فروخته می‌شود و فقط در صفحه‌ی «هدیه» است.
              @else
                <b>محصول فروشگاه</b> — در فروشگاه نمایش داده می‌شود و (اگر بخواهید) مشتری می‌تواند برایش باکس هدیه انتخاب کند.
              @endif
              نوع محصول بعد از ساخت قابل تغییر نیست.
            </div>
          @else
            <p class="small fw-medium mb-2">این محصول از چه نوعی است؟</p>
            <div class="form-check mb-2">
              <input class="form-check-input" type="radio" name="product_type" id="ptype-shop" value="shop" @checked($curType !== 'gift')>
              <label class="form-check-label" for="ptype-shop"><b>محصول فروشگاه</b> — در فروشگاه نمایش داده می‌شود؛ باکس هدیه‌اش را مشتری انتخاب می‌کند.</label>
            </div>
            <div class="form-check mb-3">
              <input class="form-check-input" type="radio" name="product_type" id="ptype-gift" value="gift" @checked($curType === 'gift')>
              <label class="form-check-label" for="ptype-gift"><b>محصول هدیه</b> — یک محصول جدید که از اول همراه باکس فروخته می‌شود و در صفحه‌ی «هدیه» است (قیمت آن را با باکس حساب کنید).</label>
            </div>
          @endif

          {{-- محصول هدیه --}}
          <div id="gift-type-gift" @if ($curType !== 'gift') style="display:none" @endif>
            <div class="form-check form-switch mb-1">
              <input class="form-check-input" type="checkbox" role="switch" id="show_in_shop" name="show_in_shop" value="1"
                     @checked(old('gift_form') ? old('show_in_shop') : ($isEdit ? ($product->show_in_shop ?? false) : false))>
              <label class="form-check-label" for="show_in_shop">در فروشگاه هم نمایش داده شود</label>
            </div>
            <p class="text-muted small mb-0">اگر خاموش باشد، این محصول فقط در صفحه‌ی «هدیه» دیده می‌شود. باکس برای این محصول جداگانه انتخاب یا فروخته نمی‌شود.</p>
          </div>

          {{-- محصول فروشگاه --}}
          <div id="gift-type-shop" @if ($curType === 'gift') style="display:none" @endif>
            <div class="form-check form-switch mb-3">
              <input class="form-check-input" type="checkbox" role="switch" id="gift_boxes_enabled" name="gift_boxes_enabled" value="1"
                     @checked(old('gift_form') ? old('gift_boxes_enabled') : ($isEdit ? ($product->gift_boxes_enabled ?? true) : true))>
              <label class="form-check-label" for="gift_boxes_enabled">مشتری بتواند برای این محصول باکس هدیه انتخاب کند</label>
            </div>

            @if ($giftBoxes->isEmpty())
              <div class="alert alert-warning small mb-0">
                هنوز باکسی نساخته‌اید. <a href="{{ route('admin.ecommerce.gift-box.create') }}" target="_blank" rel="noopener">ساخت باکس جدید</a>
              </div>
            @else
              <p class="small fw-medium mb-2">باکس‌های در دسترس برای این محصول</p>
              @foreach ($giftBoxes as $gb)
                @php
                  $attached = $attachedBoxes->get($gb->id);
                  $oldRow   = old('gift_boxes.' . $gb->id);
                  $isOn     = old('gift_form') ? ! empty($oldRow['enabled']) : (bool) $attached;
                  $override = old('gift_form') ? ($oldRow['price'] ?? '') : ($attached ? $attached->pivot->price_override : '');
                @endphp
                <div class="border rounded p-2 mb-2">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="gift-box-{{ $gb->id }}" name="gift_boxes[{{ $gb->id }}][enabled]" value="1" @checked($isOn)>
                    <label class="form-check-label" for="gift-box-{{ $gb->id }}">
                      {{ $gb->name }}
                      <small class="text-muted">— {{ $gb->price > 0 ? number_format($gb->price) . ' تومان' : 'رایگان' }}</small>
                      @unless ($gb->is_active)<span class="badge bg-label-secondary ms-1">غیرفعال</span>@endunless
                    </label>
                  </div>
                  <input type="text" inputmode="numeric" class="form-control form-control-sm mt-2" name="gift_boxes[{{ $gb->id }}][price]"
                         value="{{ $override }}" placeholder="قیمت اختصاصی برای این محصول (خالی = {{ number_format($gb->price) }} تومان)">
                </div>
              @endforeach
            @endif
          </div>
        </div>
      </div>

      @unless ($isEdit)
        <script>
          (function () {
            var gift = document.getElementById('gift-type-gift');
            var shop = document.getElementById('gift-type-shop');
            function sync() {
              var isGift = document.getElementById('ptype-gift').checked;
              gift.style.display = isGift ? '' : 'none';
              shop.style.display = isGift ? 'none' : '';
            }
            document.getElementById('ptype-shop').addEventListener('change', sync);
            document.getElementById('ptype-gift').addEventListener('change', sync);
            sync();
          })();
        </script>
      @endunless

      <div class="card mb-4">
        <div class="card-header">
          <h5 class="card-title mb-0">دسته‌بندی و وضعیت</h5>
        </div>
        <div class="card-body">
          {{-- فقط زیردسته‌ها قابل انتخاب‌اند. هر زیردسته زیر عنوان دسته‌ی اصلی‌اش
               (میناکاری / فیروزه‌کوبی) گروه‌بندی شده، تا اشتباه انتخاب نشود،
               مخصوصاً اگر هر دو هنر یک زیردسته‌ی هم‌نام داشته باشند. --}}
          @php
            $groupedCategories = $categories->groupBy(fn ($c) => $c->parent->name ?? 'بدون دسته‌ی اصلی');
          @endphp
 
          <div class="form-floating form-floating-outline mb-4">
            <select id="category_id" name="category_id" class="form-select">
              <option value="">انتخاب زیردسته</option>
              @foreach($groupedCategories as $parentName => $subcategories)
                <optgroup label="{{ $parentName }}">
                  @foreach($subcategories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id ?? '') == $category->id)>
                      {{ $category->name }} ({{ $parentName }})
                    </option>
                  @endforeach
                </optgroup>
              @endforeach
            </select>
            <label for="category_id">دسته‌بندی (زیردسته)</label>
          </div>
 
          @if($categories->isEmpty())
            <div class="alert alert-warning small mb-4">
              هنوز هیچ زیردسته‌ای ساخته نشده. اول از بخش «دسته‌بندی‌ها» یک زیردسته (مثلاً «بشقاب») زیر
              میناکاری یا فیروزه‌کوبی بسازید.
            </div>
          @else
            <p class="text-muted small mb-4">محصول همیشه در یک زیردسته قرار می‌گیرد؛ نام داخل پرانتز نشان می‌دهد زیردسته مال کدام هنر است.</p>
          @endif
 
          <div class="form-floating form-floating-outline">
            <select id="status" name="status" class="form-select">
              <option value="active" @selected(old('status', $product->status ?? 'active') == 'active')>فعال</option>
              <option value="inactive" @selected(old('status', $product->status ?? '') == 'inactive')>غیرفعال</option>
            </select>
            <label for="status">وضعیت</label>
          </div>
        </div>
      </div>
    </div>
  </div>
</form>
 
<script>
document.addEventListener('DOMContentLoaded', function () {
  var container = document.getElementById('attributes-container');
  var addBtn = document.getElementById('add-attribute-row');
 
  addBtn.addEventListener('click', function () {
    var index = container.querySelectorAll('.attribute-row').length;
 
    var row = document.createElement('div');
    row.className = 'row g-2 mb-2 attribute-row';
    row.innerHTML =
      '<div class="col-5">' +
        '<input type="text" class="form-control" name="attributes[' + index + '][label]" list="attribute-suggestions" placeholder="مثلاً جنس بدنه">' +
      '</div>' +
      '<div class="col-6">' +
        '<input type="text" class="form-control" name="attributes[' + index + '][value]" placeholder="مثلاً مس و برنج">' +
      '</div>' +
      '<div class="col-1 d-flex align-items-center">' +
        '<button type="button" class="btn btn-sm btn-icon remove-attribute-row"><i class="mdi mdi-close text-danger"></i></button>' +
      '</div>';
 
    container.appendChild(row);
  });
 
  container.addEventListener('click', function (e) {
    var removeBtn = e.target.closest('.remove-attribute-row');
    if (removeBtn) {
      removeBtn.closest('.attribute-row').remove();
    }
  });
 
  // ---------- تخفیف: درصد ↔ قیمت پس از تخفیف ----------
  var priceEl = document.getElementById('price');
  var percentEl = document.getElementById('discount_percent');
  var saleEl = document.getElementById('sale_price');
  var previewEl = document.getElementById('discount-preview');
 
  function num(el) { var n = parseFloat(el.value); return isNaN(n) ? 0 : n; }
  function fmt(n) { return Math.round(n).toLocaleString('en-US'); }
 
  function preview() {
    var price = num(priceEl), sale = num(saleEl);
    if (price > 0 && sale > 0 && sale < price) {
      previewEl.hidden = false;
      previewEl.textContent = 'مشتری ' + fmt(sale) + ' تومان می‌پردازد (به‌جای ' + fmt(price) + ' تومان).';
    } else {
      previewEl.hidden = true;
    }
  }
 
  percentEl.addEventListener('input', function () {
    var price = num(priceEl), p = num(percentEl);
    saleEl.value = (price > 0 && p > 0) ? Math.round(price * (1 - p / 100)) : '';
    preview();
  });
 
  saleEl.addEventListener('input', function () {
    var price = num(priceEl), s = num(saleEl);
    percentEl.value = (price > 0 && s > 0 && s < price) ? Math.round((1 - s / price) * 100) : '';
    preview();
  });
 
  // با عوض‌شدن قیمت اصلی، قیمت تخفیف‌خورده با همان درصد دوباره حساب می‌شود
  priceEl.addEventListener('input', function () {
    var price = num(priceEl), p = num(percentEl);
    if (p > 0) saleEl.value = price > 0 ? Math.round(price * (1 - p / 100)) : '';
    preview();
  });
 
  preview();
});
</script>
@endsection
