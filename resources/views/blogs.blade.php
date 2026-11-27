@extends('layouts.app')
 
@section('title', 'مینای قاصدک | مقالات')
 
@section('styles')
  <link rel="stylesheet" href="{{ asset('assets/Css/blog-v2.css') }}" />
 
  <meta name="description" content="مقاله‌هایی درباره‌ی میناکاری، فیروزه‌کوبی و نگهداری از آثار دست‌ساز، از مینای قاصدک.">
  <link rel="canonical" href="{{ $posts->url($posts->currentPage()) }}">
@endsection
 
@section('content')
    @php
        // پنجره‌ی صفحه‌بندی: صفحه‌ی فعلی و دو صفحه‌ی دورش (برای وقتی که مقاله‌ها زیاد شدند)
        $currentPage = $posts->currentPage();
        $lastPage    = $posts->lastPage();
        $pageFrom    = max(1, $currentPage - 2);
        $pageTo      = min($lastPage, $currentPage + 2);
    @endphp
 
    <main class="blog">
 
        <!-- سرصفحه (همان الگوی صفحه‌ی فروشگاه) -->
        <section class="blog-hero">
            <div class="blog-hero-inner">
                <div class="blog-heading">
                    <p class="blog-heading-eyebrow">روایت‌هایی از هنر دست</p>
                    <h1 class="blog-heading-title">مقالات <span>مینای قاصدک</span></h1>
                    <p class="blog-heading-subtitle">نکته‌هایی درباره‌ی میناکاری، فیروزه‌کوبی و نگهداری از آثار</p>
                </div>
 
                <nav class="blog-hero-crumb" aria-label="مسیر صفحه">
                    <a href="{{ route('home') }}">خانه</a> / مقالات
                </nav>
            </div>
        </section>
 
        <div class="blog-wrap">
 
            @if ($posts->count())
 
                <div class="blog-grid">
                    @foreach ($posts as $post)
                        @php
                            // اگر چکیده خالی بود، شروع متن مقاله (بدون تگ HTML) نمایش داده می‌شود
                            $excerpt = filled($post->excerpt)
                                ? $post->excerpt
                                : \Illuminate\Support\Str::limit(
                                    trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $post->content), ENT_QUOTES | ENT_HTML5, 'UTF-8'))),
                                    140,
                                    '…'
                                );
                        @endphp
 
                        <a href="{{ route('blog-detail', $post->slug) }}" class="blog-card">
                            <div class="blog-card-image">
                                @if ($post->image)
                                    <img src="{{ asset($post->image) }}"
                                         alt="{{ $post->title }}"
                                         decoding="async"
                                         @if ($loop->index < 3) loading="eager" @else loading="lazy" @endif>
                                @else
                                    {{-- بدون عکس: جایگزین محلی (به‌جای گرفتن عکس از سایت بیرونی) --}}
                                    <div class="blog-card-image-empty">
                                        <i class="ri-article-line"></i>
                                        <span>بدون تصویر</span>
                                    </div>
                                @endif
                            </div>
 
                            <div class="blog-card-body">
                                @if ($post->category)
                                    <p class="blog-card-category">{{ $post->category }}</p>
                                @endif
 
                                <h2 class="blog-card-title">{{ $post->title }}</h2>
 
                                @if ($excerpt !== '')
                                    <p class="blog-card-excerpt">{{ $excerpt }}</p>
                                @endif
 
                                <div class="blog-card-foot">
                                    @if ($post->reading_time)
                                        <span class="blog-card-time">
                                            <i class="ri-time-line"></i>
                                            {{ $post->reading_time }} دقیقه مطالعه
                                        </span>
                                    @else
                                        <span></span>
                                    @endif
 
                                    <span class="blog-card-more">
                                        ادامه‌ی مطلب
                                        <i class="ri-arrow-left-line"></i>
                                    </span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
 
                @if ($lastPage > 1)
                    <nav class="blog-pagination" aria-label="صفحه‌بندی مقالات">
                        @if ($posts->onFirstPage())
                            <span class="blog-page is-disabled">قبلی</span>
                        @else
                            <a class="blog-page" href="{{ $posts->previousPageUrl() }}" rel="prev">قبلی</a>
                        @endif
 
                        @if ($pageFrom > 1)
                            <a class="blog-page" href="{{ $posts->url(1) }}">1</a>
                            @if ($pageFrom > 2)
                                <span class="blog-page is-gap">…</span>
                            @endif
                        @endif
 
                        @for ($page = $pageFrom; $page <= $pageTo; $page++)
                            @if ($page === $currentPage)
                                <span class="blog-page is-active" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="blog-page" href="{{ $posts->url($page) }}">{{ $page }}</a>
                            @endif
                        @endfor
 
                        @if ($pageTo < $lastPage)
                            @if ($pageTo < $lastPage - 1)
                                <span class="blog-page is-gap">…</span>
                            @endif
                            <a class="blog-page" href="{{ $posts->url($lastPage) }}">{{ $lastPage }}</a>
                        @endif
 
                        @if ($posts->hasMorePages())
                            <a class="blog-page" href="{{ $posts->nextPageUrl() }}" rel="next">بعدی</a>
                        @else
                            <span class="blog-page is-disabled">بعدی</span>
                        @endif
                    </nav>
                @endif
 
            @else
 
                <!-- حالت خالی -->
                <div class="blog-empty">
                    <div class="blog-empty-art">
                        <i class="ri-article-line"></i>
                    </div>
                    <h2 class="blog-empty-title">هنوز مقاله‌ای منتشر نشده است</h2>
                    <p class="blog-empty-text">تا مقاله‌های تازه آماده شوند، می‌توانید آثار دست‌ساز را ببینید.</p>
                    <a href="{{ route('shop') }}" class="blog-empty-btn">مشاهده‌ی فروشگاه</a>
                </div>
 
            @endif
 
        </div>
    </main>
@endsection
 