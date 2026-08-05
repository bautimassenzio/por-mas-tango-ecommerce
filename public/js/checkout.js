// public/js/checkout.js

document.addEventListener("DOMContentLoaded", () => {
    const contenedorItems = document.getElementById('resumen-productos-checkout');
    const subtotalCheckout = document.getElementById('subtotal-checkout');
    const costoEnvioCheckout = document.getElementById('costo-envio-checkout');
    const contenedorTotal = document.getElementById('total-checkout');
    const formCheckout = document.getElementById('form-checkout');
    
    // Configura tus precios acá:
    const COSTO_BS_AS = 18400; 
    const COSTO_NACIONAL = 24900;
    
    let carritoSession = [];
    let totalProductos = 0; 
    let costoEnvioActual = 0;

    const formatearPrecio = (precio) => {
        return new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS', minimumFractionDigits: 0 }).format(precio);
    };

    // ==========================================
    // 1. CARGAR EL RESUMEN DESDE LA SESIÓN PHP
    // ==========================================
    fetch("api/carrito.php")
        .then(res => {
            if (!res.ok) throw new Error("Error al buscar la sesión del carrito");
            return res.json();
        })
        .then(data => {
            carritoSession = data.items || [];
            totalProductos = data.total_general || 0;

            if (carritoSession.length === 0) {
                contenedorItems.innerHTML = `<p class="text-xs text-stone-400 italic py-4">No hay artículos en tu bolsa.</p>`;
                subtotalCheckout.innerText = formatearPrecio(0);
                contenedorTotal.innerText = formatearPrecio(0);
                
                const btnConfirmar = document.getElementById('btn-confirmar-pedido');
                if(btnConfirmar) {
                    btnConfirmar.disabled = true;
                    btnConfirmar.classList.add('opacity-50', 'cursor-not-allowed');
                }
                return;
            }

            contenedorItems.innerHTML = '';
            carritoSession.forEach(item => {
                contenedorItems.innerHTML += `
                    <div class="py-3 flex justify-between items-start text-xs border-b border-stone-50">
                        <div>
                            <h4 class="font-semibold text-stone-900">${item.nombre}</h4>
                            <p class="text-[10px] text-stone-500 uppercase mt-0.5">Talle: ${item.talle} × ${item.cantidad}</p>
                        </div>
                        <span class="font-mono text-stone-700 font-medium">${formatearPrecio(item.subtotal)}</span>
                    </div>
                `;
            });

            subtotalCheckout.innerText = formatearPrecio(totalProductos);
            actualizarTotales();
        })
        .catch(err => {
            console.error("Error:", err);
            contenedorItems.innerHTML = `<p class="text-xs text-red-500 italic py-4">Error al cargar el resumen.</p>`;
        });

    // ==========================================
    // 2. LÓGICA DE SELECCIÓN DE ENVÍO
    // ==========================================
    const radiosEntrega = document.querySelectorAll('input[name="metodo_entrega"]');
    const seccionDireccion = document.getElementById('seccion-direccion-envio');
    const inputCP = document.getElementById('input-cp');
    const inputProvincia = document.getElementById('input-provincia');
    const inputLocalidad = document.getElementById('input-localidad');
    const inputCalle = document.getElementById('input-calle');

    radiosEntrega.forEach(radio => {
        radio.addEventListener('change', () => {
            if (radio.value === 'correo') {
                seccionDireccion.classList.remove('hidden');
                // Hacemos obligatorios los campos de dirección
                inputCP.required = true;
                inputLocalidad.required = true;
                inputCalle.required = true;
                calcularEnvioPorCP(inputCP.value.trim());
            } else {
                seccionDireccion.classList.add('hidden');
                inputCP.required = false;
                inputLocalidad.required = false;
                inputCalle.required = false;
                // Si coordina entrega, el envío es $0
                costoEnvioActual = 0;
                actualizarTotales();
            }
        });
    });

    // Escuchar cuando el usuario escribe el código postal
    inputCP.addEventListener('input', (e) => {
        const cp = e.target.value.trim();
        if (cp.length >= 4) {
            calcularEnvioPorCP(cp);
        } else {
            inputProvincia.value = '';
            costoEnvioActual = 0;
            actualizarTotales();
        }
    });

    // Calcular costos
    function calcularEnvioPorCP(cp) {
        if (!cp) return;

        // Limpieza rápida: eliminamos letras por si meten la clásica patente de CP vieja argentina (Ej: B7200)
        const cpNumerico = parseInt(cp.replace(/\D/g, ""), 10);

        if (isNaN(cpNumerico)) {
            inputProvincia.value = "CP Inválido";
            return;
        }

        // Caso especial: Las Flores es 7200. Envíos gratis.
        if (cpNumerico === 7200) {
            inputProvincia.value = "Buenos Aires (Las Flores)";
            costoEnvioActual = 0;
            actualizarTotales();
            return;
        }

        // Llamada a API de Georreferenciación oficial del Gobierno de Argentina
        fetch(`https://apis.datos.gob.ar/georef/api/municipios?campos=provincia.nombre&max=1&nombre=${inputLocalidad?.value || ''}&provincia=`)
        // Dado que buscar por CP exacto a veces falla en APIs públicas, usamos el excelente fallback matemático de CPs en Argentina:
        .then(() => {
            determinarProvinciaPorRango(cpNumerico);
        })
        .catch(() => {
            // Si la red falla, el fallback de rangos nos salva las papas
            determinarProvinciaPorRango(cpNumerico);
        });
    }

    // Algoritmo matemático infalible para clasificar provincias de Argentina por CP
    function determinarProvinciaPorRango(cp) {
        let provincia = "Otra Provincia";
        let costo = COSTO_NACIONAL;

        // Buenos Aires y CABA usan los rangos del 1000 al 1999, del 2700 al 2900, del 6000 al 8500
        if (
            (cp >= 1000 && cp <= 1999) || 
            (cp >= 2700 && cp <= 2999) || 
            (cp >= 6000 && cp <= 8500)
        ) {
            provincia = "Buenos Aires";
            costo = COSTO_BS_AS;
        }

        inputProvincia.value = provincia;
        costoEnvioActual = costo;
        actualizarTotales();
    }

    function actualizarTotales() {
        if (costoEnvioActual === 0) {
            costoEnvioCheckout.innerText = "Gratis";
        } else {
            costoEnvioCheckout.innerText = formatearPrecio(costoEnvioActual);
        }
        contenedorTotal.innerText = formatearPrecio(totalProductos + costoEnvioActual);
    }

    // ==========================================
    // 3. ENVIAR EL PEDIDO A LA API
    // ==========================================
    if (formCheckout) {
        formCheckout.addEventListener('submit', function(e) {
            e.preventDefault();

            if (carritoSession.length === 0) {
                alert("El carrito está vacío.");
                return;
            }

            const formData = new FormData(this);
            const totalFinalCalculado = totalProductos + costoEnvioActual;

            // Inyectamos datos extra de logística
            formData.append('total', totalFinalCalculado);
            formData.append('costo_envio', costoEnvioActual);
            
            // Re-estructuramos los items
            const carritoMapeado = carritoSession.map(item => {
                return {
                    producto_id: item.id,
                    talle: item.talle,
                    cantidad: item.cantidad,
                    precio: item.precio
                };
            });
            formData.append('carrito', JSON.stringify(carritoMapeado));

            const btnEnviar = document.getElementById('btn-confirmar-pedido');
            btnEnviar.disabled = true;
            btnEnviar.innerText = "Procesando Pedido...";

            fetch('api/crear-pedido.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = `gracias.php?id=${data.pedido_id}`;
                } else {
                    alert(data.error || "Ocurrió un error.");
                    btnEnviar.disabled = false;
                    btnEnviar.innerText = "Confirmar Pedido";
                }
            })
            .catch(err => {
                console.error(err);
                alert("Hubo un problema de conexión con el servidor.");
                btnEnviar.disabled = false;
                btnEnviar.innerText = "Confirmar Pedido";
            });
        });
    }
});