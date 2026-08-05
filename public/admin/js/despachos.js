// public/admin/js/despachos.js
document.addEventListener('DOMContentLoaded', () => {
    const tablaDespachos = document.getElementById('tabla-despachos-body');
    const modalDespacho = document.getElementById('modal-despacho');
    const inputTracking = document.getElementById('input-tracking');
    const inputId = document.getElementById('despacho-id');

    const txtId = document.getElementById('modal-id-txt');
    const txtCliente = document.getElementById('despacho-cliente-txt');
    const txtDireccion = document.getElementById('despacho-direccion-txt');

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

    // Carga los pedidos cuyo pago ya está verificado (completados), pero no se han enviado todavía
    async function cargarDespachos() {
        try {
            const res = await fetch('api/pedidos.php?estado=completado', {
                method: 'GET',
                headers: getHeaders()
            });

            const resultado = await verificarRespuesta(res);

            if (!resultado.success) {
                tablaDespachos.innerHTML = `<tr><td colspan="4" class="p-8 text-center text-red-500 text-xs">Error: ${resultado.error}</td></tr>`;
                return;
            }

            const pedidos = resultado.data || [];

            // Filtramos únicamente los que no poseen código de seguimiento cargado
            const pendientes = pedidos.filter(p => !p.codigo_seguimiento || p.codigo_seguimiento.trim() === '');

            if (pendientes.length === 0) {
                tablaDespachos.innerHTML = `
                    <tr>
                        <td colspan="4" class="p-12 text-center text-stone-400 py-20 text-sm">
                            <span class="block text-lg mb-1">✨</span>
                            No hay envíos pendientes de despacho por el momento.
                        </td>
                    </tr>`;
                return;
            }

            tablaDespachos.innerHTML = '';

            pendientes.forEach(p => {
                const itemsHtml = p.items ? p.items.map(i => 
                    `<span class="block text-xs text-stone-600">${i.producto_nombre} <span class="text-stone-400 font-mono">(x${i.cantidad})</span></span>`
                ).join('') : '<span class="text-xs text-stone-400 italic">Sin productos</span>';

                const fecha = new Date(p.created_at).toLocaleDateString('es-AR', {
                    day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit'
                });

                const fila = document.createElement('tr');
                fila.className = "hover:bg-stone-50/50 transition duration-150 align-top";
                fila.innerHTML = `
                    <td class="p-4 border-b border-stone-100">
                        <p class="font-semibold text-stone-900 text-sm">${p.nombre_cliente}</p>
                        <p class="text-[11px] text-stone-400 font-mono">${p.email_cliente}</p>
                        <p class="text-xs text-stone-500 mt-1.5 italic">${p.direccion_envio}</p>
                    </td>
                    <td class="p-4 border-b border-stone-100 font-mono text-xs text-stone-500">${fecha} hs</td>
                    <td class="p-4 border-b border-stone-100">${itemsHtml}</td>
                    <td class="p-4 border-b border-stone-100 text-right my-auto align-middle">
                        <button class="btn-despacho bg-stone-900 hover:bg-stone-800 text-white text-[10px] uppercase tracking-widest font-semibold px-4 py-2 rounded-sm shadow-xs transition cursor-pointer">
                            Cargar Tracking
                        </button>
                    </td>
                `;

                // Asignamos los datos del pedido al botón mediante closure
                const btn = fila.querySelector('.btn-despacho');
                btn.addEventListener('click', () => abrirModalDespacho(p));

                tablaDespachos.appendChild(fila);
            });

        } catch (error) {
            if (error.message !== "Sesión vencida o no autorizada.") {
                tablaDespachos.innerHTML = `<tr><td colspan="4" class="p-8 text-center text-red-500 text-xs">Error de conexión con el servidor.</td></tr>`;
            }
        }
    }

    window.abrirModalDespacho = (pedido) => {
        inputId.value = pedido.id;
        txtId.innerText = pedido.id;
        txtCliente.innerText = pedido.nombre_cliente;
        txtDireccion.innerText = pedido.direccion_envio;
        inputTracking.value = ''; // Reseteo de inputs del modal
        
        modalDespacho.classList.remove('hidden');
        inputTracking.focus();
    };

    window.cerrarModalDespacho = () => {
        modalDespacho.classList.add('hidden');
    };

    window.confirmarDespacho = async () => {
        const id = inputId.value;
        const tracking = inputTracking.value.trim();

        if (!tracking) {
            alert('Por favor, ingrese un código de seguimiento válido.');
            return;
        }

        // Seleccionamos el botón de confirmación del modal para bloquearlo y evitar doble submit
        const btnConfirmar = modalDespacho.querySelector('button[onclick*="confirmarDespacho"]');
        if (btnConfirmar) btnConfirmar.disabled = true;

        if (window.mostrarLoader) {
            window.mostrarLoader("Enviando mail de seguimiento...");
        }

        try {
            const res = await fetch('api/pedidos.php', {
                method: 'POST',
                headers: getHeaders(true),
                body: JSON.stringify({
                    id: id,
                    estado: 'despachado',
                    codigo_seguimiento: tracking
                })
            });

            const resultado = await verificarRespuesta(res);

            if (resultado.success) {
                cerrarModalDespacho();
                
                if (window.mostrarFlashcard) {
                    window.mostrarFlashcard("Pedido despachado. Correo de seguimiento enviado.", "success");
                } else {
                    alert("¡Pedido marcado como despachado con éxito!");
                }
                
                cargarDespachos();
            } else {
                alert("Error al procesar el envío: " + (resultado.error || "No se pudo actualizar"));
            }

        } catch (error) {
            if (error.message !== "Sesión vencida o no autorizada.") {
                alert("No se pudo conectar con el endpoint de despacho.");
            }
        } finally {
            if (window.ocultarLoader) window.ocultarLoader();
            if (btnConfirmar) btnConfirmar.disabled = false;
        }
    };

    // Cerrar modal clickeando fuera de su contenedor blanco
    modalDespacho.addEventListener('click', (e) => {
        if (e.target === modalDespacho) cerrarModalDespacho();
    });

    cargarDespachos();
});