/*
 * انتخابگر باکس هدیه + پنجره‌ی تصاویر باکس (صفحه‌ی محصول)
 * ----------------------------------------------------------------
 * این فایل فقط «نمایش» را مدیریت می‌کند: انتخاب باکس، به‌روزرسانی قیمت‌ها روی صفحه و باز/بسته‌کردن عکس‌ها.
 * قیمت واقعی همیشه سمت سرور حساب می‌شود؛ cart.js فقط شناسه‌ی باکس را می‌فرستد.
 * با cart.js از راه رویداد window «mq:gift-change» و متغیر window.mqGiftSelected هماهنگ است.
 */
(function () {
  'use strict';

  var root = document.getElementById('pd-gift');
  var dataEl = document.getElementById('pd-gift-data');
  if (!root || !dataEl) return;

  var boxes = [];
  try { boxes = JSON.parse(dataEl.textContent) || []; } catch (e) { boxes = []; }

  var byId = {};
  boxes.forEach(function (b) { byId[b.id] = b; });

  function fmt(n) { return Number(n || 0).toLocaleString('en-US'); }

  /* ---------- قیمت‌ها ---------- */
  var priceEl = document.getElementById('pd-price-now');
  var oldEl = document.getElementById('pd-price-old');
  var labelEl = document.getElementById('pd-price-label');
  var stickyEl = document.getElementById('pd-sticky-num');
  var waBtn = document.getElementById('pd-wa-btn');
  var totalEl = document.getElementById('pd-gift-total');

  var base = priceEl ? parseInt(priceEl.getAttribute('data-base'), 10) || 0 : 0;
  var baseOld = oldEl ? parseInt(oldEl.getAttribute('data-base'), 10) || 0 : 0;
  var baseLabel = labelEl ? labelEl.textContent : '';
  var selected = null;

  function render() {
    var box = selected ? byId[selected] : null;
    var add = box ? box.price : 0;

    if (priceEl) priceEl.textContent = fmt(base + add);
    if (oldEl) oldEl.textContent = fmt(baseOld + add);
    if (stickyEl) stickyEl.textContent = fmt(base + add);
    if (labelEl) labelEl.textContent = box ? 'قیمت اثر با باکس هدیه' : baseLabel;

    if (waBtn) {
      waBtn.setAttribute('data-price', String(base + add));
      if (box) waBtn.setAttribute('data-box', box.name); else waBtn.removeAttribute('data-box');
    }

    if (totalEl) {
      if (box) {
        totalEl.hidden = false;
        totalEl.innerHTML = box.price > 0
          ? 'باکس «' + esc(box.name) + '» (' + fmt(box.price) + ' تومان) به قیمت هر عدد اضافه شد؛ قیمت هر عدد: <b>' + fmt(base + add) + ' تومان</b>'
          : 'باکس «' + esc(box.name) + '» رایگان است و به قیمت اثر چیزی اضافه نمی‌کند.';
      } else {
        totalEl.hidden = true;
        totalEl.textContent = '';
      }
    }
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function select(id) {
    id = id ? Number(id) : null;
    if (id && !byId[id]) id = null;
    selected = id;
    window.mqGiftSelected = id;

    root.querySelectorAll('.pd-gift-opt').forEach(function (opt) {
      var optId = opt.getAttribute('data-box-id');
      var on = (optId ? Number(optId) : null) === id;
      opt.classList.toggle('is-selected', on);
      var input = opt.querySelector('.pd-gift-input');
      if (input) input.checked = on;
    });

    render();
    window.dispatchEvent(new CustomEvent('mq:gift-change', { detail: { boxId: id } }));
  }

  root.addEventListener('change', function (e) {
    if (e.target && e.target.classList && e.target.classList.contains('pd-gift-input')) {
      select(e.target.value);
    }
  });

  // اگر مرورگر (با دکمه‌ی Back) انتخاب قبلی را برگردانده باشد
  var checked = root.querySelector('.pd-gift-input:checked');
  select(checked && checked.value ? checked.value : null);

  /* ---------- پنجره‌ی تصاویر ---------- */
  var modal = document.getElementById('gb-modal');
  if (!modal) return;

  var panel = modal.querySelector('.gb-panel');
  var imgEl = document.getElementById('gb-img');
  var countEl = document.getElementById('gb-count');
  var thumbsEl = document.getElementById('gb-thumbs');
  var titleEl = document.getElementById('gb-modal-title');
  var priceInfoEl = document.getElementById('gb-modal-price');
  var chooseBtn = document.getElementById('gb-choose');
  var prevBtn = document.getElementById('gb-prev');
  var nextBtn = document.getElementById('gb-next');

  var current = null; // باکسِ بازشده
  var index = 0;
  var opener = null;

  function showImage(i) {
    if (!current) return;
    var total = current.images.length;
    index = (i + total) % total;

    imgEl.src = current.images[index];
    imgEl.alt = 'تصویر ' + (index + 1) + ' از ' + total + ' باکس ' + current.name;
    countEl.textContent = (index + 1) + ' از ' + total;

    thumbsEl.querySelectorAll('.gb-thumb').forEach(function (t, n) {
      var on = n === index;
      t.classList.toggle('is-active', on);
      t.setAttribute('aria-selected', on ? 'true' : 'false');
    });

    // عکس بعدی از قبل بارگذاری شود تا ورق‌زدن سریع باشد
    if (total > 1) { (new Image()).src = current.images[(index + 1) % total]; }
  }

  function updateChoose() {
    var chosen = current && selected === current.id;
    chooseBtn.classList.toggle('is-chosen', !!chosen);
    chooseBtn.querySelector('span').textContent = chosen ? 'این باکس انتخاب شده است' : 'انتخاب این باکس';
  }

  function openModal(id, trigger) {
    var box = byId[id];
    if (!box || !box.images || !box.images.length) return;

    current = box;
    opener = trigger || null;

    titleEl.textContent = box.name;
    priceInfoEl.textContent = box.price > 0 ? fmt(box.price) + ' تومان به قیمت هر عدد اضافه می‌شود' : 'رایگان';
    modal.classList.toggle('is-single', box.images.length < 2);

    thumbsEl.innerHTML = '';
    box.images.forEach(function (src, n) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'gb-thumb';
      b.setAttribute('role', 'tab');
      b.setAttribute('aria-label', 'نمایش تصویر ' + (n + 1));
      var im = document.createElement('img');
      im.src = src; im.alt = ''; im.loading = 'lazy'; im.decoding = 'async';
      b.appendChild(im);
      b.addEventListener('click', function () { showImage(n); });
      thumbsEl.appendChild(b);
    });

    showImage(0);
    updateChoose();

    modal.hidden = false;
    document.body.classList.add('mq-no-scroll');
    panel.focus({ preventScroll: true });
    modal.querySelector('.gb-close').focus({ preventScroll: true });
  }

  function closeModal() {
    if (modal.hidden) return;
    modal.hidden = true;
    document.body.classList.remove('mq-no-scroll');
    imgEl.removeAttribute('src');
    current = null;
    if (opener && document.contains(opener)) opener.focus({ preventScroll: true });
    opener = null;
  }

  root.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-box-view]');
    if (!btn) return;
    e.preventDefault();
    openModal(Number(btn.getAttribute('data-box-view')), btn);
  });

  modal.addEventListener('click', function (e) {
    if (e.target.closest('[data-gb-close]')) closeModal();
  });

  prevBtn.addEventListener('click', function () { showImage(index - 1); });
  nextBtn.addEventListener('click', function () { showImage(index + 1); });

  chooseBtn.addEventListener('click', function () {
    if (!current) return;
    var name = current.name;
    select(current.id);
    closeModal();
    if (window.mqCart && window.mqCart.toast) window.mqCart.toast('باکس «' + name + '» انتخاب شد.', 'ok');
  });

  document.addEventListener('keydown', function (e) {
    if (modal.hidden) return;

    if (e.key === 'Escape') { e.preventDefault(); closeModal(); return; }

    // سایت راست‌به‌چپ است: فلش چپ = بعدی، فلش راست = قبلی
    if (e.key === 'ArrowLeft') { e.preventDefault(); showImage(index + 1); return; }
    if (e.key === 'ArrowRight') { e.preventDefault(); showImage(index - 1); return; }

    // فوکوس داخل پنجره می‌ماند (Tab / Shift+Tab)
    if (e.key === 'Tab') {
      var focusables = Array.prototype.filter.call(
        modal.querySelectorAll('button:not([disabled])'),
        function (el) { return el.offsetParent !== null; }
      );
      if (!focusables.length) return;
      var first = focusables[0], last = focusables[focusables.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      else if (!modal.contains(document.activeElement)) { e.preventDefault(); first.focus(); }
    }
  });

  // کشیدن انگشت روی عکس (موبایل): کشیدن به چپ = بعدی (راست‌به‌چپ)
  var startX = null, startY = null;
  var stage = modal.querySelector('.gb-stage');
  stage.addEventListener('touchstart', function (e) {
    if (e.touches.length !== 1) { startX = null; return; }
    startX = e.touches[0].clientX; startY = e.touches[0].clientY;
  }, { passive: true });
  stage.addEventListener('touchend', function (e) {
    if (startX === null || !current || current.images.length < 2) return;
    var dx = e.changedTouches[0].clientX - startX;
    var dy = e.changedTouches[0].clientY - startY;
    startX = null;
    if (Math.abs(dx) < 45 || Math.abs(dx) < Math.abs(dy) * 1.3) return;
    showImage(dx < 0 ? index + 1 : index - 1);
  }, { passive: true });
})();
