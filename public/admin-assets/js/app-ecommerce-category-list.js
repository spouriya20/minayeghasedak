/**
 * app-ecommerce-category-list
 */
 
'use strict';
 
$(function () {
  var dt_category_table = $('.datatables-category-list');
 
  if (dt_category_table.length) {
    var dt_categories = dt_category_table.DataTable({
      ajax: window.categoryListDataUrl,
      columns: [
        { data: 'name' },
        { data: 'parent_name' },
        { data: 'products_count' },
        { data: '' }
      ],
      columnDefs: [
        {
          // نام + عکس
          targets: 0,
          render: function (data, type, full) {
            var $name = full['name'],
              $image = full['image'];
 
            var $img;
            if ($image) {
              $img = '<img src="' + $image + '" class="rounded-2" style="width:38px;height:38px;object-fit:cover;">';
            } else {
              var initials = ($name.match(/\S+/g) || []).map(w => w[0]).slice(0, 2).join('');
              $img = '<span class="avatar-initial rounded-2 bg-label-secondary">' + initials + '</span>';
            }
 
            return (
              '<div class="d-flex align-items-center">' +
              '<div class="avatar rounded-2 bg-label-secondary me-3">' + $img + '</div>' +
              '<span class="fw-medium">' + $name + '</span>' +
              '</div>'
            );
          }
        },
        {
          targets: 1,
          render: function (data, type, full) {
            return '<span>' + full['parent_name'] + '</span>';
          }
        },
        {
          targets: 2,
          className: 'text-sm-end',
          render: function (data, type, full) {
            return full['products_count'];
          }
        },
        {
          targets: -1,
          orderable: false,
          searchable: false,
          className: 'text-lg-center',
          render: function (data, type, full) {
            var editUrl = window.categoryEditUrlBase + '/' + full['id'];
            return (
              '<a href="' + editUrl + '" class="btn btn-sm btn-icon"><i class="mdi mdi-pencil-outline"></i></a>' +
              '<button class="btn btn-sm btn-icon category-delete-btn" data-id="' + full['id'] + '"><i class="mdi mdi-delete-outline"></i></button>'
            );
          }
        }
      ],
      order: [0, 'asc'],
      language: {
        search: '',
        searchPlaceholder: 'جستجوی دسته‌بندی',
        info: 'نمایش _START_ تا _END_ از _TOTAL_ مورد',
        emptyTable: 'دسته‌بندی‌ای یافت نشد',
        paginate: { next: 'بعدی', previous: 'قبلی' },
        lengthMenu: 'نمایش _MENU_ مورد'
      }
    });
 
    // حذف دسته‌بندی از طریق AJAX (بدون رفرش کل صفحه)
    $(document).on('click', '.category-delete-btn', function () {
      if (!confirm('مطمئنی می‌خوای این دسته‌بندی رو حذف کنی؟')) {
        return;
      }
 
      var id = $(this).data('id');
 
      $.ajax({
        url: window.categoryDeleteUrlBase + '/' + id,
        type: 'DELETE',
        headers: {
          'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function () {
          dt_categories.ajax.reload(null, false);
        },
        error: function (xhr) {
          var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'خطا در حذف دسته‌بندی.';
          alert(msg);
        }
      });
    });
  }
});