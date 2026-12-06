<?php
// public/carrito.php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/layout.php';

ob_start();
?>

<main class="max-w-4xl mx-auto px-4 py-12 md:py-16">
    <div class="mb-12 text-center md:text-left">
        <h1 class="font-serif text-3xl text-stone-900">Tu Carrito de Compras</h1>
        <div class="w-12 h-[1px] bg-stone-300 mt-4 mx-auto md:mx-0"></div>
    </div>

    <div id="contenedor-carrito">
        <p class="text-stone-400 font-sans text-xs tracking-widest uppercase text-center py-12">
            Cargando Carrito...
        </p>
    </div>
</main>

<script src="js/carrito.js"></script>

<?php
$contenido = ob_get_clean();
copiar_diseño_base($contenido, "Tu Carrito - Más Tango Con Vos");
?>