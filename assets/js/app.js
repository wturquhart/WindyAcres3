(() => {
  'use strict';

  // mobile nav
  const burger = document.querySelector('.burger');
  const mnav = document.getElementById('mobile-nav');
  if (burger && mnav) {
    burger.addEventListener('click', () => {
      const open = burger.getAttribute('aria-expanded') === 'true';
      burger.setAttribute('aria-expanded', String(!open));
      mnav.hidden = open;
    });
  }

  // smooth anchor jumps, closed menu first
  document.querySelectorAll('a[href*="#"]').forEach((a) => {
    a.addEventListener('click', () => {
      if (mnav) { mnav.hidden = true; burger?.setAttribute('aria-expanded', 'false'); }
    });
  });

  // gallery lightbox
  const lb = document.querySelector('.lightbox');
  if (lb) {
    const img = lb.querySelector('img');
    const cap = lb.querySelector('p');
    const closeBtn = lb.querySelector('.lb-close');

    const open = (fig) => {
      const src = fig.querySelector('img');
      img.src = src.src;
      img.alt = src.alt;
      cap.textContent = fig.querySelector('figcaption').textContent;
      lb.hidden = false;
      closeBtn.focus();
    };
    const close = () => { lb.hidden = true; };

    document.querySelectorAll('.g').forEach((fig) => {
      fig.addEventListener('click', () => open(fig));
      fig.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(fig); }
      });
    });

    closeBtn.addEventListener('click', close);
    lb.addEventListener('click', (e) => { if (e.target === lb) close(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !lb.hidden) close(); });
  }

  // client-side hints; the server re-checks everything
  document.querySelectorAll('form.form').forEach((form) => {
    form.addEventListener('submit', (e) => {
      let bad = null;
      form.querySelectorAll('[required]').forEach((input) => {
        const field = input.closest('.field');
        const msg = input.value.trim() === '' ? 'Required.' : '';
        field?.classList.toggle('bad', msg !== '');
        if (msg && !bad) bad = input;
      });
      if (bad) {
        e.preventDefault();
        bad.focus();
      }
    });

    form.addEventListener('input', (e) => {
      if (e.target.matches('input, textarea, select')) {
        e.target.closest('.field')?.classList.remove('bad');
      }
    });
  });
})();