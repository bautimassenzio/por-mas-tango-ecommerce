// public/js/componentes.js

/**
 * Muestra una flashcard (Toast notification) elegante en la esquina inferior derecha.
 * @param {string} mensaje - El texto a mostrar.
 * @param {'success' | 'error' | 'info'} tipo - El tipo de notificación para el color.
 */
window.mostrarFlashcard = (mensaje, tipo = 'success') => {
    // 1. Validar si ya existe un contenedor de notificaciones, si no, crearlo
    let contenedor = document.getElementById('flashcard-container');
    if (!contenedor) {
        contenedor = document.createElement('div');
        contenedor.id = 'flashcard-container';
        // Lo posicionamos fijo abajo a la derecha, con un z-index alto
        contenedor.className = 'fixed bottom-5 right-5 z-50 flex flex-col gap-3 max-w-sm w-full px-4 sm:px-0';
        document.body.appendChild(contenedor);
    }

    // 2. Definir los colores según el tipo (respetando la paleta hueso, negro y piedra)
    let capaEstilos = '';
    let textoColor = 'text-stone-900';
    let bordeColor = 'border-stone-200';

    switch (tipo) {
        case 'success':
            capaEstilos = 'bg-[#fcfbf7] border-l-4 border-l-[#c5a880]'; // Oro viejo / Bronce para éxito
            break;
        case 'error':
            capaEstilos = 'bg-red-50 border-l-4 border-l-red-600';
            textoColor = 'text-red-900';
            bordeColor = 'border-red-100';
            break;
        case 'info':
        default:
            capaEstilos = 'bg-stone-900 text-white'; // Negro profundo para informativos
            textoColor = 'text-stone-200';
            bordeColor = 'border-stone-800';
            break;
    }

    // 3. Crear el elemento de la flashcard
    const flashcard = document.createElement('div');
    flashcard.className = `flex items-center justify-between p-4 rounded-sm border shadow-md transition-all duration-500 ease-out transform translate-y-5 opacity-0 ${capaEstilos} ${bordeColor}`;
    
    flashcard.innerHTML = `
        <div class="flex items-center gap-3">
            <p class="font-sans text-xs uppercase tracking-wider font-medium ${textoColor}">${mensaje}</p>
        </div>
        <button class="ml-4 ${textoColor} opacity-40 hover:opacity-100 text-xs cursor-pointer focus:outline-none" onclick="this.parentElement.remove()">✕</button>
    `;

    // 4. Meterlo al contenedor
    contenedor.appendChild(flashcard);

    // 5. Animación de entrada (pequeño delay para que actúe el transition)
    setTimeout(() => {
        flashcard.classList.remove('translate-y-5', 'opacity-0');
    }, 10);

    // 6. Animación de salida y auto-eliminación a los 4 segundos
    setTimeout(() => {
        if (flashcard.parentNode) {
            flashcard.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => {
                flashcard.remove();
            }, 500); // Espera que termine la transición de opacidad
        }
    }, 4000);
};

/**
 * Muestra un modal de confirmación elegante y personalizado.
 * @param {string} titulo - Título del modal.
 * @param {string} mensaje - Descripción de la acción.
 * @param {function} onConfirm - Función a ejecutar si el usuario hace clic en confirmar.
 */
window.mostrarModalConfirmacion = (titulo, mensaje, onConfirm) => {
    // 1. Crear el contenedor del modal (Fondo oscuro semitransparente)
    const backdrop = document.createElement('div');
    backdrop.id = 'custom-modal-backdrop';
    backdrop.className = 'fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4 opacity-0 transition-opacity duration-300';

    // 2. Estructura del modal (Siguiendo la paleta hueso, bordes rectos y minimalismo)
    backdrop.innerHTML = `
        <div class="bg-[#fcfbf7] border border-stone-200 shadow-xl max-w-md w-full p-6 rounded-sm transform scale-95 opacity-0 transition-all duration-300 ease-out">
            <h3 class="font-serif text-xl font-bold text-stone-950 italic mb-2">${titulo}</h3>
            <p class="font-sans text-xs text-stone-500 uppercase tracking-wider leading-relaxed mb-6">${mensaje}</p>
            
            <div class="flex justify-end gap-3 border-t border-stone-100 pt-4">
                <button id="btn-modal-cancelar" class="border border-stone-200 text-stone-600 text-xs font-semibold uppercase tracking-widest px-4 py-2.5 rounded-sm hover:bg-stone-50 transition cursor-pointer">
                    Cancelar
                </button>
                <button id="btn-modal-confirmar" class="bg-red-700 text-white text-xs font-semibold uppercase tracking-widest px-4 py-2.5 rounded-sm hover:bg-red-800 transition cursor-pointer">
                    Confirmar Baja
                </button>
            </div>
        </div>
    `;

    document.body.appendChild(backdrop);

    // Capturar elementos internos
    const cajaModal = backdrop.querySelector('div');
    const btnCancelar = backdrop.querySelector('#btn-modal-cancelar');
    const btnConfirmar = backdrop.querySelector('#btn-modal-confirmar');

    // 3. Funciones para cerrar con animación
    const cerrarModal = () => {
        cajaModal.classList.add('scale-95', 'opacity-0');
        backdrop.classList.add('opacity-0');
        setTimeout(() => backdrop.remove(), 300);
    };

    // 4. Animación de entrada
    setTimeout(() => {
        backdrop.classList.remove('opacity-0');
        cajaModal.classList.remove('scale-95', 'opacity-0');
    }, 10);

    // 5. Asignar Eventos
    btnCancelar.addEventListener('click', cerrarModal);
    
    // Si cliquea fuera de la caja blanca, también cierra
    backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) cerrarModal();
    });

    btnConfirmar.addEventListener('click', () => {
        onConfirm(); // Ejecuta el callback que le pasamos por parámetro
        cerrarModal(); // Cierra el modal
    });
};

/**
 * Muestra un overlay de carga a pantalla completa.
 * @param {string} mensaje - Texto descriptivo para la operación.
 */
window.mostrarLoader = (mensaje = 'Procesando operación, por favor aguarde...') => {
    let loader = document.getElementById('custom-loader-backdrop');
    if (!loader) {
        loader = document.createElement('div');
        loader.id = 'custom-loader-backdrop';
        loader.className = 'fixed inset-0 bg-stone-950/70 backdrop-blur-xs z-[100] flex items-center justify-center p-4 opacity-0 transition-opacity duration-300';
        loader.innerHTML = `
            <div class="bg-[#fcfbf7] border border-stone-200 p-8 rounded-sm shadow-2xl flex flex-col items-center gap-4 text-center max-w-xs w-full">
                <div class="w-8 h-8 border-2 border-stone-300 border-t-stone-900 rounded-full animate-spin"></div>
                <p id="custom-loader-mensaje" class="font-sans text-xs uppercase tracking-widest font-semibold text-stone-800 leading-relaxed">${mensaje}</p>
            </div>
        `;
        document.body.appendChild(loader);

        setTimeout(() => {
            loader.classList.remove('opacity-0');
        }, 10);
    } else {
        const msgElem = document.getElementById('custom-loader-mensaje');
        if (msgElem) msgElem.innerText = mensaje;
        loader.classList.remove('hidden', 'opacity-0');
    }
};

/**
 * Oculta el overlay de carga.
 */
window.ocultarLoader = () => {
    const loader = document.getElementById('custom-loader-backdrop');
    if (loader) {
        loader.classList.add('opacity-0');
        setTimeout(() => {
            loader.classList.add('hidden');
        }, 300);
    }
};