document.addEventListener("DOMContentLoaded", function() {
    // --- FUNCIONES DE INTERFAZ Y CONTROL DE SCROLL ---
    function bloquearScroll() { 
        document.body.classList.add('modal-open'); 
    }

    function verificarModalesAbiertos() { 
        // Si no hay ningún modal con la clase 'activo', liberamos el scroll del body
        if (document.querySelectorAll('.modal.activo').length === 0) { 
            document.body.classList.remove('modal-open'); 
        } 
    }

    // --- GESTIÓN DEL MODAL DE ALERTAS PERSONALIZADO ---
    const modalAlertas = document.getElementById("modalAlertas");
    const titulo = document.getElementById("tituloAlerta");
    const texto = document.getElementById("textoAlerta");
    const btnAceptar = document.getElementById("btnAceptarAlerta");
    const btnCancelar = document.getElementById("btnCancelarAlerta");

    window.mostrarModal = function(tipo, tituloTexto, mensajeTexto, callback = null, mostrarCancelar = false) {
        if (!modalAlertas) return;
        
        titulo.innerText = tituloTexto;
        texto.innerText = mensajeTexto;
        
        // Configurar visibilidad del botón cancelar
        btnCancelar.style.display = mostrarCancelar ? "inline-block" : "none";
        
        // Aplicar clase de estilo (success, error, info)
        const glass = modalAlertas.querySelector('.glass-modal');
        glass.className = 'glass-modal text-center ' + tipo;
        
        modalAlertas.classList.add('activo');
        bloquearScroll();

        // Configurar acción del botón aceptar
        btnAceptar.onclick = function() {
            modalAlertas.classList.remove("activo");
            verificarModalesAbiertos();
            if (callback) callback();
        };

        // Configurar acción del botón cancelar
        btnCancelar.onclick = function() {
            modalAlertas.classList.remove("activo");
            verificarModalesAbiertos();
        };
    }

    // --- MODAL NUEVO USUARIO ---
    window.abrirModalUsuario = function() {
        const m = document.getElementById('modalUsuario');
        if (m) {
            m.classList.add('activo');
            bloquearScroll();
        }
    };

    window.cerrarModalUsuario = function() {
        const m = document.getElementById('modalUsuario');
        if (m) {
            m.classList.remove('activo');
            const form = document.getElementById('formNuevoUsuario');
            if (form) form.reset();
            verificarModalesAbiertos();
        }
    };

    // --- MODAL EDITAR USUARIO ---
    window.editarUsuario = function(id, event) {
        const fila = event.target.closest('tr');
        if (!fila) return;

        // Extraer datos de la fila de la tabla respetando los nombres de clase del PHP
        const nombre = fila.querySelector('.usuario-nombre').innerText.trim();
        const correo = fila.querySelector('.usuario-correo').innerText.trim();
        const rol = fila.querySelector('.rol-text').getAttribute('data-rol');

        // Llenar el formulario de edición con los datos capturados
        const inputId = document.getElementById('edit_usr_id');
        const inputName = document.getElementById('edit_usr_name');
        const inputEmail = document.getElementById('edit_usr_email');
        const selectRol = document.getElementById('edit_usr_rol');

        if (inputId) inputId.value = id;
        if (inputName) inputName.value = nombre;
        if (inputEmail) inputEmail.value = correo;
        if (selectRol) selectRol.value = rol || 'user';

        const m = document.getElementById('modalEditarUsuario');
        if (m) {
            m.classList.add('activo');
            bloquearScroll();
        }
    };

    window.cerrarModalEditar = function() {
        const m = document.getElementById('modalEditarUsuario');
        if (m) {
            m.classList.remove('activo');
            verificarModalesAbiertos();
        }
    };

    // --- ELIMINAR USUARIO ---
    window.eliminarUsuario = function(id) {
        mostrarModal("error", "¿Estás seguro?", "Esta acción eliminará al usuario permanentemente de la base de datos.", function() {
            fetch('vistas/eliminar_usuario.php?id=' + id)
            .then(res => res.text())
            .then(res => {
                const r = res.trim();
                if (r === 'OK') {
                    mostrarModal("success", "¡Eliminado!", "El usuario ha sido borrado con éxito.", () => {
                        window.location.reload();
                    });
                } else {
                    mostrarModal("error", "Error", "No se pudo eliminar el registro: " + r);
                }
            })
            .catch(err => {
                mostrarModal("error", "Error de conexión", "No se pudo conectar con el servidor.");
            });
        }, true);
    };

    // --- CIERRE DE MODALES AL HACER CLIC FUERA (OVERLAY) ---
    window.addEventListener("click", function(e) {
        if (e.target.classList.contains('modal')) {
            e.target.classList.remove('activo');
            verificarModalesAbiertos();
        }
    });

    // --- ENVÍO DE FORMULARIO: NUEVO USUARIO ---
    const formNuevo = document.getElementById('formNuevoUsuario');
    if (formNuevo) {
        formNuevo.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('vistas/nuevo_usuario.php', { 
                method: 'POST', 
                body: formData 
            })
            .then(res => res.text())
            .then(res => {
                const r = res.trim();
                if (r === 'OK') {
                    cerrarModalUsuario();
                    mostrarModal("success", "¡Registrado!", "Usuario creado correctamente.", () => {
                        window.location.reload();
                    });
                } else if (r.includes("|")) {
                    // Manejo de errores de validación (Password, Email duplicado)
                    const msg = r.split("|")[1];
                    mostrarModal("error", "Validación", msg);
                } else {
                    mostrarModal("error", "Error", "Ocurrió un problema: " + r);
                }
            })
            .catch(err => {
                mostrarModal("error", "Error", "No se pudo procesar el registro.");
            });
        });
    }

    // --- ENVÍO DE FORMULARIO: EDITAR USUARIO ---
    const formEditar = document.getElementById('formEditarUsuario');
    if (formEditar) {
        formEditar.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);

            fetch('vistas/editar_usuario.php', { 
                method: 'POST', 
                body: formData 
            })
            .then(res => res.text())
            .then(res => {
                const r = res.trim();
                if (r === 'OK') {
                    cerrarModalEditar();
                    mostrarModal("success", "¡Actualizado!", "Los cambios han sido guardados.", () => {
                        window.location.reload();
                    });
                } else {
                    mostrarModal("error", "Error", "No se pudieron guardar los cambios en la base de datos.");
                }
            })
            .catch(err => {
                mostrarModal("error", "Error", "Error de comunicación con el servidor.");
            });
        });
    }

    // --- BUSCADOR EN TIEMPO REAL ---
    const inputBuscador = document.getElementById("buscadorUsuarios");
    if (inputBuscador) {
        inputBuscador.addEventListener("input", function(e) {
            const termino = e.target.value.toLowerCase().trim();
            const filas = document.querySelectorAll("#tablaUsuariosBody tr");

            filas.forEach(fila => {
                // Saltar la fila si es la de "No hay resultados"
                if (fila.querySelector('.empty')) return;
                
                const textoFila = fila.innerText.toLowerCase();
                if (textoFila.includes(termino)) {
                    fila.style.display = "";
                } else {
                    fila.style.display = "none";
                }
            });
        });
    }
});