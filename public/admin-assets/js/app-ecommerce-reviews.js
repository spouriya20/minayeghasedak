/**
 * app-ecommerce-manage-reviews
 */
 
'use strict';
 
$(function () {
  var dt_review_table = $('.datatables-review');
 
  var statusObj = {
    pending:  { title: 'در انتظار', class: 'bg-label-warning' },
    approved: { title: 'تأییدشده', class: 'bg-label-success' },
    rejected: { title: 'ردشده', class: 'bg-label-danger' }
  };
 
  function renderStars(rating) {
    var stars = '';
    for (var i = 1; i <= 5; i++) {
      stars += '<i class="mdi ' + (i <= rating ? 'mdi-star' : 'mdi-star-outline') + ' text-warning"></i>';
    }
    return stars;
  }
 
  if (dt_review_table.length) {
    var dt_reviews = dt_review_table.DataTable({
      ajax: window.reviewListDataUrl,
      columns: [
        { data: 'product' },
        { data: 'customer' },
        { data: 'comment' },
        { data: 'rating' },
        { data: 'date' },
        { data: 'status' },
        { data: '' }
      ],
      columnDefs: [
        { targets: 0, render: function (data, type, full) { return '<span>' + full['product'] + '</span>'; } },
        { targets: 1, render: function (data, type, full) { return '<span>' + full['customer'] + '</span>'; } },
        {
          targets: 2,
          render: function (data, type, full) {
            var comment = full['comment'] || '';
            var short = comment.length > 60 ? comment.substring(0, 60) + '…' : comment;
            return '<span title="' + comment.replace(/"/g, '&quot;') + '">' + short + '</span>';
          }
        },
        { targets: 3, render: function (data, type, full) { return renderStars(full['rating']); } },
        { targets: 4, render: function (data, type, full) { return full['date']; } },
        {
          targets: 5,
          render: function (data, type, full) {
            var s = statusObj[full['status']] || { title: full['status'], class: 'bg-label-secondary' };
            return '<span class="badge rounded-pill ' + s.class + '">' + s.title + '</span>';
          }
        },
        {
          targets: -1,
          orderable: false,
          searchable: false,
          className: 'text-center text-nowrap',
          render: function (data, type, full) {
            var id = full['id'];
            var btns = '';
            if (full['status'] !== 'approved') {
              btns += '<button class="btn btn-sm btn-icon review-action" data-id="' + id + '" data-status="approved" title="تأیید"><i class="mdi mdi-check text-success"></i></button>';
            }
            if (full['status'] !== 'rejected') {
              btns += '<button class="btn btn-sm btn-icon review-action" data-id="' + id + '" data-status="rejected" title="رد"><i class="mdi mdi-close text-danger"></i></button>';
            }
            return btns;
          }
        }
      ],
      order: [4, 'desc'],
      language: {
        search: '',
        searchPlaceholder: 'جستجوی نظر',
        info: 'نمایش _START_ تا _END_ از _TOTAL_ مورد',
        emptyTable: 'نظری یافت نشد',
        paginate: { next: 'بعدی', previous: 'قبلی' },
        lengthMenu: 'نمایش _MENU_ مورد'
      }
    });
 
    $(document).on('click', '.review-action', function () {
      var id = $(this).data('id');
      var status = $(this).data('status');
 
      $.ajax({
        url: window.reviewStatusUrlBase + '/' + id + '/status',
        type: 'PATCH',
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        data: { status: status },
        success: function () {
          dt_reviews.ajax.reload(null, false);
        },
        error: function () {
          alert('خطا در به‌روزرسانی وضعیت نظر.');
        }
      });
    });
  }
});