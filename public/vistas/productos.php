<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../include/config.php';

// Verificación de seguridad y empresa
$id_empresa = $_SESSION['id_empresa'] ?? null;
if (!$id_empresa) {
    die("Error: No se ha identificado la empresa. Por favor, inicie sesión de nuevo.");
}

// Consultas para llenar los select del modal
$categorias = $conn->query("SELECT id_Categoria, nombre_categorio FROM categoriaproducto WHERE id_empresa = $id_empresa ORDER BY nombre_categorio ASC");
$proveedores = $conn->query("SELECT id_Proveedor, Nombre_proveedor FROM proveedores WHERE id_empresa = $id_empresa ORDER BY Nombre_proveedor ASC");
?>

<div class="header-glass">
    <h1>Catálogo de Productos</h1>
</div>

<div class="card productos-container">
    <div class="top-controls">
        <div class="search-container">
            <input type="text" id="busquedaProducto" placeholder="Buscar producto o código...">
            <button type="button" class="btn-scan scanner-trigger" data-target="busquedaProducto" title="Escanear código">
                <i class="ri-qr-scan-2-line"></i>
            </button>
        </div>
        <button type="button" class="btn-primary-glass" id="btn-abrir-add">
            <i class="ri-add-line"></i> Nuevo Producto
        </button>
    </div>

    <div class="table-container">
        <table id="tablaProductos">
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Nombre</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Código</th>
                    <th>Categoría</th>
                    <th>Proveedor</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="tabla-body-productos">
                <tr><td colspan="8" style="text-align:center;">Cargando productos...</td></tr>
            </tbody>
        </table>
    </div>

<div class="pagination">
        <button type="button" id="btnPrev" class="btn-pag" onclick="cambiarPaginaProducto(-1)">Anterior</button>
        <span id="pageIndicatorProducto" class="page-indicator">Página 1</span>
        <button type="button" id="btnNext" class="btn-pag" onclick="cambiarPaginaProducto(1)">Siguiente</button>
    </div>
</div>

<div id="addProducto" class="modal">
    <div class="glass-modal">
        <span class="close btn-cerrar-modal">&times;</span>
        <h3 class="modal-title-custom">Agregar Producto</h3>
        <form id="formNuevoProducto">
            
            <div class="input-group-modal">
                <label class="form-label">Nombre del producto</label>
                <input name="nombre" placeholder="Ej. Coca Cola 600ml" required>
            </div>
            
            <div class="row-ajustada">
                <div class="col-item">
                    <label class="form-label">$ Compra</label>
                    <input name="precio_proveedor" type="number" step="0.01" placeholder="0.00" required>
                </div>
                <div class="col-item">
                    <label class="form-label">$ Venta</label>
                    <input name="precio" type="number" step="0.01" placeholder="0.00" required>
                </div>
            </div>
            
            <div class="row-ajustada">
                <div class="col-item">
                    <label class="form-label">Stock Inicial</label>
                    <input name="stock" type="number" step="0.001" placeholder="0" required>
                </div>
                <div class="col-item">
                    <label class="form-label">Medida</label>
                    <select name="unidad_medida" id="modal-unidad-producto-add" required>
                        <option value="PZ">Pieza (PZ)</option>
                        <option value="KG">Kilogramo (KG)</option>
                    </select>
                </div>
            </div>
            
            <div class="input-group-modal">
                <label class="form-label">Código de barras</label>
                <div class="search-container modal-search-compact">
                    <input name="Codigo_de_barras" id="modal-add-codigo" placeholder="Escanear o teclear" required>
                    <button type="button" class="btn-scan scanner-trigger" data-target="modal-add-codigo">
                        <i class="ri-qr-scan-2-line"></i>
                    </button>
                </div>
            </div>
            
            <div class="row-ajustada">
                <div class="col-item">
                    <label class="form-label">Categoría</label>
                    <select name="id_Categoria" required>
                        <option value="">Seleccionar...</option>
                        <?php $categorias->data_seek(0); while($c = $categorias->fetch_assoc()): ?>
                            <option value="<?= $c['id_Categoria'] ?>"><?= htmlspecialchars($c['nombre_categorio']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-item">
                    <label class="form-label">Proveedor</label>
                    <select name="id_Proveedor" required>
                        <option value="">Seleccionar...</option>
                        <?php $proveedores->data_seek(0); while($p = $proveedores->fetch_assoc()): ?>
                            <option value="<?= $p['id_Proveedor'] ?>"><?= htmlspecialchars($p['Nombre_proveedor']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            
            <div class="modal-footer-custom mt-3">
                <button type="button" class="btn-secondary-glass btn-cerrar-modal">Cancelar</button>
                <button class="btn-success-glass" type="submit">Guardar</button>
            </div>
        </form>
    </div>
</div>

<div id="modProducto" class="modal">
    <div class="glass-modal">
        <span class="close btn-cerrar-modal">&times;</span>
        <h3 class="modal-title-custom">Modificar Producto</h3>
        <form id="formEditarProducto">
            <input type="hidden" name="id_Producto" id="modal-id-producto">
            
            <div class="input-group-modal">
                <label class="form-label">Nombre del producto</label>
                <input name="nombre" id="modal-nombre-producto" placeholder="Nombre" required>
            </div>
            
            <div class="row-ajustada">
                <div class="col-item">
                    <label class="form-label">$ Compra</label>
                    <input name="precio_proveedor" id="modal-precio-proveedor" type="number" step="0.01" required>
                </div>
                <div class="col-item">
                    <label class="form-label">$ Venta</label>
                    <input name="precio" id="modal-precio-producto" type="number" step="0.01" required>
                </div>
            </div>
            
            <div class="row-ajustada">
                <div class="col-item">
                    <label class="form-label">Stock Actual</label>
                    <input name="stock" id="modal-stock-producto" type="number" step="0.001" required>
                </div>
                <div class="col-item">
                    <label class="form-label">Medida</label>
                    <select name="unidad_medida" id="modal-unidad-producto-edit" required>
                        <option value="PZ">Pieza (PZ)</option>
                        <option value="KG">Kilogramo (KG)</option>
                    </select>
                </div>
            </div>
            
            <div class="input-group-modal">
                <label class="form-label">Código de barras</label>
                <div class="search-container modal-search-compact">
                    <input name="Codigo_de_barras" id="modal-codigo-producto" placeholder="Código" required>
                    <button type="button" class="btn-scan scanner-trigger" data-target="modal-codigo-producto">
                        <i class="ri-qr-scan-2-line"></i>
                    </button>
                </div>
            </div>
            
            <div class="row-ajustada">
                <div class="col-item">
                    <label class="form-label">Categoría</label>
                    <select name="id_Categoria" id="modal-categoria-producto" required>
                        <?php $categorias->data_seek(0); while($c = $categorias->fetch_assoc()): ?>
                            <option value="<?= $c['id_Categoria'] ?>"><?= htmlspecialchars($c['nombre_categorio']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-item">
                    <label class="form-label">Proveedor</label>
                    <select name="id_Proveedor" id="modal-proveedor-producto" required>
                        <?php $proveedores->data_seek(0); while($p = $proveedores->fetch_assoc()): ?>
                            <option value="<?= $p['id_Proveedor'] ?>"><?= htmlspecialchars($p['Nombre_proveedor']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            
            <div class="modal-footer-custom mt-3">
                <button type="button" class="btn-secondary-glass btn-cerrar-modal">Cancelar</button>
                <button class="btn-success-glass" type="submit">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<div id="modalAlertas" class="modal">
    <div class="glass-modal text-center">
        <h3 id="tituloAlerta">Título</h3>
        <p id="textoAlerta">Mensaje de alerta...</p>
        <div class="modal-footer-custom mt-3">
            <button id="btnCancelarAlerta" class="btn-secondary-glass">Cancelar</button>
            <button id="btnAceptarAlerta" class="btn-primary-glass">Aceptar</button>
        </div>
    </div>
</div>

<div id="camera-overlay" class="modal">
    <div class="camera-container">
        <div id="reader"></div>
        <button id="btn-cerrar-camara" class="btn-cerrar-camara">
            <i class="ri-close-line"></i>
        </button>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode"></script>