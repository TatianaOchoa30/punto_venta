<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../include/config.php';

$id_empresa = $_SESSION['id_empresa'] ?? null;
$usr_rol_sesion = $_SESSION['usr_Rol'] ?? 'usuario';

if (!$id_empresa) {
    die("<div style='color:white; background:rgba(255,0,0,0.2); padding:20px; border-radius:10px;'>Error: Sesión de empresa no identificada.</div>");
}

// --- PAGINACIÓN ---
$usuariosPorPagina = 5; 
$paginaActual = isset($_GET['p']) ? (int)$_GET['p'] : 1;
if ($paginaActual < 1) $paginaActual = 1;
$offset = ($paginaActual - 1) * $usuariosPorPagina;

// Conteo total
$stmtTotal = $conn->prepare("SELECT COUNT(*) as total FROM usuarios WHERE id_empresa = ?");
$stmtTotal->bind_param("i", $id_empresa);
$stmtTotal->execute();
$totalUsuarios = $stmtTotal->get_result()->fetch_assoc()['total'];
$totalPaginas = ($totalUsuarios > 0) ? ceil($totalUsuarios / $usuariosPorPagina) : 1;

// Consulta
$sql = "SELECT usr_Id, folio_usuario, usr_name, usr_Email, usr_Rol FROM usuarios WHERE id_empresa = ? ORDER BY folio_usuario ASC LIMIT ? OFFSET ?";
$stmtList = $conn->prepare($sql);
$stmtList->bind_param("iii", $id_empresa, $usuariosPorPagina, $offset);
$stmtList->execute();
$result = $stmtList->get_result();
?>

<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="usuarios.css">
<link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">

<div class="header-glass">
    <h1>Gestión de Usuarios</h1>
</div>

<div class="card usuarios-container">
    <div class="top-controls">
        <div class="search-container">
            <input type="text" id="buscadorUsuarios" placeholder="Buscar por nombre o correo...">
        </div>
        <?php if ($usr_rol_sesion === 'admin'): ?>
            <button class="btn-primary-glass" onclick="abrirModalUsuario()">
                <i class="ri-user-add-line"></i> Nuevo Usuario
            </button>
        <?php endif; ?>
    </div>

    <div class="table-container">
        <table class="usuarios-table">
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Usuario</th>
                    <th>Correo</th>
                    <th>Rol</th>
                    <?php if ($usr_rol_sesion === 'admin'): ?>
                        <th>Acciones</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody id="tablaUsuariosBody">
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><strong>#<?= htmlspecialchars($row['folio_usuario']) ?></strong></td>
                            <td class="usuario-nombre"><?= htmlspecialchars($row['usr_name']) ?></td>
                            <td class="usuario-correo"><?= htmlspecialchars($row['usr_Email']) ?></td>
                            <td>
                                <?php 
                                    $valorRol = $row['usr_Rol'];
                                    $claseRol = ($valorRol === 'admin') ? 'badge-admin' : 'badge-user';
                                    $textoRol = ($valorRol === 'admin') ? 'Admin' : 'Usuario'; 
                                ?>
                                <span class="<?= $claseRol ?> rol-text" data-rol="<?= htmlspecialchars($valorRol) ?>"><?= $textoRol ?></span>
                            </td>
                            <?php if ($usr_rol_sesion === 'admin'): ?>
                                <td class="acciones">
                                    <button class="btn-icon btn-edit" title="Editar" onclick="editarUsuario(<?= $row['usr_Id'] ?>, event)"><i class="ri-edit-2-line"></i></button>
                                    <button class="btn-icon btn-delete" title="Eliminar" onclick="eliminarUsuario(<?= $row['usr_Id'] ?>)"><i class="ri-delete-bin-line"></i></button>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="empty">No hay usuarios registrados</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="pagination">
        <a href="?view=usuarios&p=<?= $paginaActual - 1 ?>" class="btn-pag <?= ($paginaActual <= 1) ? 'disabled' : '' ?>">Anterior</a>
        <span class="page-indicator">Página <?= $paginaActual ?> de <?= $totalPaginas ?></span>
        <a href="?view=usuarios&p=<?= $paginaActual + 1 ?>" class="btn-pag <?= ($paginaActual >= $totalPaginas) ? 'disabled' : '' ?>">Siguiente</a>
    </div>
</div>

<div id="modalUsuario" class="modal">
    <div class="glass-modal">
        <span class="close btn-cerrar-modal" onclick="cerrarModalUsuario()">&times;</span>
        <h3 class="modal-title-custom">Registrar Usuario</h3>
        <form id="formNuevoUsuario">
            <div class="input-group-modal"><input type="text" name="usr_Name" placeholder="Nombre completo" required></div>
            <div class="input-group-modal"><input type="email" name="usr_Email" placeholder="Correo electrónico" required></div>
            
            <div class="input-group-modal" style="position: relative;">
                <input type="password" name="usr_Pwd" id="usr_Pwd" placeholder="Contraseña" required style="width: 100%; padding-right: 40px;">
                <i class="ri-eye-off-line" id="togglePassword" 
                   style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #64748b; font-size: 1.2rem; z-index: 10;">
                </i>
            </div>

            <div class="input-group-modal">
                <select name="usr_Rol" required>
                    <option value="usuario">Usuario Regular</option>
                    <option value="admin">Administrador</option>
                </select>
            </div>
            <div class="modal-footer-custom mt-3">
                <button type="button" class="btn-secondary-glass" onclick="cerrarModalUsuario()">Cancelar</button>
                <button class="btn-success-glass" type="submit">Crear Usuario</button>
            </div>
        </form>
    </div>
</div>

<div id="modalEditarUsuario" class="modal">
    <div class="glass-modal">
        <span class="close btn-cerrar-modal" onclick="cerrarModalEditar()">&times;</span>
        <h3 class="modal-title-custom">Editar Usuario</h3>
        <form id="formEditarUsuario">
            <input type="hidden" name="usr_Id" id="edit_usr_id">
            <div class="input-group-modal"><input type="text" name="usr_Name" id="edit_usr_name" required></div>
            <div class="input-group-modal"><input type="email" name="usr_Email" id="edit_usr_email" required></div>
            <div class="input-group-modal">
                <select name="usr_Rol" id="edit_usr_rol" required>
                    <option value="usuario">Usuario Regular</option>
                    <option value="admin">Administrador</option>
                </select>
            </div>
            <div class="modal-footer-custom mt-3">
                <button type="button" class="btn-secondary-glass" onclick="cerrarModalEditar()">Cancelar</button>
                <button class="btn-success-glass" type="submit">Guardar</button>
            </div>
        </form>
    </div>
</div>

<div id="modalAlertas" class="modal">
    <div class="glass-modal text-center" style="max-width: 350px;">
        <h3 id="tituloAlerta" class="modal-title-custom" style="border: none; padding: 0;"></h3>
        <p id="textoAlerta" style="margin:10px 0 20px 0; color:#64748b;"></p>
        <div class="modal-footer-custom" style="margin-top: 0;">
            <button id="btnCancelarAlerta" class="btn-secondary-glass">Cancelar</button>
            <button id="btnAceptarAlerta" class="btn-success-glass">Aceptar</button>
        </div>
    </div>
</div>