'use strict';
document.addEventListener('DOMContentLoaded', function () {
  var ctx = document.getElementById('activityChart');
  if (!ctx || typeof Chart === 'undefined') return;
  var raw = ctx.getAttribute('data-chart-months');
  var data = [];
  try {
    data = raw ? JSON.parse(raw) : [];
  } catch (e) {
    return;
  }
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: ['Jan', 'Fev', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aou', 'Sep', 'Oct', 'Nov', 'Dec'],
      datasets: [{
        label: 'Emprunts',
        data: data,
        borderColor: '#C9A84C',
        backgroundColor: 'rgba(201,168,76,0.2)',
        tension: 0.35,
        fill: true
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { labels: { color: '#F0E6CC' } } },
      scales: {
        x: { ticks: { color: '#B09060' } },
        y: { ticks: { color: '#B09060' } }
      }
    }
  });
});
