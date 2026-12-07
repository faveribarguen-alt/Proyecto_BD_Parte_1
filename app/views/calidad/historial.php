<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de revisiones | ENCUESTAS360</title>

    <link rel="stylesheet" href="assets/css/stylesVentanilla.css">
    <link rel="stylesheet" href="assets/css/stylesPanel.css">
    <link rel="stylesheet" href="assets/css/stylesCalidad.css">
</head>
<body>

<?php require __DIR__ . '/../layouts/menu.php'; ?>

<main class="ventanilla-main">

    <header class="dashboard-header">
        <div>
            <span class="dashboard-label">CONTROL DE CALIDAD</span>

            <h1>Historial de revisiones</h1>

            <p>Todas las encuestas que ya fueron calificadas, con filtros.</p>
        </div>

        <div class="header-date">
            <span>REVISIONES</span>
            <strong><?= (int) $totales['total'] ?></strong>
        </div>
    </header>

    <?php mostrarMensaje(); ?>

    <section class="filter-card">
        <form method="GET" action="index.php" class="filter-form">
            <input type="hidden" name="action" value="calidad_historial">

            <div class="form-group field-wide">
                <label for="q">Buscar</label>
                <input type="text" id="q" name="q" placeholder="Radicado o ciudadano"
                       value="<?= htmlspecialchars($filtros['q']) ?>">
            </div>

            <div class="form-group">
                <label for="resultado">Resultado</label>
                <select id="resultado" name="resultado">
                    <option value="">Todos</option>
                    <option value="apto" <?= $filtros['resultado'] === 'apto' ? 'selected' : '' ?>>Apta</option>
                    <option value="no_apto" <?= $filtros['resultado'] === 'no_apto' ? 'selected' : '' ?>>No apta</option>
                    <option value="devuelta" <?= $filtros['resultado'] === 'devuelta' ? 'selected' : '' ?>>Devuelta</option>
                </select>
            </div>

            <div class="form-group">
                <label for="encuestador">Encuestador</label>
                <select id="encuestador" name="encuestador">
                    <option value="0">Todos</option>
                    <?php foreach ($encuestadores as $e): ?>
                        <option value="<?= (int) $e['id_usuario'] ?>" <?= $filtros['encuestador'] === (int) $e['id_usuario'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($e['nombres'] . ' ' . $e['apellidos']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="desde">Revisada desde</label>
                <input type="date" id="desde" name="desde" value="<?= htmlspecialchars($filtros['desde']) ?>">
            </div>

            <div class="form-group">
                <label for="hasta">Revisada hasta</label>
                <input type="date" id="hasta" name="hasta" value="<?= htmlspecialchars($filtros['hasta']) ?>">
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-filter">Filtrar</button>
                <a href="index.php?action=calidad_historial" class="btn-clear">Limpiar</a>
            </div>
        </form>
    </section>

    <section class="table-section">

        <div class="section-heading">
            <div>
                <h2>Revisiones realizadas</h2>
                <p>Las más recientes primero.</p>
            </div>

            <span class="section-pill"><?= $total ?> resultado(s)</span>
        </div>

        <div class="table-responsive">

            <table class="requests-table">

                <thead>
                    <tr>
                        <th>Radicado</th>
                        <th>Ciudadano</th>
                        <th>Encuestador</th>
                        <th>Resultado</th>
                        <th>Observaciones</th>
                        <th>Revisó</th>
                        <th>Fecha</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($revisiones)): ?>

                    <?php foreach ($revisiones as $r): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($r['radicado']) ?></strong></td>
                            <td><?= htmlspecialchars($r['nombres'] . ' ' . $r['apellidos']) ?></td>
                            <td><?= htmlspecialchars($r['enc_nombres'] . ' ' . $r['enc_apellidos']) ?></td>
                            <td>
                                <span class="status-badge st-<?= htmlspecialchars($r['resultado']) ?>">
                                    <?= etiquetaEstado($r['resultado']) ?>
                                </span>
                            </td>
                            <td class="cell-wrap">
                                <?= $r['observaciones'] ? htmlspecialchars($r['observaciones']) : '<span class="cell-muted">—</span>' ?>
                            </td>
                            <td><?= htmlspecialchars($r['rev_nombres'] . ' ' . $r['rev_apellidos']) ?></td>
                            <td><?= formatoFechaHora($r['revisada_en']) ?></td>
                            <td>
                                <a class="btn-mini" href="index.php?action=calidad_detalle&id=<?= (int) $r['id_encuesta'] ?>">Ver</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty-table">No hay revisiones con esos filtros.</td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <?= paginador($pagina, $total, $porPagina, $parametros) ?>

    </section>

    <footer class="dashboard-footer">
        ENCUESTAS360 © <?= date('Y') ?> · Sistema de gestión de encuestas
    </footer>

</main>

</body>
</html>
