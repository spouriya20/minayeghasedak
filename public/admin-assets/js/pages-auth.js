/**
 * صفحه‌ی ورود پنل مدیریت: اعتبارسنجی سمت مرورگر (ایمیل و رمز عبور)
 * سرور هم دوباره بررسی می‌کند؛ این فقط برای خطای سریع‌تر و فارسی است.
 */

'use strict';
const formAuthentication = document.querySelector('#formAuthentication');

document.addEventListener('DOMContentLoaded', function () {
  (function () {
    if (!formAuthentication) return;

    FormValidation.formValidation(formAuthentication, {
      fields: {
        email: {
          validators: {
            notEmpty: { message: 'ایمیل را وارد کنید' },
            emailAddress: { message: 'ایمیل واردشده معتبر نیست' }
          }
        },
        password: {
          validators: {
            notEmpty: { message: 'رمز عبور را وارد کنید' }
          }
        }
      },
      plugins: {
        trigger: new FormValidation.plugins.Trigger(),
        bootstrap5: new FormValidation.plugins.Bootstrap5({
          eleValidClass: '',
          rowSelector: '.mb-3'
        }),
        submitButton: new FormValidation.plugins.SubmitButton(),
        defaultSubmit: new FormValidation.plugins.DefaultSubmit(),
        autoFocus: new FormValidation.plugins.AutoFocus()
      },
      init: instance => {
        instance.on('plugins.message.placed', function (e) {
          if (e.element.parentElement.classList.contains('input-group')) {
            e.element.parentElement.insertAdjacentElement('afterend', e.messageElement);
          }
        });
      }
    });
  })();
});
