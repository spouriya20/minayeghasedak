@extends('admin.layouts.layoutMaster')
 
@section('title', 'جزئیات سفارش - پنل مدیریت')
 
@section('content')
@php
    $statusLabels = [
        'pending'    => ['title' => 'در انتظار', 'class' => 'bg-label-secondary'],
        'processing' => ['title' => 'در حال آماده‌سازی', 'class' => 'bg-label-warning'],
        'shipped'    => ['title' => 'ارسال‌شده', 'class' => 'bg-label-primary'],
        'delivered'  => ['title' => 'تحویل‌داده‌شده', 'class' => 'bg-label-success'],
        'cancelled'  => ['title' => 'لغوشده', 'class' => 'bg-label-danger'],
    ];
    $paymentLabels = [
        'pending' => ['title' => 'در انتظار پرداخت', 'class' => 'bg-label-warning'],
        'paid'    => ['title' => 'پرداخت‌شده', 'class' => 'bg-label-success'],
        'failed'  => ['title' => 'ناموفق', 'class' => 'bg-label-danger'],
    ];
    $eventLabels = [
        'created'               => 'ثبت سفارش و رزرو موجودی',
        'redirected_to_gateway' => 'انتقال به درگاه پرداخت',
        'paid'                  => 'پرداخت تأیید شد',
        'released'              => 'لغو سفارش و آزادسازی موجودی',
        'verify_unknown'        => 'نتیجه‌ی تأیید پرداخت نامعلوم بود',
        'late_payment_no_stock' => 'پرداخت دیرهنگام و نبود موجودی',
        'reserved_again'        => 'موجودی دوباره رزرو شد',
        'status_changed'        => 'تغییر وضعیت توسط ادمین',
    ];
    $statusInfo  = $statusLabels[$order->status] ?? ['title' => $order->status, 'class' => 'bg-label-secondary'];
    $paymentInfo = $paymentLabels[$order->payment_status] ?? ['title' => $order->payment_status, 'class' => 'bg-label-secondary'];
    $subtotal    = $order->items->sum(fn($item) => $item->line_total);
    $isPaid      = $order->payment_status === 'paid';
@endphp
 
<h4 class="py-3 mb-4">
  <span class="text-muted fw-light">فروشگاه /</span> جزئیات سفارش
</h4>

@if (session('success'))
  <div class="alert alert-success alert-dismissible" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
@endif
@if (session('error'))
  <div class="alert alert-danger alert-dismissible" role="alert">
    {{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
@endif
@if ($errors->any())
  <div class="alert alert-danger" role="alert">
    @foreach ($errors->all() as $error)
      <div>{{ $error }}</div>
    @endforeach
  </div>
@endif
 
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-3">
  <div class="d-flex flex-column justify-content-center">
    <h5 class="mb-1 mt-3">
      سفارش <span dir="ltr">{{ $order->display_number }}</span>
      <span class="badge {{ $paymentInfo['class'] }} me-2 ms-2 rounded-pill">{{ $paymentInfo['title'] }}</span>
      <span class="badge {{ $statusInfo['class'] }} rounded-pill">{{ $statusInfo['title'] }}</span>
    </h5>
    <p class="text-body">ثبت‌شده در {{ \App\Support\Jalali::long($order->created_at) }}، ساعت {{ \App\Support\Jalali::time($order->created_at) }}</p>
  </div>
  <div class="d-flex align-content-center flex-wrap gap-2">
    @if ($isPaid)
      <a href="{{ route('admin.ecommerce.order.invoice', $order) }}" target="_blank" class="btn btn-primary">مشاهده فاکتور</a>
    @endif
    <a href="{{ route('admin.ecommerce.order.list') }}" class="btn btn-outline-secondary">بازگشت به لیست</a>
  </div>
</div>
 
<div class="row">
  <div class="col-12 col-lg-8">
    <div class="card mb-4">
      <div class="card-header">
        <h5 class="card-title m-0">اقلام سفارش</h5>
      </div>
      <div class="table-responsive">
        <table class="table">
          <thead class="table-light">
            <tr>
              <th class="w-50">محصول</th>
              <th>قیمت واحد</th>
              <th>تعداد</th>
              <th>جمع</th>
            </tr>
          </thead>
          <tbody>
            @forelse($order->items as $item)
              <tr>
                <td>
                  <div class="d-flex align-items-center">
                    @php $image = $item->product?->images->first(); @endphp
                    @if($image)
                      <img src="{{ $image->url }}" class="rounded-2 me-3" style="width:40px;height:40px;object-fit:cover;">
                    @endif
                    <span>
                      {{ $item->product_name ?: ($item->product->name ?? 'محصول حذف‌شده') }}
                      @if ($item->has_gift_box)
                        <small class="d-block text-muted"><i class="mdi mdi-gift-outline"></i> باکس هدیه: {{ $item->gift_box_name }} ({{ number_format($item->gift_box_price) }} تومان)</small>
                      @endif
                    </span>
                  </div>
                </td>
                <td>{{ number_format($item->unit_total) }} تومان</td>
                <td>{{ $item->quantity }}</td>
                <td>{{ number_format($item->line_total) }} تومان</td>
              </tr>
            @empty
              <tr>
                <td colspan="4" class="text-center text-muted">هیچ آیتمی برای این سفارش ثبت نشده</td>
              </tr>
            @endforelse
          </tbody>
        </table>
        <div class="d-flex justify-content-end align-items-center m-3 p-1">
          <div class="order-calculations">
            <div class="d-flex justify-content-between mb-2">
              <span class="w-px-100 text-heading">جمع جزء:</span>
              <h6 class="mb-0">{{ number_format($subtotal) }} تومان</h6>
            </div>
            <div class="d-flex justify-content-between mb-2">
              <span class="w-px-100 text-heading">تخفیف:</span>
              <h6 class="mb-0">{{ number_format($order->discount_amount) }} تومان</h6>
            </div>
            <div class="d-flex justify-content-between mb-2">
              <span class="w-px-100 text-heading">هزینه‌ی ارسال:</span>
              <h6 class="mb-0">{{ number_format($order->shipping_cost) }} تومان{{ $order->shipping_postpaid ? ' (پس‌کرایه)' : '' }}</h6>
            </div>
            <div class="d-flex justify-content-between">
              <h6 class="w-px-100 mb-0">{{ $order->shipping_postpaid ? 'مبلغ پرداخت‌شده:' : 'مبلغ نهایی:' }}</h6>
              <h6 class="mb-0">{{ number_format($order->total_price) }} تومان</h6>
            </div>
            @if ($order->shipping_postpaid)
              <p class="text-warning small mt-2 mb-0">پس‌کرایه: {{ number_format($order->shipping_cost) }} تومان باید هنگام تحویل از مشتری گرفته شود.</p>
            @endif
          </div>
        </div>
      </div>
    </div>
 
    <div class="card mb-4">
      <div class="card-header">
        <h5 class="card-title m-0">اطلاعات پرداخت</h5>
      </div>
      <div class="card-body">
        <p class="mb-1">روش پرداخت: {{ $order->payment_method_label ?: ($order->payment_gateway ?? '—') }}</p>
        <p class="mb-1">کد پیگیری تراکنش: <span dir="ltr">{{ $order->transaction_id ?? '—' }}</span></p>
        @if ($order->payment_card_pan)
          <p class="mb-1">شماره کارت پرداخت‌کننده: <span dir="ltr">{{ $order->payment_card_pan }}</span></p>
        @endif
        <p class="mb-1">کد رهگیری مرسوله: <span dir="ltr">{{ $order->tracking_code ?? '—' }}</span></p>
        <p class="mb-0">زمان پرداخت: {{ $order->paid_at ? \App\Support\Jalali::format($order->paid_at) : '—' }}</p>
      </div>
    </div>

    <div class="card mb-4">
      <div class="card-header">
        <h5 class="card-title m-0">گزارش رویدادهای سفارش</h5>
      </div>
      <div class="card-body">
        @forelse ($order->events->sortByDesc('id') as $event)
          <div class="d-flex justify-content-between border-bottom py-2">
            <div>
              <div class="fw-medium">{{ $eventLabels[$event->type] ?? $event->type }}</div>
              @if ($event->message)<small class="text-muted">{{ $event->message }}</small>@endif
            </div>
            <small class="text-muted text-nowrap ms-3">{{ $event->created_at ? \App\Support\Jalali::format($event->created_at) : '' }}</small>
          </div>
        @empty
          <p class="text-muted mb-0">رویدادی ثبت نشده است (سفارش‌های قدیمی گزارش ندارند).</p>
        @endforelse
      </div>
    </div>
  </div>
 
  <div class="col-12 col-lg-4">

    <div class="card mb-4">
      <div class="card-header">
        <h6 class="card-title m-0">وضعیت سفارش</h6>
      </div>
      <div class="card-body">
        @if ($isPaid)
          <form method="POST" action="{{ route('admin.ecommerce.order.status', $order) }}">
            @csrf
            @method('PATCH')
            <div class="mb-3">
              <label class="form-label" for="order-status">وضعیت جدید</label>
              <select id="order-status" name="status" class="form-select">
                <option value="processing" @selected(old('status', $order->status) === 'processing')>در حال آماده‌سازی</option>
                <option value="shipped" @selected(old('status', $order->status) === 'shipped')>ارسال‌شده</option>
                <option value="delivered" @selected(old('status', $order->status) === 'delivered')>تحویل‌داده‌شده</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label" for="order-tracking">کد رهگیری پست</label>
              <input id="order-tracking" type="text" name="tracking_code" class="form-control" dir="ltr"
                     value="{{ old('tracking_code', $order->tracking_code) }}" placeholder="برای وضعیت «ارسال‌شده» لازم است">
            </div>
            <button type="submit" class="btn btn-primary w-100">ذخیره‌ی وضعیت</button>
          </form>
        @else
          <p class="text-muted mb-0">
            وضعیت فقط برای سفارش‌های پرداخت‌شده قابل تغییر است. این سفارش «{{ $paymentInfo['title'] }}» است.
          </p>
        @endif
      </div>
    </div>

    @if ($isPaid && ! in_array($order->status, ['cancelled', 'delivered'], true))
      <div class="card mb-4 border border-danger">
        <div class="card-header">
          <h6 class="card-title m-0 text-danger">لغو سفارش (مرجوعی / انصراف)</h6>
        </div>
        <div class="card-body">
          <form method="POST" action="{{ route('admin.ecommerce.order.cancel', $order) }}"
                onsubmit="return confirm('سفارش لغو شود؟ این کار برگشت‌پذیر نیست.');">
            @csrf
            @method('PATCH')
            <div class="mb-3">
              <label class="form-label" for="cancel-reason">دلیل (اختیاری)</label>
              <input id="cancel-reason" type="text" name="reason" class="form-control" maxlength="200">
            </div>
            <button type="submit" class="btn btn-outline-danger w-100">لغو سفارش</button>
          </form>
          <p class="text-muted small mt-3 mb-0">
            @if (\App\Services\Payments\PaymentManager::isBnpl($order->payment_gateway))
              پرداخت اقساطی در {{ $order->payment_method_label }} برگشت داده می‌شود (اقساط مشتری لغو می‌شود). اگر آن‌جا خطا بدهد سفارش تغییری نمی‌کند.
            @else
              بازگشت وجه به مشتری را باید خودتان از پنل زرین‌پال انجام دهید. اگر سفارش هنوز ارسال نشده باشد، موجودی به انبار برمی‌گردد.
            @endif
          </p>
        </div>
      </div>
    @endif

    <div class="mb-4">
      <p class="text-muted small mb-2">آنچه مشتری در پنل خودش می‌بیند:</p>
      @include('partials.order-status', ['order' => $order, 'mode' => 'full'])
    </div>

    <div class="card mb-4">
      <div class="card-body">
        <h6 class="card-title mb-4">اطلاعات مشتری</h6>
        @if($order->customer)
          <div class="d-flex justify-content-start align-items-center mb-4">
            <div class="avatar avatar-sm bg-label-secondary rounded-circle me-3 d-flex align-items-center justify-content-center">
              <span class="avatar-initial">{{ mb_substr($order->customer->name ?: 'م', 0, 1) }}</span>
            </div>
            <div class="d-flex flex-column">
              <h6 class="mb-1">{{ $order->customer->name ?: 'بدون نام' }}</h6>
              <small>شناسه مشتری: #{{ $order->customer->id }}</small>
            </div>
          </div>
          <div class="d-flex justify-content-start align-items-center mb-4">
            <span class="avatar rounded-circle bg-label-success me-2 d-flex align-items-center justify-content-center"><i class='mdi mdi-cart-plus mdi-24px'></i></span>
            <h6 class="text-nowrap mb-0">{{ $customerOrdersCount }} سفارش</h6>
          </div>
          <h6 class="mb-2">اطلاعات تماس</h6>
          <p class="mb-1">موبایل: <span dir="ltr">{{ $order->customer->phone }}</span></p>
          @if($order->customer->email)
            <p class="mb-0">ایمیل: {{ $order->customer->email }}</p>
          @endif
        @else
          <p class="text-muted mb-0">اطلاعات مشتری در دسترس نیست.</p>
        @endif
      </div>
    </div>
 
    <div class="card mb-4">
      <div class="card-header">
        <h6 class="card-title m-0">آدرس ارسال</h6>
      </div>
      <div class="card-body">
        <p class="mb-1 fw-medium">{{ $order->shipping_name }}</p>
        <p class="mb-1">{{ $order->shipping_province }}، {{ $order->shipping_city }}</p>
        <p class="mb-1">{{ $order->shipping_address }}</p>
        <p class="mb-1">کد پستی: <span dir="ltr">{{ $order->shipping_postal_code }}</span></p>
        <p class="mb-1">تلفن: <span dir="ltr">{{ $order->shipping_phone }}</span></p>
        @if ($order->shipping_method_label)
          <p class="mb-0">روش ارسال: {{ $order->shipping_method_label }}</p>
        @endif
      </div>
    </div>
  </div>
</div>
@endsection