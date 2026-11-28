/**
 * app-ecommerce-order-list
 */
 
'use strict';
 
$(function () {
  var dt_order_table = $('.datatables-order');

  // متن‌هایی که از دیتابیس می‌آیند (مثل نام مشتری) قبل از گذاشتن در HTML امن می‌شوند
  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
 
  var statusObj = {
    pending:    { title: 'در انتظار',          class: 'bg-label-secondary' },
    processing: { title: 'در حال آماده‌سازی',   class: 'bg-label-warning' },
    shipped:    { title: 'ارسال‌شده',          class: 'bg-label-primary' },
    delivered:  { title: 'تحویل‌داده‌شده',     class: 'bg-label-success' },
    cancelled:  { title: 'لغوشده',             class: 'bg-label-danger' }
  };
 
  var paymentObj = {
    pending: { title: 'در انتظار پرداخت', class: 'text-warning' },
    paid:    { title: 'پرداخت‌شده',       class: 'text-success' },
    failed:  { title: 'ناموفق',           class: 'text-danger' }
  };
 
  if (dt_order_table.length) {
    var orderTable = dt_order_table.DataTable({
      ajax: window.orderListDataUrl,
      columns: [
        { data: 'id' },
        { data: 'date' },
        { data: 'customer_name' },
        { data: 'total_price' },
        { data: 'payment_status' },
        { data: 'status' },
        { data: '' }
      ],
      columnDefs: [
        {
          // شماره‌ی سفارش (همان شماره‌ای که مشتری می‌بیند)
          targets: 0,
          render: function (data, type, full) {
            // مرتب‌سازی با شماره‌ی داخلی (به ترتیب زمان)، جست‌وجو با شماره‌ی نمایشی
            if (type === 'sort') return full['id'];
            if (type === 'filter') return (full['number'] || '') + ' ' + full['id'];
            return '<span class="fw-medium" dir="ltr">' + esc(full['number'] || ('#' + full['id'])) + '</span>';
          }
        },
        {
          // تاریخ و ساعت به وقت تهران
          targets: 1,
          render: function (data, type, full) {
            // مرتب‌سازی بر اساس زمان واقعی ثبت سفارش (نه متن تاریخ)
            if (type === 'sort') return full['created_ts'] || 0;
            return '<span class="text-nowrap" dir="ltr">' + esc(full['date']) + '</span>';
          }
        },
        {
          // مشتری
          targets: 2,
          responsivePriority: 1,
          render: function (data, type, full) {
            var name = full['customer_name'] || '',
              phone = full['customer_phone'] || '';

            var initials = (name.match(/\S+/g) || []).map(function (w) { return w[0]; }).slice(0, 2).join('');

            return (
              '<div class="d-flex align-items-center">' +
              '<div class="avatar avatar-sm bg-label-secondary rounded-circle me-3 d-flex align-items-center justify-content-center">' +
              '<span class="avatar-initial">' + esc(initials) + '</span>' +
              '</div>' +
              '<div class="d-flex flex-column">' +
              '<span class="fw-medium">' + esc(name) + '</span>' +
              '<small class="text-muted" dir="ltr">' + esc(phone) + '</small>' +
              '</div>' +
              '</div>'
            );
          }
        },
        {
          targets: 3,
          render: function (data, type, full) {
            return '<span class="fw-medium">' + esc(full['total_price']) + '</span>';
          }
        },
        {
          // وضعیت پرداخت
          targets: 4,
          render: function (data, type, full) {
            var p = paymentObj[full['payment_status']] || { title: full['payment_status'], class: '' };
            return '<span class="' + p.class + '"><i class="mdi mdi-circle mdi-12px me-1"></i>' + esc(p.title) + '</span>';
          }
        },
        {
          // وضعیت سفارش
          targets: 5,
          render: function (data, type, full) {
            var s = statusObj[full['status']] || { title: full['status'], class: 'bg-label-secondary' };
            return '<span class="badge rounded-pill ' + s.class + '">' + esc(s.title) + '</span>';
          }
        },
        {
          // عملیات: جزئیات + (برای سفارش پرداخت‌شده) فاکتور
          targets: 6,
          orderable: false,
          searchable: false,
          className: 'text-center',
          render: function (data, type, full) {
            var base = window.orderDetailsUrlBase + '/' + encodeURIComponent(full['id']);
            var html = '<a href="' + base + '" class="btn btn-sm btn-icon" title="جزئیات سفارش"><i class="mdi mdi-eye-outline"></i></a>';

            if (full['payment_status'] === 'paid') {
              html += '<a href="' + base + '/invoice" target="_blank" class="btn btn-sm btn-icon" title="فاکتور"><i class="mdi mdi-file-document-outline"></i></a>';
            }

            return html;
          }
        }
      ],
      order: [[1, 'desc']], // پیش‌فرض: جدیدترین سفارش بالا
      language: {
        search: '',
        searchPlaceholder: 'جستجوی سفارش',
        info: 'نمایش _START_ تا _END_ از _TOTAL_ مورد',
        emptyTable: 'سفارشی یافت نشد',
        paginate: { next: 'بعدی', previous: 'قبلی' },
        lengthMenu: 'نمایش _MENU_ مورد'
      }
    });

    // کارت‌های آمار بالای صفحه: با کلیک روی هر کارت، جدول فقط همان سفارش‌ها را نشان می‌دهد (کلیک دوباره = نمایش همه)
    var activeFilter = null;
    var filters = {
      pending_payment:   function (r) { return r.payment_status === 'pending'; },
      awaiting_shipment: function (r) { return r.payment_status === 'paid' && (r.status === 'pending' || r.status === 'processing'); },
      shipped:           function (r) { return r.status === 'shipped'; },
      delivered:         function (r) { return r.status === 'delivered'; },
      cancelled:         function (r) { return r.status === 'cancelled'; },
      failed_payment:    function (r) { return r.payment_status === 'failed'; }
    };

    $.fn.dataTable.ext.search.push(function (settings, searchData, dataIndex, rowData) {
      if (settings.nTable !== dt_order_table[0] || !activeFilter || !filters[activeFilter]) return true;
      return filters[activeFilter](rowData);
    });

    $(document).on('click keydown', '[data-order-filter]', function (e) {
      if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
      if (e.type === 'keydown') e.preventDefault();

      var key = $(this).attr('data-order-filter');
      activeFilter = activeFilter === key ? null : key;

      $('[data-order-filter]').removeClass('is-active');
      if (activeFilter) $('[data-order-filter="' + activeFilter + '"]').addClass('is-active');

      orderTable.draw();
    });
  }
});
