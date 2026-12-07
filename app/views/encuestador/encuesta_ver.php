<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Encuesta <?= htmlspecialchars($encuesta['radicado']) ?> | ENCUESTAS360</title>

    <link rel="stylesheet" href="assets/css/stylesVentanilla.css">
    <link rel="stylesheet" href="assets/css/stylesPanel.css">
    <link rel="stylesheet" href="assets/css/stylesEncuestador.css">
</head>
<body>

<?php require __DIR__ . '/../layouts/menu.php'; ?>

<main class="ventanilla-main">

    <a href="index.php?action=encuestador_encuestas" class="page-back">← Mis encuestas</a>

    <header class="dashboard-header">
        <div>
            <span class="dashboard-label">ENCUESTA REGISTRADA</span>

            <h1><?= htmlspecialchars($encuesta['radicado']) ?></h1>

            <p>
                Estado:
                <span class="status-badge st-<?= htmlspecialchars($encuesta['estado']) ?>">
                    <?= $encuesta['estado'] === 'visitada' ? 'En revisión de calidad' : etiquetaEstado($encuesta['estado']) ?>
                </span>
            </p>
        </div>

        <div class="header-date">
            <span>VISITA</span>
            <strong><?= formatoFecha($encuesta['fecha_visita']) ?></strong>
        </div>
    </header>

    <?php if ($encuesta['estado'] === 'devuelta'): ?>
        <section class="alert-card danger">
            <div class="alert-icon">↩</div>
            <div>
                <h3>Calidad devolvió esta encuesta</h3>
                <p>
                    <?= !empty($historial[0]['observaciones'])
                        ? htmlspecialchars($historial[0]['observaciones'])
                        : 'Revisa los datos y consulta con calidad.' ?>
                </p>
            </div>
        </section>
    <?php endif; ?>

    <section class="table-section">
        <div class="section-heading">
            <div>
                <h2>Datos de la visita</h2>
                <p>Lo que registraste.</p>
            </div>

            <?php if ($encuesta['id_carga']): ?>
                <a class="btn-mini" href="index.php?action=hoja_encuestador&id=<?= (int) $encuesta['id_carga'] ?>">Ver hoja #<?= (int) $encuesta['id_carga'] ?></a>
            <?php endif; ?>
        </div>

        <div class="detail-grid">
            <div class="detail-item"><span>Ciudadano</span><strong><?= htmlspecialchars($encuesta['nombres'] . ' ' . $encuesta['apellidos']) ?></strong></div>
            <div class="detail-item"><span>Teléfono</span><strong><?= htmlspecialchars($encuesta['telefono']) ?></strong></div>
            <div class="detail-item"><span>Barrio y comuna</span><strong><?= htmlspecialchars($encuesta['barrio'] . ' (' . $encuesta['comuna'] . ')') ?></strong></div>
            <div class="detail-item full"><span>Dirección</span><strong><?= htmlspecialchars($encuesta['direccion']) ?></strong></div>
            <div class="detail-item"><span>Fecha y hora de la visita</span><strong><?= formatoFechaHora($encuesta['fecha_visita']) ?></strong></div>
            <div class="detail-item full">
                <span>Tus observaciones</span>
                <strong><?= $encuesta['observaciones'] ? htmlspecialchars($encuesta['observaciones']) : '<span class="cell-muted">Sin observaciones</span>' ?></strong>
            </div>
        </div>
    </section>

    <section class="table-section">
        <div class="section-heading">
            <div>
                <h2>Menores encuestados</h2>
                <p>Los registrados en esta visita.</p>
            </div>

            <span class="section-pill"><?= count($menores) ?> menor(es)</span>
        </div>

        <?php if (!empty($menores)): ?>
            <div class="table-responsive">
                <table class="requests-table">
                    <thead><tr><th>Nombre</th><th>Fecha de nacimiento</th><th>Edad</th></tr></thead>
                    <tbody>
                        <?php foreach ($menores as $m): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($m['nombre']) ?></strong></td>
                                <td><?= formatoFecha($m['fecha_nacimiento']) ?></td>
                                <td><?= (int) $m['edad_declarada'] ?> años</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="cell-muted" style="margin:0;font-size:12px;">No registraste menores en esta visita.</p>
        <?php endif; ?>
    </section>

    <section class="table-section">
        <div class="section-heading">
            <div>
                <h2>Respuesta de calidad</h2>
                <p>Cómo calificó el equipo de calidad esta encuesta.</p>
            </div>
        </div>

        <?php if (!empty($historial)): ?>
            <?php foreach ($historial as $h): ?>
                <div class="history-item">
                    <span class="status-badge st-<?= htmlspecialchars($h['resultado']) ?>"><?= etiquetaEstado($h['resultado']) ?></span>
                    <div>
                        <p><?= $h['observaciones'] ? htmlspecialchars($h['observaciones']) : '<span class="cell-muted">Sin observaciones</span>' ?></p>
                        <small><?= htmlspecialchars($h['nombres'] . ' ' . $h['apellidos']) ?> · <?= formatoFechaHora($h['revisada_en']) ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state"><span>◷</span>Calidad todavía no ha revisado esta encuesta.</div>
        <?php endif; ?>
    </section>

    <footer class="dashboard-footer">
        ENCUESTAS360 © <?= date('Y') ?> · Sistema de gestión de encuestas
    </footer>

</main>

</body>
</html>
