<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitudes | ENCUESTAS360</title>

    <link rel="stylesheet" href="assets/css/stylesVentanilla.css">
    <link rel="stylesheet" href="assets/css/stylesPanel.css">
</head>
<body>

<?php require __DIR__ . '/../layouts/menu.php'; ?>

<main class="ventanilla-main">

    <header class="dashboard-header">
        <div>
            <span class="dashboard-label">ADMINISTRACIÓN</span>

            <h1>Solicitudes</h1>

            <p>Consulta todas las solicitudes del sistema, filtra y descarga el listado.</p>
        </div>

        <a href="<?= htmlspecialchars($enlaceCsv) ?>" class="btn-primary">
            ⬇ Descargar CSV
        </a>
    </header>

    <?php mostrarMensaje(); ?>

    <section class="stats-grid">

        <article class="stat-card">
            <div class="stat-icon purple">▤</div>
            <div>
                <span>Resultados</span>
                <h2><?= (int) $resumen['total'] ?></h2>
                <small>Con los filtros actuales</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon orange">◷</div>
            <div>
                <span>Por asignar</span>
                <h2><?= (int) $resumen['radicadas'] ?></h2>
                <small>Recién radicadas</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon blue">➤</div>
            <div>
                <span>En proceso</span>
                <h2><?= (int) $resumen['en_proceso'] ?></h2>
                <small>Asignadas o en revisión</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon red">!</div>
            <div>
                <span>Vencidas</span>
                <h2><?= (int) $resumen['vencidas'] ?></h2>
                <small>Plazo cumplido sin cerrar</small>
            </div>
        </article>

    </section>

    <section class="filter-card">
        <form method="GET" action="index.php" class="filter-form">
            <input type="hidden" name="action" value="admin_solicitudes">

            <div class="form-group field-wide">
                <label for="q">Buscar</label>
                <input type="text" id="q" name="q" placeholder="Radicado, nombre o documento"
                       value="<?= htmlspecialchars($filtros['q']) ?>">
            </div>

            <div class="form-group">
                <label for="estado">Estado</label>
                <select id="estado" name="estado">
                    <option value="">Todos</option>
                    <?php foreach ($estados as $e): ?>
                        <option value="<?= $e ?>" <?= $filtros['estado'] === $e ? 'selected' : '' ?>><?= etiquetaEstado($e) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="comuna">Comuna</label>
                <select id="comuna" name="comuna">
                    <option value="0">Todas</option>
                    <?php foreach ($comunas as $c): ?>
                        <option value="<?= (int) $c['id_comuna'] ?>" <?= $filtros['comuna'] === (int) $c['id_comuna'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="punto">Punto de atención</label>
                <select id="punto" name="punto">
                    <option value="0">Todos</option>
                    <?php foreach ($puntos as $p): ?>
                        <option value="<?= (int) $p['id_punto'] ?>" <?= $filtros['punto'] === (int) $p['id_punto'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="desde">Radicada desde</label>
                <input type="date" id="desde" name="desde" value="<?= htmlspecialchars($filtros['desde']) ?>">
            </div>

            <div class="form-group">
                <label for="hasta">Radicada hasta</label>
                <input type="date" id="hasta" name="hasta" value="<?= htmlspecialchars($filtros['hasta']) ?>">
            </div>

            <label class="check-inline">
                <input type="checkbox" name="vencidas" value="1" <?= $filtros['vencidas'] ? 'checked' : '' ?>>
                Solo vencidas
            </label>

            <div class="filter-actions">
                <button type="submit" class="btn-filter">Filtrar</button>
                <a href="index.php?action=admin_solicitudes" class="btn-clear">Limpiar</a>
            </div>
        </form>
    </section>

    <section class="table-section">

        <div class="section-heading">
            <div>
                <h2>Listado de solicitudes</h2>
                <p>Abre una solicitud para ver su historial completo.</p>
            </div>

            <span class="section-pill"><?= (int) $resumen['total'] ?> en total</span>
        </div>

        <div class="table-responsive">

            <table class="requests-table">

                <thead>
                    <tr>
                        <th>Radicado</th>
                        <th>Solicitante</th>
                        <th>Ubicación</th>
                        <th>Punto</th>
                        <th>Estado</th>
                        <th>Fecha límite</th>
                        <th>Encuestador</th>
                        <th>Acción</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($solicitudes)): ?>

                    <?php foreach ($solicitudes as $s): ?>
                        <?php
                            $abierta = in_array($s['estado'], ['radicada', 'asignada', 'visitada', 'en_revision', 'devuelta'], true);
                            $dias = (int) $s['dias_restantes'];
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($s['radicado']) ?></strong>
                                <small><?= formatoFecha($s['fecha_radicacion']) ?></small>
                            </td>

                            <td>
                                <?= htmlspecialchars($s['nombres'] . ' ' . $s['apellidos']) ?>
                                <small><?= htmlspecialchars($s['tipo_documento'] . ' ' . $s['numero_documento']) ?></small>
                            </td>

                            <td>
                                <?= htmlspecialchars($s['barrio']) ?>
                                <small><?= htmlspecialchars($s['comuna']) ?></small>
                            </td>

                            <td><?= htmlspecialchars($s['punto']) ?></td>

                            <td>
                                <span class="status-badge st-<?= htmlspecialchars($s['estado']) ?>">
                                    <?= etiquetaEstado($s['estado']) ?>
                                </span>
                            </td>

                            <td>
                                <?= formatoFecha($s['fecha_limite']) ?>
                                <?php if ($abierta && $dias < 0): ?>
                                    <small style="color:var(--red);font-weight:700;">Vencida hace <?= abs($dias) ?> d</small>
                                <?php elseif ($abierta && $dias <= 3): ?>
                                    <small style="color:var(--orange);font-weight:700;"><?= $dias === 0 ? 'Vence hoy' : 'Vence en ' . $dias . ' d' ?></small>
                                <?php endif; ?>
                            </td>

                            <td><?= htmlspecialchars($s['encuestador'] ?? '—') ?></td>

                            <td>
                                <a class="btn-table" href="index.php?action=admin_solicitud_ver&id=<?= (int) $s['id_solicitud'] ?>">Ver</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty-table">No hay solicitudes con esos filtros.</td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <?= paginador($pagina, (int) $resumen['total'], $porPagina, $parametros) ?>

    </section>

    <footer class="dashboard-footer">
        ENCUESTAS360 © <?= date('Y') ?> · Sistema de gestión de encuestas
    </footer>

</main>

</body>
</html>
