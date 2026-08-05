document.addEventListener('DOMContentLoaded', () => {
    const btnNotif = document.getElementById('btn-notificaciones');
    const modalNotif = document.getElementById('modal-notificaciones');
    const badge = document.getElementById('badge-notificaciones');
    const listaNotif = document.getElementById('lista-notificaciones');
    const txtTotal = document.getElementById('txt-total-notif');

    if (!btnNotif || !modalNotif) return;

    const token = localStorage.getItem("admin_token");

    // Toggle para mostrar/ocultar el desplegable
    btnNotif.addEventListener('click', (e) => {
        e.stopPropagation();
        modalNotif.classList.toggle('hidden');
    });

    // Cerrar al hacer clic fuera del dropdown
    document.addEventListener('click', (e) => {
        if (!modalNotif.contains(e.target) && !btnNotif.contains(e.target)) {
            modalNotif.classList.add('hidden');
        }
    });

    // Función principal para pedir notificaciones
    window.cargarNotificaciones = async function() {
        try {
            const res = await fetch('api/notificaciones.php', {
                headers: { 'Authorization': `Bearer ${token}` }
            });

            if (!res.ok) return;

            const resultado = await res.json();

            if (!resultado.success) return;

            const total = resultado.count;
            const items = resultado.data || [];

            // Actualizar Badge
            if (total > 0) {
                badge.innerText = total > 99 ? '99+' : total;
                badge.classList.remove('hidden');
                txtTotal.innerText = `${total} pend.`;
            } else {
                badge.classList.add('hidden');
                txtTotal.innerText = `0 pendientes`;
            }

            // Renderizar la lista
            if (items.length === 0) {
                listaNotif.innerHTML = `
                    <div class="p-6 text-center text-stone-400 italic">
                        No hay acciones ni pedidos pendientes.
                    </div>
                `;
                return;
            }

            listaNotif.innerHTML = items.map(item => {
                let tagColor = '';
                let tagTexto = '';

                // Configuración de badges según el motivo o tipo de notificación
                if (item.tipo === 'mayorista') {
                    tagColor = 'bg-amber-100 text-amber-800';
                    tagTexto = 'Mayorista';
                } else if (item.motivo === 'despacho_pendiente') {
                    tagColor = 'bg-purple-100 text-purple-800';
                    tagTexto = 'Falta Seguimiento';
                } else {
                    tagColor = 'bg-blue-100 text-blue-800';
                    tagTexto = 'Venta Web';
                }
                
                // Formato de fecha
                const fecha = new Date(item.fecha).toLocaleDateString('es-AR', {
                    day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit'
                });

                // Detalle visual
                let detalleVisual = 'Consulta pendiente';
                if (item.total !== null) {
                    const monto = new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS', maximumFractionDigits: 0 }).format(item.total);
                    detalleVisual = item.motivo === 'despacho_pendiente' ? `${monto} • Listo para despachar` : monto;
                }

                // Lógica de redirección según el tipo y motivo
                let urlRedireccion = '#';

                if (item.tipo === 'mayorista') {
                    urlRedireccion = `mayorista.php?id=${item.id}`;
                } else if (item.motivo === 'despacho_pendiente') {
                    urlRedireccion = `despachos.php?id=${item.id}`;
                } else {
                    urlRedireccion = `pedidos-pendientes.php?id=${item.id}`;
                }

                return `
                    <a href="${urlRedireccion}" class="block p-3 hover:bg-stone-50 transition border-b border-stone-100 last:border-none">
                        <div class="flex justify-between items-start mb-1">
                            <span class="text-[10px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded-sm ${tagColor}">
                                ${tagTexto} #${item.id}
                            </span>
                            <span class="text-[10px] text-stone-400 font-mono">${fecha}</span>
                        </div>
                        <p class="font-medium text-stone-800 text-xs truncate mb-0.5">${item.nombre_cliente}</p>
                        <p class="text-[11px] text-stone-500 font-semibold">${detalleVisual}</p>
                    </a>
                `;
            }).join('');

        } catch (error) {
            console.error("Error cargando notificaciones:", error);
        }
    };

    // Cargar inmediatamente
    cargarNotificaciones();

    // Polling: Consultar cada 30 segundos automáticamente
    setInterval(cargarNotificaciones, 30000);
});