<?php
require_once __DIR__ . '/src/AdminLayout.php';

ob_start();
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <!-- Formulario principal de datos de la prenda -->
        <form id="form-editar-producto" class="bg-white rounded-sm border border-stone-200/60 shadow-xs p-6 space-y-6" enctype="multipart/form-data">
            <h2 class="font-serif text-base font-bold text-stone-900 border-b pb-2 border-stone-100">1. Datos de la Prenda</h2>
            <input type="hidden" id="prod-id" name="id">
            
            <div>
                <label class="block text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-2">Nombre</label>
                <input type="text" id="nombre" name="nombre" required class="w-full border border-stone-200 rounded-sm px-4 py-2.5 text-sm focus:outline-stone-800">
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label class="block text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-2">Precio ($)</label>
                    <input type="number" id="precio" name="precio" required class="w-full border border-stone-200 rounded-sm px-4 py-2.5 text-sm focus:outline-stone-800">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-2">Tag</label>
                    <select id="tag" name="tag" class="w-full border border-stone-200 bg-white rounded-sm px-4 py-2.5 text-sm focus:outline-stone-800">
                       <option value="">Ninguno</option>
                       <option value="Destacado">Destacado</option>
                       <option value="Nueva Colección">Nueva Colección</option>
                       <option value="Últimas unidades">Últimas unidades</option>
                    </select>
                </div>
            </div>
            
            <div>
                <label class="block text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-2">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="4" class="w-full border border-stone-200 rounded-sm px-4 py-2.5 text-sm focus:outline-stone-800"></textarea>
            </div>

            <!-- Galería e Imágenes actuales -->
            <div class="border-t border-stone-100 pt-4 space-y-4">
                <div class="flex items-center justify-between">
                    <label class="block text-[10px] font-bold text-stone-400 uppercase tracking-widest">Imágenes Actuales (Arrastrá para reordenar)</label>
                    <button type="button" id="btn-guardar-orden" class="hidden text-[10px] font-bold text-stone-700 bg-stone-100 hover:bg-stone-200 px-3 py-1 rounded transition border border-stone-300">
                        Guardar Orden
                    </button>
                </div>
                
                <div id="contenedor-imagenes" class="grid grid-cols-3 sm:grid-cols-4 gap-3">
                    <!-- JS renderizará aquí las miniaturas interactiva con Drag & Drop -->
                </div>

                <!-- Nuevas imágenes -->
                <div class="pt-2">
                    <label class="block text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-2">Agregar Más Imágenes</label>
                    <input type="file" id="nuevas-imagenes" name="imagenes[]" accept="image/*" multiple class="text-xs text-stone-500 file:mr-4 file:py-2 file:px-4 file:border-0 file:text-xs file:font-semibold file:bg-stone-900 file:text-white hover:file:bg-stone-800 transition cursor-pointer">
                    
                    <div id="preview-nuevas-imagenes" class="grid grid-cols-3 sm:grid-cols-4 gap-3 mt-3 hidden">
                        <!-- Preview de nuevos archivos seleccionados -->
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-4 border-t border-stone-100">
                <button type="submit" class="bg-black text-white text-xs font-semibold uppercase tracking-widest px-5 py-2.5 rounded-sm hover:bg-stone-800 transition cursor-pointer">Actualizar Datos e Imágenes</button>
            </div>
        </form>
    </div>

    <div>
        <form id="form-editar-stock" class="bg-white rounded-sm border border-stone-200/60 shadow-xs p-6 space-y-4">
            <h2 class="font-serif text-base font-bold text-stone-900 border-b pb-2 border-stone-100">2. Stock por Talle</h2>
            
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-4">
                    <span class="font-semibold text-sm w-12">Talle S</span>
                    <input type="number" id="stock-talle-1" data-talle-id="1" value="0" min="0" class="input-stock-talle w-full border border-stone-200 rounded-sm px-3 py-1.5 text-sm focus:outline-stone-800">
                </div>
                <div class="flex items-center justify-between gap-4">
                    <span class="font-semibold text-sm w-12">Talle M</span>
                    <input type="number" id="stock-talle-2" data-talle-id="2" value="0" min="0" class="input-stock-talle w-full border border-stone-200 rounded-sm px-3 py-1.5 text-sm focus:outline-stone-800">
                </div>
                <div class="flex items-center justify-between gap-4">
                    <span class="font-semibold text-sm w-12">Talle L</span>
                    <input type="number" id="stock-talle-3" data-talle-id="3" value="0" min="0" class="input-stock-talle w-full border border-stone-200 rounded-sm px-3 py-1.5 text-sm focus:outline-stone-800">
                </div>
                <div class="flex items-center justify-between gap-4">
                    <span class="font-semibold text-sm w-12">Talle XL</span>
                    <input type="number" id="stock-talle-4" data-talle-id="4" value="0" min="0" class="input-stock-talle w-full border border-stone-200 rounded-sm px-3 py-1.5 text-sm focus:outline-stone-800">
                </div>
                <div class="flex items-center justify-between gap-4">
                    <span class="font-semibold text-sm w-12">Talle XXL</span>
                    <input type="number" id="stock-talle-5" data-talle-id="5" value="0" min="0" class="input-stock-talle w-full border border-stone-200 rounded-sm px-3 py-1.5 text-sm focus:outline-stone-800">
                </div>
            </div>

            <div class="pt-4 border-t border-stone-100">
                <button type="submit" class="w-full bg-[#141412] text-[#c5a880] text-xs font-semibold uppercase tracking-widest py-3 rounded-sm hover:bg-black transition cursor-pointer">Sincronizar Stock</button>
            </div>
        </form>
    </div>
</div>

<?php
$contenido = ob_get_clean();
copiar_admin_layout($contenido, "Modificar Prenda & Inventario", 'editar', 'js/editar.js');
?>