<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis encuestas | ENCUESTAS360</title>

    <link rel="stylesheet" href="assets/css/stylesVentanilla.css">
    <link rel="stylesheet" href="assets/css/stylesPanel.css">
    <link rel="stylesheet" href="assets/css/stylesEncuestador.css">
</head>
<body>

<?php require __DIR__ . '/../layouts/menu.php'; ?>

<main class="ventanilla-main">

    <header class="dashboard-header">
        <div>
            <span class="dashboard-label">PANEL DE CAMPO</span>

            <h1>Mis encuestas</h1>

            <p>Las encuestas que has registrado y cómo las calificó el equipo de calidad.</p>
        </div>

        <div class="header-date">
            <span>TU APROBACIÓN</span>
            <strong><?= $tasa === null ? '—' : $tasa . '%' ?></strong>
        </div>
    </header>

    <?php mostrarMensaje(); ?>

    <?php if ((int) $resumen['devueltas'] > 0): ?>
        <section class="alert-card danger">
            <div class="alert-icon">↩</div>
            <div>
                <h3>Tienes encuestas devueltas</h3>
                <p>
                    Calidad devolvió <strong><?= (int) $resumen['devueltas'] ?></strong> encuesta(s).
                    Abre cada una para leer el motivo.
                </p>
            </div>
        </section>
    <?php endif; ?>

    <section class="stats-grid">

        <article class="stat-card">
            <div class="stat-icon purple">✎</div>
            <div>
                <span>Encuestas registradas</span>
                <h2><?= (int) $resumen['total'] ?></h2>
                <small>En total</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon blue">◷</div>
            <div>
                <span>En revisión</span>
                <h2><?= (int) $resumen['en_revision'] ?></h2>
                <small>Esperando a calidad</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon green">✓</div>
            <div>
                <span>Aptas</span>
                <h2><?= (int) $resumen['aptas'] ?></h2>
                <small>Aprobadas</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon orange">↩</div>
            <div>
                <span>No aptas o devueltas</span>
                <h2><?= (int) $resumen['no_aptas'] + (int) $resumen['devueltas'] ?></h2>
                <small>Para mejorar</small>
            </div>
        </article>

    </section>

    <section class="filter-card">
        <form method="GET" action="index.php" class="filter-form">
            <input type="hidden" name="action" value="encuestador_encuestas">

            <div class="form-group field-wide">
                <label for="q">Buscar</label>
                <input type="text" id="q" name="q" placeholder="Radicado o ciudadano"
                       value="<?= htmlspecialchars($texto) ?>">
            </div>

            <div class="form-group">
                <label for="estado">Estado</label>
                <select id="estado" name="estado">
                    <option value="">Todos</option>
                    <option value="visitada" <?= $estado === 'visitada' ? 'selected' : '' ?>>En revisión</option>
                    <option value="apto" <?= $estado === 'apto' ? 'selected' : '' ?>>Aptas</option>
                    <option value="no_apto" <?= $estado === 'no_apto' ? 'selected' : '' ?>>No aptas</option>
                    <option value="devuelta" <?= $estado === 'devuelta' ? 'selected' : '' ?>>Devueltas</option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-filter">Buscar</button>
                <a href="index.php?action=encuestador_encuestas" class="btn-clear">Limpiar</a>
            </div>
        </form>
    </section>

    <section class="table-section">

        <div class="section-heading">
            <div>
                <h2>Encuestas registradas</h2>
                <p>Las más recientes primero.</p>
            </div>

            <span class="section-pill"><?= count($encuestas) ?> resultado(s)</span>
        </div>

        <div class="table-responsive">

            <table class="requests-table">

                <thead>
                    <tr>
                        <th>Radicado</th>
                        <th>Ciudadano</th>
                        <th>Visita</th>
                        <th>Menores</th>
                        <th>Estado</th>
                        <th>Respuesta de calidad</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($encuestas)): ?>

                    <?php foreach ($encuestas as $e): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($e['radicado']) ?></strong></td>
                            <td>
                                <?= htmlspecialchars($e['nombres'] . ' ' . $e['apellidos']) ?>
                                <small><?= htmlspecialchars($e['barrio'] . ' · ' . $e['comuna']) ?></small>
                            </td>
                            <td><?= formatoFechaHora($e['fecha_visita']) ?></td>
                            <td><?= (int) $e['menores'] ?></td>
                            <td>
                                <span class="status-badge st-<?= htmlspecialchars($e['estado']) ?>">
                                    <?= $e['estado'] === 'visitada' ? 'En revisión' : etiquetaEstado($e['estado']) ?>
                                </span>
                            </td>
                            <td class="cell-wrap">
                                <?= $e['observacion_calidad'] ? htmlspecialchars($e['observacion_calidad']) : '<span class="cell-muted">—</span>' ?>
                            </td>
                            <td>
                                <a class="btn-mini" href="index.php?action=encuesta_ver&id=<?= (int) $e['id_encuesta'] ?>">Ver</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty-table">
                            <?= ($estado !== '' || $texto !== '') ? 'No hay encuestas con esos filtros.' : 'Todavía no has registrado encuestas.' ?>
                        </td>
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
