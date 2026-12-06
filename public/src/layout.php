<?php
// src/layout.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function copiar_diseño_base($contenido, $titulo = "Más Tango Con Vos - Indumentaria con Alma de Barrio") {
    $cantidad_carrito = 0;
    $items_carrito = [];
    
    if (isset($_SESSION['carrito'])) {
        $items_carrito = $_SESSION['carrito'];
        foreach ($items_carrito as $item) {
            $cantidad_carrito += $item['cantidad'];
        }
    }
    
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($titulo) ?></title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..700;1,400..700&family=Plus+Jakarta+Sans:wght@300;400;600&display=swap" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
        <style>
            .font-serif { font-family: 'Playfair Display', Georgia, serif; }
            .font-sans { font-family: 'Plus Jakarta Sans', sans-serif; }
            body { overflow-x: hidden; }
        </style>
    </head>
    <body class="bg-[#fcfbf7] text-[#1a1a1a] font-sans antialiased flex flex-col min-h-screen">

        <!-- Navbar Clásico -->
        <nav class="border-b border-stone-200 sticky top-0 bg-[#fcfbf7]/90 backdrop-blur-md z-40">
            <div class="max-w-6xl mx-auto px-4 h-20 flex items-center justify-between">
                
                <!-- Botón Hamburguesa (Solo Móvil) -->
                <button id="btn-menu-open" class="md:hidden p-2 text-stone-800 hover:text-stone-500 transition cursor-pointer focus:outline-none">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <!-- Brand/Logo -->
                <div class="text-2xl font-serif font-bold tracking-tight">
                    <a href="index.php">Más Tango Con Vos<span class="text-stone-400 font-light">.</span></a>
                </div>
                
                <!-- Menú Desktop (Oculto en celular) -->
                <div class="hidden md:flex space-x-8 text-xs font-semibold uppercase tracking-widest text-stone-600">
                    <a href="index.php" class="text-black hover:text-stone-500 transition">Colección</a>
                    <a href="historia.php" class="hover:text-stone-500 transition">Nuestra Historia</a>
                    <a href="envios.php" class="hover:text-stone-500 transition">Envíos</a>
                    <a href="mayorista.php" class="text-amber-800 hover:text-amber-900 font-bold transition flex items-center gap-1"><span>Ventas Por Mayor</span></a>
                </div>

                <!-- Contenedor del Carrito con Posición Relativa -->
                <div class="relative" id="contenedor-carrito-dropdown">
                    <!-- Botón disparador -->
                    <button id="btn-carrito-toggle" class="relative p-2 text-stone-800 hover:text-stone-500 transition cursor-pointer flex items-center focus:outline-none">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.2" stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                        </svg>
                        <span class="absolute top-1 right-1 bg-black text-white text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center">
                            <?= $cantidad_carrito ?>
                        </span>
                    </button>

                    <!-- Menú Desplegable (Dropdown adaptado a pantallas chicas) -->
                    <div id="carrito-dropdown" class="hidden absolute right-[-16px] sm:right-0 mt-2 w-80 max-w-[calc(100vw-32px)] bg-white border border-stone-200 shadow-xl rounded-sm z-50 transform origin-top-right transition-all">
                        <div class="p-4 border-b border-stone-100">
                            <h3 class="font-serif text-sm font-bold italic text-stone-900">Tu Carrito</h3>
                        </div>

                        <!-- Lista de productos -->
                        <div class="max-h-64 overflow-y-auto divide-y divide-stone-100">
                            <?php if (empty($items_carrito)): ?>
                                <div class="p-6 text-center text-xs text-stone-400 italic">
                                    El carrito está vacío.
                                </div>
                            <?php else: ?>
                                <?php foreach ($items_carrito as $id => $item): ?>
                                    <div class="p-3 flex items-center gap-3 hover:bg-stone-50 transition">
                                        <div class="w-10 h-12 bg-stone-100 flex-shrink-0 rounded-sm overflow-hidden border border-stone-200/50">
                                            <img src="<?= htmlspecialchars($item['imagen'] ?? 'img/default.jpg') ?>" alt="<?= htmlspecialchars($item['nombre'] ?? 'Remera') ?>" class="w-full h-full object-cover">
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <h4 class="text-xs font-semibold text-stone-900 truncate"><?= htmlspecialchars($item['nombre'] ?? 'Remera') ?></h4>
                                            <p class="text-[10px] text-stone-400 mt-0.5">Cant: <?= $item['cantidad'] ?> · Talle <?= htmlspecialchars($item['talle'] ?? '') ?></p>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-xs font-mono font-bold text-stone-900">
                                                $<?= number_format(($item['precio'] ?? 0) * $item['cantidad'], 0, ',', '.') ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Acciones del Dropdown -->
                        <?php if (!empty($items_carrito)): ?>
                            <div class="p-3 bg-stone-50 border-t border-stone-100 space-y-2">
                                <a href="carrito.php" class="block w-full text-center bg-stone-950 text-white text-[11px] font-semibold uppercase tracking-widest py-2.5 rounded-sm hover:bg-stone-900 transition">
                                    Ver Carrito Detallado
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Menú Lateral Móvil (Drawer) -->
        <div id="mobile-menu" class="fixed inset-0 z-50 hidden">
            <!-- Overlay oscuro de fondo -->
            <div id="mobile-menu-overlay" class="absolute inset-0 bg-stone-900/40 opacity-0 transition-opacity duration-300 ease-in-out"></div>
            
            <!-- Contenedor del Menú -->
            <div id="mobile-menu-content" class="absolute inset-y-0 left-0 w-4/5 max-w-sm bg-[#fcfbf7] p-6 shadow-2xl transform -translate-x-full transition-transform duration-300 ease-in-out flex flex-col justify-between">
                <div>
                    <!-- Cabecera del drawer -->
                    <div class="flex items-center justify-between pb-6 border-b border-stone-200">
                        <span class="font-serif font-bold text-xl">Navegación</span>
                        <button id="btn-menu-close" type="button" class="p-1 text-stone-500 hover:text-stone-900 transition focus:outline-none cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Links de navegación móvil -->
                    <div class="py-8 flex flex-col space-y-6 text-sm font-semibold uppercase tracking-widest text-stone-700">
                        <a href="index.php" class="hover:text-black transition">Colección</a>
                        <a href="historia.php" class="hover:text-black transition">Nuestra Historia</a>
                        <a href="envios.php" class="hover:text-black transition">Envíos</a>
                        <a href="mayorista.php" class="text-amber-800 hover:text-amber-900 font-bold transition">Ventas Por Mayor</a>
                    </div>
                </div>

                <!-- Footer del menú móvil -->
                <div class="border-t border-stone-200 pt-4 text-center text-[11px] text-stone-400">
                    <p class="font-serif italic text-stone-600 mb-1">Más Tango Con Vos</p>
                    <p>Indumentaria con Alma de Barrio</p>
                </div>
            </div>
        </div>

        <!-- Contenido Dinámico de la Vista -->
        <div class="flex-1">
            <?= $contenido ?>
        </div>

        <!-- Footer Centrado -->
        <footer class="border-t border-stone-200 bg-[#f5f4ee] py-8 text-center text-xs text-stone-500 tracking-wide mt-auto">
            <div class="max-w-6xl mx-auto px-4 flex flex-col items-center gap-3">
                
                <!-- Nombre y Derechos (Centrado Principal) -->
                <div class="text-center">
                    <p class="font-serif italic text-base text-stone-800 mb-0.5">Más Tango Con Vos</p>
                    <p>&copy; <?= date('Y') ?> — Todos los derechos reservados.</p>
                </div>

                <!-- Créditos de Desarrollo (Ubicado abajo de forma sutil) -->
                <div class="text-stone-400 text-[11px] pt-1">
                    Desarrollado por 
                    <a href="https://www.linkedin.com/in/bautista-massenzio-08978b303/" 
                       target="_blank" 
                       rel="noopener noreferrer" 
                       class="text-stone-600 hover:text-black font-semibold transition underline underline-offset-2">
                        Bautista Massenzio
                    </a>
                </div>

            </div>
        </footer>

        <!-- Lógica Interactiva (Dropdown + Mobile Menu) -->
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                // --- LÓGICA DEL CARRITO DROPDOWN ---
                const btnCarritoToggle = document.getElementById('btn-carrito-toggle');
                const carritoDropdown = document.getElementById('carrito-dropdown');

                if (btnCarritoToggle && carritoDropdown) {
                    btnCarritoToggle.addEventListener('click', (e) => {
                        e.stopPropagation();
                        carritoDropdown.classList.toggle('hidden');
                    });

                    document.addEventListener('click', (e) => {
                        if (!carritoDropdown.contains(e.target) && !btnCarritoToggle.contains(e.target)) {
                            carritoDropdown.classList.add('hidden');
                        }
                    });
                }

                // --- LÓGICA DEL MENÚ MÓVIL ---
                const btnMenuOpen = document.getElementById('btn-menu-open');
                const btnMenuClose = document.getElementById('btn-menu-close');
                const mobileMenu = document.getElementById('mobile-menu');
                const menuOverlay = document.getElementById('mobile-menu-overlay');
                const menuContent = document.getElementById('mobile-menu-content');

                function openMenu(e) {
                    if(e) e.preventDefault();
                    
                    mobileMenu.classList.remove('hidden');
                    void mobileMenu.offsetWidth; 
                    
                    menuOverlay.classList.remove('opacity-0');
                    menuOverlay.classList.add('opacity-100');
                    menuContent.classList.remove('-translate-x-full');
                    menuContent.classList.add('translate-x-0');
                }

                function closeMenu(e) {
                    if(e) e.preventDefault();
                    
                    menuOverlay.classList.remove('opacity-100');
                    menuOverlay.classList.add('opacity-0');
                    menuContent.classList.remove('translate-x-0');
                    menuContent.classList.add('-translate-x-full');
                    
                    setTimeout(() => {
                        mobileMenu.classList.add('hidden');
                    }, 300);
                }

                if (btnMenuOpen && btnMenuClose && menuOverlay) {
                    btnMenuOpen.addEventListener('click', openMenu);
                    btnMenuClose.addEventListener('click', closeMenu);
                    menuOverlay.addEventListener('click', closeMenu);
                }
            });
        </script>
    </body>
    </html>
    <?php
}