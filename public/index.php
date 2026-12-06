<?php
// public/index.php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/layout.php';

ob_start(); 
?>

<header class="max-w-6xl mx-auto px-4 pt-16 pb-12 text-center">
    <span class="text-xs font-semibold tracking-widest uppercase text-stone-400">Indumentaria con Alma de Barrio</span>
    <h2 class="text-4xl md:text-5xl font-serif font-normal italic tracking-tight mt-3 text-stone-900">
        Diseños de tango con impronta clásica.
    </h2>
    <div class="w-16 h-[1px] bg-stone-300 mx-auto mt-6"></div>
</header>

<main class="max-w-6xl mx-auto px-4 pb-24">
    <div id="contenedor-productos" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-8 gap-y-12">
        <p class="text-stone-400 font-sans text-xs tracking-widest uppercase text-center col-span-full py-12">
            Cargando Colección...
        </p>
    </div>
</main>

<script src="js/catalogo.js"></script>

<?php
$contenido = ob_get_clean(); 
copiar_diseño_base($contenido, "Más Tango Con Vos - Tienda de Tango");
?>