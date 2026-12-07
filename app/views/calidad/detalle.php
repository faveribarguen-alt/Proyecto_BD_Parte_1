<?php $pendiente = ($encuesta['estado'] === 'visitada'); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Encuesta <?= htmlspecialchars($encuesta['radicado']) ?> | ENCUESTAS360</title>

    <link rel="stylesheet" href="assets/css/stylesVentanilla.css">
    <link rel="stylesheet" href="assets/css/stylesPanel.css">
    <link rel="stylesheet" href="assets/css/stylesCalidad.css">
</head>
<body>

<?php require __DIR__ . '/../layouts/menu.php'; ?>

<main class="ventanilla-main">

    <a href="index.php?action=calidad_historial" class="page-back">← Historial de revisiones</a>

    <header class="dashboard-header">
        <div>
            <span class="dashboard-label">DETALLE DE ENCUESTA</span>

            <h1><?= htmlspecialchars($encuesta['radicado']) ?></h1>

            <p>
                Estado actual:
                <span class="status-badge st-<?= htmlspecialchars($encuesta['estado']) ?>">
                    <?= etiquetaEstado($encuesta['estado']) ?>
                </span>
            </p>
        </div>

        <?php if ($pendiente): ?>
            <a href="index.php?action=revisar_encuesta&id=<?= (int) $encuesta['id_encuesta'] ?>"
               class="btn-primary">Revisar ahora</a>
        <?php endif; ?>
    </header>

    <section class="table-section">
        <div class="section-heading">
            <div>
                <h2>Datos de la solicitud</h2>
                <p>Información del ciudadano y de la visita.</p>
            </div>
        </div>

        <div class="detail-grid">
            <div class="detail-item"><span>Ciudadano</span><strong><?= htmlspecialchars($encuesta['nombres'] . ' ' . $encuesta['apellidos']) ?></strong></div>
            <div class="detail-item"><span>Teléfono</span><strong><?= htmlspecialchars($encuesta['telefono']) ?></strong></div>
            <div class="detail-item"><span>Barrio y comuna</span><strong><?= htmlspecialchars($encuesta['barrio'] . ' (' . $encuesta['comuna'] . ')') ?></strong></div>
            <div class="detail-item full"><span>Dirección</span><strong><?= htmlspecialchars($encuesta['direccion']) ?></strong></div>
            <div class="detail-item"><span>Encuestador</span><strong><?= htmlspecialchars($encuesta['enc_nombres'] . ' ' . $encuesta['enc_apellidos']) ?></strong></div>
            <div class="detail-item"><span>Fecha de visita</span><strong><?= formatoFechaHora($encuesta['fecha_visita']) ?></strong></div>
            <div class="detail-item"><span>Fecha límite</span><strong><?= formatoFecha($encuesta['fecha_limite']) ?></strong></div>
            <div class="detail-item full">
                <span>Observaciones del encuestador</span>
                <strong><?= $encuesta['observaciones'] ? htmlspecialchars($encuesta['observaciones']) : '<span class="cell-muted">Sin observaciones</span>' ?></strong>
            </div>
        </div>
    </section>

    <section class="table-section">
        <div class="section-heading">
            <div>
                <h2>Menores encuestados</h2>
                <p>Edad declarada frente a la calculada con la fecha de nacimiento.</p>
            </div>

            <span class="section-pill"><?= count($menores) ?> menor(es)</span>
        </div>

        <?php if (!empty($menores)): ?>
            <div class="table-responsive">
                <table class="requests-table">
                    <thead>
                        <tr><th>Nombre</th><th>Fecha de nacimiento</th><th>Edad declarada</th><th>Edad según fecha</th><th>Revisión</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($menores as $m): ?>
                            <?php $coincide = ($m['edad_calculada'] !== null && $m['edad_calculada'] === (int) $m['edad_declarada']); ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($m['nombre']) ?></strong></td>
                                <td><?= formatoFecha($m['fecha_nacimiento']) ?></td>
                                <td><?= (int) $m['edad_declarada'] ?></td>
                                <td><?= $m['edad_calculada'] === null ? '—' : (int) $m['edad_calculada'] ?></td>
                                <td>
                                    <span class="status-badge <?= $coincide ? 'status-success' : 'status-danger' ?>">
                                        <?= $coincide ? 'Coincide' : 'No coincide' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="cell-muted" style="margin:0;font-size:12px;">Esta encuesta no tiene menores registrados.</p>
        <?php endif; ?>
    </section>

    <?php if (!empty($alertas)): ?>
        <section class="alert-card danger">
            <div class="alert-icon">!</div>
            <div>
                <h3>Alertas automáticas</h3>
                <ul class="alert-list">
                    <?php foreach ($alertas as $a): ?>
                        <li><?= htmlspecialchars($a) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif; ?>

    <section class="table-section">
        <div class="section-heading">
            <div>
                <h2>Revisiones de esta encuesta</h2>
                <p>Quién la calificó y con qué observación.</p>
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
            <p class="cell-muted" style="margin:0;font-size:12px;">Todavía no tiene revisiones.</p>
        <?php endif; ?>
    </section>

    <footer class="dashboard-footer">
        ENCUESTAS360 © <?= date('Y') ?> · Sistema de gestión de encuestas
    </footer>

</main>

</body>
</html>
