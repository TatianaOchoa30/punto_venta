<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../include/config.php';
$id_empresa = $_SESSION['id_empresa'] ?? null;
if (!$id_empresa) { die("Acceso denegado."); }
$rolUsuario = $_SESSION['usr_Rol'] ?? 'user';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proveedores | Cristal</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="proveedores.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body>

<div class="header-glass">
    <h1><i class="ri-truck-line"></i> Gestión de Proveedores</h1>
</div>

<div class="card proveedores-container">
    <div class="top-controls">
        <div class="search-container">
            <input type="text" id="busquedaProveedor" placeholder="Buscar proveedor...">
        </div>

        <?php if ($rolUsuario === 'admin'): ?>
        <button type="button" class="btn-primary-glass" id="btn-abrir-add">
            <i class="ri-add-line"></i> Nuevo Proveedor
        </button>
        <?php endif; ?>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Nombre proveedor</th>
                    <th>Contacto</th>
                    <?php if ($rolUsuario === 'admin'): ?>
                    <th>Acciones</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody id="tabla-body-proveedores">
                <tr><td colspan="4" style="text-align:center;">Cargando...</td></tr>
            </tbody>
        </table>
    </div>

    <div class="pagination">
        <button type="button" id="btnPrev" onclick="cambiarPaginaProveedor(-1)" class="btn-pag">Anterior</button>
        <span id="pageIndicatorProveedor" class="page-indicator">Página 1</span>
        <button type="button" id="btnNext" onclick="cambiarPaginaProveedor(1)" class="btn-pag">Siguiente</button>
    </div>
</div>

<div id="addProveedor" class="modal">
    <div class="glass-modal">
        <span class="close btn-cerrar-modal">&times;</span>
        <h3 class="modal-title-custom">Nuevo Proveedor</h3>
        <form id="formNuevoProveedor">
            <div class="input-group-modal">
                <label>Nombre</label>
                <input type="text" name="Nombre_proveedor" placeholder="Nombre de la empresa/persona" required>
            </div>
            <div class="input-group-modal">
                <label>Contacto</label>
                <input type="text" name="Contacto_proveedor" placeholder="Teléfono o Correo">
            </div>
            <div class="modal-footer-custom mt-3">
                <button type="button" class="btn-secondary-glass btn-cerrar-modal">Cancelar</button>
                <button class="btn-success-glass" type="submit">Guardar</button>
            </div>
        </form>
    </div>
</div>

<div id="modProveedor" class="modal">
    <div class="glass-modal">
        <span class="close btn-cerrar-modal">&times;</span>
        <h3 class="modal-title-custom">Editar Proveedor</h3>
        <form id="formEditarProveedor">
            <input type="hidden" name="id" id="modal-id-proveedor">
            <div class="input-group-modal">
                <label>Nombre</label>
                <input type="text" name="Nombre_proveedor" id="modal-nombre-proveedor" required>
            </div>
            <div class="input-group-modal">
                <label>Contacto</label>
                <input type="text" name="Contacto_proveedor" id="modal-contacto-proveedor">
            </div>
            <div class="modal-footer-custom mt-3">
                <button type="button" class="btn-secondary-glass btn-cerrar-modal">Cancelar</button>
                <button class="btn-success-glass" type="submit">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<div id="modalAlertas" class="modal">
    <div class="glass-modal text-center" style="max-width: 350px;">
        <h3 id="tituloAlerta" class="modal-title-custom" style="border:none;"></h3>
        <p id="textoAlerta" style="margin: 20px 0;"></p>
        <div class="modal-footer-custom">
            <button type="button" id="btnCancelarAlerta" class="btn-secondary-glass">Cancelar</button>
            <button type="button" id="btnAceptarAlerta" class="btn-success-glass">Aceptar</button>
        </div>
    </div>
</div>

<script src="js/proveedores.js"></script>
</body>
</html>