<?php
session_start();
// Si ya está logueado, lo redirigimos directamente al panel
if (isset($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingreso al Sistema - Tienda Ana Admin</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..700;1,400..700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-serif { font-family: 'Playfair Display', Georgia, serif; }
    </style>
</head>
<body class="bg-[#f9f8f3] text-stone-800 flex items-center justify-center min-h-screen antialiased px-4">

    <div class="max-w-md w-full bg-white p-8 rounded-sm border border-stone-200/60 shadow-xs">
        <div class="text-center mb-8">
            <div class="text-stone-900 font-serif font-bold text-2xl tracking-wide">
                Tienda Ana
            </div>
            <span class="text-[#c5a880] text-xs uppercase tracking-widest block mt-1 font-semibold">
                Control Panel Authentication
            </span>
        </div>

        <form id="form-login" class="space-y-5">
            <div>
                <label for="usuario" class="text-[10px] font-bold text-stone-400 uppercase tracking-widest block mb-2">
                    Usuario
                </label>
                <input type="text" id="usuario" required
                    class="w-full bg-[#fcfbf7] border border-stone-200 rounded-sm px-4 py-2.5 text-sm text-stone-800 placeholder-stone-400 focus:outline-none focus:border-stone-400 transition">
            </div>

            <div>
                <label for="password" class="text-[10px] font-bold text-stone-400 uppercase tracking-widest block mb-2">
                    Contraseña
                </label>
                <input type="password" id="password" required
                    class="w-full bg-[#fcfbf7] border border-stone-200 rounded-sm px-4 py-2.5 text-sm text-stone-800 placeholder-stone-400 focus:outline-none focus:border-stone-400 transition">
            </div>

            <button type="submit" 
                class="w-full bg-black text-white text-xs font-semibold uppercase tracking-widest py-3 rounded-sm hover:bg-stone-800 transition mt-2 cursor-pointer">
                Ingresar al Sistema
            </button>
        </form>
    </div>

    <!-- Integración de tus componentes globales (Flashcards, etc.) -->
    <script src="js/componentes.js"></script>
    <script>
        document.getElementById('form-login').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const usuario = document.getElementById('usuario').value;
            const password = document.getElementById('password').value;

            try {
                const response = await fetch('api/login.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ usuario, password })
                });

                const resultado = await response.json();

                if (resultado.success) {
                    // Guardar el token JWT en localStorage para las peticiones a la API
                    localStorage.setItem("admin_token", resultado.token);

                    if (window.mostrarFlashcard) {
                        window.mostrarFlashcard("Acceso concedido. Redirigiendo...", "success");
                    }
                    setTimeout(() => {
                        window.location.href = 'index.php';
                    }, 1000);
                } else {
                    if (window.mostrarFlashcard) {
                        window.mostrarFlashcard(resultado.error || "Credenciales inválidas.", "error");
                    } else {
                        alert(resultado.error);
                    }
                }
            } catch (error) {
                if (window.mostrarFlashcard) {
                    window.mostrarFlashcard("Error de conexión con el servidor.", "error");
                }
            }
        });
    </script>
</body>
</html>