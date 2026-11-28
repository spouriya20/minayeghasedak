{{-- کارت محصول صفحه‌ی اصلی: کل کارت لینکه (بدون دکمه‌ی سبد/علاقه‌مندی، تا صفحه‌ی اصلی به جاوااسکریپت اضافه نیاز نداشته باشه) --}}
@php
    $cardImage  = $product->images->first();
    $cardOutOfStock = ! $product->in_stock;
    $cardOnSale = ! $cardOutOfStock && $product->is_on_sale;

    // «جدید»: اثری که در ۱۴ روز اخیر ثبت شده (فقط اگر موجود و بدون تخفیف باشد؛ برچسب تخفیف اولویت دارد)
    $cardIsNew = ! $cardOutOfStock && ! $cardOnSale && $product->created_at && $product->created_at->gt(now()->subDays(14));

    // مبلغی که مشتری با تخفیف صرفه‌جویی می‌کند (فقط نمایشی)
    $cardSaved = $cardOnSale ? max(0, (int) $product->price - (int) $product->final_price) : 0;
@endphp
 
<a class="hm-card {{ $cardOnSale ? 'is-sale' : '' }}" href="{{ route('product-detail', $product->slug) }}">
    <div class="hm-card-img">
        @if ($cardImage)
            <img src="{{ $cardImage->thumb_url }}" alt="{{ $product->name }}" width="720" height="720" loading="lazy" decoding="async">
        @else
            <span class="hm-card-empty">◆</span>
        @endif
 
        @if ($cardOutOfStock)
            <span class="hm-card-badge">ناموجود</span>
        @elseif ($cardOnSale)
            <span class="hm-card-badge is-sale"><b>{{ $product->discount_percent }}٪</b><span>تخفیف</span></span>
        @elseif ($cardIsNew)
            <span class="hm-card-badge is-new">جدید</span>
        @endif
    </div>
 
    <div class="hm-card-body">
        <p class="hm-card-title" title="{{ $product->name }}">{{ $product->name }}</p>
 
        {{-- محصول ناموجود قیمت نداره (همون تصمیم صفحه‌ی فروشگاه و محصول) --}}
        <div class="hm-card-foot">
            @if ($cardOnSale)
                <p class="hm-card-oldrow">
                    <del class="hm-card-old">{{ number_format($product->price) }}</del>
                    @if ($cardSaved > 0)
                        <span class="hm-card-save">{{ number_format($cardSaved) }} تومان تخفیف</span>
                    @endif
                </p>
            @endif

            <p class="hm-card-price {{ $cardOnSale ? 'has-sale' : '' }}">
                @if (! $cardOutOfStock)
                    <strong>{{ number_format($product->final_price) }}</strong>
                    <span>تومان</span>
                @endif
            </p>
        </div>
    </div>
</a>
