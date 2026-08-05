<?php
require_once __DIR__ . '/src/AdminLayout.php';

ob_start();

?>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
    <div class="bg-white p-6 rounded-sm border border-stone-200/60 shadow-xs">
        <span class="text-[10px] font-bold text-stone-400 uppercase tracking-widest">Facturación Mensual</span>
        <p class="text-2xl font-serif font-bold text-stone-900 mt-2" id="kpi-facturacion">$0</p>
    </div>
    <div class="bg-white p-6 rounded-sm border border-stone-200/60 shadow-xs">
        <span class="text-[10px] font-bold text-stone-400 uppercase tracking-widest">Pedidos Pendientes</span>
        <p class="text-2xl font-serif font-bold text-amber-700 italic mt-2" id="kpi-pendientes">0 nuevos</p>
    </div>
    <div class="bg-white p-6 rounded-sm border border-stone-200/60 shadow-xs">
        <span class="text-[10px] font-bold text-stone-400 uppercase tracking-widest">Productos Activos</span>
        <p class="text-2xl font-serif font-bold text-stone-900 mt-2" id="contador-productos">0 artículos</p>
    </div>
</div>

<div class="bg-white rounded-sm border border-stone-200/60 shadow-xs overflow-hidden">
    <div class="p-5 border-b border-stone-100 flex justify-between items-center">
        <h2 class="font-serif text-lg font-bold text-stone-900">Catálogo en Sistema</h2>
        <a href="cargar.php" class="bg-black text-white text-xs font-semibold uppercase tracking-widest px-4 py-2.5 rounded-sm hover:bg-stone-800 transition">
            + Nueva Remera
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-stone-600">
            <thead class="bg-[#fcfbf7] text-stone-400 text-[10px] font-bold uppercase tracking-widest border-b border-stone-200/60">
                <tr>
                    <th class="p-4">Prenda</th>
                    <th class="p-4">Precio</th>
                    <th class="p-4">Stock en Taller</th>
                    <th class="p-4 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100" id="tabla-productos-body">
                <tr>
                    <td colspan="4" class="p-8 text-center text-stone-400 text-sm">
                        Cargando productos...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php
$contenido = ob_get_clean();
copiar_admin_layout($contenido, "Resumen de Actividad", 'dashboard', 'js/admin.js');
?>