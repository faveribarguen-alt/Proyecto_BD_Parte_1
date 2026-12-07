<?php
$abierta = in_array($solicitud['estado'], ['radicada', 'asignada', 'visitada', 'en_revision', 'devuelta'], true);
$dias = (int) $solicitud['dias_restantes'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($solicitud['radicado']) ?> | ENCUESTAS360</title>

    <link rel="stylesheet" href="assets/css/stylesVentanilla.css">
    <link rel="stylesheet" href="assets/css/stylesPanel.css">
</head>
<body>

<?php require __DIR__ . '/../layouts/menu.php'; ?>

<main class="ventanilla-main">

    <a href="index.php?action=admin_solicitudes" class="page-back">← Solicitudes</a>

    <header class="dashboard-header">
        <div>
            <span class="dashboard-label">DETALLE DE SOLICITUD</span>

            <h1><?= htmlspecialchars($solicitud['radicado']) ?></h1>

            <p>
                <span class="status-badge st-<?= htmlspecialchars($solicitud['estado']) ?>">
                    <?= etiquetaEstado($solicitud['estado']) ?>
                </span>
                <?php if ($abierta && $dias < 0): ?>
                    <span class="status-badge status-danger">Vencida hace <?= abs($dias) ?> días</span>
                <?php elseif ($abierta): ?>
                    <span class="status-badge status-neutral"><?= $dias === 0 ? 'Vence hoy' : 'Vence en ' . $dias . ' días' ?></span>
                <?php endif; ?>
            </p>
        </div>

        <div class="header-date">
            <span>FECHA LÍMITE</span>
            <strong><?= formatoFecha($solicitud['fecha_limite']) ?></strong>
        </div>
    </header>

    <div class="split-grid">

        <div class="stack-gap">

            <section class="table-section">
                <div class="section-heading">
                    <div>
                        <h2>Solicitante</h2>
                        <p>Datos registrados en ventanilla.</p>
                    </div>
                </div>

                <div class="detail-grid">
                    <div class="detail-item">
                        <span>Nombre</span>
                        <strong><?= htmlspecialchars($solicitud['nombres'] . ' ' . $solicitud['apellidos']) ?></strong>
                    </div>
                    <div class="detail-item">
                        <span>Documento</span>
                        <strong><?= htmlspecialchars($solicitud['tipo_documento'] . ' ' . $solicitud['numero_documento']) ?></strong>
                    </div>
                    <div class="detail-item">
                        <span>Teléfono</span>
                        <strong><?= htmlspecialchars($solicitud['telefono']) ?></strong>
                    </div>
                    <div class="detail-item">
                        <span>Correo</span>
                        <strong><?= htmlspecialchars($solicitud['correo'] ?: 'No registrado') ?></strong>
                    </div>
                    <div class="detail-item">
                        <span>Barrio y comuna</span>
                        <strong><?= htmlspecialchars($solicitud['barrio'] . ' (' . $solicitud['comuna'] . ', ' . $solicitud['zona'] . ')') ?></strong>
                    </div>
                    <div class="detail-item">
                        <span>Dirección</span>
                        <strong><?= htmlspecialchars($solicitud['direccion']) ?></strong>
                    </div>
                    <?php if ($solicitud['latitud'] !== null): ?>
                        <div class="detail-item full">
                            <span>Ubicación</span>
                            <strong>
                                <a class="page-back" style="margin:0" target="_blank" rel="noopener"
                                   href="https://www.google.com/maps?q=<?= urlencode($solicitud['latitud'] . ',' . $solicitud['longitud']) ?>">
                                    Ver en el mapa ↗
                                </a>
                            </strong>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="table-section">
                <div class="section-heading">
                    <div>
                        <h2>Radicación y visita</h2>
                        <p>Dónde se registró y quién la atiende.</p>
                    </div>
                </div>

                <div class="detail-grid">
                    <div class="detail-item">
                        <span>Radicada el</span>
                        <strong><?= formatoFechaHora($solicitud['fecha_radicacion']) ?></strong>
                    </div>
                    <div class="detail-item">
                        <span>Punto de radicación</span>
                        <strong><?= htmlspecialchars($solicitud['punto']) ?></strong>
                    </div>
                    <div class="detail-item">
                        <span>Radicada por</span>
                        <strong><?= htmlspecialchars($solicitud['radicada_por']) ?></strong>
                    </div>
                    <div class="detail-item">
                        <span>Punto asignado</span>
                        <strong><?= htmlspecialchars($solicitud['punto_asignado'] ?? 'Sin asignar') ?></strong>
                    </div>
                    <div class="detail-item">
                        <span>Hoja de ruta</span>
                        <strong>
                            <?php if ($solicitud['id_carga']): ?>
                                #<?= (int) $solicitud['id_carga'] ?> · <?= etiquetaEstado($solicitud['estado_carga']) ?>
                            <?php else: ?>
                                Sin hoja de ruta
                            <?php endif; ?>
                        </strong>
                    </div>
                    <div class="detail-item">
                        <span>Encuestador</span>
                        <strong><?= htmlspecialchars($solicitud['encuestador'] ?? 'Sin asignar') ?></strong>
                    </div>
                    <?php if ($solicitud['fecha_programada']): ?>
                        <div class="detail-item">
                            <span>Visita programada</span>
                            <strong><?= formatoFecha($solicitud['fecha_programada']) ?></strong>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <?php if ($encuesta): ?>
                <section class="table-section">
                    <div class="section-heading">
                        <div>
                            <h2>Encuesta realizada</h2>
                            <p>Registrada por <?= htmlspecialchars($encuesta['encuestador']) ?> el <?= formatoFechaHora($encuesta['fecha_visita']) ?>.</p>
                        </div>

                        <span class="section-pill"><?= count($menores) ?> menor(es)</span>
                    </div>

                    <?php if (!empty($menores)): ?>
                        <div class="table-responsive">
                            <table class="requests-table">
                                <thead>
                                    <tr><th>Nombre</th><th>Fecha de nacimiento</th><th>Edad declarada</th></tr>
                                </thead>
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
                    <?php endif; ?>

                    <p class="form-help" style="margin:16px 0 0;">
                        <strong>Observaciones:</strong>
                        <?= htmlspecialchars($encuesta['observaciones'] ?: 'Sin observaciones.') ?>
                    </p>
                </section>
            <?php endif; ?>

            <?php if (!empty($revisiones)): ?>
                <section class="table-section">
                    <div class="section-heading">
                        <div>
                            <h2>Revisiones de calidad</h2>
                            <p>Resultado de cada revisión.</p>
                        </div>
                    </div>

                    <?php foreach ($revisiones as $r): ?>
                        <div class="history-item">
                            <span class="status-badge st-<?= htmlspecialchars($r['resultado']) ?>">
                                <?= etiquetaEstado($r['resultado']) ?>
                            </span>
                            <div>
                                <p><?= htmlspecialchars($r['observaciones'] ?: 'Sin observaciones') ?></p>
                                <small><?= htmlspecialchars($r['revisor']) ?> · <?= formatoFechaHora($r['revisada_en']) ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>

        </div>

        <section class="table-section">
            <div class="section-heading">
                <div>
                    <h2>Historial de estados</h2>
                    <p>Cada cambio y quién lo hizo.</p>
                </div>
            </div>

            <ul class="timeline">
                <li>
                    <strong>Radicada</strong>
                    <small><?= formatoFechaHora($solicitud['fecha_radicacion']) ?> · <?= htmlspecialchars($solicitud['radicada_por']) ?></small>
                </li>
                <?php foreach ($historial as $h): ?>
                    <li>
                        <strong><?= etiquetaEstado($h['estado']) ?></strong>
                        <small>
                            <?= formatoFechaHora($h['cambiado_en']) ?> ·
                            <?= htmlspecialchars($h['nombres'] . ' ' . $h['apellidos']) ?>
                            (<?= htmlspecialchars($h['rol']) ?>)
                        </small>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

    </div>

    <footer class="dashboard-footer">
        ENCUESTAS360 © <?= date('Y') ?> · Sistema de gestión de encuestas
    </footer>

</main>

</body>
</html>
