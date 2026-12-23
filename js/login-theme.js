(function () {
  var key = 'shuto-budget-theme';
  var saved;
  try {
    saved = localStorage.getItem(key);
    if (saved !== 'dark' && saved !== 'light') {
      var legacy = localStorage.getItem('wes-login-theme');
      if (legacy === 'dark' || legacy === 'light') {
        saved = legacy;
        localStorage.setItem(key, legacy);
      }
    }
  } catch (_) {}
  var query = window.matchMedia('(prefers-color-scheme: dark)');
  document.documentElement.dataset.theme = saved === 'dark' || saved === 'light' ? saved : (query.matches ? 'dark' : 'light');
  document.addEventListener('DOMContentLoaded', function () {
    var button = document.getElementById('loginThemeToggle');
    if (!button) return;
    function update() {
      var dark = document.documentElement.dataset.theme === 'dark';
      button.setAttribute('aria-pressed', String(dark));
      button.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
      button.querySelector('.theme-label').textContent = dark ? 'Light mode' : 'Dark mode';
      button.querySelector('.theme-icon').textContent = dark ? '☀' : '☾';
    }
    window.addEventListener('storage', function (event) {
      if (event.key !== key || (event.newValue !== 'dark' && event.newValue !== 'light')) return;
      document.documentElement.dataset.theme = event.newValue;
      update();
    });
    button.addEventListener('click', function () {
      var next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
      document.documentElement.dataset.theme = next;
      try { localStorage.setItem(key, next); } catch (_) {}
      update();
    });
    update();
  });
})();