/* ==========================================================================
   STYLOS SALON UNISEX — Lógica de la vista reservar.php (Grilla 20 min)
   ========================================================================== */

(() => {
  const WHATSAPP_NUMBER = '5492244425227';
  const DAY_NAMES = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

  function getArgentinaISO(offsetDays = 0) {
    const nowStr = new Date().toLocaleString('en-US', {
      timeZone: 'America/Argentina/Buenos_Aires'
    });
    const d = new Date(nowStr);
    d.setDate(d.getDate() + offsetDays);
    const yyyy = d.getFullYear();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
  }

  function formatDateHuman(isoDate) {
    if (!isoDate) return '';
    const [y, m, d] = isoDate.split('-');
    return `${d}/${m}/${y}`;
  }

  const form = document.getElementById('bookingForm');
  const dateInput = document.getElementById('bookingDate');
  const timeInput = document.getElementById('bookingTime');
  const nameInput = document.getElementById('bookingName');
  const phoneInput = document.getElementById('bookingPhone');
  const notesInput = document.getElementById('bookingNotes');
  const feedbackEl = document.getElementById('bookingFeedback');
  const submitBtn = document.getElementById('bookingSubmitBtn');
  const dayHintEl = document.getElementById('dayScheduleHint');
  const slotsGridEl = document.getElementById('slotsGrid');
  const quickDayBtns = document.querySelectorAll('[data-quick-day]');
  const durationBtns = document.querySelectorAll('[data-duration]');
  const asideScheduleList = document.getElementById('asideScheduleList');

  const successModal = document.getElementById('successModal');
  const summaryEl = document.getElementById('bookingSummary');
  const waLinkEl = document.getElementById('bookingWaLink');

  const hoyISO = getArgentinaISO(0);
  const mananaISO = getArgentinaISO(1);

  let selectedDuration = 20;
  let selectedLabel = 'Corte (20 min)';
  let selectedHora = '';

  if (dateInput) {
    dateInput.min = hoyISO;
    dateInput.value = hoyISO;
  }

  function syncQuickButtons(isoDate) {
    quickDayBtns.forEach((btn) => {
      const target = btn.dataset.quickDay === 'hoy' ? hoyISO : mananaISO;
      btn.classList.toggle('is-active', isoDate === target);
    });
  }

  async function loadAsideSchedule() {
    if (!asideScheduleList) return;
    try {
      const res = await fetch('api/admin_horarios.php');
      const data = await res.json();
      if (!res.ok || !data.ok || !Array.isArray(data.horarios)) return;

      // Mostrar Lunes (1) a Domingo (0)
      const orden = [1, 2, 3, 4, 5, 6, 0];
      const byDay = {};
      data.horarios.forEach((h) => {
        byDay[Number(h.dia_semana)] = h;
      });

      asideScheduleList.innerHTML = orden
        .map((dia) => {
          const h = byDay[dia];
          if (!h || !Number(h.abierto)) {
            return `<li><span>${DAY_NAMES[dia]}</span><span class="is-closed">Cerrado</span></li>`;
          }
          const tramos = [];
          if (h.manana_inicio && h.manana_fin) tramos.push(`${h.manana_inicio} – ${h.manana_fin}`);
          if (h.tarde_inicio && h.tarde_fin) tramos.push(`${h.tarde_inicio} – ${h.tarde_fin}`);
          const texto = tramos.length > 0 ? tramos.join(' · ') : 'Cerrado';
          return `<li><span>${DAY_NAMES[dia]}</span><span>${texto}</span></li>`;
        })
        .join('');
    } catch {
      // Silencioso si no responde
    }
  }

  async function loadAvailability() {
    if (!slotsGridEl || !dateInput) return;
    const fecha = dateInput.value;
    selectedHora = '';
    if (timeInput) timeInput.value = '';

    slotsGridEl.innerHTML = '<div class="slots-empty">Cargando horarios...</div>';
    if (dayHintEl) {
      dayHintEl.textContent = '';
      dayHintEl.classList.remove('is-closed');
    }

    try {
      const params = new URLSearchParams({
        fecha,
        duracion: String(selectedDuration)
      });
      const res = await fetch(`api/disponibilidad.php?${params.toString()}`);
      const data = await res.json();

      if (!res.ok || !data.ok) {
        slotsGridEl.innerHTML = `<div class="slots-empty">${data.error || 'No se pudieron cargar los horarios.'}</div>`;
        return;
      }

      if (!data.abierto) {
        if (dayHintEl) {
          dayHintEl.textContent = data.motivo || 'El salón permanece cerrado ese día.';
          dayHintEl.classList.add('is-closed');
        }
        slotsGridEl.innerHTML = `<div class="slots-empty">${data.motivo || 'El salón permanece cerrado ese día.'}</div>`;
        return;
      }

      if (dayHintEl && Array.isArray(data.rangos) && data.rangos.length > 0) {
        const rangosTxt = data.rangos.map((r) => `${r.inicio} a ${r.fin}`).join(' y ');
        dayHintEl.textContent = `Horario de atención: ${rangosTxt} hs.`;
      }

      const slots = data.slots || [];
      if (slots.length === 0) {
        slotsGridEl.innerHTML = '<div class="slots-empty">No quedan horarios disponibles para ese día. Probá con otra fecha.</div>';
        return;
      }

      slotsGridEl.innerHTML = slots
        .map((s) => {
          if (!s.disponible) {
            return `<button type="button" class="slot-btn" disabled title="Horario ocupado">${s.hora}</button>`;
          }
          return `<button type="button" class="slot-btn" data-slot="${s.hora}">${s.hora}</button>`;
        })
        .join('');
    } catch {
      slotsGridEl.innerHTML = '<div class="slots-empty">Error de conexión al cargar horarios.</div>';
    }
  }

  durationBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      durationBtns.forEach((b) => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      selectedDuration = Number(btn.dataset.duration) || 20;
      selectedLabel = btn.dataset.label || '';
      loadAvailability();
    });
  });

  quickDayBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.quickDay === 'hoy' ? hoyISO : mananaISO;
      if (dateInput) dateInput.value = target;
      syncQuickButtons(target);
      loadAvailability();
    });
  });

  if (dateInput) {
    dateInput.addEventListener('change', () => {
      syncQuickButtons(dateInput.value);
      loadAvailability();
    });
  }

  if (slotsGridEl) {
    slotsGridEl.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-slot]');
      if (!btn || btn.disabled) return;

      slotsGridEl.querySelectorAll('.slot-btn').forEach((b) => b.classList.remove('is-selected'));
      btn.classList.add('is-selected');
      selectedHora = btn.dataset.slot;
      if (timeInput) timeInput.value = selectedHora;
      if (feedbackEl) feedbackEl.hidden = true;
    });
  }

  if (form) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      const fecha = dateInput?.value || '';
      const hora = selectedHora || timeInput?.value || '';
      const nombre = nameInput?.value.trim() || '';
      const telefono = phoneInput?.value.trim() || '';
      const notas = notesInput?.value.trim() || '';

      if (!hora) {
        if (feedbackEl) {
          feedbackEl.textContent = 'Por favor elegí un horario disponible de la grilla.';
          feedbackEl.hidden = false;
        }
        return;
      }

      if (feedbackEl) feedbackEl.hidden = true;
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Enviando solicitud...';
      }

      try {
        const res = await fetch('api/solicitar_turno.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            cliente_nombre: nombre,
            cliente_telefono: telefono,
            servicio: selectedLabel,
            duracion_min: selectedDuration,
            fecha,
            hora,
            notas
          })
        });

        const data = await res.json();

        if (!res.ok || !data.ok) {
          if (feedbackEl) {
            feedbackEl.textContent = data.error || 'No se pudo enviar la solicitud.';
            feedbackEl.hidden = false;
          }
          loadAvailability();
          return;
        }

        if (summaryEl) {
          summaryEl.innerHTML = `
            <div><strong>Cliente:</strong> ${nombre}</div>
            <div><strong>Trabajo:</strong> ${selectedLabel}</div>
            <div><strong>Día:</strong> ${formatDateHuman(fecha)}</div>
            <div><strong>Hora:</strong> ${hora} hs</div>
            <div><strong>Teléfono:</strong> ${telefono}</div>
          `;
        }

        const waMsg = [
          'Hola Stylos Salon Unisex! Acabo de solicitar un turno desde la web:',
          `• Nombre: ${nombre}`,
          `• Trabajo: ${selectedLabel}`,
          `• Día: ${formatDateHuman(fecha)}`,
          `• Hora: ${hora} hs`,
          notas ? `• Comentarios: ${notas}` : null
        ]
          .filter(Boolean)
          .join('\n');

        if (waLinkEl) {
          waLinkEl.href = `https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(waMsg)}`;
        }

        form.reset();
        if (dateInput) {
          dateInput.value = hoyISO;
          syncQuickButtons(hoyISO);
        }
        loadAvailability();

        if (successModal) {
          successModal.classList.add('is-open');
          successModal.setAttribute('aria-hidden', 'false');
          document.body.style.overflow = 'hidden';
        }
      } catch {
        if (feedbackEl) {
          feedbackEl.textContent = 'Error de conexión. Intentá de nuevo en unos segundos.';
          feedbackEl.hidden = false;
        }
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = 'Solicitar turno';
        }
      }
    });
  }

  loadAsideSchedule();
  loadAvailability();
})();
