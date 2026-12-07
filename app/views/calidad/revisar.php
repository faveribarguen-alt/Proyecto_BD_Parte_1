<?php
$formatoFecha = function ($valor) {
    return !empty($valor) ? date('d/m/Y', strtotime($valor)) : 'Sin fecha';
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revisar encuesta | ENCUESTAS360</title>

    <link rel="stylesheet" href="assets/css/stylesVentanilla.css">
    <link rel="stylesheet" href="assets/css/stylesPanel.css">
    <link rel="stylesheet" href="assets/css/stylesCalidad.css">
</head>
<body>

<?php require __DIR__ . '/../layouts/menu.php'; ?>

<main class="ventanilla-main">

    <a href="index.php?action=panel_calidad" class="page-back">← Encuestas por revisar</a>

    <header class="dashboard-header">
        <div>
            <span class="dashboard-label">REVISIÓN DE CALIDAD</span>

            <h1>Revisar encuesta</h1>

            <p>Valida los datos registrados y define el resultado de la revisión.</p>
        </div>

        <div class="header-date">
            <span>RADICADO</span>
            <strong><?= htmlspecialchars($encuesta['radicado']) ?></strong>
        </div>
    </header>

    <!-- DATOS DE LA SOLICITUD -->
    <section class="table-section">

        <div class="section-heading">
            <div>
                <h2>Datos de la solicitud</h2>
                <p>Información del ciudadano y de la visita.</p>
            </div>
        </div>

        <div class="detail-grid">

            <div class="detail-item">
                <span>Ciudadano</span>
                <strong><?= htmlspecialchars($encuesta['nombres'] . ' ' . $encuesta['apellidos']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Teléfono</span>
                <strong><?= htmlspecialchars($encuesta['telefono']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Barrio y comuna</span>
                <strong><?= htmlspecialchars($encuesta['barrio'] . ' (' . $encuesta['comuna'] . ')') ?></strong>
            </div>

            <div class="detail-item full">
                <span>Dirección</span>
                <strong><?= htmlspecialchars($encuesta['direccion']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Encuestador</span>
                <strong><?= htmlspecialchars($encuesta['enc_nombres'] . ' ' . $encuesta['enc_apellidos']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Fecha de visita</span>
                <strong><?= $formatoFecha($encuesta['fecha_visita']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Fecha límite</span>
                <strong><?= $formatoFecha($encuesta['fecha_limite']) ?></strong>
            </div>

            <div class="detail-item full">
                <span>Observaciones del encuestador</span>
                <strong>
                    <?= $encuesta['observaciones'] !== null && $encuesta['observaciones'] !== ''
                        ? htmlspecialchars($encuesta['observaciones'])
                        : '<span class="cell-muted">Sin observaciones</span>' ?>
                </strong>
            </div>

        </div>

    </section>

    <!-- MENORES -->
    <section class="table-section">

        <div class="section-heading">
            <div>
                <h2>Menores encuestados</h2>
                <p>Se compara la edad declarada con la calculada según la fecha de nacimiento.</p>
            </div>

            <span class="section-pill"><?= count($menores ?? []) ?> menor(es)</span>
        </div>

        <?php if (!empty($menores)): ?>

            <div class="table-responsive">

                <table class="requests-table">

                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Fecha de nacimiento</th>
                            <th>Edad declarada</th>
                            <th>Edad según fecha</th>
                            <th>Revisión</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($menores as $m): ?>
                            <?php $coincide = ($m['edad_calculada'] !== null && $m['edad_calculada'] === (int) $m['edad_declarada']); ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($m['nombre']) ?></strong></td>
                                <td><?= $formatoFecha($m['fecha_nacimiento']) ?></td>
                                <td><?= (int) $m['edad_declarada'] ?></td>
                                <td><?= $m['edad_calculada'] === null ? '—' : (int) $m['edad_calculada'] ?></td>
                                <td>
                                    <?php if ($coincide): ?>
                                        <span class="status-badge status-success">Coincide</span>
                                    <?php else: ?>
                                        <span class="status-badge status-danger">No coincide</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <p class="cell-muted" style="margin:0; font-size:12px;">
                Esta encuesta no tiene menores registrados.
            </p>

        <?php endif; ?>

    </section>

    <?php if (!empty($alertas)): ?>
        <section class="alert-card danger" style="margin-top: 23px;">
            <div class="alert-icon">!</div>

            <div>
                <h3>Alertas automáticas</h3>
                <ul style="margin: 6px 0 0; padding-left: 18px; color: #8E5560; font-size: 11px; line-height: 1.7;">
                    <?php foreach ($alertas as $a): ?>
                        <li><?= htmlspecialchars($a) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif; ?>

    <?php if (!empty($historial)): ?>
        <section class="table-section">

            <div class="section-heading">
                <div>
                    <h2>Revisiones anteriores</h2>
                    <p>Historial de esta encuesta.</p>
                </div>
            </div>

            <?php foreach ($historial as $h): ?>
                <div class="history-item">
                    <span class="status-badge status-neutral">
                        <?= htmlspecialchars(strtoupper($h['resultado'])) ?>
                    </span>

                    <div>
                        <p><?= htmlspecialchars($h['observaciones'] ?? '') ?: '<span class="cell-muted">Sin observaciones</span>' ?></p>
                        <small>
                            <?= htmlspecialchars($h['nombres'] . ' ' . $h['apellidos']) ?>
                            · <?= $formatoFecha($h['revisada_en']) ?>
                        </small>
                    </div>
                </div>
            <?php endforeach; ?>

        </section>
    <?php endif; ?>

    <?php if (!empty($errores)): ?>
        <div class="alerta-error" style="margin-top: 23px;">
            <strong>Revisa lo siguiente:</strong>
            <ul>
                <?php foreach ($errores as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- FORMULARIO DE REVISIÓN -->
    <form action="index.php?action=revision_guardar" method="POST" class="form-card">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="id_encuesta" value="<?= (int) $encuesta['id_encuesta'] ?>">

        <h2>Resultado de la revisión</h2>
        <p class="form-help">Elige el resultado. Las observaciones son obligatorias si no es apta o se devuelve.</p>

        <div class="review-options">

            <label class="option-card option-ok">
                <input type="radio" name="resultado" value="apto"
                       <?= $viejo['resultado'] === 'apto' ? 'checked' : '' ?> required>
                <span>
                    <strong>Apta</strong>
                    <small>La encuesta cumple con los criterios de calidad.</small>
                </span>
            </label>

            <label class="option-card option-bad">
                <input type="radio" name="resultado" value="no_apto"
                       <?= $viejo['resultado'] === 'no_apto' ? 'checked' : '' ?>>
                <span>
                    <strong>No apta</strong>
                    <small>La encuesta no es válida y se descarta.</small>
                </span>
            </label>

            <label class="option-card option-warn">
                <input type="radio" name="resultado" value="devuelta"
                       <?= $viejo['resultado'] === 'devuelta' ? 'checked' : '' ?>>
                <span>
                    <strong>Devolver al encuestador</strong>
                    <small>Se pide corregir o completar la información.</small>
                </span>
            </label>

        </div>

        <div class="form-group">
            <label for="observaciones">Observaciones</label>
            <textarea id="observaciones" name="observaciones" rows="3" maxlength="255"><?= htmlspecialchars($viejo['observaciones']) ?></textarea>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-submit">Guardar revisión</button>
            <a class="link-cancel" href="index.php?action=panel_calidad">Cancelar</a>
        </div>
    </form>

    <footer class="dashboard-footer">
        ENCUESTAS360 © <?= date('Y') ?> · Sistema de gestión de encuestas
    </footer>

</main>

</body>
</html>
