/* ================= VARIABLES GLOBALES ================= */
let listaProductos = [];
let paginaActualProducto = 1;
const filasPorPaginaProducto = 5;

let scannerHtml5 = null;
let inputTargetId = "";

/* ================= CONTROL DE SCROLL Y MODALES ================= */
function bloquearScroll() {
    document.body.classList.add('modal-open');
}

function verificarModalesAbiertos() {
    if (document.querySelectorAll('.modal.activo').length === 0) {
        document.body.classList.remove('modal-open');
    }
}

function abrirModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.add('activo');
        bloquearScroll();
    }
}

function cerrarModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.remove('activo');
        verificarModalesAbiertos();
    }
}

/* ================= INICIO ================= */


// --- CONTROL DINÁMICO DE DECIMALES ---
    const cambiarPasoStock = (idSelect, idInput, isForm = false) => {
        const selectUnidad = document.getElementById(idSelect);
        // Si es formulario busca por name="stock", si no, usa el ID directo
        const inputStock = isForm ? document.querySelector(`#${idInput} input[name="stock"]`) : document.getElementById(idInput);
        
        if (selectUnidad && inputStock) {
            selectUnidad.addEventListener('change', function() {
                if (this.value === 'PZ') {
                    inputStock.step = '1';
                    inputStock.placeholder = '0';
                    // Si ya había escrito un decimal y cambia a PZ, lo redondeamos hacia abajo
                    if (inputStock.value) inputStock.value = Math.floor(inputStock.value); 
                } else {
                    inputStock.step = '0.001';
                    inputStock.placeholder = '0.000';
                }
            });
        }
    };
    
    cambiarPasoStock('modal-unidad-producto-add', 'formNuevoProducto', true);
    cambiarPasoStock('modal-unidad-producto-edit', 'modal-stock-producto', false);
    // --------------------------------------



document.addEventListener("DOMContentLoaded", () => {
    // Carga inicial
    enviarDatosProductos();

    // Buscador
    const inputBusqueda = document.getElementById("busquedaProducto");
    if (inputBusqueda) {
        let timerBusquedaProducto;
        inputBusqueda.addEventListener("input", function () {
            clearTimeout(timerBusquedaProducto);
            timerBusquedaProducto = setTimeout(() => {
                const termino = this.value.trim();
                if (termino.length === 0) {
                    enviarDatosProductos();
                } else {
                    realizarBusquedaProducto();
                }
            }, 300);
        });

        inputBusqueda.addEventListener("keypress", function (e) {
            if (e.key === "Enter") {
                e.preventDefault();
                realizarBusquedaProducto();
            }
        });
    }

    // Botón abrir modal nuevo
    const btnAdd = document.getElementById('btn-abrir-add');
    if (btnAdd) {
        btnAdd.addEventListener('click', () => abrirModal('addProducto'));
    }

    // Cerrar modales con botones X o Cancelar
    document.querySelectorAll('.btn-cerrar-modal').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const modal = e.target.closest('.modal');
            if (modal) cerrarModal(modal.id);
        });
    });
});

/* ================= CERRAR AL HACER CLIC AFUERA ================= */
window.addEventListener("click", function(e) {
    if (e.target.classList.contains('modal')) {
        cerrarModal(e.target.id);
    }
});

/* ================= LÓGICA DE LA CÁMARA (Html5Qrcode) ================= */
$(document).ready(function() {
    $(document).on('click', '.scanner-trigger', function(e) {
        e.preventDefault();
        inputTargetId = $(this).data('target'); 
        
        const overlay = document.getElementById('camera-overlay');
        overlay.classList.add('activo'); 
        bloquearScroll();

        setTimeout(() => {
            try {
                scannerHtml5 = new Html5Qrcode("reader");
                scannerHtml5.start(
                    { facingMode: "environment" },
                    { fps: 15, qrbox: { width: 250, height: 150 } },
                    (decodedText) => {
                        detenerCamaraUniversal();
                        const inputElement = document.getElementById(inputTargetId);
                        if(inputElement) {
                            inputElement.value = decodedText;
                            if(inputTargetId === 'busquedaProducto') {
                                realizarBusquedaProducto();
                            }
                        }
                    },
                    (errorMessage) => { /* Ignorar errores de escaneo silenciosos */ }
                ).catch((err) => {
                    detenerCamaraUniversal();
                    mostrarAlertaSimple("error", "Error de Cámara", "No se pudo encender la cámara.");
                });
            } catch (err) {
                detenerCamaraUniversal();
            }
        }, 300); 
    });

    $('#btn-cerrar-camara').click(function(e) {
        e.preventDefault();
        detenerCamaraUniversal();
    });
});

function detenerCamaraUniversal() {
    if (scannerHtml5) {
        scannerHtml5.stop().then(() => {
            scannerHtml5.clear(); 
            scannerHtml5 = null;
            document.getElementById('camera-overlay').classList.remove('activo'); 
            verificarModalesAbiertos();
        }).catch(err => {
            scannerHtml5.clear(); 
            scannerHtml5 = null;
            document.getElementById('camera-overlay').classList.remove('activo'); 
            verificarModalesAbiertos();
        });
    } else {
        document.getElementById('camera-overlay').classList.remove('activo'); 
        verificarModalesAbiertos();
    }
}

/* ================= LISTAR PRODUCTOS ================= */
async function enviarDatosProductos() {
    const url = '../include/data.php';
    const data = { modulo: "productos", accion: "listar" };

    try {
        const response = await fetch(url, {
            method: "POST",
            body: JSON.stringify(data),
            headers: { "Content-Type": "application/json" },
        });
        const parsed = await response.json();
        if (parsed.exito) {
            listaProductos = parsed.datos_recibidos;
            paginaActualProducto = 1;
            renderizarTablaProductos();
        }
    } catch (error) { console.error("Error al listar productos:", error); }
}

/* ================= RENDERIZADO DE TABLA ================= */
function renderizarTablaProductos() {
    const tbody = document.getElementById('tabla-body-productos');
    if (!tbody) return;

    tbody.innerHTML = '';
    const inicio = (paginaActualProducto - 1) * filasPorPaginaProducto;
    const fin = inicio + filasPorPaginaProducto;
    const productosPagina = listaProductos.slice(inicio, fin);

    if (productosPagina.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="empty" style="text-align: center; padding: 20px;">No hay productos registrados</td></tr>';
    } else {
        productosPagina.forEach(prod => {
            const fila = document.createElement('tr');
            
            // Metadatos para el modal de edición
            fila.dataset.idcat = prod.id_Categoria;
            fila.dataset.idprov = prod.id_Proveedor;
            fila.dataset.unidad = prod.unidad_medida; 
            fila.dataset.compra = prod.precio_proveedor;
            fila.dataset.nombre = prod.nombre;
            fila.dataset.precio = prod.Precio;
            fila.dataset.stock = prod.stock;
            fila.dataset.codigo = prod.Codigo_de_barras;

            fila.innerHTML = `
                <td>${prod.folio_producto || '---'}</td>
                <td class="prod-nombre"><strong>${prod.nombre}</strong></td>
                <td class="prod-precio">$${parseFloat(prod.Precio || 0).toFixed(2)}</td>
                <td class="prod-stock">${parseFloat(prod.stock)} <small class="text-muted">${prod.unidad_medida}</small></td>
                <td class="prod-codigo"><code>${prod.Codigo_de_barras}</code></td>
                <td class="prod-categoria"><span class="badge-cat">${prod.nombre_categorio}</span></td>
                <td class="prod-proveedor">${prod.Nombre_proveedor}</td>
                <td class="acciones">
                    <button class="btn-icon btn-edit" title="Editar" onclick="editarProducto(${prod.id_Producto}, event)">
                        <i class="ri-edit-2-line"></i>
                    </button>
                    <button class="btn-icon btn-delete" title="Eliminar" onclick="eliminarProducto(${prod.id_Producto})">
                        <i class="ri-delete-bin-line"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(fila);
        });
    }
    actualizarPaginacionProducto(); 
}

/* ================= PAGINACIÓN ================= */
function actualizarPaginacionProducto() {
    const pageIndicator = document.getElementById('pageIndicatorProducto');
    const btnPrev = document.getElementById('btnPrev');
    const btnNext = document.getElementById('btnNext');
    
    if(!pageIndicator) return;

    const totalPaginas = Math.ceil(listaProductos.length / filasPorPaginaProducto);
    const totalMostrar = totalPaginas === 0 ? 1 : totalPaginas;

    pageIndicator.innerHTML = `Página ${paginaActualProducto} de ${totalMostrar}`;
    
    if (btnPrev) btnPrev.disabled = (paginaActualProducto === 1);
    if (btnNext) btnNext.disabled = (paginaActualProducto >= totalPaginas || totalPaginas === 0);
}

window.cambiarPaginaProducto = function(direccion) {
    const totalPaginas = Math.ceil(listaProductos.length / filasPorPaginaProducto);
    const nuevaPagina = paginaActualProducto + direccion;

    if (nuevaPagina >= 1 && nuevaPagina <= totalPaginas) {
        paginaActualProducto = nuevaPagina;
        renderizarTablaProductos();
    }
};

/* ================= BUSQUEDA ================= */
async function realizarBusquedaProducto() {
    const termino = document.getElementById('busquedaProducto').value.trim();
    if (termino === "") { enviarDatosProductos(); return; }

    try {
        const response = await fetch('../include/data.php',{ 
            method:"POST", 
            body:JSON.stringify({modulo: "productos", accion: "buscar", termino: termino}), 
            headers:{ "Content-Type":"application/json" }
        });
        const parsed = await response.json();
        listaProductos = parsed.exito ? parsed.datos_recibidos : [];
        paginaActualProducto = 1;
        renderizarTablaProductos();
    } catch (e) { console.error("Error búsqueda:", e); }
}

/* ================= FUNCIONES DE ACCIÓN ================= */

// EDITAR (Carga datos al modal)
window.editarProducto = function(id, event) {
    const fila = event.target.closest('tr');
    
    document.getElementById('modal-id-producto').value = id;
    document.getElementById('modal-nombre-producto').value = fila.dataset.nombre;
    document.getElementById('modal-precio-producto').value = parseFloat(fila.dataset.precio || 0);
    
    const precioCompra = fila.dataset.compra;
    document.getElementById('modal-precio-proveedor').value = (precioCompra && precioCompra !== "null") ? parseFloat(precioCompra) : "0.00";
    
    // IMPORTANTE: Respetamos los decimales cargados desde el dataset
    document.getElementById('modal-stock-producto').value = parseFloat(fila.dataset.stock || 0);
    
    document.getElementById('modal-codigo-producto').value = fila.dataset.codigo;
    document.getElementById('modal-categoria-producto').value = fila.dataset.idcat;
    document.getElementById('modal-proveedor-producto').value = fila.dataset.idprov;
    
    // Sincronizar unidad en el modal de edición
    const unidad = fila.dataset.unidad; 
    document.getElementById('modal-unidad-producto-edit').value = unidad; 
    // Forzamos a que reaccione y cambie los decimales según lo que traiga la base de datos
    document.getElementById('modal-unidad-producto-edit').dispatchEvent(new Event('change'));
    abrirModal('modProducto');
};

// ALERTA PERSONALIZADA
function mostrarAlertaSimple(tipo, titulo, texto, recargar = false) {
    const modal = document.getElementById("modalAlertas");
    const h3 = document.getElementById("tituloAlerta");
    const p = document.getElementById("textoAlerta");
    const btnOk = document.getElementById("btnAceptarAlerta");
    const btnCancel = document.getElementById("btnCancelarAlerta");
    const glass = modal.querySelector('.glass-modal');

    h3.innerText = titulo;
    p.innerText = texto;
    btnCancel.style.display = "none";
    
    modal.className = "modal activo";
    glass.className = "glass-modal text-center " + tipo;
    
    bloquearScroll();

    let newBtnOk = btnOk.cloneNode(true);
    btnOk.parentNode.replaceChild(newBtnOk, btnOk);

    newBtnOk.onclick = function() {
        modal.classList.remove("activo");
        verificarModalesAbiertos();
        if(recargar) enviarDatosProductos();
    };
}

// ELIMINAR
window.eliminarProducto = function(id) {
    const modal = document.getElementById("modalAlertas");
    const btnOk = document.getElementById("btnAceptarAlerta");
    const btnCancel = document.getElementById("btnCancelarAlerta");

    document.getElementById("tituloAlerta").innerText = "¿Eliminar Producto?";
    document.getElementById("textoAlerta").innerText = "Esta acción es irreversible y afectará el inventario.";
    
    modal.className = "modal activo"; 
    const glass = modal.querySelector('.glass-modal');
    glass.className = "glass-modal text-center error";
    
    btnCancel.style.display = "inline-block";
    bloquearScroll();

    let newBtnCancel = btnCancel.cloneNode(true);
    btnCancel.parentNode.replaceChild(newBtnCancel, btnCancel);
    newBtnCancel.onclick = () => {
        modal.classList.remove("activo");
        verificarModalesAbiertos();
    };

    let newBtnOk = btnOk.cloneNode(true);
    btnOk.parentNode.replaceChild(newBtnOk, btnOk);
    newBtnOk.onclick = function() {
        modal.classList.remove("activo");
        verificarModalesAbiertos();
        
        fetch('../include/deleteProduct.php?id=' + id)
        .then(res => res.json())
        .then(data => {
            if (data.status === 'exito') {
                mostrarAlertaSimple("success", "¡Eliminado!", data.mensaje, true);
            } else {
                mostrarAlertaSimple("error", "Error", data.mensaje);
            }
        });
    };
};

/* ================= ENVÍO DE FORMULARIOS ================= */
document.getElementById('formNuevoProducto')?.addEventListener('submit', function(e) {
    e.preventDefault();
    // --- VALIDACIÓN ESTRICTA DE STOCK ---
        const stockFormateado = Number(this.querySelector('input[name="stock"]').value);
        const unidadSeleccionada = this.querySelector('select[name="unidad_medida"]').value;

        if (stockFormateado < 0) {
            mostrarAlertaSimple("error", "Stock Inválido", "El stock no puede ser un número negativo.");
            return; // Detiene el guardado
        }
        if (unidadSeleccionada === 'PZ' && !Number.isInteger(stockFormateado)) {
            mostrarAlertaSimple("error", "Decimales no permitidos", "Los productos por Pieza (PZ) deben ser números enteros.");
            return; // Detiene el guardado
        }
        // ------------------------------------
    fetch('../include/addProduct.php', { method: 'POST', body: new FormData(this) })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'exito') {
            cerrarModal('addProducto');
            this.reset(); 
            enviarDatosProductos(); 
            mostrarAlertaSimple("success", "¡Guardado!", data.mensaje);
        } else {
            mostrarAlertaSimple("error", "Error", data.mensaje);
        }
    });
});

document.getElementById('formEditarProducto')?.addEventListener('submit', function(e) {
    e.preventDefault();
    // --- VALIDACIÓN ESTRICTA DE STOCK ---
        const stockFormateado = Number(this.querySelector('input[name="stock"]').value);
        const unidadSeleccionada = this.querySelector('select[name="unidad_medida"]').value;

        if (stockFormateado < 0) {
            mostrarAlertaSimple("error", "Stock Inválido", "El stock no puede ser un número negativo.");
            return; // Detiene el guardado
        }
        if (unidadSeleccionada === 'PZ' && !Number.isInteger(stockFormateado)) {
            mostrarAlertaSimple("error", "Decimales no permitidos", "Los productos por Pieza (PZ) deben ser números enteros.");
            return; // Detiene el guardado
        }
        // ------------------------------------
    fetch('../include/modProduct.php', { method: 'POST', body: new FormData(this) })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'exito') {
            cerrarModal('modProducto');
            enviarDatosProductos();
            mostrarAlertaSimple("success", "¡Actualizado!", data.mensaje);
        } else {
            mostrarAlertaSimple("error", "Error", data.mensaje);
        }
    });
});