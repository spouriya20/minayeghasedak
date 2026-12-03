@extends('layouts.app')

@section('title', 'مینای قاصدک | نتیجه‌ی سفارش')

@section('styles')
  @if ($state === 'pending')
    {{-- وضعیت پرداخت هنوز نامعلوم است؛ صفحه خودش دوباره بررسی می‌کند --}}
    <meta http-equiv="refresh" content="20">
  @endif
@endsection

@section('content')
<main class="mq-result-page">
  <div class="mq-wrap">

    @if ($state === 'paid')
      <div class="mq-result-hero is-paid">
        <i class="ri-checkbox-circle-fill"></i>
        <h1>سفارش شما با موفقیت ثبت شد</h1>
        <p>{{ $successMessage ?: 'پرداخت شما تأیید شد. اثر شما به‌زودی آماده‌ی ارسال می‌شود و وضعیت سفارش را در «سفارش‌های من» می‌توانید دنبال کنید.' }}</p>
        <div class="mq-result-actions">
          <a href="{{ route('invoice.show', $order->order_number) }}" target="_blank" class="mq-btn mq-btn-primary"><i class="ri-file-text-line"></i> مشاهده فاکتور</a>
          <a href="{{ route('panel-order') }}" class="mq-btn mq-btn-outline">سفارش‌های من</a>
          <a href="{{ route('shop') }}" class="mq-btn mq-btn-outline">ادامه‌ی خرید</a>
        </div>
      </div>
    @elseif ($state === 'pending')
      <div class="mq-result-hero is-pending">
        <i class="ri-time-line"></i>
        <h1>در حال بررسی پرداخت</h1>
        <p>نتیجه‌ی پرداخت هنوز از درگاه تأیید نشده است. لطفاً چند دقیقه صبر کنید؛ این صفحه خودکار به‌روز می‌شود. اگر مبلغی از حساب شما کسر شده باشد، پرداخت پس از تأیید ثبت می‌شود و در غیر این صورت طبق قوانین درگاه به حساب شما برمی‌گردد.</p>
      </div>
    @else
      <div class="mq-result-hero is-failed">
        <i class="ri-close-circle-fill"></i>
        <h1>پرداخت انجام نشد</h1>
        <p>پرداخت این سفارش کامل نشد و سفارش ثبت نهایی نشده است. اگر مبلغی از حساب شما کسر شده، طبق قوانین درگاه به حساب شما برمی‌گردد. سبد خرید شما سر جایش است و می‌توانید دوباره تلاش کنید.</p>
        <div class="mq-result-actions">
          <a href="{{ route('cart') }}" class="mq-btn mq-btn-primary">بازگشت به سبد خرید</a>
          <a href="{{ route('contactus') }}" class="mq-btn mq-btn-outline">تماس با پشتیبانی</a>
        </div>
      </div>
    @endif

    <div class="mq-layout">
      <div>
        <section class="mq-card">
          <h2 class="mq-card-title">مشخصات سفارش</h2>
          <div class="mq-kv">
            <div><span>شماره سفارش</span><b dir="ltr">{{ $order->display_number }}</b></div>
            <div><span>تاریخ ثبت</span><b>{{ $dateFa }}</b></div>
            @if ($state === 'paid')
              <div><span>کد پیگیری پرداخت</span><b dir="ltr">{{ $order->transaction_id ?: '—' }}</b></div>
              <div><span>زمان پرداخت</span><b>{{ $paidFa }}</b></div>
              @if ($order->payment_card_pan)
                <div><span>شماره کارت پرداخت‌کننده</span><b dir="ltr">{{ $order->payment_card_pan }}</b></div>
              @endif
            @endif
            <div><span>مبلغ</span><b>{{ number_format($order->total_price) }} تومان</b></div>
            @if ($order->shipping_method_label)
              <div><span>روش ارسال</span><b>{{ $order->shipping_method_label }}</b></div>
            @endif
            @if ($order->payment_method_label)
              <div><span>روش پرداخت</span><b>{{ $order->payment_method_label }}</b></div>
            @endif
          </div>
        </section>

        <section class="mq-card">
          <h2 class="mq-card-title">اقلام سفارش</h2>
          <div class="mq-mini" style="max-height:none">
            @foreach ($order->items as $item)
              <div class="mq-mini-item" style="grid-template-columns: minmax(0,1fr) auto">
                <p>{{ $item->product_name ?: 'محصول' }}<br><small>{{ $item->quantity }} عدد × {{ number_format($item->price) }} تومان</small>@if ($item->has_gift_box)<br><small><i class="ri-gift-2-line"></i> باکس هدیه: {{ $item->gift_box_name }} ({{ number_format($item->gift_box_price) }} تومان برای هر عدد)</small>@endif</p>
                <b>{{ number_format($item->line_total) }}</b>
              </div>
            @endforeach
          </div>
          @if ($order->discount_amount > 0)
            <div class="mq-sum-row is-discount"><span>تخفیف</span><strong>−{{ number_format($order->discount_amount) }} تومان</strong></div>
          @endif
          <div class="mq-sum-row"><span>هزینه‌ی ارسال{{ $order->shipping_method_label ? ' (' . $order->shipping_method_label . ')' : '' }}</span><strong>{{ $order->shipping_cost > 0 ? number_format($order->shipping_cost) . ' تومان' . ($order->shipping_postpaid ? ' — پس‌کرایه' : '') : 'رایگان' }}</strong></div>
          <div class="mq-sum-row is-total"><span>{{ $order->shipping_postpaid ? 'مبلغ پرداخت‌شده' : 'مبلغ کل' }}</span><strong>{{ number_format($order->total_price) }} تومان</strong></div>
          @if ($order->shipping_postpaid)
            <p class="mq-sum-note"><b>پس‌کرایه:</b> هزینه‌ی ارسال ({{ number_format($order->shipping_cost) }} تومان) در همین مبلغ نیست و هنگام تحویل سفارش به پیک/پست پرداخت می‌شود.</p>
          @endif
        </section>

        <section class="mq-card">
          <h2 class="mq-card-title">آدرس تحویل</h2>
          <div class="mq-kv">
            <div><span>گیرنده</span><b>{{ $order->shipping_name }}</b></div>
            <div><span>موبایل</span><b dir="ltr">{{ $order->shipping_phone }}</b></div>
            <div style="grid-column:1/-1"><span>نشانی</span><b>{{ $order->shipping_province }}، {{ $order->shipping_city }}، {{ $order->shipping_address }}</b></div>
            <div><span>کد پستی</span><b dir="ltr">{{ $order->shipping_postal_code }}</b></div>
          </div>
        </section>
      </div>

      @if ($state === 'paid')
        {{-- اطلاعاتی که طبق ماده ۳۴ قانون تجارت الکترونیکی همراه تأیید سفارش باید به مشتری داده شود --}}
        <aside class="mq-aside">
          <div class="mq-card mq-legal">
            <h2 class="mq-card-title">اطلاعات مهم سفارش</h2>
            <h3>شرایط انصراف از خرید</h3>
            <p>مطابق قانون تجارت الکترونیکی، تا {{ $legal['withdrawal_days'] }} روز پس از تحویل کالا حق انصراف از خرید را دارید. شرایط و روش ثبت درخواست در <a href="{{ route('rule') }}">صفحه‌ی قوانین</a> و بخش <a href="{{ route('panel-return') }}">درخواست انصراف/مرجوعی</a> آمده است.</p>
            <h3>ضمانت و خدمات پس از فروش</h3>
            <p>{{ $legal['warranty_text'] }}</p>
            <h3>نشانی و ارتباط برای پیگیری و شکایت</h3>
            <p>
              {{ $store['name'] }}<br>
              @if ($store['address']){{ $store['address'] }}<br>@endif
              @if ($store['phone'])تلفن: <span dir="ltr">{{ $store['phone'] }}</span><br>@endif
              @if ($store['email'])ایمیل: <span dir="ltr">{{ $store['email'] }}</span>@endif
            </p>
          </div>
        </aside>
      @endif
    </div>

  </div>
</main>
@endsection
