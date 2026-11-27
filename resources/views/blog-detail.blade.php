@extends('layouts.app')
 
@section('title', 'مینای قاصدک | ' . $post->title)
 
@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/blog-v2.css') }}" />
 
  {{-- سئو: توضیح صفحه، Open Graph (پیش‌نمایش لینک در تلگرام/واتساپ/...) و داده‌ی ساختاریافته‌ی
       مقاله برای گوگل. layout این بخش (styles) را داخل <head> می‌گذارد. --}}
  @php
      $seoTitle = $post->title;
 
      // توضیح صفحه: چکیده، یا شروع متن مقاله بدون تگ HTML و فاصله‌های اضافه
      $seoSource = filled($post->excerpt) ? $post->excerpt : $post->content;
      $seoText   = html_entity_decode(strip_tags((string) $seoSource), ENT_QUOTES | ENT_HTML5, 'UTF-8');
      $seoText   = trim(preg_replace('/\s+/u', ' ', $seoText));
      $seoDesc   = $seoText !== ''
          ? \Illuminate\Support\Str::limit($seoText, 160, '…')
          : 'مقاله‌ی «' . $seoTitle . '» از مینای قاصدک؛ فروشگاه صنایع دستی میناکاری و فیروزه‌کوبی.';
 
      $seoImage     = $post->image ? asset($post->image) : null;
      $seoPublished = $post->published_at ?? $post->created_at;
 
      $articleSchema = [
          '@context'         => 'https://schema.org',
          '@type'            => 'Article',
          'headline'         => $seoTitle,
          'description'      => $seoDesc,
          'datePublished'    => $seoPublished->toIso8601String(),
          'dateModified'     => $post->updated_at ? $post->updated_at->toIso8601String() : $seoPublished->toIso8601String(),
          'mainEntityOfPage' => url()->current(),
          'publisher'        => ['@type' => 'Organization', 'name' => 'مینای قاصدک'],
      ];
      if ($seoImage) {
          $articleSchema['image'] = [$seoImage];
      }
 
      $breadcrumbItems = [
          ['@type' => 'ListItem', 'position' => 1, 'name' => 'خانه', 'item' => route('home')],
          ['@type' => 'ListItem', 'position' => 2, 'name' => 'مقالات', 'item' => route('blogs')],
          ['@type' => 'ListItem', 'position' => 3, 'name' => $seoTitle],
      ];
      $breadcrumbSchema = [
          '@context'        => 'https://schema.org',
          '@type'           => 'BreadcrumbList',
          'itemListElement' => $breadcrumbItems,
      ];
 
      // JSON_HEX_TAG جلوی بسته‌شدن زودهنگام تگ <script> با متن مقاله را می‌گیرد
      $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
  @endphp
 
  <meta name="description" content="{{ $seoDesc }}">
  <link rel="canonical" href="{{ url()->current() }}">
  <meta property="og:type" content="article">
  <meta property="og:locale" content="fa_IR">
  <meta property="og:site_name" content="مینای قاصدک">
  <meta property="og:title" content="{{ $seoTitle }} | مینای قاصدک">
  <meta property="og:description" content="{{ $seoDesc }}">
  <meta property="og:url" content="{{ url()->current() }}">
  @if ($seoImage)
      <meta property="og:image" content="{{ $seoImage }}">
      <meta name="twitter:card" content="summary_large_image">
  @endif
 
  <script type="application/ld+json">{!! json_encode($articleSchema, $jsonFlags) !!}</script>
  <script type="application/ld+json">{!! json_encode($breadcrumbSchema, $jsonFlags) !!}</script>
@endsection
 
@section('content')
    @php
        $jalaliDate = \Morilog\Jalali\Jalalian::fromCarbon($post->published_at ?? $post->created_at)->format('%d %B %Y');
 
        // مقاله‌ی فعلی نباید در «آخرین مقالات» کنار خودش تکرار شود
        $latestList = $latestPosts->reject(fn ($item) => $item->id === $post->id)->take(4);
    @endphp
 
    <main class="bd">
        <div class="blog-wrap">
 
            <!-- مسیر -->
            <nav class="blog-crumbs" aria-label="مسیر صفحه">
                <a href="{{ route('home') }}">خانه</a>
                <i class="ri-arrow-left-s-line"></i>
                <a href="{{ route('blogs') }}">مقالات</a>
                @if ($post->category)
                    <i class="ri-arrow-left-s-line"></i>
                    <span>{{ $post->category }}</span>
                @endif
                <i class="ri-arrow-left-s-line"></i>
                <span class="is-current">{{ $post->title }}</span>
            </nav>
 
            <div class="bd-layout">
 
                <!-- مقاله -->
                <article class="bd-article">
 
                    @if ($post->image)
                        <div class="bd-cover">
                            <img src="{{ asset($post->image) }}"
                                 alt="{{ $post->title }}"
                                 fetchpriority="high"
                                 decoding="async">
                        </div>
                    @endif
 
                    <h1 class="bd-title">{{ $post->title }}</h1>
 
                    <div class="bd-meta">
                        <span><i class="ri-calendar-2-line"></i> {{ $jalaliDate }}</span>
                        @if ($post->reading_time)
                            <span><i class="ri-time-line"></i> {{ $post->reading_time }} دقیقه مطالعه</span>
                        @endif
                    </div>
 
                    {{-- متن مقاله از ویرایشگر پنل ادمین می‌آید و HTML است --}}
                    <div class="bd-body">
                        {!! $post->content !!}
                    </div>
 
                    <a href="{{ route('blogs') }}" class="bd-back">
                        <i class="ri-arrow-right-line"></i>
                        بازگشت به همه‌ی مقالات
                    </a>
                </article>
 
                <!-- ستون کناری -->
                <aside class="bd-side">
 
                    @if ($latestList->isNotEmpty())
                        <div class="bd-side-card">
                            <p class="bd-side-title">آخرین مقالات</p>
 
                            @foreach ($latestList as $latest)
                                <a href="{{ route('blog-detail', $latest->slug) }}" class="bd-latest">
                                    <span class="bd-latest-thumb">
                                        @if ($latest->image)
                                            <img src="{{ asset($latest->image) }}" alt="" loading="lazy" decoding="async">
                                        @else
                                            <i class="ri-article-line"></i>
                                        @endif
                                    </span>
                                    <span class="bd-latest-text">
                                        <span class="bd-latest-title">{{ $latest->title }}</span>
                                        <span class="bd-latest-date">
                                            {{ \Morilog\Jalali\Jalalian::fromCarbon($latest->published_at ?? $latest->created_at)->format('%d %B %Y') }}
                                        </span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @endif
 
                    <div class="bd-cta">
                        <p class="bd-cta-title">آثار دست‌ساز مینای قاصدک</p>
                        <p class="bd-cta-text">میناکاری و فیروزه‌کوبی؛ هر اثر با دست و صبر هنرمند ساخته می‌شود.</p>
                        <a href="{{ route('shop') }}" class="bd-cta-btn">مشاهده‌ی فروشگاه</a>
                    </div>
 
                </aside>
 
            </div>
        </div>
    </main>
@endsection
 