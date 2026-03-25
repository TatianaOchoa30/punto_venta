// 1. VARIABLES GLOBALES (Solo una vez)
var paginaActualCategoria = 1;
var listaCategorias = [];
const filasPorPaginaCategoria = 5;

document.addEventListener("DOMContentLoaded", () => {
    cargarCategorias(); 
    inicializarBuscador();
    inicializarEventosUI();
});

// 2. CARGA DE DATOS
async function cargarCategorias() {
    try {
        // Ruta corregida: de public/ a include/ es solo un ../
        const response = await fetch('../include/data.php', {
            method: "POST",
            body: JSON.stringify({ modulo: "categorias", accion: "listar" }),
            headers: {"Content-Type":"application/json"}
        });
        const data = await response.json();
        if(data.exito){
            listaCategorias = data.datos_recibidos;
            renderizarTablaCategorias();
        }
    } catch (e) { console.error("Error al cargar:", e); }
}

function renderizarTablaCategorias(){
    const tbody = document.getElementById('tabla-body-categorias');
    if (!tbody) return;

    tbody.innerHTML = "";
    if (listaCategorias.length === 0) {
    const fila = document.createElement('tr');
    fila.innerHTML = `
        <td colspan="${userRole === 'admin' ? 3 : 2}" 
            style="text-align: center; padding: 20px;">
            No hay categorías registradas
        </td>
    `;
    tbody.appendChild(fila);
    return;
}

    const inicio = (paginaActualCategoria-1) * filasPorPaginaCategoria;
    const fin = inicio + filasPorPaginaCategoria;
    const categoriasPagina = listaCategorias.slice(inicio, fin);

    categoriasPagina.forEach(cat => {
        const fila = document.createElement('tr');
        let accionesHTML = "";

        if (userRole === "admin") {
            accionesHTML = `
                <td class="acciones">
                    <button class="btn-icon btn-edit" onclick="editarCategoria(${cat.id_Categoria}, event)">
                        <i class="ri-edit-2-line"></i>
                    </button>
                    <button class="btn-icon btn-delete" onclick="eliminarCategoria(${cat.id_Categoria})">
                        <i class="ri-delete-bin-line"></i>
                    </button>
                </td>
            `;
        }
        
        fila.innerHTML = `
            <td><strong>#${cat.folio_categoria || cat.id_Categoria}</strong></td>
            <td class="cat-nombre"><span class="badge-cat">${cat.nombre_categorio}</span></td>
            ${accionesHTML}
        `;

        // 🔥 ESTA LÍNEA ES LA CLAVE
        tbody.appendChild(fila);
    });

    actualizarControlesPaginacion();
}

// 3. EVENTOS DE FORMULARIO (Agregar y Modificar)
function inicializarEventosUI() {
    // Formulario AGREGAR
    const formNuevo = document.getElementById('formNuevaCategoria');
    if (formNuevo) {
        formNuevo.onsubmit = async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            try {
                // Ruta corregida
                const response = await fetch('../include/addCategoria.php', { method: 'POST', body: formData });
                const data = await response.json();
                if (data.status === 'exito') {
                    cerrarModalPuro('addCategoria');
                    formNuevo.reset();
                    await cargarCategorias();
                    mostrarAlertaSimple("success", "¡Guardado!", data.mensaje);
                } else {
                    mostrarAlertaSimple("error", "Error", data.mensaje);
                }
            } catch (err) { console.error(err); }
        };
    }

    // Formulario MODIFICAR
    const formEditar = document.getElementById('formEditarCategoria');
    if (formEditar) {
        formEditar.onsubmit = async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            try {
                // Ruta corregida
                const response = await fetch('../include/modCategoria.php', { method: 'POST', body: formData });
                const texto = await response.text();
                const data = JSON.parse(texto);
                if (data.status === 'exito') {
                    cerrarModalPuro('modCategoria');
                    await cargarCategorias();
                    mostrarAlertaSimple("success", "¡Actualizado!", data.mensaje);
                } else {
                    mostrarAlertaSimple("error", "Error", data.mensaje);
                }
            } catch (err) { 
                console.error("Error:", err);
                mostrarAlertaSimple("error", "Error", "Problema en el servidor");
            }
        };
    }
}

// 4. FUNCIONES DE MODAL Y TABLA
window.editarCategoria = function(id, event) {
    const fila = event.target.closest('tr');
    const nombre = fila.querySelector('.badge-cat').innerText;
    document.getElementById('modal-id-categoria').value = id;
    document.getElementById('modal-nombre-categoria').value = nombre;
    abrirModalPuro('modCategoria');
};

window.eliminarCategoria = function(id) {
    const modal = document.getElementById("modalAlertas");
    const btnOk = document.getElementById("btnAceptarAlerta");
    const btnCancel = document.getElementById("btnCancelarAlerta");

    document.getElementById("tituloAlerta").innerText = "¿Eliminar?";
    document.getElementById("textoAlerta").innerText = "La categoría se borrará permanentemente.";
    modal.style.display = "flex";
    modal.classList.add('activo');
    btnCancel.style.display = "inline-block";

    let newBtnOk = btnOk.cloneNode(true);
    btnOk.parentNode.replaceChild(newBtnOk, btnOk);

    newBtnOk.onclick = async () => {
        cerrarModalPuro("modalAlertas");
        try {
            // Ruta corregida
            const res = await fetch('../include/deleteCategoria.php?id=' + id);
            const data = await res.json();
            if (data.status === 'exito') {
                await cargarCategorias();
                mostrarAlertaSimple("success", "Eliminado", data.mensaje);
            } else {
                mostrarAlertaSimple("error", "Error", data.mensaje);
            }
        } catch (err) { console.error(err); }
    };
    btnCancel.onclick = () => cerrarModalPuro("modalAlertas");
};

// 5. UTILIDADES
function abrirModalPuro(id) {
    const m = document.getElementById(id);
    if (m) { m.style.display = "flex"; m.classList.add('activo'); document.body.classList.add('modal-open'); }
}

function cerrarModalPuro(id) {
    const m = document.getElementById(id);
    if (m) { m.style.display = "none"; m.classList.remove('activo'); document.body.classList.remove('modal-open'); }
}

window.mostrarAlertaSimple = function(tipo, titulo, mensaje) {
    const modal = document.getElementById("modalAlertas");
    if(!modal) return;
    modal.style.display = "flex";
    modal.classList.add('activo');
    document.getElementById("tituloAlerta").innerText = titulo;
    document.getElementById("textoAlerta").innerText = mensaje;
    document.getElementById("btnCancelarAlerta").style.display = "none";
    const glass = modal.querySelector('.glass-modal');
    if(glass) glass.className = "glass-modal text-center " + tipo;
    let btn = document.getElementById("btnAceptarAlerta");
    let newBtn = btn.cloneNode(true);
    btn.parentNode.replaceChild(newBtn, btn);
    newBtn.onclick = () => cerrarModalPuro("modalAlertas");
};

function actualizarControlesPaginacion() {
    const total = Math.ceil(listaCategorias.length / filasPorPaginaCategoria) || 1;
    const indicator = document.getElementById('pageIndicatorCategoria');
    if (indicator) indicator.textContent = `Página ${paginaActualCategoria} de ${total}`;
    document.getElementById('btnPrev').disabled = paginaActualCategoria <= 1;
    document.getElementById('btnNext').disabled = paginaActualCategoria >= total;
}

window.cambiarPaginaCategoria = function(d){
    const total = Math.ceil(listaCategorias.length / filasPorPaginaCategoria);
    if (paginaActualCategoria + d > 0 && paginaActualCategoria + d <= total) {
        paginaActualCategoria += d;
        renderizarTablaCategorias();
    }
};

function inicializarBuscador() {
    let timer;
    const input = document.getElementById("busquedaCategoria");
    if (!input) return;
    input.addEventListener("input", function() {
        clearTimeout(timer);
        timer = setTimeout(async () => {
            const termino = this.value.trim();
            if (!termino) { cargarCategorias(); return; }
            // Ruta corregida
            const res = await fetch('../include/data.php', {
                method: "POST",
                body: JSON.stringify({ modulo: "categorias", accion: "buscar", termino }),
                headers: {"Content-Type":"application/json"}
            });
            const data = await res.json();
            listaCategorias = data.exito ? data.datos_recibidos : [];
            paginaActualCategoria = 1;
            renderizarTablaCategorias();
        }, 300);
    });
}