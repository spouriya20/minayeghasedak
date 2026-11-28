<?php

// This file feeds App\Helpers\Helpers::appClasses(), which controls the
// admin panel's visual layout (theme, RTL, sidebar behaviour, etc).

return [
  'custom' => [
    'myLayout' => 'vertical',
    'myTheme' => 'theme-default',
    'myStyle' => 'light',

    // IMPORTANT: RTL is intentionally OFF for now. The purchased template
    // does not ship a compiled RTL stylesheet (only rtl.svg/rtl-dark.svg
    // icons exist, no actual RTL CSS) - see project notes. Turning this on
    // before that's solved will break the layout (missing CSS file).
    // Flip this to true once the RTL CSS is generated/added.
    'myRTLSupport' => true,
    'myRTLMode' => true,

    'hasCustomizer' => true,
    'showDropdownOnHover' => true,
    // پنل «Theme Customizer» قالب (انگلیسی و بی‌استفاده) پنهان است؛ تغییر روشن/تیره از منوی بالای صفحه کار می‌کند
    'displayCustomizer' => false,
    'contentLayout' => 'compact',
    'headerType' => 'fixed',
    'navbarType' => 'fixed',
    'menuFixed' => true,
    'menuCollapsed' => false,
    'footerFixed' => false,
    'menuFlipped' => false,
    'customizerControls' => [
      'rtl',
      'style',
      'headerType',
      'contentLayout',
      'layoutCollapsed',
      'showDropdownOnHover',
      'layoutNavbarOptions',
      'themes',
    ],
  ],
];
