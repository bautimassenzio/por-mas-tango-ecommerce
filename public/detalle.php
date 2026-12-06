<?php
// public/detalle.php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/layout.php';

// Capturamos el ID de la URL para pasarlo al template
$id_producto = isset($_GET['id']) ? (int)$_GET['id'] : 0;

ob_start();
?>

<main class="max-w-4xl mx-auto px-4 py-16 grid grid-cols-1 md:grid-cols-2 gap-12" id="contenedor-detalle" data-producto-id="<?= $id_producto ?>">
    <p class="text-stone-400 font-sans text-xs tracking-widest uppercase text-center col-span-full py-12">
        Cargando Producto...
    </p>
</main>

<script src="js/detalle.js"></script>

<?php
$contenido = ob_get_clean();
copiar_diseño_base($contenido, "Detalle - Más Tango Con Vos");
?>