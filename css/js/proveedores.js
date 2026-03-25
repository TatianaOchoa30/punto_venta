/* ================= VARIABLES GLOBALES ================= */
let listaProveedores = [];
let paginaActualProveedor = 1;
const filasPorPaginaProveedor = 5;

// ESTA FORMA ES INFALIBLE: Si el botón existe en el HTML, es porque PHP lo dibujó para el admin
const esAdmin = document.getElementById('btn-abrir-add') !== null;

/* ================= CONTROL DE SCROLL ================= */
function bloquearScroll() {
    document.body.classList.add('modal-open');
}

function verificarModalesAbiertos() {
    if (document.querySelectorAll('.modal.activo').length === 0) {
        document.body.classList.remove('modal-open');
    }
}

/* ================= INICIO ================= */
document.addEventListener("DOMContentLoaded", () => {
    const inputBusqueda = document.getElementById("busquedaProveedor");
    if (inputBusqueda) {
        enviarDatosProveedores();

        let timerBusquedaProveedor;
        inputBusqueda.addEventListener("input", function () {
            clearTimeout(timerBusquedaProveedor);
            timerBusquedaProveedor = setTimeout(() => {
                const termino = this.value.trim();
                if (termino.length === 0) {
                    enviarDatosProveedores();
                } else {
                    realizarBusquedaProveedor();
                }
            }, 200);
        });

        inputBusqueda.addEventListener("keypress", function (e) {
            if (e.key === "Enter") {
                e.preventDefault();
                realizarBusquedaProveedor();
            }
        });
    }

    // Modal Agregar Proveedor
    const btnAdd = document.getElementById('btn-abrir-add');
    if (btnAdd) {
        btnAdd.addEventListener('click', () => {
            document.getElementById('addProveedor').classList.add('activo');
            bloquearScroll();
        });
    }

    // Cerrar cualquier Modal
    document.querySelectorAll('.btn-cerrar-modal').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const modal = e.target.closest('.modal');
            if (modal) {
                modal.classList.remove('activo');
                verificarModalesAbiertos();
            }
        });
    });
});

/* ================= CERRAR AL HACER CLIC AFUERA ================= */
window.addEventListener("click", function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('activo');
        verificarModalesAbiertos();
    }
});

/* ================= LISTAR ================= */
async function enviarDatosProveedores() {
    const url = '../include/data.php';
    var data = { modulo: "proveedores", accion: "listar" };

    try {
        const response = await fetch(url, {
            method: "POST",
            body: JSON.stringify(data),
            headers: { "Content-Type": "application/json" },
        });
        
        const parsed = await response.json();
        
        if (parsed.exito) {
            listaProveedores = parsed.datos_recibidos;
            paginaActualProveedor = 1;
            renderizarTablaProveedores();
        }
    } catch (error) { console.error("Error fetch:", error); }
}

/* ================= RENDER TABLA ================= */
function renderizarTablaProveedores() {
    const tbody = document.getElementById('tabla-body-proveedores');
    if (!tbody) return;

    tbody.innerHTML = '';
    const inicio = (paginaActualProveedor - 1) * filasPorPaginaProveedor;
    const fin = inicio + filasPorPaginaProveedor;
    const proveedoresPagina = listaProveedores.slice(inicio, fin);

    if (proveedoresPagina.length === 0) {
        const colspan = esAdmin ? 4 : 3;
        tbody.innerHTML = `<tr><td colspan="${colspan}" class="empty" style="text-align: center; padding: 20px;">No hay proveedores registrados</td></tr>`;
    } else {
        proveedoresPagina.forEach(prov => {
            const fila = document.createElement('tr');
            // Guardamos datos en la fila para el modal de edición
            fila.setAttribute('data-nombre', prov.Nombre_proveedor);
            fila.setAttribute('data-contacto', prov.contacto_proveedor || '');

            let html = `
                <td><strong>#${prov.folio_proveedor || prov.id_Proveedor}</strong></td>
                <td class="prov-nombre">${prov.Nombre_proveedor}</td>
                <td class="prov-contacto">${prov.contacto_proveedor || '<span style="opacity:.5;">Sin contacto</span>'}</td>
            `;

            if (esAdmin) {
                html += `
                <td class="acciones">
                    <button class="btn-icon btn-edit" title="Editar" onclick="editarProveedor(${prov.id_Proveedor}, event)"><i class="ri-edit-2-line"></i></button>
                    <button class="btn-icon btn-delete" title="Eliminar" onclick="eliminarProveedor(${prov.id_Proveedor})"><i class="ri-delete-bin-line"></i></button>
                </td>`;
            }

            fila.innerHTML = html;
            tbody.appendChild(fila);
        });
    }
    actualizarPaginacionProveedor();
}

/* ================= PAGINACIÓN ================= */
function actualizarPaginacionProveedor() {
    const pageIndicator = document.getElementById('pageIndicatorProveedor');
    const btnPrev = document.getElementById('btnPrev');
    const btnNext = document.getElementById('btnNext');
    
    if(!pageIndicator) return;

    const totalPaginas = Math.ceil(listaProveedores.length / filasPorPaginaProveedor);
    const totalMostrar = totalPaginas === 0 ? 1 : totalPaginas;

    pageIndicator.innerHTML = `P&aacute;gina ${paginaActualProveedor} de ${totalMostrar}`;
    
    if (btnPrev) {
        btnPrev.disabled = (paginaActualProveedor === 1);
    }
    if (btnNext) {
        btnNext.disabled = (paginaActualProveedor >= totalPaginas || totalPaginas === 0);
    }
}

window.cambiarPaginaProveedor = function(direccion) {
    const totalPaginas = Math.ceil(listaProveedores.length / filasPorPaginaProveedor);
    const nuevaPagina = paginaActualProveedor + direccion;
    
    if(nuevaPagina >= 1 && nuevaPagina <= totalPaginas){
        paginaActualProveedor = nuevaPagina;
        renderizarTablaProveedores();
    }
};

/* ================= BUSCAR ================= */
async function realizarBusquedaProveedor() {
    const input = document.getElementById('busquedaProveedor');
    const termino = input.value.trim();
    if (termino === "") { enviarDatosProveedores(); return; }

    const url = '../include/data.php';
    var data = {modulo: "proveedores", accion: "buscar", termino: termino};

    try {
        const response = await fetch(url,{ method:"POST", body:JSON.stringify(data), headers:{ "Content-Type":"application/json" }});
        const parsed = await response.json();
        if(parsed.exito){
            listaProveedores = parsed.datos_recibidos;
            paginaActualProveedor = 1;
            renderizarTablaProveedores();
        } else {
            listaProveedores = [];
            renderizarTablaProveedores();
        }
    } catch (e) { console.error("Error búsqueda:", e); }
}

/* ================= FUNCIONES DE MODALES ================= */
window.editarProveedor = function(id, event) {
    const fila = event.target.closest('tr');
    document.getElementById('modal-id-proveedor').value = id;
    document.getElementById('modal-nombre-proveedor').value = fila.getAttribute('data-nombre');
    document.getElementById('modal-contacto-proveedor').value = fila.getAttribute('data-contacto');

    document.getElementById('modProveedor').classList.add('activo');
    bloquearScroll();
};

function mostrarAlertaSimple(tipo, titulo, texto, recargar = false) {
    const modal = document.getElementById("modalAlertas");
    if (!modal) return;
    
    modal.className = "modal activo"; 
    
    const glass = modal.querySelector('.glass-modal');
    glass.classList.remove("success", "error", "info");
    glass.classList.add(tipo, "text-center");
    
    document.getElementById("tituloAlerta").innerText = titulo;
    document.getElementById("textoAlerta").innerText = texto;
    
    const btnCancel = document.getElementById("btnCancelarAlerta");
    if (btnCancel) btnCancel.style.display = "none";
    
    bloquearScroll();

    document.getElementById("btnAceptarAlerta").onclick = function() {
        modal.classList.remove("activo");
        verificarModalesAbiertos();
        if(recargar) location.reload();
    };
}

window.eliminarProveedor = function(id) {
    const modal = document.getElementById("modalAlertas");
    document.getElementById("tituloAlerta").innerText = "¿Eliminar Proveedor?";
    document.getElementById("textoAlerta").innerText = "Esta acción es irreversible.";
    
    modal.className = "modal activo"; 
    const glass = modal.querySelector('.glass-modal');
    glass.classList.remove("success", "info");
    glass.classList.add("error", "text-center");
    
    const btnCancel = document.getElementById("btnCancelarAlerta");
    if (btnCancel) btnCancel.style.display = "inline-block";
    
    bloquearScroll();

    btnCancel.onclick = () => {
        modal.classList.remove("activo");
        verificarModalesAbiertos();
    };

    document.getElementById("btnAceptarAlerta").onclick = function() {
        modal.classList.remove("activo");
        verificarModalesAbiertos();
        fetch('../include/deleteProveedor.php?id=' + id)
        .then(res => res.json())
        .then(data => {
            if (data.status === 'exito') {
                mostrarAlertaSimple("success", "¡Eliminado!", data.mensaje);
                enviarDatosProveedores();
            } else {
                mostrarAlertaSimple("error", "Error", data.mensaje);
            }
        });
    };
};

/* ================= ENVÍO DE FORMULARIOS ================= */
const formularioCrearProv = document.getElementById('formNuevoProveedor');
if (formularioCrearProv) {
    formularioCrearProv.addEventListener('submit', function(e) {
        e.preventDefault();
        // Corregido: La ruta debe ser ../include/ no ../../include/
        fetch('../include/addProveedor.php', { method: 'POST', body: new FormData(this) })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'exito') {
                document.getElementById('addProveedor').classList.remove('activo');
                formularioCrearProv.reset();
                mostrarAlertaSimple("success", "¡Éxito!", data.mensaje);
                enviarDatosProveedores();
            } else {
                mostrarAlertaSimple("error", "Error", data.mensaje);
            }
        })
        .catch(err => console.error("Error en registro:", err));
    });
}

const formularioEditarProv = document.getElementById('formEditarProveedor');
if (formularioEditarProv) {
    formularioEditarProv.addEventListener('submit', function(e) {
        e.preventDefault();
        // Corregido: La ruta debe ser ../include/ no ../../include/
        fetch('../include/modProveedor.php', { method: 'POST', body: new FormData(this) })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'exito') {
                document.getElementById('modProveedor').classList.remove('activo');
                enviarDatosProveedores();
                mostrarAlertaSimple("success", "¡Actualizado!", data.mensaje);
            } else {
                mostrarAlertaSimple("error", "Error", data.mensaje);
            }
        })
        .catch(err => console.error("Error en edición:", err));
    });
}