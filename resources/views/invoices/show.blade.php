<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $seller['title'] ?: 'فاکتور' }} {{ $order->display_number }} | {{ $seller['seller_name'] }}</title>
    <style>
        @font-face { font-family: 'VazirFD'; font-weight: 400; src: url('{{ asset('assets/assets/fonts/Vazirmatn-FD-Regular.woff2') }}') format('woff2'); }
        @font-face { font-family: 'VazirFD'; font-weight: 700; src: url('{{ asset('assets/assets/fonts/Vazirmatn-FD-Bold.woff2') }}') format('woff2'); }
        @font-face { font-family: 'VazirFD'; font-weight: 800; src: url('{{ asset('assets/assets/fonts/Vazirmatn-FD-ExtraBold.woff2') }}') format('woff2'); }

        * { box-sizing: border-box; }
        body { margin: 0; background: #eceaf3; font-family: 'VazirFD', Tahoma, sans-serif; color: #282743; font-size: 13.5px; line-height: 1.9; }
        .toolbar { max-width: 860px; margin: 18px auto 0; padding: 0 12px; display: flex; gap: 10px; justify-content: space-between; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 9px 20px; border-radius: 999px; border: 1.5px solid #241C58; background: #241C58; color: #fff; text-decoration: none; cursor: pointer; font: inherit; font-weight: 700; }
        .btn.outline { background: #fff; color: #241C58; }

        .sheet { max-width: 860px; margin: 14px auto 40px; background: #fff; border-radius: 14px; padding: 34px 38px; border: 1px solid #ddd9ea; }
        .head { display: flex; justify-content: space-between; align-items: center; gap: 20px; padding-bottom: 18px; border-bottom: 2px solid #241C58; }
        .brand { display: flex; align-items: center; gap: 14px; }
        .brand img { width: 64px; height: 64px; object-fit: contain; border-radius: 12px; border: 1px solid #e6e3eb; padding: 4px; }
        .brand h1 { margin: 0; font-size: 20px; font-weight: 800; color: #241C58; }
        .brand p { margin: 0; font-size: 12px; color: #6d6a85; }
        .meta { text-align: left; font-size: 13px; }
        .meta strong { font-size: 18px; color: #241C58; display: block; }
        .meta div { white-space: nowrap; }
        .meta b { font-weight: 700; }

        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin: 20px 0; }
        .box { border: 1px solid #e6e3eb; border-radius: 12px; padding: 14px 16px; }
        .box h2 { margin: 0 0 8px; font-size: 14px; font-weight: 800; color: #241C58; }
        .box p { margin: 0; }
        .box p span { color: #6d6a85; }

        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th { background: #241C58; color: #fff; font-weight: 700; padding: 9px 10px; text-align: right; font-size: 12.5px; }
        th:first-child { border-radius: 0 10px 0 0; } th:last-child { border-radius: 10px 0 0 0; }
        td { padding: 10px; border-bottom: 1px solid #eeecf4; vertical-align: top; }
        td.num, th.num { text-align: left; white-space: nowrap; }
        td small { color: #6d6a85; display: block; }
        /* مبلغ + «تومان»: همیشه کنار هم؛ عدد چپ‌به‌راست تا ویرگول و علامت منفی به‌هم نریزد */
        .amt { white-space: nowrap; }
        .amt .n { display: inline-block; direction: ltr; unicode-bidi: isolate; }
        .amt .c { font-size: .85em; font-weight: 400; margin-inline-start: 3px; }

        .totals { margin: 16px 0 0 auto; width: 340px; max-width: 100%; }
        .totals div { display: flex; justify-content: space-between; padding: 6px 0; }
        .totals .discount b { color: #1d7a4b; }
        .old-unit { display: block; color: #9a98a8; text-decoration: line-through; font-size: .85em; }
        .saved { margin: 12px 0 0 auto; width: 340px; max-width: 100%; padding: 9px 12px; border: 1px dashed #1d7a4b; border-radius: 8px; background: #eaf6ef; color: #1d7a4b; font-weight: 700; }
        .saved .row { display: flex; justify-content: space-between; gap: 10px; }
        .saved small { display: block; margin-top: 3px; font-weight: 400; color: #3f6a54; }
        .totals .grand { border-top: 2px solid #241C58; margin-top: 6px; padding-top: 10px; font-size: 16px; font-weight: 800; color: #241C58; }
        .words { margin-top: 10px; padding: 10px 14px; background: #f6f4fb; border-radius: 10px; }
        .words b { color: #241C58; }

        .pay { margin-top: 18px; }
        .notes { margin-top: 20px; padding-top: 14px; border-top: 1px dashed #cfcae0; font-size: 12px; color: #5c5973; }
        .notes p { margin: 0 0 4px; }
        .stamp { display: inline-block; border: 2px solid #1d7a4b; color: #1d7a4b; border-radius: 10px; padding: 2px 14px; font-weight: 800; transform: rotate(-4deg); }

        @media (max-width: 640px) {
            .sheet { padding: 20px 16px; }
            .head, .parties { grid-template-columns: 1fr; flex-direction: column; align-items: flex-start; }
            .parties { display: grid; }
            .meta { text-align: right; }
        }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { margin: 0; border: 0; border-radius: 0; max-width: none; padding: 0; }
            th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            @page { size: A4; margin: 14mm; }
        }
    </style>
</head>
<body>

<div class="toolbar">
    @if ($backUrl)
        <a href="{{ $backUrl }}" class="btn outline">بازگشت</a>
    @else
        <span></span>
    @endif
    <button type="button" class="btn" onclick="window.print()">چاپ / ذخیره PDF</button>
</div>

<main class="sheet">

    <header class="head">
        <div class="brand">
            @if ($seller['show_logo'])
                <img src="{{ asset($seller['logo']) }}" alt="" onerror="this.style.display='none'">
            @endif
            <div>
                <h1>{{ $seller['seller_name'] }}</h1>
                @if ($seller['title'])<p>{{ $seller['title'] }}</p>@endif
            </div>
        </div>
        <div class="meta">
            <strong>{{ $seller['title'] ?: 'فاکتور' }} شماره {{ $order->display_number }}</strong>
            <div><b>تاریخ صدور:</b> {{ $dateFa }}</div>
            <div><b>شماره سفارش:</b> <span dir="ltr">{{ $order->display_number }}</span></div>
        </div>
    </header>

    <section class="parties">
        <div class="box">
            <h2>مشخصات فروشنده</h2>
            <p><span>نام:</span> {{ $seller['seller_name'] }}</p>
            @if ($seller['address'])<p><span>نشانی:</span> {{ $seller['address'] }}</p>@endif
            @if ($seller['postal_code'])<p><span>کد پستی:</span> <span dir="ltr">{{ $seller['postal_code'] }}</span></p>@endif
            @if ($seller['phone'])<p><span>تلفن:</span> <span dir="ltr">{{ $seller['phone'] }}</span></p>@endif
            @if ($seller['economic_code'])<p><span>کد اقتصادی:</span> <span dir="ltr">{{ $seller['economic_code'] }}</span></p>@endif
            @if ($seller['national_id'])<p><span>شناسه‌ی ملی:</span> <span dir="ltr">{{ $seller['national_id'] }}</span></p>@endif
            @if ($seller['registration_no'])<p><span>شماره ثبت:</span> <span dir="ltr">{{ $seller['registration_no'] }}</span></p>@endif
        </div>
        <div class="box">
            <h2>مشخصات خریدار و تحویل‌گیرنده</h2>
            <p><span>نام:</span> {{ $order->shipping_name }}</p>
            <p><span>موبایل:</span> <span dir="ltr">{{ $order->shipping_phone }}</span></p>
            <p><span>نشانی:</span> {{ $order->shipping_province }}، {{ $order->shipping_city }}، {{ $order->shipping_address }}</p>
            <p><span>کد پستی:</span> <span dir="ltr">{{ $order->shipping_postal_code }}</span></p>
        </div>
    </section>

    <table>
        <thead>
            <tr>
                <th style="width:36px">ردیف</th>
                <th>شرح کالا</th>
                <th class="num">تعداد</th>
                <th class="num">قیمت واحد</th>
                <th class="num">مبلغ کل</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        {{ $item->product_name ?: ($item->product ? $item->product->name : 'محصول') }}
                        @if ($item->product_sku)<small>کد کالا: <span dir="ltr">{{ $item->product_sku }}</span></small>@endif
                    </td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">
                        @if ($item->original_price && $item->original_price > $item->price)
                            <span class="old-unit amt"><span class="n">{{ number_format($item->original_price) }}</span> <span class="c">تومان</span></span>
                        @endif
                        <span class="amt"><span class="n">{{ number_format($item->price) }}</span> <span class="c">تومان</span></span>
                    </td>
                    <td class="num"><span class="amt"><span class="n">{{ number_format($item->price * $item->quantity) }}</span> <span class="c">تومان</span></span></td>
                </tr>
                @if ($item->has_gift_box)
                    {{-- باکس هدیه همراه همین محصول؛ ردیف جدا تا مبلغ‌ها روی فاکتور شفاف باشد --}}
                    <tr>
                        <td></td>
                        <td>باکس هدیه: {{ $item->gift_box_name }} <small>همراه «{{ $item->product_name ?: ($item->product ? $item->product->name : 'محصول') }}»</small></td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num"><span class="amt"><span class="n">{{ number_format($item->gift_box_price) }}</span> <span class="c">تومان</span></span></td>
                        <td class="num"><span class="amt"><span class="n">{{ number_format($item->gift_box_price * $item->quantity) }}</span> <span class="c">تومان</span></span></td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div><span>جمع اقلام</span><b class="amt"><span class="n">{{ number_format($subtotal) }}</span> <span class="c">تومان</span></b></div>
        @if ($order->discount_amount > 0)
            <div class="discount"><span>تخفیف</span><b class="amt"><span class="n">−{{ number_format($order->discount_amount) }}</span> <span class="c">تومان</span></b></div>
        @endif
        <div><span>هزینه‌ی ارسال{{ $order->shipping_method_label ? ' (' . $order->shipping_method_label . ')' : '' }}</span><b class="amt">@if ($order->shipping_cost > 0)<span class="n">{{ number_format($order->shipping_cost) }}</span> <span class="c">تومان</span>@if ($order->shipping_postpaid) <span class="c">(پس‌کرایه)</span>@endif @else رایگان @endif</b></div>
        <div class="grand"><span>{{ $order->shipping_postpaid ? 'مبلغ پرداخت‌شده (بدون پس‌کرایه)' : 'مبلغ قابل پرداخت' }}</span><span class="amt"><span class="n">{{ number_format($order->total_price) }}</span> <span class="c">تومان</span></span></div>
    </div>

    @if ($totalSavings > 0)
        <div class="saved">
            <div class="row"><span>سود شما از این خرید</span><span class="amt"><span class="n">{{ number_format($totalSavings) }}</span> <span class="c">تومان</span></span></div>
            @if ($saleSavings > 0 && $order->discount_amount > 0)
                <small>تخفیف آثار: {{ number_format($saleSavings) }} تومان + کد تخفیف: {{ number_format($order->discount_amount) }} تومان</small>
            @endif
        </div>
    @endif

    <div class="words"><b>مبلغ به حروف:</b> {{ $words }}</div>

    <section class="box pay">
        <h2>اطلاعات پرداخت</h2>
        <p><span>روش پرداخت:</span> {{ $order->payment_method_label ?: 'پرداخت اینترنتی' }} <span class="stamp">پرداخت شده</span></p>
        @if ($order->shipping_postpaid)
            <p><span>پس‌کرایه:</span> هزینه‌ی ارسال ({{ number_format($order->shipping_cost) }} تومان) هنگام تحویل سفارش پرداخت می‌شود و در مبلغ بالا نیست.</p>
        @endif
        <p><span>زمان ثبت سفارش:</span> {{ $orderedFa }}</p>
        @if ($paidFa)<p><span>زمان پرداخت:</span> {{ $paidFa }}</p>@endif
        @if ($order->transaction_id)<p><span>کد پیگیری پرداخت:</span> <span dir="ltr">{{ $order->transaction_id }}</span></p>@endif
        @if ($order->payment_card_pan)<p><span>شماره کارت پرداخت‌کننده:</span> <span dir="ltr">{{ $order->payment_card_pan }}</span></p>@endif
    </section>

    <section class="notes">
        @if ($seller['price_note'])<p>{{ $seller['price_note'] }}</p>@endif
        <p>شرایط انصراف از خرید و بازگشت کالا مطابق قانون تجارت الکترونیکی و صفحه‌ی «قوانین خرید» سایت است.</p>
        @if ($seller['footer_note'])<p>{{ $seller['footer_note'] }}</p>@endif
    </section>

</main>
</body>
</html>
