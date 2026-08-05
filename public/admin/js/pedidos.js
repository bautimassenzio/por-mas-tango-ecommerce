// public/admin/js/pedidos.js
document.addEventListener('DOMContentLoaded', () => {
    const tablaPedidos = document.getElementById('tabla-pedidos-body');
    if (!tablaPedidos) return;

    // Detectamos la vista usando data-attributes del contenedor de la tabla
    const modoVista = tablaPedidos.getAttribute('data-modo'); 

    // Captura de elementos de filtrado (si existen en la vista)
    const filtroDesde = document.getElementById('filtro-desde');
    const filtroHasta = document.getElementById('filtro-hasta');
    const btnFiltrar = document.getElementById('btn-filtrar');
    const btnLimpiar = document.getElementById('btn-limpiar');

    // Contenedor de la paginación dinámica
    const paginacionContainer = document.getElementById('paginacion-container');

    // Estructura del modal en el DOM
    const modal = document.getElementById('modal-pedido');

    // Estado local de la paginación
    let paginaActual = 1;
    const limitePorPagina = 10;

    // Obtener el token guardado durante el login
    const token = localStorage.getItem("admin_token");

    // Helper para armar las cabeceras estándar
    const getHeaders = (hasBody = false) => {
        const headers = {
            'Authorization': `Bearer ${token}`
        };
        if (hasBody) {
            headers['Content-Type'] = 'application/json';
        }
        return headers;
    };

    // Helper para verificar respuestas con sesión expirada
    const verificarRespuesta = async (res) => {
        if (res.status === 401 || res.status === 403) {
            localStorage.removeItem("admin_token");
            window.location.href = "login.php";
            throw new Error("Sesión vencida o no autorizada.");
        }
        return res.json();
    };

    // Carga inicial y filtrada de la lista general con soporte para paginación
    async function cargarPedidos() {
        let url = `api/pedidos.php?estado=${modoVista}&pagina=${paginaActual}&limite=${limitePorPagina}`;

        if (filtroDesde && filtroHasta && filtroDesde.value && filtroHasta.value) {
            url += `&desde=${filtroDesde.value}&hasta=${filtroHasta.value}`;
        }

        try {
            const res = await fetch(url, {
                method: 'GET',
                headers: getHeaders()
            });

            const resultado = await verificarRespuesta(res);

            if (!resultado.success) {
                tablaPedidos.innerHTML = `<tr><td colspan="5" class="p-8 text-center text-red-500">Error: ${resultado.error}</td></tr>`;
                if (paginacionContainer) paginacionContainer.innerHTML = '';
                return;
            }

            const pedidos = resultado.data || [];
            
            if (pedidos.length === 0) {
                tablaPedidos.innerHTML = `<tr><td colspan="5" class="p-8 text-center text-stone-400 italic py-12">No se encontraron pedidos para este criterio.</td></tr>`;
                if (paginacionContainer) paginacionContainer.innerHTML = '';
                return;
            }

            tablaPedidos.innerHTML = '';

            pedidos.forEach(pedido => {
                let badgeClass = 'bg-stone-100 text-stone-600';
                let estadoTexto = pedido.estado;

                if (pedido.estado === 'pendiente_verificacion') {
                    badgeClass = 'bg-amber-50 text-amber-800 border border-amber-200/60 font-medium italic';
                    estadoTexto = 'Pendiente Verificación';
                } else if (pedido.estado === 'completado') {
                    badgeClass = 'bg-emerald-50 text-emerald-800 border border-emerald-200/40 font-medium';
                    estadoTexto = 'Completado';
                } else if (pedido.estado === 'cancelado') {
                    badgeClass = 'bg-red-50 text-red-700/80';
                    estadoTexto = 'Cancelado';
                }

                const itemsHtml = pedido.items ? pedido.items.map(i => 
                    `<span class="block text-xs text-stone-600">${i.producto_nombre} <span class="text-stone-400">(x${i.cantidad})</span></span>`
                ).join('') : '';

                const fecha = new Date(pedido.created_at).toLocaleDateString('es-AR', {
                    day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit'
                });

                const totalFormateado = new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS', maximumFractionDigits: 0 }).format(pedido.total);

                const fila = document.createElement('tr');
                fila.className = "hover:bg-stone-50/80 cursor-pointer transition align-top";
                
                fila.addEventListener('click', () => abrirModalPedido(pedido.id));

                fila.innerHTML = `
                    <td class="p-4 border-b border-stone-100">
                        <p class="font-semibold text-stone-900 hover:underline">${pedido.nombre_cliente}</p>
                        <p class="text-[11px] text-stone-400">${pedido.email_cliente} · ${pedido.telefono_cliente}</p>
                        <p class="text-[11px] text-stone-500 mt-1 italic">${pedido.direccion_envio}</p>
                    </td>
                    <td class="p-4 border-b border-stone-100 font-mono text-xs text-stone-500">${fecha}</td>
                    <td class="p-4 border-b border-stone-100">${itemsHtml}</td>
                    <td class="p-4 border-b border-stone-100 font-serif font-bold text-stone-900">${totalFormateado}</td>
                    <td class="p-4 border-b border-stone-100">
                        <span class="text-[10px] uppercase tracking-wider px-2.5 py-1 rounded-sm ${badgeClass}">
                            ${estadoTexto}
                        </span>
                    </td>
                `;
                tablaPedidos.appendChild(fila);
            });

            // Renderizar los controles de la paginación si el container existe
            if (paginacionContainer && resultado.paginacion) {
                renderizarPaginacion(resultado.paginacion);
            }

        } catch (error) {
            if (error.message !== "Sesión vencida o no autorizada.") {
                tablaPedidos.innerHTML = `<tr><td colspan="5" class="p-8 text-center text-red-500">Error de conexión al servidor.</td></tr>`;
            }
        }
    }

    // Genera la botonera inferior para navegar entre páginas
    function renderizarPaginacion(meta) {
        const { total_paginas, pagina_actual } = meta;

        if (total_paginas <= 1) {
            paginacionContainer.innerHTML = '';
            return;
        }

        let html = `
            <span class="text-xs text-stone-500">
                Página <strong>${pagina_actual}</strong> de <strong>${total_paginas}</strong>
            </span>
            <div class="flex gap-1.5">
        `;

        // Botón Anterior
        if (pagina_actual > 1) {
            html += `<button id="btn-pag-prev" class="px-3 py-1.5 border border-stone-200 text-xs font-medium rounded-sm text-stone-600 hover:bg-stone-50 cursor-pointer transition">Anterior</button>`;
        } else {
            html += `<button class="px-3 py-1.5 border border-stone-100 text-xs font-medium rounded-sm text-stone-300 cursor-not-allowed" disabled>Anterior</button>`;
        }

        // Botón Siguiente
        if (pagina_actual < total_paginas) {
            html += `<button id="btn-pag-next" class="px-3 py-1.5 border border-stone-200 text-xs font-medium rounded-sm text-stone-600 hover:bg-stone-50 cursor-pointer transition">Siguiente</button>`;
        } else {
            html += `<button class="px-3 py-1.5 border border-stone-100 text-xs font-medium rounded-sm text-stone-300 cursor-not-allowed" disabled>Siguiente</button>`;
        }

        html += `</div>`;
        paginacionContainer.innerHTML = html;

        // Añadir listeners correspondientes
        const btnPrev = document.getElementById('btn-pag-prev');
        const btnNext = document.getElementById('btn-pag-next');

        if (btnPrev) {
            btnPrev.addEventListener('click', () => {
                paginaActual--;
                cargarPedidos();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }

        if (btnNext) {
            btnNext.addEventListener('click', () => {
                paginaActual++;
                cargarPedidos();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }
    }

    window.cambiarEstado = async (id, nuevoEstado) => {
        if (typeof window.mostrarModalConfirmacion !== 'function') {
            console.error("Error: componentes.js no ha cargado correctamente.");
            alert("Error de sistema: No se pudieron cargar los componentes de confirmación.");
            return;
        }

        const esCompletado = nuevoEstado === 'completado';
        const titulo = esCompletado ? '¿Confirmar Pago?' : '¿Cancelar Pedido?';
        const mensaje = esCompletado 
            ? 'Se registrarán las métricas de venta y se restará el stock de los productos seleccionados.' 
            : 'Esta acción anulará el pedido de forma permanente. No se podrá revertir.';
        
        window.mostrarModalConfirmacion(titulo, mensaje, async () => {
            const btnConfirmarModal = document.getElementById('btn-modal-confirmar');
            const textoOriginal = btnConfirmarModal ? btnConfirmarModal.innerHTML : '';

            try {
                // Activar estado de carga en el botón del modal
                if (btnConfirmarModal) {
                    btnConfirmarModal.disabled = true;
                    btnConfirmarModal.classList.add('opacity-75', 'cursor-not-allowed');
                    btnConfirmarModal.innerHTML = `
                        <span class="inline-flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Procesando...
                        </span>
                    `;
                }

                const res = await fetch('api/pedidos.php', {
                    method: 'POST',
                    headers: getHeaders(true),
                    body: JSON.stringify({ id: id, estado: nuevoEstado })
                });

                const resultado = await verificarRespuesta(res);
                
                if (resultado.success) {
                    window.mostrarFlashcard(
                        esCompletado ? 'Pedido completado con éxito' : 'Pedido cancelado correctamente', 
                        'success'
                    );
                    cargarPedidos();
                } else {
                    window.mostrarFlashcard('Error: ' + resultado.error, 'error');
                    cargarPedidos(); 
                }
            } catch (error) {
                if (error.message !== "Sesión vencida o no autorizada.") {
                    window.mostrarFlashcard('Error al procesar el estado.', 'error');
                    cargarPedidos();
                }
            } finally {
                // Restaurar botón
                if (btnConfirmarModal) {
                    btnConfirmarModal.disabled = false;
                    btnConfirmarModal.classList.remove('opacity-75', 'cursor-not-allowed');
                    btnConfirmarModal.innerHTML = textoOriginal;
                }
            }
        });

        setTimeout(() => {
            const btnConfirmarModal = document.getElementById('btn-modal-confirmar');
            if (btnConfirmarModal) {
                if (esCompletado) {
                    btnConfirmarModal.innerText = 'Confirmar Pago';
                    btnConfirmarModal.className = 'bg-emerald-700 text-white text-xs font-semibold uppercase tracking-widest px-4 py-2.5 rounded-sm hover:bg-emerald-800 transition cursor-pointer';
                } else {
                    btnConfirmarModal.innerText = 'Cancelar Pedido';
                    btnConfirmarModal.className = 'bg-red-700 text-white text-xs font-semibold uppercase tracking-widest px-4 py-2.5 rounded-sm hover:bg-red-800 transition cursor-pointer';
                }
            }
        }, 20);
    };

    // ==========================================
    // CONTROLADORES DEL MODAL
    // ==========================================
    window.abrirModalPedido = async (id) => {
        if (!modal) return;

        try {
            const res = await fetch(`api/pedidos.php?id=${id}`, {
                method: 'GET',
                headers: getHeaders()
            });

            const resultado = await verificarRespuesta(res);

            if (!resultado.success) {
                alert('No se pudo obtener el detalle del pedido: ' + resultado.error);
                return;
            }

            const pedido = resultado.data;

            // Inyectar textos básicos
            document.getElementById('modal-id-txt').innerText = pedido.id;
            document.getElementById('modal-fecha-txt').innerText = new Date(pedido.created_at).toLocaleString('es-AR');
            document.getElementById('modal-cliente').innerText = pedido.nombre_cliente;
            document.getElementById('modal-contacto').innerText = `${pedido.email_cliente} · ${pedido.telefono_cliente}`;
            document.getElementById('modal-direccion').innerText = pedido.direccion_envio;
            
            // Formatear Total
            document.getElementById('modal-total').innerText = new Intl.NumberFormat('es-AR', { 
                style: 'currency', currency: 'ARS', maximumFractionDigits: 0 
            }).format(pedido.total);

            // Renderizar desglose de productos
            const containerItems = document.getElementById('modal-items');
            if (pedido.items && pedido.items.length > 0) {
                containerItems.innerHTML = pedido.items.map(i => {
                    const precio = parseFloat(i.precio_unitario);
                    const subtotal = precio * i.cantidad;
                    const precioUnitarioFormateado = new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS', maximumFractionDigits: 0 }).format(precio);
                    const subtotalFormateado = new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS', maximumFractionDigits: 0 }).format(subtotal);

                    return `
                        <div class="flex justify-between text-xs border-b border-stone-100/50 pb-2 pt-1">
                            <div class="flex flex-col">
                                <span class="font-medium text-stone-800">${i.producto_nombre}</span>
                                <span class="text-[10px] text-stone-400">${precioUnitarioFormateado} c/u</span>
                            </div>
                            <span class="font-mono text-stone-600 align-middle my-auto">
                                <span class="text-stone-400 text-[10px] mr-2">x${i.cantidad}</span>${subtotalFormateado}
                            </span>
                        </div>
                    `;
                }).join('');
            } else {
                containerItems.innerHTML = '<p class="text-xs text-stone-400 italic">No hay ítems registrados.</p>';
            }

            // Manejo dinámico del comprobante
            const imgComprobante = document.getElementById('modal-comprobante-img');
            const placeholderComprobante = document.getElementById('modal-comprobante-placeholder');
            
            if (pedido.comprobante_pago && pedido.comprobante_pago.trim() !== '') {
                const rutaCompleta = `../${pedido.comprobante_pago}`;
                
                imgComprobante.src = rutaCompleta;
                imgComprobante.classList.remove('hidden');
                imgComprobante.style.cursor = 'pointer';
                
                imgComprobante.onclick = () => {
                    window.open(rutaCompleta, '_blank');
                };
                
                placeholderComprobante.classList.add('hidden');
            } else {
                imgComprobante.src = '';
                imgComprobante.classList.add('hidden');
                imgComprobante.onclick = null;
                placeholderComprobante.classList.remove('hidden');
            }

            const btnConfirmar = document.getElementById('modal-btn-completar');
            const btnCancelar = document.getElementById('modal-btn-cancelar');

            if (pedido.estado === 'pendiente_verificacion') {
                if (btnConfirmar) btnConfirmar.style.display = 'inline-block';
                if (btnCancelar) btnCancelar.style.display = 'inline-block';
                
                if (btnConfirmar) {
                    btnConfirmar.onclick = () => {
                        cerrarModal();
                        cambiarEstado(pedido.id, 'completado');
                    };
                }
                if (btnCancelar) {
                    btnCancelar.onclick = () => {
                        cerrarModal();
                        cambiarEstado(pedido.id, 'cancelado');
                    };
                }
            } else {
                if (btnConfirmar) btnConfirmar.style.display = 'none';
                if (btnCancelar) btnCancelar.style.display = 'none';
            }

            modal.classList.remove('hidden');

        } catch (error) {
            if (error.message !== "Sesión vencida o no autorizada.") {
                alert('Error al conectar con el servidor para obtener los detalles del pedido.');
            }
        }
    };

    window.cerrarModal = () => {
        if (modal) modal.classList.add('hidden');
    };

    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) cerrarModal();
        });
    }

    if (btnFiltrar) {
        btnFiltrar.addEventListener('click', () => {
            if (!filtroDesde.value || !filtroHasta.value) {
                alert('Por favor selecciona ambas fechas.');
                return;
            }
            paginaActual = 1; // Reseteamos a la primera página al aplicar filtros
            cargarPedidos();
        });
    }

    if (btnLimpiar) {
        btnLimpiar.addEventListener('click', () => {
            filtroDesde.value = '';
            filtroHasta.value = '';
            paginaActual = 1; // Reseteamos también al limpiar filtros
            cargarPedidos();
        });
    }

    cargarPedidos();
});