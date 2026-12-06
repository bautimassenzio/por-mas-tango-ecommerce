<?php
// public/envios.php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/layout.php';

ob_start();
?>

<main class="max-w-3xl mx-auto px-4 py-16 md:py-24">
    <div class="text-center mb-16">
        <span class="text-xs font-semibold tracking-widest uppercase text-stone-400">Logística & Entregas</span>
        <h1 class="text-4xl md:text-5xl font-serif font-normal italic tracking-tight mt-3 text-stone-900">
            Métodos de Envío
        </h1>
        <div class="w-12 h-[1px] bg-stone-300 mx-auto mt-6"></div>
    </div>

    <article class="prose prose-stone mx-auto space-y-12 text-stone-800 leading-relaxed text-base md:text-lg font-sans font-light">
        
        <p class="font-serif text-xl italic text-stone-900 text-center md:px-8 font-normal">
            "Queremos que tus prendas arrabaleras lleguen seguras a tus manos, estés en el rincón del país que estés."
        </p>

        <!-- Bloque de Beneficio Local: Las Flores -->
        <div class="bg-[#f5f4ee] p-8 border border-stone-200/80 rounded-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 bg-black text-white text-[9px] uppercase tracking-widest font-semibold px-3 py-1">
                Local
            </div>
            <h3 class="font-serif text-lg font-semibold text-stone-900 mb-2 uppercase tracking-wide text-xs">
                📍 Envíos en Las Flores
            </h3>
            <p class="text-stone-600 text-sm md:text-base">
                Si sos de Las Flores (Provincia de Buenos Aires), ¡el envío es completamente gratis! Coordinamos la entrega directamente con vos para alcanzártelo a tu domicilio o acordar un punto de encuentro sin costo adicional.
            </p>
        </div>

        <!-- Envíos por Correo Argentino -->
        <div class="space-y-6">
            <h2 class="font-serif text-2xl text-stone-900 border-b border-stone-200/60 pb-3">
                Envíos a todo el País
            </h2>
            <p>
                Para el resto de la provincia y del país, despachamos todos nuestros paquetes a través de Correo Argentino (con opción de entrega en sucursal o directo a tu puerta). Al momento del despacho, te enviamos el código de seguimiento para que veas el recorrido de tu remera en tiempo real.
            </p>

            <!-- Tarifas -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-8">
                <!-- Tarifa Provincial -->
                <div class="border border-stone-200/60 p-6 rounded-sm bg-white">
                    <span class="text-xs uppercase tracking-wider text-stone-400 font-semibold">Destino</span>
                    <h4 class="font-serif text-lg text-stone-900 mt-1 mb-3">Provincia de Buenos Aires</h4>
                    <p class="text-2xl font-bold text-stone-900 font-serif">
                        $ 18.400 <span class="text-xs font-sans font-light text-stone-500">/ fijo</span>
                    </p>
                    <p class="text-xs text-stone-400 mt-2">Plazo de entrega estimado: 2 a 4 días hábiles.</p>
                </div>

                <!-- Tarifa Nacional -->
                <div class="border border-stone-200/60 p-6 rounded-sm bg-white">
                    <span class="text-xs uppercase tracking-wider text-stone-400 font-semibold">Destino</span>
                    <h4 class="font-serif text-lg text-stone-900 mt-1 mb-3">Resto de Argentina (Nacional)</h4>
                    <p class="text-2xl font-bold text-stone-900 font-serif">
                        $ 24.900 <span class="text-xs font-sans font-light text-stone-500">/ fijo</span>
                    </p>
                    <p class="text-xs text-stone-400 mt-2">Plazo de entrega estimado: 3 a 6 días hábiles.</p>
                </div>
            </div>
        </div>

        <!-- Preguntas frecuentes rápidas -->
        <div class="pt-6 space-y-6">
            <h3 class="font-serif text-xl text-stone-900">¿Cuándo se despacha mi pedido?</h3>
            <p class="text-sm md:text-base">
                Armamos y despachamos los pedidos dentro de las 24/48 horas hábiles posteriores a la confirmación de la compra. Si compraste un fin de semana o feriado, saldrá el siguiente día hábil.
            </p>
        </div>

    </article>

    <div class="flex justify-center items-center gap-4 mt-16 text-stone-300 text-xs tracking-widest uppercase">
        <span class="w-8 h-[1px] bg-stone-200"></span>
        <span class="font-serif italic text-stone-400">Envíos Seguros</span>
        <span class="w-8 h-[1px] bg-stone-200"></span>
    </div>
</main>

<?php
$contenido = ob_get_clean();
copiar_diseño_base($contenido, "Envíos - Más Tango Con Vos");
?>