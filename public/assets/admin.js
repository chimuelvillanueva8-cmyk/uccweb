(() => {
  const toggle=document.querySelector('[data-admin-toggle]');
  const sidebar=document.querySelector('[data-admin-sidebar]');
  const scrim=document.querySelector('[data-admin-scrim]');
  const close=()=>{sidebar?.classList.remove('is-open');scrim?.classList.remove('is-open');};
  toggle?.addEventListener('click',()=>{sidebar?.classList.toggle('is-open');scrim?.classList.toggle('is-open');});
  scrim?.addEventListener('click',close);
  document.querySelectorAll('.side-link').forEach((link)=>{const path=new URL(link.href).pathname.replace(/\/$/,'')||'/';const current=location.pathname.replace(/\/$/,'')||'/';if(path===current||path!=='/'&&current.startsWith(path))link.setAttribute('aria-current','page');});
})();
