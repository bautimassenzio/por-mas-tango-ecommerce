// public/js/cargar.js
document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("form-cargar-producto");
    const inputImagenes = document.getElementById("input-imagenes");
    const previewContainer = document.getElementById("preview-galeria");

    if (!form) return;

    const token = localStorage.getItem("admin_token");
    let archivosSeleccionados = []; // Mantendrá el orden real de las imágenes a subir
    let draggedIdx = null;

    // --- Manejo de Previsualización y Drag and Drop ---
    if (inputImagenes && previewContainer) {
        inputImagenes.addEventListener("change", (e) => {
            const files = Array.from(e.target.files);
            if (files.length === 0) return;

            // Acumular o reemplazar la selección
            archivosSeleccionados = [...archivosSeleccionados, ...files];
            renderPreview();
        });
    }

    function renderPreview() {
        if (archivosSeleccionados.length === 0) {
            previewContainer.innerHTML = "";
            previewContainer.classList.add("hidden");
            return;
        }

        previewContainer.classList.remove("hidden");
        previewContainer.innerHTML = "";

        archivosSeleccionados.forEach((file, index) => {
            const card = document.createElement("div");
            card.className = "relative group border border-stone-200 rounded-sm overflow-hidden bg-stone-100 cursor-move transition shadow-xs";
            card.draggable = true;
            card.dataset.index = index;

            // Leemos el archivo local con FileReader para mostrar la imagen en tiempo real
            const reader = new FileReader();
            reader.onload = (e) => {
                card.innerHTML = `
                    <img src="${e.target.result}" alt="Preview" class="w-full h-28 object-cover pointer-events-none">
                    <div class="absolute top-1 left-1 bg-black/70 text-white text-[9px] font-bold px-1.5 py-0.5 rounded">
                        ${index === 0 ? 'PORTADA' : '#' + (index + 1)}
                    </div>
                    <button type="button" data-index="${index}" class="btn-eliminar-img absolute top-1 right-1 bg-red-600 text-white p-1 rounded-full opacity-0 group-hover:opacity-100 transition hover:bg-red-700">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                `;

                // Evento para eliminar imagen de la selección previa
                card.querySelector(".btn-eliminar-img").addEventListener("click", (evt) => {
                    evt.stopPropagation();
                    const idxToRemove = parseInt(evt.currentTarget.dataset.index);
                    archivosSeleccionados.splice(idxToRemove, 1);
                    renderPreview();
                });
            };
            reader.readAsDataURL(file);

            // Eventos HTML5 Drag & Drop
            card.addEventListener("dragstart", (e) => {
                draggedIdx = index;
                card.classList.add("opacity-40");
                e.dataTransfer.effectAllowed = "move";
            });

            card.addEventListener("dragover", (e) => {
                e.preventDefault();
                e.dataTransfer.dropEffect = "move";
            });

            card.addEventListener("drop", (e) => {
                e.preventDefault();
                e.stopPropagation();

                const targetIdx = parseInt(card.dataset.index);
                if (draggedIdx !== null && draggedIdx !== targetIdx) {
                    // Reordenar el arreglo interno
                    const [movedFile] = archivosSeleccionados.splice(draggedIdx, 1);
                    archivosSeleccionados.splice(targetIdx, 0, movedFile);
                    renderPreview();
                }
            });

            card.addEventListener("dragend", () => {
                card.classList.remove("opacity-40");
                draggedIdx = null;
            });

            previewContainer.appendChild(card);
        });
    }

    // --- Envío del Formulario ---
    form.addEventListener("submit", (e) => {
        e.preventDefault();

        const formData = new FormData(form);

        // Eliminamos la entrada por defecto del input="imagenes[]" para controlar manualmente el orden
        formData.delete("imagenes[]");

        // Adjuntamos los archivos en el orden exacto en el que quedaron en archivosSeleccionados
        archivosSeleccionados.forEach((file) => {
            formData.append("imagenes[]", file);
        });

        fetch('api/productos.php', {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${token}`
            },
            body: formData
        })
        .then(res => {
            if (res.status === 401 || res.status === 403) {
                localStorage.removeItem("admin_token");
                window.location.href = "login.php";
                throw new Error("Sesión vencida.");
            }
            return res.json();
        })
        .then(data => {
            if (data.id || data.success) {
                window.mostrarFlashcard("¡Prenda guardada con éxito!", "success");
                setTimeout(() => {
                    window.location.href = "index.php";
                }, 1500);
            } else {
                window.mostrarFlashcard("Error: " + (data.error || "No se pudo guardar la prenda."), "error");
            }
        })
        .catch(error => {
            console.error("Error al guardar producto:", error);
            if (error.message !== "Sesión vencida.") {
                window.mostrarFlashcard("Ocurrió un error de conexión al guardar.", "error");
            }
        });
    });
});