@extends('layouts.app')
 
@section('title', 'مینای قاصدک | ' . $product->name)
 
@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/product-detail-v2.css') }}" />
 
  {{-- سرعت: عکس اصلی گالری بزرگ‌ترین عنصر بالای صفحه است (LCP)؛ مرورگر از همان لحظه‌ی خواندن head آن را دانلود می‌کند --}}
  @if ($product->images->first())
      <link rel="preload" as="image" href="{{ $product->images->first()->detail_url }}" fetchpriority="high">
  @endif
 
  {{-- سئو: توضیح صفحه، Open Graph (پیش‌نمایش لینک در تلگرام/واتساپ/...) و داده‌ی ساختاریافته‌ی
       محصول برای گوگل. layout این بخش (styles) رو داخل <head> می‌ذاره. --}}
  @php
      $seoName   = $product->name;
      $seoDesc   = \Illuminate\Support\Str::limit(trim(strip_tags((string) $product->description)), 160, '…');
      $seoDesc   = $seoDesc !== '' ? $seoDesc : 'خرید ' . $seoName . ' از مینای قاصدک؛ فروشگاه صنایع دستی میناکاری و فیروزه‌کوبی.';
      $seoImages = $product->images->map(fn ($img) => $img->url)->take(5)->values()->all();
      $seoInStock = $product->quantity > 0;
 
      $seoCrumbs = [];
      $seoNode   = $product->category;
      while ($seoNode) {
          array_unshift($seoCrumbs, $seoNode);
          $seoNode = $seoNode->parent;
      }
 
      $breadcrumbItems = [
          ['@type' => 'ListItem', 'position' => 1, 'name' => 'خانه', 'item' => route('home')],
          ['@type' => 'ListItem', 'position' => 2, 'name' => 'فروشگاه', 'item' => route('shop')],
      ];
      foreach ($seoCrumbs as $seoCrumb) {
          $breadcrumbItems[] = [
              '@type' => 'ListItem',
              'position' => count($breadcrumbItems) + 1,
              'name' => $seoCrumb->name,
              'item' => route('category.show', $seoCrumb->slug),
          ];
      }
      $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => count($breadcrumbItems) + 1, 'name' => $seoName];
 
      $productSchema = [
          '@context' => 'https://schema.org',
          '@type' => 'Product',
          'name' => $seoName,
          'description' => $seoDesc,
          'brand' => ['@type' => 'Brand', 'name' => 'مینای قاصدک'],
      ];
      if (filled($product->sku)) {
          $productSchema['sku'] = $product->sku;
      }
      if (! empty($seoImages)) {
          $productSchema['image'] = $seoImages;
      }
      // قیمت فقط برای محصول موجود (مثل خود صفحه که قیمت ناموجود رو نشون نمی‌ده؛ داده‌ی ساختاریافته
      // باید با محتوای قابل‌دیدن یکی باشه). قیمت‌های سایت تومانه، ولی کد ارزِ استاندارد ریاله (IRR)،
      // پس ×۱۰ می‌شه.
      if ($seoInStock) {
          $productSchema['offers'] = [
              '@type' => 'Offer',
              'url' => url()->current(),
              'priceCurrency' => 'IRR',
              'price' => (string) ($product->final_price * 10),
              'availability' => 'https://schema.org/InStock',
              'itemCondition' => 'https://schema.org/NewCondition',
          ];
      }
      // تخفیف زمان‌دار: گوگل تا چه تاریخی قیمت معتبر است را می‌داند
      if ($seoInStock && $product->is_on_sale && $product->sale_ends_at_utc) {
          $productSchema['offers']['priceValidUntil'] = $product->sale_ends_at_utc->toDateString();
      }
      if ($product->reviews->count() > 0) {
          $productSchema['aggregateRating'] = [
              '@type' => 'AggregateRating',
              'ratingValue' => (string) round($product->reviews->avg('rating'), 1),
              'reviewCount' => (string) $product->reviews->count(),
          ];
      }
 
      $breadcrumbSchema = [
          '@context' => 'https://schema.org',
          '@type' => 'BreadcrumbList',
          'itemListElement' => $breadcrumbItems,
      ];
 
      // JSON_HEX_TAG جلوی بسته‌شدن زودهنگام تگ <script> با متن محصول رو می‌گیره
      $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
  @endphp
 
  <meta name="description" content="{{ $seoDesc }}">
  <link rel="canonical" href="{{ url()->current() }}">
  <meta property="og:type" content="product">
  <meta property="og:locale" content="fa_IR">
  <meta property="og:site_name" content="مینای قاصدک">
  <meta property="og:title" content="{{ $seoName }} | مینای قاصدک">
  <meta property="og:description" content="{{ $seoDesc }}">
  <meta property="og:url" content="{{ url()->current() }}">
  @if (! empty($seoImages))
      <meta property="og:image" content="{{ $seoImages[0] }}">
      <meta name="twitter:card" content="summary_large_image">
  @endif
 
  <script type="application/ld+json">{!! json_encode($productSchema, $jsonFlags) !!}</script>
  <script type="application/ld+json">{!! json_encode($breadcrumbSchema, $jsonFlags) !!}</script>
@endsection
 
@section('content')
    @php
        $isFavorited  = in_array($product->id, $favoriteProductIds ?? []);
        $reviewsCount = $product->reviews->count();
        $avgRating    = $reviewsCount ? round($product->reviews->avg('rating'), 1) : null;
        $isOutOfStock = $product->quantity <= 0;
        $maxQty       = max(1, min((int) $product->quantity, 99));
        $images       = $product->images;
        $mainImage    = $images->first();
        // کادر گالری هم‌نسبت خود عکس اصلی است: عکس کامل دیده می‌شود و کادر جای خالی ندارد
        $stageRatio   = $mainImage ? $mainImage->detail_ratio : round(5 / 6, 4);
 
        // زنجیره‌ی دسته‌بندی از دسته‌ی اصلی تا زیردسته‌ی محصول (برای breadcrumb و برچسب بالای عنوان).
        // کنترلر category.parent رو eager-load می‌کنه، پس query اضافه نمی‌زنه.
        $chain = [];
        $node  = $product->category;
        while ($node) {
            array_unshift($chain, $node);
            $node = $node->parent;
        }
        $rootCategory = $chain[0] ?? null;
 
        // متن‌های توضیحی بخش‌های «ساخت دست» و «روایت اثر» بسته به خانواده‌ی هنری (میناکاری / فیروزه‌کوبی)
        $isTurquoise = $rootCategory && str_contains($rootCategory->name, 'فیروزه');
 
        // متن‌های این بخش‌ها از پنل ادمین می‌آد (تنظیمات ← اطلاعات فروشگاه ← «روایت اثر») و برای
        // همه‌ی محصولات یک هنر یکسانه. هر فیلدی که خالی باشه، متن پیش‌فرض استفاده می‌شه.
        $storyContent   = \App\Support\StoryContent::forFamily((bool) $isTurquoise);
        $highlightTitle = $storyContent['highlight_title'];
        $highlightText  = $storyContent['highlight_text'];
 
        // «روایت این اثر»: اگر برای همین محصول در پنل ادمین (فرم محصول) عنوان یا متنی نوشته شده باشد
        // همان نمایش داده می‌شود؛ هر کدام که خالی باشد، متن عمومی بالا جایگزینش می‌شود.
        $storyTitle = filled($product->story_title) ? $product->story_title : $storyContent['story_title'];
        $storyText  = filled($product->story_text) ? $product->story_text : $storyContent['story_text'];
 
        $careTips = \App\Support\StoryContent::careTips();
 
        // سه ویژگی اول: کادر مشخصات کوتاه کنار قیمت؛ اگه بیشتر بود، جدول کامل پایین‌تر نشون داده می‌شه
        $attributes = $product->attributes;
        $shortSpecs = $attributes->take(3);
        $hasMoreSpecs = $attributes->count() > 3;
    @endphp
 
    <main class="pd">
        <div class="pd-wrap">
 
            <!-- مسیر -->
            <nav class="pd-breadcrumb" aria-label="مسیر صفحه">
                <a href="{{ route('home') }}">خانه</a>
                <i class="ri-arrow-left-s-line"></i>
                <a href="{{ route('shop') }}">فروشگاه</a>
                @foreach ($chain as $crumb)
                    <i class="ri-arrow-left-s-line"></i>
                    <a href="{{ route('category.show', $crumb->slug) }}">{{ $crumb->name }}</a>
                @endforeach
                <i class="ri-arrow-left-s-line"></i>
                <span class="pd-crumb-current">{{ $product->name }}</span>
            </nav>
 
            <!-- بخش بالا: گالری + اطلاعات و خرید -->
            <section class="pd-top">
 
                <!-- گالری -->
                <div class="pd-gallery">
                    <div class="pd-stage" id="pd-stage" style="aspect-ratio: {{ $stageRatio }}">
                        @if ($mainImage)
                            {{-- کادر با نسبت واقعی عکس ساخته می‌شود: عکس کشیده، بریده یا با حاشیه نمایش داده نمی‌شود.
                                 data-full نسخه‌ی zoom با همان نسبت است تا موقع زوم، تصویر نپرد. --}}
                            <img id="pd-stage-img"
                                 class="pd-stage-img"
                                 src="{{ $mainImage->detail_url }}"
                                 data-full="{{ $mainImage->detail_zoom_url }}"
                                 width="1000" height="{{ (int) round(1000 / $stageRatio) }}"
                                 alt="{{ $product->name }}"
                                 fetchpriority="high"
                                 decoding="async">
                        @else
                            <div class="pd-stage-empty">
                                <i class="ri-image-line"></i>
                                <span>تصویر محصول به‌زودی</span>
                            </div>
                        @endif
                        <span class="pd-stage-caption">◆ هنر دست ایران ◆</span>
                    </div>
 
                    @if ($images->count() > 1)
                        <div class="pd-thumbs" id="pd-thumbs">
                            @foreach ($images as $image)
                                <button type="button"
                                        class="pd-thumb {{ $loop->first ? 'is-active' : '' }}"
                                        data-full="{{ $image->detail_zoom_url }}"
                                        data-medium="{{ $image->detail_url }}"
                                        data-ratio="{{ $image->detail_ratio }}"
                                        aria-label="نمایش تصویر {{ $loop->iteration }}">
                                    <img src="{{ $image->thumb_url }}" alt="" width="240" height="240" loading="lazy" decoding="async">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
 
                <!-- اطلاعات و خرید: چیدمان مینیمال (عنوان ← قیمت و خرید ← توضیح ← مشخصات ← اطمینان) -->
                <div class="pd-info">

                    <div class="pd-eyebrow-row">
                        <p class="pd-eyebrow">
                            @if ($rootCategory)
                                <span>{{ $rootCategory->name }}</span>
                            @endif
                            @if ($product->category && $rootCategory && $product->category->id !== $rootCategory->id)
                                <span class="pd-eyebrow-dot">◆</span>
                                <span>{{ $product->category->name }}</span>
                            @endif
                        </p>
 
                        <div class="pd-actions">
                            <div class="pd-share">
                                <button type="button"
                                        class="pd-share-btn"
                                        id="pd-share-btn"
                                        aria-label="اشتراک‌گذاری"
                                        aria-haspopup="true"
                                        aria-expanded="false"
                                        title="اشتراک‌گذاری">
                                    <i class="ri-share-forward-line"></i>
                                </button>
 
                                <div class="pd-share-menu" id="pd-share-menu" hidden>
                                    <button type="button" class="pd-share-item" data-share="copy">
                                        <i class="ri-links-line"></i>
                                        <span>کپی لینک</span>
                                    </button>
                                    <a class="pd-share-item" data-share="telegram" href="#" target="_blank" rel="noopener">
                                        @include('partials.icon-telegram', ['class' => 'pd-share-ic pd-share-ic-tg'])
                                        <span>تلگرام</span>
                                    </a>
                                    <a class="pd-share-item" data-share="eitaa" href="#" target="_blank" rel="noopener">
                                        @include('partials.icon-eitaa', ['class' => 'pd-share-ic pd-share-ic-eitaa'])
                                        <span>ایتا</span>
                                    </a>
                                    <a class="pd-share-item" data-share="whatsapp" href="#" target="_blank" rel="noopener">
                                        @include('partials.icon-whatsapp', ['class' => 'pd-share-ic pd-share-ic-wa'])
                                        <span>واتساپ</span>
                                    </a>
                                </div>
                            </div>
 
                            <button type="button"
                                    class="pd-fav favorite-toggle-btn {{ $isFavorited ? 'is-active' : '' }}"
                                    data-product-id="{{ $product->id }}"
                                    title="علاقه‌مندی"
                                    aria-label="افزودن به علاقه‌مندی‌ها">
                                <i class="ri-heart-3-{{ $isFavorited ? 'fill' : 'line' }}"></i>
                            </button>
                        </div>
                    </div>

                    <h1 class="pd-title">{{ $product->name }}@if ($product->is_gift)<span class="pd-gift-tag"><i class="ri-gift-2-line" aria-hidden="true"></i> {{ $giftText['card_badge'] }}</span>@endif</h1>

                    <div class="pd-meta">
                        @if ($avgRating !== null)
                        <a href="#pd-reviews" class="pd-rating">
                            <span class="pd-rating-stars">
                                @for ($i = 1; $i <= 5; $i++)
                                    <i class="ri-star-s-{{ $i <= round($avgRating) ? 'fill' : 'line' }}"></i>
                                @endfor
                            </span>
                            <span>{{ $avgRating }} ({{ $reviewsCount }} نظر)</span>
                        </a>
                    @endif
                        <span>اثر دست‌ساز</span>
                        @if (filled($product->sku))
                            <span>کد <bdi>{{ $product->sku }}</bdi></span>
                        @endif
                    </div>

                    @if (filled($product->description))
                        <p class="pd-desc">{!! nl2br(e($product->description)) !!}</p>
                    @endif

                    <!-- قیمت و خرید -->
                    <div class="pd-buy">
                        @if (! $isOutOfStock)
                            {{-- محصول ناموجود قیمت نداره (طبق تصمیم صریح: قیمت پاک بشه، نه فقط کم‌رنگ) --}}
                            <p class="pd-price-label" id="pd-price-label">قیمت اثر</p>
                            <p class="pd-price">
                                <strong id="pd-price-now" data-base="{{ (int) $product->final_price }}">{{ number_format($product->final_price) }}</strong>
                                <span>تومان</span>
                                @if ($product->is_on_sale)
                                    <del class="pd-price-old" id="pd-price-old" data-base="{{ (int) round((float) $product->price) }}">{{ number_format($product->price) }}</del>
                                    <span class="pd-price-badge">{{ $product->discount_percent }}٪ تخفیف</span>
                                @endif
                            </p>
                            @if ($product->is_on_sale && $product->sale_ends_at_fa)
                                <p class="pd-sale-note">فرصت محدود: این تخفیف تا {{ $product->sale_ends_at_fa }} اعتبار دارد.</p>
                            @endif
                        @else
                            <p class="pd-oos">این اثر در حال حاضر ناموجود است.</p>
                        @endif
 
                        {{-- محصول هدیه: از اول همراه باکس خودش فروخته می‌شود (انتخاب باکس ندارد) --}}
                        @if ($product->is_gift)
                            <div class="pd-gift pd-gift-included">
                                <div class="pd-gift-head">
                                    <span class="pd-gift-ic" aria-hidden="true"><i class="ri-gift-2-line"></i></span>
                                    <div>
                                        <h3 class="pd-gift-title">{{ $giftText['included_title'] }}</h3>
                                        <p class="pd-gift-help">{{ $giftText['included_note'] }}</p>
                                    </div>
                                </div>
                            </div>
                        @else
                            {{-- باکس هدیه‌ی انتخابی (فقط برای محصولاتی که ادمین باکس برایشان فعال کرده) --}}
                            @include('partials.gift-box-picker')
                        @endif

                        <div class="pd-buy-row">
                            <button type="button" class="pd-cart-btn" id="pd-cart-btn" @disabled($isOutOfStock)>
                                <i class="ri-shopping-bag-3-line"></i>
                                <span class="pd-cart-label">افزودن به سبد خرید</span>
                            </button>
 
                            <div class="pd-qty" data-max="{{ $maxQty }}">
                                <button type="button" id="pd-qty-plus" aria-label="افزایش تعداد" @disabled($isOutOfStock)>
                                    <i class="ri-add-line"></i>
                                </button>
                                <span class="pd-qty-value" id="pd-qty-value">1</span>
                                <button type="button" id="pd-qty-minus" aria-label="کاهش تعداد" @disabled($isOutOfStock)>
                                    <i class="ri-subtract-line"></i>
                                </button>
                            </div>
                        </div>
 
                        {{-- سفارش از طریق واتساپ: با JS فقط وقتی نشون داده می‌شه که شماره/لینک واتساپ توی تنظیمات فروشگاه باشه --}}
                        <button type="button"
                                class="pd-wa-btn"
                                id="pd-wa-btn"
                                hidden
                                data-name="{{ $product->name }}"
                                data-sku="{{ $product->sku }}"
                                data-price="{{ (int) $product->final_price }}"
                                data-oos="{{ $isOutOfStock ? '1' : '0' }}">
                            @include('partials.icon-whatsapp')
                            <span>{{ $isOutOfStock ? 'استعلام در واتساپ' : 'سفارش از طریق واتساپ' }}</span>
                        </button>
                    </div>

                    

                    @if ($shortSpecs->isNotEmpty())
                        <div class="pd-specs">
                            @foreach ($shortSpecs as $spec)
                                <div class="pd-spec">
                                    <p class="pd-spec-label">{{ $spec->label }}</p>
                                    <p class="pd-spec-value">{{ $spec->value }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <ul class="pd-trust">
                        <li>
                            <span class="pd-trust-ic">✦</span>
                            <div>
                                <b>{{ $highlightTitle }}</b>
                                <p>{{ $highlightText }}</p>
                            </div>
                        </li>
                        <li>
                            <span class="pd-trust-ic">ق</span>
                            <div>
                                <b>شناسنامه‌ی اصالت مینای قاصدک</b>
                                <p>این اثر دست‌ساز است@if (filled($product->sku)) و با کد <bdi>{{ $product->sku }}</bdi> قابل پیگیری است@endif.</p>
                            </div>
                        </li>
                        <li>
                            <span class="pd-trust-ic"><i class="ri-box-3-line"></i></span>
                            <div>
                                <b>بسته‌بندی ایمن</b>
                                <p>هر اثر با محافظ مناسب بسته‌بندی می‌شود تا سالم به دست شما برسد.</p>
                            </div>
                        </li>
                    </ul>

                </div>
            </section>
 
            <div class="pd-divider"></div>
 
            <!-- روایت اثر + نگهداری -->
            <section class="pd-story">
                <div>
                    <p class="pd-section-eyebrow">روایت این اثر</p>
                    <h2 class="pd-section-title">{{ $storyTitle }}</h2>
                </div>
 
                {{-- nl2br(e(...)): متن امن می‌ماند (HTML اجرا نمی‌شود) ولی خط‌ها و پاراگراف‌هایی که
                     در پنل با Enter نوشته شده‌اند در صفحه هم دیده می‌شوند --}}
                <p class="pd-story-text">{!! nl2br(e($storyText)) !!}</p>
 
                <aside class="pd-care">
                    <p class="pd-care-title">نگهداری از اثر</p>
                    <ul>
                        @foreach ($careTips as $tip)
                            <li>{{ $tip }}</li>
                        @endforeach
                    </ul>
                </aside>
            </section>
 
            <!-- مشخصات کامل -->
            @if ($hasMoreSpecs)
                <section class="pd-attrs">
                    <p class="pd-section-eyebrow">جزئیات اثر</p>
                    <h2 class="pd-section-title">مشخصات کامل</h2>
                    <table class="pd-attrs-table">
                        <tbody>
                            @foreach ($attributes as $attribute)
                                <tr>
                                    <td>{{ $attribute->label }}</td>
                                    <td>{{ $attribute->value }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif
 
            <div class="pd-divider"></div>
 
            <!-- نظرات مشتریان -->
            <section class="pd-reviews" id="pd-reviews">
                <div>
                    <p class="pd-section-eyebrow">تجربه‌ی خریداران</p>
                    <h2 class="pd-section-title">نظرات ({{ $reviewsCount }})</h2>
 
                    @if ($reviewsCount > 0)
                        <div class="pd-review-list">
                            @foreach ($product->reviews as $review)
                                <article class="pd-review">
                                    <img src="{{ asset('assets/assets/photo/user.png') }}" alt="کاربر" class="pd-review-avatar" width="46" height="46" loading="lazy">
                                    <div class="pd-review-body">
                                        <div class="pd-review-top">
                                            <p class="pd-review-name">
                                                {{ $review->customer->name ?? 'کاربر' }}
                                                <span class="pd-review-date">{{ \App\Support\Jalali::format($review->created_at, false) }}</span>
                                            </p>
                                            <div class="pd-review-stars">
                                                @for ($i = 1; $i <= 5; $i++)
                                                    <i class="ri-star-s-{{ $i <= $review->rating ? 'fill' : 'line' }}"></i>
                                                @endfor
                                            </div>
                                        </div>
                                        <p class="pd-review-text">{{ $review->comment }}</p>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <p class="pd-empty">هنوز نظری برای این محصول ثبت نشده است.</p>
                    @endif
                </div>
 
                <div>
                    <div class="pd-review-form">
                        @auth('web')
                            @if (session('success'))
                                <div class="pd-alert pd-alert-success">{{ session('success') }}</div>
                            @endif
                            @error('comment')
                                <div class="pd-alert pd-alert-error">{{ $message }}</div>
                            @enderror
                            @error('rating')
                                <div class="pd-alert pd-alert-error">{{ $message }}</div>
                            @enderror
 
                            <p class="pd-review-form-title">ثبت نظر شما</p>
                            <form method="POST" action="{{ route('review.store', $product->slug) }}">
                                @csrf
                                <div class="star-rating-input">
                                    @for ($i = 5; $i >= 1; $i--)
                                        <input type="radio" id="star{{ $i }}" name="rating" value="{{ $i }}" @checked(old('rating') == $i)>
                                        <label for="star{{ $i }}"><i class="ri-star-fill"></i></label>
                                    @endfor
                                </div>
                                <textarea name="comment" rows="4" maxlength="2000" placeholder="نظر خود را بنویسید...">{{ old('comment') }}</textarea>
                                <button type="submit" class="pd-review-submit">ثبت نظر</button>
                            </form>
                        @else
                            <p class="pd-login-note">برای ثبت نظر، ابتدا <a href="{{ route('login') }}">وارد حساب کاربری</a> خود شوید.</p>
                        @endauth
                    </div>
                </div>
            </section>
 
            <!-- آثار مشابه -->
            @if ($relatedProducts->count())
                <section class="pd-related">
                    <div class="pd-related-head">
                        <div>
                            <p class="pd-section-eyebrow">پیشنهادهای هم‌خانواده</p>
                            <h2 class="pd-section-title">آثار مشابه</h2>
                        </div>
                        <a href="{{ route('shop', ['categories' => [$product->category_id]]) }}" class="pd-related-all">
                            مشاهده همه
                            <i class="ri-arrow-left-line"></i>
                        </a>
                    </div>
 
                    <div class="pd-related-grid">
                        @foreach ($relatedProducts as $related)
                            @php
                                $relatedImage = $related->images->first();
                                $relatedRoot  = $related->category;
                                while ($relatedRoot && $relatedRoot->parent) {
                                    $relatedRoot = $relatedRoot->parent;
                                }
                            @endphp
                            <a href="{{ route('product-detail', $related->slug) }}" class="pd-related-card">
                                <div class="pd-related-info">
                                    @if ($relatedRoot)
                                        <p class="pd-related-cat">{{ $relatedRoot->name }}</p>
                                    @endif
                                    <p class="pd-related-name" title="{{ $related->name }}">{{ $related->name }}</p>
                                    @if ($related->in_stock)
                                        <p class="pd-related-price">
                                            {{ number_format($related->final_price) }}
                                            <span>تومان</span>
                                        </p>
                                    @endif
                                </div>
                                <div class="pd-related-img">
                                    @if ($relatedImage)
                                        {{-- نسخه‌ی portrait (۵ به ۶، کوچک): هم‌نسبت کادر و سبک --}}
                                        <img src="{{ $relatedImage->portrait_url }}" alt="{{ $related->name }}" width="480" height="576" loading="lazy" decoding="async">
                                    @endif
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
 
        </div>
    </main>
 
    <!-- نوار خرید چسبان موبایل: وقتی کادر قیمت اصلی دیده نمی‌شه، قیمت و دکمه‌ی خرید پایین صفحه می‌مونه -->
    @if (! $isOutOfStock)
        <div class="pd-stickybar" id="pd-stickybar">
            <div class="pd-stickybar-price">
                <span>قیمت اثر</span>
                <strong><span id="pd-sticky-num">{{ number_format($product->final_price) }}</span> <small>تومان</small></strong>
            </div>
            <button type="button" class="pd-stickybar-btn" id="pd-stickybar-btn">
                <i class="ri-shopping-bag-3-line"></i>
                <span class="pd-stickybar-label">افزودن به سبد</span>
            </button>
        </div>
    @endif
 
    <div class="pd-toast" id="pd-toast" role="status" aria-live="polite"></div>
 
    <!-- لایت‌باکس موبایل -->
    <div class="pd-lightbox" id="pd-lightbox">
        <button type="button" class="pd-lightbox-close" id="pd-lightbox-close" aria-label="بستن">&times;</button>
        <img src="" alt="{{ $product->name }}" id="pd-lightbox-img">
        <div class="pd-lightbox-hint">برای بزرگ‌نمایی، با دو انگشت روی تصویر بکشید</div>
    </div>
 
    <script>
    document.addEventListener('DOMContentLoaded', function () {
 
        // ---------- علاقه‌مندی ----------
        var csrfToken = '{{ csrf_token() }}';
 
        function updateHeaderBadge(count) {
            document.querySelectorAll('.favorite-count-number').forEach(function (el) {
                el.textContent = count;
                // وقتی تعداد صفر بود نشونگر مخفیه؛ با اولین مورد باید دوباره دیده بشه
                el.style.display = count > 0 ? '' : 'none';
            });
        }
 
        var favoriteBtn = document.querySelector('.pd-fav');
        if (favoriteBtn) {
            favoriteBtn.addEventListener('click', function () {
                var btn = this;
                fetch('/favorite/toggle/' + btn.dataset.productId, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
                })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    var icon = btn.querySelector('i');
                    btn.classList.toggle('is-active', !!data.added);
                    icon.classList.toggle('ri-heart-3-fill', !!data.added);
                    icon.classList.toggle('ri-heart-3-line', !data.added);
                    updateHeaderBadge(data.count);
                });
            });
        }
 
        // ---------- گالری: عوض‌کردن تصویر اصلی با کلیک روی بندانگشتی ----------
        var stageImg = document.getElementById('pd-stage-img');
        var stage = document.getElementById('pd-stage');
        var thumbs = document.querySelectorAll('.pd-thumb');
 
        thumbs.forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                if (!stageImg) return;
                // عکس متوسط (سبک) نشون داده می‌شه؛ نسخه‌ی zoom فقط برای زوم و لایت‌باکسه
                stageImg.src = this.dataset.medium || this.dataset.full;
                stageImg.dataset.full = this.dataset.full;
                delete stageImg.dataset.zoomLoaded;
                stageImg.style.transform = 'scale(1)';
                // کادر با نسبت همین عکس عوض می‌شود تا عکس کامل و بدون جای خالی دیده شود
                if (this.dataset.ratio) stage.style.aspectRatio = this.dataset.ratio;
                thumbs.forEach(function (t) { t.classList.remove('is-active'); });
                this.classList.add('is-active');
            });
        });
 
        // ---------- زوم تصویر ----------
        var hasHover = window.matchMedia('(hover: hover)').matches;
 
        if (stage && stageImg) {
            if (hasHover) {
                // دسکتاپ: زوم دنبال‌کننده‌ی موس
                var ZOOM_LEVEL = 2.2;
 
                // موقع زوم، نسخه‌ی zoom (کیفیت بالا، هم‌نسبت همان کادر) جایگزین نسخه‌ی متوسط می‌شه؛
                // اول توی پس‌زمینه لود می‌شه تا عوض‌شدنش پرش نداشته باشه
                var loadFullForZoom = function () {
                    var full = stageImg.dataset.full;
                    if (!full || stageImg.dataset.zoomLoaded === full) return;
                    var pre = new Image();
                    pre.onload = function () {
                        if (stageImg.dataset.full === full) {
                            stageImg.src = full;
                            stageImg.dataset.zoomLoaded = full;
                        }
                    };
                    pre.src = full;
                };
 
                stage.addEventListener('mouseenter', function () {
                    loadFullForZoom();
                    stageImg.style.transform = 'scale(' + ZOOM_LEVEL + ')';
                });
 
                stage.addEventListener('mousemove', function (e) {
                    var rect = stage.getBoundingClientRect();
                    var x = ((e.clientX - rect.left) / rect.width) * 100;
                    var y = ((e.clientY - rect.top) / rect.height) * 100;
                    stageImg.style.transformOrigin = x + '% ' + y + '%';
                });
 
                stage.addEventListener('mouseleave', function () {
                    stageImg.style.transform = 'scale(1)';
                    stageImg.style.transformOrigin = 'center center';
                });
            } else {
                // موبایل: لایت‌باکس تمام‌صفحه با pinch-zoom
                var lightbox = document.getElementById('pd-lightbox');
                var lightboxImg = document.getElementById('pd-lightbox-img');
                var lightboxClose = document.getElementById('pd-lightbox-close');
 
                var closeLightbox = function () {
                    lightbox.classList.remove('is-open');
                    document.body.style.overflow = '';
                };
 
                stage.addEventListener('click', function () {
                    lightboxImg.src = stageImg.dataset.full || stageImg.src;
                    lightbox.classList.add('is-open');
                    document.body.style.overflow = 'hidden';
                });
 
                lightboxClose.addEventListener('click', closeLightbox);
                lightbox.addEventListener('click', function (e) {
                    if (e.target === lightbox) closeLightbox();
                });
            }
        }
 
        // ---------- اشتراک‌گذاری ----------
        // موبایل (صفحه‌ی لمسی): منوی اشتراک خود گوشی (تلگرام، واتساپ، ایتا و ...) باز می‌شه.
        // دسکتاپ: یه منوی کوچیک با «کپی لینک»، تلگرام و واتساپ.
        var shareBtn = document.getElementById('pd-share-btn');
        var shareMenu = document.getElementById('pd-share-menu');
        var toastEl = document.getElementById('pd-toast');
        var toastTimer = null;
 
        var showToast = function (message) {
            if (!toastEl) return;
            toastEl.textContent = message;
            toastEl.classList.add('is-visible');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function () { toastEl.classList.remove('is-visible'); }, 2200);
        };
 
        var copyText = function (text) {
            if (navigator.clipboard && window.isSecureContext) {
                return navigator.clipboard.writeText(text);
            }
            // مرورگرهای قدیمی یا آدرس غیرامن (http): روش جایگزین
            return new Promise(function (resolve, reject) {
                var ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                var ok = false;
                try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
                document.body.removeChild(ta);
                ok ? resolve() : reject();
            });
        };
 
        if (shareBtn && shareMenu) {
            var shareTitle = @json($product->name) + ' | مینای قاصدک';
            var shareUrl = window.location.origin + window.location.pathname;
 
            var setShareOpen = function (open) {
                shareMenu.hidden = !open;
                shareBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            };
 
            shareBtn.addEventListener('click', function (e) {
                e.stopPropagation();
 
                if (navigator.share && window.matchMedia('(hover: none)').matches) {
                    navigator.share({ title: shareTitle, text: shareTitle, url: shareUrl }).catch(function () {
                        /* کاربر خودش بستش؛ مهم نیست */
                    });
                    return;
                }
 
                if (shareMenu.hidden) {
                    var tg = shareMenu.querySelector('[data-share="telegram"]');
                    var ei = shareMenu.querySelector('[data-share="eitaa"]');
                    var wa = shareMenu.querySelector('[data-share="whatsapp"]');
                    if (tg) tg.href = 'https://t.me/share/url?url=' + encodeURIComponent(shareUrl) + '&text=' + encodeURIComponent(shareTitle);
                    if (ei) ei.href = 'https://eitaa.com/share/url?url=' + encodeURIComponent(shareUrl) + '&text=' + encodeURIComponent(shareTitle);
                    if (wa) wa.href = 'https://wa.me/?text=' + encodeURIComponent(shareTitle + '\n' + shareUrl);
                }
 
                setShareOpen(shareMenu.hidden);
            });
 
            shareMenu.addEventListener('click', function (e) {
                var item = e.target.closest('.pd-share-item');
                if (!item) return;
 
                if (item.dataset.share === 'copy') {
                    copyText(shareUrl)
                        .then(function () { showToast('لینک کپی شد'); })
                        .catch(function () { showToast('کپی نشد؛ لینک را از نوار آدرس بردارید'); });
                }
 
                setShareOpen(false);
            });
 
            document.addEventListener('click', function (e) {
                if (!shareMenu.hidden && !shareMenu.contains(e.target)) setShareOpen(false);
            });
 
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') setShareOpen(false);
            });
        }
 
        // ---------- تعداد و افزودن به سبد (فعلاً نمایشی؛ تا ساخت سیستم واقعی سبد خرید ذخیره نمی‌شود) ----------
        var qtyBox = document.querySelector('.pd-qty');
        var qtyValue = document.getElementById('pd-qty-value');
        var qtyPlus = document.getElementById('pd-qty-plus');
        var qtyMinus = document.getElementById('pd-qty-minus');
        var cartBtn = document.getElementById('pd-cart-btn');
 
        if (qtyBox && qtyValue) {
            var maxQty = parseInt(qtyBox.dataset.max || '99', 10);
            var qty = 1;
 
            qtyPlus.addEventListener('click', function () {
                if (qty < maxQty) qtyValue.textContent = ++qty;
            });
 
            qtyMinus.addEventListener('click', function () {
                if (qty > 1) qtyValue.textContent = --qty;
            });
        }
 
        // ---------- ثبت در «اخیراً دیده‌اید» ----------
        // فقط توی مرورگر خود کاربر (localStorage)، بدون دیتابیس و بدون ورود. قیمت عمداً ذخیره
        // نمی‌شه، چون ممکنه بعداً عوض بشه و صفحه‌ی اصلی قیمت کهنه نشون بده.
        try {
            var recentKey = 'mqRecentViewed';
            var recentItem = {
                slug: @json($product->slug),
                name: @json($product->name),
                image: @json($mainImage ? $mainImage->thumb_url : null)
            };
            var recentList = JSON.parse(localStorage.getItem(recentKey) || '[]');
            if (!Array.isArray(recentList)) recentList = [];
            recentList = recentList.filter(function (it) { return it && it.slug !== recentItem.slug; });
            recentList.unshift(recentItem);
            localStorage.setItem(recentKey, JSON.stringify(recentList.slice(0, 8)));
        } catch (e) { /* حافظه غیرفعاله یا پره: مهم نیست */ }
 
        // ---------- پشتیبانی و سفارش از طریق واتساپ ----------
        // دکمه‌ی شناور پشتیبانی (layout) با این اطلاعات، پیام «سؤال درباره‌ی همین اثر» می‌سازه
        var pageUrl = window.location.origin + window.location.pathname;
        window.mqSupportContext = { name: @json($product->name), url: pageUrl };
 
        var waBtn = document.getElementById('pd-wa-btn');
        if (waBtn && typeof window.mqWhatsAppLink === 'function' && window.mqWhatsAppLink('x')) {
            waBtn.hidden = false;
 
            waBtn.addEventListener('click', function () {
                var d = waBtn.dataset;
                var qtyEl = document.getElementById('pd-qty-value');
                var lines;
 
                if (d.oos === '1') {
                    lines = [
                        'سلام، درباره‌ی این اثر که ناموجود است سؤال دارم:',
                        '• ' + d.name
                    ];
                } else {
                    lines = [
                        'سلام، می‌خواهم این اثر را سفارش بدهم:',
                        '• ' + d.name,
                        '• تعداد: ' + (qtyEl ? qtyEl.textContent.trim() : '1')
                    ];
                    if (d.box) lines.push('• باکس هدیه: ' + d.box);
                    lines.push('• قیمت واحد' + (d.box ? ' (با باکس)' : '') + ': ' + Number(d.price).toLocaleString('en-US') + ' تومان');
                }
 
                if (d.sku) lines.push('• کد: ' + d.sku);
                lines.push(pageUrl);
 
                var link = window.mqWhatsAppLink(lines.join('\n'));
                if (link) window.open(link, '_blank', 'noopener');
            });
        }
 
        // ---------- نوار خرید چسبان موبایل ----------
        // فقط وقتی دیده می‌شه که نه کادر قیمت اصلی روی صفحه باشه و نه فوتر (تا چیزی رو نپوشونه)
        var stickyBar = document.getElementById('pd-stickybar');
        var stickyBtn = document.getElementById('pd-stickybar-btn');
        var buyCard = document.querySelector('.pd-buy');
        var siteFooter = document.querySelector('.site-footer');
 
        if (stickyBar && buyCard && 'IntersectionObserver' in window) {
            var buyVisible = false;
            var footerVisible = false;
 
            var updateStickyBar = function () {
                stickyBar.classList.toggle('is-visible', !buyVisible && !footerVisible);
            };
 
            new IntersectionObserver(function (entries) {
                buyVisible = entries[0].isIntersecting;
                updateStickyBar();
            }).observe(buyCard);
 
            if (siteFooter) {
                new IntersectionObserver(function (entries) {
                    footerVisible = entries[0].isIntersecting;
                    updateStickyBar();
                }).observe(siteFooter);
            }
 
            if (stickyBtn && cartBtn) {
                var stickyLabel = stickyBtn.querySelector('.pd-stickybar-label');
                var stickyTimer = null;
 
                stickyBtn.addEventListener('click', function () {
                    // همون رفتار دکمه‌ی اصلی (با تعداد انتخاب‌شده) اجرا می‌شه
                    cartBtn.click();
                    stickyLabel.textContent = 'اضافه شد';
                    clearTimeout(stickyTimer);
                    stickyTimer = setTimeout(function () {
                        stickyLabel.textContent = 'افزودن به سبد';
                    }, 1800);
                });
            }
        }
 
        if (cartBtn) {
            var cartLabel = cartBtn.querySelector('.pd-cart-label');
            var cartTimer = null;
 
            cartBtn.addEventListener('click', function () {
                if (this.disabled) return;
                cartBtn.classList.add('is-added');
                cartLabel.textContent = 'به سبد خرید اضافه شد';
                clearTimeout(cartTimer);
                cartTimer = setTimeout(function () {
                    cartBtn.classList.remove('is-added');
                    cartLabel.textContent = 'افزودن به سبد خرید';
                }, 1800);
            });
        }
    });
    </script>
@endsection
