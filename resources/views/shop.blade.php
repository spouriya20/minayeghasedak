@extends('layouts.app')
 
@php
  // صفحه‌ی هدیه (/gift) از همین ویو استفاده می‌کند؛ کنترلرش giftPage/giftText/shopUrl را می‌فرستد
  $giftPage = $giftPage ?? false;
  $giftText = $giftText ?? [];
  $shopUrl  = $shopUrl ?? route('shop');
@endphp
@section('title', $giftPage ? ($giftText['meta_title'] ?? 'هدیه | مینای قاصدک') : 'مینای قاصدک | ' . ($activeCategory->name ?? 'فروشگاه'))
 
@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/shop-v2.css') }}" />
  @if ($giftPage)
    <meta name="description" content="{{ $giftText['meta_description'] ?? '' }}">
    <link rel="canonical" href="{{ route('gift') }}">
    <meta property="og:title" content="{{ $giftText['meta_title'] ?? '' }}">
    <meta property="og:description" content="{{ $giftText['meta_description'] ?? '' }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ route('gift') }}">
  @endif
@endsection
 
@section('content')
 
  <main>
 
    <!-- Hero: عنوان صفحه (راست) + Breadcrumb (چپ)، طبق طرح فیگما -->
    <div class="shop-hero">
      <div class="shop-hero-inner">
        <div class="shop-heading">
          @if ($giftPage)
            <p class="shop-heading-eyebrow">{{ $giftText['eyebrow'] }}</p>
            <h1 class="shop-heading-title">{{ $giftText['title'] }}</h1>
            <p class="shop-heading-subtitle">{{ $giftText['subtitle'] }}</p>
          @else
            <p class="shop-heading-eyebrow">به زیبایی گل، به ظرافت قاصدک</p>
            <h1 class="shop-heading-title">فروشگاه <span>مینای قاصدک</span></h1>
            <p class="shop-heading-subtitle">مجموعه‌ای از صنایع دستی میناکاری و فیروزه‌کوبی</p>
          @endif
          @if (!empty($searchTerm))
            <p class="shop-search-note-v2">نتیجه جستجو برای: «{{ $searchTerm }}»</p>
          @endif
        </div>
 
        <div class="shop-breadcrumb-v2">
          <a href="{{ route('home') }}">خانه</a>
          /
          @if ($giftPage)
            <span>{{ $giftText['nav_label'] }}</span>
          @else
            <a href="{{ route('shop') }}">فروشگاه</a>
          @endif
          @isset($activeCategory)
            / <span>{{ $activeCategory->name }}</span>
          @endisset
        </div>
      </div>
    </div>
 
    @if ($giftPage && filled($giftText['intro'] ?? ''))
      <p class="shop-gift-intro">{{ $giftText['intro'] }}</p>
    @endif

    <form method="GET" action="{{ $shopUrl }}" class="shop-layout-v2">
 
      {{-- اگه کاربر داره جستجو می‌کنه، عبارت جستجو باید موقع تغییر فیلتر از
           بین نره؛ چون این فرم چک‌باکس‌های دسته‌بندی رو GET می‌کنه --}}
      @if (!empty($searchTerm))
        <input type="hidden" name="q" value="{{ $searchTerm }}">
      @endif
 
      {{-- مرتب‌سازی فعلی هم باید موقع تغییر چک‌باکس دسته‌بندی حفظ بشه --}}
      @if (request()->filled('sort'))
        <input type="hidden" name="sort" value="{{ request('sort') }}">
      @endif
 
      <!-- Sidebar دسکتاپ (فقط ≥992px نمایش داده می‌شه؛ موبایل نوار چیپ سریع پایین‌تر رو داره) -->
      <aside class="shop-sidebar-v2">
        <p class="shop-sidebar-v2-title">
          <i class="ri-apps-2-line"></i>
          دسته‌بندی‌ها
        </p>
        @include('partials.shop-category-filter', ['categories' => $categories, 'idPrefix' => 'desktop', 'activeCategory' => $activeCategory ?? null])
 
        {{-- فیلتر قیمت: توی دسکتاپ همین‌جا (سایدبار) می‌شینه؛ توی موبایل جاوااسکریپت
             همین بلوک رو به #shop-price-slot-mobile (زیر نوار چیپ‌ها) منتقل می‌کنه.
             فقط یک نسخه از فیلدها توی صفحه هست تا مقدارها دوبار ارسال نشن --}}
        <div class="shop-price-slot" id="shop-price-slot-desktop">
          @include('partials.shop-price-filter')
        </div>
      </aside>
 
      <!-- محتوای اصلی -->
      <div>
 
        @php
          $requestCategories = request('categories', []);
          $currentSort = request('sort', 'default');
 
          $sortOptions = [
              'default'    => 'جدیدترین',
              'price_asc'  => 'ارزان‌ترین',
              'price_desc' => 'گران‌ترین',
          ];
 
          // پیدا کردن این‌که فیلتر فعلی زیرمجموعه‌ی کدوم دسته‌ی سطح ۱ هست
          // (برای این‌که ردیف زیردسته‌ی درست، از قبل باز بیاد)
          $activeLevel1Id = null;
          if ($activeCategory) {
              $activeLevel1Id = $activeCategory->parent_id ?? $activeCategory->id;
          } elseif (!empty($requestCategories)) {
              foreach ($categories as $lvl1) {
                  $lvl1ChildIds = $lvl1->children->pluck('id')->toArray();
                  if (in_array($lvl1->id, $requestCategories) || count(array_intersect($lvl1ChildIds, $requestCategories))) {
                      $activeLevel1Id = $lvl1->id;
                      break;
                  }
              }
          }
 
          $isAllActiveMobile = empty($requestCategories) && empty($activeCategory);
        @endphp
 
        <!-- نوار چیپ سریع (فقط موبایل): ردیف دسته‌های اصلی + ردیف زیردسته‌ی قابل بازشدن -->
        <div class="shop-quick-filter">
          <div class="shop-quick-filter-level1">
            <a href="{{ $shopUrl }}" class="sqf-chip {{ $isAllActiveMobile ? 'is-selected' : '' }}">
              مشاهده همه
            </a>
 
            @foreach ($categories as $level1)
              @php
                $isFamilyActive = $activeLevel1Id === $level1->id;
                $isThisSelected = ($activeCategory && $activeCategory->id === $level1->id)
                                  || in_array($level1->id, $requestCategories);
              @endphp
              <button
                type="button"
                class="sqf-chip sqf-chip-toggle {{ $isFamilyActive ? 'is-family-active' : '' }} {{ $isThisSelected ? 'is-selected' : '' }}"
                data-target="sqf-sub-{{ $level1->id }}"
                aria-expanded="{{ $isFamilyActive ? 'true' : 'false' }}"
              >
                {{ $level1->name }}
                <i class="ri-arrow-down-s-line"></i>
              </button>
            @endforeach
          </div>
 
          @foreach ($categories as $level1)
            <div class="shop-quick-filter-level2 {{ $activeLevel1Id === $level1->id ? 'is-open' : '' }}"
                 id="sqf-sub-{{ $level1->id }}">
              <a href="{{ request()->fullUrlWithQuery(['categories' => [$level1->id], 'page' => null]) }}"
                 class="sqf-chip sqf-chip-sub {{ ($activeCategory && $activeCategory->id === $level1->id) || in_array($level1->id, $requestCategories) ? 'is-selected' : '' }}">
                همه {{ $level1->name }}
              </a>
              @foreach ($level1->children as $level2)
                <a href="{{ request()->fullUrlWithQuery(['categories' => [$level2->id], 'page' => null]) }}"
                   class="sqf-chip sqf-chip-sub {{ ($activeCategory && $activeCategory->id === $level2->id) || in_array($level2->id, $requestCategories) ? 'is-selected' : '' }}">
                  {{ $level2->name }}
                </a>
              @endforeach
            </div>
          @endforeach
        </div>
 
        <!-- جایگاه فیلتر قیمت در موبایل (خالی؛ با JS پر می‌شه) -->
        <div class="shop-price-slot-mobile" id="shop-price-slot-mobile"></div>
 
        <!-- نوار تعداد نتایج + مرتب‌سازی -->
        <div class="shop-toolbar-v2">
          <p class="shop-toolbar-v2-count">
            نمایش <strong>{{ $products->total() }}</strong> محصول
          </p>
 
          <nav class="shop-sort-v2" aria-label="مرتب‌سازی محصولات">
            <span class="shop-sort-v2-label">
              <i class="ri-arrow-up-down-line"></i>
              مرتب‌سازی:
            </span>
            <div class="shop-sort-v2-options">
              @foreach ($sortOptions as $value => $label)
                @php
                  // گزینه‌ی پیش‌فرض پارامتر sort رو کلاً حذف می‌کنه (URL تمیزتر)؛
                  // بقیه دسته‌بندی/جستجوی فعلی رو حفظ می‌کنن و page رو ریست می‌کنن
                  $sortUrl = $value === 'default'
                      ? request()->fullUrlWithoutQuery(['sort', 'page'])
                      : request()->fullUrlWithQuery(['sort' => $value, 'page' => null]);
                @endphp
                <a href="{{ $sortUrl }}"
                   class="shop-sort-v2-option {{ $currentSort === $value ? 'is-active' : '' }}">{{ $label }}</a>
              @endforeach
            </div>
          </nav>
        </div>
 
        <div class="shop-product-grid"
             id="shop-product-grid"
             data-total="{{ $products->total() }}"
             data-next-page="{{ $products->currentPage() + 1 }}"
             data-has-more="{{ $products->hasMorePages() ? '1' : '0' }}">
          @forelse ($products as $product)
            @include('partials.shop-product-card', ['product' => $product, 'imgIndex' => $loop->index, 'giftCards' => $giftPage, 'giftBadge' => $giftText['card_badge'] ?? null])
          @empty
            <p class="shop-empty-state">
              @if ($giftPage && ! request()->hasAny(['categories', 'q', 'price_min', 'price_max']))
                {{ $giftText['empty_text'] }}
              @elseif (($priceMin ?? null) !== null || ($priceMax ?? null) !== null)
                محصولی در این بازه‌ی قیمت پیدا نشد. بازه را کمی بازتر کنید.
              @else
                محصولی با این فیلتر پیدا نشد.
              @endif
            </p>
          @endforelse
        </div>
 
        <!-- نشونگر انتهای لیست برای اسکرول بی‌نهایت -->
        <div id="shop-infinite-sentinel" class="shop-infinite-sentinel"></div>
 
        {{-- قالب اسکلتون لودینگ: فقط موقع لود صفحه‌ی بعد، مستقیم داخل همون
             گرید اصلی کپی می‌شه (تا ادامه‌ی همون ردیف باشه)، و بعد از رسیدن
             محصولات واقعی حذف می‌شه. اگه محصول دیگه‌ای برای لود نباشه، اصلاً
             نشون داده نمی‌شه. --}}
        <template id="shop-skeleton-template">
          <div class="shop-skeleton-card" aria-hidden="true">
            <div class="shop-skeleton-image"></div>
            <div class="shop-skeleton-body">
              <div class="shop-skeleton-line shop-skeleton-line-title"></div>
              <div class="shop-skeleton-line shop-skeleton-line-price"></div>
            </div>
          </div>
        </template>
      </div>
 
    </form>
 
    <!-- دکمه‌ی برگشت به بالا -->
    <button type="button" id="shop-back-to-top" class="shop-back-to-top" aria-label="بازگشت به بالا">
      <i class="ri-arrow-up-line"></i>
    </button>
 
  </main>
 
  <script>
  document.addEventListener('DOMContentLoaded', function () {
      const csrfToken = '{{ csrf_token() }}';
 
      function updateHeaderBadge(count) {
          document.querySelectorAll('.favorite-count-number').forEach(function (el) {
              el.textContent = count;
              // وقتی تعداد صفر بود، نشونگر با display:none مخفیه؛ باید با اضافه‌شدن اولین مورد دوباره دیده بشه
              el.style.display = count > 0 ? '' : 'none';
          });
      }
 
      // ---------- علاقه‌مندی / سبد خرید / تعداد — با event delegation
      // چون بعد از اسکرول بی‌نهایت، کارت‌های جدید به‌صورت پویا اضافه می‌شن
      // و اگه listener مستقیم روی هر کارت می‌بستیم، روی کارت‌های جدید کار نمی‌کرد.
      document.addEventListener('click', function (e) {
          const favBtn = e.target.closest('.favorite-toggle-btn');
          if (favBtn) {
              e.preventDefault();
              e.stopPropagation();
              const productId = favBtn.dataset.productId;
              const icon = favBtn.querySelector('i');
 
              fetch(`/favorite/toggle/${productId}`, {
                  method: 'POST',
                  headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
              })
              .then(res => res.json())
              .then(data => {
                  if (data.added) {
                      icon.classList.remove('ri-heart-3-line');
                      icon.classList.add('ri-heart-3-fill');
                      favBtn.classList.add('is-active');
                  } else {
                      icon.classList.remove('ri-heart-3-fill');
                      icon.classList.add('ri-heart-3-line');
                      favBtn.classList.remove('is-active');
                  }
                  updateHeaderBadge(data.count);
              });
              return;
          }
 
          const cartBtn = e.target.closest('.spc-cart-btn');
          if (cartBtn) {
              e.preventDefault();
              e.stopPropagation();
              const actions = cartBtn.closest('.shop-product-card-actions');
              actions.querySelector('.spc-actions-default').style.display = 'none';
              const added = actions.querySelector('.spc-actions-added');
              added.style.display = 'flex';
              added.querySelector('.spc-qty-value').textContent = '1';
              return;
          }
 
          const minusBtn = e.target.closest('.spc-qty-minus');
          if (minusBtn) {
              e.preventDefault();
              e.stopPropagation();
              const actions = minusBtn.closest('.shop-product-card-actions');
              const qtyEl = actions.querySelector('.spc-qty-value');
              const qty = parseInt(qtyEl.textContent, 10) - 1;
              if (qty <= 0) {
                  actions.querySelector('.spc-actions-added').style.display = 'none';
                  actions.querySelector('.spc-actions-default').style.display = 'flex';
              } else {
                  qtyEl.textContent = qty;
              }
              return;
          }
 
          const plusBtn = e.target.closest('.spc-qty-plus');
          if (plusBtn) {
              e.preventDefault();
              e.stopPropagation();
              const actions = plusBtn.closest('.shop-product-card-actions');
              const maxQty = parseInt(actions.dataset.maxQty || '99', 10);
              const qtyEl = actions.querySelector('.spc-qty-value');
              let qty = parseInt(qtyEl.textContent, 10) + 1;
              if (qty > maxQty) qty = maxQty;
              qtyEl.textContent = qty;
          }
      });
 
      // ---------- چک‌باکس‌های دسته‌بندی (فقط سایدبار دسکتاپ) ----------
      document.querySelectorAll('input[name="categories[]"]').forEach(function (checkbox) {
          checkbox.addEventListener('change', function () {
              // requestSubmit رویداد submit رو هم فعال می‌کنه (تمیزکاری فیلد قیمت اونجاست)
              if (this.form.requestSubmit) {
                  this.form.requestSubmit();
              } else {
                  this.form.submit();
              }
          });
      });
 
      // ---------- نوار چیپ سریع: باز/بسته‌کردن ردیف زیردسته (فقط نمایشی، بدون رفرش) ----------
      document.querySelectorAll('.sqf-chip-toggle').forEach(function (btn) {
          btn.addEventListener('click', function () {
              const targetEl = document.getElementById(this.dataset.target);
              const wasOpen = targetEl.classList.contains('is-open');
 
              // بستن همه‌ی ردیف‌های باز + خاموش کردن حالت «باز» روی همه‌ی دکمه‌ها
              document.querySelectorAll('.shop-quick-filter-level2.is-open').forEach(function (el) {
                  el.classList.remove('is-open');
              });
              document.querySelectorAll('.sqf-chip-toggle').forEach(function (b) {
                  b.setAttribute('aria-expanded', 'false');
                  b.classList.remove('is-family-active');
              });
 
              // اگه قبلاً بسته بود، بازش کن (تاگل: اگه باز بود، همون بسته‌موندنش کافیه)
              if (!wasOpen) {
                  targetEl.classList.add('is-open');
                  this.setAttribute('aria-expanded', 'true');
                  this.classList.add('is-family-active');
              }
          });
      });
 
      // ---------- سایدبار چسبان وقتی از ارتفاع صفحه بلندتره ----------
      // سایدبار sticky با top ثابت، اگه از ارتفاع پنجره بلندتر بشه (دسته‌بندی + فیلتر قیمت)،
      // قسمت پایینش تا آخر صفحه دیده نمی‌شه. این‌جا top رو منفی می‌کنیم تا سایدبار اول با صفحه
      // بالا بره و وقتی «ته» اون به ته پنجره رسید بچسبه؛ پس همه‌ی فیلترها بدون اسکرول کل صفحه
      // قابل دیدنن. اگه سایدبار کوتاه باشه، همون top عادی (زیر هدر) می‌مونه.
      const stickySidebar = document.querySelector('.shop-sidebar-v2');
 
      function fitStickySidebar() {
          // موبایل: سایدبار مخفیه (ارتفاعش صفره)
          if (!stickySidebar || stickySidebar.offsetHeight === 0) return;
          const topGap = 110;     // فاصله از بالا، زیر هدر چسبان
          const bottomGap = 24;   // فاصله‌ی ته سایدبار از ته پنجره
          const top = Math.min(topGap, window.innerHeight - stickySidebar.offsetHeight - bottomGap);
          stickySidebar.style.top = top + 'px';
      }
 
      fitStickySidebar();
      window.addEventListener('resize', fitStickySidebar);
      window.addEventListener('load', fitStickySidebar);
      if (stickySidebar && window.ResizeObserver) {
          new ResizeObserver(fitStickySidebar).observe(stickySidebar);
      }
 
      // ---------- فیلتر قیمت ----------
      const priceBox = document.getElementById('shop-price-filter');
      const priceSlotDesktop = document.getElementById('shop-price-slot-desktop');
      const priceSlotMobile = document.getElementById('shop-price-slot-mobile');
      const priceInputs = document.querySelectorAll('.spf-input');
      const shopForm = priceBox ? priceBox.closest('form') : null;
 
      // ارقام فارسی/عربی -> لاتین، و حذف هر چیزی غیر از عدد
      function priceDigits(str) {
          return String(str)
              .replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); })
              .replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); })
              .replace(/\D+/g, '')
              .slice(0, 12);
      }
 
      // سه‌رقم سه‌رقم با کاما (مثلاً 1,250,000)؛ فونت سایت ارقام رو فارسی نشون می‌ده
      function formatPrice(str) {
          const d = priceDigits(str);
          return d ? d.replace(/\B(?=(\d{3})+(?!\d))/g, ',') : '';
      }
 
      priceInputs.forEach(function (input) {
          input.addEventListener('input', function () {
              this.value = formatPrice(this.value);
          });
      });
 
      // موبایل: همون بلوک فیلتر رو از سایدبار (که مخفیه) میاریم زیر نوار چیپ‌ها
      if (priceBox && priceSlotDesktop && priceSlotMobile) {
          const mobileQuery = window.matchMedia('(max-width: 991px)');
          const placePriceBox = function () {
              (mobileQuery.matches ? priceSlotMobile : priceSlotDesktop).appendChild(priceBox);
          };
          placePriceBox();
          if (mobileQuery.addEventListener) {
              mobileQuery.addEventListener('change', placePriceBox);
          } else if (mobileQuery.addListener) {
              mobileQuery.addListener(placePriceBox);
          }
      }
 
      // موبایل: عنوان «فیلتر قیمت» مثل یک گزینه‌ی جمع‌شونده عمل می‌کنه
      // (توی دسکتاپ بدنه همیشه بازه و این کلاس اثری نداره)
      const priceToggle = priceBox ? priceBox.querySelector('.spf-toggle') : null;
      if (priceToggle) {
          priceToggle.addEventListener('click', function () {
              const isOpen = priceBox.classList.toggle('is-open');
              this.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
          });
      }
 
      // موقع ارسال فرم: کاماها حذف و فیلدِ خالی غیرفعال می‌شه تا آدرس تمیز بمونه
      // (به‌جای ?price_min=&price_max= فقط پارامترهای واقعی می‌رن توی URL)
      if (shopForm) {
          shopForm.addEventListener('submit', function () {
              priceInputs.forEach(function (input) {
                  input.value = priceDigits(input.value);
                  if (input.value === '') {
                      input.disabled = true;
                  }
              });
          });
 
          // برگشت با دکمه‌ی Back مرورگر: فیلدها دوباره فعال و فرمت‌دار بشن
          window.addEventListener('pageshow', function (e) {
              if (e.persisted) {
                  priceInputs.forEach(function (input) {
                      input.disabled = false;
                      input.value = formatPrice(input.value);
                  });
              }
          });
      }
 
      // ---------- اسکرول بی‌نهایت ----------
      const grid = document.getElementById('shop-product-grid');
      const sentinel = document.getElementById('shop-infinite-sentinel');
      const skeletonTemplate = document.getElementById('shop-skeleton-template');
      const shownCountEl = document.getElementById('shop-shown-count');
      const totalProducts = grid ? parseInt(grid.dataset.total || '0', 10) : 0;
      const MAX_SKELETONS = 6;
      let isLoading = false;
      let isRestoring = false;
 
      // کارت‌های لودشده رو با شناسه‌ی محصول نگه می‌داریم. اگه وسط اسکرول محصولی اضافه/حذف
      // بشه، صفحه‌بندی جابه‌جا می‌شه و ممکنه یه محصول دوباره بیاد؛ این‌جا تکراری‌ها رد می‌شن.
      const loadedIds = new Set(
          Array.prototype.map.call(grid.querySelectorAll('.shop-product-card'), function (c) {
              return c.dataset.productId;
          })
      );
 
      function appendCards(html) {
          const tpl = document.createElement('template');
          tpl.innerHTML = html;
          tpl.content.querySelectorAll('.shop-product-card').forEach(function (card) {
              const id = card.dataset.productId;
              if (loadedIds.has(id)) return;
              loadedIds.add(id);
              grid.appendChild(card);
          });
      }
 
      function countLoaded() {
          return grid.querySelectorAll('.shop-product-card').length;
      }
 
      // اسکلتون‌ها رو مستقیم داخل همون گرید اصلی اضافه می‌کنیم تا ادامه‌ی
      // همون ردیف باشن؛ تعدادشون هم بیشتر از محصولات باقی‌مونده نیست
      function showSkeletons() {
          const remaining = Math.max(totalProducts - countLoaded(), 0);
          const howMany = Math.min(remaining, MAX_SKELETONS);
          for (let i = 0; i < howMany; i++) {
              grid.appendChild(skeletonTemplate.content.firstElementChild.cloneNode(true));
          }
      }
 
      function removeSkeletons() {
          grid.querySelectorAll('.shop-skeleton-card').forEach(function (el) {
              el.remove();
          });
      }
 
      function loadNextPage() {
          if (isLoading || isRestoring || grid.dataset.hasMore !== '1') return;
          isLoading = true;
          showSkeletons();
 
          const url = new URL(window.location.href);
          url.searchParams.set('page', grid.dataset.nextPage);
 
          fetch(url, {
              headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
          })
          .then(res => res.json())
          .then(function (data) {
              removeSkeletons();
              appendCards(data.html);
              grid.dataset.hasMore = data.hasMore ? '1' : '0';
              grid.dataset.nextPage = parseInt(grid.dataset.nextPage, 10) + 1;
 
              if (shownCountEl) {
                  shownCountEl.textContent = countLoaded();
              }
 
              if (!data.hasMore) {
                  observer.disconnect();
              }
          })
          .finally(function () {
              removeSkeletons();
              isLoading = false;
          });
      }
 
      const observer = new IntersectionObserver(function (entries) {
          entries.forEach(function (entry) {
              if (entry.isIntersecting) {
                  loadNextPage();
              }
          });
      }, { rootMargin: '400px' });
 
      if (sentinel && grid && grid.dataset.hasMore === '1') {
          observer.observe(sentinel);
      }
 
      // ---------- عکس دوم (هاور) فقط با اولین هاور لود می‌شه ----------
      document.addEventListener('mouseover', function (e) {
          const wrap = e.target.closest ? e.target.closest('.shop-product-card-image-wrap') : null;
          if (!wrap) return;
          const img = wrap.querySelector('img[data-src]');
          if (img) {
              img.src = img.dataset.src;
              img.removeAttribute('data-src');
          }
      }, { passive: true });
 
      // ---------- بازگرداندن جای اسکرول بعد از برگشت از صفحه‌ی محصول ----------
      // اسکرول بی‌نهایت فقط صفحه‌ی اول رو توی HTML داره؛ پس با دکمه‌ی Back، مرورگر نمی‌تونه
      // جای قبلی رو پیدا کنه. این‌جا موقع خروج از صفحه، «جای اسکرول + تعداد صفحه‌های لودشده» رو
      // توی sessionStorage ذخیره می‌کنیم و موقع برگشت، همون صفحه‌ها رو (موازی) دوباره می‌گیریم
      // و اسکرول رو برمی‌گردونیم. برای ورود عادی به صفحه (نه Back) چیزی برگردونده نمی‌شه.
      const SCROLL_KEY = 'shopScrollState:' + location.pathname + location.search;
      const RESTORE_MAX_PAGES = 15;
      const RESTORE_MAX_AGE = 30 * 60 * 1000;
 
      function saveScrollState() {
          if (!grid) return;
          try {
              sessionStorage.setItem(SCROLL_KEY, JSON.stringify({
                  y: window.scrollY,
                  pages: Math.max(parseInt(grid.dataset.nextPage, 10) - 1, 1),
                  t: Date.now()
              }));
          } catch (e) { /* حافظه پر یا غیرفعال: مهم نیست */ }
      }
      window.addEventListener('pagehide', saveScrollState);
 
      (function restoreScrollState() {
          if (!grid) return;
 
          let saved = null;
          try { saved = JSON.parse(sessionStorage.getItem(SCROLL_KEY) || 'null'); } catch (e) { saved = null; }
 
          const navEntry = performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
          const isBack = !!navEntry && navEntry.type === 'back_forward';
 
          if (!saved || !isBack || (Date.now() - saved.t) > RESTORE_MAX_AGE) {
              try { sessionStorage.removeItem(SCROLL_KEY); } catch (e) {}
              return;
          }
 
          // فقط صفحه‌ی اول لود شده بود: خود مرورگر اسکرول رو درست برمی‌گردونه
          if (saved.pages <= 1) return;
 
          if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
          isRestoring = true;
 
          const overlay = document.createElement('div');
          overlay.className = 'shop-restore-overlay';
          overlay.innerHTML = '<span class="shop-restore-spinner"></span>';
          document.body.appendChild(overlay);
 
          const lastPage = Math.min(saved.pages, RESTORE_MAX_PAGES);
          const requests = [];
          for (let p = parseInt(grid.dataset.nextPage, 10); p <= lastPage; p++) {
              const pageUrl = new URL(window.location.href);
              pageUrl.searchParams.set('page', p);
              requests.push(
                  fetch(pageUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                      .then(function (res) { return res.json(); })
              );
          }
 
          Promise.all(requests)
              .then(function (results) {
                  let hasMore = grid.dataset.hasMore === '1';
                  results.forEach(function (data) {
                      appendCards(data.html);
                      hasMore = !!data.hasMore;
                  });
                  grid.dataset.hasMore = hasMore ? '1' : '0';
                  grid.dataset.nextPage = lastPage + 1;
                  if (!hasMore) observer.disconnect();
              })
              .catch(function () { /* اگه خطا شد، هر چی لود شده همون می‌مونه */ })
              .then(function () {
                  window.scrollTo(0, saved.y);
                  isRestoring = false;
                  overlay.remove();
              });
      })();
 
      // ---------- دکمه‌ی برگشت به بالا ----------
      const backToTopBtn = document.getElementById('shop-back-to-top');
      if (backToTopBtn) {
          window.addEventListener('scroll', function () {
              backToTopBtn.classList.toggle('is-visible', window.scrollY > 400);
          }, { passive: true });
 
          backToTopBtn.addEventListener('click', function () {
              window.scrollTo({ top: 0, behavior: 'smooth' });
          });
      }
  });
  </script>
@endsection
 