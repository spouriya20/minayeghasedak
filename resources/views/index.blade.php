@extends('layouts.app')
 
@section('title', 'مینای قاصدک | صفحه اصلی')
 
@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/home-v2.css') }}" />
 
  {{-- سئو: توضیح صفحه، Open Graph (پیش‌نمایش لینک) و داده‌ی ساختاریافته‌ی وب‌سایت (با جستجو) --}}
  @php
      $seoDesc = 'مینای قاصدک؛ مجموعه‌ای از صنایع دستی میناکاری و فیروزه‌کوبی، ساخته‌ی دست هنرمندان ایرانی. هر اثر یگانه است و شناسنامه‌ی اصالت دارد.';
 
      $seoProducts = collect($newestProducts)->filter(function ($p) {
          return $p->images->count() > 0;
      });
      $seoImage = $seoProducts->isNotEmpty() ? $seoProducts->first()->images->first()->url : null;
 
      $websiteSchema = [
          '@context' => 'https://schema.org',
          '@type' => 'WebSite',
          'name' => 'مینای قاصدک',
          'url' => url('/'),
          'inLanguage' => 'fa-IR',
          'potentialAction' => [
              '@type' => 'SearchAction',
              'target' => route('shop') . '?q={search_term_string}',
              'query-input' => 'required name=search_term_string',
          ],
      ];
      $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
  @endphp
 
  <meta name="description" content="{{ $seoDesc }}">
  <link rel="canonical" href="{{ url('/') }}">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="fa_IR">
  <meta property="og:site_name" content="مینای قاصدک">
  <meta property="og:title" content="مینای قاصدک | صنایع دستی میناکاری و فیروزه‌کوبی">
  <meta property="og:description" content="{{ $seoDesc }}">
  <meta property="og:url" content="{{ url('/') }}">
  @if ($seoImage)
    <meta property="og:image" content="{{ $seoImage }}">
    <meta name="twitter:card" content="summary_large_image">
  @endif
 
  <script type="application/ld+json">{!! json_encode($websiteSchema, $jsonFlags) !!}</script>
@endsection
 
@section('content')
  @php
      // نوار اعلان و اثر منتخب: از تنظیمات «صفحه‌ی اصلی سایت» توی پنل ادمین
      $announcement = \App\Support\HomeExtras::announcement();
      $featured     = \App\Support\HomeExtras::featuredProduct();
 
      $newest     = collect($newestProducts);
      $bestSeller = collect($bestSellerProducts);
      $special    = collect($specialOfferProducts);
      $posts      = collect($latestBlogPosts);
 
      // سه اثر اول از جدیدترین‌ها که عکس دارن، برای کارت‌های سمت چپ هیرو
      $heroProducts = $newest->filter(function ($p) {
          return $p->images->count() > 0;
      })->take(3)->values();
 
      // عکس بخش «داستان»: پرفروش‌ترین اثر دارای عکس (یا اولین اثر جدید دارای عکس)
      $storyProduct = $bestSeller->first(function ($p) {
          return $p->images->count() > 0;
      });
      if (! $storyProduct) {
          $storyProduct = $newest->first(function ($p) {
              return $p->images->count() > 0;
          });
      }
      $storyImage = $storyProduct ? $storyProduct->images->first() : null;
 
      // لینک دسته‌ی هر هنر (برای کارت‌های بخش «داستان»)، با تطبیق اسم
      // متن کوتاه کارت‌های هنر: از پنل ادمین («روایت اثر») یا پیش‌فرض
      $minaStory      = \App\Support\StoryContent::forFamily(false);
      $turquoiseStory = \App\Support\StoryContent::forFamily(true);
 
      $minaCategory     = collect($categories)->first(function ($c) { return str_contains($c->name, 'مینا'); });
      $turquoiseCategory = collect($categories)->first(function ($c) { return str_contains($c->name, 'فیروزه'); });
  @endphp
 
  <main class="hm">
 
    <!-- نوار اعلان (از پنل ادمین؛ کاربر می‌تونه ببندتش و تا وقتی متنش عوض نشه دوباره نمی‌آد) -->
    @if ($announcement)
      <div class="hm-announce" id="hm-announce"
           data-key="{{ md5($announcement['text'] . '|' . ($announcement['url'] ?? '')) }}">
        <div class="hm-wrap hm-announce-inner">
          <span class="hm-announce-dot">◆</span>
          @if ($announcement['url'])
            <a class="hm-announce-text" href="{{ $announcement['url'] }}">
              {{ $announcement['text'] }}
              <i class="ri-arrow-left-line"></i>
            </a>
          @else
            <span class="hm-announce-text">{{ $announcement['text'] }}</span>
          @endif
          <button type="button" class="hm-announce-close" id="hm-announce-close" aria-label="بستن">&times;</button>
        </div>
      </div>
      {{-- اگه کاربر قبلاً همین متن رو بسته باشه، همون لحظه (بدون پرش) مخفی می‌شه --}}
      <script>
        (function () {
            try {
                var bar = document.getElementById('hm-announce');
                if (bar && localStorage.getItem('mqAnnounceDismissed') === bar.dataset.key) bar.hidden = true;
            } catch (e) {}
        })();
      </script>
    @endif
 
    <!-- هیرو -->
    <section class="hm-hero">
      <div class="hm-wrap">
        <div class="hm-hero-grid">
 
          <div class="hm-hero-copy">
            <p class="hm-eyebrow">مینای قاصدک</p>
            <h1 class="hm-hero-title">به زیبایی گل، <span>به ظرافت قاصدک</span></h1>
            <p class="hm-hero-text">
              مجموعه‌ای از صنایع دستی میناکاری و فیروزه‌کوبی، ساخته‌ی دست هنرمندان ایرانی.
              هر اثر با صبر و دقت ساخته می‌شود و داستان خودش را دارد؛ اثری که می‌تواند سال‌ها بخشی از خانه‌ی شما باشد.
            </p>
 
            <div class="hm-hero-actions">
              <a href="{{ route('shop') }}" class="hm-btn hm-btn-primary">
                مشاهده‌ی فروشگاه
                <i class="ri-arrow-left-line"></i>
              </a>
              <a href="{{ route('aboutus') }}" class="hm-btn hm-btn-ghost">درباره‌ی ما</a>
            </div>
 
            <ul class="hm-hero-points">
              <li>ساخته‌ی دست هنرمندان ایرانی</li>
              <li>هر اثر یگانه است</li>
              <li>بسته‌بندی ایمن برای ارسال</li>
            </ul>
          </div>
 
          {{-- سه اثر تازه: سه کارت گنبدی روی هم (کارت وسط بزرگ و جلو، دو کارت دیگر پشتش) که با اسکریپت
               انتهای همین فایل هر چند ثانیه می‌چرخند. هر کارت با نسبت واقعی عکس خودش ساخته می‌شود
               (بدون برش و بدون حاشیه‌ی محو؛ نسبت بین ۰٫۸ تا ۱٫۴ نگه داشته می‌شود تا چیدمان به‌هم نریزد) --}}
          <div class="hm-hero-side">
            <div class="hm-hero-side-head">
              <p class="hm-eyebrow">تازه‌ترین آثار</p>
              <a href="{{ route('shop') }}" class="hm-link-all">مشاهده همه <i class="ri-arrow-left-line"></i></a>
            </div>
 
            @if ($heroProducts->isNotEmpty())
              <div class="hm-stack" id="hm-stack" role="group" aria-roledescription="carousel" aria-label="تازه‌ترین آثار">
                @foreach ($heroProducts as $heroProduct)
                  @php
                      $stackPos   = $loop->first ? 'center' : ($loop->iteration === 2 ? 'right' : 'left');
                      $heroImage  = $heroProduct->images->first();
                      $heroRatio  = max(0.8, $heroImage->detail_ratio);
                  @endphp
                  <a class="hm-stack-card is-{{ $stackPos }}"
                     style="aspect-ratio: {{ $heroRatio }}"
                     href="{{ route('product-detail', $heroProduct->slug) }}"
                     aria-label="{{ $heroProduct->name }}">
                    <img src="{{ $heroImage->detail_url }}"
                         alt="{{ $heroProduct->name }}"
                         width="1000" height="{{ (int) round(1000 / $heroRatio) }}"
                         decoding="async"
                         @if ($loop->first) fetchpriority="high" @endif>
                    <span class="hm-stack-glass">{{ $heroProduct->name }}</span>
                  </a>
                @endforeach
              </div>
 
              @if ($heroProducts->count() > 1)
                <div class="hm-stack-dots" id="hm-stack-dots">
                  @foreach ($heroProducts as $heroProduct)
                    <button type="button" class="hm-stack-dot {{ $loop->first ? 'is-active' : '' }}" aria-label="نمایش {{ $heroProduct->name }}"></button>
                  @endforeach
                </div>
              @endif
            @endif
          </div>
 
        </div>
      </div>
    </section>
 
    <!-- اخیراً دیده‌اید: از حافظه‌ی مرورگر خود کاربر پر می‌شه؛ اگه چیزی نباشه، مخفی می‌مونه -->
    <section class="hm-section hm-recent" id="hm-recent" hidden
             data-url-template="{{ route('product-detail', 'mqslug') }}">
      <div class="hm-wrap">
        <div class="hm-head">
          <div>
            <p class="hm-eyebrow">ادامه‌ی گشت‌وگذار</p>
            <h2 class="hm-title">اخیراً دیده‌اید</h2>
          </div>
          <div class="hm-head-tools">
            <div class="hm-nav" data-row-nav="hm-row-recent">
              <button type="button" data-dir="prev" aria-label="قبلی"><i class="ri-arrow-right-s-line"></i></button>
              <button type="button" data-dir="next" aria-label="بعدی"><i class="ri-arrow-left-s-line"></i></button>
            </div>
            <button type="button" class="hm-link-all hm-link-btn" id="hm-recent-clear">پاک کردن</button>
          </div>
        </div>
 
        <div class="hm-row" id="hm-row-recent"></div>
      </div>
    </section>
 
    <!-- دو هنر -->
    @if (collect($categories)->isNotEmpty())
      <section class="hm-section">
        <div class="hm-wrap">
          <div class="hm-head">
            <div>
              <p class="hm-eyebrow">دو هنر، یک مجموعه</p>
              <h2 class="hm-title">دسته‌بندی آثار</h2>
            </div>
          </div>
 
          <div class="hm-cats">
            @foreach ($categories as $category)
              @php
                  // پوستر کاشی این دسته (از پنل ادمین ← پوسترها)؛ نبود، عکس خود دسته نمایش داده می‌شود
                  $catPoster = null;
                  if (str_contains($category->name, 'مینا')) {
                      $catPoster = \App\Support\PosterSlots::poster('home_enamel');
                  } elseif (str_contains($category->name, 'فیروزه')) {
                      $catPoster = \App\Support\PosterSlots::poster('home_turquoise');
                  }
                  $catImage = $catPoster ? $catPoster->image : $category->image;
                  $catHref  = ($catPoster && filled($catPoster->link)) ? $catPoster->link : route('category.show', $category->slug);
                  $catAlt   = ($catPoster && filled($catPoster->title)) ? $catPoster->title : $category->name;
              @endphp
              <a class="hm-cat {{ $catImage ? '' : 'hm-cat-noimg' }}" href="{{ $catHref }}">
                @if ($catImage)
                  <img src="{{ asset($catImage) }}" alt="{{ $catAlt }}" width="960" height="1200" loading="lazy" decoding="async">
                @else
                  <span class="hm-cat-ornament">◆</span>
                @endif
                <div class="hm-cat-body">
                  <p class="hm-cat-name">{{ $category->name }}</p>
                  <span class="hm-cat-cta">مشاهده‌ی آثار <i class="ri-arrow-left-line"></i></span>
                </div>
              </a>
            @endforeach
          </div>
        </div>
      </section>
    @endif
 
    <!-- اثر منتخب (از پنل ادمین) -->
    @if ($featured)
      @php
          $featuredImage = $featured->images->first();
          $featuredRatio = $featuredImage ? $featuredImage->detail_ratio : round(5 / 6, 4);
          $featuredOut   = ! $featured->in_stock;
          $featuredRoot  = $featured->category;
          while ($featuredRoot && $featuredRoot->parent) {
              $featuredRoot = $featuredRoot->parent;
          }
          $featuredUrl = route('product-detail', $featured->slug);
          $featuredText = \Illuminate\Support\Str::limit(trim(strip_tags((string) $featured->description)), 220, '…');
      @endphp
      <section class="hm-section">
        <div class="hm-wrap">
          <div class="hm-featured">
            <a class="hm-featured-art" style="aspect-ratio: {{ $featuredRatio }}" href="{{ $featuredUrl }}" aria-label="{{ $featured->name }}">
              @if ($featuredImage)
                <img src="{{ $featuredImage->detail_url }}" alt="{{ $featured->name }}" width="1000" height="{{ (int) round(1000 / $featuredRatio) }}" loading="lazy" decoding="async">
              @else
                <span class="hm-featured-empty">◆</span>
              @endif
            </a>
 
            <div class="hm-featured-body">
              <p class="hm-featured-tag"><span class="hm-featured-tag-star">✦</span> منتخب ما</p>
              @if ($featuredRoot)
                <p class="hm-featured-cat">{{ $featuredRoot->name }}</p>
              @endif
              <h2 class="hm-featured-title">{{ $featured->name }}</h2>
 
              @if ($featuredText !== '')
                <p class="hm-featured-text">{{ $featuredText }}</p>
              @endif
 
              {{-- محصول ناموجود قیمت نداره (همون تصمیم بقیه‌ی صفحه‌ها) --}}
              @if (! $featuredOut)
                <p class="hm-featured-price"><strong>{{ number_format($featured->price) }}</strong><span>تومان</span></p>
              @else
                <p class="hm-featured-oos">این اثر در حال حاضر ناموجود است.</p>
              @endif
 
              <div class="hm-featured-actions">
                <a href="{{ $featuredUrl }}" class="hm-btn hm-btn-primary">مشاهده‌ی اثر <i class="ri-arrow-left-line"></i></a>
                <a href="{{ route('shop') }}" class="hm-btn hm-btn-ghost">همه‌ی آثار</a>
              </div>
            </div>
          </div>
        </div>
      </section>
    @endif
 
    <!-- پیشنهاد ویژه -->
    @if ($special->isNotEmpty())
      <section class="hm-section">
        <div class="hm-wrap">
          <div class="hm-offer">
            <div>
              <p class="hm-eyebrow">فرصتی محدود</p>
              <h2 class="hm-title">پیشنهاد ویژه</h2>
              <p class="hm-offer-note">آثار منتخب را پیش از پایان زمان ببینید.</p>
 
              {{-- شمارش معکوس فقط وقتی حداقل یکی از تخفیف‌ها زمان پایان داشته باشد نشان داده می‌شود (نزدیک‌ترین پایان).
                   جاوااسکریپت آن در انتهای همین فایل است؛ کلاس‌های قدیمی days/hours/minutes عمداً حذف شده‌اند
                   تا شمارنده‌ی ثابت ۳۶۵ روزه‌ی main.js دیگر روی آن اثر نگذارد. --}}
              @if ($specialOfferEndsAt)
                <div class="time-left-layout" role="timer" aria-label="زمان باقی‌مانده تا پایان تخفیف"
                     data-ends-at="{{ \Carbon\Carbon::parse($specialOfferEndsAt)->toIso8601String() }}">
                  <div><span data-cd="days">00</span> روز</div>
                  <div><span data-cd="hours">00</span> ساعت</div>
                  <div><span data-cd="minutes">00</span> دقیقه</div>
                  <div><span data-cd="seconds">00</span> ثانیه</div>
                </div>
              @endif
            </div>
 
            <div class="hm-row">
              @foreach ($special as $product)
                @include('partials.home-product-card', ['product' => $product])
              @endforeach
            </div>
          </div>
        </div>
      </section>
    @endif
 
    <!-- جدیدترین آثار -->
    @if ($newest->isNotEmpty())
      <section class="hm-section">
        <div class="hm-wrap">
          <div class="hm-head">
            <div>
              <p class="hm-eyebrow">تازه‌ترین‌ها</p>
              <h2 class="hm-title">جدیدترین آثار</h2>
            </div>
            <div class="hm-head-tools">
              <div class="hm-nav" data-row-nav="hm-row-newest">
                <button type="button" data-dir="prev" aria-label="قبلی"><i class="ri-arrow-right-s-line"></i></button>
                <button type="button" data-dir="next" aria-label="بعدی"><i class="ri-arrow-left-s-line"></i></button>
              </div>
              <a href="{{ route('shop') }}" class="hm-link-all">مشاهده همه <i class="ri-arrow-left-line"></i></a>
            </div>
          </div>
 
          <div class="hm-row" id="hm-row-newest">
            @foreach ($newest as $product)
              @include('partials.home-product-card', ['product' => $product])
            @endforeach
          </div>
        </div>
      </section>
    @endif
 
    <div class="hm-wrap"><div class="hm-divider"></div></div>
 
    <!-- داستان برند -->
    <section class="hm-section">
      <div class="hm-wrap">
        <div class="hm-story">
 
          @php $storyRatio = $storyImage ? $storyImage->detail_ratio : round(5 / 6, 4); @endphp
          <div class="hm-story-art" style="aspect-ratio: {{ $storyRatio }}">
            @if ($storyImage)
              <img src="{{ $storyImage->detail_url }}"
                   alt="{{ $storyProduct->name }}"
                   width="1000" height="{{ (int) round(1000 / $storyRatio) }}"
                   loading="lazy" decoding="async">
            @endif
          </div>
 
          <div>
            <p class="hm-eyebrow">داستان ما</p>
            <h2 class="hm-title">هر اثر، قصه‌ی دست و صبر هنرمند است</h2>
            <p class="hm-story-lead">
              مینای قاصدک از علاقه‌ی عمیق ما به صنایع دستی ایرانی شکل گرفت؛ جایی که اثرهای میناکاری و فیروزه‌کوبی
              را از دست هنرمندان به خانه‌ی شما می‌آوریم، با تجربه‌ی خریدی امن و دلنشین.
            </p>
 
            <div class="hm-crafts">
              <div class="hm-craft">
                <p class="hm-craft-title">میناکاری</p>
                <p class="hm-craft-text">{{ $minaStory['short_text'] }}</p>
                @if ($minaCategory)
                  <a class="hm-craft-link" href="{{ route('category.show', $minaCategory->slug) }}">مشاهده‌ی میناکاری‌ها <i class="ri-arrow-left-line"></i></a>
                @endif
              </div>
 
              <div class="hm-craft">
                <p class="hm-craft-title">فیروزه‌کوبی</p>
                <p class="hm-craft-text">{{ $turquoiseStory['short_text'] }}</p>
                @if ($turquoiseCategory)
                  <a class="hm-craft-link" href="{{ route('category.show', $turquoiseCategory->slug) }}">مشاهده‌ی فیروزه‌کوبی‌ها <i class="ri-arrow-left-line"></i></a>
                @endif
              </div>
            </div>
          </div>
 
        </div>
      </div>
    </section>
 
    <!-- پرفروش‌ها -->
    @if ($bestSeller->isNotEmpty())
      <section class="hm-section">
        <div class="hm-wrap">
          <div class="hm-head">
            <div>
              <p class="hm-eyebrow">انتخاب مشتریان</p>
              <h2 class="hm-title">آثار پرفروش</h2>
            </div>
            <div class="hm-head-tools">
              <div class="hm-nav" data-row-nav="hm-row-best">
                <button type="button" data-dir="prev" aria-label="قبلی"><i class="ri-arrow-right-s-line"></i></button>
                <button type="button" data-dir="next" aria-label="بعدی"><i class="ri-arrow-left-s-line"></i></button>
              </div>
              <a href="{{ route('shop') }}" class="hm-link-all">مشاهده همه <i class="ri-arrow-left-line"></i></a>
            </div>
          </div>
 
          <div class="hm-row" id="hm-row-best">
            @foreach ($bestSeller as $product)
              @include('partials.home-product-card', ['product' => $product])
            @endforeach
          </div>
        </div>
      </section>
    @endif
 
    <!-- چرا مینای قاصدک -->
    <section class="hm-section">
      <div class="hm-wrap">
        <div class="hm-head">
          <div>
            <p class="hm-eyebrow">اطمینان در خرید</p>
            <h2 class="hm-title">چرا مینای قاصدک؟</h2>
          </div>
        </div>
 
        <div class="hm-why">
          <div class="hm-why-item">
            <span class="hm-why-icon"><i class="ri-palette-line"></i></span>
            <p class="hm-why-title">ساخته‌ی دست هنرمندان ایرانی</p>
            <p class="hm-why-text">هر اثر با دست و صبر ساخته می‌شود و هیچ دو قطعه‌ای دقیقاً مثل هم نیست.</p>
          </div>
 
          <div class="hm-why-item">
            <span class="hm-why-icon"><i class="ri-shield-check-line"></i></span>
            <p class="hm-why-title">شناسنامه‌ی اصالت</p>
            <p class="hm-why-text">برای هر اثر یک کد کالا ثبت شده تا اصالت آن همیشه قابل پیگیری باشد.</p>
          </div>
 
          <div class="hm-why-item">
            <span class="hm-why-icon"><i class="ri-box-3-line"></i></span>
            <p class="hm-why-title">بسته‌بندی ایمن</p>
            <p class="hm-why-text">هر اثر با محافظ مناسب بسته‌بندی می‌شود تا سالم به دست شما برسد.</p>
          </div>
 
          <div class="hm-why-item">
            <span class="hm-why-icon"><i class="ri-customer-service-2-line"></i></span>
            <p class="hm-why-title">راهنمایی در انتخاب</p>
            <p class="hm-why-text">برای انتخاب اثر مناسب، از همین‌جا با ما در ارتباط باشید:</p>
 
            {{-- دکمه‌های راه‌های ارتباطی: لینک‌هاشون با JS از اطلاعات تماس سایت (تنظیمات ادمین) پر می‌شه.
                 هر راهی که تنظیم نشده باشه نشون داده نمی‌شه؛ اگه هیچ‌کدوم نباشه، کل ردیف مخفی می‌مونه --}}
            <div class="hm-channels" id="hm-channels" hidden>
              <a class="hm-channel hm-channel-wa" data-channel="whatsapp" href="#" target="_blank" rel="noopener" aria-label="واتساپ" title="واتساپ" hidden>
                @include('partials.icon-whatsapp')
              </a>
              <a class="hm-channel hm-channel-tg" data-channel="telegram" href="#" target="_blank" rel="noopener" aria-label="تلگرام" title="تلگرام" hidden>
                @include('partials.icon-telegram')
              </a>
              <a class="hm-channel hm-channel-eitaa" data-channel="eitaa" href="#" target="_blank" rel="noopener" aria-label="ایتا" title="ایتا" hidden>
                @include('partials.icon-eitaa')
              </a>
              <a class="hm-channel hm-channel-tel" data-channel="phone" href="#" aria-label="تماس تلفنی" title="تماس تلفنی" hidden>
                <i class="ri-phone-line"></i>
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>
 
    <!-- آخرین مقالات -->
    <section class="hm-section">
      <div class="hm-wrap">
        <div class="hm-head">
          <div>
            <p class="hm-eyebrow">آموزش و آگاهی</p>
            <h2 class="hm-title">آخرین مقالات</h2>
          </div>
          <div class="hm-head-tools">
            <a href="{{ route('blogs') }}" class="hm-link-all">همه‌ی مقالات <i class="ri-arrow-left-line"></i></a>
          </div>
        </div>
 
        @if ($posts->isNotEmpty())
          <div class="hm-blog">
            @foreach ($posts->take(4) as $post)
              <a class="hm-post" href="{{ route('blog-detail', $post->slug) }}">
                <div class="hm-post-img">
                  @if ($post->image)
                    <img src="{{ asset($post->image) }}" alt="{{ $post->title }}" loading="lazy" decoding="async">
                  @endif
                  @if ($post->category)
                    <span class="hm-post-cat">{{ $post->category }}</span>
                  @endif
                </div>
                <div class="hm-post-body">
                  <p class="hm-post-title">{{ $post->title }}</p>
                  @if (filled($post->excerpt))
                    <p class="hm-post-excerpt">{{ $post->excerpt }}</p>
                  @endif
                  <p class="hm-post-meta">{{ $post->reading_time }} دقیقه زمان مطالعه</p>
                </div>
              </a>
            @endforeach
          </div>
        @else
          <p class="hm-empty">هنوز مقاله‌ای منتشر نشده است.</p>
        @endif
      </div>
    </section>
 
    <!-- دعوت نهایی -->
    <section class="hm-section">
      <div class="hm-wrap">
        <div class="hm-cta">
          <div>
            <p class="hm-cta-title">اثر مناسب خانه‌ات را پیدا کن</p>
            <p class="hm-cta-text">همه‌ی آثار را ببین، یا برای انتخاب و سفارش با ما گفتگو کن.</p>
          </div>
          <div class="hm-cta-actions">
            <a href="{{ route('shop') }}" class="hm-btn hm-btn-primary">مشاهده‌ی فروشگاه</a>
            {{-- فقط وقتی دکمه‌ی شناور پشتیبانی توی صفحه هست نشون داده می‌شه (با JS) --}}
            <button type="button" class="hm-btn hm-btn-ghost" data-open-support hidden>گفتگو با پشتیبانی</button>
          </div>
        </div>
      </div>
    </section>
 
  </main>
 
  <script>
  document.addEventListener('DOMContentLoaded', function () {
 
      // ---------- نوار اعلان: بستن ----------
      var announceBar = document.getElementById('hm-announce');
      var announceClose = document.getElementById('hm-announce-close');
      if (announceBar && announceClose) {
          announceClose.addEventListener('click', function () {
              announceBar.hidden = true;
              try { localStorage.setItem('mqAnnounceDismissed', announceBar.dataset.key); } catch (e) {}
          });
      }
 
      // ---------- کارت‌های متحرک هیرو ----------
      // هر چند ثانیه: کارت سمت راست می‌آید وسط، کارت وسط می‌رود سمت چپ، و کارت سمت چپ از پشت به سمت
      // راست می‌رود؛ دور بعد دوباره همین‌طور. با ماوس روی کارت‌ها یا فوکوس، چرخش می‌ایستد.
      // کلیک روی کارت کناری آن را می‌آورد وسط؛ کلیک روی کارت وسط به صفحه‌ی اثر می‌رود.
      // نقطه‌های پایین و کشیدن انگشت (موبایل) هم همین کار را می‌کنند.
      var stack = document.getElementById('hm-stack');
      if (stack) {
          var stackCards = [].slice.call(stack.querySelectorAll('.hm-stack-card'));
          var stackDots = [].slice.call(document.querySelectorAll('.hm-stack-dot'));
          var posNames = ['center', 'right', 'left'].slice(0, stackCards.length);
          var STACK_INTERVAL = 4800;
          var stackTimer = null;
          var stackBusy = false;
          var stackSwiped = false;
          var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 
          var renderStack = function () {
              stackCards.forEach(function (card, i) {
                  card.classList.remove('is-center', 'is-left', 'is-right');
                  card.classList.add('is-' + posNames[i]);
              });
              stackDots.forEach(function (dot, i) {
                  dot.classList.toggle('is-active', posNames[i] === 'center');
              });
          };
 
          // dir > 0: راست ← وسط ← چپ ← راست | dir < 0: برعکس
          var stepStack = function (dir) {
              if (stackCards.length < 3 || stackBusy) return;
              stackBusy = true;
 
              var map = dir > 0
                  ? { center: 'left', right: 'center', left: 'right' }
                  : { center: 'right', left: 'center', right: 'left' };
              var hopped = [];
 
              stackCards.forEach(function (card, i) {
                  var from = posNames[i];
                  var to = map[from];
                  if ((from === 'left' && to === 'right') || (from === 'right' && to === 'left')) {
                      card.classList.add('is-hop');
                      hopped.push(card);
                  }
                  posNames[i] = to;
              });
 
              renderStack();
              void stack.offsetWidth;
              requestAnimationFrame(function () {
                  hopped.forEach(function (card) { card.classList.remove('is-hop'); });
              });
              setTimeout(function () { stackBusy = false; }, 900);
          };
 
          var stopStack = function () {
              clearInterval(stackTimer);
              stackTimer = null;
          };
 
          var startStack = function () {
              stopStack();
              if (reduceMotion || stackCards.length < 3) return;
              stackTimer = setInterval(function () { stepStack(1); }, STACK_INTERVAL);
          };
 
          var bringForward = function (index) {
              if (posNames[index] === 'right') stepStack(1);
              else if (posNames[index] === 'left') stepStack(-1);
              startStack();
          };
 
          stack.addEventListener('click', function (e) {
              var card = e.target.closest('.hm-stack-card');
              if (!card) return;
 
              if (stackSwiped) {
                  e.preventDefault();
                  return;
              }
 
              var index = stackCards.indexOf(card);
              if (stackCards.length >= 3 && posNames[index] !== 'center') {
                  e.preventDefault();
                  bringForward(index);
              }
          });
 
          stackDots.forEach(function (dot, i) {
              dot.addEventListener('click', function () { bringForward(i); });
          });
 
          var touchX = null;
          stack.addEventListener('touchstart', function (e) {
              touchX = e.touches[0].clientX;
              stopStack();
          }, { passive: true });
          stack.addEventListener('touchend', function (e) {
              if (touchX !== null) {
                  var dx = e.changedTouches[0].clientX - touchX;
                  if (Math.abs(dx) > 45) {
                      stackSwiped = true;
                      stepStack(dx < 0 ? 1 : -1);
                      setTimeout(function () { stackSwiped = false; }, 350);
                  }
              }
              touchX = null;
              startStack();
          }, { passive: true });
 
          stack.addEventListener('mouseenter', stopStack);
          stack.addEventListener('mouseleave', startStack);
          stack.addEventListener('focusin', stopStack);
          stack.addEventListener('focusout', startStack);
          document.addEventListener('visibilitychange', function () {
              if (document.hidden) stopStack(); else startStack();
          });
 
          renderStack();
          startStack();
      }
 
      // ---------- اخیراً دیده‌اید ----------
      // محصولات دیده‌شده توسط صفحه‌ی محصول توی localStorage همین مرورگر ثبت می‌شن (بدون قیمت).
      // اگه محصولی بعداً حذف یا غیرفعال شده باشه، لینکش به صفحه‌ی ۴۰۴ می‌ره (از مرورگر نمی‌شه فهمید).
      var recentSection = document.getElementById('hm-recent');
      var recentRow = document.getElementById('hm-row-recent');
      var recentClear = document.getElementById('hm-recent-clear');
 
      if (recentSection && recentRow) {
          var recent = [];
          try { recent = JSON.parse(localStorage.getItem('mqRecentViewed') || '[]'); } catch (e) { recent = []; }
          if (!Array.isArray(recent)) recent = [];
 
          recent = recent.filter(function (it) {
              return it && typeof it.slug === 'string' && typeof it.name === 'string';
          }).slice(0, 8);
 
          if (recent.length > 0) {
              var urlTemplate = recentSection.dataset.urlTemplate;
 
              recent.forEach(function (it) {
                  var card = document.createElement('a');
                  card.className = 'hm-card';
                  card.href = urlTemplate.replace('mqslug', encodeURIComponent(it.slug));
 
                  var imgBox = document.createElement('div');
                  imgBox.className = 'hm-card-img';
                  if (it.image) {
                      var img = document.createElement('img');
                      img.src = it.image;
                      img.alt = it.name;
                      img.loading = 'lazy';
                      img.decoding = 'async';
                      imgBox.appendChild(img);
                  } else {
                      var mark = document.createElement('span');
                      mark.className = 'hm-card-empty';
                      mark.textContent = '◆';
                      imgBox.appendChild(mark);
                  }
 
                  var body = document.createElement('div');
                  body.className = 'hm-card-body';
                  var title = document.createElement('p');
                  title.className = 'hm-card-title';
                  title.textContent = it.name;
                  title.title = it.name;
                  body.appendChild(title);
 
                  card.appendChild(imgBox);
                  card.appendChild(body);
                  recentRow.appendChild(card);
              });
 
              recentSection.hidden = false;
          }
 
          if (recentClear) {
              recentClear.addEventListener('click', function () {
                  try { localStorage.removeItem('mqRecentViewed'); } catch (e) {}
                  recentSection.hidden = true;
              });
          }
      }
 
      // ---------- راه‌های ارتباطی در بخش «راهنمایی در انتخاب» ----------
      var contactEl = document.getElementById('mq-contact');
      var channelsEl = document.getElementById('hm-channels');
 
      if (contactEl && channelsEl) {
          var contact = contactEl.dataset;
          var anyChannel = false;
 
          var enableChannel = function (name, href) {
              var el = channelsEl.querySelector('[data-channel="' + name + '"]');
              if (el && href) {
                  el.href = href;
                  el.hidden = false;
                  anyChannel = true;
              }
          };
 
          if (typeof window.mqWhatsAppLink === 'function') {
              enableChannel('whatsapp', window.mqWhatsAppLink('سلام، برای انتخاب اثر راهنمایی می‌خواهم.'));
          }
          enableChannel('telegram', contact.telegramUrl);
          enableChannel('eitaa', contact.eitaaUrl);
          if (contact.phone) enableChannel('phone', 'tel:' + contact.phone);
 
          channelsEl.hidden = !anyChannel;
      }
 
      // ---------- شمارش معکوس پیشنهاد ویژه ----------
      // زمان پایان از سرور می‌آید (UTC)؛ وقتی به صفر رسید یک بار صفحه دوباره بارگذاری می‌شود تا سرور
      // محصولاتِ تخفیف‌تمام‌شده را بردارد و اگر هیچ تخفیف فعالی نماند، کل بخش از صفحه محو شود.
      var countdown = document.querySelector('.time-left-layout[data-ends-at]');
      if (countdown) {
          var endTime = Date.parse(countdown.dataset.endsAt);
          var cdBoxes = {
              days: countdown.querySelector('[data-cd="days"]'),
              hours: countdown.querySelector('[data-cd="hours"]'),
              minutes: countdown.querySelector('[data-cd="minutes"]'),
              seconds: countdown.querySelector('[data-cd="seconds"]')
          };
          var cdTimer = null;
          var two = function (n) { return (n < 10 ? '0' : '') + n; };
 
          var finishCountdown = function () {
              clearInterval(cdTimer);
              var offer = countdown.closest('.hm-offer');
              try {
                  var key = 'mqOfferReload';
                  if (sessionStorage.getItem(key) !== String(endTime)) {
                      sessionStorage.setItem(key, String(endTime));
                      setTimeout(function () { window.location.reload(); }, 1500);
                      return;
                  }
              } catch (e) { /* حافظه غیرفعال: مستقیم پنهان می‌شود */ }
              // دوباره بارگذاری شده ولی هنوز نمایش داده می‌شود (مثلاً ساعت دستگاه عقب است): فقط تایمر را کنار بگذار
              countdown.hidden = true;
              if (offer && offer.parentNode && offer.parentNode.tagName === 'DIV') { /* بخش را سرور مدیریت می‌کند */ }
          };
 
          var tickCountdown = function () {
              var left = Math.max(0, Math.floor((endTime - Date.now()) / 1000));
              cdBoxes.days.textContent = two(Math.floor(left / 86400));
              cdBoxes.hours.textContent = two(Math.floor((left % 86400) / 3600));
              cdBoxes.minutes.textContent = two(Math.floor((left % 3600) / 60));
              cdBoxes.seconds.textContent = two(left % 60);
              if (left <= 0) finishCountdown();
          };
 
          if (isNaN(endTime) || !cdBoxes.days || !cdBoxes.hours || !cdBoxes.minutes || !cdBoxes.seconds) {
              countdown.hidden = true;
          } else {
              tickCountdown();
              cdTimer = setInterval(tickCountdown, 1000);
          }
      }
 
      // ---------- فلش‌های ردیف محصولات ----------
      document.querySelectorAll('[data-row-nav]').forEach(function (nav) {
          var row = document.getElementById(nav.dataset.rowNav);
          if (!row) return;
 
          var prev = nav.querySelector('[data-dir="prev"]');
          var next = nav.querySelector('[data-dir="next"]');
 
          // scrollBy فیزیکیه: توی صفحه‌ی راست‌به‌چپ، «بعدی» یعنی رفتن به چپ (مقدار منفی)
          var scrollRow = function (direction) {
              row.scrollBy({ left: direction * Math.max(row.clientWidth * 0.8, 240), behavior: 'smooth' });
          };
 
          if (next) next.addEventListener('click', function () { scrollRow(-1); });
          if (prev) prev.addEventListener('click', function () { scrollRow(1); });
 
          // اگه همه‌ی کارت‌ها توی یه نگاه جا شدن، فلش‌ها لازم نیستن
          var updateNav = function () {
              nav.hidden = row.scrollWidth <= row.clientWidth + 4;
          };
          updateNav();
          window.addEventListener('resize', updateNav);
      });
 
      // ---------- دکمه‌ی «گفتگو با پشتیبانی» ----------
      // دکمه‌ی شناور پشتیبانی (layout) رو باز می‌کنه؛ اگه اون دکمه توی صفحه نباشه (تنظیمات تماس خالیه)، این دکمه هم نمایش داده نمی‌شه
      var supportFab = document.getElementById('support-fab');
      document.querySelectorAll('[data-open-support]').forEach(function (btn) {
          if (!supportFab) return;
          btn.hidden = false;
          btn.addEventListener('click', function (e) {
              e.stopPropagation();
              supportFab.click();
          });
      });
  });
  </script>
@endsection
