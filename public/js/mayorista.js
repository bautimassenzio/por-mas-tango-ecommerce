// public/js/mayorista.js

document.addEventListener("DOMContentLoaded", () => {
    const formMayorista = document.getElementById("form-mayorista");
    const contenedorMensaje = document.getElementById("contenedor-mensaje");
    const btnSubmit = document.getElementById("btn-submit");

    if (!formMayorista) return;

    formMayorista.addEventListener("submit", async (e) => {
        e.preventDefault();

        // Feedback visual: deshabilitamos el botón y ponemos estado de carga
        const textoOriginalBtn = btnSubmit.innerHTML;
        btnSubmit.disabled = true;
        btnSubmit.classList.add("opacity-60", "cursor-not-allowed");
        btnSubmit.innerHTML = `
            <span class="inline-flex items-center gap-2">
                <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Enviando solicitud...
            </span>
        `;

        // Ocultamos mensajes previos
        contenedorMensaje.classList.add("hidden");
        contenedorMensaje.innerHTML = "";

        // Capturamos datos del formulario
        const formData = new FormData(formMayorista);

        try {
            const response = await fetch("api/mayorista.php", {
                method: "POST",
                body: formData
            });

            if (!response.ok) {
                throw new Error("Error en la comunicación con el servidor");
            }

            const res = await response.json();

            if (res.success) {
                // Alerta de éxito
                contenedorMensaje.innerHTML = `
                    <div class="p-4 bg-stone-900 text-stone-100 text-xs rounded-sm leading-relaxed flex items-center justify-between">
                        <span>${res.message}</span>
                    </div>
                `;
                formMayorista.reset(); // Limpiamos los inputs
            } else {
                // Alerta de error de validación
                contenedorMensaje.innerHTML = `
                    <div class="p-4 bg-red-50 border border-red-200 text-red-700 text-xs rounded-sm">
                        ${res.message}
                    </div>
                `;
            }

            contenedorMensaje.classList.remove("hidden");

        } catch (error) {
            console.error("Error al enviar consulta mayorista:", error);
            contenedorMensaje.innerHTML = `
                <div class="p-4 bg-red-50 border border-red-200 text-red-700 text-xs rounded-sm">
                    Ocurrió un problema de conexión. Por favor, intentalo de nuevo en unos minutos.
                </div>
            `;
            contenedorMensaje.classList.remove("hidden");
        } finally {
            // Restauramos el botón a su estado normal
            btnSubmit.disabled = false;
            btnSubmit.classList.remove("opacity-60", "cursor-not-allowed");
            btnSubmit.innerHTML = textoOriginalBtn;
        }
    });
});