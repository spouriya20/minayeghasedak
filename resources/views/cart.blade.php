@extends('layouts.app')

@section('title', 'مینای قاصدک | سبد خرید')

@section('content')
<main class="mq-cart-page">
  <div class="mq-wrap">

    <nav class="mq-crumbs" aria-label="مسیر صفحه">
      <a href="{{ route('home') }}">خانه</a>
      <i class="ri-arrow-left-s-line"></i>
      <span>سبد خرید</span>
    </nav>

    <h1 class="mq-page-title">سبد خرید</h1>
    <p class="mq-page-sub">آثار انتخاب‌شده‌ی شما؛ قیمت و موجودی هر اثر در لحظه بررسی می‌شود.</p>

    @if (session('cart_notice'))
      <div class="mq-alert is-info">{{ session('cart_notice') }}</div>
    @endif

    <div id="mq-cart-page-root">
      <noscript><div class="mq-alert is-error">برای استفاده از سبد خرید، جاوااسکریپت مرورگر باید فعال باشد.</div></noscript>
    </div>

  </div>
</main>

{{-- وضعیت اولیه‌ی سبد از سرور (JSON امن‌شده) --}}
<script type="application/json" id="mq-cart-initial">{!! json_encode($initial, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var cart = window.mqCart;
  var root = document.getElementById('mq-cart-page-root');
  if (!cart || !root) return;

  var urls = window.MQ_CART.urls;
  var esc = cart.esc, fmt = cart.fmt;

  // هر وقت موجودی یک اثر به این عدد یا کمتر برسد، زیر آن اثر هشدار «تنها N عدد موجود است» نشان داده می‌شود
  var LOW_STOCK = 3;

  function render(s) {
    if (!s.lines.length) {
      root.innerHTML =
        '<div class="mq-card mq-empty-state"><i class="ri-shopping-bag-3-line"></i>' +
        '<h2>سبد خرید شما خالی است</h2><p>هنوز اثری به سبد خرید اضافه نکرده‌اید.</p>' +
        '<a href="' + esc(urls.shop) + '" class="mq-btn mq-btn-primary">مشاهده فروشگاه</a></div>';
      return;
    }

    var notices = (s.notices || []).length
      ? '<div class="mq-notice">' + s.notices.map(esc).join('<br>') + '</div>' : '';

    var rows = s.lines.map(function (l) {
      var img = l.image
        ? '<img src="' + esc(l.image) + '" alt="' + esc(l.name) + '" loading="lazy">'
        : '<div class="mq-thumb-empty" style="width:100%;height:100%"><i class="ri-image-line"></i></div>';
      var sale = cart.hasSale(l);
      var low = l.stock <= LOW_STOCK
        ? '<div class="mq-stock-note"><i class="ri-error-warning-line"></i><span>' +
          (l.stock === 1 ? 'تنها ۱ عدد موجود است' : 'تنها ' + l.stock + ' عدد موجود است') + '</span></div>' : '';

      return '<article class="mq-cart-row" data-id="' + l.id + '" data-qty="' + l.qty + '" data-max="' + l.max + '">' +
        '<a class="mq-cart-img" href="' + esc(l.url) + '">' + img + '</a>' +
        '<div class="mq-cart-info">' +
          (l.category ? '<p class="mq-cart-cat">' + esc(l.category) + '</p>' : '') +
          '<a class="mq-cart-name" href="' + esc(l.url) + '">' + esc(l.name) + '</a>' +
          (l.box_id ? '<p class="mq-cart-box"><i class="ri-gift-2-line"></i><span>باکس هدیه: ' + esc(l.box_name) + '</span><b>' + fmt(l.box_price) + ' تومان</b></p>' : '') +
          '<div class="mq-cart-unit">' +
            '<span class="mq-unit-label">' + (l.box_id ? 'قیمت هر عدد با باکس' : 'قیمت هر عدد') + '</span>' +
            '<span class="mq-unit-prices">' +
              (sale ? '<del class="mq-old-price">' + fmt(l.old_price) + '</del>' : '') +
              '<span class="mq-now-price">' + fmt(l.price) + ' <small>تومان</small></span>' +
            '</span>' +
            (sale ? '<span class="mq-sale-chip">' + cart.percentOff(l) + '٪ تخفیف</span>' : '') +
          '</div>' + low +
        '</div>' +
        '<div class="mq-cart-side">' +
          '<div class="mq-qty">' +
            '<button type="button" data-act="plus" aria-label="افزایش تعداد"' + (l.qty >= l.max ? ' disabled' : '') + '>+</button>' +
            '<span>' + l.qty + '</span>' +
            '<button type="button" data-act="minus" aria-label="کاهش تعداد">−</button>' +
          '</div>' +
          '<div class="mq-cart-line-total">' +
            (sale ? '<del class="mq-old-total">' + fmt(l.old_price * l.qty) + ' تومان</del>' : '') +
            '<span class="mq-total-now">' + fmt(l.line_total) + ' <small>تومان</small></span>' +
          '</div>' +
          '<button type="button" class="mq-remove-btn" data-act="remove"><i class="ri-delete-bin-line"></i> حذف از سبد</button>' +
        '</div>' +
      '</article>';
    }).join('');

    // جمع سودی که مشتری از تخفیف آثار می‌برد (فقط نمایشی)
    var saved = s.lines.reduce(function (sum, l) { return sum + (cart.hasSale(l) ? (l.old_price - l.price) * l.qty : 0); }, 0);

    var minWarn = s.min_order && s.subtotal < s.min_order
      ? '<div class="mq-notice">حداقل مبلغ سفارش ' + fmt(s.min_order) + ' تومان است؛ ' + fmt(s.min_order - s.subtotal) + ' تومان دیگر به سبد اضافه کنید.</div>' : '';
    var freeNote = s.free_over
      ? (s.subtotal >= s.free_over
          ? 'ارسال این سفارش رایگان است.'
          : fmt(s.free_over - s.subtotal) + ' تومان دیگر تا ارسال رایگان.')
      : '';
    var bnpl = (s.bnpl && s.bnpl.length)
      ? '<div class="mq-notice" style="background:#eef7fa;border-color:#c4e0ea;color:#075a6e;margin-top:14px"><b>امکان پرداخت اقساطی</b><br>' +
        s.bnpl.map(function (b) { return esc(b.label) + (b.installment ? ' — هر قسط حدود ' + fmt(b.installment) + ' تومان' : ''); }).join('<br>') +
        '<br><small>روش پرداخت را در مرحله‌ی بعد انتخاب می‌کنید؛ مبلغ و شرایط دقیق اقساط را خود درگاه نشان می‌دهد و قیمت اقساطی با نقدی یکی است.</small></div>'
      : '';
    var checkoutBtn = minWarn
      ? '<span class="mq-btn mq-btn-primary mq-btn-block" style="margin-top:16px;opacity:.5;pointer-events:none" aria-disabled="true">ادامه و تسویه‌حساب</span>'
      : '<a href="' + esc(urls.checkout) + '" class="mq-btn mq-btn-primary mq-btn-block" style="margin-top:16px">ادامه و تسویه‌حساب</a>';

    root.innerHTML = notices +
      '<div class="mq-layout">' +
        '<section class="mq-card">' + rows + '</section>' +
        '<aside class="mq-aside"><div class="mq-card">' +
          '<h2 class="mq-card-title">خلاصه‌ی سفارش</h2>' +
          '<div class="mq-sum-row"><span>تعداد اقلام</span><strong>' + s.count + ' عدد</strong></div>' +
          '<div class="mq-sum-row"><span>جمع اقلام</span><strong>' + fmt(s.subtotal) + ' تومان</strong></div>' +
          (saved > 0 ? '<div class="mq-sum-row is-discount"><span>سود شما از تخفیف آثار</span><strong>' + fmt(saved) + ' تومان</strong></div>' : '') +
          '<div class="mq-sum-row is-total"><span>جمع اقلام</span><strong>' + fmt(s.subtotal) + ' تومان</strong></div>' +
          minWarn +
          '<p class="mq-sum-note">هزینه‌ی ارسال بر اساس روشی که در مرحله‌ی بعد انتخاب می‌کنید حساب می‌شود.' + (freeNote ? ' <b>' + freeNote + '</b>' : '') + ' کد تخفیف را هم در همان مرحله وارد کنید.</p>' +
          bnpl +
          checkoutBtn +
          '<a href="' + esc(urls.shop) + '" class="mq-btn mq-btn-outline mq-btn-block" style="margin-top:10px">ادامه‌ی خرید</a>' +
          '<ul class="mq-trust">' +
            '<li><i class="ri-shield-check-line"></i><span>پرداخت امن از طریق درگاه زرین‌پال</span></li>' +
            '<li><i class="ri-file-list-3-line"></i><span>شرایط انصراف و بازگشت کالا طبق قانون در <a href="' + esc(urls.rule) + '">صفحه‌ی قوانین</a> آمده است.</span></li>' +
          '</ul>' +
        '</div></aside>' +
      '</div>';
  }

  root.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-act]');
    var row = btn && btn.closest('[data-id]');
    if (!row) return;

    var id = row.getAttribute('data-id');
    var qty = parseInt(row.getAttribute('data-qty'), 10) || 1;
    var act = btn.getAttribute('data-act');

    row.classList.add('is-busy');
    var done = function () { row.classList.remove('is-busy'); };

    if (act === 'plus') cart.setQty(id, qty + 1).then(done);
    else if (act === 'minus') (qty <= 1 ? cart.remove(id) : cart.setQty(id, qty - 1)).then(done);
    else if (act === 'remove') cart.remove(id).then(done);
  });

  cart.onChange(render);
  cart.hydrate(JSON.parse(document.getElementById('mq-cart-initial').textContent));
});
</script>
@endsection