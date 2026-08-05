<?php
require_once __DIR__ . '/src/AdminLayout.php';

ob_start();
?>

<!-- Barra superior de Filtrado por Fecha -->
<div class="bg-white border border-stone-200/60 p-4 rounded-sm flex flex-wrap items-center justify-between gap-4 shadow-2xs">
    <div class="flex items-center gap-2 flex-wrap text-xs font-medium text-stone-600">
        <span>Filtrar Desde:</span>
        <input type="date" id="filtro-desde" class="border border-stone-200 p-1.5 rounded-sm focus:outline-stone-400 bg-[#fcfbf7]">
        <span class="ml-2">Hasta:</span>
        <input type="date" id="filtro-hasta" class="border border-stone-200 p-1.5 rounded-sm focus:outline-stone-400 bg-[#fcfbf7]">
        
        <button id="btn-filtrar" class="bg-stone-900 text-white px-4 py-1.5 rounded-sm font-semibold uppercase tracking-wider text-[10px] hover:bg-stone-700 transition cursor-pointer ml-2">Filtrar</button>
        <button id="btn-limpiar" class="border border-stone-200 text-stone-500 px-3 py-1.5 rounded-sm font-semibold uppercase tracking-wider text-[10px] hover:bg-stone-50 transition cursor-pointer">Limpiar</button>
    </div>
    <span class="text-[10px] text-stone-400 italic font-medium">* Por defecto se exponen los últimos 30 días.</span>
</div>

<!-- Tabla -->
<div class="bg-white rounded-sm border border-stone-200/60 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-stone-600">
            <thead class="bg-[#fcfbf7] text-stone-400 text-[10px] font-bold uppercase tracking-widest border-b border-stone-200/60">
                <tr>
                    <th class="p-4">Cliente</th>
                    <th class="p-4">Fecha</th>
                    <th class="p-4">Prendas</th>
                    <th class="p-4">Monto</th>
                    <th class="p-4">Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100" id="tabla-pedidos-body" data-modo="Historial">
                <tr><td colspan="6" class="p-8 text-center text-stone-400 text-sm">Cargando base de datos histórica...</td></tr>
            </tbody>
        </table>
        <!-- Contenedor para la paginación (colocalo debajo de la tabla en tu HTML) -->
        <div id="paginacion-container" class="flex justify-between items-center mt-6 pt-4 border-t border-stone-100"></div>
    </div>
</div>

<?php
$contenido = ob_get_clean();
copiar_admin_layout($contenido, "Historial de Órdenes", 'pedidos_historial', 'js/pedidos.js');
?>

<!-- Modal de Detalles de Pedido (se renderiza fuera del layout por ser fixed) -->
<div id="modal-pedido" class="hidden fixed inset-0 bg-stone-950/40 backdrop-blur-sm z-50 flex items-center justify-center p-4 animate-fade-in">
    <div class="bg-white w-full max-w-2xl rounded-sm shadow-xl border border-stone-200/80 flex flex-col max-h-[90vh]">
        
        <!-- Encabezado -->
        <div class="p-4 border-b border-stone-100 flex justify-between items-center bg-stone-50">
            <div>
                <h3 class="text-sm font-semibold text-stone-900">Detalles del Pedido #<span id="modal-id-txt"></span></h3>
                <p class="text-xs text-stone-400 font-mono" id="modal-fecha-txt"></p>
            </div>
            <button onclick="cerrarModal()" class="text-stone-400 hover:text-stone-600 p-1 text-lg font-medium">&times;</button>
        </div>

        <!-- Contenido General (Scrollable) -->
        <div class="p-6 overflow-y-auto space-y-6 text-sm">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-stone-400 mb-2">Cliente y Entrega</h4>
                    <p class="font-semibold text-stone-900 mb-0.5" id="modal-cliente"></p>
                    <p class="text-xs text-stone-500" id="modal-contacto"></p>
                    <div class="mt-3 p-2.5 bg-stone-50 border border-stone-100 rounded-sm">
                        <p class="text-xs text-stone-400 uppercase font-semibold mb-1">Dirección de Envío:</p>
                        <p class="text-xs text-stone-600 italic" id="modal-direccion"></p>
                    </div>
                </div>
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-stone-400 mb-2">Productos Solicitados</h4>
                    <div id="modal-items" class="space-y-1.5 max-h-32 overflow-y-auto pr-1"></div>
                    <div class="border-t border-stone-100 mt-3 pt-2 flex justify-between items-baseline">
                        <span class="text-xs font-medium text-stone-500">Monto Total:</span>
                        <span class="text-base font-serif font-bold text-stone-900" id="modal-total"></span>
                    </div>
                </div>
            </div>

            <div class="border-t border-stone-100 pt-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-stone-400 mb-3">Comprobante de Pago</h4>
                <div class="bg-stone-50 border border-stone-100 rounded-sm p-2 flex justify-center items-center min-h-[200px] overflow-hidden max-h-[350px]">
                    <img id="modal-comprobante-img" src="" alt="Comprobante de pago" class="max-w-full max-h-[330px] object-contain hidden" />
                    <p id="modal-comprobante-placeholder" class="text-xs text-stone-400 italic">No se adjuntó ninguna imagen o archivo de comprobante.</p>
                </div>
            </div>
        </div>

        <!-- Botones de Acción -->
        <div class="p-4 border-t border-stone-100 bg-stone-50 flex justify-between gap-3">
            <button onclick="cerrarModal()" class="px-4 py-2 text-xs font-medium text-stone-500 hover:text-stone-700 bg-white border border-stone-200 rounded-sm">
                Cerrar sin cambios
            </button>
            <div class="flex gap-2">
                <button id="modal-btn-cancelar" class="px-4 py-2 text-xs font-medium text-red-700 bg-red-50 hover:bg-red-100/80 border border-red-200/60 rounded-sm transition">
                    Cancelar Pedido
                </button>
                <button id="modal-btn-completar" class="px-4 py-2 text-xs font-medium text-white bg-stone-900 hover:bg-stone-800 rounded-sm transition shadow-sm">
                    Confirmar Pago y Descontar Stock
                </button>
            </div>
        </div>

    </div>
</div>