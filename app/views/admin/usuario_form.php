<?php $esNuevo = ((int) $usuario['id_usuario'] === 0); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $esNuevo ? 'Nuevo usuario' : 'Editar usuario' ?> | ENCUESTAS360</title>

    <link rel="stylesheet" href="assets/css/stylesVentanilla.css">
    <link rel="stylesheet" href="assets/css/stylesPanel.css">
</head>
<body>

<?php require __DIR__ . '/../layouts/menu.php'; ?>

<main class="ventanilla-main">

    <a href="index.php?action=admin_usuarios" class="page-back">← Usuarios</a>

    <header class="dashboard-header">
        <div>
            <span class="dashboard-label">ADMINISTRACIÓN</span>

            <h1><?= $esNuevo ? 'Nuevo usuario' : 'Editar usuario' ?></h1>

            <p>
                <?= $esNuevo
                    ? 'Al crearlo se genera una contraseña temporal que verás una sola vez.'
                    : 'Actualiza los datos de la cuenta.' ?>
            </p>
        </div>
    </header>

    <?php if (!empty($errores)): ?>
        <div class="alerta-error">
            <strong>Revisa lo siguiente:</strong>
            <ul>
                <?php foreach ($errores as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" class="form-card"
          action="index.php?action=<?= $esNuevo ? 'admin_usuario_crear' : 'admin_usuario_actualizar' ?>">

        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <?php if (!$esNuevo): ?>
            <input type="hidden" name="id_usuario" value="<?= (int) $usuario['id_usuario'] ?>">
        <?php endif; ?>

        <h2>Datos de la cuenta</h2>
        <p class="form-help">Todos los campos son obligatorios, salvo el punto de atención.</p>

        <div class="date-fields" style="display:grid;grid-template-columns:1fr 1fr;gap:0 18px;">
            <div class="form-group">
                <label for="nombres">Nombres</label>
                <input type="text" id="nombres" name="nombres" maxlength="80" required
                       value="<?= htmlspecialchars($usuario['nombres']) ?>">
            </div>

            <div class="form-group">
                <label for="apellidos">Apellidos</label>
                <input type="text" id="apellidos" name="apellidos" maxlength="80" required
                       value="<?= htmlspecialchars($usuario['apellidos']) ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="correo">Correo electrónico (es el usuario para ingresar)</label>
            <input type="email" id="correo" name="correo" maxlength="120" required
                   value="<?= htmlspecialchars($usuario['correo']) ?>">
        </div>

        <div class="date-fields" style="display:grid;grid-template-columns:1fr 1fr;gap:0 18px;">
            <div class="form-group">
                <label for="id_rol">Rol</label>
                <select id="id_rol" name="id_rol" <?= !empty($esPropio) ? 'disabled' : '' ?>>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= (int) $r['id_rol'] ?>" <?= (int) $usuario['id_rol'] === (int) $r['id_rol'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars(ucfirst($r['nombre'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($esPropio)): ?>
                    <small class="cell-muted">No puedes cambiar tu propio rol.</small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="id_punto">Punto de atención</label>
                <select id="id_punto" name="id_punto">
                    <option value="0">Sin punto asignado</option>
                    <?php foreach ($puntos as $p): ?>
                        <option value="<?= (int) $p['id_punto'] ?>" <?= (int) $usuario['id_punto'] === (int) $p['id_punto'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-submit"><?= $esNuevo ? 'Crear usuario' : 'Guardar cambios' ?></button>
            <a class="link-cancel" href="index.php?action=admin_usuarios">Cancelar</a>
        </div>
    </form>

    <footer class="dashboard-footer">
        ENCUESTAS360 © <?= date('Y') ?> · Sistema de gestión de encuestas
    </footer>

</main>

</body>
</html>
