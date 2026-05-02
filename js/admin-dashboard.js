'use strict';
document.addEventListener('DOMContentLoaded', function () {
  var ctx = document.getElementById('empruntsChart');
  if (!ctx || typeof Chart === 'undefined') return;
  var pending = parseInt(ctx.getAttribute('data-pending') || '0', 10);
  var cours = parseInt(ctx.getAttribute('data-cours') || '0', 10);
  new Chart(ctx, {
    type: 'pie',
    data: {
      labels: ['Non validé', 'En cours'],
      datasets: [{
        data: [pending, cours],
        backgroundColor: ['#c9a84c', '#72c28a'],
        borderColor: ['#1c1610', '#1c1610'],
        borderWidth: 2
      }]
    },
    options: {
      plugins: {
        legend: {
          display: true,
          labels: { color: '#efe2cd' }
        },
        tooltip: {
          callbacks: {
            label: function (context) {
              var total = context.dataset.data.reduce(function (sum, value) {
                return sum + value;
              }, 0);
              var current = context.raw || 0;
              var percent = total > 0 ? ((current / total) * 100).toFixed(1) : 0;
              return context.label + ': ' + current + ' (' + percent + '%)';
            }
          }
        }
      }
    }
  });
});
