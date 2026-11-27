{{-- کارت محصول صفحه‌ی اصلی: کل کارت لینکه (بدون دکمه‌ی سبد/علاقه‌مندی، تا صفحه‌ی اصلی به جاوااسکریپت اضافه نیاز نداشته باشه) --}}
@php
    $cardImage  = $product->images->first();
    $cardOutOfStock = ! $product->in_stock;
    $cardOnSale = ! $cardOutOfStock && $product->is_on_sale;
@endphp
 
<a class="hm-card" href="{{ route('product-detail', $product->slug) }}">
    <div class="hm-card-img">
        @if ($cardImage)
            <img src="{{ $cardImage->thumb_url }}" alt="{{ $product->name }}" width="720" height="720" loading="lazy" decoding="async">
        @else
            <span class="hm-card-empty">◆</span>
        @endif
 
        @if ($cardOutOfStock)
            <span class="hm-card-badge">ناموجود</span>
        @elseif ($cardOnSale)
            <span class="hm-card-badge is-sale">{{ $product->discount_percent }}٪ تخفیف</span>
        @endif
    </div>
 
    <div class="hm-card-body">
        <p class="hm-card-title" title="{{ $product->name }}">{{ $product->name }}</p>
 
        {{-- محصول ناموجود قیمت نداره (همون تصمیم صفحه‌ی فروشگاه و محصول) --}}
        <p class="hm-card-price">
            @if (! $cardOutOfStock)
                <strong>{{ number_format($product->final_price) }}</strong>
                <span>تومان</span>
                @if ($cardOnSale)
                    <del class="hm-card-old">{{ number_format($product->price) }}</del>
                @endif
            @endif
        </p>
    </div>
</a>
