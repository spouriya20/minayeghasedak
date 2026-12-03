/*
 * سبد خرید سمت مرورگر (مینای قاصدک)
 * ----------------------------------------------------------------
 * این فایل هیچ قیمتی را «تصمیم» نمی‌گیرد؛ فقط درخواست می‌فرستد و آنچه سرور برمی‌گرداند را نشان می‌دهد.
 * قیمت و موجودی همیشه سمت سرور حساب می‌شود.
 */
(function () {
  'use strict';

  var cfg = window.MQ_CART;
  if (!cfg) return;

  var state = null;
  var listeners = [];
  var toastTimer = null;

  function fmt(n) { return Number(n || 0).toLocaleString('en-US'); }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function urlFor(template, id) { return template.replace(':id', encodeURIComponent(id)); }

  /* تخفیف: فقط برای نمایش. قیمت نهایی و قیمت قبل از تخفیف را سرور می‌فرستد (old_price فقط وقتی تخفیف فعال است پر می‌شود) */
  function hasSale(l) { return !!(l && l.old_price && l.old_price > l.price); }

  function percentOff(l) {
    if (!hasSale(l)) return 0;
    return Math.max(1, Math.min(99, Math.round((1 - l.price / l.old_price) * 100)));
  }

  /* ---------------- درخواست به سرور ---------------- */
  function api(method, endpoint, body) {
    var options = {
      method: method,
      credentials: 'same-origin',
      headers: { 'X-CSRF-TOKEN': cfg.csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    };
    if (body !== undefined) {
      options.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(body);
    }

    return fetch(endpoint, options).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (data) {
        if (res.status === 419) data.message = 'نشست شما منقضی شده است. صفحه را دوباره بارگذاری کنید.';
        if (res.status === 429) data.message = 'تعداد درخواست‌ها زیاد است. کمی صبر کنید.';
        return { status: res.status, ok: res.ok, data: data };
      });
    }).catch(function () {
      return { status: 0, ok: false, data: { message: 'ارتباط با سرور برقرار نشد. اینترنت خود را بررسی کنید.' } };
    });
  }

  /* ---------------- پیام شناور ---------------- */
  function toast(message, type, action) {
    var el = document.getElementById('mq-toast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'mq-toast';
      el.setAttribute('role', 'status');
      el.setAttribute('aria-live', 'polite');
      document.body.appendChild(el);
    }
    el.className = 'mq-toast is-' + (type || 'ok') + ' is-visible';
    el.innerHTML = '<span>' + esc(message) + '</span>' +
      (action ? '<button type="button" class="mq-toast-action">' + esc(action.label) + '</button>' : '');

    if (action) {
      el.querySelector('.mq-toast-action').addEventListener('click', function () {
        el.classList.remove('is-visible');
        action.onClick();
      });
    }

    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.classList.remove('is-visible'); }, 3600);
  }

  /* ---------------- حالت و نشانگرها ---------------- */
  function apply(data) {
    if (!data || !data.lines) return;
    state = data;
    setBadges();
    renderDrawer();
    listeners.forEach(function (fn) { fn(state); });
  }

  function setBadges() {
    var count = state ? state.count : 0;
    document.querySelectorAll('[data-cart-count]').forEach(function (el) {
      el.textContent = count;
      el.style.display = count > 0 ? '' : 'none';
    });
  }

  /* ---------------- کشوی سبد (هدر) ---------------- */
  var canvas = document.getElementById('cart-canvas');
  var overlay = document.getElementById('cart-overlay');

  function open() {
    if (!canvas) return;
    canvas.classList.add('active');
    if (overlay) overlay.classList.add('active');
    document.body.classList.add('mq-no-scroll');
    refresh();
  }

  function close() {
    if (!canvas) return;
    canvas.classList.remove('active');
    if (overlay) overlay.classList.remove('active');
    document.body.classList.remove('mq-no-scroll');
  }

  function renderDrawer() {
    var itemsEl = document.getElementById('mq-cart-items');
    if (!itemsEl || !state) return;

    var titleEl = document.getElementById('mq-cart-title');
    var footerEl = document.getElementById('mq-cart-footer');
    var totalEl = document.getElementById('mq-cart-total');

    if (titleEl) titleEl.textContent = state.count > 0 ? 'سبد خرید (' + state.count + ' عدد)' : 'سبد خرید';

    if (!state.lines.length) {
      itemsEl.innerHTML =
        '<div class="mq-cart-empty"><i class="ri-shopping-bag-3-line"></i>' +
        '<p>سبد خرید شما خالی است.</p>' +
        '<a href="' + esc(cfg.urls.shop) + '" class="mq-btn mq-btn-outline">مشاهده فروشگاه</a></div>';
      if (footerEl) footerEl.style.display = 'none';
      return;
    }

    if (footerEl) footerEl.style.display = '';
    if (totalEl) totalEl.textContent = fmt(state.subtotal) + ' تومان';

    var html = '';
    if (state.notices && state.notices.length) {
      html += '<div class="mq-notice">' + state.notices.map(esc).join('<br>') + '</div>';
    }

    state.lines.forEach(function (l, i) {
      var img = l.image
        ? '<img src="' + esc(l.image) + '" alt="' + esc(l.name) + '">'
        : '<div class="mq-thumb-empty"><i class="ri-image-line"></i></div>';

      var sale = hasSale(l);

      html +=
        (i ? '<hr>' : '') +
        '<div class="product-item" data-id="' + l.id + '" data-qty="' + l.qty + '" data-max="' + l.max + '">' +
          '<a href="' + esc(l.url) + '" class="a-unset">' + img + '</a>' +
          '<div class="product-detail">' +
            '<p class="title">' + esc(l.name) + '</p>' +
            (l.box_id ? '<p class="mq-cart-box mq-cart-box-sm"><i class="ri-gift-2-line"></i><span>باکس هدیه: ' + esc(l.box_name) + '</span></p>' : '') +
            (sale ? '<span class="mq-sale-chip">' + percentOff(l) + '٪ تخفیف</span>' : '') +
            '<div class="bottom">' +
              '<div class="count">' +
                '<i class="ri-add-line" data-act="plus" role="button" aria-label="افزایش"></i>' +
                '<span>' + l.qty + '</span>' +
                '<i class="ri-subtract-line" data-act="minus" role="button" aria-label="کاهش"></i>' +
              '</div>' +
              '<div class="price">' +
                (sale ? '<span class="mq-p-old">' + fmt(l.old_price * l.qty) + ' تومان</span>' : '') +
                '<span class="mq-p-now">' + fmt(l.line_total) + ' تومان</span>' +
              '</div>' +
            '</div>' +
            '<button type="button" class="mq-cart-remove" data-act="remove"><i class="ri-delete-bin-line"></i> حذف</button>' +
          '</div>' +
        '</div>';
    });

    itemsEl.innerHTML = html;
  }

  /* ---------------- عملیات ---------------- */
  function refresh() {
    return api('GET', cfg.urls.summary).then(function (res) { apply(res.data); return res; });
  }

  function add(productId, qty, boxId) {
    var body = { product_id: parseInt(productId, 10), quantity: qty || 1 };
    if (boxId) body.gift_box_id = parseInt(boxId, 10); // فقط شناسه؛ اعتبار و قیمت باکس را سرور تعیین می‌کند
    return api('POST', cfg.urls.add, body).then(function (res) {
      if (res.data && res.data.lines) apply(res.data);
      if (res.ok && res.data.ok) {
        toast(res.data.message || 'به سبد خرید اضافه شد.', 'ok', { label: 'مشاهده سبد', onClick: open });
      } else {
        toast((res.data && res.data.message) || 'افزودن به سبد انجام نشد.', 'error');
      }
      return res;
    });
  }

  function setQty(lineId, qty) {
    return api('PATCH', urlFor(cfg.urls.update, lineId), { quantity: qty }).then(function (res) {
      if (res.data && res.data.lines) apply(res.data);
      if (!(res.ok && res.data.ok) && res.data && res.data.message) toast(res.data.message, 'error');
      return res;
    });
  }

  function remove(lineId) {
    return api('DELETE', urlFor(cfg.urls.remove, lineId)).then(function (res) {
      if (res.data && res.data.lines) apply(res.data);
      return res;
    });
  }

  /* ---------------- رویدادهای کشو ---------------- */
  if (canvas) {
    canvas.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-act]');
      var row = btn && btn.closest('[data-id]');
      if (!row) return;

      var id = row.getAttribute('data-id');
      var qty = parseInt(row.getAttribute('data-qty'), 10) || 1;
      var max = parseInt(row.getAttribute('data-max'), 10) || 1;
      var act = btn.getAttribute('data-act');

      row.classList.add('is-busy');
      var done = function () { row.classList.remove('is-busy'); };

      if (act === 'plus') {
        if (qty >= max) { toast('حداکثر تعداد قابل سفارش از این اثر ' + max + ' عدد است.', 'error'); return done(); }
        setQty(id, qty + 1).then(done);
      } else if (act === 'minus') {
        (qty <= 1 ? remove(id) : setQty(id, qty - 1)).then(done);
      } else if (act === 'remove') {
        remove(id).then(done);
      }
    });
  }

  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });

  /* ---------------- دکمه‌های «افزودن به سبد» سایت ----------------
   * این شنونده در فاز capture اجرا می‌شود تا قبل از کدهای نمایشیِ قدیمی صفحه‌ها (فروشگاه و جزئیات محصول) برسد
   * و آن‌ها را متوقف می‌کند؛ پس نیازی به دست‌زدن به آن فایل‌ها نیست. */
  document.addEventListener('click', function (e) {
    var target = e.target;
    if (!target || !target.closest) return;

    var cardBtn = target.closest('.spc-cart-btn');
    if (cardBtn) {
      e.preventDefault();
      e.stopImmediatePropagation();
      if (cardBtn.disabled || cardBtn.classList.contains('is-loading')) return;

      var card = cardBtn.closest('[data-product-id]');
      var id = card && card.getAttribute('data-product-id');
      if (!id) return;

      cardBtn.classList.add('is-loading');
      add(id, 1).then(function (res) {
        cardBtn.classList.remove('is-loading');
        if (res.ok && res.data.ok) {
          cardBtn.classList.add('mq-added');
          setTimeout(function () { cardBtn.classList.remove('mq-added'); }, 1600);
        }
      });
      return;
    }

    /* شمارنده‌ی صفحه‌ی محصول (+ و −): با سبد کاملاً هماهنگ است (پایین‌تر: بخش «هماهنگی شمارنده‌ی صفحه‌ی محصول») */
    if (pd && (target.closest('#pd-qty-plus') || target.closest('#pd-qty-minus'))) {
      e.preventDefault();
      e.stopImmediatePropagation();
      if (pd.busy) return;

      var line = pdLine();
      var q = line ? line.qty : pd.wanted;
      var limit = pdLimit(line);

      if (target.closest('#pd-qty-plus')) {
        if (q >= limit) { toast('حداکثر تعداد قابل سفارش از این اثر ' + limit + ' عدد است.', 'error'); return; }
        if (line) pdRun(setQty(line.id, q + 1));
        else { pd.wanted = q + 1; pdRender(); }
      } else if (line) {
        if (q <= 1) pd.wanted = 1;
        pdRun(q <= 1 ? remove(line.id) : setQty(line.id, q - 1));
      } else if (pd.wanted > 1) {
        pd.wanted--;
        pdRender();
      }
      return;
    }

    var pdBtn = target.closest('#pd-cart-btn');
    if (pdBtn) {
      e.preventDefault();
      e.stopImmediatePropagation();
      if (pdBtn.disabled || pdBtn.classList.contains('is-loading')) return;

      // اگر اثر همین الان در سبد است، دکمه «مشاهده سبد» است
      if (pd && pdLine()) { open(); return; }

      var fav = document.querySelector('.pd-fav[data-product-id]');
      var pid = fav && fav.getAttribute('data-product-id');
      if (!pid) return;

      var qtyEl = document.getElementById('pd-qty-value');
      var wanted = pd ? pd.wanted : (qtyEl ? parseInt(qtyEl.textContent, 10) || 1 : 1);

      pdBtn.classList.add('is-loading');
      add(pid, wanted, pd ? pd.boxId : null).then(function () {
        pdBtn.classList.remove('is-loading');
        pdRender(); // اگر افزودن موفق بود، حالا اثر در سبد است و دکمه و شمارنده خودکار به‌روز می‌شوند
      });
    }
  }, true);

  /* ---------------- هماهنگی شمارنده‌ی صفحه‌ی محصول با سبد ----------------
   * اگر اثر در سبد نیست: شمارنده فقط «تعدادِ مورد نظر برای افزودن» است.
   * اگر اثر در سبد هست: شمارنده همان تعدادِ داخل سبد است و + و − مستقیم سبد را عوض می‌کنند
   * (− روی تعداد ۱ اثر را از سبد برمی‌دارد). هر تغییری از کشو یا صفحه‌ی سبد هم اینجا دیده می‌شود. */
  var pd = null;

  /* ردیف سبدِ مربوط به «همین محصول + همین باکسِ انتخاب‌شده» (بدون باکس = boxId خالی) */
  function pdLine() {
    if (!pd || !state) return null;
    var box = Number(pd.boxId) || 0;
    for (var i = 0; i < state.lines.length; i++) {
      var l = state.lines[i];
      if (Number(l.product_id) === pd.pid && (Number(l.box_id) || 0) === box) return l;
    }
    return null;
  }

  /* تعداد همین محصول در ردیف‌های دیگرِ سبد (با باکس‌های دیگر)؛ سقف موجودی برای کل محصول است */
  function pdOthers(line) {
    var sum = 0;
    if (!pd || !state) return 0;
    for (var i = 0; i < state.lines.length; i++) {
      var l = state.lines[i];
      if (Number(l.product_id) === pd.pid && l !== line) sum += l.qty;
    }
    return sum;
  }

  function pdLimit(line) {
    var byOthers = Math.max(0, pd.max - pdOthers(line));
    return line && line.max ? Math.min(byOthers, line.max) : byOthers;
  }

  function pdRender() {
    if (!pd) return;
    var line = pdLine();
    var limit = pdLimit(line);
    var full = !line && limit < 1; // همه‌ی موجودی این اثر (با باکس دیگر) در سبد است

    if (!line && pd.wanted > limit) pd.wanted = Math.max(1, limit);
    var q = line ? line.qty : pd.wanted;

    pd.valueEl.textContent = q;
    pd.btn.classList.toggle('is-added', !!line);
    pd.btn.disabled = full;
    if (pd.label) {
      pd.label.textContent = line ? 'در سبد شما است — مشاهده سبد'
        : (full ? 'همه‌ی موجودی این اثر در سبد شماست' : 'افزودن به سبد خرید');
    }
    if (pd.plus) pd.plus.disabled = full || q >= limit;
    pd.box.classList.toggle('is-busy', pd.busy);
  }

  function pdRun(promise) {
    pd.busy = true;
    pdRender();
    return promise.then(function () { pd.busy = false; pdRender(); },
                        function () { pd.busy = false; pdRender(); });
  }

  function pdInit() {
    var box = document.querySelector('.pd-qty');
    var valueEl = document.getElementById('pd-qty-value');
    var btn = document.getElementById('pd-cart-btn');
    var fav = document.querySelector('.pd-fav[data-product-id]');
    if (!box || !valueEl || !btn || !fav || btn.disabled) return; // اثر ناموجود: شمارنده کاری نمی‌کند

    var pid = parseInt(fav.getAttribute('data-product-id'), 10);
    if (!pid) return;

    pd = {
      pid: pid, box: box, valueEl: valueEl, btn: btn,
      plus: document.getElementById('pd-qty-plus'),
      label: btn.querySelector('.pd-cart-label'),
      max: parseInt(box.getAttribute('data-max') || '99', 10),
      wanted: 1, busy: false,
      boxId: window.mqGiftSelected ? Number(window.mqGiftSelected) : null // اگر مرورگر انتخاب قبلی را برگردانده باشد
    };

    // انتخابگر باکس هدیه (gift-box.js) هر بار انتخاب عوض شد این رویداد را می‌فرستد
    window.addEventListener('mq:gift-change', function (e) {
      pd.boxId = e.detail && e.detail.boxId ? Number(e.detail.boxId) : null;
      pdRender();
    });

    listeners.push(pdRender);
    refresh();
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', pdInit);
  else pdInit();

  /* ---------------- رابط برای صفحه‌ی سبد و تسویه ---------------- */
  window.mqCart = {
    open: open,
    close: close,
    refresh: refresh,
    add: add,
    setQty: setQty,
    remove: remove,
    toast: toast,
    fmt: fmt,
    esc: esc,
    hasSale: hasSale,
    percentOff: percentOff,
    getState: function () { return state; },
    hydrate: function (data) { apply(data); },
    onChange: function (fn) { listeners.push(fn); }
  };
})();
