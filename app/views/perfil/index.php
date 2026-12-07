<?php
$nombreCompleto = $perfil['nombres'] . ' ' . $perfil['apellidos'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi perfil | ENCUESTAS360</title>

    <link rel="stylesheet" href="assets/css/stylesVentanilla.css">
    <link rel="stylesheet" href="assets/css/stylesPanel.css">
</head>
<body>

<?php require __DIR__ . '/../layouts/menu.php'; ?>

<main class="ventanilla-main">

    <header class="dashboard-header">
        <div>
            <span class="dashboard-label">MI CUENTA</span>

            <h1>Mi perfil</h1>

            <p>Consulta los datos de tu cuenta, cambia tu contraseña y elige cómo ver el sistema.</p>
        </div>

        <div class="header-date">
            <span>MIEMBRO DESDE</span>
            <strong><?= formatoFecha($perfil['creado_en']) ?></strong>
        </div>
    </header>

    <?php mostrarMensaje(); ?>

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

    <div class="profile-grid">

        <div class="stack-gap">

            <section class="table-section">

                <div class="profile-card-head">
                    <div class="profile-avatar-lg"><?= htmlspecialchars(strtoupper(mb_substr($perfil['nombres'], 0, 1))) ?></div>
                    <div>
                        <h2><?= htmlspecialchars($nombreCompleto) ?></h2>
                        <p><?= htmlspecialchars(ucfirst($perfil['rol'])) ?></p>
                    </div>
                </div>

                <div class="detail-grid">
                    <div class="detail-item full">
                        <span>Correo (usuario)</span>
                        <strong><?= htmlspecialchars($perfil['correo']) ?></strong>
                    </div>
                    <div class="detail-item">
                        <span>Rol</span>
                        <strong><?= htmlspecialchars(ucfirst($perfil['rol'])) ?></strong>
                    </div>
                    <div class="detail-item">
                        <span>Estado</span>
                        <strong><?= etiquetaEstado($perfil['estado']) ?></strong>
                    </div>
                    <div class="detail-item full">
                        <span>Punto de atención</span>
                        <strong><?= htmlspecialchars($perfil['punto'] ?? 'Sin punto asignado') ?></strong>
                    </div>
                </div>

                <p class="form-help" style="margin:18px 0 0;">
                    Para cambiar tu nombre, correo o rol, pídeselo al administrador.
                </p>

            </section>

            <section class="table-section">

                <div class="section-heading">
                    <div>
                        <h2>Apariencia</h2>
                        <p>Se guarda en este navegador.</p>
                    </div>
                </div>

                <div class="theme-choices">
                    <button type="button" class="theme-choice" data-tema="light">
                        <span class="swatch claro"></span>
                        ☀ Modo claro
                    </button>

                    <button type="button" class="theme-choice" data-tema="dark">
                        <span class="swatch oscuro"></span>
                        ☾ Modo oscuro
                    </button>
                </div>

            </section>

        </div>

        <form method="POST" action="index.php?action=perfil_guardar" class="form-card" id="form-password" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

            <h2>Cambiar contraseña</h2>
            <p class="form-help">Usa al menos 8 caracteres, combinando letras y números.</p>

            <div class="form-group">
                <label for="password_actual">Contraseña actual</label>
                <input type="password" id="password_actual" name="password_actual" required autocomplete="current-password">
            </div>

            <div class="form-group">
                <label for="password_nueva">Contraseña nueva</label>
                <input type="password" id="password_nueva" name="password_nueva" required minlength="8" maxlength="72" autocomplete="new-password">
                <div class="password-meter"><span id="medidor"></span></div>
                <p class="password-hint" id="medidor-texto">Escribe una contraseña para ver su seguridad.</p>
            </div>

            <div class="form-group">
                <label for="password_confirmar">Confirmar contraseña nueva</label>
                <input type="password" id="password_confirmar" name="password_confirmar" required autocomplete="new-password">
                <p class="password-hint" id="coincidencia" style="margin:6px 0 0;"></p>
            </div>

            <label class="check-inline" style="margin-bottom:14px;">
                <input type="checkbox" id="ver-passwords"> Mostrar contraseñas
            </label>

            <div class="form-actions">
                <button type="submit" class="btn-submit">Actualizar contraseña</button>
            </div>
        </form>

    </div>

    <footer class="dashboard-footer">
        ENCUESTAS360 © <?= date('Y') ?> · Sistema de gestión de encuestas
    </footer>

</main>

<script src="assets/js/perfil.js"></script>

</body>
</html>
