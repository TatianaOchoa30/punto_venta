document.addEventListener("DOMContentLoaded", function() {
    console.log("Dashboard JS ejecutándose..."); // Mira esto en F12

    const modal = document.getElementById('modalBienvenida');
    const btn = document.getElementById('btnEntendido');

    if (modal) {
        // Mostramos el modal SIEMPRE para pruebas
        modal.style.display = 'flex';
        console.log("Modal activado en modo prueba.");
    } else {
        console.error("No se encontró el modal en el HTML.");
    }

    if (btn) {
        btn.addEventListener('click', function() {
            modal.style.display = 'none';
        });
    }
});