/*
 * مینای قاصدک - جستجو و کلیدهای صفحه‌کلید
 * ----------------------------------------------------------------
 * ۱) پنل جستجو: یک لایه‌ی شناور روی صفحه (نه داخل ردیف هدر)، پس چیدمان هدر هرگز به‌هم نمی‌ریزد.
 *    - تایپ → نتیجه‌های زنده   |  Enter → صفحه‌ی همه‌ی نتیجه‌ها (/shop?q=...)
 *    - ↑ ↓ بین نتیجه‌ها، Enter باز کردن نتیجه‌ی انتخاب‌شده، Esc بستن
 * ۲) میانبرها: «/» یا Ctrl+K جستجو، «?» راهنمای میانبرها، Esc بستن هر پنل باز
 * ۳) حرکت با فلش‌ها داخل منوها (دسته‌بندی‌ها، حساب کاربری، پشتیبانی، منوی موبایل)
 * ۴) لینک «پرش به محتوا» برای کاربران صفحه‌کلید
 *
 * هیچ داده‌ی کاربر بدون escape داخل HTML نمی‌رود.
 */
(function () {
  'use strict';

  var doc = document;
  var cfg = window.MQ_SEARCH || {};
  var RECENT_KEY = 'mqRecentSearches';

  function qs(sel, root) { return (root || doc).querySelector(sel); }
  function qsa(sel, root) { return Array.prototype.slice.call((root || doc).querySelectorAll(sel)); }

  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function isTyping(el) {
    if (!el || !el.tagName) return false;
    var tag = el.tagName;
    return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || el.isContentEditable === true;
  }

  function readRecent() {
    try {
      var list = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
      return Array.isArray(list) ? list.filter(function (x) { return typeof x === 'string'; }).slice(0, 6) : [];
    } catch (e) { return []; }
  }

  function writeRecent(list) {
    try { localStorage.setItem(RECENT_KEY, JSON.stringify(list.slice(0, 6))); } catch (e) { /* حافظه غیرفعال/پر است */ }
  }

  function rememberQuery(q) {
    var list = readRecent().filter(function (x) { return x !== q; });
    list.unshift(q);
    writeRecent(list);
  }

  function shopUrl(q) {
    var base = cfg.shop || '/shop';
    return base + '?q=' + encodeURIComponent(q);
  }

  /* =================================================================
   *  جستجو
   * ================================================================= */
  var searchApi = { open: function () {}, close: function () {}, isOpen: function () { return false; } };

  function initSearch() {
    var panel = qs('#mq-search');
    var backdrop = qs('#mq-search-backdrop');
    var form = qs('#mq-search-form');
    var input = qs('#open-search-drop');
    var drop = qs('#search-drop-content');
    var list = qs('#search-drop-results');
    var closeBtn = qs('#mq-search-close');

    if (!panel || !backdrop || !form || !input || !drop || !list) return;

    var items = [];
    var active = -1;
    var timer = null;
    var controller = null;
    var lastTrigger = null;

    function setActive(index) {
      if (items[active]) items[active].classList.remove('is-active');
      active = index;

      if (items[active]) {
        items[active].classList.add('is-active');
        input.setAttribute('aria-activedescendant', items[active].id);
        if (items[active].scrollIntoView) items[active].scrollIntoView({ block: 'nearest' });
      } else {
        input.removeAttribute('aria-activedescendant');
      }
    }

    function setHtml(html, expandable) {
      list.innerHTML = html;
      drop.classList.toggle('has-items', html !== '');
      items = qsa('.mq-search-item', list);
      items.forEach(function (el, i) { if (!el.id) el.id = 'mq-opt-' + i; });
      input.setAttribute('aria-expanded', expandable && items.length ? 'true' : 'false');
      setActive(-1);
    }

    function renderRecent() {
      var recent = readRecent();
      if (!recent.length) { setHtml('', false); return; }

      var html = '<div class="mq-search-label"><span>جستجوهای اخیر</span>' +
        '<button type="button" class="mq-search-clear" data-clear-recent>پاک کردن</button></div>';

      // هر جستجوی اخیر یک دکمه‌ی حذف (×) مخصوص خودش دارد؛ دکمه بیرون از لینک است تا HTML درست بماند
      recent.forEach(function (q) {
        html += '<div class="mq-search-row">' +
          '<a class="mq-search-item mq-search-recent" role="option" href="' + esc(shopUrl(q)) + '">' +
          '<i class="ri-history-line"></i><span class="mq-search-text"><strong>' + esc(q) + '</strong></span></a>' +
          '<button type="button" class="mq-search-remove" data-remove-recent="' + esc(q) + '" aria-label="حذف «' + esc(q) + '» از جستجوهای اخیر">' +
          '<i class="ri-close-line"></i></button></div>';
      });

      setHtml(html, true);
    }

    function renderResults(q, data) {
      var results = (data && data.results) || [];

      if (!results.length) {
        setHtml('<div class="mq-search-msg">برای «' + esc(q) + '» چیزی پیدا نشد. نوشته را کوتاه‌تر یا کلمه‌ی دیگری امتحان کنید.</div>', false);
        return;
      }

      var html = '';

      results.forEach(function (item, i) {
        var image = item.image
          ? '<img src="' + esc(item.image) + '" alt="" loading="lazy" decoding="async">'
          : '<span class="mq-search-noimg"><i class="ri-image-line"></i></span>';

        var price;
        if (item.in_stock === false) {
          price = '<small class="mq-search-oos">ناموجود</small>';
        } else if (item.old_price) {
          price = '<small><del>' + esc(item.old_price) + '</del> <b>' + esc(item.price) + '</b></small>';
        } else {
          price = '<small>' + esc(item.price || '') + '</small>';
        }

        html += '<a class="mq-search-item" role="option" id="mq-opt-' + i + '" href="' + esc(item.url) + '">' +
          image + '<span class="mq-search-text"><strong>' + esc(item.name) + '</strong>' + price + '</span>' +
          '<i class="ri-arrow-left-s-line"></i></a>';
      });

      var total = data.total || results.length;
      html += '<a class="mq-search-item mq-search-all" role="option" id="mq-opt-all" href="' + esc(shopUrl(q)) + '">' +
        '<i class="ri-search-2-line"></i><span class="mq-search-text"><strong>مشاهده‌ی همه‌ی نتیجه‌ها برای «' + esc(q) + '»</strong>' +
        (total > results.length ? '<small>' + esc(total) + ' اثر پیدا شد</small>' : '') + '</span></a>';

      setHtml(html, true);
    }

    function search(q) {
      if (controller) controller.abort();
      controller = 'AbortController' in window ? new AbortController() : null;

      setHtml('<div class="mq-search-msg">در حال جستجو…</div>', false);

      fetch((cfg.suggest || '/search/suggest') + '?q=' + encodeURIComponent(q), {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        signal: controller ? controller.signal : undefined
      }).then(function (res) {
        if (res.status === 429) throw new Error('rate');
        if (!res.ok) throw new Error('http');
        return res.json();
      }).then(function (data) {
        // اگر کاربر در این فاصله چیز دیگری تایپ کرد، نتیجه‌ی قدیمی نادیده گرفته می‌شود
        if (input.value.trim() !== q) return;
        renderResults(q, data);
      }).catch(function (err) {
        if (err && err.name === 'AbortError') return;
        var text = err && err.message === 'rate'
          ? 'درخواست‌ها زیاد بود؛ چند ثانیه صبر کنید.'
          : 'جستجوی زنده انجام نشد؛ با Enter صفحه‌ی نتیجه‌ها را باز کنید.';
        setHtml('<div class="mq-search-msg">' + text + '</div>', false);
      });
    }

    function open(trigger) {
      lastTrigger = trigger || doc.activeElement;
      panel.hidden = false;
      backdrop.hidden = false;
      doc.body.classList.add('mq-search-open');
      input.focus();
      input.select();

      var q = input.value.trim();
      if (q.length >= 2) search(q); else renderRecent();
    }

    function close() {
      if (panel.hidden) return;
      panel.hidden = true;
      backdrop.hidden = true;
      doc.body.classList.remove('mq-search-open');
      clearTimeout(timer);
      if (controller) controller.abort();
      if (lastTrigger && lastTrigger.focus && doc.contains(lastTrigger)) lastTrigger.focus();
    }

    searchApi = {
      open: open,
      close: close,
      isOpen: function () { return !panel.hidden; }
    };

    input.addEventListener('input', function () {
      var q = input.value.trim();
      clearTimeout(timer);

      if (q.length === 0) { renderRecent(); return; }
      if (q.length < 2) { setHtml('', false); return; }

      timer = setTimeout(function () { search(q); }, 220);
    });

    input.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if (!items.length) return;
        e.preventDefault();
        var next = e.key === 'ArrowDown' ? active + 1 : active - 1;
        if (next >= items.length) next = 0;
        if (next < 0) next = items.length - 1;
        setActive(next);
        return;
      }

      // Delete: جستجوی اخیرِ انتخاب‌شده با فلش‌ها حذف می‌شود
      if (e.key === 'Delete' && items[active] && items[active].classList.contains('mq-search-recent')) {
        e.preventDefault();
        var label = items[active].querySelector('strong');
        if (label) removeRecent(label.textContent);
        return;
      }

      if (e.key === 'Enter' && active >= 0 && items[active]) {
        e.preventDefault();
        var href = items[active].getAttribute('href');
        if (href) window.location.href = href;
        return;
      }

      if (e.key === 'Escape') {
        e.preventDefault();
        close();
      }
    });

    form.addEventListener('submit', function (e) {
      var q = input.value.trim();
      if (q === '') { e.preventDefault(); return; }
      rememberQuery(q);
    });

    function removeRecent(q) {
      writeRecent(readRecent().filter(function (x) { return x !== q; }));
      renderRecent();
      input.focus();
    }

    list.addEventListener('click', function (e) {
      var removeBtn = e.target.closest && e.target.closest('[data-remove-recent]');
      if (removeBtn) {
        e.preventDefault();
        removeRecent(removeBtn.getAttribute('data-remove-recent'));
        return;
      }

      if (e.target.closest && e.target.closest('[data-clear-recent]')) {
        writeRecent([]);
        renderRecent();
        input.focus();
        return;
      }

      var link = e.target.closest && e.target.closest('.mq-search-recent');
      if (link) {
        var label = link.querySelector('strong');
        if (label) rememberQuery(label.textContent);
      }
    });

    backdrop.addEventListener('click', close);
    if (closeBtn) closeBtn.addEventListener('click', close);

    // وقتی پنل باز است فوکوس از آن بیرون نمی‌رود (Tab روی صفحه‌ی پشت پنل نمی‌رود)
    doc.addEventListener('focusin', function (e) {
      if (!panel.hidden && !panel.contains(e.target)) input.focus();
    });

    doc.addEventListener('click', function (e) {
      var trigger = e.target.closest && e.target.closest('[data-open-search]');
      if (!trigger) return;
      e.preventDefault();
      open(trigger);
    });
  }

  /* =================================================================
   *  حرکت با فلش‌ها داخل منوها
   * ================================================================= */
  function initRoving() {
    var containers = '.site-account-drop, .support-panel, .mobile-nav-drawer-panel, .site-megamenu';

    function focusable(container) {
      return qsa('a[href], button:not([disabled])', container).filter(function (el) {
        if (el.closest('.mobile-nav-accordion-panel:not(.is-open)')) return false;
        return el.getClientRects().length > 0;
      });
    }

    doc.addEventListener('keydown', function (e) {
      if (['ArrowDown', 'ArrowUp', 'Home', 'End'].indexOf(e.key) === -1) return;

      var container = e.target.closest && e.target.closest(containers);
      if (!container) return;

      var nodes = focusable(container);
      if (!nodes.length) return;

      var index = nodes.indexOf(doc.activeElement);
      var next;

      if (e.key === 'Home') next = 0;
      else if (e.key === 'End') next = nodes.length - 1;
      else if (e.key === 'ArrowDown') next = index + 1 >= nodes.length ? 0 : index + 1;
      else next = index <= 0 ? nodes.length - 1 : index - 1;

      e.preventDefault();
      nodes[next].focus();
    });

    // دکمه‌ی حساب کاربری: فلش پایین منو را باز می‌کند و روی اولین گزینه می‌رود
    var accountBtn = qs('#open-account');
    var accountDrop = qs('#header-account-drop');

    if (accountBtn && accountDrop) {
      accountBtn.addEventListener('keydown', function (e) {
        if (e.key !== 'ArrowDown') return;
        e.preventDefault();
        if (!accountDrop.classList.contains('active')) accountBtn.click();
        setTimeout(function () {
          var first = qs('a[href]', accountDrop);
          if (first) first.focus();
        }, 30);
      });
    }
  }

  /* =================================================================
   *  منوی دسته‌بندی‌ها (دکمه‌ی قابل‌دسترسی با صفحه‌کلید)
   * ================================================================= */
  function initMegamenu() {
    var wrap = qs('.site-nav-categories');
    var trigger = qs('.site-nav-categories-trigger');
    var menu = qs('.site-megamenu');
    if (!wrap || !trigger || !menu) return;

    function setOpen(open) {
      wrap.classList.toggle('is-open', open);
      trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    trigger.addEventListener('click', function (e) {
      e.preventDefault();
      setOpen(!wrap.classList.contains('is-open'));
    });

    trigger.addEventListener('keydown', function (e) {
      if (e.key !== 'ArrowDown') return;
      e.preventDefault();
      setOpen(true);
      var first = qs('a[href]', menu);
      if (first) first.focus();
    });

    doc.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && wrap.classList.contains('is-open')) {
        setOpen(false);
        trigger.focus();
      }
    });

    doc.addEventListener('click', function (e) {
      if (!wrap.contains(e.target)) setOpen(false);
    });

    wrap.addEventListener('focusout', function (e) {
      if (e.relatedTarget && !wrap.contains(e.relatedTarget)) setOpen(false);
    });
  }

  /* =================================================================
   *  راهنمای میانبرها
   * ================================================================= */
  var helpApi = { toggle: function () {}, close: function () {}, isOpen: function () { return false; } };

  function initHelp() {
    var el = doc.createElement('div');
    el.className = 'mq-keys';
    el.hidden = true;
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-modal', 'true');
    el.setAttribute('aria-label', 'میانبرهای صفحه‌کلید');
    el.innerHTML =
      '<div class="mq-keys-card">' +
        '<div class="mq-keys-head"><strong>میانبرهای صفحه‌کلید</strong>' +
        '<button type="button" class="mq-keys-close" aria-label="بستن"><i class="ri-close-line"></i></button></div>' +
        '<ul class="mq-keys-list">' +
          '<li><span><kbd>/</kbd> یا <kbd>Ctrl</kbd> + <kbd>K</kbd></span><em>باز کردن جستجو</em></li>' +
          '<li><span><kbd>↑</kbd> <kbd>↓</kbd></span><em>حرکت بین نتیجه‌ها و گزینه‌های منو</em></li>' +
          '<li><span><kbd>Enter</kbd></span><em>باز کردن گزینه‌ی انتخاب‌شده / دیدن همه‌ی نتیجه‌ها</em></li>' +
          '<li><span><kbd>Esc</kbd></span><em>بستن جستجو، منو و پنجره‌ها</em></li>' +
          '<li><span><kbd>Tab</kbd></span><em>رفتن به بخش بعدی صفحه</em></li>' +
          '<li><span><kbd>?</kbd></span><em>نمایش یا بستن همین راهنما</em></li>' +
        '</ul>' +
      '</div>';
    doc.body.appendChild(el);

    var lastFocus = null;

    function close() {
      if (el.hidden) return;
      el.hidden = true;
      if (lastFocus && lastFocus.focus && doc.contains(lastFocus)) lastFocus.focus();
    }

    function open() {
      lastFocus = doc.activeElement;
      el.hidden = false;
      var btn = qs('.mq-keys-close', el);
      if (btn) btn.focus();
    }

    el.addEventListener('click', function (e) {
      if (e.target === el || (e.target.closest && e.target.closest('.mq-keys-close'))) close();
    });

    helpApi = {
      toggle: function () { if (el.hidden) open(); else close(); },
      close: close,
      isOpen: function () { return !el.hidden; }
    };
  }

  /* =================================================================
   *  کلیدهای سراسری
   * ================================================================= */
  function initGlobalKeys() {
    doc.addEventListener('keydown', function (e) {
      if (e.defaultPrevented) return;

      if (e.key === 'Escape') {
        if (helpApi.isOpen()) { helpApi.close(); e.preventDefault(); return; }
        if (searchApi.isOpen()) { searchApi.close(); e.preventDefault(); return; }

        // منوی موبایل
        var drawer = qs('#mobile-nav-drawer.is-open');
        if (drawer) {
          var closeBtn = qs('#mobile-nav-close');
          if (closeBtn) closeBtn.click();
        }
        return;
      }

      // Ctrl/⌘ + K در هر حالتی (حتی وقتی داخل فیلد متن هستید)
      if ((e.ctrlKey || e.metaKey) && (e.code === 'KeyK' || e.key === 'k' || e.key === 'K')) {
        e.preventDefault();
        searchApi.open();
        return;
      }

      if (e.ctrlKey || e.metaKey || e.altKey) return;
      if (isTyping(e.target)) return;

      // e.code به‌جای e.key: روی صفحه‌کلید فارسی هم همان کلید فیزیکی «/» کار می‌کند
      if (e.code === 'Slash' && !e.shiftKey) {
        e.preventDefault();
        searchApi.open();
        return;
      }

      if (e.code === 'Slash' && e.shiftKey) {
        e.preventDefault();
        helpApi.toggle();
      }
    });
  }

  /* =================================================================
   *  پرش به محتوا
   * ================================================================= */
  function initSkipLink() {
    var skip = qs('.mq-skip');
    if (!skip) return;

    var main = qs('main');

    if (!main) { skip.remove(); return; }

    if (!main.id) main.id = 'mq-main';
    main.setAttribute('tabindex', '-1');
    skip.setAttribute('href', '#' + main.id);
  }

  function ready(fn) {
    if (doc.readyState !== 'loading') fn();
    else doc.addEventListener('DOMContentLoaded', fn);
  }

  ready(function () {
    initSkipLink();
    initSearch();
    initRoving();
    initMegamenu();
    initHelp();
    initGlobalKeys();
  });
})();
