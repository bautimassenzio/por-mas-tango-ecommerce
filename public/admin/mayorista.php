<?php
require_once __DIR__ . '/src/AdminLayout.php';

ob_start();
?>

<!-- Filtro por Fecha -->
<div class="bg-white border border-stone-200/60 p-4 rounded-sm flex flex-wrap items-center justify-between gap-4 shadow-2xs">
    <div class="flex items-center gap-2 flex-wrap text-xs font-medium text-stone-600">
        <span>Filtrar Desde:</span>
        <input type="date" id="filtro-desde" class="border border-stone-200 p-1.5 rounded-sm focus:outline-stone-400 bg-[#fcfbf7]">
        
        <span class="ml-2">Hasta:</span>
        <input type="date" id="filtro-hasta" class="border border-stone-200 p-1.5 rounded-sm focus:outline-stone-400 bg-[#fcfbf7]">
        
        <button id="btn-filtrar" class="bg-stone-900 text-white px-4 py-1.5 rounded-sm font-semibold uppercase tracking-wider text-[10px] hover:bg-stone-700 transition cursor-pointer ml-2">Filtrar</button>
        <button id="btn-limpiar" class="border border-stone-200 text-stone-500 px-3 py-1.5 rounded-sm font-semibold uppercase tracking-wider text-[10px] hover:bg-stone-50 transition cursor-pointer">Limpiar</button>
    </div>
</div>

<!-- Tabla Súper Limpia -->
<div class="bg-white rounded-sm border border-stone-200/60 shadow-xs overflow-hidden mt-4">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-stone-600">
            <thead class="bg-[#fcfbf7] text-stone-400 text-[10px] font-bold uppercase tracking-widest border-b border-stone-200/60">
                <tr>
                    <th class="p-4">Nombre</th>
                    <th class="p-4">Teléfono</th>
                    <th class="p-4">Gmail / Email</th>
                    <th class="p-4">Fecha</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100" id="tabla-mayoristas-body">
                <tr>
                    <td colspan="4" class="p-8 text-center text-stone-400 text-sm">Cargando pedidos mayoristas...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Contenedor para Paginación -->
    <div id="paginacion-container" class="p-4 border-t border-stone-100 flex justify-between items-center text-xs text-stone-500"></div>
</div>

<!-- Modal Detalle del Pedido -->
<div id="modal-detalle" class="fixed inset-0 bg-stone-900/40 backdrop-blur-xs flex items-center justify-center p-4 z-50 hidden">
    <div class="bg-white border border-stone-200 rounded-sm shadow-xl max-w-lg w-full p-6 flex flex-col gap-4">
        <div class="flex items-center justify-between border-b border-stone-100 pb-3">
            <h3 class="text-sm font-bold text-stone-800 uppercase tracking-wider" id="modal-nombre">Detalle del Cliente</h3>
            <button id="btn-cerrar-modal" class="text-stone-400 hover:text-stone-700 text-lg leading-none cursor-pointer">&times;</button>
        </div>
        
        <div class="space-y-3 text-xs text-stone-700">
            <div class="grid grid-cols-2 gap-2 bg-[#fcfbf7] p-3 rounded-sm border border-stone-200/60">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400 block">Empresa</span>
                    <span id="modal-empresa" class="font-semibold text-stone-800"></span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400 block">Localidad</span>
                    <span id="modal-localidad" class="font-semibold text-stone-800"></span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400 block">Teléfono</span>
                    <span id="modal-telefono" class="font-mono text-stone-800"></span>
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400 block">Email</span>
                    <span id="modal-email" class="text-stone-800 break-all"></span>
                </div>
                <div class="col-span-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400 block">Fecha de Registro</span>
                    <span id="modal-fecha" class="font-mono text-stone-600"></span>
                </div>
            </div>

            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400 block mb-1">Consulta / Mensaje</span>
                <div id="modal-consulta" class="bg-[#fcfbf7] p-3 rounded-sm border border-stone-200/60 leading-relaxed max-h-48 overflow-y-auto whitespace-pre-wrap"></div>
            </div>
        </div>

        <div class="flex justify-end pt-2">
            <button id="btn-cerrar-modal-footer" class="bg-stone-900 text-white px-4 py-1.5 rounded-sm text-xs font-semibold uppercase tracking-wider hover:bg-stone-700 transition cursor-pointer">Cerrar</button>
        </div>
    </div>
</div>

<?php
$contenido = ob_get_clean();
copiar_admin_layout($contenido, "Pedidos Mayoristas", 'pedidos_mayoristas', 'js/mayorista.js');
?>