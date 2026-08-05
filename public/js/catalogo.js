// public/js/catalogo.js

document.addEventListener("DOMContentLoaded", () => {
    const contenedorProductos = document.getElementById("contenedor-productos");
    
    // Función para formatear el precio a moneda argentina
    const formatearPrecio = (precio) => {
        return new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS', minimumFractionDigits: 0 }).format(precio);
    };

    // Llamada AJAX al endpoint de PHP usando Fetch API
    fetch("api/productos.php")
        .then(response => {
            if (!response.ok) {
                throw new Error("Error en la respuesta del servidor");
            }
            return response.json();
        })
        .then(productos => {
            // Limpiamos el contenedor por las dudas
            contenedorProductos.innerHTML = "";

            if (productos.length === 0) {
                contenedorProductos.innerHTML = `<p class="text-stone-500 font-serif italic text-center col-span-full">No hay remeras disponibles en este momento.</p>`;
                return;
            }

            // Recorremos los productos que vinieron de la base de datos
            productos.forEach(remera => {
                let tagHTML = "";
                
                // Si el producto tiene un tag, armamos su etiqueta flotante
                if (remera.tag && remera.tag.trim() !== "") {
                    tagHTML = `
                        <span class="absolute top-3 left-3 bg-[#1a1a1a] text-white font-sans text-[9px] tracking-widest uppercase px-2 py-1 z-10">
                            ${remera.tag}
                        </span>
                    `;
                }

                // Estructura de la tarjeta idéntica a tu diseño original
                const tarjeta = `
                    <div class="group relative flex flex-col">
                        <div class="w-full aspect-[3/4] overflow-hidden bg-[#f5f4ee] relative border border-stone-200/60 rounded-sm">
                            ${tagHTML}
                            <img src="${remera.imagen}" alt="${remera.nombre}" class="w-full h-full object-cover grayscale-[20%] group-hover:grayscale-0 transition duration-700 ease-in-out">
                        </div>
                        
                        <div class="mt-4 flex flex-col flex-1 text-center sm:text-left">
                            <h4 class="font-serif text-base text-stone-900 group-hover:text-stone-600 transition">
                                <a href="detalle.php?id=${remera.id}">
                                    <span class="absolute inset-0"></span>
                                    ${remera.nombre}
                                </a>
                            </h4>
                            <p class="mt-1 font-sans text-sm font-semibold text-stone-700">
                                ${formatearPrecio(remera.precio)}
                            </p>
                        </div>
                    </div>
                `;

                // Inyectamos la tarjeta en el grid
                contenedorProductos.innerHTML += tarjeta;
            });
        })
        .catch(error => {
            console.error("Hubo un problema con la petición Fetch:", error);
            contenedorProductos.innerHTML = `<p class="text-red-700 font-sans text-center col-span-full">Ocurrió un error al cargar el catálogo. Intentalo de nuevo más tarde.</p>`;
        });
});