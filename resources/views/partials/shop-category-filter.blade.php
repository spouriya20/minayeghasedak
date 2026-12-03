{{--
    این partial لیست دسته‌بندی‌ها رو به‌صورت دو سطحی (سطح ۱ + سطح ۲) نشون می‌ده.
    چون هم توی سایدبار دسکتاپ و هم (در گذشته) توی پنل فیلتر موبایل استفاده می‌شد،
    از $idPrefix برای یکتا نگه‌داشتن id های HTML استفاده می‌کنیم.
 
    نکته: submit کردن فرم با تغییر چک‌باکس‌ها توی shop.blade.php (جاوااسکریپت)
    انجام می‌شه، نه اینجا.
 
    لینک‌های «مشاهده همه» از request()->fullUrlWithQuery() استفاده می‌کنن تا
    بقیه‌ی پارامترهای فعال (مثل مرتب‌سازی sort و عبارت جستجوی q) موقع رفتن
    به یه دسته‌ی دیگه از بین نرن؛ فقط categories عوض می‌شه و page حذف می‌شه.
--}}
@php
    $isAllActive = empty(request('categories')) && empty($activeCategory ?? null);
@endphp
 
<a href="{{ $shopUrl ?? route('shop') }}" class="shop-view-all-link {{ $isAllActive ? 'is-active' : '' }}">
    <i class="ri-apps-line"></i>
    مشاهده همه محصولات
</a>
 
@foreach ($categories as $level1)
    <div class="shop-cat-group">
        <div class="shop-cat-parent">
            <div class="shop-cat-item">
                <input
                    type="checkbox"
                    name="categories[]"
                    id="cat-{{ $idPrefix }}-{{ $level1->slug }}"
                    value="{{ $level1->id }}"
                    @checked(in_array($level1->id, request('categories', [])) || (isset($activeCategory) && $activeCategory && $activeCategory->id === $level1->id))
                />
                <label for="cat-{{ $idPrefix }}-{{ $level1->slug }}">{{ $level1->name }}</label>
            </div>
 
            <a href="{{ request()->fullUrlWithQuery(['categories' => [$level1->id], 'page' => null]) }}" class="shop-cat-viewall">
                مشاهده همه
                <i class="ri-arrow-left-s-line"></i>
            </a>
        </div>
 
        <div class="shop-cat-children">
            @foreach ($level1->children as $level2)
                <div class="shop-cat-item">
                    <input
                        type="checkbox"
                        name="categories[]"
                        id="cat-{{ $idPrefix }}-{{ $level2->slug }}"
                        value="{{ $level2->id }}"
                        @checked(in_array($level2->id, request('categories', [])) || (isset($activeCategory) && $activeCategory && $activeCategory->id === $level2->id))
                    />
                    <label for="cat-{{ $idPrefix }}-{{ $level2->slug }}">{{ $level2->name }}</label>
                </div>
            @endforeach
        </div>
    </div>
@endforeach
 