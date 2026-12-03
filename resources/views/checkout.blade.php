@extends('layouts.app')

@section('title', 'مینای قاصدک | تسویه‌حساب')

@section('content')
@php
    $summary = $quote['summary'];
    $coupon  = $quote['coupon'];
    $selectedPayment = old('payment_method', $oldPayment);
    // روش پرداخت پیش‌فرض: انتخاب قبلی (اگر معتبر باشد) وگرنه اولین روش در دسترس
    if (! ($selectedPayment && isset($paymentMethods[$selectedPayment]) && $paymentMethods[$selectedPayment]['available'])) {
        $selectedPayment = null;
        foreach ($paymentMethods as $candidate) {
            if ($candidate['available']) { $selectedPayment = $candidate['key']; break; }
        }
    }
    $hasMethods = ! empty($quote['methods']);
    $canPay = $hasMethods && ! empty($paymentMethods);
@endphp
<main class="mq-checkout-page">
  <div class="mq-wrap">

    <nav class="mq-crumbs" aria-label="مسیر صفحه">
      <a href="{{ route('home') }}">خانه</a><i class="ri-arrow-left-s-line"></i>
      <a href="{{ route('cart') }}">سبد خرید</a><i class="ri-arrow-left-s-line"></i>
      <span>تسویه‌حساب</span>
    </nav>

    <h1 class="mq-page-title">تسویه‌حساب</h1>
    <p class="mq-page-sub">اطلاعات تحویل را وارد کنید، روش ارسال و پرداخت را انتخاب کنید و سپس به درگاه منتقل می‌شوید.</p>

    <style>
      .mq-ship-list, .mq-pay-list { display: grid; gap: 10px; }
      .mq-ship-pick, .mq-pay-pick { display: flex; align-items: center; gap: 12px; padding: 14px 16px; border: 1.5px solid var(--mq-card-border, #E6E3EB); border-radius: 14px; cursor: pointer; background: #fff; transition: border-color .2s, background .2s; font-size: calc(14px * var(--mq-fs, 1)); }
      .mq-ship-pick:hover, .mq-pay-pick:hover { border-color: var(--secondary, #087D99); }
      .mq-ship-pick.is-selected, .mq-pay-pick.is-selected { border-color: var(--secondary, #087D99); background: rgba(8, 125, 153, .06); }
      .mq-ship-pick.is-disabled, .mq-pay-pick.is-disabled { opacity: .5; cursor: not-allowed; }
      .mq-ship-pick input, .mq-pay-pick input { accent-color: var(--primary, #241C58); width: 18px; height: 18px; flex-shrink: 0; }
      .mq-ship-pick .mq-ship-name, .mq-pay-pick .mq-pay-name { flex: 1; font-weight: 700; color: var(--primary, #241C58); }
      .mq-ship-pick small, .mq-pay-pick small { display: block; font-weight: 400; color: #6d6a85; font-size: .85em; line-height: 1.8; }
      .mq-chip { display: inline-block; padding: 1px 10px; border-radius: 999px; background: #fff3d9; color: #8a6100; font-size: .78em; font-weight: 700; margin-right: 6px; }
      .mq-pay-note { margin: 12px 0 0; font-size: calc(12.5px * var(--mq-fs, 1)); color: #5c5973; line-height: 2; }
      .mq-error-box { scroll-margin-top: 110px; }
      .mq-error-box ul { margin: 6px 0 0; padding-right: 20px; }
      .mq-field.has-error input, .mq-field.has-error select, .mq-field.has-error textarea { border-color: #b3432f; }
      .mq-check.has-error { color: #b3432f; }
      .mq-pick-group.has-error { outline: 2px solid #f0b9b0; border-radius: 14px; outline-offset: 4px; }
    </style>

    {{-- خلاصه‌ی خطاها: بالای صفحه (هم خطاهای سرور، هم خطاهای فرم که با جاوااسکریپت پر می‌شود) --}}
    <div id="mq-form-errors" class="mq-alert is-error mq-error-box" role="alert" tabindex="-1" @if (! $errors->any()) hidden @endif>
      <strong id="mq-form-errors-title">{{ $errors->has('checkout') && $errors->count() === 1 ? 'پرداخت انجام نشد:' : 'لطفاً موارد زیر را بررسی کنید:' }}</strong>
      <ul id="mq-form-errors-list">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>

    @if (! $hasMethods)
      <div class="mq-alert is-error">در حال حاضر هیچ روش ارسالی فعال نیست. لطفاً بعداً دوباره تلاش کنید یا با پشتیبانی تماس بگیرید.</div>
    @endif
    @if (empty($paymentMethods))
      <div class="mq-alert is-error">در حال حاضر هیچ روش پرداختی فعال نیست. لطفاً بعداً دوباره تلاش کنید یا با پشتیبانی تماس بگیرید.</div>
    @endif
    @if ($quote['coupon_error'])
      <div class="mq-alert is-info">{{ $quote['coupon_error'] }}</div>
    @endif

    <form method="POST" action="{{ route('checkout.store') }}" id="mq-checkout-form" novalidate
          data-subtotal="{{ $quote['subtotal'] }}" data-discount="{{ $quote['discount'] }}"
          data-require-terms="{{ $requireTerms ? 1 : 0 }}">
      @csrf
      <input type="hidden" name="expected_total" id="mq-expected-total" value="{{ $quote['total'] }}">

      <div class="mq-layout">

        <div>
          <section class="mq-card">
            <h2 class="mq-card-title"><span class="mq-step">1</span> اطلاعات تحویل‌گیرنده</h2>
            <div class="mq-form-grid">
              <div class="mq-field @error('name') has-error @enderror">
                <label for="f-name">نام و نام خانوادگی</label>
                <input id="f-name" name="name" type="text" maxlength="80" autocomplete="name" value="{{ old('name', $customer->name) }}" required>
                @error('name')<span class="mq-field-error">{{ $message }}</span>@enderror
              </div>
              <div class="mq-field @error('phone') has-error @enderror">
                <label for="f-phone">شماره موبایل گیرنده</label>
                <input id="f-phone" name="phone" type="tel" inputmode="numeric" dir="ltr" maxlength="14" autocomplete="tel" value="{{ old('phone', $customer->phone) }}" required>
                @error('phone')<span class="mq-field-error">{{ $message }}</span>@enderror
              </div>
            </div>
          </section>

          <section class="mq-card">
            <h2 class="mq-card-title"><span class="mq-step">2</span> آدرس تحویل</h2>
            <div class="mq-form-grid">
              <div class="mq-field @error('province') has-error @enderror">
                <label for="f-province">استان</label>
                <select id="f-province" name="province" required>
                  <option value="">انتخاب کنید</option>
                  @foreach ($provinces as $province)
                    <option value="{{ $province }}" @selected(old('province', $customer->province) === $province)>{{ $province }}</option>
                  @endforeach
                </select>
                @error('province')<span class="mq-field-error">{{ $message }}</span>@enderror
              </div>
              <div class="mq-field @error('city') has-error @enderror">
                <label for="f-city">شهر</label>
                <input id="f-city" name="city" type="text" maxlength="60" autocomplete="address-level2" value="{{ old('city', $customer->city) }}" required>
                @error('city')<span class="mq-field-error">{{ $message }}</span>@enderror
              </div>
              <div class="mq-field is-wide @error('address') has-error @enderror">
                <label for="f-address">آدرس کامل (خیابان، کوچه، پلاک، واحد)</label>
                <textarea id="f-address" name="address" maxlength="250" autocomplete="street-address" required>{{ old('address', $customer->address) }}</textarea>
                @error('address')<span class="mq-field-error">{{ $message }}</span>@enderror
              </div>
              <div class="mq-field @error('postal_code') has-error @enderror">
                <label for="f-postal">کد پستی</label>
                <input id="f-postal" name="postal_code" type="text" inputmode="numeric" dir="ltr" maxlength="10" autocomplete="postal-code" value="{{ old('postal_code', $customer->postal_code) }}" required>
                <span class="mq-field-hint">۱۰ رقم، بدون خط تیره</span>
                @error('postal_code')<span class="mq-field-error">{{ $message }}</span>@enderror
              </div>
              <div class="mq-field" style="justify-content:flex-end">
                <label class="mq-check">
                  <input type="checkbox" name="save_address" value="1" @checked(old('save_address', true))>
                  <span>این آدرس در حساب من ذخیره شود</span>
                </label>
              </div>
            </div>
          </section>

          <section class="mq-card">
            <h2 class="mq-card-title"><span class="mq-step">3</span> روش ارسال</h2>
            @if (! $hasMethods)
              <div class="mq-alert is-error" style="margin-bottom:0">در حال حاضر هیچ روش ارسالی فعال نیست.</div>
            @else
              <div class="mq-ship-list mq-pick-group" id="mq-ship-list" data-origin="{{ $originCity }}">
                @foreach ($quote['methods'] as $key => $method)
                  @php $isPostpaid = $method['postpaid'] && $method['price'] > 0; @endphp
                  <label class="mq-ship-pick" data-price="{{ $method['price'] }}" data-postpaid="{{ $isPostpaid ? 1 : 0 }}" data-city-only="{{ $method['city_only'] ? 1 : 0 }}">
                    <input type="radio" name="shipping_method" value="{{ $key }}" @checked(old('shipping_method', $quote['method']) === $key)>
                    <span class="mq-ship-name">
                      {{ $method['label'] }}
                      @if ($isPostpaid)<span class="mq-chip">پس‌کرایه</span>@endif
                      @if ($method['city_only'] && $originCity)<small>فقط برای سفارش‌های داخل شهر {{ $originCity }}</small>@endif
                      @if ($isPostpaid)<small>هزینه‌ی ارسال هنگام تحویل سفارش پرداخت می‌شود و جزو مبلغ پرداخت آنلاین نیست.</small>@endif
                    </span>
                    <strong class="mq-amt">@if ($method['price'] > 0)<span class="mq-num">{{ number_format($method['price']) }}</span> <span class="mq-cur">تومان</span>@else رایگان @endif</strong>
                  </label>
                @endforeach
              </div>
              @if ($estimatedDelivery)
                <p class="mq-sum-note">زمان تقریبی تحویل: {{ $estimatedDelivery }}</p>
              @endif
            @endif
          </section>

          <section class="mq-card">
            <h2 class="mq-card-title"><span class="mq-step">4</span> روش پرداخت</h2>
            @if (empty($paymentMethods))
              <div class="mq-alert is-error" style="margin-bottom:0">در حال حاضر هیچ روش پرداختی فعال نیست.</div>
            @else
              <div class="mq-pay-list mq-pick-group" id="mq-pay-list">
                @foreach ($paymentMethods as $key => $pm)
                  <label class="mq-pay-pick {{ $pm['available'] ? '' : 'is-disabled' }}" data-key="{{ $key }}" data-bnpl="{{ $pm['bnpl'] ? 1 : 0 }}"
                         data-min="{{ $pm['bnpl'] ? \App\Support\ShopSettings::bnplMin($key) : 0 }}" data-max="{{ $pm['bnpl'] ? \App\Support\ShopSettings::bnplMax($key) : 0 }}">
                    <input type="radio" name="payment_method" value="{{ $key }}" @checked($selectedPayment === $key) @disabled(! $pm['available'])>
                    <span class="mq-pay-name">
                      {{ $pm['label'] }}
                      @if ($pm['bnpl'])
                        <small class="mq-pay-info">
                          پرداخت در چند قسط؛ شرایط و مبلغ دقیق اقساط را در صفحه‌ی خود درگاه می‌بینید.
                          <span class="mq-pay-installment">@if ($pm['available'] && $pm['installment']) هر قسط حدود {{ number_format($pm['installment']) }} تومان (برآورد ۴ قسط مساوی). @endif</span>
                        </small>
                        <small class="mq-pay-reason" style="color:#b3432f">{{ $pm['available'] ? '' : $pm['reason'] }}</small>
                      @else
                        <small>پرداخت امن با کارت‌های عضو شتاب از طریق درگاه زرین‌پال</small>
                      @endif
                    </span>
                  </label>
                @endforeach
              </div>
              <p class="mq-pay-note">
                قیمت در همه‌ی روش‌های پرداخت یکی است و هزینه‌ی اضافه‌ای بابت پرداخت اقساطی از طرف فروشگاه دریافت نمی‌شود. پرداخت اقساطی تابع شرایط و قوانین
                همان درگاه است و فقط برای کاربران دارای اعتبار فعال امکان‌پذیر است.
              </p>
            @endif
          </section>

          <section class="mq-card">
            <h2 class="mq-card-title"><span class="mq-step">5</span> تأیید و پرداخت</h2>
            <label class="mq-check @error('accepted') has-error @enderror" id="mq-terms-label">
              <input type="checkbox" id="f-terms" name="accepted" value="1" @checked(old('accepted'))>
              <span>
                <a href="{{ route('rule') }}" target="_blank" rel="noopener">قوانین و شرایط خرید</a>
                (شامل شرایط انصراف و بازگشت کالا) را خوانده‌ام و می‌پذیرم.@if (! $requireTerms) <small>(اختیاری)</small>@endif
              </span>
            </label>
            @error('accepted')<span class="mq-field-error">{{ $message }}</span>@enderror
          </section>
        </div>

        <aside class="mq-aside">
          <div class="mq-card">
            <h2 class="mq-card-title">خلاصه‌ی سفارش</h2>

            <div class="mq-mini">
              @foreach ($summary['lines'] as $line)
                <div class="mq-mini-item">
                  @if ($line['image'])
                    <img src="{{ $line['image'] }}" alt="{{ $line['name'] }}">
                  @else
                    <div class="mq-thumb-empty"><i class="ri-image-line"></i></div>
                  @endif
                  <p>{{ $line['name'] }}<br><small>{{ $line['qty'] }} عدد</small>@if (! empty($line['box_name']))<br><small class="mq-box-note"><i class="ri-gift-2-line"></i> باکس هدیه: {{ $line['box_name'] }}</small>@endif</p>
                  <div class="mq-mini-amount">
                    @if (! empty($line['old_price']))
                      <del><span class="mq-num">{{ number_format($line['old_price'] * $line['qty']) }}</span></del>
                    @endif
                    <b class="mq-amt"><span class="mq-num">{{ number_format($line['line_total']) }}</span> <span class="mq-cur">تومان</span></b>
                  </div>
                </div>
              @endforeach
            </div>

            {{-- کد تخفیف --}}
            <div id="mq-coupon-box">
              @if ($coupon)
                <div class="mq-coupon-applied"><span>کد «{{ $coupon->code }}» اعمال شد</span><button type="button" id="mq-coupon-remove">حذف</button></div>
              @else
                <div class="mq-coupon">
                  <input type="text" id="mq-coupon-input" maxlength="40" placeholder="کد تخفیف" autocomplete="off">
                  <button type="button" id="mq-coupon-apply">اعمال</button>
                </div>
              @endif
              <p class="mq-coupon-msg" id="mq-coupon-msg"></p>
            </div>

            <div class="mq-sum-row"><span class="mq-sum-label">جمع اقلام</span><strong class="mq-amt" id="mq-sum-subtotal"><span class="mq-num">{{ number_format($quote['subtotal']) }}</span> <span class="mq-cur">تومان</span></strong></div>
            <div class="mq-sum-row is-discount" id="mq-sum-discount-row" @if ($quote['discount'] <= 0) style="display:none" @endif>
              <span class="mq-sum-label">تخفیف</span><strong class="mq-amt" id="mq-sum-discount"><span class="mq-num">−{{ number_format($quote['discount']) }}</span> <span class="mq-cur">تومان</span></strong>
            </div>
            <div class="mq-sum-row"><span class="mq-sum-label">هزینه‌ی ارسال</span><strong class="mq-amt" id="mq-sum-shipping">@if ($quote['shipping'] > 0)<span class="mq-num">{{ number_format($quote['shipping']) }}</span> <span class="mq-cur">تومان</span>@if ($quote['shipping_postpaid']) <span class="mq-sub">(پس‌کرایه)</span>@endif @else رایگان @endif</strong></div>
            <div class="mq-sum-row is-total"><span class="mq-sum-label">مبلغ قابل پرداخت <small id="mq-sum-total-note" class="mq-sum-sub">{{ $quote['shipping_postpaid'] ? '(بدون هزینه‌ی ارسال)' : '' }}</small></span><strong class="mq-amt" id="mq-sum-total"><span class="mq-num">{{ number_format($quote['total']) }}</span> <span class="mq-cur">تومان</span></strong></div>
            <div class="mq-sum-row" id="mq-sum-due-row" @if (! $quote['shipping_postpaid']) style="display:none" @endif>
              <span class="mq-sum-label">هزینه‌ی ارسال هنگام تحویل</span><strong class="mq-amt" id="mq-sum-due"><span class="mq-num">{{ number_format($quote['shipping']) }}</span> <span class="mq-cur">تومان</span></strong>
            </div>

            <button type="submit" class="mq-btn mq-btn-primary mq-btn-block" id="mq-pay-btn" style="margin-top:18px" @if (! $canPay) disabled @endif>
              <i class="ri-lock-2-line"></i> <span>پرداخت امن</span>
            </button>
            <div class="mq-secure-note"><i class="ri-shield-check-line"></i> پرداخت از طریق درگاه معتبر انجام می‌شود</div>

            <div class="mq-seller">
              <b>فروشنده:</b> {{ $store['name'] }}<br>
              @if ($store['address'])<b>نشانی:</b> {{ $store['address'] }}<br>@endif
              @if ($store['phone'])<b>تلفن:</b> <span dir="ltr">{{ $store['phone'] }}</span>@endif
            </div>
          </div>
        </aside>

      </div>
    </form>
  </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('mq-checkout-form');
  var payBtn = document.getElementById('mq-pay-btn');
  var csrf = document.querySelector('meta[name="csrf-token"]').content;
  var couponUrl = @json(route('checkout.coupon.apply'));
  var removeUrl = @json(route('checkout.coupon.remove'));
  var fmt = function (n) { return Number(n || 0).toLocaleString('en-US'); };
  // مبلغ + «تومان» به‌صورت یک تکه‌ی جدانشدنی (عدد چپ‌به‌راست، تا علامت و ویرگول به‌هم نریزند)
  var money = function (n) { return '<span class="mq-num">' + fmt(n) + '</span> <span class="mq-cur">تومان</span>'; };
  var subtotal = parseInt(form.getAttribute('data-subtotal'), 10) || 0;
  var discount = parseInt(form.getAttribute('data-discount'), 10) || 0;
  var requireTerms = form.getAttribute('data-require-terms') === '1';

  var box = document.getElementById('mq-form-errors');
  var boxList = document.getElementById('mq-form-errors-list');
  var boxTitle = document.getElementById('mq-form-errors-title');

  /* ---------- نمایش خطا در بالای صفحه ---------- */
  function showErrors(messages) {
    boxList.innerHTML = '';
    messages.forEach(function (m) {
      var li = document.createElement('li');
      li.textContent = m;
      boxList.appendChild(li);
    });
    boxTitle.textContent = 'لطفاً موارد زیر را تکمیل کنید:';
    box.hidden = false;
    box.scrollIntoView({ behavior: 'smooth', block: 'start' });
    box.focus({ preventScroll: true });
  }

  // خطاهای سروری که صفحه با آن‌ها بالا آمده، هم باید دیده شوند
  if (!box.hidden) { box.scrollIntoView({ block: 'start' }); }

  function clearMarks() {
    form.querySelectorAll('.has-error').forEach(function (el) { el.classList.remove('has-error'); });
  }

  /* ---------- اعتبارسنجی پیش از ارسال (سرور دوباره همه‌چیز را بررسی می‌کند) ---------- */
  function toLatin(s) {
    return String(s || '').replace(/[۰-۹]/g, function (d) { return String(d.charCodeAt(0) - 1776); })
                          .replace(/[٠-٩]/g, function (d) { return String(d.charCodeAt(0) - 1632); });
  }

  function validate() {
    var problems = [];
    function add(message, el, markEl) {
      problems.push({ message: message, el: el, mark: markEl || el });
    }
    function val(id) { var el = document.getElementById(id); return el ? el.value.trim() : ''; }

    if (val('f-name').length < 3) add('نام و نام خانوادگی گیرنده را وارد نکرده‌اید (حداقل ۳ حرف).', document.getElementById('f-name'), document.getElementById('f-name').closest('.mq-field'));

    var phone = toLatin(val('f-phone')).replace(/[^0-9+]/g, '');
    if (!/^(\+98|0098|98|0)?9[0-9]{9}$/.test(phone)) add('شماره موبایل گیرنده را درست وارد نکرده‌اید (مثال: 09123456789).', document.getElementById('f-phone'), document.getElementById('f-phone').closest('.mq-field'));

    if (val('f-province') === '') add('استان را انتخاب نکرده‌اید.', document.getElementById('f-province'), document.getElementById('f-province').closest('.mq-field'));
    if (val('f-city').length < 2) add('شهر را وارد نکرده‌اید.', document.getElementById('f-city'), document.getElementById('f-city').closest('.mq-field'));
    if (val('f-address').length < 10) add('آدرس کامل را وارد نکرده‌اید (حداقل ۱۰ حرف: خیابان، کوچه، پلاک، واحد).', document.getElementById('f-address'), document.getElementById('f-address').closest('.mq-field'));
    if (!/^[0-9]{10}$/.test(toLatin(val('f-postal')))) add('کد پستی را درست وارد نکرده‌اید (باید ۱۰ رقم باشد).', document.getElementById('f-postal'), document.getElementById('f-postal').closest('.mq-field'));

    var shipList = document.getElementById('mq-ship-list');
    if (shipList && !form.querySelector('input[name="shipping_method"]:checked')) {
      add('روش ارسال را انتخاب نکرده‌اید.', shipList.querySelector('input:not(:disabled)'), shipList);
    }

    var payList = document.getElementById('mq-pay-list');
    if (payList && !form.querySelector('input[name="payment_method"]:checked')) {
      add('روش پرداخت را انتخاب نکرده‌اید.', payList.querySelector('input:not(:disabled)'), payList);
    }

    var terms = document.getElementById('f-terms');
    if (requireTerms && terms && !terms.checked) {
      add('تیک «قوانین و شرایط خرید» را نزده‌اید؛ لطفاً قوانین را بخوانید و تیک را بزنید.', terms, document.getElementById('mq-terms-label'));
    }

    return problems;
  }

  form.addEventListener('submit', function (e) {
    clearMarks();
    var problems = validate();

    if (problems.length) {
      e.preventDefault();
      problems.forEach(function (p) { if (p.mark) p.mark.classList.add('has-error'); });
      showErrors(problems.map(function (p) { return p.message; }));
      // نخستین فیلدِ ناقص برای تکمیل فوکوس می‌گیرد (بعد از اسکرول به خطاها)
      var first = problems[0].el;
      if (first && first.focus) { setTimeout(function () { first.focus({ preventScroll: true }); }, 400); }
      return;
    }

    box.hidden = true;
    payBtn.classList.add('is-loading');
    payBtn.querySelector('span').textContent = 'در حال انتقال به درگاه…';
  });

  // با پر شدن فیلد، علامت خطای همان فیلد برداشته می‌شود
  form.addEventListener('input', function (e) { var f = e.target.closest('.has-error'); if (f) f.classList.remove('has-error'); });
  form.addEventListener('change', function (e) { var f = e.target.closest('.has-error'); if (f) f.classList.remove('has-error'); });

  window.addEventListener('pageshow', function (e) {
    if (e.persisted) {
      payBtn.classList.remove('is-loading');
      payBtn.querySelector('span').textContent = 'پرداخت امن';
    }
  });

  /* ---------- روش ارسال و پرداخت: فقط نمایش لحظه‌ای؛ مبلغ نهایی را سرور از دیتابیس حساب می‌کند ---------- */
  var shipList = document.getElementById('mq-ship-list');
  var payList = document.getElementById('mq-pay-list');
  var cityInput = document.getElementById('f-city');

  function norm(t) {
    return String(t || '').toLowerCase().trim()
      .replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/ة/g, 'ه')
      .replace(/[\s\u200c\u200b\-_.]+/g, '');
  }

  function refresh() {
    var price = 0, postpaid = false;

    if (shipList) {
      var origin = norm(shipList.getAttribute('data-origin'));
      var city = norm(cityInput ? cityInput.value : '');
      var picks = shipList.querySelectorAll('.mq-ship-pick');
      var chosen = null;

      picks.forEach(function (pick) {
        var input = pick.querySelector('input');
        var allowed = pick.getAttribute('data-city-only') !== '1' || (origin !== '' && origin === city);
        input.disabled = !allowed;
        pick.classList.toggle('is-disabled', !allowed);
        if (!allowed && input.checked) input.checked = false;
      });

      picks.forEach(function (pick) {
        var input = pick.querySelector('input');
        if (input.checked && !input.disabled) chosen = pick;
      });

      if (!chosen) {
        for (var i = 0; i < picks.length; i++) {
          var c = picks[i].querySelector('input');
          if (!c.disabled) { c.checked = true; chosen = picks[i]; break; }
        }
      }

      picks.forEach(function (pick) { pick.classList.toggle('is-selected', pick === chosen); });

      if (chosen) {
        price = parseInt(chosen.getAttribute('data-price'), 10) || 0;
        postpaid = chosen.getAttribute('data-postpaid') === '1';
      }
    }

    var online = Math.max(0, subtotal - discount) + (postpaid ? 0 : price);

    document.getElementById('mq-sum-shipping').innerHTML = price > 0 ? money(price) + (postpaid ? ' <span class="mq-sub">(پس‌کرایه)</span>' : '') : 'رایگان';
    document.getElementById('mq-sum-total').innerHTML = money(online);
    document.getElementById('mq-sum-total-note').textContent = postpaid ? '(بدون هزینه‌ی ارسال)' : '';
    document.getElementById('mq-sum-due-row').style.display = postpaid ? '' : 'none';
    document.getElementById('mq-sum-due').innerHTML = money(price);
    document.getElementById('mq-expected-total').value = online;

    // روش‌های پرداخت اقساطی فقط در بازه‌ی مبلغ مجازشان فعال‌اند (مبلغ آنلاین = پس از تخفیف و بدون پس‌کرایه)
    if (payList) {
      var firstOk = null, anyChecked = false;

      payList.querySelectorAll('.mq-pay-pick').forEach(function (pick) {
        var input = pick.querySelector('input');
        if (pick.getAttribute('data-bnpl') === '1') {
          var min = parseInt(pick.getAttribute('data-min'), 10) || 0;
          var max = parseInt(pick.getAttribute('data-max'), 10) || 0;
          var ok = (min === 0 || online >= min) && (max === 0 || online <= max);
          var reason = pick.querySelector('.mq-pay-reason');
          var inst = pick.querySelector('.mq-pay-installment');
          input.disabled = !ok;
          pick.classList.toggle('is-disabled', !ok);
          if (!ok && input.checked) input.checked = false;
          if (reason) reason.textContent = ok ? '' : (min > 0 && online < min ? 'برای سفارش‌های حداقل ' + fmt(min) + ' تومان' : 'برای سفارش‌های حداکثر ' + fmt(max) + ' تومان');
          if (inst) inst.textContent = ok && online > 0 ? 'هر قسط حدود ' + fmt(Math.ceil(online / 4)) + ' تومان (برآورد ۴ قسط مساوی).' : '';
        }
        if (!input.disabled && !firstOk) firstOk = input;
        if (input.checked && !input.disabled) anyChecked = true;
      });

      if (!anyChecked && firstOk) firstOk.checked = true;

      payList.querySelectorAll('.mq-pay-pick').forEach(function (pick) {
        pick.classList.toggle('is-selected', pick.querySelector('input').checked);
      });
    }
  }

  if (shipList) shipList.addEventListener('change', refresh);
  if (payList) payList.addEventListener('change', refresh);
  if (cityInput) { cityInput.addEventListener('input', refresh); cityInput.addEventListener('change', refresh); }
  refresh();

  /* ---------- کد تخفیف ---------- */
  function post(method, url, body) {
    return fetch(url, {
      method: method, credentials: 'same-origin',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
      body: body ? JSON.stringify(body) : undefined
    }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
      .catch(function () { return { ok: false, d: { message: 'ارتباط با سرور برقرار نشد.' } }; });
  }

  var couponBox = document.getElementById('mq-coupon-box');
  couponBox.addEventListener('click', function (e) {
    var msg = document.getElementById('mq-coupon-msg');

    if (e.target.id === 'mq-coupon-apply') {
      var code = document.getElementById('mq-coupon-input').value.trim();
      if (!code) { msg.className = 'mq-coupon-msg is-err'; msg.textContent = 'کد تخفیف را وارد کنید.'; return; }
      post('POST', couponUrl, { code: code }).then(function (res) {
        if (res.ok && res.d.ok) { window.location.reload(); return; }
        msg.className = 'mq-coupon-msg is-err';
        msg.textContent = res.d.message || 'کد تخفیف معتبر نیست.';
      });
    }

    if (e.target.id === 'mq-coupon-remove') {
      post('DELETE', removeUrl).then(function () { window.location.reload(); });
    }
  });
});
</script>
@endsection
