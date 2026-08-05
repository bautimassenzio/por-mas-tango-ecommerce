// public/js/carrito.js

document.addEventListener("DOMContentLoaded", () => {
    const contenedor = document.getElementById("contenedor-carrito");

    const formatearPrecio = (precio) => {
        return new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS', minimumFractionDigits: 0 }).format(precio);
    };

    // Función para renderizar el carrito (la envolvemos para poder reutilizarla al borrar items)
    const cargarCarrito = () => {
        fetch("api/carrito.php")
            .then(response => {
                if (!response.ok) throw new Error("Error al cargar carrito");
                return response.json();
            })
            .then(data => {
                if (!data.items || data.items.length === 0) {
                    contenedor.innerHTML = `
                        <div class="text-center py-16 bg-[#f5f4ee]/50 border border-stone-200/60 rounded-sm">
                            <p class="text-stone-500 font-serif italic text-lg">Tu carrito está vacío.</p>
                            <a href="index.php" class="inline-block mt-6 bg-black text-white py-3 px-6 uppercase text-xs tracking-widest font-semibold hover:bg-stone-800 transition">
                                Volver al catálogo
                            </a>
                        </div>
                    `;
                    return;
                }

                const itemsHTML = data.items.map(item => `
                    <div class="flex items-center gap-6 pb-6 border-b border-stone-200/60">
                        <div class="w-20 aspect-[3/4] overflow-hidden bg-[#f5f4ee] border border-stone-200/60 rounded-sm flex-shrink-0">
                            <img src="${item.imagen}" alt="${item.nombre}" class="w-full h-full object-cover">
                        </div>
                        
                        <div class="flex-1">
                            <h3 class="font-serif text-base text-stone-900">${item.nombre}</h3>
                            <p class="text-xs text-stone-400 mt-1 uppercase tracking-wider">Talle: <span class="font-semibold text-stone-700">${item.talle}</span></p>
                            <p class="text-xs text-stone-500 mt-1 md:hidden">Cant: ${item.cantidad} × ${formatearPrecio(item.precio)}</p>
                        </div>

                        <div class="hidden md:flex flex-col items-end gap-1">
                            <span class="text-sm text-stone-500">${item.cantidad} unidad(es)</span>
                            <span class="text-sm font-semibold text-stone-800">${formatearPrecio(item.subtotal)}</span>
                        </div>
                        
                        <!-- AGREGADOS ATRIBUTOS DATA Y LA CLASE btn-eliminar-item -->
                        <button class="btn-eliminar-item text-stone-400 hover:text-red-600 transition p-2 cursor-pointer" 
                                data-id="${item.id}" 
                                data-talle="${item.talle}" 
                                title="Eliminar artículo">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5 pointer-events-none">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                            </svg>
                        </button>
                    </div>
                `).join('');

                contenedor.innerHTML = `
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
                        <div class="lg:col-span-2 space-y-6">
                            ${itemsHTML}

                            <div class="text-right">
                                <a href="carrito-vaciar.php" class="text-xs uppercase tracking-widest text-stone-400 hover:text-red-600 transition font-semibold">
                                    ✕ Vaciar Carrito
                                </a>
                            </div>
                        </div>

                        <div class="bg-[#f5f4ee]/60 border border-stone-200/60 p-6 rounded-sm h-fit">
                            <h2 class="font-serif text-lg text-stone-900 border-b border-stone-200 pb-4">Resumen</h2>
                            
                            <div class="flex justify-between items-center my-6">
                                <span class="text-stone-600 text-sm">Total Estimado</span>
                                <span class="text-xl font-bold text-stone-900">${formatearPrecio(data.total_general)}</span>
                            </div>

                            <button id="btn-iniciar-compra" class="w-full bg-black text-white py-3 px-4 uppercase text-xs tracking-widest font-semibold hover:bg-stone-800 transition cursor-pointer text-center block">
                                Iniciar Compra
                            </button>
                            
                            <p class="text-[11px] text-stone-400 mt-4 text-center leading-relaxed">
                                Los métodos de pago y envío se coordinarán en el siguiente paso.
                            </p>
                        </div>
                    </div>
                `;
            })
            .catch(error => {
                console.error("Error:", error);
                contenedor.innerHTML = `<p class="text-red-700 font-sans text-center">Ocurrió un error al cargar el carrito.</p>`;
            });
    };

    // Primera carga del carrito al entrar
    cargarCarrito();

    // Delegación de eventos para clicks
    document.addEventListener("click", (e) => {
        // 1. Iniciar Compra
        if (e.target && e.target.id === "btn-iniciar-compra") {
            e.preventDefault();
            window.location.href = "checkout.php";
        }

        // 2. Eliminar item individual (Buscamos el botón o su contenido cliqueado)
        const botonEliminar = e.target.closest(".btn-eliminar-item");
        if (botonEliminar) {
            e.preventDefault();
            const id = botonEliminar.dataset.id;
            const talle = botonEliminar.dataset.talle;

            eliminarItemDelCarrito(id, talle);
        }
    });

    // Función que se conecta con la API para borrar el item
    function eliminarItemDelCarrito(id, talle) {
        fetch("api/carrito-eliminar.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({ id: id, talle: talle })
        })
        .then(response => {
            if (!response.ok) throw new Error("Error al eliminar el item");
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Si la API responde OK, volvemos a renderizar el carrito
                cargarCarrito();
            } else {
                alert("No se pudo eliminar el producto: " + (data.error || "Error desconocido"));
            }
        })
        .catch(error => {
            console.error("Error al eliminar:", error);
            alert("Hubo un error de conexión al intentar borrar el producto.");
        });
    }
});