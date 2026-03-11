<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
<link rel="stylesheet" href="ventas.css">

<div class="header-glass">
    <h1><i class="ri-store-2-line"></i> Terminal de Ventas</h1>
</div>

<div class="grid">
    <div class="card">
        <h2><i class="ri-user-received-2-line"></i> Datos del Cliente</h2>
        <div class="input-group">
            <input type="text" id="nombre_cliente" value="Cliente General" placeholder="Nombre del cliente">
            <button id="btn-abrir-modal" class="btn">
                <i class="ri-search-line"></i> Buscar Producto
            </button>
        </div>

        <h2 style="margin-top:35px; margin-bottom: 15px;"><i class="ri-shopping-basket-line"></i> Carrito de Compras</h2>
        <div class="table-container">
            <table id="tabla-carrito">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Precio</th>
                        <th>Cant / Peso</th>
                        <th>Subtotal</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    </tbody>
            </table>
        </div>
    </div>

    <div class="card resumen-panel">
        <h2>Resumen de Orden</h2>
        <div style="margin-top: 30px;">
            <div class="total-label">Total a Cobrar</div>
            <div class="total">$<span id="total-venta">0.00</span></div>
        </div>
        <button id="btn-finalizar" class="btn-success">
            <i class="ri-bank-card-line"></i> Procesar Pago
        </button>
    </div>
</div>

<div id="modalProducto" class="modal">
    <div class="modal-content glass-modal">
        <span class="close">&times;</span>
        <h3><i class="ri-focus-3-line"></i> Buscar Producto</h3>

        <div class="search-container">
            <input type="text" id="busqueda" placeholder="Nombre o código de barras...">
            <button id="btn-scan" class="btn-scan" title="Escanear con Cámara">
                <i class="ri-qr-scan-2-line"></i>
            </button>
        </div>

        <div id="camera-container" style="display: none; margin-top: 15px;">
            <div id="reader" style="border-radius: 15px; overflow: hidden; border: 2px solid #3381DF;"></div>
            <button id="btn-cerrar-camara" class="btn-danger-full" style="margin-top: 10px;">
                <i class="ri-camera-off-line"></i> Detener Cámara
            </button>
        </div>

        <ul id="resultados_busqueda"></ul>

        <div id="area-cantidad" style="display:none;">
            <hr style="margin: 20px 0; border: 0; border-top: 1px solid rgba(255,255,255,0.2);">
            <h4>Producto: <span id="prod-nombre-sel"></span></h4>
            <p style="color: #3381DF; font-weight: bold; font-size: 1.2rem;">Precio Unitario: $<span id="prod-precio-sel"></span></p>

            <label id="label-cantidad-modal" style="margin-top:15px; display:block; font-weight:600;">Cantidad / Peso</label>
            <input type="number" id="prod-cantidad" value="1" min="1" step="any" inputmode="decimal">

            <p class="subtotal-feedback">
                Monto parcial: <strong>$<span id="prod-subtotal-feedback">0.00</span></strong>
            </p>

            <button id="btn-confirmar-agregar" class="btn-success-modal">
                <i class="ri-add-circle-line"></i> Agregar al carrito
            </button>
        </div>
    </div>
</div>

<div id="modalPago" class="modal">
    <div class="modal-content glass-modal" style="text-align: center;">
        <span class="close">&times;</span>
        <h3><i class="ri-money-dollar-circle-line"></i> Pago del Cliente</h3>
        <p class="total-label" style="margin-top:20px;">Total a pagar</p>
        <div class="total" style="font-size: 36px; margin-bottom: 20px;">$<span id="total-pagar-modal">0.00</span></div>
        
        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 10px; font-weight: 600;">Monto Recibido:</label>
            <input type="number" id="monto-recibido" placeholder="0.00" style="text-align: center; font-size: 1.5rem; width: 80%;">
        </div>
        
        <button id="btn-confirmar-pago" class="btn-success-modal" style="margin-top: 20px;">
            <i class="ri-check-double-line"></i> Aceptar Pago y Finalizar
        </button>
    </div>
</div>

<div id="modalMensaje" class="modal-mensaje info">
    <div class="modal-mensaje-content glass-modal">
        <h3 id="mensajeTitulo"></h3>
        <p id="mensajeTexto"></p>
        <button id="cerrarModalMensaje" class="btn" style="width: 100%; margin-top: 15px;">
            Aceptar
        </button>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode"></script>
<script src="js/ventas.js"></script>