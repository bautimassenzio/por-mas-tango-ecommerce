<?php
require_once __DIR__ . '/src/AdminLayout.php';

ob_start();
?>

<div class="bg-white rounded-sm border border-stone-200/60 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-stone-600">
            <thead class="bg-[#fcfbf7] text-stone-400 text-[10px] font-bold uppercase tracking-widest border-b border-stone-200/60">
                <tr>
                    <th class="p-4">Cliente / Envío</th>
                    <th class="p-4">Fecha Pago</th>
                    <th class="p-4">Prendas a Preparar</th>
                    <th class="p-4 text-right">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100" id="tabla-despachos-body">
                <tr>
                    <td colspan="4" class="p-8 text-center text-stone-400 text-sm italic">
                        Buscando paquetes listos para despachar...
                    </td>
                </tr>
            </tbody>
        </table>

        <div id="paginacion-container" class="flex justify-between items-center mt-6 pt-4 border-t border-stone-100"></div>
    </div>
</div>

<?php
$contenido = ob_get_clean();
$opciones = ['h1_class' => 'text-stone-800 font-serif'];
// Vincula automáticamente el layout y carga el archivo JS específico para los despachos
copiar_admin_layout($contenido, "Despacho y Logística", 'despachos', 'js/despachos.js', $opciones);
?>

<!-- Modal de Carga de Tracking (Se renderiza fuera de la estructura principal para evitar problemas de posicionamiento index) -->
<div id="modal-despacho" class="hidden fixed inset-0 bg-stone-950/40 backdrop-blur-xs z-50 flex items-center justify-center p-4 animate-fade-in">
    <div class="bg-white w-full max-w-md rounded-sm shadow-xl border border-stone-200/80 flex flex-col">
        
        <!-- Encabezado -->
        <div class="p-4 border-b border-stone-100 flex justify-between items-center bg-[#fcfbf7]">
            <div>
                <h3 class="text-sm font-semibold text-stone-900 font-serif">Registrar Despacho</h3>
                <p class="text-[10px] text-stone-400 uppercase tracking-wider">Orden #<span id="modal-id-txt"></span></p>
            </div>
            <button onclick="cerrarModalDespacho()" class="text-stone-400 hover:text-stone-600 p-1 text-lg font-medium">&times;</button>
        </div>

        <!-- Contenido del Modal -->
        <div class="p-6 space-y-4 text-sm">
            <input type="hidden" id="despacho-id">

            <div>
                <span class="block text-[10px] uppercase tracking-widest text-stone-400 font-bold mb-1">Destinatario</span>
                <p id="despacho-cliente-txt" class="font-medium text-stone-800"></p>
            </div>

            <div class="p-3 bg-stone-50 border border-stone-100 rounded-sm">
                <span class="block text-[10px] uppercase tracking-widest text-stone-400 font-bold mb-1">Dirección de Envío</span>
                <p id="despacho-direccion-txt" class="text-xs text-stone-600 italic leading-relaxed"></p>
            </div>

            <hr class="border-stone-100 my-2">

            <div>
                <label for="input-tracking" class="block text-[11px] uppercase tracking-widest text-stone-500 font-bold mb-1.5">
                    Código de Seguimiento (Tracking)
                </label>
                <input type="text" id="input-tracking" placeholder="Ej: Correo Arg / AR123456789" 
                    class="w-full border border-stone-200 px-3 py-2 text-sm rounded-sm focus:outline-none focus:border-stone-400 font-mono tracking-wider bg-stone-50/50">
            </div>
        </div>

        <!-- Botones de Acción -->
        <div class="p-4 border-t border-stone-100 bg-stone-50 flex justify-end gap-3">
            <button onclick="cerrarModalDespacho()" class="px-4 py-2 text-xs font-medium text-stone-500 hover:text-stone-700 bg-white border border-stone-200 rounded-sm">
                Cancelar
            </button>
            <button onclick="confirmarDespacho()" class="px-4 py-2 text-xs font-medium text-white bg-stone-900 hover:bg-stone-800 rounded-sm transition shadow-sm">
                Notificar Cliente y Despachar
            </button>
        </div>

    </div>
</div>