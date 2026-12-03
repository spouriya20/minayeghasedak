@php
    $os = \App\Support\OrderStatus::for($order);
@endphp
<article class="po-card">
  <div class="po-top">
    <div>
      <p class="po-num">سفارش شماره‌ی <span dir="ltr">{{ $order->display_number }}</span></p>
      <p class="po-date">
        ثبت‌شده در {{ \App\Support\Jalali::long($order->created_at) }}، ساعت {{ \App\Support\Jalali::time($order->created_at) }}
      </p>
    </div>
    <div class="po-total"><span>مبلغ سفارش</span><strong>{{ number_format($order->total_price) }} تومان</strong></div>
  </div>

  <ul class="po-items">
    @foreach ($order->items as $item)
      <li>
        <span>
          {{ $item->product_name ?: ($item->product ? $item->product->name : 'محصول') }}
          @if ($item->has_gift_box)
            <small style="display:block;opacity:.75;margin-top:2px"><i class="ri-gift-2-line"></i> باکس هدیه: {{ $item->gift_box_name }}</small>
          @endif
        </span>
        <b>{{ $item->quantity }} عدد</b>
      </li>
    @endforeach
  </ul>

  @include('partials.order-status', ['order' => $order, 'mode' => 'full'])

  @if (($os['paid'] && $order->order_number) || $os['key'] === 'delivered')
    <div class="po-actions">
      @if ($os['paid'] && $order->order_number)
        <a href="{{ route('invoice.show', $order->order_number) }}" target="_blank" class="po-btn"><i class="ri-file-text-line"></i> مشاهده فاکتور</a>
      @endif
      @if ($os['key'] === 'delivered')
        <a href="{{ route('panel-return') }}" class="po-btn po-btn-outline">درخواست انصراف / مرجوعی</a>
      @endif
    </div>
  @endif
</article>