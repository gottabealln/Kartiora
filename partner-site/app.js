(() => {
  const burger = document.getElementById('bg');
  const drawer = document.getElementById('mn');
  if (burger && drawer) {
    burger.addEventListener('click', () => {
      const open = drawer.classList.toggle('open');
      burger.setAttribute('aria-expanded', String(open));
    });
    drawer.addEventListener('click', (e) => {
      if (e.target.tagName === 'A') {
        drawer.classList.remove('open');
        burger.setAttribute('aria-expanded', 'false');
      }
    });
  }

  const form = document.getElementById('f');
  if (form) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const d = new FormData(form);
      const n = new Date();
      const ref = 'KCP-' + n.getFullYear() + String(n.getMonth() + 1).padStart(2, '0') + String(n.getDate()).padStart(2, '0') + '-' + Math.floor(1000 + Math.random() * 9000);
      document.getElementById('nm').textContent = d.get('name');
      document.getElementById('em').textContent = d.get('email');
      document.getElementById('ref').textContent = ref;
      form.style.display = 'none';
      const ok = document.getElementById('ok');
      ok.style.display = 'block';
      ok.focus();
    });
  }
})();
