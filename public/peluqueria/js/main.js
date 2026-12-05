/* ==========================================================================
   STYLOS SALON UNISEX — Interactividad Landing Page
   ========================================================================== */

(() => {
  const SCHEDULE = {
    0: [],
    1: [],
    2: [['17:30', '20:30']],
    3: [['09:00', '12:00'], ['16:30', '20:30']],
    4: [['09:00', '12:00'], ['16:30', '20:30']],
    5: [['09:00', '12:00'], ['16:30', '20:30']],
    6: [['09:00', '12:00'], ['17:30', '20:30']]
  };

  const DAY_NAMES = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

  const header = document.getElementById('header');
  const onScroll = () => {
    if (!header) return;
    header.classList.toggle('scrolled', window.scrollY > 36);
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  const menuToggle = document.getElementById('menuToggle');
  const mainNav = document.getElementById('mainNav');

  if (menuToggle && mainNav) {
    menuToggle.addEventListener('click', () => {
      const isOpen = mainNav.classList.toggle('is-open');
      menuToggle.setAttribute('aria-expanded', String(isOpen));
    });

    mainNav.querySelectorAll('a').forEach((el) => {
      el.addEventListener('click', () => {
        mainNav.classList.remove('is-open');
        menuToggle.setAttribute('aria-expanded', 'false');
      });
    });
  }

  function getArgentinaNow() {
    const nowStr = new Date().toLocaleString('en-US', {
      timeZone: 'America/Argentina/Buenos_Aires'
    });
    return new Date(nowStr);
  }

  function toMinutes(hhmm) {
    const [h, m] = hhmm.split(':').map(Number);
    return h * 60 + m;
  }

  function updateOpenStatus() {
    const now = getArgentinaNow();
    const day = now.getDay();
    const mins = now.getHours() * 60 + now.getMinutes();
    const ranges = SCHEDULE[day] || [];

    const isOpen = ranges.some(([start, end]) => mins >= toMinutes(start) && mins < toMinutes(end));

    const statusDot = document.getElementById('statusDot');
    const statusText = document.getElementById('statusText');

    if (statusDot && statusText) {
      statusDot.classList.remove('status-dot--open', 'status-dot--closed');
      if (isOpen) {
        statusDot.classList.add('status-dot--open');
        statusText.textContent = `Abierto ahora · ${DAY_NAMES[day]} en Las Flores`;
      } else {
        statusDot.classList.add('status-dot--closed');
        const nextRange = ranges.find(([start]) => mins < toMinutes(start));
        if (nextRange) {
          statusText.textContent = `Cerrado ahora · Hoy abrimos a las ${nextRange[0]} hs`;
        } else {
          statusText.textContent = 'Cerrado ahora · Reservá tu próximo turno';
        }
      }
    }

    document.querySelectorAll('[data-day]').forEach((row) => {
      row.classList.toggle('is-today', Number(row.dataset.day) === day);
    });
  }

  updateOpenStatus();
})();
