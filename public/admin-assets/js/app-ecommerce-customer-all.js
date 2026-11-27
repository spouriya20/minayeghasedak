/**
 * لیست مشتریان پنل ادمین (DataTables).
 * داده از Admin\CustomerController@data می‌آید (آدرسش در window.customerListDataUrl است)
 * و لینک «جزئیات» هر ردیف از window.customerDetailsUrlBase ساخته می‌شود؛
 * هر دو را خود صفحه‌ی app-ecommerce-customer-all.blade.php مقدار می‌دهد.
 */
'use strict';
 
document.addEventListener('DOMContentLoaded', function () {
  var tableEl = document.querySelector('.datatables-customers');
 
  if (!tableEl || typeof $ === 'undefined' || !$.fn.DataTable) {
    return;
  }
 
  // هر مقداری (حتی null یا عدد) به متن امن برای نمایش در HTML تبدیل می‌شود
  var esc = function (value) {
    return String(value === null || value === undefined ? '' : value).replace(/[&<>"']/g, function (ch) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
    });
  };
 
  var colCount = tableEl.querySelectorAll('thead th').length || 5;
 
  $(tableEl).DataTable({
    ajax: {
      url: window.customerListDataUrl,
      dataSrc: 'data',
      error: function () {
        // به‌جای پنجره‌ی خطای پیش‌فرض، پیام را داخل خود جدول نشان می‌دهیم
        $(tableEl)
          .find('tbody')
          .html(
            '<tr><td colspan="' + colCount + '" class="text-center text-danger py-4">' +
              'دریافت لیست مشتریان با خطا مواجه شد. صفحه را دوباره بارگذاری کنید ' +
              '(اگر ادامه داشت، فایل storage/logs/laravel.log را ببینید).' +
              '</td></tr>'
          );
      }
    },
    columns: [
      {
        // مشتری: حرف اول نام + نام + موبایل + ایمیل (اگر ثبت شده)
        data: 'name',
        render: function (data, type, row) {
          if (type !== 'display') {
            return (row.name || '') + ' ' + (row.phone || '') + ' ' + (row.email || '');
          }
 
          var email = row.email ? '<small class="text-muted d-block">' + esc(row.email) + '</small>' : '';
 
          return (
            '<div class="d-flex align-items-center">' +
              '<div class="avatar avatar-sm me-3">' +
                '<span class="avatar-initial rounded-circle bg-label-primary">' + esc(row.initial) + '</span>' +
              '</div>' +
              '<div class="d-flex flex-column">' +
                '<span class="fw-medium">' + esc(row.name) + '</span>' +
                '<small class="text-muted" dir="ltr" style="text-align:right">' + esc(row.phone) + '</small>' +
                email +
              '</div>' +
            '</div>'
          );
        }
      },
      { data: 'location' },
      {
        data: 'orders',
        render: function (data) {
          return esc(data);
        }
      },
      {
        data: 'total_spent',
        render: function (data) {
          return '<span class="text-nowrap">' + esc(data) + '</span>';
        }
      },
      {
        // عملیات: رفتن به صفحه‌ی جزئیات همین مشتری
        data: 'id',
        orderable: false,
        searchable: false,
        className: 'text-center',
        render: function (data) {
          var url = window.customerDetailsUrlBase + '/' + encodeURIComponent(data) + '/overview';
 
          return (
            '<a href="' + url + '" class="btn btn-sm btn-outline-primary">' +
              '<i class="mdi mdi-eye-outline me-1"></i>جزئیات' +
            '</a>'
          );
        }
      }
    ],
    order: [],
    pageLength: 10,
    language: {
      search: 'جستجو:',
      searchPlaceholder: 'نام یا شماره موبایل...',
      lengthMenu: 'نمایش _MENU_ مورد',
      info: 'نمایش _START_ تا _END_ از _TOTAL_ مشتری',
      infoEmpty: 'مشتری‌ای برای نمایش نیست',
      infoFiltered: '(فیلترشده از _MAX_ مشتری)',
      emptyTable: 'هنوز مشتری‌ای ثبت نشده است',
      zeroRecords: 'مشتری‌ای با این مشخصات پیدا نشد',
      loadingRecords: 'در حال بارگذاری...',
      processing: 'در حال بارگذاری...',
      paginate: {
        first: 'اول',
        last: 'آخر',
        next: 'بعدی',
        previous: 'قبلی'
      }
    }
  });
});
 