@extends('layouts.panel')
 
@section('title', 'مینای قاصدک | دیدگاه‌های من')
 
@section('panel-content')
 
  <header class="pn-head">
    <h1 class="pn-title">دیدگاه‌های من</h1>
    <p class="pn-sub">نظرهایی که درباره‌ی آثار ثبت کرده‌اید.</p>
  </header>
 
  @if ($reviews->isEmpty())
 
    <section class="pn-card pn-empty">
      <div class="pn-empty-art"><i class="ri-chat-1-line"></i></div>
      <h2 class="pn-empty-title">هنوز دیدگاهی ثبت نکرده‌اید</h2>
      <p class="pn-empty-text">
        در صفحه‌ی هر اثر می‌توانید امتیاز بدهید و تجربه‌تان را بنویسید.
      </p>
      <a href="{{ route('shop') }}" class="pn-btn">مشاهده‌ی فروشگاه</a>
    </section>
 
  @else
 
    <div class="pn-list">
      @foreach ($reviews as $review)
        @php
            $product = $products->get($review->product_id);
            $image   = $product ? $product->images->first() : null;
 
            // وضعیت بررسی دیدگاه توسط ادمین؛ مقدار ناشناخته «در انتظار بررسی» حساب می‌شود
            $status = (string) ($review->status ?? '');
            [$statusLabel, $statusClass] = match ($status) {
                'approved', 'confirmed', 'published', 'active' => ['تأیید شده', 'pn-badge-ok'],
                'rejected', 'declined'                         => ['ردشده', 'pn-badge-no'],
                default                                        => ['در انتظار بررسی', 'pn-badge-wait'],
            };
        @endphp
 
        <article class="pn-item">
          <span class="pn-item-img">
            @if ($image)
              <img src="{{ $image->thumb_url }}" alt="{{ $product->name }}" loading="lazy" decoding="async">
            @else
              <i class="ri-image-line"></i>
            @endif
          </span>
 
          <div class="pn-item-body">
            <div class="pn-item-top">
              @if ($product)
                <a href="{{ route('product-detail', $product->slug) }}" class="pn-item-title">{{ $product->name }}</a>
              @else
                <p class="pn-item-title">اثری که دیگر موجود نیست</p>
              @endif
 
              <span class="pn-badge {{ $statusClass }}">{{ $statusLabel }}</span>
            </div>
 
            <span class="pn-stars" aria-label="امتیاز {{ (int) $review->rating }} از ۵">
              @for ($i = 1; $i <= 5; $i++)
                <i class="ri-star-s-{{ $i <= (int) $review->rating ? 'fill' : 'line' }}"></i>
              @endfor
            </span>
 
            <p class="pn-item-text">{{ $review->comment }}</p>
 
            <p class="pn-item-date">
              {{ \Morilog\Jalali\Jalalian::fromCarbon($review->created_at)->format('Y/m/d') }}
            </p>
          </div>
        </article>
      @endforeach
    </div>
 
  @endif
 
@endsection
 