{{--
    انتخابگر باکس هدیه (صفحه‌ی جزئیات محصول).
    ورودی‌ها: $giftBoxes (آرایه‌ی GiftBoxService::optionsPayload) ، $giftText (GiftSettings::all())
    قیمت‌های اینجا فقط «نمایشی» هستند؛ مرورگر فقط شناسه‌ی باکس را به سبد می‌فرستد و سرور قیمت را از دیتابیس می‌خواند.
--}}
@if (! empty($giftBoxes))
<section class="pd-gift" id="pd-gift" aria-labelledby="pd-gift-title">
    <div class="pd-gift-head">
        <span class="pd-gift-ic" aria-hidden="true"><i class="ri-gift-2-line"></i></span>
        <div>
            <h3 class="pd-gift-title" id="pd-gift-title">{{ $giftText['picker_title'] }}</h3>
            <p class="pd-gift-help">{{ $giftText['picker_help'] }}</p>
        </div>
    </div>

    <div class="pd-gift-options" role="radiogroup" aria-labelledby="pd-gift-title">
        {{-- گزینه‌ی پیش‌فرض: بدون باکس --}}
        <div class="pd-gift-opt is-selected" data-box-id="">
            <input class="pd-gift-input" type="radio" name="gift_box" id="pd-gift-none" value="" checked>
            <label class="pd-gift-card" for="pd-gift-none">
                <span class="pd-gift-radio" aria-hidden="true"></span>
                <span class="pd-gift-thumb pd-gift-thumb-none" aria-hidden="true"><i class="ri-archive-line"></i></span>
                <span class="pd-gift-text">
                    <strong>{{ $giftText['no_box_label'] }}</strong>
                    @if ($giftText['no_box_note'] !== '')<small>{{ $giftText['no_box_note'] }}</small>@endif
                </span>
                <span class="pd-gift-price is-free">رایگان</span>
            </label>
        </div>

        @foreach ($giftBoxes as $box)
            <div class="pd-gift-opt" data-box-id="{{ $box['id'] }}">
                <input class="pd-gift-input" type="radio" name="gift_box" id="pd-gift-{{ $box['id'] }}" value="{{ $box['id'] }}">
                <label class="pd-gift-card" for="pd-gift-{{ $box['id'] }}">
                    <span class="pd-gift-radio" aria-hidden="true"></span>
                    <span class="pd-gift-thumb" aria-hidden="true">
                        @if ($box['thumb'])
                            <img src="{{ $box['thumb'] }}" alt="" loading="lazy" decoding="async" width="64" height="64">
                        @else
                            <i class="ri-gift-2-line"></i>
                        @endif
                    </span>
                    <span class="pd-gift-text">
                        <strong>{{ $box['name'] }}</strong>
                        @if (filled($box['description']))<small>{{ $box['description'] }}</small>@endif
                    </span>
                    @if ($box['price'] > 0)
                        <span class="pd-gift-price"><b dir="ltr">+{{ number_format($box['price']) }}</b> <em>تومان</em></span>
                    @else
                        <span class="pd-gift-price is-free">رایگان</span>
                    @endif
                </label>

                @if (count($box['images']) > 0)
                    <button type="button" class="pd-gift-view" data-box-view="{{ $box['id'] }}" aria-haspopup="dialog">
                        <i class="ri-image-2-line" aria-hidden="true"></i>
                        <span>مشاهده تصاویر باکس</span>
                        @if (count($box['images']) > 1)<em>{{ count($box['images']) }} عکس</em>@endif
                    </button>
                @endif
            </div>
        @endforeach
    </div>

    @if ($giftText['box_note'] !== '')
        <p class="pd-gift-note"><i class="ri-heart-3-line" aria-hidden="true"></i> {{ $giftText['box_note'] }}</p>
    @endif

    <p class="pd-gift-total" id="pd-gift-total" aria-live="polite" hidden></p>
</section>

{{-- پنجره‌ی نمایش تصاویر باکس (با دکمه‌ی ضربدر بسته می‌شود؛ Esc و کلیک روی پس‌زمینه هم کار می‌کند) --}}
<div class="gb-modal" id="gb-modal" role="dialog" aria-modal="true" aria-labelledby="gb-modal-title" hidden>
    <div class="gb-backdrop" data-gb-close></div>
    <div class="gb-panel" tabindex="-1">
        <button type="button" class="gb-close" data-gb-close aria-label="بستن تصاویر باکس"><i class="ri-close-line" aria-hidden="true"></i></button>

        <div class="gb-stage">
            <button type="button" class="gb-nav gb-next" id="gb-next" aria-label="تصویر بعدی"><i class="ri-arrow-left-s-line" aria-hidden="true"></i></button>
            <img class="gb-img" id="gb-img" src="" alt="" decoding="async">
            <button type="button" class="gb-nav gb-prev" id="gb-prev" aria-label="تصویر قبلی"><i class="ri-arrow-right-s-line" aria-hidden="true"></i></button>
            <span class="gb-count" id="gb-count" aria-live="polite"></span>
        </div>

        <div class="gb-thumbs" id="gb-thumbs" role="tablist" aria-label="تصاویر باکس"></div>

        <div class="gb-foot">
            <div class="gb-info">
                <h4 id="gb-modal-title"></h4>
                <p id="gb-modal-price"></p>
            </div>
            <button type="button" class="gb-choose" id="gb-choose"><i class="ri-check-line" aria-hidden="true"></i> <span>انتخاب این باکس</span></button>
        </div>
    </div>
</div>

<script type="application/json" id="pd-gift-data">{!! json_encode($giftBoxes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
<script src="{{ asset('assets/js/gift-box.js') }}" defer></script>
@endif
