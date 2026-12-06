<?php
// mayorista.php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/layout.php';

ob_start();
?>

<div class="max-w-4xl mx-auto px-4 py-12 md:py-16">
    <!-- Encabezado de la Sección -->
    <div class="text-center max-w-2xl mx-auto mb-12">
        <span class="text-xs font-semibold uppercase tracking-widest text-stone-400 block mb-2">Atención Especializada</span>
        <h1 class="font-serif text-3xl md:text-4xl font-bold text-stone-900 tracking-tight mb-4">Ventas al Por Mayor</h1>
        <p class="text-sm text-stone-600 leading-relaxed font-light">
            ¿Tenés una boutique, showroom o querés comercializar nuestras prendas? Ofrecemos condiciones exclusivas y atención personalizada para compras mayoristas.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-start">
        
        <!-- Tarjeta Informativa / Requisitos -->
        <div class="bg-stone-100/60 border border-stone-200/80 p-6 rounded-sm space-y-6">
            <h2 class="font-serif text-lg font-bold text-stone-900 border-b border-stone-200 pb-3 italic">
                Condiciones Generales
            </h2>
            
            <ul class="space-y-4 text-xs text-stone-600 leading-relaxed">
                <li class="flex items-start gap-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 text-stone-800 shrink-0 mt-0.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                    <span><strong>Mínimo de Compra:</strong> Mínimo de 10 prendas variadas por catálogo.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 text-stone-800 shrink-0 mt-0.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                    <span><strong>Envíos Nacionales:</strong> Despachamos a todo el país vía Correo Argentino.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 text-stone-800 shrink-0 mt-0.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                    <span><strong>Atención Directa:</strong> Cotizaciones personalizadas en menos de 24 hs hábiles.</span>
                </li>
            </ul>

            <div class="pt-4 border-t border-stone-200/80">
                <p class="text-[11px] text-stone-400 italic">
                    ¿Dudas urgentes? Escribinos directamente a nuestro canal de atención mayorista.
                </p>
            </div>
        </div>

        <!-- Formulario de Consulta Mayorista -->
        <div class="md:col-span-2 bg-white border border-stone-200 shadow-sm p-6 md:p-8 rounded-sm">
            
            <!-- Contenedor dinámico de alertas vía AJAX -->
            <div id="contenedor-mensaje" class="mb-6 hidden"></div>

            <form id="form-mayorista" class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="nombre" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700 mb-1">
                            Nombre y Apellido *
                        </label>
                        <input type="text" id="nombre" name="nombre" required
                            class="w-full bg-[#fcfbf7] border border-stone-300 rounded-sm px-3 py-2 text-xs text-stone-900 focus:outline-none focus:border-stone-800 transition">
                    </div>

                    <div>
                        <label for="empresa" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700 mb-1">
                            Nombre del Showroom / Local (opcional)
                        </label>
                        <input type="text" id="empresa" name="empresa"
                            class="w-full bg-[#fcfbf7] border border-stone-300 rounded-sm px-3 py-2 text-xs text-stone-900 focus:outline-none focus:border-stone-800 transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="telefono" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700 mb-1">
                            Teléfono / WhatsApp *
                        </label>
                        <input type="tel" id="telefono" name="telefono" required placeholder="Ej: 11 2345 6789"
                            class="w-full bg-[#fcfbf7] border border-stone-300 rounded-sm px-3 py-2 text-xs text-stone-900 focus:outline-none focus:border-stone-800 transition">
                    </div>

                    <div>
                        <label for="email" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700 mb-1">
                            Correo Electrónico *
                        </label>
                        <input type="email" id="email" name="email" required
                            class="w-full bg-[#fcfbf7] border border-stone-300 rounded-sm px-3 py-2 text-xs text-stone-900 focus:outline-none focus:border-stone-800 transition">
                    </div>
                </div>

                <div>
                    <label for="localidad" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700 mb-1">
                        Ciudad / Provincia
                    </label>
                    <input type="text" id="localidad" name="localidad" placeholder="Ej: Rosario, Santa Fe"
                        class="w-full bg-[#fcfbf7] border border-stone-300 rounded-sm px-3 py-2 text-xs text-stone-900 focus:outline-none focus:border-stone-800 transition">
                </div>

                <div>
                    <label for="consulta" class="block text-[11px] font-semibold uppercase tracking-wider text-stone-700 mb-1">
                        Detalle del Pedido o Consulta *
                    </label>
                    <textarea id="consulta" name="consulta" rows="4" required placeholder="Ingresá los modelos, talles o cantidad estimada que te gustaría cotizar..."
                        class="w-full bg-[#fcfbf7] border border-stone-300 rounded-sm px-3 py-2 text-xs text-stone-900 focus:outline-none focus:border-stone-800 transition resize-none"></textarea>
                </div>

                <div class="pt-2">
                    <button type="submit" id="btn-submit"
                        class="w-full bg-stone-950 text-white text-xs font-semibold uppercase tracking-widest py-3 rounded-sm hover:bg-stone-800 transition cursor-pointer flex items-center justify-center">
                        Enviar Solicitud de Cotización
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<!-- Carga del script JS -->
<script src="js/mayorista.js"></script>

<?php
$contenido = ob_get_clean();
copiar_diseño_base($contenido, "Ventas por Mayor - Más Tango Con Vos");