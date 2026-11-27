{{--
    منوی کناری مشترک همه‌ی صفحه‌های «تنظیمات».
    استفاده:  @include('admin.apps.partials.settings-nav', ['active' => 'shipping'])
    کلیدهای active: details, shipping, checkout, payments, invoice, notifications, locations, about, contact, rule, footer
--}}
@php
    $settingsGroups = [
        'تنظیمات فروشگاه' => [
            'details'       => ['اطلاعات فروشگاه', 'mdi-storefront-outline', 'admin.ecommerce.settings.details'],
            'shipping'      => ['ارسال و تحویل', 'mdi-package-variant-closed', 'admin.ecommerce.settings.shipping'],
            'checkout'      => ['تسویه حساب و سفارش', 'mdi-cart-outline', 'admin.ecommerce.settings.checkout'],
            'payments'      => ['پرداخت‌ها', 'mdi-credit-card-outline', 'admin.ecommerce.settings.payments'],
            'invoice'       => ['فاکتور', 'mdi-file-document-edit-outline', 'admin.ecommerce.settings.invoice'],
            'notifications' => ['اعلان‌ها و پیامک', 'mdi-bell-outline', 'admin.ecommerce.settings.notifications'],
            'locations'     => ['مکان‌ها', 'mdi-map-marker-outline', 'admin.ecommerce.settings.locations'],
        ],
        'محتوای سایت' => [
            'about'   => ['صفحه‌ی درباره ما', 'mdi-information-outline', 'admin.ecommerce.settings.about'],
            'contact' => ['صفحه‌ی تماس با ما', 'mdi-phone-outline', 'admin.ecommerce.settings.contact'],
            'rule'    => ['صفحه‌ی قوانین خرید', 'mdi-file-document-outline', 'admin.ecommerce.settings.rule'],
            'footer'  => ['فوتر سایت', 'mdi-page-layout-footer', 'admin.ecommerce.settings.footer'],
        ],
    ];
    $settingsActive = $active ?? '';
@endphp

<!-- Navigation -->
<div class="col-12 col-lg-4">
  <div class="mb-3 mb-md-0">
    @foreach ($settingsGroups as $groupTitle => $groupItems)
      <p class="text-muted small fw-medium mb-2 {{ $loop->first ? '' : 'mt-4' }}">{{ $groupTitle }}</p>
      <ul class="nav nav-align-left nav-pills flex-column">
        @foreach ($groupItems as $itemKey => $item)
          <li class="nav-item mb-1">
            <a class="nav-link {{ $settingsActive === $itemKey ? 'active' : '' }}"
               href="{{ $settingsActive === $itemKey ? 'javascript:void(0);' : route($item[2]) }}">
              <i class="mdi {{ $item[1] }} me-2"></i>
              <span class="align-middle">{{ $item[0] }}</span>
            </a>
          </li>
        @endforeach
      </ul>
    @endforeach
  </div>
</div>
<!-- /Navigation -->
