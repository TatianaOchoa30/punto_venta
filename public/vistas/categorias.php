<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../include/config.php';

$id_empresa = $_SESSION['id_empresa'] ?? null;
if (!$id_empresa) {
    die("Acceso denegado. Por favor, inicie sesión.");
}

$rolUsuario = $_SESSION['usr_Rol'] ?? 'user';

$sql = "SELECT id_Categoria, folio_categoria, nombre_categorio 
        FROM CategoriaProducto 
        WHERE id_empresa = ? 
        ORDER BY folio_categoria ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_empresa);
$stmt->execute();
$res_inicial = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categorías | Cristal</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="categorias.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <style>
        .modal { display: none; align-items: center; justify-content: center; }
        .modal.activo { display: flex !important; }
    </style>
</head>
<body>

<div class="header-glass">
    <h1><i class="ri-price-tag-3-line"></i> Gestión de Categorías</h1>
    <p>Organiza tus productos mediante categorías personalizadas.</p>
</div>

<div class="card categorias-container">
    <div class="top-controls">
        <div class="search-container">
            <input type="text" id="busquedaCategoria" placeholder="Buscar categoría...">
        </div>

        <?php if ($rolUsuario === 'admin'): ?>
        <button type="button" class="btn-primary-glass" id="btn-abrir-add" onclick="abrirModalPuro('addCategoria')">
            <i class="ri-folder-add-line"></i> Nueva Categoría
        </button>
        <?php endif; ?>
    </div>

    <div class="table-container">
        <table id="tablaCategorias">
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Nombre Categoría</th>
                    <?php if ($rolUsuario === 'admin'): ?>
                    <th>Acciones</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody id="tabla-body-categorias">
                <?php if ($res_inicial && $res_inicial->num_rows > 0): ?>
                    <?php while($row = $res_inicial->fetch_assoc()): ?>
                    <tr>
                        <td><strong>#<?= $row['folio_categoria'] ?? $row['id_Categoria'] ?></strong></td>
                        <td class="cat-nombre"><span class="badge-cat"><?= htmlspecialchars($row['nombre_categorio']) ?></span></td>
                        <?php if ($rolUsuario === 'admin'): ?>
                        <td class="acciones">
                            <button class="btn-icon btn-edit" title="Editar" onclick="editarCategoria(<?= $row['id_Categoria'] ?>, event)">
                                <i class="ri-edit-2-line"></i>
                            </button>
                            <button class="btn-icon btn-delete" title="Eliminar" onclick="eliminarCategoria(<?= $row['id_Categoria'] ?>)">
                                <i class="ri-delete-bin-line"></i>
                            </button>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?= ($rolUsuario === 'admin') ? 3 : 2; ?>" class="empty" style="text-align: center; padding: 20px;">
                            No hay categorías registradas.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="pagination">
        <button id="btnPrev" onclick="cambiarPaginaCategoria(-1)" class="btn-pag">Anterior</button>
        <span id="pageIndicatorCategoria" class="page-indicator">Página 1</span>
        <button id="btnNext" onclick="cambiarPaginaCategoria(1)" class="btn-pag">Siguiente</button>
    </div>
</div>

<div id="addCategoria" class="modal">
    <div class="glass-modal">
        <span class="close btn-cerrar-modal" onclick="cerrarModalPuro('addCategoria')">&times;</span>
        <h3 class="modal-title-custom">Agregar Categoría</h3>
        <form id="formNuevaCategoria">
            <div class="input-group-modal">
                <label class="form-label">Nombre de la Categoría</label>
                <input type="text" name="nombre_categorio" placeholder="Ej. Bebidas, Snacks..." required>
            </div>
            <div class="modal-footer-custom mt-3">
                <button type="button" class="btn-secondary-glass btn-cerrar-modal" onclick="cerrarModalPuro('addCategoria')">Cancelar</button>
                <button class="btn-success-glass" type="submit">Guardar Categoría</button>
            </div>
        </form>
    </div>
</div>

<div id="modCategoria" class="modal">
    <div class="glass-modal">
        <span class="close btn-cerrar-modal" onclick="cerrarModalPuro('modCategoria')">&times;</span>
        <h3 class="modal-title-custom">Modificar Categoría</h3>
        
        <form id="formEditarCategoria"> 
            <input type="hidden" name="id" id="modal-id-categoria">
            
            <div class="input-group-modal">
                <label class="form-label">Nombre de la Categoría</label>
                <input type="text" name="nombre_categorio" id="modal-nombre-categoria" required>
            </div>
            
            <div class="modal-footer-custom mt-3">
                <button type="button" class="btn-secondary-glass" onclick="cerrarModalPuro('modCategoria')">Cancelar</button>
                <button class="btn-success-glass" type="submit">Actualizar Cambios</button>
            </div>
        </form>
    </div>
</div>

<div id="modalAlertas" class="modal">
    <div class="glass-modal text-center" style="max-width: 350px;">
        <h3 id="tituloAlerta" class="modal-title-custom" style="border: none; padding: 0;">Título</h3>
        <p id="textoAlerta" style="font-size:1.1rem; margin:10px 0 20px 0; color:#64748b;">Mensaje</p>
        <div class="modal-footer-custom" style="margin-top: 0;">
            <button id="btnCancelarAlerta" class="btn-secondary-glass">Cancelar</button>
            <button id="btnAceptarAlerta" class="btn-success-glass">Aceptar</button>
        </div>
    </div>
</div>

<script>const userRole = "<?= $rolUsuario ?>";</script>
<script src="../js/categorias.js"></script>
</body>
</html>