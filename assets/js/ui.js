document.addEventListener('submit', (e) => {
  const m = e.target.dataset && e.target.dataset.confirm;
  if (m && !window.confirm(m)) e.preventDefault();
});
document.addEventListener('click', (e) => {
  if (e.target.closest('[data-print]')) window.print();
  const c = e.target.closest('button[data-confirm]');
  if (c && !window.confirm(c.dataset.confirm)) e.preventDefault();
});
const reload = document.querySelector('[data-reload]');
if (reload) {
  setInterval(() => {
    if (!document.activeElement.matches('input,select')) location.reload();
  }, Number(reload.dataset.reload));
}
if (document.body.hasAttribute('data-autoprint')) window.addEventListener('load', () => window.print());
