document.addEventListener("DOMContentLoaded", () => {
    const urlParams = new URLSearchParams(window.location.search);
    const productoId = urlParams.get('id');
    const formProducto = document.getElementById("form-editar-producto");
    const formStock = document.getElementById("form-editar-stock");
    const contenedorImagenes = document.getElementById("contenedor-imagenes");
    const inputNuevasImagenes = document.getElementById("nuevas-imagenes");
    const previewNuevasContainer = document.getElementById("preview-nuevas-imagenes");
    const btnGuardarOrden = document.getElementById("btn-guardar-orden");

    if (!productoId) { 
        window.location.href = "index.php"; 
        return; 
    }

    const token = localStorage.getItem("admin_token");
    let imagenesActuales = []; // Copia mutable local de las imágenes del servidor
    let archivosNuevos = [];   // Nuevas imágenes a subir
    let draggedIndex = null;

    const getHeaders = (hasBody = false) => {
        const headers = { 'Authorization': `Bearer ${token}` };
        if (hasBody) {
            headers['Content-Type'] = 'application/json';
        }
        return headers;
    };

    const verificarRespuesta = async (res) => {
        if (res.status === 401 || res.status === 403) {
            localStorage.removeItem("admin_token");
            window.location.href = "login.php";
            throw new Error("Sesión vencida o no autorizada.");
        }
        return res.json();
    };

    // --- RENDERIZADO Y REORDENAMIENTO DE IMÁGENES EXISTENTES ---
    function renderizarGaleria() {
        contenedorImagenes.innerHTML = "";
        if (!imagenesActuales || imagenesActuales.length === 0) {
            contenedorImagenes.innerHTML = `<p class="text-xs text-stone-400 col-span-full">Sin imágenes registradas.</p>`;
            if (btnGuardarOrden) btnGuardarOrden.classList.add("hidden");
            return;
        }

        imagenesActuales.forEach((img, idx) => {
            const div = document.createElement("div");
            div.className = "relative group border border-stone-200 rounded-sm overflow-hidden bg-stone-100 cursor-move shadow-xs transition";
            div.draggable = true;
            div.dataset.index = idx;

            div.innerHTML = `
                <img src="${img.imagen}" class="w-full h-24 object-cover pointer-events-none" alt="Prenda">
                <div class="absolute top-1 left-1 bg-black/70 text-white text-[9px] font-bold px-1.5 py-0.5 rounded">
                    ${idx === 0 ? 'PORTADA' : '#' + (idx + 1)}
                </div>
                <button type="button" data-img-id="${img.id}" class="btn-eliminar-img absolute top-1 right-1 bg-red-600 text-white p-1 rounded-full opacity-0 group-hover:opacity-100 transition hover:bg-red-700 shadow">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            `;

            // Evento para eliminar imagen individual
            div.querySelector(".btn-eliminar-img").addEventListener("click", async (e) => {
                e.stopPropagation();
                const imgId = e.currentTarget.dataset.imgId;
                if (!confirm("¿Eliminar esta imagen de la prenda?")) return;

                try {
                    const res = await fetch(`api/productos.php?action=delete_image&id=${imgId}`, {
                        method: 'DELETE',
                        headers: getHeaders()
                    });
                    const resData = await verificarRespuesta(res);
                    if (resData.success) {
                        if (window.mostrarFlashcard) window.mostrarFlashcard("Imagen eliminada.", "success");
                        cargarProducto();
                    } else {
                        if (window.mostrarFlashcard) window.mostrarFlashcard("Error al eliminar imagen.", "error");
                    }
                } catch (err) {
                    console.error(err);
                }
            });

            // Drag & Drop
            div.addEventListener("dragstart", (e) => {
                draggedIndex = idx;
                div.classList.add("opacity-40");
                e.dataTransfer.effectAllowed = "move";
            });

            div.addEventListener("dragover", (e) => {
                e.preventDefault();
                e.dataTransfer.dropEffect = "move";
            });

            div.addEventListener("drop", (e) => {
                e.preventDefault();
                e.stopPropagation();
                const targetIdx = parseInt(div.dataset.index);

                if (draggedIndex !== null && draggedIndex !== targetIdx) {
                    const [movedItem] = imagenesActuales.splice(draggedIndex, 1);
                    imagenesActuales.splice(targetIdx, 0, movedItem);
                    renderizarGaleria();
                    if (btnGuardarOrden) btnGuardarOrden.classList.remove("hidden");
                }
            });

            div.addEventListener("dragend", () => {
                div.classList.remove("opacity-40");
                draggedIndex = null;
            });

            contenedorImagenes.appendChild(div);
        });
    }

    // Persistir reordenamiento si el usuario toca "Guardar Orden"
    if (btnGuardarOrden) {
        btnGuardarOrden.addEventListener("click", async () => {
            const ordenIds = imagenesActuales.map(i => i.id);
            try {
                const res = await fetch(`api/productos.php?action=reorder_images`, {
                    method: 'POST',
                    headers: getHeaders(true),
                    body: JSON.stringify({ 
                        producto_id: productoId, 
                        orden_ids: ordenIds // Se corrigió 'orden' por 'orden_ids'
                    })
                });
                
                const data = await verificarRespuesta(res);
                if (data.success) {
                    if (window.mostrarFlashcard) window.mostrarFlashcard("Orden actualizado con éxito", "success");
                    btnGuardarOrden.classList.add("hidden");
                }
            } catch (err) {
                console.error(err);
            }
        });
    }

    // --- PREVISUALIZACIÓN DE NUEVAS IMÁGENES A AGREGAR ---
    if (inputNuevasImagenes && previewNuevasContainer) {
        inputNuevasImagenes.addEventListener("change", (e) => {
            const files = Array.from(e.target.files);
            if (files.length === 0) return;

            archivosNuevos = [...archivosNuevos, ...files];
            renderPreviewNuevas();
        });
    }

    function renderPreviewNuevas() {
        if (archivosNuevos.length === 0) {
            previewNuevasContainer.innerHTML = "";
            previewNuevasContainer.classList.add("hidden");
            return;
        }

        previewNuevasContainer.classList.remove("hidden");
        previewNuevasContainer.innerHTML = "";

        archivosNuevos.forEach((file, index) => {
            const card = document.createElement("div");
            card.className = "relative group border border-stone-200 rounded-sm overflow-hidden bg-stone-50 shadow-xs";

            const reader = new FileReader();
            reader.onload = (e) => {
                card.innerHTML = `
                    <img src="${e.target.result}" alt="Nuevas" class="w-full h-20 object-cover">
                    <span class="absolute top-1 left-1 bg-green-700 text-white text-[8px] font-bold px-1 rounded">NUEVA</span>
                    <button type="button" data-index="${index}" class="btn-eliminar-nueva absolute top-1 right-1 bg-red-600 text-white p-1 rounded-full opacity-80 hover:opacity-100 transition shadow">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                `;

                card.querySelector(".btn-eliminar-nueva").addEventListener("click", (evt) => {
                    const idxToRemove = parseInt(evt.currentTarget.dataset.index);
                    archivosNuevos.splice(idxToRemove, 1);
                    renderPreviewNuevas();
                });
            };
            reader.readAsDataURL(file);
            previewNuevasContainer.appendChild(card);
        });
    }

    // --- CARGAR DATOS DEL PRODUCTO ---
    async function cargarProducto() {
        try {
            const res = await fetch(`api/productos.php?id=${productoId}`, {
                method: 'GET',
                headers: getHeaders()
            });

            const p = await verificarRespuesta(res);

            if (p.error) {
                if (window.mostrarFlashcard) window.mostrarFlashcard("Error: " + p.error, "error");
                return;
            }

            document.getElementById("prod-id").value = p.id;
            document.getElementById("nombre").value = p.nombre;
            document.getElementById("precio").value = Math.floor(p.precio);
            document.getElementById("tag").value = p.tag || "";
            document.getElementById("descripcion").value = p.descripcion || "";
            
            // Cargar imágenes
            imagenesActuales = p.imagenes || [];
            renderizarGaleria();

            // Stock de talles
            if (p.talles && Array.isArray(p.talles)) {
                p.talles.forEach(t => {
                    const inputStock = document.getElementById(`stock-talle-${t.talle_id}`);
                    if (inputStock) inputStock.value = t.stock;
                });
            }
        } catch (error) {
            if (error.message !== "Sesión vencida o no autorizada.") {
                if (window.mostrarFlashcard) window.mostrarFlashcard("Error de conexión.", "error");
            }
        }
    }

    // --- ACTUALIZAR DATOS DEL PRODUCTO Y NUEVAS IMÁGENES ---
    formProducto.addEventListener("submit", async (e) => {
        e.preventDefault();

        const formData = new FormData(formProducto);
        
        // Simular método PUT para PHP
        formData.append('_method', 'PUT');

        // Limpiar el input file por defecto y reemplazarlo con el array filtrado por JS
        formData.delete("imagenes[]");
        archivosNuevos.forEach((file) => {
            formData.append("imagenes[]", file);
        });

        try {
            const res = await fetch('api/productos.php', {
                method: 'POST', // Usamos POST para que PHP procese $_FILES y la entrada multipart
                headers: getHeaders(false),
                body: formData
            });

            const resultado = await verificarRespuesta(res);

            if (resultado.success || resultado.message) {
                if (window.mostrarFlashcard) {
                    window.mostrarFlashcard("¡Prenda actualizada con éxito!", "success");
                }
                archivosNuevos = [];
                renderPreviewNuevas();
                inputNuevasImagenes.value = "";
                cargarProducto();
            } else {
                if (window.mostrarFlashcard) {
                    window.mostrarFlashcard("Error: " + (resultado.error || "No se pudo actualizar"), "error");
                }
            }
        } catch (error) {
            if (error.message !== "Sesión vencida o no autorizada.") {
                if (window.mostrarFlashcard) window.mostrarFlashcard("Error de conexión.", "error");
            }
        }
    });

    // --- ACTUALIZAR STOCK ---
    formStock.addEventListener("submit", async (e) => {
        e.preventDefault();
        const tallesPayload = {};
        
        document.querySelectorAll(".input-stock-talle").forEach(input => {
            const talleId = input.dataset.talleId;
            if (talleId) tallesPayload[talleId] = input.value;
        });

        try {
            const res = await fetch('api/stock.php', {
                method: 'POST',
                headers: getHeaders(true),
                body: JSON.stringify({ producto_id: productoId, talles: tallesPayload })
            });

            const resultado = await verificarRespuesta(res);

            if (resultado.success || resultado.message === "Inventario guardado con éxito") {
                if (window.mostrarFlashcard) window.mostrarFlashcard("¡Stock actualizado!", "success");
                setTimeout(() => window.location.href = "index.php", 1200);
            } else {
                if (window.mostrarFlashcard) window.mostrarFlashcard("Error al actualizar stock", "error");
            }
        } catch (error) {
            if (error.message !== "Sesión vencida o no autorizada.") {
                if (window.mostrarFlashcard) window.mostrarFlashcard("Error de conexión.", "error");
            }
        }
    });

    cargarProducto();
});