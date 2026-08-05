// public/js/detalle.js

document.addEventListener("DOMContentLoaded", () => {
    const contenedor = document.getElementById("contenedor-detalle");
    const productoId = contenedor?.dataset?.productoId;

    if (!productoId) {
        window.location.href = "index.php";
        return;
    }

    const formatearPrecio = (precio) => {
        return new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS', minimumFractionDigits: 0 }).format(precio);
    };

    const obtenerRutaImagen = (path) => {
        if (!path) return 'img/placeholder.jpg';
        const nombreArchivo = path.split('/').pop();
        return `img/${nombreArchivo}`;
    };

    fetch(`api/detalle.php?id=${productoId}`)
        .then(response => {
            if (!response.ok) throw new Error("Producto no encontrado");
            return response.json();
        })
        .then(producto => {
            // Normalizar las imágenes del producto
            // Si el backend devuelve un array `producto.imagenes`, lo usamos; si no, creamos un array con `producto.imagen`
            let galeria = [];
            if (Array.isArray(producto.imagenes) && producto.imagenes.length > 0) {
                galeria = producto.imagenes.map(img => obtenerRutaImagen(img));
            } else if (producto.imagen) {
                galeria = [obtenerRutaImagen(producto.imagen)];
            } else {
                galeria = ['img/placeholder.jpg'];
            }

            // Renderizar el HTML con el visualizador principal y miniaturas
            contenedor.innerHTML = `
                <!-- Columna Izquierda: Galería y Carrusel -->
                <div class="flex flex-col-reverse md:flex-row gap-4">
                    
                    <!-- Miniaturas (Thumbnails) -->
                    ${galeria.length > 1 ? `
                        <div class="flex md:flex-col gap-2 overflow-x-auto md:overflow-y-auto max-h-[500px] scrollbar-none">
                            ${galeria.map((imgUrl, index) => `
                                <button type="button" 
                                    class="thumb-btn flex-shrink-0 w-16 h-20 border ${index === 0 ? 'border-black' : 'border-stone-200'} rounded-sm overflow-hidden bg-[#f5f4ee] transition hover:border-black"
                                    data-src="${imgUrl}">
                                    <img src="${imgUrl}" alt="${producto.nombre}" class="w-full h-full object-cover pointer-events-none">
                                </button>
                            `).join('')}
                        </div>
                    ` : ''}

                    <!-- Visor de Imagen Principal -->
                    <div class="relative w-full aspect-[3/4] overflow-hidden bg-[#f5f4ee] border border-stone-200/60 rounded-sm flex-1">
                        <img 
                            id="imagen-principal"
                            src="${galeria[0]}" 
                            alt="${producto.nombre}" 
                            class="w-full h-full object-cover transition-opacity duration-300"
                        >

                        <!-- Controles de Navegación Flechas (Si hay más de 1 imagen) -->
                        ${galeria.length > 1 ? `
                            <button id="btn-prev" type="button" class="absolute left-2 top-1/2 -translate-y-1/2 bg-white/80 hover:bg-white text-stone-800 p-2 rounded-full shadow-xs transition">
                                ❮
                            </button>
                            <button id="btn-next" type="button" class="absolute right-2 top-1/2 -translate-y-1/2 bg-white/80 hover:bg-white text-stone-800 p-2 rounded-full shadow-xs transition">
                                ❯
                            </button>
                        ` : ''}
                    </div>

                </div>
                
                <!-- Columna Derecha: Información del Producto -->
                <form action="carrito-agregar.php" method="POST" class="flex flex-col justify-center">
                    <input type="hidden" name="id" value="${producto.id}">

                    <div id="mensajes"></div>
                    
                    ${producto.tag ? `<span class="text-xs font-semibold tracking-widest uppercase text-stone-400 mb-2">${producto.tag}</span>` : ''}
                    
                    <h1 class="font-serif text-3xl text-stone-900 leading-tight">
                        ${producto.nombre}
                    </h1>
                    
                    <p class="text-xl font-semibold mt-2 text-stone-800">
                        ${formatearPrecio(producto.precio)}
                    </p>
                    
                    <p class="text-stone-500 text-sm mt-6 leading-relaxed font-light">
                        ${producto.descripcion}
                    </p>
                    
                    <div class="mt-6">
                        <span class="text-xs font-semibold tracking-wider text-stone-400 uppercase">Seleccionar Talle</span>
                        <div class="flex gap-2 mt-2">
                            ${producto.talles.map(t => `
                                <label class="${t.stock <= 0 ? 'cursor-not-allowed opacity-40' : 'cursor-pointer'}">
                                    <input type="radio" name="talle" value="${t.nombre}" class="peer hidden" ${t.stock <= 0 ? 'disabled' : ''}>
                                    <span class="block border border-stone-300 text-xs px-4 py-2 font-semibold rounded-sm transition
                                                 peer-checked:bg-black peer-checked:text-white peer-checked:border-black
                                                 hover:border-stone-800">
                                        ${t.nombre}
                                    </span>
                                </label>
                            `).join('')}
                        </div>
                        ${!producto.hay_stock ? '<p class="text-xs text-red-600 mt-2">⚠ Este producto no tiene stock disponible en ningún talle.</p>' : ''}
                    </div>
                    
                    <button type="submit" class="mt-8 bg-black text-white py-3 px-6 uppercase text-xs tracking-widest font-semibold hover:bg-stone-800 transition cursor-pointer w-full md:w-auto text-center ${!producto.hay_stock ? 'opacity-40 cursor-not-allowed' : ''}" ${!producto.hay_stock ? 'disabled' : ''}>
                        Agregar al Carrito
                    </button>
                </form>
            `;

            // Lógica del Carrusel e Interacción
            if (galeria.length > 1) {
                let indiceActual = 0;
                const imgPrincipal = document.getElementById("imagen-principal");
                const thumbs = document.querySelectorAll(".thumb-btn");

                const cambiarImagen = (nuevoIndice) => {
                    indiceActual = (nuevoIndice + galeria.length) % galeria.length;
                    
                    // Efecto Fade Out / Fade In
                    imgPrincipal.classList.add("opacity-0");
                    setTimeout(() => {
                        imgPrincipal.src = galeria[indiceActual];
                        imgPrincipal.classList.remove("opacity-0");
                    }, 150);

                    // Actualizar estado activo en los Thumbnails
                    thumbs.forEach((thumb, idx) => {
                        if (idx === indiceActual) {
                            thumb.classList.remove("border-stone-200");
                            thumb.classList.add("border-black");
                        } else {
                            thumb.classList.remove("border-black");
                            thumb.classList.add("border-stone-200");
                        }
                    });
                };

                // Eventos en Miniaturas
                thumbs.forEach((thumb, idx) => {
                    thumb.addEventListener("click", () => cambiarImagen(idx));
                });

                // Eventos en Botones Flecha
                document.getElementById("btn-prev")?.addEventListener("click", () => cambiarImagen(indiceActual - 1));
                document.getElementById("btn-next")?.addEventListener("click", () => cambiarImagen(indiceActual + 1));
            }

            // Mensajes de confirmación / error según la URL
            const params = new URLSearchParams(window.location.search);
            const mensajes = document.getElementById("mensajes");
            if (params.get("success")) {
                mensajes.innerHTML = `<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs py-2 px-3 rounded-sm font-medium">✓ ¡Remera agregada al carrito correctamente!</div>`;
            } else if (params.get("error") === "talle") {
                mensajes.innerHTML = `<div class="mb-4 bg-red-50 border border-red-200 text-red-800 text-xs py-2 px-3 rounded-sm font-medium">⚠ Por favor, seleccioná un talle antes de agregar al carrito.</div>`;
            } else if (params.get("error") === "sin_stock") {
                mensajes.innerHTML = `<div class="mb-4 bg-red-50 border border-red-200 text-red-800 text-xs py-2 px-3 rounded-sm font-medium">⚠ No hay suficiente stock disponible para este talle.</div>`;
            }
        })
        .catch(error => {
            console.error("Error:", error);
            contenedor.innerHTML = `<p class="text-red-700 font-sans text-center col-span-full">Ocurrió un error al cargar el producto.</p>`;
        });
});