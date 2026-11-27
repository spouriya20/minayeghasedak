@php
    // مقدارها از کنترلر میان؛ اگه صفحه‌ای این متغیرها رو نفرسته، فیلتر بدون محدودیت نشون داده می‌شه
    $priceMin    = $priceMin ?? null;
    $priceMax    = $priceMax ?? null;
    $priceBounds = $priceBounds ?? ['min' => null, 'max' => null];
    $priceActive = $priceMin !== null || $priceMax !== null;
 
    // خلاصه‌ی بازه‌ی فعال، فقط توی موبایل کنار عنوانِ جمع‌شده نشون داده می‌شه
    if ($priceMin !== null && $priceMax !== null) {
        $priceSummary = number_format($priceMin) . ' تا ' . number_format($priceMax) . ' تومان';
    } elseif ($priceMin !== null) {
        $priceSummary = 'از ' . number_format($priceMin) . ' تومان';
    } elseif ($priceMax !== null) {
        $priceSummary = 'تا ' . number_format($priceMax) . ' تومان';
    } else {
        $priceSummary = '';
    }
@endphp
 
{{-- فیلتر قیمت: داخل همون فرم GET صفحه‌ی فروشگاه قرار داره (همراه با دسته‌بندی، جستجو
     و مرتب‌سازی ارسال می‌شه). قیمت‌ها به تومان هستن.
     دسکتاپ: همیشه باز، داخل سایدبار.
     موبایل: به‌صورت یک گزینه‌ی جمع‌شده (عنوان + فلش) نشون داده می‌شه و با لمس باز می‌شه. --}}
<div class="shop-price-filter" id="shop-price-filter">
    <button type="button"
            class="shop-price-filter-title spf-toggle"
            aria-expanded="false"
            aria-controls="shop-price-filter-body">
        <i class="ri-price-tag-3-line"></i>
        <span>فیلتر قیمت</span>
        @if ($priceActive)
            <span class="spf-summary">{{ $priceSummary }}</span>
        @else
            <span class="spf-summary"></span>
        @endif
        <i class="ri-arrow-down-s-line spf-chevron"></i>
    </button>
 
    <div class="shop-price-filter-body" id="shop-price-filter-body">
        <div class="shop-price-filter-fields">
            <label class="spf-field">
                <span class="spf-label">از</span>
                <input type="text"
                       inputmode="numeric"
                       name="price_min"
                       class="spf-input"
                       value="{{ $priceMin !== null ? number_format($priceMin) : '' }}"
                       placeholder="{{ $priceBounds['min'] !== null ? number_format($priceBounds['min']) : '0' }}"
                       autocomplete="off"
                       aria-label="حداقل قیمت (تومان)">
            </label>
 
            <label class="spf-field">
                <span class="spf-label">تا</span>
                <input type="text"
                       inputmode="numeric"
                       name="price_max"
                       class="spf-input"
                       value="{{ $priceMax !== null ? number_format($priceMax) : '' }}"
                       placeholder="{{ $priceBounds['max'] !== null ? number_format($priceBounds['max']) : '' }}"
                       autocomplete="off"
                       aria-label="حداکثر قیمت (تومان)">
            </label>
        </div>
 
        <p class="spf-unit">قیمت‌ها به تومان</p>
 
        <div class="spf-actions">
            <button type="submit" class="spf-apply">اعمال فیلتر</button>
 
            @if ($priceActive)
                <a class="spf-clear" href="{{ request()->fullUrlWithoutQuery(['price_min', 'price_max', 'page']) }}">حذف فیلتر</a>
            @endif
        </div>
    </div>
</div>
 