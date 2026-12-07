(() => {
  if (!window.Chart) return;
  Chart.defaults.font.family = "'DM Sans', sans-serif";
  Chart.defaults.color = '#85859b';
  Chart.defaults.plugins.legend.labels.usePointStyle = true;
  const palette = ['#5147c7','#8279e8','#28a47a','#e49a46','#4e8bdc','#d76d89'];
  const prodi = window.dashboardChartData?.prodi || window.reportChartData?.prodi || [];
  const average = window.reportChartData?.average || [];
  const dashboardCanvas = document.getElementById('dashboardProdiChart');
  if (dashboardCanvas) new Chart(dashboardCanvas, {
    type: 'doughnut',
    data: { labels: prodi.map(x => x.prodi), datasets: [{ data: prodi.map(x => Number(x.jumlah_mahasiswa)), backgroundColor: palette, borderWidth: 5, borderColor: '#fff', hoverOffset: 8 }] },
    options: { responsive: true, maintainAspectRatio: false, cutout: '70%', plugins: { legend: { position: 'bottom', labels: { padding: 18, boxWidth: 8, font: { size: 10 } } } } }
  });
  const reportProdi = document.getElementById('reportProdiChart');
  if (reportProdi) new Chart(reportProdi, {
    type: 'bar', data: { labels: prodi.map(x => x.prodi), datasets: [{ label: 'Jumlah mahasiswa', data: prodi.map(x => Number(x.jumlah_mahasiswa)), backgroundColor: ['#5147c7','#a39df0'], borderRadius: 7, maxBarThickness: 44 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f0f0f6' } }, x: { grid: { display: false } } } }
  });
  const reportAverage = document.getElementById('reportAverageChart');
  if (reportAverage) new Chart(reportAverage, {
    type: 'bar', data: { labels: average.map(x => x.nama_mk), datasets: [{ label: 'Rata-rata', data: average.map(x => Number(x.rata_rata)), backgroundColor: '#746bd8', borderRadius: 5, maxBarThickness: 17 }] },
    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, max: 100, grid: { color: '#f0f0f6' } }, y: { grid: { display: false }, ticks: { font: { size: 9 } } } } }
  });
})();
