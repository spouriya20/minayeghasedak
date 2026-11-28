/*
 * انتخاب تاریخ و ساعت شمسی برای پنل ادمین (مینای قاصدک)
 * ----------------------------------------------------------------
 * هر <input type="datetime-local"> در پنل خودکار به انتخابگر شمسی (سال / ماه / روز / ساعت / دقیقه) تبدیل می‌شود.
 * خودِ input می‌ماند (مخفی) و مقدارش همچنان میلادی به شکل YYYY-MM-DDTHH:mm است؛ پس هیچ کد سرور و فرمی تغییر نمی‌کند.
 * مقدار همیشه «به وقت ایران» است (همان چیزی که سرور انتظار دارد).
 * ورودی‌هایی که داخل مودال یا با جاوااسکریپت بعداً ساخته شوند هم خودکار پوشش داده می‌شوند.
 * برای استثنا: data-no-jalali روی input بگذارید.
 */
(function () {
  'use strict';
 
  var MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
  var WEEKDAYS = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه']; // اندیس = Date.getUTCDay()
  var FA_DIGITS = '۰۱۲۳۴۵۶۷۸۹';
 
  function div(a, b) { return Math.floor(a / b); }
  function fa(n) { return String(n).replace(/\d/g, function (d) { return FA_DIGITS.charAt(d); }); }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
 
  /* ---------------- تبدیل تاریخ (همان الگوریتم app/Support/Jalali.php) ---------------- */
  function toGregorian(jy, jm, jd) {
    jy += 1595;
    var days = -355668 + (365 * jy) + div(jy, 33) * 8 + div((jy % 33) + 3, 4) + jd +
      (jm < 7 ? (jm - 1) * 31 : ((jm - 7) * 30) + 186);
 
    var gy = 400 * div(days, 146097);
    days %= 146097;
 
    if (days > 36524) {
      days--;
      gy += 100 * div(days, 36524);
      days %= 36524;
      if (days >= 365) days++;
    }
 
    gy += 4 * div(days, 1461);
    days %= 1461;
 
    if (days > 365) {
      gy += div(days - 1, 365);
      days = (days - 1) % 365;
    }
 
    var gd = days + 1;
    var leap = ((gy % 4 === 0 && gy % 100 !== 0) || gy % 400 === 0) ? 29 : 28;
    var md = [0, 31, leap, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    var gm = 1;
    while (gm < 13 && gd > md[gm]) { gd -= md[gm]; gm++; }
 
    return [gy, gm, gd];
  }
 
  function toJalali(gy, gm, gd) {
    var off = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    var gy2 = gm > 2 ? gy + 1 : gy;
    var days = 355666 + (365 * gy) + div(gy2 + 3, 4) - div(gy2 + 99, 100) + div(gy2 + 399, 400) + gd + off[gm - 1];
 
    var jy = -1595 + (33 * div(days, 12053));
    days %= 12053;
    jy += 4 * div(days, 1461);
    days %= 1461;
 
    if (days > 365) {
      jy += div(days - 1, 365);
      days = (days - 1) % 365;
    }
 
    var jm, jd;
    if (days < 186) {
      jm = 1 + div(days, 31);
      jd = 1 + (days % 31);
    } else {
      jm = 7 + div(days - 186, 30);
      jd = 1 + ((days - 186) % 30);
    }
 
    return [jy, jm, jd];
  }
 
  function monthLength(jy, jm) {
    if (jm <= 6) return 31;
    if (jm <= 11) return 30;
    // اسفند: اگر روز ۳۰ام وجود داشته باشد سال کبیسه است
    var g = toGregorian(jy, 12, 30);
    var j = toJalali(g[0], g[1], g[2]);
    return (j[0] === jy && j[1] === 12 && j[2] === 30) ? 30 : 29;
  }
 
  /* ---------------- ظاهر ---------------- */
  function injectStyle() {
    if (document.getElementById('jdt-style')) return;
    var css =
      '.jdt{margin-bottom:.25rem}' +
      '.jdt-label{display:block;margin-bottom:.35rem}' +
      '.jdt-row{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem}' +
      '.jdt-row .form-select{width:auto;min-width:5.2rem;flex:1 1 5.2rem;padding-inline-end:1.9rem}' +
      '.jdt-row .jdt-y{flex-basis:6rem}' +
      '.jdt-row .jdt-h,.jdt-row .jdt-i{min-width:4.4rem;flex-basis:4.4rem}' +
      '.jdt-sep{color:#6d6a85;font-size:.85rem}' +
      '.jdt-preview{margin-top:.4rem;font-size:.82rem;color:#2e7d52}' +
      '.jdt-preview.is-warn{color:#b3432f}' +
      '.jdt-preview.is-empty{color:#8a8aa0}';
    var el = document.createElement('style');
    el.id = 'jdt-style';
    el.textContent = css;
    document.head.appendChild(el);
  }
 
  function option(value, text, selected) {
    var o = document.createElement('option');
    o.value = value;
    o.textContent = text;
    if (selected) o.selected = true;
    return o;
  }
 
  function fillSelect(select, items, current, placeholder) {
    select.innerHTML = '';
    if (placeholder) select.appendChild(option('', placeholder, current === ''));
    items.forEach(function (item) {
      select.appendChild(option(String(item.v), item.t, String(item.v) === String(current)));
    });
  }
 
  function range(from, to, textFn) {
    var out = [];
    for (var i = from; i <= to; i++) out.push({ v: i, t: textFn ? textFn(i) : fa(i) });
    return out;
  }
 
  /* ---------------- ساخت انتخابگر برای یک input ---------------- */
  var valueDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
 
  function enhance(input) {
    if (input._jdt || input.hasAttribute('data-no-jalali')) return;
    injectStyle();
 
    var labelEl = input.id ? document.querySelector('label[for="' + input.id + '"]') : null;
    var labelText = labelEl ? labelEl.textContent.trim() : 'تاریخ و ساعت';
 
    var box = document.createElement('div');
    box.className = 'jdt';
    box.innerHTML =
      '<label class="form-label jdt-label"></label>' +
      '<div class="jdt-row">' +
        '<select class="form-select jdt-y" aria-label="سال"></select>' +
        '<select class="form-select jdt-m" aria-label="ماه"></select>' +
        '<select class="form-select jdt-d" aria-label="روز"></select>' +
        '<span class="jdt-sep">ساعت</span>' +
        '<select class="form-select jdt-h" aria-label="ساعت" dir="ltr"></select>' +
        '<span class="jdt-sep">:</span>' +
        '<select class="form-select jdt-i" aria-label="دقیقه" dir="ltr"></select>' +
        '<button type="button" class="btn btn-outline-secondary jdt-clear">پاک کردن</button>' +
      '</div>' +
      '<div class="jdt-preview is-empty"></div>';
 
    box.querySelector('.jdt-label').textContent = labelText + ' — تاریخ شمسی';
 
    var selY = box.querySelector('.jdt-y');
    var selM = box.querySelector('.jdt-m');
    var selD = box.querySelector('.jdt-d');
    var selH = box.querySelector('.jdt-h');
    var selI = box.querySelector('.jdt-i');
    var preview = box.querySelector('.jdt-preview');
 
    // خود input و برچسبش را مخفی می‌کنیم؛ مقدارش هنوز با فرم ارسال می‌شود
    var wrap = input.closest('.form-floating');
    var hideEl = wrap || input;
    hideEl.style.display = 'none';
    if (!wrap && labelEl) labelEl.style.display = 'none';
    hideEl.parentNode.insertBefore(box, hideEl.nextSibling);
 
    var nowJ = toJalali(new Date().getFullYear(), new Date().getMonth() + 1, new Date().getDate());
    var state = { y: '', m: '', d: '', h: 23, i: 59 }; // اگر ساعتی انتخاب نشود: پایان روز
 
    function rebuild() {
      var years = range(nowJ[0] - 1, nowJ[0] + 6);
      if (state.y !== '' && (state.y < nowJ[0] - 1 || state.y > nowJ[0] + 6)) {
        years.push({ v: state.y, t: fa(state.y) });
        years.sort(function (a, b) { return a.v - b.v; });
      }
      fillSelect(selY, years, state.y, 'سال');
      fillSelect(selM, MONTHS.map(function (name, idx) { return { v: idx + 1, t: name }; }), state.m, 'ماه');
 
      var maxDay = (state.y !== '' && state.m !== '') ? monthLength(+state.y, +state.m) : 31;
      if (state.d !== '' && state.d > maxDay) state.d = maxDay;
      fillSelect(selD, range(1, maxDay), state.d, 'روز');
 
      fillSelect(selH, range(0, 23, pad), state.h);
      fillSelect(selI, range(0, 59, pad), state.i);
      showPreview();
    }
 
    function showPreview() {
      var complete = state.y !== '' && state.m !== '' && state.d !== '';
      var partial = state.y !== '' || state.m !== '' || state.d !== '';
 
      if (complete) {
        var g = toGregorian(+state.y, +state.m, +state.d);
        var wd = WEEKDAYS[new Date(Date.UTC(g[0], g[1] - 1, g[2])).getUTCDay()];
        preview.className = 'jdt-preview';
        preview.textContent = wd + ' ' + fa(state.d) + ' ' + MONTHS[state.m - 1] + ' ' + fa(state.y) +
          '، ساعت ' + fa(pad(state.h)) + ':' + fa(pad(state.i)) + ' (به وقت ایران)';
      } else if (partial) {
        preview.className = 'jdt-preview is-warn';
        preview.textContent = 'سال و ماه و روز را کامل انتخاب کنید؛ تا آن موقع تاریخی ثبت نمی‌شود.';
      } else {
        preview.className = 'jdt-preview is-empty';
        preview.textContent = 'تاریخی انتخاب نشده است.';
      }
    }
 
    // مقدار input (میلادی، وقت ایران) را روی انتخابگرها نشان می‌دهد
    function refresh() {
      var v = valueDesc.get.call(input);
      var m = /^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/.exec(v || '');
 
      if (m) {
        var j = toJalali(+m[1], +m[2], +m[3]);
        state = { y: j[0], m: j[1], d: j[2], h: +m[4], i: +m[5] };
      } else {
        state = { y: '', m: '', d: '', h: 23, i: 59 };
      }
      rebuild();
    }
 
    // انتخاب کاربر را به مقدار میلادی input برمی‌گرداند
    function commit() {
      var next = '';
      if (state.y !== '' && state.m !== '' && state.d !== '') {
        var g = toGregorian(+state.y, +state.m, +state.d);
        next = g[0] + '-' + pad(g[1]) + '-' + pad(g[2]) + 'T' + pad(state.h) + ':' + pad(state.i);
      }
      valueDesc.set.call(input, next);
      showPreview();
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.dispatchEvent(new Event('change', { bubbles: true }));
    }
 
    function onPick(key, select) {
      select.addEventListener('change', function () {
        state[key] = select.value === '' ? '' : parseInt(select.value, 10);
        if (key === 'y' || key === 'm') rebuild();
        commit();
      });
    }
 
    onPick('y', selY); onPick('m', selM); onPick('d', selD); onPick('h', selH); onPick('i', selI);
 
    box.querySelector('.jdt-clear').addEventListener('click', function () {
      state = { y: '', m: '', d: '', h: 23, i: 59 };
      rebuild();
      commit();
    });
 
    // وقتی جاوااسکریپت صفحه مقدار input را عوض کند (مثلاً باز شدن مودال تخفیف)، انتخابگر هم به‌روز شود
    Object.defineProperty(input, 'value', {
      configurable: true,
      get: function () { return valueDesc.get.call(input); },
      set: function (v) { valueDesc.set.call(input, v); refresh(); }
    });
 
    input._jdt = { refresh: refresh };
    refresh();
  }
 
  function scan(root) {
    var list = (root || document).querySelectorAll('input[type="datetime-local"]');
    for (var i = 0; i < list.length; i++) enhance(list[i]);
  }
 
  function start() {
    scan(document);
 
    // ورودی‌هایی که بعداً ساخته می‌شوند (مودال‌ها)
    new MutationObserver(function (mutations) {
      mutations.forEach(function (mutation) {
        mutation.addedNodes.forEach(function (node) {
          if (node.nodeType !== 1) return;
          if (node.matches && node.matches('input[type="datetime-local"]')) enhance(node);
          else if (node.querySelectorAll) scan(node);
        });
      });
    }).observe(document.body, { childList: true, subtree: true });
  }
 
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
 
  window.JalaliDateTime = { toGregorian: toGregorian, toJalali: toJalali, enhance: enhance };
})();
 
