(function () {
  'use strict';

  var config = window.vcDshConfig || {};

  function hasChart() {
    return typeof window.Chart === 'function';
  }

  function createTrendChart() {
    var canvas = document.getElementById('vcDshTrendChart');
    var trend = config.trend || {};

    if (!canvas || !hasChart()) {
      return;
    }

    var context = canvas.getContext('2d');
    var blueGradient = context.createLinearGradient(0, 0, 0, 220);
    var cyanGradient = context.createLinearGradient(0, 0, 0, 220);
    var greenGradient = context.createLinearGradient(0, 0, 0, 220);

    blueGradient.addColorStop(0, 'rgba(11, 77, 183, 0.28)');
    blueGradient.addColorStop(1, 'rgba(11, 77, 183, 0)');
    cyanGradient.addColorStop(0, 'rgba(22, 180, 255, 0.24)');
    cyanGradient.addColorStop(1, 'rgba(22, 180, 255, 0)');
    greenGradient.addColorStop(0, 'rgba(36, 195, 156, 0.2)');
    greenGradient.addColorStop(1, 'rgba(36, 195, 156, 0)');

    new Chart(context, {
      type: 'line',
      data: {
        labels: Array.isArray(trend.labels) ? trend.labels : [],
        datasets: [
          {
            label: 'Pageviews',
            data: Array.isArray(trend.pageviews) ? trend.pageviews : [],
            borderColor: '#0b4db7',
            backgroundColor: blueGradient,
            borderWidth: 3,
            fill: true,
            pointRadius: 0,
            pointHoverRadius: 4,
            lineTension: 0.35
          },
          {
            label: 'Visitors',
            data: Array.isArray(trend.visitors) ? trend.visitors : [],
            borderColor: '#16b4ff',
            backgroundColor: cyanGradient,
            borderWidth: 2.5,
            fill: false,
            pointRadius: 0,
            pointHoverRadius: 4,
            lineTension: 0.35
          },
          {
            label: 'Sessions',
            data: Array.isArray(trend.sessions) ? trend.sessions : [],
            borderColor: '#24c39c',
            backgroundColor: greenGradient,
            borderWidth: 2.5,
            fill: false,
            pointRadius: 0,
            pointHoverRadius: 4,
            lineTension: 0.35
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        legend: {
          display: true,
          position: 'bottom',
          labels: {
            boxWidth: 10,
            fontColor: '#52627c',
            fontFamily: 'inherit'
          }
        },
        layout: {
          padding: {
            top: 6,
            right: 4,
            left: 0,
            bottom: 0
          }
        },
        tooltips: {
          mode: 'index',
          intersect: false,
          backgroundColor: '#0d274f',
          titleFontFamily: 'inherit',
          bodyFontFamily: 'inherit',
          cornerRadius: 10
        },
        hover: {
          mode: 'nearest',
          intersect: false
        },
        scales: {
          xAxes: [
            {
              gridLines: {
                display: false
              },
              ticks: {
                fontColor: '#76849d'
              }
            }
          ],
          yAxes: [
            {
              gridLines: {
                color: 'rgba(16, 40, 74, 0.08)',
                drawBorder: false
              },
              ticks: {
                beginAtZero: true,
                fontColor: '#76849d',
                precision: 0
              }
            }
          ]
        },
        elements: {
          line: {
            tension: 0.35
          }
        }
      }
    });
  }

  function createDemandChart() {
    var canvas = document.getElementById('vcDshDemandChart');
    var demand = config.demand || {};
    var labels = Array.isArray(demand.labels) ? demand.labels.slice() : [];
    var values = Array.isArray(demand.values) ? demand.values.slice() : [];
    var colors = Array.isArray(demand.colors) ? demand.colors.slice() : [];
    var total = 0;
    var index;

    if (!canvas || !hasChart()) {
      return;
    }

    for (index = 0; index < values.length; index += 1) {
      total += Number(values[index] || 0);
    }

    if (!labels.length || total <= 0) {
      labels = ['No recent submissions'];
      values = [1];
      colors = ['rgba(114, 128, 153, 0.22)'];
    }

    new Chart(canvas.getContext('2d'), {
      type: 'doughnut',
      data: {
        labels: labels,
        datasets: [
          {
            data: values,
            backgroundColor: colors,
            borderWidth: 0,
            hoverBorderWidth: 0
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutoutPercentage: 70,
        legend: {
          display: false
        },
        tooltips: {
          backgroundColor: '#0d274f',
          titleFontFamily: 'inherit',
          bodyFontFamily: 'inherit',
          cornerRadius: 10
        }
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      createTrendChart();
      createDemandChart();
    });
    return;
  }

  createTrendChart();
  createDemandChart();
})();
