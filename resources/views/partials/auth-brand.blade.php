{{--
    پنل برند (سرمه‌ای با گنبد تزئینی) صفحه‌های ورود و کد تأیید.
    لوگو همیشه همان «لوگوی هدر» است (SiteLogo)؛ نام از «تنظیمات ← اطلاعات فروشگاه».
--}}
@php
    $brandName = $storeSettings['name'] ?? 'مینای قاصدک';
    // پوستر پنل ورود (پنل ادمین ← پوسترها)؛ نبود، نقش اسلیمی پیش‌فرض
    $authPoster = \App\Support\PosterSlots::poster('auth_panel');
@endphp
 
<aside class="au-brand">
  <a href="{{ route('home') }}" class="au-brand-logo">
    <span class="au-brand-logo-box">
      <img src="{{ \App\Support\SiteLogo::url() }}" alt="لوگوی {{ $brandName }}" width="72" height="72">
    </span>
    <span>
      <span class="au-brand-name">{{ $brandName }}</span>
      <span class="au-brand-slogan">به زیبایی گل، به ظرافت قاصدک</span>
    </span>
  </a>
 
  @if ($authPoster)
    <div class="au-dome has-poster">
      <img src="{{ $authPoster->url }}" alt="{{ $authPoster->title }}" width="600" height="720" decoding="async">
    </div>
  @else
  <div class="au-dome" aria-hidden="true">
    <svg viewBox="0 0 300 300" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
      <path d="M60,220 C40,180 45,120 90,80 C120,55 165,50 190,70 C210,86 205,110 185,118 C165,126 150,112 155,95 C158,84 170,80 178,86" />
      <path d="M178,86 C186,90 188,100 180,104 C174,107 168,102 170,96" />
      <path d="M60,220 C30,215 10,195 15,165 C18,145 38,135 52,145 C64,153 62,168 50,172 C42,175 35,169 37,161" />
      <path d="M95,130 C85,120 85,105 98,98 C108,93 118,100 116,112 C114,122 102,126 95,130 Z" />
      <path d="M130,150 C118,145 112,132 122,122 C130,114 142,118 142,130 C142,140 138,146 130,150 Z" />
      <path d="M45,190 C33,187 26,175 34,164 C41,155 53,158 54,169 C55,178 51,185 45,190 Z" />
      <g transform="translate(20,155)">
        <path d="M0,-10 C4,-6 4,4 0,10 C-4,4 -4,-6 0,-10 Z" />
        <path d="M0,-10 C4,-6 4,4 0,10 C-4,4 -4,-6 0,-10 Z" transform="rotate(72)" />
        <path d="M0,-10 C4,-6 4,4 0,10 C-4,4 -4,-6 0,-10 Z" transform="rotate(144)" />
        <path d="M0,-10 C4,-6 4,4 0,10 C-4,4 -4,-6 0,-10 Z" transform="rotate(216)" />
        <path d="M0,-10 C4,-6 4,4 0,10 C-4,4 -4,-6 0,-10 Z" transform="rotate(288)" />
        <circle cx="0" cy="0" r="3" />
      </g>
      <circle cx="220" cy="60" r="2" />
      <circle cx="235" cy="80" r="1.6" />
      <circle cx="205" cy="45" r="1.6" />
    </svg>
    <span class="au-dome-seal">ق</span>
  </div>
  @endif
 
  <p class="au-brand-text">آثار دست‌ساز میناکاری و فیروزه‌کوبی</p>
</aside>
