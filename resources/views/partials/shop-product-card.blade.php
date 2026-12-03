@php
    // images آماده مرتب‌شده بر اساس order میاد (از کنترلر)
    $primaryImage   = $product->images->first();
    $secondaryImage = $product->images->skip(1)->first();
    $isFavorited    = in_array($product->id, $favoriteProductIds ?? []);
    $maxQty         = $product->quantity ?? 99;
    $isOutOfStock   = ! $product->in_stock;
    $isOnSale       = ! $isOutOfStock && $product->is_on_sale;
    // «جدید»: اثری که در ۱۴ روز اخیر ثبت شده (فقط اگر موجود و بدون تخفیف باشد؛ برچسب تخفیف اولویت دارد)
    $isNew          = ! $isOutOfStock && ! $isOnSale && $product->created_at && $product->created_at->gt(now()->subDays(14));
 
    // کارت‌های اول صفحه (بالای صفحه، بدون اسکرول) فوری لود می‌شن و کارت اول اولویت بالا داره
    // (برای سرعت دیده‌شدن صفحه)؛ بقیه lazy هستن. صفحه‌هایی که imgIndex نمی‌فرستن (مثل
    // کارت‌های اسکرول بی‌نهایت) پیش‌فرض lazy می‌شن.
    $imgIndex = $imgIndex ?? 99;
    $imgEager = $imgIndex < 3;
 
    // برچسب دسته‌بندی فقط اسم دسته‌ی اصلی (سطح ۱: میناکاری / فیروزه‌کوبی) رو نشون می‌ده.
    // محصول به دسته‌ی سطح ۳ وصله، پس از اون به‌سمت بالا (parent) می‌ریم تا به ریشه برسیم.
    // کنترلر category.parent.parent.parent رو eager-load می‌کنه، پس این حلقه query اضافه نمی‌زنه.
    $rootCategory = $product->category;
    while ($rootCategory && $rootCategory->parent) {
        $rootCategory = $rootCategory->parent;
    }
@endphp
 
<div class="shop-product-card {{ $isOutOfStock ? 'is-out-of-stock' : '' }}" data-product-id="{{ $product->id }}">
 
    {{-- ناحیه‌ی عکس: خود عکس‌ها داخل لینک هستن، ولی برچسب‌ها بیرون از لینک و روی عکس می‌شینن --}}
    <div class="shop-product-card-image-wrap">
        <a href="{{ route('product-detail', $product->slug) }}" class="a-unset shop-product-card-image-link" aria-label="{{ $product->name }}">
            @if ($primaryImage)
                <img class="shop-product-card-image shop-product-card-image-primary"
                     src="{{ $primaryImage->thumb_url }}"
                     alt="{{ $product->name }}"
                     width="720" height="720"
                     decoding="async"
                     @if ($imgEager) loading="eager" @if ($imgIndex === 0) fetchpriority="high" @endif @else loading="lazy" @endif>
            @else
                {{-- بدون عکس: جایگزین CSS محلی (به‌جای گرفتن عکس از سایت بیرونی) --}}
                <div class="shop-product-card-image shop-product-card-image-empty">
                    <i class="ri-image-line"></i>
                    <span>بدون تصویر</span>
                </div>
            @endif
 
            {{-- عکس دوم (هاور) فقط وقتی وجود داره رندر می‌شه و عمداً src نداره: آدرسش توی
                 data-src می‌مونه و با اولین هاور (JS صفحه) لود می‌شه. پس توی موبایل و برای
                 کارت‌هایی که کسی روشون هاور نمی‌کنه، اصلاً دانلود نمی‌شه --}}
            @if ($secondaryImage)
                <img class="shop-product-card-image shop-product-card-image-secondary"
                     data-src="{{ $secondaryImage->thumb_url }}"
                     alt=""
                     aria-hidden="true"
                     decoding="async">
            @endif
        </a>
 
        @if ($isOutOfStock)
            <span class="shop-product-card-badge">ناموجود</span>
        @elseif ($isOnSale)
            <span class="shop-product-card-badge is-sale"><b>{{ $product->discount_percent }}٪</b><span>تخفیف</span></span>
        @endif

        {{-- فقط در صفحه‌ی هدیه: نشان کوچک «مناسب هدیه» روبه‌روی برچسب‌های دیگر --}}
        @if (! empty($giftCards))
            <span class="shop-gift-ribbon"><i class="ri-gift-2-line" aria-hidden="true"></i>{{ $giftBadge ?? 'مناسب هدیه' }}</span>
        @endif
 
    </div>
 
    <div class="shop-product-card-body">
        @if ($rootCategory)
            <p class="shop-product-card-category">{{ $rootCategory->name }}</p>
        @endif
 
        <a href="{{ route('product-detail', $product->slug) }}" class="a-unset shop-product-card-title-link">
            <p class="shop-product-card-title" title="{{ $product->name }}">{{ $product->name }}</p>
        </a>
 
        <div class="shop-product-card-bottom">
            {{-- محصول ناموجود قیمت نداره (طبق تصمیم صریح: قیمت پاک بشه، نه فقط کم‌رنگ) --}}
            @if (! $isOutOfStock)
                <span class="shop-product-card-price {{ $isOnSale ? 'has-sale' : '' }}">
                    @if ($isOnSale)
                        <del class="shop-card-old">{{ number_format($product->price) }}</del>
                    @endif
                    <strong>{{ number_format($product->final_price) }}</strong><span>تومان</span>
                </span>
            @else
                <span></span>
            @endif
 
            <div class="shop-product-card-actions" data-max-qty="{{ $maxQty }}">
                <!-- حالت پیش‌فرض: افزودن به سبد + علاقه‌مندی -->
                <div class="spc-actions-default">
                    <button type="button" class="spc-icon-btn spc-cart-btn" title="{{ $isOutOfStock ? 'ناموجود' : 'افزودن به سبد خرید' }}" aria-label="{{ $isOutOfStock ? 'ناموجود' : 'افزودن به سبد خرید' }}" {{ $isOutOfStock ? 'disabled' : '' }}>
                        <i class="ri-shopping-cart-line"></i>
                    </button>
                    <button type="button" class="spc-icon-btn spc-favorite-btn favorite-toggle-btn {{ $isFavorited ? 'is-active' : '' }}" data-product-id="{{ $product->id }}" title="علاقه‌مندی" aria-label="علاقه‌مندی">
                        <i class="ri-heart-3-{{ $isFavorited ? 'fill' : 'line' }}"></i>
                    </button>
                </div>
 
                <!-- حالت «افزوده‌شد»: انتخاب تعداد + مشاهده سبد خرید
                     (فعلاً فقط نمایشی است تا سیستم واقعی سبد خرید ساخته بشه) -->
                <div class="spc-actions-added">
                    <div class="spc-qty-stepper">
                        <button type="button" class="spc-qty-minus">−</button>
                        <span class="spc-qty-value">1</span>
                        <button type="button" class="spc-qty-plus">+</button>
                    </div>
                    <a href="#" class="spc-view-cart-link">مشاهده سبد خرید</a>
                </div>
            </div>
        </div>
    </div>
</div>
