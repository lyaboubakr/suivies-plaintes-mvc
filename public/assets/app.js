(function () {
  var toggle = document.querySelector('[data-menu-toggle]');
  var sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', function () {
      sidebar.classList.toggle('is-open');
    });
    document.addEventListener('click', function (event) {
      if (window.innerWidth <= 820 && sidebar.classList.contains('is-open')
          && !sidebar.contains(event.target) && !toggle.contains(event.target)) {
        sidebar.classList.remove('is-open');
      }
    });
  }

  Array.prototype.forEach.call(document.querySelectorAll('[data-dismiss]'), function (button) {
    button.addEventListener('click', function () {
      var alert = button.closest('.alert');
      if (alert) {
        alert.remove();
      }
    });
  });

  var printButton = document.querySelector('[data-print-report]');
  if (printButton) {
    printButton.addEventListener('click', function () {
      window.print();
    });
  }

  if (window.jrDashboard && window.Chart) {
    var teal = '#299d8f';
    var labels = {
      'En attente': '#e9bd56',
      'En cours de traitement': '#62a3da',
      'Escaladée': '#ed9e4d',
      'Résolue': '#56ae87',
      'Fermée / Rejetée': '#d77676'
    };
    var trendElement = document.getElementById('trendChart');
    if (trendElement) {
      var trend = window.jrDashboard.trend;
      new Chart(trendElement, {
        type: 'line',
        data: {
          labels: trend.map(function (row) { return row.period_key; }),
          datasets: [{
            label: 'Réclamations',
            data: trend.map(function (row) { return Number(row.amount); }),
            borderColor: teal,
            backgroundColor: 'rgba(41,157,143,.10)',
            fill: true,
            tension: .35,
            borderWidth: 2,
            pointRadius: 3,
            pointHoverRadius: 5,
            pointBackgroundColor: '#fff',
            pointBorderColor: teal
          }]
        },
        options: {
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            tooltip: { backgroundColor: '#20323a', padding: 10, displayColors: false }
          },
          scales: {
            x: { grid: { display: false }, border: { display: false }, ticks: { color: '#98a3ab', maxTicksLimit: 8, font: { size: 9 } } },
            y: { beginAtZero: true, grid: { color: '#f0f3f4' }, border: { display: false }, ticks: { precision: 0, color: '#98a3ab', font: { size: 9 } } }
          }
        }
      });
    }

    var statusElement = document.getElementById('statusChart');
    if (statusElement) {
      var statuses = window.jrDashboard.statuses;
      var statusNames = Object.keys(statuses);
      new Chart(statusElement, {
        type: 'doughnut',
        data: {
          labels: statusNames,
          datasets: [{
            data: statusNames.map(function (name) { return Number(statuses[name]); }),
            backgroundColor: statusNames.map(function (name) { return labels[name]; }),
            borderWidth: 0,
            hoverOffset: 4
          }]
        },
        options: { maintainAspectRatio: false, cutout: '72%', plugins: { legend: { display: false } } }
      });
    }

    var performanceElement = document.getElementById('performanceChart');
    if (performanceElement) {
      var agents = window.jrDashboard.performance;
      new Chart(performanceElement, {
        type: 'bar',
        data: {
          labels: agents.map(function (agent) { return agent.name; }),
          datasets: [{
            label: 'Tickets résolus',
            data: agents.map(function (agent) { return Number(agent.resolved_count || 0); }),
            backgroundColor: 'rgba(41,157,143,.78)',
            borderRadius: 4,
            maxBarThickness: 30
          }]
        },
        options: {
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: {
            x: { grid: { display: false }, border: { display: false }, ticks: { color: '#89959f', font: { size: 9 } } },
            y: { beginAtZero: true, grid: { color: '#f0f3f4' }, border: { display: false }, ticks: { precision: 0, color: '#89959f', font: { size: 9 } } }
          }
        }
      });
    }
  }

  var appShell = document.querySelector('.app-shell');
  if (appShell && document.querySelector('.topbar-alert')) {
    window.setInterval(function () {
      fetch('api/notifications', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (response) {
          if (!response.ok) {
            throw new Error('Impossible d’actualiser les alertes SLA.');
          }
          return response.json();
        })
        .then(function (data) {
          var badges = document.querySelectorAll('.topbar-alert i, .nav-count');
          Array.prototype.forEach.call(badges, function (badge) {
            badge.remove();
          });
          var links = document.querySelectorAll('.topbar-alert, .side-nav a[href="index.php?page=complaints"], .side-nav a[href="index.php?page=notifications"]');
          Array.prototype.forEach.call(links, function (link) {
            if (Number(data.count) > 0) {
              var badge = document.createElement('i');
              badge.textContent = String(data.count);
              if (link.classList.contains('topbar-alert')) {
                link.classList.add('has-alert');
              } else {
                badge.className = 'nav-count';
                link.appendChild(badge);
              }
            } else if (link.classList.contains('topbar-alert')) {
              link.classList.remove('has-alert');
            }
          });
        })
        .catch(function (error) {
          console.error(error);
        });
    }, 60000);
  }
})();
