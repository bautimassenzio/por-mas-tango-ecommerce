<?php
// public/gracias.php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/layout.php';
require_once __DIR__ . '/src/conexion.php'; 

// Capturamos el ID del pedido que nos mandó el JS por la URL
$pedidoId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pedido = null;

if ($pedidoId > 0) {
    // Consulta limpia sin la columna inexistente
    $stmt = $pdo->prepare("SELECT id, nombre_cliente, total FROM pedidos WHERE id = ? LIMIT 1");
    $stmt->execute([$pedidoId]);
    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Si entran directo sin un ID válido, rebote al inicio
if (!$pedido) {
    header("Location: index.php");
    exit;
}

$formatearPrecio = function($precio) {
    return '$' . number_format($precio, 0, ',', '.');
};

// Empezamos a capturar el contenido específico de esta vista
ob_start(); 
?>

<div class="max-w-md mx-auto px-4 py-16 flex flex-col justify-center items-center text-center">
    
    <!-- Icono de Éxito sutil -->
    <div class="w-16 h-16 bg-stone-900 text-white rounded-full flex items-center justify-center mb-6 shadow-sm">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-8 h-8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
        </svg>
    </div>

    <h1 class="text-2xl font-bold tracking-tight text-stone-950 mb-2">
        ¡Pedido recibido, <?= htmlspecialchars(explode(' ', $pedido['nombre_cliente'])[0]); ?>!
    </h1>
    
    <p class="text-sm text-stone-500 max-w-sm mb-8 leading-relaxed">
        Tu comprobante de transferencia fue subido correctamente. Ahora nuestro equipo va a validar el pago en la cuenta bancaria para empaquetar tus prendas.
    </p>

    <!-- Tarjeta de Resumen Técnico -->
    <div class="w-full bg-white border border-stone-200 rounded-lg p-5 text-left shadow-sm space-y-3 mb-8">
        <div class="flex justify-between text-xs border-b border-stone-100 pb-2.5">
            <span class="text-stone-400">Número de pedido:</span>
            <span class="font-mono font-bold text-stone-900">#<?= str_pad($pedido['id'], 5, '0', STR_PAD_LEFT); ?></span>
        </div>
        <div class="flex justify-between text-xs border-b border-stone-100 pb-2.5">
            <span class="text-stone-400">Estado:</span>
            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-amber-50 text-amber-800 border border-amber-200/50 uppercase tracking-wider">
                Pendiente Verificación
            </span>
        </div>
        <div class="flex justify-between text-sm pt-1">
            <span class="font-medium text-stone-600">Total abonado:</span>
            <span class="font-mono font-bold text-stone-950 text-base"><?= $formatearPrecio($pedido['total']); ?></span>
        </div>
    </div>

    <!-- Acciones -->
    <div class="w-full space-y-3">
        <a href="index.php" class="block w-full bg-stone-900 text-white text-xs font-semibold py-3.5 px-4 rounded-md hover:bg-stone-800 transition-colors tracking-wide shadow-sm">
            Seguir Navegando
        </a>
        <p class="text-[11px] text-stone-400">
            Te enviamos un correo de confirmación de recepción a tu casilla.
        </p>
    </div>
</div>

<?php
$contenido = ob_get_clean(); 
copiar_diseño_base($contenido, "¡Gracias por tu compra! - Más Tango Con Vos");
?>