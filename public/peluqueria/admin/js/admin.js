/* ==========================================================================
   STYLOS SALON UNISEX — Panel Admin conectado a api/admin_turnos.php y admin_horarios.php
   ========================================================================== */

(() => {
  const API_URL = '../api/admin_turnos.php';
  const HORARIOS_API_URL = '../api/admin_horarios.php';
  const PUSH_API_URL = '../api/push_suscribir.php';
  const TOKEN_KEY = 'stylos_admin_token';
  const DAY_NAMES = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

  const authGate = document.getElementById('authGate');
  const authGateForm = document.getElementById('authGateForm');
  const authTokenInput = document.getElementById('authTokenInput');
  const authGateError = document.getElementById('authGateError');

  function getStoredToken() {
    return localStorage.getItem(TOKEN_KEY) || '';
  }

  function setStoredToken(token) {
    localStorage.setItem(TOKEN_KEY, token.trim());
  }

  function clearStoredToken() {
    localStorage.removeItem(TOKEN_KEY);
  }

  function showAuthGate(errorMsg = '') {
    if (!authGate) return;
    if (authGateError) {
      authGateError.textContent = errorMsg;
      authGateError.hidden = !errorMsg;
    }
    authGate.hidden = false;
  }

  function hideAuthGate() {
    if (!authGate) return;
    authGate.hidden = true;
    if (authGateError) authGateError.hidden = true;
  }

  // Capturar ?token=... una sola vez si viene por enlace mágico
  (() => {
    const urlParams = new URLSearchParams(window.location.search);
    const urlToken = urlParams.get('token');
    if (urlToken) {
      setStoredToken(urlToken);
      urlParams.delete('token');
      const cleanQuery = urlParams.toString();
      const cleanUrl = window.location.pathname + (cleanQuery ? `?${cleanQuery}` : '');
      window.history.replaceState({}, document.title, cleanUrl);
    }
  })();

  async function authFetch(url, options = {}) {
    const token = getStoredToken();
    const headers = Object.assign({}, options.headers || {});
    if (token) {
      headers.Authorization = `Bearer ${token}`;
    }

    const res = await fetch(url, Object.assign({}, options, { headers }));
    if (res.status === 401) {
      clearStoredToken();
      showAuthGate('Código inválido o vencido. Ingresalo nuevamente.');
    }
    return res;
  }

  let swRegistration = null;
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker
      .register('./sw.js')
      .then((reg) => {
        swRegistration = reg;
        if (getStoredToken()) {
          initPushBanner();
        }
      })
      .catch(() => {});
  }

  function getTodayISO(offsetDays = 0) {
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
    const today = getTodayISO(0);
    const tomorrow = getTodayISO(1);
    if (isoDate === today) return 'Hoy';
    if (isoDate === tomorrow) return 'Mañana';
    const [, m, d] = isoDate.split('-');
    return `${d}/${m}`;
  }

  let appointments = [];
  let kpis = { hoy: 0, pendientes_web: 0 };
  let activeFilter = 'hoy';
  let customDate = getTodayISO(0);

  const listEl = document.getElementById('appointmentsList');
  const listTitleEl = document.getElementById('listTitle');
  const listCountEl = document.getElementById('listCount');
  const dateFilterInput = document.getElementById('dateFilterInput');
  const topbarDateEl = document.getElementById('topbarDate');

  const kpiHoyEl = document.getElementById('kpiHoy');
  const kpiPendientesEl = document.getElementById('kpiPendientes');
  const kpiPendientesCard = document.getElementById('kpiPendientesCard');

  const screenEl = document.getElementById('newTurnoScreen');
  const formEl = document.getElementById('newTurnoForm');
  const turnoFechaInput = document.getElementById('turnoFecha');
  const turnoDuracionInput = document.getElementById('turnoDuracion');
  const quickDayButtons = document.querySelectorAll('[data-quick-day]');
  const quickDurButtons = document.querySelectorAll('[data-quick-dur]');
  const toastEl = document.getElementById('toast');

  // Elementos Horarios y Bloqueos
  const horariosScreen = document.getElementById('horariosScreen');
  const horariosDaysContainer = document.getElementById('horariosDaysContainer');
  const horariosForm = document.getElementById('horariosForm');
  const bloqueoForm = document.getElementById('bloqueoForm');
  const bloqFechaInput = document.getElementById('bloqFecha');
  const bloqTodoDiaCheck = document.getElementById('bloqTodoDia');
  const bloqHorasWrap = document.getElementById('bloqHorasWrap');
  const bloqueosListEl = document.getElementById('bloqueosList');

  let horariosData = [];
  let bloqueosData = [];

  if (topbarDateEl) {
    const now = new Date();
    const formatted = now.toLocaleDateString('es-AR', {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
      timeZone: 'America/Argentina/Buenos_Aires'
    });
    topbarDateEl.textContent = formatted.charAt(0).toUpperCase() + formatted.slice(1);
  }

  if (dateFilterInput) {
    dateFilterInput.value = customDate;
  }

  function showToast(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add('is-visible');
    setTimeout(() => toastEl.classList.remove('is-visible'), 2600);
  }

  function buildWhatsAppUrl(appt) {
    const cleanPhone = String(appt.cliente_telefono || '').replace(/\D/g, '');
    const fullPhone = cleanPhone.startsWith('54') ? cleanPhone : `549${cleanPhone}`;
    const fechaTxt = formatDateHuman(appt.fecha);
    const msg = `Hola ${appt.cliente_nombre}! Te escribimos de Stylos Salon Unisex por tu turno (${fechaTxt} a las ${appt.hora} hs).`;
    return `https://wa.me/${fullPhone}?text=${encodeURIComponent(msg)}`;
  }

  function updateKPIs() {
    if (kpiHoyEl) kpiHoyEl.textContent = String(kpis.proximos ?? kpis.hoy ?? 0);
    if (kpiPendientesEl) kpiPendientesEl.textContent = String(kpis.pendientes_web ?? 0);
    if (kpiPendientesCard) {
      kpiPendientesCard.classList.toggle('kpi-card--alert', (kpis.pendientes_web ?? 0) > 0);
    }
  }

  function getListTitle() {
    if (activeFilter === 'hoy') return 'Turnos de hoy';
    if (activeFilter === 'manana') return 'Turnos de mañana';
    if (activeFilter === 'web') return 'Pedidos de la web';
    if (activeFilter === 'fecha') return `Turnos del ${formatDateHuman(customDate)}`;
    return 'Todos los turnos';
  }

  const STATUS_LABELS = {
    pendiente: 'Nuevo de la web',
    confirmado: 'Confirmado',
    atendido: 'Atendido',
    cancelado: 'Cancelado'
  };

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function formatDurationLabel(mins) {
    const m = Number(mins) || 20;
    return m >= 60 ? `${m / 60 === 1 ? '1 h' : `${m} min`}` : `${m} min`;
  }

  function renderAppointmentCard(appt) {
    const waBtn = appt.cliente_telefono
      ? `<a href="${buildWhatsAppUrl(appt)}" target="_blank" rel="noopener noreferrer" class="action-btn action-btn--wa">WhatsApp</a>`
      : '';

    const confirmBtn =
      appt.estado === 'pendiente'
        ? `<button type="button" class="action-btn action-btn--confirm" data-action="confirmado" data-id="${appt.id}">✓ Confirmar</button>`
        : '';

    const doneBtn =
      appt.estado === 'confirmado'
        ? `<button type="button" class="action-btn action-btn--done" data-action="atendido" data-id="${appt.id}">✓ Atendido</button>`
        : '';

    const cancelBtn =
      appt.estado !== 'cancelado' && appt.estado !== 'atendido'
        ? `<button type="button" class="action-btn action-btn--cancel" data-action="cancelado" data-id="${appt.id}">Cancelar</button>`
        : '';

    const durLabel = formatDurationLabel(appt.duracion_min);

    return `
      <article class="appt-card appt-card--${appt.estado}">
        <div class="appt-card__top">
          <div>
            <div class="appt-card__time">${escapeHtml(appt.hora)} hs</div>
            <span class="appt-card__date">${escapeHtml(formatDateHuman(appt.fecha))} · ${escapeHtml(durLabel)}</span>
          </div>
          <span class="badge badge--${appt.estado}">${STATUS_LABELS[appt.estado] || appt.estado}</span>
        </div>

        <div class="appt-card__body">
          <div class="appt-card__client">${escapeHtml(appt.cliente_nombre)}</div>
          ${appt.cliente_telefono ? `<div class="appt-card__phone">Tel: ${escapeHtml(appt.cliente_telefono)}</div>` : ''}
        </div>

        <div class="appt-card__actions">
          ${confirmBtn}
          ${doneBtn}
          ${waBtn}
          ${cancelBtn}
        </div>
      </article>
    `;
  }

  function render() {
    updateKPIs();

    if (listTitleEl) listTitleEl.textContent = getListTitle();
    if (listCountEl) {
      listCountEl.textContent =
        appointments.length === 1 ? '1 turno' : `${appointments.length} turnos`;
    }

    if (!listEl) return;

    if (appointments.length === 0) {
      listEl.innerHTML = `
        <div class="empty-state">
          <div class="empty-state__title">No hay turnos para mostrar</div>
          <p>Tocá "+ Agendar Nuevo Turno" abajo para anotar uno.</p>
        </div>
      `;
      return;
    }

    listEl.innerHTML = appointments.map(renderAppointmentCard).join('');
  }

  async function fetchAppointments() {
    try {
      const params = new URLSearchParams({ filtro: activeFilter });
      if (activeFilter === 'fecha' && customDate) {
        params.set('fecha', customDate);
      }

      const res = await authFetch(`${API_URL}?${params.toString()}`);
      const data = await res.json();

      if (!res.ok || !data.ok) {
        showToast(data.error || 'Error al cargar turnos');
        return;
      }

      appointments = data.turnos || [];
      kpis = data.kpis || { hoy: 0, pendientes_web: 0 };
      render();
    } catch {
      showToast('No se pudo conectar con el servidor');
    }
  }

  function setActiveFilter(filterName) {
    activeFilter = filterName;
    document.querySelectorAll('[data-filter]').forEach((b) => {
      b.classList.toggle('is-active', b.dataset.filter === filterName);
    });
    fetchAppointments();
  }

  document.querySelectorAll('[data-filter]').forEach((btn) => {
    btn.addEventListener('click', () => setActiveFilter(btn.dataset.filter));
  });

  document.querySelectorAll('[data-filter-shortcut]').forEach((card) => {
    card.addEventListener('click', () => setActiveFilter(card.dataset.filterShortcut));
  });

  if (dateFilterInput) {
    dateFilterInput.addEventListener('change', (e) => {
      if (!e.target.value) return;
      customDate = e.target.value;
      activeFilter = 'fecha';
      document.querySelectorAll('[data-filter]').forEach((b) => b.classList.remove('is-active'));
      fetchAppointments();
    });
  }

  const cancelModal = document.getElementById('cancelModal');
  const cancelModalText = document.getElementById('cancelModalText');
  const confirmCancelBtn = document.getElementById('confirmCancelBtn');
  let pendingCancelId = null;

  function openCancelModal(appt) {
    if (!cancelModal) return;
    pendingCancelId = Number(appt.id);
    if (cancelModalText) {
      cancelModalText.textContent = `${appt.cliente_nombre} · ${formatDateHuman(appt.fecha)} a las ${appt.hora} hs`;
    }
    cancelModal.classList.add('is-open');
    cancelModal.setAttribute('aria-hidden', 'false');
  }

  function closeCancelModal() {
    if (!cancelModal) return;
    pendingCancelId = null;
    cancelModal.classList.remove('is-open');
    cancelModal.setAttribute('aria-hidden', 'true');
  }

  document.querySelectorAll('[data-close-cancel]').forEach((btn) => {
    btn.addEventListener('click', closeCancelModal);
  });

  async function updateAppointmentStatus(id, nuevoEstado) {
    try {
      const res = await authFetch(API_URL, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, estado: nuevoEstado })
      });
      const data = await res.json();

      if (!res.ok || !data.ok) {
        showToast(data.error || 'No se pudo actualizar');
        return;
      }

      if (nuevoEstado === 'confirmado') showToast('Turno confirmado');
      else if (nuevoEstado === 'atendido') showToast('Marcado como atendido');
      else if (nuevoEstado === 'cancelado') showToast('Turno cancelado');

      fetchAppointments();
      if (calendarScreen?.classList.contains('is-open')) {
        fetchCalendarMonth();
      }
    } catch {
      showToast('Error de conexión al actualizar');
    }
  }

  if (confirmCancelBtn) {
    confirmCancelBtn.addEventListener('click', async () => {
      if (!pendingCancelId) return;
      const id = pendingCancelId;
      closeCancelModal();
      await updateAppointmentStatus(id, 'cancelado');
    });
  }

  if (listEl) {
    listEl.addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-action]');
      if (!btn) return;

      const id = Number(btn.dataset.id);
      const nuevoEstado = btn.dataset.action;
      const appt = appointments.find((a) => Number(a.id) === id);
      if (!appt) return;

      if (nuevoEstado === 'cancelado') {
        openCancelModal(appt);
        return;
      }

      await updateAppointmentStatus(id, nuevoEstado);
    });
  }

  function syncQuickDayButtons(selectedDate) {
    const hoy = getTodayISO(0);
    const manana = getTodayISO(1);
    quickDayButtons.forEach((btn) => {
      const target = btn.dataset.quickDay === 'hoy' ? hoy : manana;
      btn.classList.toggle('is-active', selectedDate === target);
    });
  }

  quickDayButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetDate = btn.dataset.quickDay === 'hoy' ? getTodayISO(0) : getTodayISO(1);
      if (turnoFechaInput) turnoFechaInput.value = targetDate;
      syncQuickDayButtons(targetDate);
    });
  });

  quickDurButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      quickDurButtons.forEach((b) => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      if (turnoDuracionInput) turnoDuracionInput.value = btn.dataset.quickDur || '20';
    });
  });

  if (turnoFechaInput) {
    turnoFechaInput.addEventListener('change', () => {
      syncQuickDayButtons(turnoFechaInput.value);
    });
  }

  function openNewScreen(presetDate = '') {
    if (!screenEl) return;
    const targetDate = presetDate || getTodayISO(0);
    if (turnoFechaInput) {
      turnoFechaInput.value = targetDate;
      syncQuickDayButtons(targetDate);
    }
    screenEl.classList.add('is-open');
    screenEl.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  }

  function closeNewScreen() {
    if (!screenEl) return;
    screenEl.classList.remove('is-open');
    screenEl.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  }

  document.querySelectorAll('[data-open-new]').forEach((btn) => {
    btn.addEventListener('click', () => openNewScreen());
  });

  document.querySelectorAll('[data-close-new]').forEach((btn) => {
    btn.addEventListener('click', closeNewScreen);
  });

  if (formEl) {
    formEl.addEventListener('submit', async (e) => {
      e.preventDefault();

      const fecha = turnoFechaInput?.value || getTodayISO(0);
      const hora = document.getElementById('turnoHora')?.value || '17:30';
      const duracion_min = Number(turnoDuracionInput?.value || 20);
      const cliente_nombre = document.getElementById('turnoCliente')?.value.trim() || '';
      const cliente_telefono = document.getElementById('turnoTelefono')?.value.trim() || '';

      try {
        const res = await authFetch(API_URL, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            cliente_nombre,
            cliente_telefono,
            fecha,
            hora,
            duracion_min
          })
        });

        const data = await res.json();

        if (!res.ok || !data.ok) {
          showToast(data.error || 'No se pudo guardar el turno');
          return;
        }

        formEl.reset();
        if (turnoDuracionInput) turnoDuracionInput.value = '20';
        quickDurButtons.forEach((b) => {
          b.classList.toggle('is-active', b.dataset.quickDur === '20');
        });
        closeNewScreen();

        customDate = fecha;
        if (fecha === getTodayISO(0)) {
          setActiveFilter('hoy');
        } else if (fecha === getTodayISO(1)) {
          setActiveFilter('manana');
        } else {
          activeFilter = 'fecha';
          if (dateFilterInput) dateFilterInput.value = fecha;
          document.querySelectorAll('[data-filter]').forEach((b) => b.classList.remove('is-active'));
          fetchAppointments();
        }

        showToast('Turno guardado');
      } catch {
        showToast('Error de conexión al guardar');
      }
    });
  }

  // =========================================================================
  // Calendario Mensual
  // =========================================================================
  const calendarScreen = document.getElementById('calendarScreen');
  const calMonthLabel = document.getElementById('calMonthLabel');
  const calPrevMonthBtn = document.getElementById('calPrevMonth');
  const calNextMonthBtn = document.getElementById('calNextMonth');
  const calGrid = document.getElementById('calGrid');
  const calDayTitle = document.getElementById('calDayTitle');
  const calDayCount = document.getElementById('calDayCount');
  const calDayList = document.getElementById('calDayList');
  const calAddForDayBtn = document.getElementById('calAddForDayBtn');

  const MONTH_NAMES = [
    'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
    'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
  ];

  const todayISO = getTodayISO(0);
  const [initY, initM] = todayISO.split('-').map(Number);
  let calYear = initY;
  let calMonth = initM; // 1..12
  let calSelectedDate = todayISO;
  let calMonthAppointments = [];

  function renderCalendarGrid() {
    if (!calGrid) return;
    if (calMonthLabel) {
      calMonthLabel.textContent = `${MONTH_NAMES[calMonth - 1]} ${calYear}`;
    }

    const firstDay = new Date(calYear, calMonth - 1, 1);
    const daysInMonth = new Date(calYear, calMonth, 0).getDate();
    // Lunes = 0 ... Domingo = 6
    const startOffset = (firstDay.getDay() + 6) % 7;

    const byDate = {};
    calMonthAppointments.forEach((a) => {
      if (a.estado === 'cancelado') return;
      if (!byDate[a.fecha]) {
        byDate[a.fecha] = { count: 0, hasPending: false };
      }
      byDate[a.fecha].count++;
      if (a.estado === 'pendiente') {
        byDate[a.fecha].hasPending = true;
      }
    });

    const cells = [];
    for (let i = 0; i < startOffset; i++) {
      cells.push('<div class="cal-day cal-day--empty"></div>');
    }

    for (let d = 1; d <= daysInMonth; d++) {
      const mmStr = String(calMonth).padStart(2, '0');
      const ddStr = String(d).padStart(2, '0');
      const iso = `${calYear}-${mmStr}-${ddStr}`;
      const info = byDate[iso];
      const isToday = iso === todayISO;
      const isSelected = iso === calSelectedDate;

      const badgeHtml = info
        ? `<span class="cal-day__badge ${info.hasPending ? 'cal-day__badge--pending' : ''}">${info.count}</span>`
        : '';

      const hasClass = info
        ? info.hasPending
          ? 'cal-day--has-pending'
          : 'cal-day--has-turns'
        : '';

      cells.push(`
        <button
          type="button"
          class="cal-day ${hasClass} ${isToday ? 'cal-day--today' : ''} ${isSelected ? 'is-selected' : ''}"
          data-cal-date="${iso}"
        >
          <span class="cal-day__num">${d}</span>
          ${badgeHtml}
        </button>
      `);
    }

    calGrid.innerHTML = cells.join('');
    renderCalendarDayList();
  }

  function renderCalendarDayList() {
    if (!calDayList) return;
    const dayItems = calMonthAppointments.filter((a) => a.fecha === calSelectedDate);

    if (calDayTitle) {
      const [y, m, d] = calSelectedDate.split('-').map(Number);
      const dt = new Date(y, m - 1, d);
      const label = calSelectedDate === todayISO
        ? 'Hoy'
        : `${DAY_NAMES[dt.getDay()]} ${d}/${m}`;
      calDayTitle.textContent = `Turnos · ${label}`;
    }

    if (calDayCount) {
      calDayCount.textContent =
        dayItems.length === 1 ? '1 turno' : `${dayItems.length} turnos`;
    }

    if (dayItems.length === 0) {
      calDayList.innerHTML = `
        <div class="empty-state">
          <div class="empty-state__title">Sin turnos este día</div>
          <p>Tocá "+ Agendar este día" si querés anotar uno.</p>
        </div>
      `;
      return;
    }

    calDayList.innerHTML = dayItems.map(renderAppointmentCard).join('');
  }

  async function fetchCalendarMonth() {
    const mmStr = String(calMonth).padStart(2, '0');
    const mesParam = `${calYear}-${mmStr}`;
    try {
      const res = await authFetch(`${API_URL}?filtro=mes&mes=${mesParam}`);
      const data = await res.json();
      if (!res.ok || !data.ok) return;
      calMonthAppointments = data.turnos || [];
      renderCalendarGrid();
    } catch {
      showToast('No se pudo cargar el calendario');
    }
  }

  function openCalendarScreen() {
    if (!calendarScreen) return;
    calendarScreen.classList.add('is-open');
    calendarScreen.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    fetchCalendarMonth();
  }

  function closeCalendarScreen() {
    if (!calendarScreen) return;
    calendarScreen.classList.remove('is-open');
    calendarScreen.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  }

  document.querySelectorAll('[data-open-calendar]').forEach((btn) => {
    btn.addEventListener('click', openCalendarScreen);
  });

  document.querySelectorAll('[data-close-calendar]').forEach((btn) => {
    btn.addEventListener('click', closeCalendarScreen);
  });

  if (calPrevMonthBtn) {
    calPrevMonthBtn.addEventListener('click', () => {
      calMonth--;
      if (calMonth < 1) {
        calMonth = 12;
        calYear--;
      }
      calSelectedDate = `${calYear}-${String(calMonth).padStart(2, '0')}-01`;
      fetchCalendarMonth();
    });
  }

  if (calNextMonthBtn) {
    calNextMonthBtn.addEventListener('click', () => {
      calMonth++;
      if (calMonth > 12) {
        calMonth = 1;
        calYear++;
      }
      calSelectedDate = `${calYear}-${String(calMonth).padStart(2, '0')}-01`;
      fetchCalendarMonth();
    });
  }

  if (calGrid) {
    calGrid.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-cal-date]');
      if (!btn) return;
      calSelectedDate = btn.dataset.calDate;
      renderCalendarGrid();
    });
  }

  if (calDayList) {
    calDayList.addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-action]');
      if (!btn) return;
      const id = Number(btn.dataset.id);
      const nuevoEstado = btn.dataset.action;
      const appt = calMonthAppointments.find((a) => Number(a.id) === id);
      if (!appt) return;

      if (nuevoEstado === 'cancelado') {
        openCancelModal(appt);
        return;
      }

      await updateAppointmentStatus(id, nuevoEstado);
    });
  }

  if (calAddForDayBtn) {
    calAddForDayBtn.addEventListener('click', () => {
      closeCalendarScreen();
      openNewScreen(calSelectedDate);
    });
  }

  // =========================================================================
  // Gestión de Horarios y Bloqueos
  // =========================================================================
  function renderHorarios() {
    if (!horariosDaysContainer) return;

    const orden = [1, 2, 3, 4, 5, 6, 0];
    const byDay = {};
    horariosData.forEach((h) => {
      byDay[Number(h.dia_semana)] = h;
    });

    horariosDaysContainer.innerHTML = orden
      .map((dia) => {
        const h = byDay[dia] || {
          dia_semana: dia,
          abierto: 0,
          manana_inicio: '',
          manana_fin: '',
          tarde_inicio: '',
          tarde_fin: ''
        };
        const isOpen = Boolean(Number(h.abierto));

        return `
          <div class="day-card" data-day-card="${dia}">
            <div class="day-card__head">
              <span class="day-card__name">${DAY_NAMES[dia]}</span>
              <button
                type="button"
                class="day-toggle ${isOpen ? 'is-open' : 'is-closed'}"
                data-toggle-day="${dia}"
              >
                ${isOpen ? 'Abierto' : 'Cerrado'}
              </button>
            </div>

            <div class="day-card__ranges" ${isOpen ? '' : 'hidden'}>
              <div class="range-row">
                <span class="range-row__label">Mañana</span>
                <input type="time" data-field="manana_inicio" value="${escapeHtml(h.manana_inicio || '')}" />
                <input type="time" data-field="manana_fin" value="${escapeHtml(h.manana_fin || '')}" />
              </div>
              <div class="range-row">
                <span class="range-row__label">Tarde</span>
                <input type="time" data-field="tarde_inicio" value="${escapeHtml(h.tarde_inicio || '')}" />
                <input type="time" data-field="tarde_fin" value="${escapeHtml(h.tarde_fin || '')}" />
              </div>
            </div>
          </div>
        `;
      })
      .join('');
  }

  function renderBloqueos() {
    if (!bloqueosListEl) return;
    if (bloqueosData.length === 0) {
      bloqueosListEl.innerHTML = '';
      return;
    }

    bloqueosListEl.innerHTML = bloqueosData
      .map((b) => {
        const horarioTxt = Number(b.todo_el_dia)
          ? 'Cerrado todo el día'
          : `Cerrado de ${b.hora_inicio} a ${b.hora_fin} hs`;
        const motivoTxt = b.motivo ? ` · ${b.motivo}` : '';

        return `
          <div class="bloqueo-item">
            <div class="bloqueo-item__info">
              <span class="bloqueo-item__date">${escapeHtml(formatDateHuman(b.fecha))} (${escapeHtml(b.fecha)})</span>
              <span class="bloqueo-item__meta">${escapeHtml(horarioTxt + motivoTxt)}</span>
            </div>
            <button type="button" class="bloqueo-item__del" data-del-bloqueo="${b.id}">Quitar</button>
          </div>
        `;
      })
      .join('');
  }

  async function fetchHorarios() {
    try {
      const res = await authFetch(HORARIOS_API_URL);
      const data = await res.json();
      if (!res.ok || !data.ok) return;

      horariosData = data.horarios || [];
      bloqueosData = data.bloqueos || [];
      renderHorarios();
      renderBloqueos();
    } catch {
      showToast('No se pudieron cargar los horarios');
    }
  }

  function openHorariosScreen() {
    if (!horariosScreen) return;
    if (bloqFechaInput && !bloqFechaInput.value) {
      bloqFechaInput.value = getTodayISO(0);
    }
    horariosScreen.classList.add('is-open');
    horariosScreen.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    fetchHorarios();
  }

  function closeHorariosScreen() {
    if (!horariosScreen) return;
    horariosScreen.classList.remove('is-open');
    horariosScreen.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  }

  document.querySelectorAll('[data-open-horarios]').forEach((btn) => {
    btn.addEventListener('click', openHorariosScreen);
  });

  document.querySelectorAll('[data-close-horarios]').forEach((btn) => {
    btn.addEventListener('click', closeHorariosScreen);
  });

  if (horariosDaysContainer) {
    horariosDaysContainer.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-toggle-day]');
      if (!btn) return;
      const card = btn.closest('[data-day-card]');
      const ranges = card?.querySelector('.day-card__ranges');
      const currentlyOpen = btn.classList.contains('is-open');
      btn.classList.toggle('is-open', !currentlyOpen);
      btn.classList.toggle('is-closed', currentlyOpen);
      btn.textContent = !currentlyOpen ? 'Abierto' : 'Cerrado';
      if (ranges) ranges.hidden = currentlyOpen;
    });
  }

  if (horariosForm) {
    horariosForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const cards = horariosDaysContainer?.querySelectorAll('[data-day-card]') || [];
      const payload = Array.from(cards).map((card) => {
        const dia = Number(card.dataset.dayCard);
        const isOpen = card.querySelector('[data-toggle-day]')?.classList.contains('is-open');
        return {
          dia_semana: dia,
          abierto: isOpen ? 1 : 0,
          manana_inicio: card.querySelector('[data-field="manana_inicio"]')?.value || '',
          manana_fin: card.querySelector('[data-field="manana_fin"]')?.value || '',
          tarde_inicio: card.querySelector('[data-field="tarde_inicio"]')?.value || '',
          tarde_fin: card.querySelector('[data-field="tarde_fin"]')?.value || ''
        };
      });

      try {
        const res = await authFetch(HORARIOS_API_URL, {
          method: 'PUT',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ horarios: payload })
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          showToast(data.error || 'Error al guardar horarios');
          return;
        }
        showToast('Horarios actualizados');
      } catch {
        showToast('Error de conexión al guardar horarios');
      }
    });
  }

  if (bloqTodoDiaCheck && bloqHorasWrap) {
    bloqTodoDiaCheck.addEventListener('change', () => {
      bloqHorasWrap.hidden = bloqTodoDiaCheck.checked;
    });
  }

  if (bloqueoForm) {
    bloqueoForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fecha = bloqFechaInput?.value || '';
      const todo_el_dia = bloqTodoDiaCheck?.checked ? 1 : 0;
      const hora_inicio = document.getElementById('bloqInicio')?.value || '';
      const hora_fin = document.getElementById('bloqFin')?.value || '';
      const motivo = document.getElementById('bloqMotivo')?.value.trim() || '';

      try {
        const res = await authFetch(HORARIOS_API_URL, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ fecha, todo_el_dia, hora_inicio, hora_fin, motivo })
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          showToast(data.error || 'No se pudo agregar bloqueo');
          return;
        }
        bloqueoForm.reset();
        if (bloqTodoDiaCheck) bloqTodoDiaCheck.checked = true;
        if (bloqHorasWrap) bloqHorasWrap.hidden = true;
        if (bloqFechaInput) bloqFechaInput.value = getTodayISO(0);
        showToast('Bloqueo agregado');
        fetchHorarios();
      } catch {
        showToast('Error de conexión');
      }
    });
  }

  if (bloqueosListEl) {
    bloqueosListEl.addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-del-bloqueo]');
      if (!btn) return;
      const id = Number(btn.dataset.delBloqueo);
      try {
        const res = await authFetch(HORARIOS_API_URL, {
          method: 'DELETE',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id })
        });
        const data = await res.json();
        if (res.ok && data.ok) {
          showToast('Bloqueo eliminado');
          fetchHorarios();
        }
      } catch {
        showToast('Error de conexión');
      }
    });
  }

  // =========================================================================
  // Notificaciones Web Push
  // =========================================================================
  const pushBanner = document.getElementById('pushBanner');
  const pushBannerTitle = document.getElementById('pushBannerTitle');
  const pushBannerSub = document.getElementById('pushBannerSub');
  const enablePushBtn = document.getElementById('enablePushBtn');

  function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
      outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
  }

  async function initPushBanner() {
    if (!pushBanner) return;

    const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

    if (isIos && !isStandalone) {
      if (pushBannerTitle) pushBannerTitle.textContent = 'Agregá la app al inicio para recibir avisos';
      if (pushBannerSub) pushBannerSub.textContent = 'Tocá Compartir → "Agregar a pantalla de inicio" en Safari y abrila desde ahí.';
      if (enablePushBtn) enablePushBtn.hidden = true;
      pushBanner.hidden = false;
      return;
    }

    if (!('PushManager' in window) || !('Notification' in window)) {
      return;
    }

    if (Notification.permission === 'denied') {
      return;
    }

    try {
      const reg = swRegistration || (await navigator.serviceWorker.ready);
      const existing = await reg.pushManager.getSubscription();
      if (existing) {
        pushBanner.hidden = true;
        return;
      }
      pushBanner.hidden = false;
    } catch {
      // Silencioso
    }
  }

  if (enablePushBtn) {
    enablePushBtn.addEventListener('click', async () => {
      enablePushBtn.disabled = true;
      enablePushBtn.textContent = 'Activando...';

      try {
        const permission = await Notification.requestPermission();
        if (permission !== 'granted') {
          showToast('Permiso de notificaciones denegado');
          pushBanner.hidden = true;
          return;
        }

        const keyRes = await authFetch(PUSH_API_URL);
        const keyData = await keyRes.json();
        if (!keyRes.ok || !keyData.ok || !keyData.publicKey) {
          throw new Error('Sin clave VAPID');
        }

        const reg = swRegistration || (await navigator.serviceWorker.ready);
        const subscription = await reg.pushManager.subscribe({
          userVisibleOnly: true,
          applicationServerKey: urlBase64ToUint8Array(keyData.publicKey)
        });

        const saveRes = await authFetch(PUSH_API_URL, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(subscription.toJSON())
        });
        const saveData = await saveRes.json();

        if (!saveRes.ok || !saveData.ok) {
          throw new Error(saveData.error || 'No se pudo guardar');
        }

        pushBanner.hidden = true;
        showToast('¡Avisos activados en este celular!');
      } catch {
        showToast('No se pudieron activar los avisos');
        enablePushBtn.disabled = false;
        enablePushBtn.textContent = '🔔 Activar avisos';
      }
    });
  }

  if (authGateForm) {
    authGateForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const token = authTokenInput?.value.trim() || '';
      if (!token) return;

      setStoredToken(token);
      hideAuthGate();
      await fetchAppointments();
      if (getStoredToken()) {
        initPushBanner();
      }
    });
  }

  if (getStoredToken()) {
    fetchAppointments();
  } else {
    showAuthGate();
  }
})();
