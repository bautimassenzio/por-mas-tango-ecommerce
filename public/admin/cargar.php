<?php
require_once __DIR__ . '/src/AdminLayout.php';

ob_start();
?>

<form id="form-cargar-producto" class="bg-white rounded-sm border border-stone-200/60 shadow-xs p-6 space-y-6 max-w-2xl" enctype="multipart/form-data">
    <div>
        <label class="block text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-2">Nombre del Artículo</label>
        <input type="text" name="nombre" required placeholder="Ej: Remera 'La Cumparsita'" class="w-full border border-stone-200 rounded-sm px-4 py-2.5 text-sm focus:outline-stone-800">
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
        <div>
            <label class="block text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-2">Precio ($)</label>
            <input type="number" name="precio" required placeholder="22000" class="w-full border border-stone-200 rounded-sm px-4 py-2.5 text-sm focus:outline-stone-800">
        </div>
        <div>
            <label class="block text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-2">Etiqueta / Tag</label>
            <select name="tag" class="w-full border border-stone-200 bg-white rounded-sm px-4 py-2.5 text-sm focus:outline-stone-800">
                <option value="">Ninguno</option>
                <option value="Destacado">Destacado</option>
                <option value="Nueva Colección">Nueva Colección</option>
                <option value="Últimas unidades">Últimas unidades</option>
            </select>
        </div>
    </div>
    <div>
        <label class="block text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-2">Descripción</label>
        <textarea name="descripcion" rows="3" class="w-full border border-stone-200 rounded-sm px-4 py-2.5 text-sm focus:outline-stone-800"></textarea>
    </div>
    <div>
        <label class="block text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-2">Imágenes de la Prenda</label>
        
        <!-- Input selector -->
        <div class="border border-dashed border-stone-300 rounded-sm p-6 text-center bg-stone-50/50 mb-4">
            <input type="file" id="input-imagenes" name="imagenes[]" accept="image/*" multiple class="text-xs text-stone-500 file:mr-4 file:py-2 file:px-4 file:border-0 file:text-xs file:font-semibold file:bg-stone-900 file:text-white hover:file:bg-stone-800 transition cursor-pointer">
            <p class="text-[11px] text-stone-400 mt-2">Podés seleccionar varios archivos manteniendo presionado Ctrl / Cmd.</p>
        </div>

        <!-- Contenedor de Previsualización y Drag & Drop -->
        <div id="preview-galeria" class="grid grid-cols-2 sm:grid-cols-4 gap-4 hidden">
            <!-- Las tarjetas arrastrables se renderizan dinámicamente con JS -->
        </div>
    </div>

    <div class="flex gap-3 justify-end pt-4 border-t border-stone-100">
        <a href="index.php" class="border border-stone-200 text-stone-600 text-xs font-semibold uppercase tracking-widest px-4 py-2.5 rounded-sm hover:bg-stone-50 transition">Cancelar</a>
        <button type="submit" class="bg-black text-white text-xs font-semibold uppercase tracking-widest px-5 py-2.5 rounded-sm hover:bg-stone-800 transition cursor-pointer">Guardar Artículo</button>
    </div>
</form>

<?php
$contenido = ob_get_clean();
copiar_admin_layout($contenido, "Dar de Alta una Prenda", 'cargar', 'js/cargar.js');
?>