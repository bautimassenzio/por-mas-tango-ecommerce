// public/js/admin.js
document.addEventListener("DOMContentLoaded", () => {
    const tablaBody = document.getElementById("tabla-productos-body");
    const contador = document.getElementById("contador-productos");

    // Obtener el token guardado en localStorage durante el login
    const token = localStorage.getItem("admin_token");

    // Helper para armar las cabeceras estándar
    const getHeaders = () => ({
        "Content-Type": "application/json",
        "Authorization": `Bearer ${token}`
    });

    // Helper para verificar la respuesta HTTP de la API (manejo de tokens inválidos o expirados)
    const verificarRespuesta = (res) => {
        if (res.status === 401 || res.status === 403) {
            localStorage.removeItem("admin_token");
            window.location.href = "login.php";
            throw new Error("Sesión o token no válido.");
        }
        return res.json();
    };

    const cargarDashboard = () => {
        fetch('api/productos.php', {
            method: 'GET',
            credentials: 'include',
            headers: getHeaders()
        })
            .then(verificarRespuesta)
            .then(productos => {
                // Si la API devuelve un wrapper { success, data }, adaptamos o usamos directamente si retorna array
                const listaProductos = Array.isArray(productos) ? productos : (productos.data || []);

                contador.textContent = `${listaProductos.length} artículos`;
                tablaBody.innerHTML = "";

                if (listaProductos.length === 0) {
                    tablaBody.innerHTML = `<tr><td colspan="4" class="p-8 text-center text-stone-400">No hay productos en base de datos.</td></tr>`;
                    return;
                }

                listaProductos.forEach(p => {
                    const stockBadge = p.stock_total > 0 
                        ? `<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium text-stone-700 bg-stone-100 rounded-sm border border-stone-200">${p.stock_total} uds.</span>`
                        : `<span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium text-red-800 bg-red-50 rounded-sm border border-red-100">Sin Stock</span>`;

                    tablaBody.innerHTML += `
                        <tr class="hover:bg-[#fcfbf7]/50 transition">
                            <td class="p-4 flex items-center gap-4">
                                <div class="w-10 h-12 bg-stone-50 rounded-sm border border-stone-200/60 overflow-hidden flex-shrink-0">
                                    <img src="img/${p.imagen.split('/').pop()}" class="w-full h-full object-cover">
                                </div>
                                <span class="font-serif text-base text-stone-900 font-medium">${p.nombre}</span>
                            </td>
                            <td class="p-4 font-medium text-stone-800">$${Math.floor(p.precio)}</td>
                            <td class="p-4">${stockBadge}</td>
                            <td class="p-4 text-right space-x-4 text-xs uppercase tracking-wider font-semibold">
                                <a href="editar.php?id=${p.id}" class="text-stone-500 hover:text-black transition">Editar</a>
                                <button onclick="eliminarProducto(${p.id})" class="text-stone-400 hover:text-red-700 transition cursor-pointer">Eliminar</button>
                            </td>
                        </tr>
                    `;
                });
            })
            .catch(error => console.error("Error al cargar productos:", error));
    };

    window.eliminarProducto = (id) => {
        // Invocamos el modal estético
        window.mostrarModalConfirmacion(
            "¿Dar de baja esta prenda?",
            "Esta acción eliminará el artículo del catálogo y vaciará el stock de todos sus talles de forma permanente.",
            () => {
                // Este bloque solo se ejecuta si el usuario hace clic en "Confirmar Baja"
                fetch(`api/productos.php?id=${id}`, { 
                    method: 'DELETE',
                    headers: getHeaders()
                })
                    .then(verificarRespuesta)
                    .then(() => {
                        cargarDashboard();
                        window.mostrarFlashcard("El artículo fue removido del sistema.", "info");
                    })
                    .catch(() => {
                        window.mostrarFlashcard("No se pudo eliminar el artículo.", "error");
                    });
            }
        );
    };

    async function cargarKpis() {
        const kpiFacturacion = document.getElementById('kpi-facturacion');
        const kpiPendientes = document.getElementById('kpi-pendientes');
        const kpiProductos = document.getElementById('contador-productos');

        // Verificamos si los elementos existen en la vista actual antes de pedir datos
        if (!kpiFacturacion || !kpiPendientes || !kpiProductos) return;

        try {
            const res = await fetch('api/kpis-index.php', {
                method: 'GET',
                headers: getHeaders()
            });

            if (res.status === 401 || res.status === 403) {
                localStorage.removeItem("admin_token");
                window.location.href = "login.php";
                return;
            }

            const resultado = await res.json();

            if (resultado.success) {
                const { facturacion_mensual, pedidos_pendientes, productos_activos } = resultado.data;

                // Formateamos la facturación como moneda ARS ($) sin decimales
                kpiFacturacion.textContent = new Intl.NumberFormat('es-AR', {
                    style: 'currency',
                    currency: 'ARS',
                    maximumFractionDigits: 0
                }).format(facturacion_mensual);

                // Modificamos el texto de los pedidos pendientes de forma amigable
                kpiPendientes.textContent = `${pedidos_pendientes} ${pedidos_pendientes === 1 ? 'nuevo' : 'nuevos'}`;
                
                // Si no hay pendientes, bajamos un poco la intensidad del color de alerta
                if (pedidos_pendientes === 0) {
                    kpiPendientes.className = "text-2xl font-serif font-bold text-stone-400 mt-2";
                } else {
                    kpiPendientes.className = "text-2xl font-serif font-bold text-amber-700 italic mt-2";
                }

                // Actualizamos el contador de productos del catálogo
                kpiProductos.textContent = `${productos_activos} ${productos_activos === 1 ? 'artículo' : 'artículos'}`;
            } else {
                console.error("Error al recuperar los KPIs:", resultado.error);
            }
        } catch (error) {
            console.error("Error de conexión al cargar los KPIs:", error);
        }
    }

    cargarKpis();
    cargarDashboard();
});