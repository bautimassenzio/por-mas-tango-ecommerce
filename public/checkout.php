<?php
// public/checkout.php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/layout.php';

ob_start(); 
?>

<main class="max-w-5xl mx-auto w-full py-10 flex-grow">
    <h1 class="font-serif text-3xl font-bold text-stone-950 italic mb-8 border-b border-stone-100 pb-4">Finalizar Pedido</h1>

    <!-- Contenedor en columnas: Izquierda Datos/Pago, Derecha Resumen Temporal -->
    <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
        
        <!-- Columna Principal Formulario (7 columnas de 12) -->
        <div class="md:col-span-7 space-y-6">
            
            <!-- BLOQUE 1: DATOS BANCARIOS (DESTACADO PREMIUM) -->
            <div class="bg-stone-900 text-stone-100 p-6 rounded-sm border border-stone-800 shadow-sm">
                <div class="flex items-center gap-2 mb-4">
                    <span class="inline-block w-2 h-2 bg-[#c5a880] rounded-full animate-pulse"></span>
                    <h2 class="font-serif text-xl italic font-medium text-[#c5a880]">Datos de Transferencia</h2>
                </div>
                <p class="text-xs text-stone-400 uppercase tracking-wider mb-4 leading-relaxed">
                    Realizá la transferencia por el total de tu compra y adjuntá la captura o PDF del comprobante abajo para registrar tu pedido de inmediato.
                </p>
                
                <div class="space-y-3 font-mono text-xs border-t border-stone-800 pt-4 text-stone-300">
                    <div class="flex justify-between border-b border-stone-800/50 pb-2">
                        <span class="text-stone-500">ALIAS:</span>
                        <span class="font-bold text-white select-all">sylos.salon.mp</span>
                    </div>
                    <div class="flex justify-between border-b border-stone-800/50 pb-2">
                        <span class="text-stone-500">CUIL</span>
                        <span class="font-bold text-white select-all">27-06298275-1</span>
                    </div>
                    <div class="flex justify-between border-b border-stone-800/50 pb-2">
                        <span class="text-stone-500">TITULAR:</span>
                        <span class="text-stone-200">Ana Maria Abrego</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-stone-500">BANCO:</span>
                        <span class="text-stone-200">Mercado Pago</span>
                    </div>
                </div>
            </div>

            <!-- BLOQUE 2: FORMULARIO DE CHECKOUT -->
            <form id="form-checkout" class="bg-white border border-stone-200/80 p-6 rounded-sm shadow-sm space-y-5" enctype="multipart/form-data">
                <h2 class="font-serif text-lg font-bold text-stone-950 italic border-b border-stone-100 pb-2">Datos de Entrega y Contacto</h2>
                
                <div>
                    <label class="block text-stone-500 text-[10px] uppercase tracking-widest font-bold mb-1.5">Nombre Completo *</label>
                    <input type="text" name="nombre" required placeholder="Ej: Juan Pérez" 
                           class="w-full bg-stone-50 border border-stone-200 rounded-sm px-3 py-2.5 text-xs focus:outline-none focus:border-stone-950 focus:bg-white transition">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-stone-500 text-[10px] uppercase tracking-widest font-bold mb-1.5">Email *</label>
                        <input type="email" name="email" required placeholder="juan@gmail.com" 
                               class="w-full bg-stone-50 border border-stone-200 rounded-sm px-3 py-2.5 text-xs focus:outline-none focus:border-stone-950 focus:bg-white transition">
                    </div>
                    <div>
                        <label class="block text-stone-500 text-[10px] uppercase tracking-widest font-bold mb-1.5">Teléfono / WhatsApp *</label>
                        <input type="tel" name="telefono" required placeholder="Ej: 2244 15XXXX" 
                               class="w-full bg-stone-50 border border-stone-200 rounded-sm px-3 py-2.5 text-xs focus:outline-none focus:border-stone-950 focus:bg-white transition">
                    </div>
                </div>

<!-- BLOQUE DE ENVÍO / ENTREGA -->
<div class="border-t border-stone-100 pt-4 space-y-4">
    <h3 class="font-serif text-base font-bold text-stone-900 italic">Método de Entrega</h3>
    
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <!-- Opción 1: Retiro / Coordinar -->
        <label class="border border-stone-200 p-4 rounded-sm flex items-start gap-3 cursor-pointer hover:bg-stone-50 transition">
            <input type="radio" name="metodo_entrega" value="coordinar" checked class="mt-1 accent-stone-900">
            <div>
                <span class="block text-xs font-bold text-stone-900 uppercase tracking-wider">Retirar / Coordinar</span>
                <span class="block text-[11px] text-stone-500 mt-1">Acordar entrega en Las Flores (Gratis).</span>
            </div>
        </label>

        <!-- Opción 2: Correo Argentino -->
        <label class="border border-stone-200 p-4 rounded-sm flex items-start gap-3 cursor-pointer hover:bg-stone-50 transition">
            <input type="radio" name="metodo_entrega" value="correo" class="mt-1 accent-stone-900">
            <div>
                <span class="block text-xs font-bold text-stone-900 uppercase tracking-wider">Correo Argentino</span>
                <span class="block text-[11px] text-stone-500 mt-1">Envío a domicilio a todo el país.</span>
            </div>
        </label>
    </div>
</div>

                <!-- FORMULARIO DE DIRECCIÓN (Se muestra/oculta dinámicamente si elige Correo Argentino) -->
                <div id="seccion-direccion-envio" class="hidden border-t border-stone-100 pt-4 space-y-4">
                    <h3 class="font-serif text-base font-bold text-stone-900 italic">Dirección de Envío</h3>
                    
                    <div class="grid grid-cols-3 gap-4">
                        <div class="col-span-1">
                            <label class="block text-stone-500 text-[10px] uppercase tracking-widest font-bold mb-1.5">Código Postal *</label>
                            <input type="text" id="input-cp" name="codigo_postal" placeholder="Ej: 7200" 
                                class="w-full bg-stone-50 border border-stone-200 rounded-sm px-3 py-2.5 text-xs focus:outline-none focus:border-stone-950 focus:bg-white transition">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-stone-500 text-[10px] uppercase tracking-widest font-bold mb-1.5">Provincia</label>
                            <input type="text" id="input-provincia" name="provincia" readonly placeholder="Calculando..." 
                                class="w-full bg-stone-100 border border-stone-200 rounded-sm px-3 py-2.5 text-xs text-stone-500 focus:outline-none cursor-not-allowed">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-stone-500 text-[10px] uppercase tracking-widest font-bold mb-1.5">Localidad *</label>
                            <input type="text" id="input-localidad" name="localidad" placeholder="Ej: Las Flores" 
                                class="w-full bg-stone-50 border border-stone-200 rounded-sm px-3 py-2.5 text-xs focus:outline-none focus:border-stone-950 focus:bg-white transition">
                        </div>
                        <div>
                            <label class="block text-stone-500 text-[10px] uppercase tracking-widest font-bold mb-1.5">Calle y Altura *</label>
                            <input type="text" id="input-calle" name="calle" placeholder="Ej: Av. San Martín 450" 
                                class="w-full bg-stone-50 border border-stone-200 rounded-sm px-3 py-2.5 text-xs focus:outline-none focus:border-stone-950 focus:bg-white transition">
                        </div>
                    </div>
                </div>

                <!-- SUBIDA DEL COMPROBANTE OBLIGATORIO -->
                <div class="border-t border-stone-100 pt-4">
                    <label class="block text-stone-950 text-[10px] uppercase tracking-widest font-bold mb-1.5 flex items-center gap-1">
                        Comprobante de Pago * <span class="text-[#c5a880]">(Captura o PDF)</span>
                    </label>
                    <div class="relative flex items-center justify-center w-full">
                        <label class="flex flex-col items-center justify-center w-full h-32 border-2 border-stone-200 border-dashed rounded-sm cursor-pointer bg-stone-50 hover:bg-stone-100/50 transition">
                            <div class="flex flex-col items-center justify-center pt-5 pb-6 text-center px-4">
                                <p class="text-[11px] text-stone-500 uppercase tracking-wider mb-1"><span class="font-bold text-stone-800">Hacé clic para adjuntar</span> o arrastrá el archivo</p>
                                <p class="text-[10px] text-stone-400 font-mono">JPG, PNG o PDF (Máx. 5MB)</p>
                                <p id="file-name-preview" class="text-xs font-semibold text-emerald-700 hidden mt-2 flex items-center gap-1">✓ Archivo cargado</p>
                            </div>
                            <input id="input-comprobante" type="file" name="comprobante" accept="image/*,application/pdf" required class="hidden" />
                        </label>
                    </div>
                </div>

                <button type="submit" id="btn-confirmar-pedido" 
                        class="w-full bg-stone-950 text-stone-100 text-xs font-semibold uppercase tracking-widest py-3.5 rounded-sm hover:bg-stone-900 transition shadow-md cursor-pointer">
                    Confirmar Pedido
                </button>
            </form>
        </div>

        <!-- Columna Resumen del Carrito -->
        <div class="md:col-span-5 bg-white border border-stone-200/80 p-6 rounded-sm shadow-sm sticky top-24 space-y-4">
            <h2 class="font-serif text-lg font-bold text-stone-950 italic border-b border-stone-100 pb-2 mb-4">Resumen de Compra</h2>
            
            <div id="resumen-productos-checkout" class="divide-y divide-stone-100 max-h-60 overflow-y-auto pr-1">
                <!-- Items dinámicos -->
            </div>

            <!-- desglose de Envío -->
            <div class="border-t border-stone-100 pt-3 flex justify-between items-center text-xs text-stone-600">
                <span>Subtotal productos</span>
                <span id="subtotal-checkout" class="font-mono">$0</span>
            </div>
            <div class="flex justify-between items-center text-xs text-stone-600">
                <span>Costo de envío</span>
                <span id="costo-envio-checkout" class="font-mono">Gratis</span>
            </div>

            <div class="border-t-2 border-stone-950 pt-4 flex justify-between items-center">
                <span class="text-xs uppercase tracking-widest font-bold text-stone-500">Total a abonar</span>
                <span id="total-checkout" class="font-serif text-2xl font-bold text-stone-950">$0</span>
            </div>
        </div>

    </div>
</main>

<script src="js/componentes.js"></script>
<script src="js/checkout.js"></script>
<script>
    // Decorador visual del input file
    const inputComp = document.getElementById('input-comprobante');
    const txtPreview = document.getElementById('file-name-preview');
    if(inputComp) {
        inputComp.addEventListener('change', function() {
            if(this.files && this.files.length > 0) {
                txtPreview.innerText = `✓ ${this.files[0].name}`;
                txtPreview.classList.remove('hidden');
            } else {
                txtPreview.classList.add('hidden');
            }
        });
    }
</script>

<?php
$contenido = ob_get_clean(); 
copiar_diseño_base($contenido, "Finalizar Compra — Más Tango Con Vos");
?>