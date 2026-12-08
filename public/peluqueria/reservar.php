<?php
// Vista dedicada para solicitar turno — STYLOS SALON UNISEX
?>
<!DOCTYPE html>
<html lang="es-AR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Reservar Turno | STYLOS SALON UNISEX</title>
  <meta
    name="description"
    content="Solicitá tu turno online en STYLOS SALON UNISEX, Av. Sarmiento 271, Las Flores."
  />

  <link rel="icon" type="image/png" sizes="192x192" href="admin/img/icon-192.png" />
  <link rel="apple-touch-icon" sizes="180x180" href="admin/img/apple-touch-icon.png" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
    rel="stylesheet"
  />
  <link rel="stylesheet" href="css/styles.css" />
  <link rel="stylesheet" href="css/reservar.css" />
</head>
<body class="booking-page">
  <header class="booking-topbar">
    <div class="container booking-topbar__inner">
      <a href="index.html" class="booking-back">
        ← Volver al salón
      </a>
      <a href="index.html" class="brand brand--dark" aria-label="Stylos Salon Unisex">
        <span class="brand__name">STYLOS</span>
        <span class="brand__tag">Salon Unisex</span>
      </a>
    </div>
  </header>

  <main class="booking-main">
    <div class="container booking-layout">
      <!-- Columna izquierda: Formulario -->
      <section class="booking-card" aria-labelledby="bookingPageTitle">
        <span class="eyebrow">Reserva Online</span>
        <h1 class="booking-card__title" id="bookingPageTitle">Solicitar turno</h1>
        <p class="booking-card__subtitle">
          Elegí el tipo de trabajo, el día y un horario libre. Anita revisará tu solicitud y te confirmará a la brevedad.
        </p>

        <form class="booking-form" id="bookingForm">
          <!-- 1. Tipo de trabajo / duración -->
          <div class="b-field">
            <label>1. ¿Qué te querés hacer?</label>
            <div class="duration-options">
              <button type="button" class="duration-btn is-active" data-duration="20" data-label="Corte (20 min)">
                <span class="duration-btn__title">Corte</span>
                <span class="duration-btn__sub">Aprox. 20 min</span>
              </button>
              <button type="button" class="duration-btn" data-duration="60" data-label="Color / Tratamiento (1 h)">
                <span class="duration-btn__title">Color / Tratamiento / Otro</span>
                <span class="duration-btn__sub">Aprox. 1 hora</span>
              </button>
            </div>
          </div>

          <!-- 2. Día -->
          <div class="b-field">
            <label for="bookingDate">2. ¿Qué día querés venir?</label>
            <div class="quick-days">
              <button type="button" class="quick-day-btn is-active" data-quick-day="hoy">Hoy</button>
              <button type="button" class="quick-day-btn" data-quick-day="manana">Mañana</button>
            </div>
            <input type="date" id="bookingDate" required />
            <p class="day-schedule-hint" id="dayScheduleHint"></p>
          </div>

          <!-- 3. Grilla dinámica de horarios -->
          <div class="b-field">
            <div class="slots-header">
              <label>3. Elegí un horario disponible</label>
              <span class="slots-legend">
                <span class="legend-dot legend-dot--free"></span> Libre
                <span class="legend-dot legend-dot--busy"></span> Ocupado
              </span>
            </div>
            <div class="slots-grid" id="slotsGrid">
              <div class="slots-empty">Cargando horarios...</div>
            </div>
            <input type="hidden" id="bookingTime" required />
          </div>

          <!-- 4. Nombre y Teléfono -->
          <div class="b-row">
            <div class="b-field">
              <label for="bookingName">4. Tu nombre</label>
              <input type="text" id="bookingName" required placeholder="Ej. María García" />
            </div>

            <div class="b-field">
              <label for="bookingPhone">5. Tu teléfono / WhatsApp</label>
              <input type="tel" id="bookingPhone" required placeholder="Ej. 2244 420000" />
            </div>
          </div>

          <!-- Comentarios -->
          <div class="b-field">
            <label for="bookingNotes">Comentarios (opcional)</label>
            <textarea
              id="bookingNotes"
              rows="3"
              placeholder="Contanos algún detalle si hace falta (ej. color + hidratación, retoque de raíz, etc.)"
            ></textarea>
          </div>

          <div id="bookingFeedback" class="form-feedback" hidden></div>

          <button type="submit" class="btn btn--primary booking-submit" id="bookingSubmitBtn">
            Solicitar turno
          </button>
        </form>
      </section>

      <!-- Columna derecha: Horarios de referencia y contacto -->
      <aside class="booking-aside">
        <div class="aside-card">
          <h2 class="aside-card__title">Horarios del salón</h2>
          <p class="aside-card__desc">
            Horarios de atención en Av. Sarmiento 271, Las Flores (actualizados en tiempo real):
          </p>

          <ul class="aside-schedule" id="asideScheduleList">
            <li><span>Cargando...</span><span></span></li>
          </ul>

          <div class="aside-card__divider"></div>

          <p class="aside-card__note">
            ¿Preferís consultar directo antes de reservar?
          </p>
          <a
            href="https://wa.me/5492244425227"
            target="_blank"
            rel="noopener noreferrer"
            class="btn btn--outline-light"
            style="width: 100%;"
          >
            Escribir por WhatsApp
          </a>
        </div>
      </aside>
    </div>
  </main>

  <!-- Modal de Confirmación: Turno solicitado correctamente -->
  <div class="modal" id="successModal" aria-hidden="true" role="dialog" aria-labelledby="successTitle">
    <div class="modal__backdrop"></div>
    <div class="modal__dialog booking-success-modal">
      <div class="booking-success__icon" aria-hidden="true">✓</div>
      <h2 class="booking-success__title" id="successTitle">¡Turno solicitado correctamente!</h2>
      <p class="booking-success__text">
        Tu solicitud ya quedó registrada en la agenda de <strong>STYLOS SALON UNISEX</strong>. Anita la revisará y te confirmará a la brevedad.
      </p>

      <div class="booking-summary" id="bookingSummary"></div>

      <div class="booking-success__actions">
        <a href="#" id="bookingWaLink" target="_blank" rel="noopener noreferrer" class="btn btn--outline" style="width: 100%;">
          Avisar también por WhatsApp
        </a>
        <a href="index.html" class="btn btn--primary" style="width: 100%;">
          Volver al inicio
        </a>
      </div>
    </div>
  </div>

  <script src="js/reservar.js"></script>
</body>
</html>
