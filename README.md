# 🛍️ Más Tango Con Vos — E-commerce Web & Módulo Turnero

Sitio web de e-commerce desarrollado para la marca de indumentaria urbana **Más Tango Con Vos**, que además integra un módulo independiente de **gestión de turnos y PWA** para **STYLOS SALON UNISEX** (`/public/peluqueria`).

El proyecto fue construido con **PHP**, **MySQL**, **JavaScript** y **Tailwind CSS / CSS3**, ofreciendo una experiencia moderna, responsive y orientada tanto a la venta online como a la reserva de turnos desde dispositivos móviles.

---

## 🌐 Demo

> **Sitio web:**

```
https://mastangoconvos.com.ar
```

---

## 🚀 Tecnologías

* **PHP 8** — Backend, renderizado dinámico de vistas y API REST JSON.
* **MySQL** — Base de datos relacional para productos, categorías, turnos, horarios y suscripciones push.
* **Tailwind CSS 4** — Framework CSS para el diseño responsive del e-commerce.
* **JavaScript (ES6)** — Interactividad del lado del cliente y consumo de APIs con `fetch`.
* **PWA (Manifest + Service Worker)** — Aplicación web instalable en Android e iOS para la gestión móvil de turnos.
* **Web Push (`minishlink/web-push` + `guzzlehttp/guzzle`)** — Notificaciones push en tiempo real mediante claves VAPID.
* **HTML5 & CSS3** — Estructura semántica y estilos personalizados.

---

## ✨ Funcionalidades

### 🛍️ E-commerce (Más Tango Con Vos)
* 🛍️ Catálogo dinámico de productos.
* 🛒 Carrito de compras con almacenamiento en sesión (`$_SESSION`).
* 👨‍💼 Panel de administración para la gestión del e-commerce.
* 📦 Gestión de productos desde el panel administrativo.
* 📂 Administración de categorías y organización del catálogo.
* 📱 Diseño responsive para dispositivos móviles.
* 🍔 Menú lateral (Drawer) para navegación móvil.
* 📦 Información sobre envíos, venta mayorista e historia de la marca.

### ✂️ Módulo Turnero & PWA (STYLOS SALON UNISEX — `/public/peluqueria`)
* 🌐 **Landing page** responsive con información del salón, servicios, reseñas y estado en vivo (*Abierto ahora / Cerrado*).
* 📅 **Vista de reserva online (`reservar.php`)** con grilla dinámica cada 20 minutos, diferenciación de duración (**Corte 20 min** vs. **Color / Tratamiento 1 h**) y validación anti-solapamientos en MySQL.
* 📱 **Panel de administración PWA (`/peluqueria/admin`)** diseñado *mobile-first* para gestionar la agenda diaria, confirmar pedidos web, agendar turnos manuales, cancelar con confirmación y enviar recordatorios por WhatsApp.
* 🕒 **Gestión flexible de horarios y bloqueos** semanales o por fecha puntual desde el panel.
* 🔔 **Notificaciones Web Push** instantáneas al celular cuando ingresa una nueva solicitud de turno desde la web.
* 🔐 **Seguridad con token Bearer** (`auth.php`) y reglas `.htaccess` para proteger configuración interna y SQL.

---

## ⚙️ Instalación

### 1. Clonar el repositorio

```bash
git clone https://github.com/bautimassenzio/por-mas-tango-ecommerce.git
```

### 2. Ingresar al proyecto e instalar dependencias de Composer

```bash
cd por-mas-tango-ecommerce/public
composer install
```

### 3. Configurar la base de datos

* Crear la base de datos en MySQL (por defecto `ana_remeras` en `src/conexion.php`).
* Para el módulo de peluquería, importar `public/peluqueria/database.sql` en `phpMyAdmin`.

### 4. Iniciar Apache y MySQL

Abrir el panel de control de XAMPP e iniciar **Apache** y **MySQL**.

### 5. Abrir en el navegador

* **E-commerce:** `http://localhost/por-mas-tango-ecommerce/public/`
* **Landing Peluquería:** `http://localhost/por-mas-tango-ecommerce/public/peluqueria/`
* **Panel Agenda PWA:** `http://localhost/por-mas-tango-ecommerce/public/peluqueria/admin/`

---

## 💻 Desarrollo

Proyecto desarrollado por **Bautista Massenzio**.

GitHub:
https://github.com/bautimassenzio

---

## 📄 Licencia

Este proyecto fue desarrollado con fines comerciales para **Más Tango Con Vos** y **STYLOS SALON UNISEX**.
