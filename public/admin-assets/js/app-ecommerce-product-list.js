/**
 * app-ecommerce-product-list
 * نسخه‌ی ساده‌شده - فقط از هسته‌ی اصلی DataTables استفاده می‌کنه (بدون افزونه‌های شکننده)
 * + ستون قیمت با تخفیف و پنجره‌ی «تخفیف» برای هر محصول (بدون نیاز به رفتن به صفحه‌ی ویرایش)
 */
 
'use strict';
 
$(function () {
  var dt_product_table = $('.datatables-products');
 
  var statusObj = {
    active: { title: 'فعال', class: 'bg-label-success' },
    inactive: { title: 'غیرفعال', class: 'bg-label-danger' }
  };
 
  // متن‌هایی که از دیتابیس می‌آیند (مثل نام محصول) قبل از گذاشتن در HTML امن می‌شوند
  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
 
  // توکن CSRF: از متای صفحه، وگرنه از کوکی XSRF-TOKEN لاراول
  function csrfHeaders() {
    var headers = { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    var meta = document.querySelector('meta[name="csrf-token"]');
 
    if (meta && meta.content) {
      headers['X-CSRF-TOKEN'] = meta.content;
    } else {
      var match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
      if (match) headers['X-XSRF-TOKEN'] = decodeURIComponent(match[1]);
    }
 
    return headers;
  }
 
  if (dt_product_table.length) {
    var dt_products = dt_product_table.DataTable({
      ajax: window.productListDataUrl,
      columns: [
        { data: 'product_name' },
        { data: 'category' },
        { data: 'stock' },
        { data: 'sku' },
        { data: 'price' },
        { data: 'qty' },
        { data: 'status' },
        { data: '' }
      ],
      columnDefs: [
        {
          // نام محصول + عکس
          targets: 0,
          render: function (data, type, full) {
            var $name = full['product_name'],
              $image = full['image'];
 
            var $img;
            if ($image) {
              $img = '<img src="' + esc($image) + '" class="rounded-2" style="width:38px;height:38px;object-fit:cover;">';
            } else {
              var initials = ($name.match(/\S+/g) || []).map(function (w) { return w[0]; }).slice(0, 2).join('');
              $img = '<span class="avatar-initial rounded-2 bg-label-secondary">' + esc(initials) + '</span>';
            }
 
            return (
              '<div class="d-flex align-items-center">' +
              '<div class="avatar rounded-2 bg-label-secondary me-3">' + $img + '</div>' +
              '<span class="fw-medium">' + esc($name) + '</span>' +
              '</div>'
            );
          }
        },
        {
          // دسته‌بندی
          targets: 1,
          render: function (data, type, full) {
            return '<span>' + esc(full['category']) + '</span>';
          }
        },
        {
          // موجودی
          targets: 2,
          orderable: false,
          render: function (data, type, full) {
            var inStock = full['stock'];
            return (
              '<span class="badge rounded-pill ' + (inStock ? 'bg-label-success' : 'bg-label-danger') + '">' +
              (inStock ? 'موجود' : 'ناموجود') +
              '</span>'
            );
          }
        },
        {
          targets: 3,
          render: function (data, type, full) {
            return esc(full['sku'] == null ? '-' : full['sku']);
          }
        },
        {
          // قیمت: اگر تخفیف فعال است، قیمت اصلی خط‌خورده + قیمت تخفیف‌خورده + درصد
          targets: 4,
          render: function (data, type, full) {
            if (type !== 'display') return full['price_value'];
 
            if (full['sale_state'] === 'active') {
              return (
                '<div class="d-flex flex-column">' +
                '<del class="text-muted small">' + esc(full['price']) + '</del>' +
                '<span class="fw-bold text-success">' + esc(full['sale_price']) +
                ' <span class="badge rounded-pill bg-label-danger">' + esc(full['discount_percent']) + '٪</span></span>' +
                (full['sale_ends_fa'] ? '<small class="text-muted">تا ' + esc(full['sale_ends_fa']) + '</small>' : '') +
                '</div>'
              );
            }
 
            if (full['sale_state'] === 'expired') {
              return esc(full['price']) + ' <span class="badge rounded-pill bg-label-secondary">تخفیف پایان‌یافته</span>';
            }
 
            return esc(full['price']);
          }
        },
        {
          targets: 5,
          render: function (data, type, full) {
            return esc(full['qty']);
          }
        },
        {
          // وضعیت
          targets: 6,
          render: function (data, type, full) {
            var s = statusObj[full['status']] || { title: full['status'], class: 'bg-label-secondary' };
            return '<span class="badge rounded-pill ' + s.class + '">' + esc(s.title) + '</span>';
          }
        },
        {
          // عملیات: ویرایش + تخفیف
          targets: -1,
          orderable: false,
          searchable: false,
          render: function (data, type, full) {
            var editUrl = window.productEditUrlBase + '/' + encodeURIComponent(full['id']);
            return (
              '<a href="' + editUrl + '" class="btn btn-sm btn-icon" title="ویرایش"><i class="mdi mdi-pencil-outline"></i></a>' +
              '<button type="button" class="btn btn-sm btn-icon btn-discount" title="تخفیف" data-id="' + esc(full['id']) + '">' +
              '<i class="mdi mdi-tag-outline ' + (full['sale_state'] === 'active' ? 'text-danger' : '') + '"></i></button>'
            );
          }
        }
      ],
      order: [0, 'asc'],
      language: {
        search: '',
        searchPlaceholder: 'جستجوی محصول',
        info: 'نمایش _START_ تا _END_ از _TOTAL_ مورد',
        emptyTable: 'محصولی یافت نشد',
        paginate: { next: 'بعدی', previous: 'قبلی' },
        lengthMenu: 'نمایش _MENU_ مورد'
      }
    });
 
    // فیلتر ساده‌ی وضعیت (فعال/غیرفعال)
    var statusColumn = dt_products.columns(6);
    $(
      '<select id="ProductStatus" class="form-select"><option value="">وضعیت</option><option value="فعال">فعال</option><option value="غیرفعال">غیرفعال</option></select>'
    )
      .appendTo('.product_status')
      .on('change', function () {
        var val = $.fn.dataTable.util.escapeRegex($(this).val());
        statusColumn.search(val ? val : '', true, false).draw();
      });

    // کارت‌های آمار بالای صفحه: با کلیک روی هر کارت، جدول فقط همان محصولات را نشان می‌دهد (کلیک دوباره = همه)
    var activeFilter = null;
    var lowLimit = window.productLowStockLimit || 3;
    var filters = {
      on_sale:      function (r) { return r.sale_state === 'active'; },
      low_stock:    function (r) { return r.stock && Number(r.qty) >= 1 && Number(r.qty) <= lowLimit; },
      out_of_stock: function (r) { return !r.stock; }
    };

    $.fn.dataTable.ext.search.push(function (settings, searchData, dataIndex, rowData) {
      if (settings.nTable !== $('.datatables-products')[0] || !activeFilter || !filters[activeFilter]) return true;
      return filters[activeFilter](rowData);
    });

    $(document).on('click keydown', '[data-product-filter]', function (e) {
      if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
      if (e.type === 'keydown') e.preventDefault();

      var key = $(this).attr('data-product-filter');
      activeFilter = activeFilter === key ? null : key;

      $('[data-product-filter]').removeClass('is-active');
      if (activeFilter) $('[data-product-filter="' + activeFilter + '"]').addClass('is-active');

      dt_products.draw();
    });
 
    /* ------------------------------------------------------------------
     |  پنجره‌ی «تخفیف»
     | ------------------------------------------------------------------ */
    var modalHtml =
      '<div class="modal fade" id="discountModal" tabindex="-1" aria-hidden="true">' +
        '<div class="modal-dialog modal-dialog-centered">' +
          '<div class="modal-content">' +
            '<div class="modal-header">' +
              '<h5 class="modal-title">تخفیف: <span id="dm-name"></span></h5>' +
              '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button>' +
            '</div>' +
            '<div class="modal-body">' +
              '<p class="small text-muted mb-3">قیمت اصلی: <b id="dm-price"></b> تومان. درصد یا قیمت پس از تخفیف را وارد کنید؛ هر دو خالی = برداشتن تخفیف.</p>' +
              '<div id="dm-error" class="alert alert-danger py-2 small" hidden></div>' +
              '<div class="row g-3">' +
                '<div class="col-6"><label class="form-label" for="dm-percent">درصد تخفیف</label><input type="number" min="0" max="95" class="form-control" id="dm-percent"></div>' +
                '<div class="col-6"><label class="form-label" for="dm-sale">قیمت پس از تخفیف (تومان)</label><input type="number" min="1" class="form-control" id="dm-sale"></div>' +
                '<div class="col-12"><label class="form-label" for="dm-ends">پایان تخفیف (اختیاری، به وقت ایران)</label><input type="datetime-local" class="form-control" id="dm-ends"></div>' +
              '</div>' +
            '</div>' +
            '<div class="modal-footer">' +
              '<button type="button" class="btn btn-outline-danger me-auto" id="dm-clear">برداشتن تخفیف</button>' +
              '<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">انصراف</button>' +
              '<button type="button" class="btn btn-primary" id="dm-save">ذخیره</button>' +
            '</div>' +
          '</div>' +
        '</div>' +
      '</div>';
 
    $('body').append(modalHtml);
 
    var modalEl = document.getElementById('discountModal');
    var modal = (window.bootstrap && window.bootstrap.Modal) ? new window.bootstrap.Modal(modalEl) : null;
    var current = null; // ردیف محصولی که پنجره برایش باز است
 
    function num(value) { var n = parseFloat(value); return isNaN(n) ? 0 : n; }
 
    function showError(message) {
      var box = document.getElementById('dm-error');
      box.textContent = message;
      box.hidden = !message;
    }
 
    $(document).on('click', '.btn-discount', function () {
      var row = dt_products.row($(this).closest('tr')).data();
      if (!row) return;
 
      // اگر بوت‌استرپ در دسترس نبود، به صفحه‌ی ویرایش می‌رویم (همان‌جا هم تخفیف هست)
      if (!modal) {
        window.location.href = window.productEditUrlBase + '/' + encodeURIComponent(row.id) + '#discount-card';
        return;
      }
 
      current = row;
      showError('');
      document.getElementById('dm-name').textContent = row.product_name;
      document.getElementById('dm-price').textContent = Number(row.price_value).toLocaleString('en-US');
      document.getElementById('dm-sale').value = row.sale_price_value || '';
      document.getElementById('dm-percent').value =
        (row.sale_price_value && row.price_value > row.sale_price_value)
          ? Math.round((1 - row.sale_price_value / row.price_value) * 100) : '';
      document.getElementById('dm-ends').value = row.sale_ends_input || '';
      modal.show();
    });
 
    // درصد ↔ قیمت
    document.getElementById('dm-percent').addEventListener('input', function () {
      var p = num(this.value);
      document.getElementById('dm-sale').value = (current && p > 0) ? Math.round(current.price_value * (1 - p / 100)) : '';
    });
 
    document.getElementById('dm-sale').addEventListener('input', function () {
      var s = num(this.value);
      document.getElementById('dm-percent').value =
        (current && s > 0 && s < current.price_value) ? Math.round((1 - s / current.price_value) * 100) : '';
    });
 
    function send(payload) {
      return fetch(window.productEditUrlBase.replace(/\/edit$/, '') + '/discount/' + encodeURIComponent(current.id), {
        method: 'PATCH',
        credentials: 'same-origin',
        headers: csrfHeaders(),
        body: JSON.stringify(payload)
      }).then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) {
          if (!res.ok) {
            var message = data.message || 'ذخیره انجام نشد.';
            if (data.errors) {
              message = Object.keys(data.errors).map(function (k) { return data.errors[k][0]; }).join(' ');
            }
            throw new Error(message);
          }
          return data;
        });
      });
    }
 
    function finish() {
      modal.hide();
      dt_products.ajax.reload(null, false);
    }
 
    document.getElementById('dm-save').addEventListener('click', function () {
      showError('');
      send({
        sale_price: document.getElementById('dm-sale').value,
        discount_percent: document.getElementById('dm-percent').value,
        sale_ends_at: document.getElementById('dm-ends').value
      }).then(finish).catch(function (e) { showError(e.message); });
    });
 
    document.getElementById('dm-clear').addEventListener('click', function () {
      showError('');
      send({ sale_price: '', discount_percent: '', sale_ends_at: '' })
        .then(finish).catch(function (e) { showError(e.message); });
    });
  }
});
