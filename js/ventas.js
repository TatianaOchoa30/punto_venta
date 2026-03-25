// ==================================================
// VARIABLES GLOBALES 
// ==================================================
let carrito = [];
let productoSeleccionadoTemp = null;
let stockDisponible = 0; 
let html5QrCode = null; 

$(document).ready(function () {

    const modalProducto = $("#modalProducto");
    const modalMensaje = $("#modalMensaje");
    const modalPago = $("#modalPago");

    // ==================================================
    // FUNCIONES DE MODAL Y MENSAJES
    // ==================================================
    function mostrarModalMensaje(titulo, mensaje, tipo = "info") {
        $("#mensajeTitulo").text(titulo);
        $("#mensajeTexto").text(mensaje);
        modalMensaje.removeClass("success error info").addClass("activo " + tipo);
    }

    $("#cerrarModalMensaje").click(function () {
        modalMensaje.removeClass("activo");
    });

    $(".close").click(function () {
        const modalPadre = $(this).closest('.modal');
        if (modalPadre.attr('id') === 'modalProducto') {
            detenerCamara();
        }
        modalPadre.hide();
    });

    // ==================================================
    // MANEJO DE CÁMARA (HTML5-QRCODE)
    // ==================================================
    $("#btn-scan").click(function(e) {
        e.preventDefault();
        $("#camera-container").slideDown();

        html5QrCode = new Html5Qrcode("reader");
        html5QrCode.start(
            { facingMode: "environment" }, 
            {
                fps: 10, 
                qrbox: { width: 250, height: 150 } 
            },
            (decodedText) => {
                detenerCamara(); 
                $("#busqueda").val(decodedText); 
                realizarBusqueda_venta(); 
            },
            (errorMessage) => { /* Ignorar errores de escaneo continuo */ }
        ).catch((err) => {
            mostrarModalMensaje("Error de Cámara", "No se pudo encender la cámara. Verifique permisos.", "error");
            $("#camera-container").hide();
        });
    });

    $("#btn-cerrar-camara").click(function(e) {
        e.preventDefault();
        detenerCamara();
    });

    function detenerCamara() {
        try {
            if (html5QrCode) {
                html5QrCode.stop().then(() => {
                    html5QrCode.clear();
                    html5QrCode = null;
                    $("#camera-container").slideUp();
                }).catch(err => {
                    console.warn("Error al detener cámara:", err);
                    $("#camera-container").slideUp();
                });
            } else {
                $("#camera-container").slideUp();
            }
        } catch (error) {
            $("#camera-container").slideUp();
        }
    }

    // ==================================================
    // BÚSQUEDA DE PRODUCTOS
    // ==================================================
    $("#btn-abrir-modal").click(function () {
        $("#busqueda").val("");
        $("#resultados_busqueda").empty();
        $("#area-cantidad").hide();
        productoSeleccionadoTemp = null;
        stockDisponible = 0; 
        modalProducto.show();
        $("#busqueda").focus();
    });

    $("#busqueda").on("keypress", function(e) {
        if (e.which === 13) { 
            e.preventDefault();
            realizarBusqueda_venta();
        }
    });

    let timerBusquedaVenta;
    $("#busqueda").on("input", function () {
        clearTimeout(timerBusquedaVenta);
        const termino = $(this).val().trim();
        timerBusquedaVenta = setTimeout(() => {
            if (termino.length >= 1) {
                realizarBusqueda_venta(); 
            } else {
                $("#resultados_busqueda").empty();
            }
        }, 250);
    });

    // ==================================================
    // SELECCIÓN Y CONFIGURACIÓN DE CANTIDAD
    // ==================================================
    $(document).on("click", ".item-busqueda", async function () {
        const id = $(this).data("id");
        const nombre = $(this).data("nombre");
        const precio = parseFloat($(this).data("precio"));
        const unidad = $(this).data("unidad") || 'PZ';

        productoSeleccionadoTemp = { id, nombre, precio, unidad };

        // Consultar stock real antes de permitir agregar
        try {
            const response = await fetch("../include/stock.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ id })
            });
            const data = await response.json();

            if (data.exito) {
                stockDisponible = data.stock;
                if (stockDisponible <= 0) {
                    mostrarModalMensaje("Sin stock", "Este producto no tiene existencias disponibles.", "error");
                    return;
                }
            }
        } catch (error) { console.error("Error al obtener stock"); }

        $(".item-busqueda").removeClass("seleccionado");
        $(this).addClass("seleccionado");
        $("#resultados_busqueda").empty();
        
        $("#prod-nombre-sel").text(nombre);
        $("#prod-precio-sel").text(precio.toFixed(2));
        
        // Ajustar UI según unidad de medida
        if (unidad === 'KG') {
            $("#label-cantidad-modal").text("Ingrese Gramos (Ej: 500 para medio kilo)");
            $("#prod-cantidad").val(1000).attr("step", "50");
        } else {
            $("#label-cantidad-modal").text("Cantidad (Piezas)");
            $("#prod-cantidad").val(1).attr("step", "1");
        }

        actualizarFeedbackMonto();
        $("#area-cantidad").slideDown();
        $("#prod-cantidad").focus().select();
    });

    $("#prod-cantidad").on("input change", actualizarFeedbackMonto);

    // ==================================================
    // AGREGAR AL CARRITO
    // ==================================================
    $("#btn-confirmar-agregar").click(function () {
        if (!productoSeleccionadoTemp) return;

        let cantidadInput = parseFloat($("#prod-cantidad").val()) || 0;

        if (cantidadInput <= 0) {
            mostrarModalMensaje("Dato Inválido", "La cantidad debe ser mayor a cero.", "error");
            return;
        }

        // Validación de enteros para productos por pieza
        if (productoSeleccionadoTemp.unidad === 'PZ' && cantidadInput % 1 !== 0) {
            mostrarModalMensaje("Error", "Los productos por pieza no aceptan decimales.", "error");
            return;
        }

        // Conversión lógica: Si es KG, los gramos se dividen entre 1000
        let cantidadFinal = productoSeleccionadoTemp.unidad === 'KG' ? (cantidadInput / 1000) : cantidadInput;

        if (cantidadFinal > stockDisponible) {
            mostrarModalMensaje("Stock insuficiente", `Solo hay ${stockDisponible} disponible.`, "error");
            return;
        }

        const subtotal = productoSeleccionadoTemp.precio * cantidadFinal;
        const existe = carrito.find(p => p.id === productoSeleccionadoTemp.id);

        if (existe) {
            if ((existe.cantidad + cantidadFinal) > stockDisponible) {
                mostrarModalMensaje("Error", "La suma excede el stock disponible.", "error");
                return;
            }
            existe.cantidad += cantidadFinal;
            existe.subtotal = existe.precio * existe.cantidad;
        } else {
            carrito.push({
                id: productoSeleccionadoTemp.id,
                nombre: productoSeleccionadoTemp.nombre,
                precio: productoSeleccionadoTemp.precio,
                unidad: productoSeleccionadoTemp.unidad,
                cantidad: cantidadFinal,
                subtotal: subtotal
            });
        }

        renderizarCarrito();
        modalProducto.hide();
    });

    // ==================================================
    // FINALIZAR VENTA Y PROCESAR PAGO
    // ==================================================
    $("#btn-finalizar").click(function () {
        if (carrito.length === 0) {
            mostrarModalMensaje("Carrito vacío", "Por favor agregue productos antes de cobrar.", "info");
            return;
        }
        const totalVenta = carrito.reduce((sum, item) => sum + item.subtotal, 0);
        $("#total-pagar-modal").text(totalVenta.toFixed(2));
        $("#monto-recibido").val("");
        modalPago.fadeIn();
        setTimeout(() => $("#monto-recibido").focus(), 200);
    });

    $("#btn-confirmar-pago").click(function () {
        const btnPago = $(this);
        const totalVenta = carrito.reduce((sum, item) => sum + item.subtotal, 0);
        const montoRecibido = parseFloat($("#monto-recibido").val());

        if (isNaN(montoRecibido) || montoRecibido < totalVenta) {
            mostrarModalMensaje("Pago insuficiente", "El monto recibido es menor al total.", "error");
            return;
        }

        // Bloquear botón para evitar doble clic
        btnPago.prop("disabled", true).html('<i class="ri-time-line"></i> Procesando...');

        const datosVenta = {
            tipo: "guardar_venta",
            cliente: $("#nombre_cliente").val(),
            total: totalVenta,
            pago: montoRecibido,
            productos: carrito
        };

        $.ajax({
            url: "../include/venta.php",
            method: "POST",
            contentType: "application/json",
            data: JSON.stringify(datosVenta),
            success: function (response) {
                if (response.exito) {
                    modalPago.fadeOut();
                    mostrarModalMensaje(
                        "Cambio",
                        `$${response.cambio.toFixed(2)}`,
                        "success"
                    );
                    carrito = [];
                    renderizarCarrito();
                    $("#nombre_cliente").val("Cliente General");
                } else {
                    mostrarModalMensaje("Error", response.mensaje, "error");
                }
            },
            error: function () {
                mostrarModalMensaje("Error Crítico", "No se pudo conectar con el servidor.", "error");
            },
            complete: function () {
                // Restaurar botón
                btnPago.prop("disabled", false).html('<i class="ri-check-double-line"></i> Aceptar Pago y Finalizar');
            }
        });
    });

});

// ==================================================
// FUNCIONES AUXILIARES DE RENDERIZADO
// ==================================================
function actualizarFeedbackMonto() {
    if (productoSeleccionadoTemp) {
        let cantInput = parseFloat($("#prod-cantidad").val()) || 0;
        let cantCalculada = productoSeleccionadoTemp.unidad === 'KG' ? (cantInput / 1000) : cantInput;
        const total = productoSeleccionadoTemp.precio * cantCalculada;
        $("#prod-subtotal-feedback").text(total.toFixed(2));
    }
}

function renderizarCarrito() {
    const tbody = $("#tabla-carrito tbody").empty();
    let totalGlobal = 0;

    carrito.forEach((prod, index) => {
        prod.subtotal = prod.precio * prod.cantidad;
        totalGlobal += prod.subtotal;
        
        let cantVisual = prod.unidad === 'KG' ? `${(prod.cantidad * 1000).toFixed(0)} g` : `${prod.cantidad} pz`;

        tbody.append(`
            <tr>
                <td>${prod.nombre}</td>
                <td>$${prod.precio.toFixed(2)}</td>
                <td>
                    <div class="cantidad-control">
                        <button class="btn-cantidad disminuir" data-index="${index}">-</button>
                        <input type="text" class="input-cantidad" value="${cantVisual}" readonly>
                        <button class="btn-cantidad aumentar" data-index="${index}">+</button>
                    </div>
                </td>
                <td>$${prod.subtotal.toFixed(2)}</td>
                <td>
                    <button class="btn-eliminar" onclick="eliminarFila(${index})"><i class="ri-delete-bin-6-line"></i></button>
                </td>
            </tr>
        `);
    });
    $("#total-venta").text(totalGlobal.toFixed(2));
}

$(document).on("click", ".aumentar", async function () {
    const idx = $(this).data("index");
    const p = carrito[idx];
    const step = p.unidad === 'KG' ? 0.1 : 1; 

    try {
        const res = await fetch("../include/stock.php", {
            method: "POST",
            body: JSON.stringify({ id: p.id })
        });
        const data = await res.json();
        if (data.exito) {
            let nueva = parseFloat((p.cantidad + step).toFixed(3));
            if (nueva > data.stock) {
                return; // No aumenta si excede stock
            }
            p.cantidad = nueva;
            renderizarCarrito();
        }
    } catch (e) { }
});

$(document).on("click", ".disminuir", function () {
    const idx = $(this).data("index");
    const p = carrito[idx];
    const step = p.unidad === 'KG' ? 0.1 : 1;
    if (p.cantidad > step) {
        p.cantidad = parseFloat((p.cantidad - step).toFixed(3));
        renderizarCarrito();
    }
});

function eliminarFila(index) {
    carrito.splice(index, 1);
    renderizarCarrito();
}

async function realizarBusqueda_venta() {
    const termino = $("#busqueda").val().trim();
    if(!termino) return;

    const response = await fetch("../include/data.php", {
        method: "POST",
        body: JSON.stringify({modulo: "productos", accion: "buscar", termino: termino}),
        headers: { "Content-Type": "application/json" }
    });

    const parsed = await response.json();
    if (parsed.exito) {
        const lista = $("#resultados_busqueda").empty();
        parsed.datos_recibidos.forEach(prod => {
            lista.append(`
                <li class="item-busqueda" data-id="${prod.id_Producto}" data-nombre="${prod.nombre}" data-precio="${prod.Precio}" data-unidad="${prod.unidad_medida}">
                    <strong>${prod.nombre}</strong> - $${prod.Precio}
                </li>`);
        });
        // Auto-selección si hay un solo resultado exacto (para escáner)
        if (parsed.datos_recibidos.length === 1 && termino.length >= 6) {
            $(".item-busqueda").first().click();
        }
    }
}