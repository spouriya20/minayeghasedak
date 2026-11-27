'use strict';
 
(function () {
  let labelColor;
 
  if (isDarkStyle) {
    labelColor = config.colors_dark.bodyColor;
  } else {
    labelColor = config.colors.bodyColor;
  }
 
  // Weekly sales with bg swiper loop and autoplay
  // --------------------------------------------------------------------
  const swiperWithBgPagination = document.querySelector('#swiper-weekly-sales-with-bg');
  if (swiperWithBgPagination) {
    new Swiper(swiperWithBgPagination, {
      loop: true,
      autoplay: {
        delay: 2500,
        disableOnInteraction: false
      },
      pagination: {
        clickable: true,
        el: '.swiper-pagination'
      }
    });
  }
 
  // Sales This Month (داده‌ی واقعی از data-labels / data-series)
  // --------------------------------------------------------------------
  const saleThisMonthChartEl = document.querySelector('#saleThisMonth');
 
  if (saleThisMonthChartEl) {
    const monthLabels = JSON.parse(saleThisMonthChartEl.dataset.labels || '[]');
    const monthSeries = JSON.parse(saleThisMonthChartEl.dataset.series || '[]');
 
    const saleThisMonthChartConfig = {
      chart: {
        height: 97,
        type: 'line',
        parentHeightOffset: 0,
        toolbar: { show: false },
        dropShadow: {
          top: 14,
          blur: 4,
          left: 0,
          enabled: true,
          opacity: 0.12,
          color: config.colors.primary
        }
      },
      tooltip: { enabled: true },
      grid: {
        xaxis: { lines: { show: false } },
        yaxis: { lines: { show: false } },
        padding: {
          top: -12,
          left: -2,
          right: 8,
          bottom: -10
        }
      },
      colors: [config.colors.primary],
      stroke: {
        width: 5,
        lineCap: 'round'
      },
      series: [
        {
          name: 'فروش',
          data: monthSeries
        }
      ],
      xaxis: {
        categories: monthLabels,
        labels: { show: false },
        axisTicks: { show: false },
        axisBorder: { show: false }
      },
      yaxis: {
        min: 0,
        labels: { show: false }
      }
    };
 
    const saleThisMonthChart = new ApexCharts(saleThisMonthChartEl, saleThisMonthChartConfig);
    saleThisMonthChart.render();
  }
 
  // Total Impression & Order Chart
  // --------------------------------------------------------------------
  function orderImpressionRadialBar(color, value, icon) {
    return {
      chart: {
        height: 97,
        type: 'radialBar',
        sparkline: {
          enabled: true
        }
      },
      plotOptions: {
        radialBar: {
          hollow: {
            size: '52%',
            image: icon,
            imageWidth: 18,
            imageHeight: 18,
            imageClipped: false
          },
          dataLabels: {
            name: { show: false },
            value: { show: false }
          },
          track: {
            background: config.colors_label.secondary
          }
        }
      },
      states: {
        hover: { filter: { type: 'none' } },
        active: { filter: { type: 'none' } }
      },
      stroke: { lineCap: 'round' },
      colors: [color],
      grid: {
        padding: { bottom: 0 }
      },
      series: [value],
      labels: ['Progress'],
      responsive: [
        { breakpoint: 1400, options: { chart: { height: 100 } } },
        { breakpoint: 1380, options: { chart: { height: 96 } } },
        { breakpoint: 1354, options: { chart: { height: 93 } } },
        { breakpoint: 1336, options: { chart: { height: 88 } } },
        { breakpoint: 1286, options: { chart: { height: 84 } } },
        { breakpoint: 1258, options: { chart: { height: 80 } } },
        { breakpoint: 1200, options: { chart: { height: 98 } } }
      ]
    };
  }
 
  const chartProgressList = document.querySelectorAll('.chart-progress');
  if (chartProgressList) {
    chartProgressList.forEach(function (chartProgressEl) {
      const color = config.colors[chartProgressEl.dataset.color],
        series = chartProgressEl.dataset.series,
        icon = chartProgressEl.dataset.icon;
      const optionsBundle = orderImpressionRadialBar(color, series, icon);
      const chart = new ApexCharts(chartProgressEl, optionsBundle);
      chart.render();
    });
  }
 
  // Marketing and sales swiper loop and autoplay
  // --------------------------------------------------------------------
  const swiperMarketingPagination = document.querySelector('#swiper-marketing-sales');
  if (swiperMarketingPagination) {
    new Swiper(swiperMarketingPagination, {
      loop: true,
      autoplay: {
        delay: 2500,
        disableOnInteraction: false
      },
      pagination: {
        clickable: true,
        el: '.swiper-pagination'
      }
    });
  }
 
  // Visits By Day Bar Chart (داده‌ی واقعی از data-labels / data-series)
  // --------------------------------------------------------------------
  const visitsByDayChartEl = document.querySelector('#visitsByDayChart');
 
  if (visitsByDayChartEl) {
    const dayLabels = JSON.parse(visitsByDayChartEl.dataset.labels || '[]');
    const daySeries = JSON.parse(visitsByDayChartEl.dataset.series || '[]');
 
    const visitsByDayChartConfig = {
      chart: {
        height: 328,
        type: 'bar',
        parentHeightOffset: 0,
        toolbar: { show: false }
      },
      plotOptions: {
        bar: {
          borderRadius: 10,
          distributed: true,
          columnWidth: '55%',
          endingShape: 'rounded',
          startingShape: 'rounded'
        }
      },
      series: [
        {
          data: daySeries
        }
      ],
      tooltip: { enabled: true },
      legend: { show: false },
      dataLabels: { enabled: false },
      colors: [
        config.colors_label.primary,
        config.colors.primary,
        config.colors_label.primary,
        config.colors.primary,
        config.colors.primary,
        config.colors_label.primary,
        config.colors_label.primary
      ],
      grid: {
        show: false,
        padding: {
          top: -15,
          left: -7,
          right: -4
        }
      },
      states: {
        hover: { filter: { type: 'none' } },
        active: { filter: { type: 'none' } }
      },
      xaxis: {
        axisTicks: { show: false },
        axisBorder: { show: false },
        categories: dayLabels,
        labels: {
          style: { colors: labelColor }
        }
      },
      yaxis: { show: false },
      responsive: [
        { breakpoint: 1240, options: { chart: { height: 307 } } },
        { breakpoint: 1200, options: { chart: { height: 327 } } },
        {
          breakpoint: 992,
          options: {
            chart: { height: 250 },
            plotOptions: { bar: { columnWidth: '35%' } }
          }
        },
        { breakpoint: 577, options: { plotOptions: { bar: { columnWidth: '45%' } } } },
        { breakpoint: 477, options: { plotOptions: { bar: { columnWidth: '50%' } } } }
      ]
    };
 
    const visitsByDayChart = new ApexCharts(visitsByDayChartEl, visitsByDayChartConfig);
    visitsByDayChart.render();
  }
})();