<?php
// src/Adminlayout.php

session_start();

if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: login.php');
    exit;
}

/**
 * Renderiza el layout base del panel de administración.
 * 
 * @param string $contenido       HTML del contenido principal (todo lo que va dentro de <main>)
 * @param string $titulo          Título de la página (para el <title> y el <h1> del header)
 * @param string $pagina_activa   Identificador de la página activa en el sidebar
 *                                Opciones: 'dashboard', 'pedidos_pendientes', 'pedidos_historial', 'despachos', 'pedidos_mayoristas'
 * @param string $script_extra    Ruta opcional de un JS adicional a cargar (ej: 'js/admin.js')
 * @param array  $opciones        Array asociativo con opciones extra:
 *                                - 'h1_class' => clases extra para el h1 (ej: 'text-amber-800 italic')
 *                                - 'main_class' => clases extra para el main
 *                                - 'main_extra' => HTML extra antes de cerrar </main>
 */
function copiar_admin_layout($contenido, $titulo = "Panel de Control", $pagina_activa = 'dashboard', $script_extra = '', $opciones = []) {
    $h1_class = $opciones['h1_class'] ?? 'text-stone-900';
    $main_class = $opciones['main_class'] ?? 'space-y-6';
    
    // Mapeo de páginas a sus URLs
    $nav_items = [
        'dashboard'          => ['label' => 'Dashboard',          'url' => 'index.php'],
        'pedidos_pendientes' => ['label' => 'Pedidos Pendientes',  'url' => 'pedidos-pendientes.php'],
        'pedidos_historial'  => ['label' => 'Historial de Pedidos','url' => 'pedidos-historial.php'],
        'despachos'          => ['label' => 'Despachos de pedidos','url' => 'despachos.php'],
        'pedidos_mayoristas' => ['label' => 'Pedidos Mayoristas',  'url' => 'mayorista.php'],
    ];
    
    // Sanitizamos los datos de la sesión para mostrarlos de forma segura
    $admin_name = htmlspecialchars($_SESSION['admin_name'] ?? 'Admin');
    $admin_role = htmlspecialchars($_SESSION['admin_role'] ?? 'Administrador');
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($titulo) ?> - Más Tango Con Vos Admin</title>
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..700;1,400..700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Plus Jakarta Sans', sans-serif; }
            .font-serif { font-family: 'Playfair Display', Georgia, serif; }
        </style>
    </head>
    <body class="bg-[#f9f8f3] text-stone-800 flex min-h-screen antialiased">

        <!-- Sidebar Desktop -->
        <aside id="sidebar-desktop" class="w-64 bg-[#141412] text-stone-400 flex flex-col justify-between hidden md:flex border-r border-stone-200/10 flex-shrink-0">
            <div>
                <div class="text-white font-serif font-bold text-xl tracking-wide px-6 pt-6 pb-8">
                    Más Tango Con Vos<span class="text-[#c5a880] font-sans text-xs uppercase tracking-widest block mt-1 font-light">Control Panel</span>
                </div>
                <nav class="space-y-1 px-3">
                    <?php foreach ($nav_items as $key => $item): 
                        $activo = ($key === $pagina_activa);
                    ?>
                        <a href="<?= $item['url'] ?>" 
                           class="flex items-center gap-3 px-4 py-2.5 rounded-sm transition text-xs font-semibold uppercase tracking-widest
                                  <?= $activo 
                                      ? 'bg-[#22211e] text-[#c5a880] border-l-2 border-[#c5a880]' 
                                      : 'hover:bg-[#1c1b18] hover:text-stone-200 border-l-2 border-transparent' ?>">
                            <?= htmlspecialchars($item['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>
            
            <!-- Datos de sesión dinámicos + Logout (Desktop) -->
            <div class="text-[11px] uppercase tracking-wider text-stone-500 border-t border-stone-800/60 pt-4 pb-6 px-6 font-medium space-y-2">
                <div>
                    <span class="text-stone-400 block font-semibold truncate"><?= $admin_name ?></span>
                    <span class="text-stone-600 text-[10px] lowercase italic tracking-normal block"><?= $admin_role ?></span>
                </div>
                <a href="logout.php" class="inline-flex items-center gap-1.5 text-red-400/70 hover:text-red-400 transition pt-1 tracking-normal normal-case font-semibold">
                    Cerrar sesión 
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
                    </svg>
                </a>
            </div>
        </aside>

        <!-- Overlay móvil -->
        <div id="mobile-overlay" class="fixed inset-0 bg-stone-950/40 z-30 hidden md:hidden"></div>

        <!-- Sidebar Móvil (Drawer) -->
        <aside id="sidebar-mobile" class="fixed inset-y-0 left-0 w-64 bg-[#141412] text-stone-400 z-40 transform -translate-x-full transition-transform duration-300 ease-in-out md:hidden flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between text-white font-serif font-bold text-xl tracking-wide px-6 pt-6 pb-8">
                    Más Tango Con Vos
                    <button id="btn-cerrar-sidebar" class="text-stone-500 hover:text-white transition cursor-pointer p-1">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <nav class="space-y-1 px-3">
                    <?php foreach ($nav_items as $key => $item): 
                        $activo = ($key === $pagina_activa);
                    ?>
                        <a href="<?= $item['url'] ?>" 
                           class="flex items-center gap-3 px-4 py-2.5 rounded-sm transition text-xs font-semibold uppercase tracking-widest
                                  <?= $activo 
                                      ? 'bg-[#22211e] text-[#c5a880] border-l-2 border-[#c5a880]' 
                                      : 'hover:bg-[#1c1b18] hover:text-stone-200 border-l-2 border-transparent' ?>">
                            <?= htmlspecialchars($item['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>
            
            <!-- Datos de sesión dinámicos + Logout (Móvil) -->
            <div class="text-[11px] uppercase tracking-wider text-stone-500 border-t border-stone-800/60 pt-4 pb-6 px-6 font-medium space-y-2">
                <div>
                    <span class="text-stone-400 block font-semibold truncate"><?= $admin_name ?></span>
                    <span class="text-stone-600 text-[10px] lowercase italic tracking-normal block"><?= $admin_role ?></span>
                </div>
                <a href="logout.php" class="inline-flex items-center gap-1.5 text-red-400/70 hover:text-red-400 transition pt-1 tracking-normal normal-case font-semibold">
                    Cerrar sesión 
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
                    </svg>
                </a>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            <!-- Header -->
            <header class="bg-[#fcfbf7] h-16 border-b border-stone-200/80 px-4 md:px-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <!-- Hamburguesa móvil -->
                    <button id="btn-abrir-sidebar" class="md:hidden p-2 text-stone-600 hover:text-stone-900 transition cursor-pointer focus:outline-none">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                    <h1 class="font-serif text-base md:text-lg font-bold <?= htmlspecialchars($h1_class) ?> italic truncate"><?= htmlspecialchars($titulo) ?></h1>
                </div>

                <div class="flex items-center gap-4">
                    <!-- Campanita de Notificaciones -->
                    <div class="relative inline-block text-left" id="contenedor-notificaciones">
                        <button id="btn-notificaciones" type="button" class="relative p-2 text-stone-500 hover:text-stone-800 transition focus:outline-none cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            <!-- Badge contador -->
                            <span id="badge-notificaciones" class="hidden absolute top-1 right-1 inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-bold leading-none text-white bg-red-600 rounded-full border-2 border-[#fcfbf7]">
                                0
                            </span>
                        </button>

                        <!-- Modal Dropdown Flotante -->
                        <div id="modal-notificaciones" class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-sm border border-stone-200 shadow-xl z-50">
                            <div class="p-3 border-b border-stone-100 flex justify-between items-center bg-stone-50">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-stone-700">Acciones Pendientes</h4>
                                <span id="txt-total-notif" class="text-[10px] bg-stone-200 text-stone-700 font-semibold px-2 py-0.5 rounded-full">0 nuevas</span>
                            </div>

                            <!-- Contenedor con Scroll -->
                            <div id="lista-notificaciones" class="max-h-80 overflow-y-auto divide-y divide-stone-100 text-xs text-stone-600">
                                <div class="p-6 text-center text-stone-400 italic">Cargando novedades...</div>
                            </div>

                            <div class="p-2 border-t border-stone-100 bg-stone-50 text-center">
                                <button onclick="cargarNotificaciones()" class="text-[11px] font-medium text-stone-500 hover:text-stone-800 transition cursor-pointer">
                                    ↻ Actualizar ahora
                                </button>
                            </div>
                        </div>
                    </div>

                    <a href="../index.php" target="_blank" class="text-xs uppercase tracking-widest font-semibold text-stone-500 hover:text-black transition whitespace-nowrap">
                        Ver Tienda ↗
                    </a>
                </div>
            </header>

            <!-- Contenido Principal -->
            <main class="p-4 md:p-6 flex-1 overflow-y-auto max-w-6xl w-full mx-auto <?= htmlspecialchars($main_class) ?>">
                <?= $contenido ?>
            </main>
        </div>

        <!-- Script del menú móvil -->
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const sidebarMobile = document.getElementById('sidebar-mobile');
                const overlay = document.getElementById('mobile-overlay');
                const btnAbrir = document.getElementById('btn-abrir-sidebar');
                const btnCerrar = document.getElementById('btn-cerrar-sidebar');

                function abrir() {
                    sidebarMobile.classList.remove('-translate-x-full');
                    sidebarMobile.classList.add('translate-x-0');
                    overlay.classList.remove('hidden');
                }

                function cerrar() {
                    sidebarMobile.classList.remove('translate-x-0');
                    sidebarMobile.classList.add('-translate-x-full');
                    overlay.classList.add('hidden');
                }

                if (btnAbrir) btnAbrir.addEventListener('click', abrir);
                if (btnCerrar) btnCerrar.addEventListener('click', cerrar);
                if (overlay) overlay.addEventListener('click', cerrar);
            });
        </script>

        <!-- Scripts comunes -->
        <script src="js/componentes.js"></script>
        <script src="js/notificaciones.js"></script>
        <?php if ($script_extra): ?>
            <script src="<?= htmlspecialchars($script_extra) ?>"></script>
        <?php endif; ?>
    </body>
    </html>
    <?php
}