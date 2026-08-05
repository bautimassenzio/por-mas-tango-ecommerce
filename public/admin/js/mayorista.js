// js/mayorista.js

let paginaActual = 1;
let listaPedidos = []; // Guardamos los datos para abrirlos rápido en el modal

document.addEventListener('DOMContentLoaded', () => {
    cargarPedidosMayoristas();

    document.getElementById('btn-filtrar').addEventListener('click', () => {
        paginaActual = 1;
        cargarPedidosMayoristas();
    });

    document.getElementById('btn-limpiar').addEventListener('click', () => {
        document.getElementById('filtro-desde').value = '';
        document.getElementById('filtro-hasta').value = '';
        paginaActual = 1;
        cargarPedidosMayoristas();
    });

    // Eventos para cerrar el modal
    document.getElementById('btn-cerrar-modal').addEventListener('click', cerrarModal);
    document.getElementById('btn-cerrar-modal-footer').addEventListener('click', cerrarModal);
    document.getElementById('modal-detalle').addEventListener('click', (e) => {
        if (e.target.id === 'modal-detalle') cerrarModal();
    });
});

async function cargarPedidosMayoristas(pagina = paginaActual) {
    paginaActual = pagina;

    const desde = document.getElementById('filtro-desde').value;
    const hasta = document.getElementById('filtro-hasta').value;
    const tbody = document.getElementById('tabla-mayoristas-body');

    const token = localStorage.getItem("admin_token");

    tbody.innerHTML = `<tr><td colspan="4" class="p-8 text-center text-stone-400 text-sm">Cargando...</td></tr>`;

    let url = `api/mayorista.php?pagina=${paginaActual}&limite=10`;
    if (desde) url += `&desde=${desde}`;
    if (hasta) url += `&hasta=${hasta}`;

    try {
        const res = await fetch(url, {
            method: 'GET',
            headers: {
                'Authorization': `Bearer ${token}`
            }
        });

        if (res.status === 401 || res.status === 403) {
            localStorage.removeItem("admin_token");
            window.location.href = "login.php";
            return;
        }

        const json = await res.json();

        if (!json.success) {
            tbody.innerHTML = `<tr><td colspan="4" class="p-8 text-center text-red-500 text-sm">${json.error || 'Error al cargar datos.'}</td></tr>`;
            return;
        }

        listaPedidos = json.data || [];
        renderTabla(listaPedidos);
        renderPaginacion(json.paginacion);

    } catch (err) {
        tbody.innerHTML = `<tr><td colspan="4" class="p-8 text-center text-red-500 text-sm">Error de conexión con el servidor.</td></tr>`;
    }
}

function renderTabla(pedidos) {
    const tbody = document.getElementById('tabla-mayoristas-body');

    if (!pedidos || pedidos.length === 0) {
        tbody.innerHTML = `<tr><td colspan="4" class="p-8 text-center text-stone-400 text-sm">No se encontraron registros.</td></tr>`;
        return;
    }

    tbody.innerHTML = pedidos.map((p, index) => {
        const fecha = new Date(p.fecha_creacion).toLocaleDateString('es-AR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });

        return `
            <tr onclick="abrirModalDetalle(${index})" class="hover:bg-stone-50 cursor-pointer transition text-xs">
                <td class="p-4 font-semibold text-stone-900">${escapeHtml(p.nombre)}</td>
                <td class="p-4 font-mono text-stone-700">${escapeHtml(p.telefono)}</td>
                <td class="p-4 text-stone-600">${escapeHtml(p.email)}</td>
                <td class="p-4 text-stone-500 font-mono text-[11px]">${fecha}</td>
            </tr>
        `;
    }).join('');
}

async function abrirModalDetalle(index) {
    const p = listaPedidos[index];
    if (!p) return;

    const fecha = new Date(p.fecha_creacion).toLocaleDateString('es-AR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });

    document.getElementById('modal-nombre').textContent = p.nombre || 'Sin Nombre';
    document.getElementById('modal-empresa').textContent = p.empresa || '-';
    document.getElementById('modal-localidad').textContent = p.localidad || '-';
    document.getElementById('modal-telefono').textContent = p.telefono || '-';
    document.getElementById('modal-email').textContent = p.email || '-';
    document.getElementById('modal-fecha').textContent = fecha;
    document.getElementById('modal-consulta').textContent = p.consulta || 'Sin consulta especificada.';

    document.getElementById('modal-detalle').classList.remove('hidden');

    // Cambiar estado a 'contactado' en el servidor si figura como 'pendiente'
    if (p.estado === 'pendiente') {
        await marcarComoContactado(p.id, index);
    }
}

async function marcarComoContactado(id, index) {
    const token = localStorage.getItem("admin_token");

    try {
        const res = await fetch('api/mayorista.php', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${token}`
            },
            body: JSON.stringify({
                id: id,
                estado: 'contactado'
            })
        });

        const json = await res.json();
        if (json.success) {
            // Actualizamos en la lista local para no repetir la llamada si reabre el modal
            listaPedidos[index].estado = 'contactado';
        }
    } catch (err) {
        console.error('Error al actualizar el estado a contactado:', err);
    }
}

function cerrarModal() {
    document.getElementById('modal-detalle').classList.add('hidden');
}

function renderPaginacion(pag) {
    const container = document.getElementById('paginacion-container');

    if (!pag || pag.total_paginas <= 1) {
        container.innerHTML = `<span>Total: ${pag ? pag.total_registros : 0} registros</span>`;
        return;
    }

    let botones = '';
    for (let i = 1; i <= pag.total_paginas; i++) {
        const activo = i === pag.pagina_actual 
            ? 'bg-stone-900 text-white font-bold' 
            : 'bg-white text-stone-600 border border-stone-200 hover:bg-stone-50';
        botones += `<button onclick="cargarPedidosMayoristas(${i})" class="px-2.5 py-1 text-xs rounded-sm transition cursor-pointer ${activo}">${i}</button> `;
    }

    container.innerHTML = `
        <span>Página ${pag.pagina_actual} de ${pag.total_paginas} (${pag.total_registros} registros)</span>
        <div class="flex gap-1">${botones}</div>
    `;
}

function escapeHtml(text) {
    if (!text) return '';
    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}