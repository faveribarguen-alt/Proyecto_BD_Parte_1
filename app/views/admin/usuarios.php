<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios | ENCUESTAS360</title>

    <link rel="stylesheet" href="assets/css/stylesVentanilla.css">
    <link rel="stylesheet" href="assets/css/stylesPanel.css">
</head>
<body>

<?php require __DIR__ . '/../layouts/menu.php'; ?>

<main class="ventanilla-main">

    <header class="dashboard-header">
        <div>
            <span class="dashboard-label">ADMINISTRACIÓN</span>

            <h1>Usuarios</h1>

            <p>Crea cuentas, cambia roles y controla quién puede ingresar al sistema.</p>
        </div>

        <a href="index.php?action=admin_usuario_nuevo" class="btn-primary">
            + Nuevo usuario
        </a>
    </header>

    <?php mostrarMensaje(); ?>

    <section class="stats-grid">

        <article class="stat-card">
            <div class="stat-icon purple">◍</div>
            <div>
                <span>Usuarios en total</span>
                <h2><?= (int) $resumen['total'] ?></h2>
                <small>Todos los perfiles</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon green">✓</div>
            <div>
                <span>Cuentas activas</span>
                <h2><?= (int) $resumen['activos'] ?></h2>
                <small>Pueden ingresar</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon red">⊘</div>
            <div>
                <span>Cuentas inactivas</span>
                <h2><?= (int) $resumen['inactivos'] ?></h2>
                <small>Sin acceso</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon blue">➤</div>
            <div>
                <span>Encuestadores</span>
                <h2><?= (int) $resumen['encuestadores'] ?></h2>
                <small>Personal de campo</small>
            </div>
        </article>

    </section>

    <section class="filter-card">
        <form method="GET" action="index.php" class="filter-form">
            <input type="hidden" name="action" value="admin_usuarios">

            <div class="form-group field-wide">
                <label for="q">Buscar</label>
                <input type="text" id="q" name="q" placeholder="Nombre, apellido o correo"
                       value="<?= htmlspecialchars($filtros['q']) ?>">
            </div>

            <div class="form-group">
                <label for="rol">Rol</label>
                <select id="rol" name="rol">
                    <option value="0">Todos los roles</option>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= (int) $r['id_rol'] ?>" <?= $filtros['rol'] === (int) $r['id_rol'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars(ucfirst($r['nombre'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="estado">Estado</label>
                <select id="estado" name="estado">
                    <option value="">Todos</option>
                    <option value="activo" <?= $filtros['estado'] === 'activo' ? 'selected' : '' ?>>Activos</option>
                    <option value="inactivo" <?= $filtros['estado'] === 'inactivo' ? 'selected' : '' ?>>Inactivos</option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-filter">Buscar</button>
                <a href="index.php?action=admin_usuarios" class="btn-clear">Limpiar</a>
            </div>
        </form>
    </section>

    <section class="table-section">

        <div class="section-heading">
            <div>
                <h2>Listado de usuarios</h2>
                <p>Los usuarios inactivos no pueden iniciar sesión.</p>
            </div>

            <span class="section-pill"><?= count($usuarios) ?> resultado(s)</span>
        </div>

        <div class="table-responsive">

            <table class="requests-table">

                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Punto de atención</th>
                        <th>Creado</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($usuarios)): ?>

                    <?php foreach ($usuarios as $u): ?>
                        <?php $esYo = ((int) $u['id_usuario'] === $idActual); ?>
                        <tr>
                            <td>
                                <div class="person-cell">
                                    <div class="avatar-sm"><?= htmlspecialchars(strtoupper(mb_substr($u['nombres'], 0, 1))) ?></div>
                                    <div>
                                        <strong><?= htmlspecialchars($u['nombres'] . ' ' . $u['apellidos']) ?><?= $esYo ? ' (tú)' : '' ?></strong>
                                        <small><?= htmlspecialchars($u['correo']) ?></small>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="status-badge role-badge role-<?= (int) $u['id_rol'] ?>">
                                    <?= htmlspecialchars(ucfirst($u['rol'])) ?>
                                </span>
                            </td>

                            <td><?= htmlspecialchars($u['punto'] ?? '—') ?></td>

                            <td><?= formatoFecha($u['creado_en']) ?></td>

                            <td>
                                <span class="status-badge <?= $u['estado'] === 'activo' ? 'status-success' : 'status-danger' ?>">
                                    <?= etiquetaEstado($u['estado']) ?>
                                </span>
                            </td>

                            <td>
                                <div class="row-actions">
                                    <a class="btn-mini" href="index.php?action=admin_usuario_editar&id=<?= (int) $u['id_usuario'] ?>">Editar</a>

                                    <?php if (!$esYo): ?>
                                        <form method="POST" action="index.php?action=admin_usuario_reset"
                                              onsubmit="return confirm('Se generará una contraseña temporal nueva para este usuario. ¿Continuar?');">
                                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                            <input type="hidden" name="id_usuario" value="<?= (int) $u['id_usuario'] ?>">
                                            <button type="submit" class="btn-mini">Restablecer clave</button>
                                        </form>

                                        <form method="POST" action="index.php?action=admin_usuario_estado"
                                              onsubmit="return confirm('<?= $u['estado'] === 'activo' ? '¿Desactivar esta cuenta? Ya no podrá ingresar.' : '¿Activar esta cuenta?' ?>');">
                                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                            <input type="hidden" name="id_usuario" value="<?= (int) $u['id_usuario'] ?>">
                                            <input type="hidden" name="accion" value="<?= $u['estado'] === 'activo' ? 'desactivar' : 'activar' ?>">
                                            <button type="submit" class="btn-mini <?= $u['estado'] === 'activo' ? 'danger' : '' ?>">
                                                <?= $u['estado'] === 'activo' ? 'Desactivar' : 'Activar' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty-table">No hay usuarios con esos filtros.</td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <footer class="dashboard-footer">
        ENCUESTAS360 © <?= date('Y') ?> · Sistema de gestión de encuestas
    </footer>

</main>

</body>
</html>
