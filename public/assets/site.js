(() => {
  const path = window.location.pathname.replace(/\/$/, '') || '/';
  document.querySelectorAll('.navbar .nav-link').forEach((link) => {
    const href = new URL(link.href).pathname.replace(/\/$/, '') || '/';
    if (href === path || (href !== '/' && path.startsWith(href))) link.setAttribute('aria-current', 'page');
  });
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });
})();
