<?php
// public/historia.php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/layout.php';

ob_start();
?>

<main class="max-w-3xl mx-auto px-4 py-16 md:py-24">
    <div class="text-center mb-16">
        <span class="text-xs font-semibold tracking-widest uppercase text-stone-400">El Origen</span>
        <h1 class="text-4xl md:text-5xl font-serif font-normal italic tracking-tight mt-3 text-stone-900">
            Nuestra Historia
        </h1>
        <div class="w-12 h-[1px] bg-stone-300 mx-auto mt-6"></div>
    </div>

    <article class="prose prose-stone mx-auto space-y-8 text-stone-800 leading-relaxed text-base md:text-lg font-sans font-light">
        
        <p class="font-serif text-xl italic text-stone-900 text-center md:px-8 font-normal">
            "La historia surgió de sentir y bailar..."
        </p>

    <p class="text-stone-700 leading-relaxed">
        El abrazo se convirtió en dibujo... sentimiento que mueve corazones, pasión 
        <span class="font-bold text-amber-700 uppercase tracking-wide">POR + TANGO</span>, 
        recorre pistas y caminos. Cada paso, cada giro nos transporta.
    </p>

        <div class="bg-[#f5f4ee] p-8 my-10 border-l-2 border-stone-800 rounded-sm">
            <h3 class="font-serif text-lg font-semibold text-stone-900 mb-2 uppercase tracking-wide text-xs">El Compromiso</h3>
            <p class="text-stone-600 text-sm md:text-base">
                Cada remera de nuestra colección no es solo una prenda de vestir; es un lienzo. Trabajamos con algodón premium y estampas de alta durabilidad para asegurar que el espíritu del arrabal te acompañe en cada esquina, en cada milonga y en el día a día.
            </p>
        </div>

        <p>
            Creemos que el tango no es algo del pasado ni una pieza de museo. El tango está vivo, muta, camina la ciudad y se reinventa en las nuevas generaciones. Con esa premisa, diseñamos indumentaria clásica con alma de barrio para quienes eligen llevar nuestra identidad con orgullo.
        </p>

    </article>

    <div class="flex justify-center items-center gap-4 mt-16 text-stone-300 text-xs tracking-widest uppercase">
        <span class="w-8 h-[1px] bg-stone-200"></span>
        <span class="font-serif italic text-stone-400">Cultura & Tradición</span>
        <span class="w-8 h-[1px] bg-stone-200"></span>
    </div>
</main>

<?php
$contenido = ob_get_clean();
copiar_diseño_base($contenido, "Nuestra Historia - Más Tango Con Vos");
?>