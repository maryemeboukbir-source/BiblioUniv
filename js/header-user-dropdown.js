'use strict';
document.addEventListener('DOMContentLoaded', function () {
  var dropdown = document.getElementById('userDropdown');
  var toggle = document.getElementById('userDropdownToggle');
  if (!dropdown || !toggle) return;
  var menu = dropdown.querySelector('.dropdown-menu');
  toggle.addEventListener('click', function (e) {
    e.stopPropagation();
    var isActive = dropdown.classList.toggle('active');
    toggle.setAttribute('aria-expanded', isActive ? 'true' : 'false');
  });
  if (menu) {
    menu.addEventListener('click', function (e) {
      e.stopPropagation();
    });
  }
  document.addEventListener('click', function () {
    dropdown.classList.remove('active');
    toggle.setAttribute('aria-expanded', 'false');
  });
});
