<?php
// Panel de Gestión de Turnos — STYLOS SALON UNISEX
?>
<!DOCTYPE html>
<html lang="es-AR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title>Agenda | STYLOS SALON UNISEX</title>

  <!-- Configuración PWA (Android + iPhone) -->
  <link rel="manifest" href="manifest.json" />
  <meta name="theme-color" content="#161412" />
  <meta name="apple-mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
  <meta name="apple-mobile-web-app-title" content="Stylos Agenda" />
  <link rel="apple-touch-icon" sizes="180x180" href="img/apple-touch-icon.png" />
  <link rel="icon" type="image/png" sizes="192x192" href="img/icon-192.png" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
  />
  <link rel="stylesheet" href="css/admin.css" />
</head>
<body>
  <!-- Barra superior -->
  <header class="topbar">
    <div class="topbar__inner">
      <div class="topbar__brand">
        <span class="topbar__title">STYLOS · Agenda</span>
        <span class="topbar__subtitle" id="topbarDate">Cargando fecha...</span>
      </div>
      <div class="topbar__actions">
        <button type="button" class="topbar__btn-secondary" data-open-calendar>
          📅 Calendario
        </button>
        <button type="button" class="topbar__btn-secondary" data-open-horarios>
          🕒 Horarios
        </button>
        <button type="button" class="topbar__btn" data-open-new>
          + Nuevo Turno
        </button>
      </div>
    </div>
  </header>

  <main class="app" id="mainView">
    <!-- Banner para activar notificaciones Push en este celular -->
    <div class="push-banner" id="pushBanner" hidden>
      <div class="push-banner__text">
        <strong id="pushBannerTitle">¿Querés recibir avisos en este celular?</strong>
        <span id="pushBannerSub">Te avisamos al instante cada vez que alguien pida un turno desde la web.</span>
      </div>
      <button type="button" class="push-banner__btn" id="enablePushBtn">
        🔔 Activar avisos
      </button>
    </div>

    <!-- Resumen simple en 2 tarjetas amplias -->
    <section class="kpis" aria-label="Resumen">
      <button type="button" class="kpi-card" data-open-calendar>
        <span class="kpi-card__label">Turnos próximos</span>
        <span class="kpi-card__value" id="kpiHoy">0</span>
        <span class="kpi-card__sub">Hoy y próximos días</span>
      </button>

      <button type="button" class="kpi-card" id="kpiPendientesCard" data-filter-shortcut="web">
        <span class="kpi-card__label">Pedidos de la web</span>
        <span class="kpi-card__value" id="kpiPendientes">0</span>
        <span class="kpi-card__sub">Por confirmar</span>
      </button>
    </section>

    <!-- Filtros espaciados -->
    <section class="filters" aria-label="Filtrar turnos">
      <div class="date-tabs">
        <button type="button" class="pill-btn is-active" data-filter="hoy">Hoy</button>
        <button type="button" class="pill-btn" data-filter="manana">Mañana</button>
        <button type="button" class="pill-btn pill-btn--web" data-filter="web">De la Web</button>
        <button type="button" class="pill-btn" data-filter="todos">Todos</button>
      </div>

      <div class="date-picker-wrap">
        <label for="dateFilterInput">Buscar otro día:</label>
        <input type="date" id="dateFilterInput" />
      </div>
    </section>

    <!-- Encabezado de lista -->
    <div class="list-header">
      <h1 class="list-header__title" id="listTitle">Turnos de hoy</h1>
      <span class="list-header__count" id="listCount">0 turnos</span>
    </div>

    <!-- Lista de turnos en tarjetas -->
    <section class="appointments" id="appointmentsList" aria-live="polite"></section>
  </main>

  <!-- Botón flotante grande en celular -->
  <button type="button" class="fab" data-open-new>
    + Agendar Nuevo Turno
  </button>

  <!-- Pantalla completa / amplia para Agendar Turno (muy fácil de leer y tocar) -->
  <div class="modal-screen" id="newTurnoScreen" aria-hidden="true" role="dialog" aria-labelledby="newTurnoTitle">
    <div class="modal-screen__header">
      <button type="button" class="back-btn" data-close-new>
        ← Volver
      </button>
      <h2 class="modal-screen__title" id="newTurnoTitle">Nuevo Turno</h2>
    </div>

    <form class="modal-screen__form" id="newTurnoForm">
      <div class="field">
        <label>¿Para qué día es?</label>
        <div class="quick-days">
          <button type="button" class="quick-day-btn is-active" data-quick-day="hoy">Hoy</button>
          <button type="button" class="quick-day-btn" data-quick-day="manana">Mañana</button>
        </div>
        <input type="date" id="turnoFecha" required />
      </div>

      <div class="field">
        <label for="turnoHora">¿A qué hora?</label>
        <input type="time" id="turnoHora" value="17:30" required />
      </div>

      <div class="field">
        <label>Duración aproximada</label>
        <div class="quick-days">
          <button type="button" class="quick-day-btn is-active" data-quick-dur="20">20 min (Corte)</button>
          <button type="button" class="quick-day-btn" data-quick-dur="60">1 hora (Otro)</button>
        </div>
        <input type="hidden" id="turnoDuracion" value="20" />
      </div>

      <div class="field">
        <label for="turnoCliente">Nombre del cliente</label>
        <input type="text" id="turnoCliente" required placeholder="Ej. Marta Gómez" />
      </div>

      <div class="field">
        <label for="turnoTelefono">Número de teléfono</label>
        <input type="tel" id="turnoTelefono" required placeholder="Ej. 2244 420000" />
      </div>

      <div class="modal-screen__actions">
        <button type="submit" class="submit-btn">
          Guardar Turno
        </button>
      </div>
    </form>
  </div>

  <!-- Pantalla dedicada de Calendario Mensual -->
  <div class="modal-screen" id="calendarScreen" aria-hidden="true" role="dialog" aria-labelledby="calendarTitle">
    <div class="modal-screen__header">
      <button type="button" class="back-btn" data-close-calendar>
        ← Volver
      </button>
      <h2 class="modal-screen__title" id="calendarTitle">Calendario</h2>
    </div>

    <div class="calendar-content">
      <div class="calendar-box">
        <div class="calendar-nav">
          <button type="button" class="calendar-nav__btn" id="calPrevMonth" aria-label="Mes anterior">‹</button>
          <div class="calendar-nav__label" id="calMonthLabel">Diciembre 2026</div>
          <button type="button" class="calendar-nav__btn" id="calNextMonth" aria-label="Mes siguiente">›</button>
        </div>

        <div class="calendar-weekdays">
          <span>Lun</span>
          <span>Mar</span>
          <span>Mié</span>
          <span>Jue</span>
          <span>Vie</span>
          <span>Sáb</span>
          <span>Dom</span>
        </div>

        <div class="calendar-grid" id="calGrid"></div>
      </div>

      <div class="calendar-day-header">
        <div>
          <h3 class="calendar-day-title" id="calDayTitle">Turnos del día</h3>
          <span class="calendar-day-count" id="calDayCount">0 turnos</span>
        </div>
        <button type="button" class="calendar-add-btn" id="calAddForDayBtn">
          + Agendar este día
        </button>
      </div>

      <div class="appointments" id="calDayList"></div>
    </div>
  </div>

  <!-- Pantalla dedicada para editar Horarios y Bloqueos -->
  <div class="modal-screen" id="horariosScreen" aria-hidden="true" role="dialog" aria-labelledby="horariosTitle">
    <div class="modal-screen__header">
      <button type="button" class="back-btn" data-close-horarios>
        ← Volver
      </button>
      <h2 class="modal-screen__title" id="horariosTitle">Mis Horarios</h2>
    </div>

    <div class="horarios-content">
      <!-- Bloqueos puntuales -->
      <section class="horarios-box">
        <h3 class="horarios-box__title">Bloquear un día o franja</h3>
        <p class="horarios-box__sub">Usalo si un día cerrás por feriado, vacaciones o te vas antes.</p>

        <form class="bloqueo-form" id="bloqueoForm">
          <div class="field">
            <label for="bloqFecha">Día a bloquear</label>
            <input type="date" id="bloqFecha" required />
          </div>

          <label class="check-row">
            <input type="checkbox" id="bloqTodoDia" checked />
            <span>Cerrar todo el día</span>
          </label>

          <div class="form-row-2" id="bloqHorasWrap" hidden>
            <div class="field">
              <label for="bloqInicio">Desde</label>
              <input type="time" id="bloqInicio" value="16:30" />
            </div>
            <div class="field">
              <label for="bloqFin">Hasta</label>
              <input type="time" id="bloqFin" value="20:30" />
            </div>
          </div>

          <div class="field">
            <label for="bloqMotivo">Motivo (opcional)</label>
            <input type="text" id="bloqMotivo" placeholder="Ej. Feriado / Turno médico" />
          </div>

          <button type="submit" class="action-btn action-btn--done" style="width: 100%; min-height: 50px;">
            + Agregar bloqueo
          </button>
        </form>

        <div class="bloqueos-list" id="bloqueosList"></div>
      </section>

      <!-- Horario semanal -->
      <section class="horarios-box">
        <h3 class="horarios-box__title">Horario semanal habitual</h3>
        <p class="horarios-box__sub">Cambialo cuando modifiques tus horarios por el mes o temporada.</p>

        <form id="horariosForm" class="horarios-days">
          <div id="horariosDaysContainer"></div>
          <button type="submit" class="submit-btn">
            Guardar horarios
          </button>
        </form>
      </section>
    </div>
  </div>

  <!-- Modal de confirmación para cancelar turno -->
  <div class="confirm-modal" id="cancelModal" aria-hidden="true" role="dialog" aria-labelledby="cancelModalTitle">
    <div class="confirm-modal__backdrop" data-close-cancel></div>
    <div class="confirm-modal__dialog">
      <h2 class="confirm-modal__title" id="cancelModalTitle">¿Cancelar este turno?</h2>
      <p class="confirm-modal__text" id="cancelModalText"></p>
      <div class="confirm-modal__actions">
        <button type="button" class="confirm-modal__btn confirm-modal__btn--back" data-close-cancel>
          No, volver
        </button>
        <button type="button" class="confirm-modal__btn confirm-modal__btn--danger" id="confirmCancelBtn">
          Sí, cancelar turno
        </button>
      </div>
    </div>
  </div>

  <!-- Pantalla de acceso único por Token -->
  <div class="auth-gate" id="authGate" hidden>
    <div class="auth-gate__card">
      <div class="auth-gate__brand">STYLOS · Agenda</div>
      <h2 class="auth-gate__title">Acceso privado</h2>
      <p class="auth-gate__sub">
        Ingresá el código de acceso una sola vez para vincular este teléfono.
      </p>
      <form id="authGateForm" class="auth-gate__form">
        <input
          type="password"
          id="authTokenInput"
          required
          placeholder="Pegá el código de acceso"
          autocomplete="off"
        />
        <p class="auth-gate__error" id="authGateError" hidden></p>
        <button type="submit" class="submit-btn">Entrar</button>
      </form>
    </div>
  </div>

  <!-- Notificación rápida -->
  <div class="toast" id="toast" role="status" aria-live="polite"></div>

  <script src="js/admin.js"></script>
</body>
</html>
