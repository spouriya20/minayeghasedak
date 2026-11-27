// AOS Initialization animation on scroll
$(document).ready(function () {
  // Manage Animation
  let isAnimating = false;
  let faqAnimating = false;
 
  // Responsive Menu
  // Open menu
  $("#openMenu").on("click", function () {
    $("#overlay").removeClass("hidden");
 
    // Activate transition with a slight delay
    setTimeout(() => {
      $("#overlay").removeClass("opacity-0").addClass("opacity-100");
      $("#sidebar").removeClass("translate-x-full").addClass("translate-x-0");
    }, 10);
 
    // Generic function to close menu
    function closeMenu() {
      $("#sidebar").removeClass("translate-x-0").addClass("translate-x-full");
      $("#overlay").removeClass("opacity-100").addClass("opacity-0");
 
      // Hide after animation ends
      setTimeout(() => {
        $("#overlay").addClass("hidden");
      }, 500);
    }
 
    // Close menu by button click or clicking the overlay
    $("#closeMenu, #closeMenuBottom, #overlay").on("click", function (e) {
      if (
        e.target.id === "overlay" ||
        e.target.id === "closeMenu" ||
        e.target.id === "closeMenuBottom" ||
        $(e.target).closest("#closeMenu").length
      ) {
        closeMenu();
      }
    });
  });
 
  // Menu Account Drop
  $("#open-account").on("mouseover", function () {
    $("#header-account-drop").addClass("active");
    $(this).addClass("active");
  });
 
  $("#account-content").on("mouseleave", function () {
    $("#header-account-drop").removeClass("active");
    $("#open-account").removeClass("active");
  });
 
  // Menu Search Drop
  $("#open-search-drop").on("focusin", function () {
    $("#search-drop-content").addClass("active");
  });
 
  $("#open-search-drop").on("focusout", function () {
    setTimeout(function () {
        $("#search-drop-content").removeClass("active");
    }, 150);
  });
 
  // Mega Menu
  $("#open-megamenu").on("mouseover", function () {
    $("#megamenu-content").addClass("active");
    $(".header-layout .header-bottom .menu-item-layout .menu-item.menu-category-list").addClass("active");
    $(".header-layout  .header-bottom  .menu-item-layout  .menu-item.menu-category-list i").addClass("active");
  });
 
  $("#open-megamenu").on("mouseleave", function () {
    $("#megamenu-content").removeClass("active");
    $(".header-layout .header-bottom .menu-item-layout .menu-item.menu-category-list").removeClass("active");
    $(".header-layout .header-bottom .menu-item-layout .menu-item.menu-category-list i").removeClass("active");
  });
 
  // Menu Cart Canvas
  $("#open-cart").on("click", function () {
    $("#cart-canvas").addClass("active");
    $("#cart-overlay").addClass("active");
  });
 
  $("#open-cart-mobile").on("click", function () {
    $("#cart-canvas").addClass("active");
    $("#cart-overlay").addClass("active");
  });
 
  $("#cart-overlay").on("click", function () {
    $("#cart-canvas").removeClass("active");
    $("#cart-overlay").removeClass("active");
  });
 
  $("#close-cart-canvas").on("click", function () {
    $("#cart-canvas").removeClass("active");
    $("#cart-overlay").removeClass("active");
  });
 
  // Mobile Menu Canvas
  $("#open-menu-mobile").on("click", function () {
    $(".mobile-header-canvas").addClass("active");
    $("#cart-overlay").addClass("active");
  });
 
  $("#cart-overlay").on("click", function () {
    $(".mobile-header-canvas").removeClass("active");
    $("#cart-overlay").removeClass("active");
  });
 
    // Menu Accordion
  if (!isAnimating) {
    isAnimating = true;
    $('.accordion-btn').on('click', function () {
      const content = $(this).closest('.accordion-item').find('.accordion-content');
      const icon = $(this).closest('.accordion-item').find('.icon i');
 
      $(this).toggleClass('active');
 
      if (icon.hasClass('ri-arrow-down-s-line')) {
        icon.removeClass('ri-arrow-down-s-line').addClass('ri-arrow-up-s-line');
      } else {
        icon.removeClass('ri-arrow-up-s-line').addClass('ri-arrow-down-s-line');
      }
 
      // Close all other open items first (as discussed before)
      $('.accordion-item').not($(this).closest('.accordion-item')).find('.accordion-btn').removeClass('active');
      $('.accordion-item').not($(this).closest('.accordion-item')).find('.accordion-content').slideUp(500);
      $('.accordion-item').not($(this).closest('.accordion-item')).find('.icon i').removeClass('ri-arrow-up-s-line').addClass('ri-arrow-down-s-line');
 
 
      content.slideToggle(500, function () {
        isAnimating = false;
      });
 
    });
  }
 
  // Dashboard Menu
  $("#open-dashboard-menu").on("click", function () {
    $("#dashboard-overlay").css({
      "opacity": 1,
      "display": "block"
    });
 
    setTimeout(() => {
      $("#dashboard-menu").css("transform", "translateX(0)");
    }, 10);
 
    function closeMenu() {
      $("#dashboard-menu").css("transform", "translateX(100%)");
 
      $("#dashboard-overlay").css("opacity", 0);
 
      setTimeout(() => {
        $("#dashboard-overlay").css("display", "none");
      }, 500);
    }
 
    // Close menu by clicking the overlay or specific close buttons
    $("#dashboard-overlay, #closeMenu, #closeMenuBottom").on("click", function (e) {
      // Check if the click was directly on the overlay or on a close button
      // Ensure we don't close if clicking inside the dashboard menu itself (unless it's a close button)
      if (
        e.target.id === "dashboard-overlay" || // Clicked directly on the overlay
        e.target.id === "closeMenu" ||       // Clicked on closeMenu button
        e.target.id === "closeMenuBottom" ||   // Clicked on closeMenuBottom button
        $(e.target).closest("#closeMenu").length || // Clicked on an element inside closeMenu
        $(e.target).closest("#closeMenuBottom").length // Clicked on an element inside closeMenuBottom
      ) {
        closeMenu();
      }
    });
  });
 
  // Register Page Password Input
  $('.input-group #show-password').on('click', function () {
    const passwordInput = $('#password');
 
    const type = passwordInput.attr('type') === 'password' ? 'text' : 'password';
    passwordInput.attr('type', type);
 
    $(this).toggleClass('ri-eye-fill ri-eye-off-fill');
  });
 
  // Faq Accordion
  if (!faqAnimating) {
    faqAnimating = true;
    $('.faq-btn').on('click', function () {
      const content = $(this).closest('.faq-item').find('.faq-content');
      const icon = $(this).closest('.faq-item').find('.icon i');
 
      $(this).toggleClass('active');
 
      if (icon.hasClass('ri-arrow-down-s-line')) {
        icon.removeClass('ri-arrow-down-s-line').addClass('ri-arrow-up-s-line');
      } else {
        icon.removeClass('ri-arrow-up-s-line').addClass('ri-arrow-down-s-line');
      }
 
      // Close all other open items first (as discussed before)
      $('.faq-item').not($(this).closest('.faq-item')).find('.faq-btn').removeClass('active');
      $('.faq-item').not($(this).closest('.faq-item')).find('.faq-content').slideUp(500);
      $('.faq-item').not($(this).closest('.faq-item')).find('.icon i').removeClass('ri-arrow-up-s-line').addClass('ri-arrow-down-s-line');
 
 
      content.slideToggle(500, function () {
        faqAnimating = false;
      });
 
    });
  }
 
 
  // Shop Accordion
  let shop_accordion_animation = false;
  $('.shop-sidebar-btn').on('click', function () {
    const content = $(this).closest('.shop-sidebar-item').find('.shop-sidebar-content');
    const icon = $(this).closest('.shop-sidebar-item').find('.shop-filter-icon');
    const btn = $(this).closest('.shop-sidebar-item').find('.shop-sidebar-btn');
 
    if (!shop_accordion_animation) {
      shop_accordion_animation = true;
 
      btn.toggleClass('shop-sidebar-btn-active');
 
      if (icon.hasClass('ri-arrow-down-s-line')) {
        icon.removeClass('ri-arrow-down-s-line').addClass('ri-arrow-up-s-line');
      } else {
        icon.removeClass('ri-arrow-up-s-line').addClass('ri-arrow-down-s-line');
      }
 
      content.slideToggle(500, function () {
        shop_accordion_animation = false;
      });
    }
  });
 
  // Price Range Input
  document.querySelectorAll('.price-slider-container').forEach(container => {
 
    const slider1 = container.querySelector(".slider-1");
    const slider2 = container.querySelector(".slider-2");
    const range1 = container.querySelector(".range1");
    const range2 = container.querySelector(".range2");
    const progress = container.querySelector(".progress");
 
    const currencySymbol = 'تومان';
    const minValue = 0;
    const maxValue = 10000000;
    const stepValue = 100000;
 
    slider1.min = minValue;
    slider1.max = maxValue;
    slider1.step = stepValue;
 
    slider2.min = minValue;
    slider2.max = maxValue;
    slider2.step = stepValue;
 
    function formatCurrency(value) {
      return parseInt(value).toLocaleString('fa-IR') + ' ' + currencySymbol;
    }
 
    function updateSliders() {
      let val1 = parseInt(slider1.value);
      let val2 = parseInt(slider2.value);
 
      if (val1 > val2) [val1, val2] = [val2, val1];
 
      slider1.value = val1;
      slider2.value = val2;
 
      range1.innerText = formatCurrency(val1);
      range2.innerText = formatCurrency(val2);
 
      const range = maxValue - minValue;
      const percent1 = ((val1 - minValue) / range) * 100;
      const percent2 = ((val2 - minValue) / range) * 100;
 
      progress.style.left = percent1 + "%";
      progress.style.width = (percent2 - percent1) + "%";
    }
 
    updateSliders();
 
    slider1.addEventListener("input", updateSliders);
    slider2.addEventListener("input", updateSliders);
 
  });
 
  // Shop Filter Mobile Display
 
  // کلیک روی دکمه فیلتر موبایل
  $('.filter-mobile-btn').on('click', function () {
    $('.mobile-filter-list, .shop-overlay').toggleClass('open');
 
    if ($('.mobile-filter-list').hasClass('open')) {
      $('.mobile-filter-list').css('height', '80vh');
    } else {
      $('.mobile-filter-list').css('height', 'fit-content');
    }
 
  });
 
  $('.shop-overlay').on('click', function () {
    $('.mobile-filter-list, .shop-overlay').removeClass('open');
 
    $('.mobile-filter-list').css('height', 'fit-content');
  });
 
  // Product Detail Swiper
  const thumbsSwiper = new Swiper(".thumbsSwiper", {
    spaceBetween: 20,
    slidesPerView: 4,
    freeMode: true,
    watchSlidesProgress: true,
  });
 
  const galleySwiper = new Swiper(".galleySwiper", {
    spaceBetween: 20,
    thumbs: {
      swiper: thumbsSwiper,
    },
    loop: true,
    autoplay: {
      delay: 5000,
      disableOnInteraction: false,
    },
  });
 
  // Product Tabs
  $('.tabs-btn-layout').on('click', 'button', function () {
    $('.tabs-btn-layout button').removeClass('active');
    $(this).addClass('active');
 
    $('.tabs-content-layout .item').removeClass('active');
    $('.tabs-content-layout .' + $(this).data('tab')).addClass('active');
  });
 
 
  // Stars Ratings
  $(function () {
    let selectedRating = 0;
 
    const $stars = $('.star');
 
    function setStars(count) {
      $stars.each(function () {
        const v = parseInt($(this).attr('data-value'), 10);
        // چون direction: rtl داریم، برای پر شدن از "کم تا زیاد" باید مطابق آرایه پیش برویم
        $(this).toggleClass('filled', v <= count);
      });
    }
 
    // Preview روی هاور
    $stars.on('mouseenter', function () {
      const value = parseInt($(this).attr('data-value'), 10);
      setStars(value);
    });
 
    // وقتی موس میره بیرون، برگرد به امتیاز نهایی
    $('#starRating').on('mouseleave', function () {
      setStars(selectedRating);
    });
 
    // کلیک = ذخیره نهایی
    $stars.on('click', function () {
      selectedRating = parseInt($(this).attr('data-value'), 10);
      setStars(selectedRating);
      $('#current-rating').text(selectedRating);
    });
  });
 
  // Product Swiper
  document.querySelectorAll(".product-swiper").forEach((el) => {
    new Swiper(el, {
      spaceBetween: 20,
      slidesPerView: 1,
      loop: true,
      breakpoints: {
        550: { slidesPerView: 2 },
        992: { slidesPerView: 3 },
        1200: { slidesPerView: 4 },
      },
      autoplay: {
        delay: 5000,
        disableOnInteraction: false,
      },
    });
  });
 
  // Hero Section
  const heroSlider = new Swiper(".hero-slider", {
    spaceBetween: 20,
    slidesPerView: 1,
    loop: true,
    autoplay: {
      delay: 5000,
      disableOnInteraction: false,
    },
    navigation: {
      nextEl: ".hero-slider-next",
      prevEl: ".hero-slider-prev",
    },
  });
 
 
  // Hero Section Counter
  const counters = document.querySelectorAll(".counter");
  // const hasRun = false; // این متغیر سراسری دیگر مناسب نیست
 
  const startCounting = (el) => {
    const target = +el.getAttribute("data-target");
    const duration = 2500; // می توانید این را هم برای هر شمارنده تنظیم کنید
    const frameRate = 30;
    const totalFrames = Math.round(duration / (1000 / frameRate));
    let frame = 0;
 
    const counterInterval = setInterval(() => {
      frame++;
      const progress = frame / totalFrames;
      const current = Math.floor(target * progress);
      if (frame >= totalFrames) {
        clearInterval(counterInterval);
        el.textContent = target;
      } else {
        el.textContent = current;
      }
    }, 1000 / frameRate);
  };
 
  const counterContainers = document.querySelectorAll(".counter-container");
 
  counterContainers.forEach(section => {
    const observer = new IntersectionObserver(
      (entries) => {
        // entries شامل تمام بخش هایی است که observer رصد میکند
        // در اینجا ما فقط یک بخش را رصد میکنیم، پس entries[0] کافیست
        // اما چون هر observer برای یک section است، می توانیم اینطور بنویسیم:
        const entry = entries[0];
        if (entry.isIntersecting) {
          // یافتن شمارنده های مربوط به این section
          const sectionCounters = section.querySelectorAll(".counter");
          sectionCounters.forEach(counter => {
            // بررسی کنید آیا شمارنده قبلا شمارش شده است یا نه
            // می توانیم یک attribute اضافه کنیم برای این منظور
            if (!counter.dataset.counted) {
              startCounting(counter);
              counter.dataset.counted = "true"; // علامت گذاری به عنوان شمارش شده
            }
          });
          // بعد از شمارش، می توانیم observer را unobserve کنیم اگر نمیخواهیم دوباره اجرا شود
          // observer.unobserve(section);
        }
      },
      { threshold: 0.3 }
    );
    observer.observe(section);
  });
 
 
 
  // Category Slider
  const categorySlider = new Swiper(".category-slider", {
    spaceBetween: 20,
    slidesPerView: 1,
    loop: true,
    breakpoints: {
      600: { slidesPerView: 2 },
      992: { slidesPerView: 3 },
      1200: { slidesPerView: 4 },
    },
    autoplay: {
      delay: 5000,
      disableOnInteraction: false,
    },
  });
 
 
  // Special Swiper
  const SpecialSwiper = new Swiper(".special-swiper", {
    spaceBetween: 20,
    slidesPerView: 1,
    loop: true,
    breakpoints: {
      500: { slidesPerView: 1 },
      900: { slidesPerView: 2 },
      1200: { slidesPerView: 3 },
    },
    autoplay: {
      delay: 5000,
      disableOnInteraction: false,
    },
  });
 
 
  // Special Offer Time Counter
  function startCountdown() {
    const minutesEl = document.querySelector('.time-left-layout .minutes span');
    const hoursEl = document.querySelector('.time-left-layout .hours span');
    const daysEl = document.querySelector('.time-left-layout .days span');
 
    // این تابع روی همه‌ی صفحات اجرا می‌شه، ولی این المان‌ها فقط توی
    // صفحه‌ی اصلی وجود دارن. اگه نبودن (مثلاً توی فروشگاه)، اصلاً
    // شمارنده رو شروع نکن — وگرنه هر ثانیه روی null خطا می‌داد.
    if (!minutesEl || !hoursEl || !daysEl) {
      return;
    }
 
    let totalSeconds = 365 * 24 * 60 * 60;
 
    const interval = setInterval(() => {
      if (totalSeconds <= 0) {
        clearInterval(interval);
        minutesEl.textContent = '00';
        hoursEl.textContent = '00';
        daysEl.textContent = '00';
        return;
      }
 
      const days = Math.floor(totalSeconds / (60 * 60 * 24));
      const hours = Math.floor((totalSeconds % (60 * 60 * 24)) / (60 * 60));
      const minutes = Math.floor((totalSeconds % (60 * 60)) / 60);
 
      daysEl.textContent = String(days).padStart(2, '0');
      hoursEl.textContent = String(hours).padStart(2, '0');
      minutesEl.textContent = String(minutes).padStart(2, '0');
 
      totalSeconds--;
    }, 1000);
  }
  startCountdown();
 
 
  // Blog Swiper
  const blogSwiper = new Swiper(".blog-swiper", {
    spaceBetween: 20,
    slidesPerView: 1,
    loop: true,
    breakpoints: {
      550: { slidesPerView: 2 },
      992: { slidesPerView: 3 },
      1200: { slidesPerView: 4 },
    },
    autoplay: {
      delay: 5000,
      disableOnInteraction: false,
    },
  });
 
});
 
// Limited Text 
function limitTextByClass(className, count) {
  const elements = document.getElementsByClassName(className);
 
  // اگر هیچ عنصری با این کلاس پیدا نشد، ادامه نده
  if (!elements || elements.length === 0) {
    return;
  }
 
  // روی تمام عناصری که این کلاس رو دارن حلقه بزن
  for (let i = 0; i < elements.length; i++) {
    const el = elements[i];
    const fullText = el.textContent.trim();
 
    if (fullText.length > count) {
      el.textContent = fullText.substring(0, count) + "...";
    } else {
      el.textContent = fullText;
    }
  }
}
 
$(document).ready(function () {
  function activateTab(tabId) {
    $('.content').hide();
    $('.tab-btn').removeClass("active");
    $('#' + tabId).show();
    $('.tab-btn[data-tab="' + tabId + '"]').addClass("active");
  }
  var firstActiveTab = $('.tab-btn.active').data('tab');
  if (firstActiveTab) {
    activateTab(firstActiveTab);
  } else {
    activateTab('tab1');
  }
 
  $(".tab-btn").on('mouseover', function () {
    var tabId = $(this).data('tab');
    activateTab(tabId);
  });
});
 
$(document).ready(function () {
  $('.canvas-header-tabs-layout button').on('click', function () {
    var targetContentId = $(this).data('tab');
    $('.canvas-header-tabs-layout button').removeClass('active');
    $(this).addClass('active');
    $('.canvas-header-content .canvas-header-self-content').removeClass('active');
    $('#' + targetContentId).addClass('active');
  });
});
 
// --- فیلتر دسته‌بندی تودرتوی صفحه shop ---
document.querySelectorAll('.shop-cat-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var childrenId = btn.getAttribute('aria-controls');
        var children = document.getElementById(childrenId);
        var isOpen = children.classList.toggle('open');
        btn.classList.toggle('open', isOpen);
        btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
});
 