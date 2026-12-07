<?php
$totalVisitas = count($visitas ?? []);
$registradas = 0;

foreach (($visitas ?? []) as $v) {
    if (!empty($v['id_encuesta'])) {
        $registradas++;
    }
}

$pendientes = $totalVisitas - $registradas;

$formatoFecha = function ($valor) {
    return !empty($valor) ? date('d/m/Y', strtotime($valor)) : 'Sin fecha';
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoja de ruta #<?= (int) $hoja['id_carga'] ?> | ENCUESTAS360</title>

    <link rel="stylesheet" href="assets/css/stylesVentanilla.css">
    <link rel="stylesheet" href="assets/css/stylesPanel.css">
    <link rel="stylesheet" href="assets/css/stylesEncuestador.css">
</head>
<body>

<?php require __DIR__ . '/../layouts/menu.php'; ?>

<main class="ventanilla-main">

    <a href="index.php?action=panel_encuestador" class="page-back">← Mis hojas de ruta</a>

    <header class="dashboard-header">
        <div>
            <span class="dashboard-label">HOJA DE RUTA</span>

            <h1>Hoja de ruta #<?= (int) $hoja['id_carga'] ?></h1>

            <p>
                Estado:
                <span class="status-badge st-<?= htmlspecialchars($hoja['estado']) ?>">
                    <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $hoja['estado']))) ?>
                </span>
            </p>
        </div>

        <div class="header-date">
            <span>FECHA DE VISITA</span>
            <strong><?= $formatoFecha($hoja['fecha_visita']) ?></strong>
        </div>
    </header>

    <?php mostrarMensaje(); ?>

    <?php if ($hoja['estado'] === 'programada'): ?>
        <section class="alert-card">
            <div class="alert-icon">!</div>

            <div>
                <h3>Hoja todavía no entregada</h3>
                <p>
                    Ventanilla aún no te ha entregado esta hoja.
                    Cuando lo haga, podrás registrar las encuestas.
                </p>
            </div>
        </section>
    <?php endif; ?>

    <section class="stats-grid cols-3">

        <article class="stat-card">
            <div class="stat-icon purple">▤</div>
            <div>
                <span>Visitas de la hoja</span>
                <h2><?= $totalVisitas ?></h2>
                <small>Solicitudes asignadas</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon green">✓</div>
            <div>
                <span>Encuestas registradas</span>
                <h2><?= $registradas ?></h2>
                <small>Ya completadas</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon orange">◷</div>
            <div>
                <span>Por registrar</span>
                <h2><?= $pendientes ?></h2>
                <small>Visitas pendientes</small>
            </div>
        </article>

    </section>

    <section class="table-section">

        <div class="section-heading">
            <div>
                <h2>Visitas de la hoja</h2>
                <p>Registra la encuesta de cada visita realizada.</p>
            </div>

            <span class="section-pill"><?= $totalVisitas ?> visita(s)</span>
        </div>

        <div class="table-responsive">

            <table class="requests-table">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Radicado</th>
                        <th>Ciudadano</th>
                        <th>Teléfono</th>
                        <th>Dirección</th>
                        <th>Ubicación</th>
                        <th>Vence</th>
                        <th>Encuesta</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($visitas)): ?>

                    <?php foreach ($visitas as $i => $v): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>

                            <td><strong><?= htmlspecialchars($v['radicado']) ?></strong></td>

                            <td><?= htmlspecialchars($v['nombres'] . ' ' . $v['apellidos']) ?></td>

                            <td><?= htmlspecialchars($v['telefono']) ?></td>

                            <td><?= htmlspecialchars($v['direccion']) ?></td>

                            <td>
                                <?= htmlspecialchars($v['barrio']) ?>
                                <small><?= htmlspecialchars($v['comuna']) ?></small>
                            </td>

                            <td><?= $formatoFecha($v['fecha_limite']) ?></td>

                            <td>
                                <?php if ($v['id_encuesta']): ?>
                                    <span class="status-badge status-success">Registrada</span>
                                <?php elseif ($hoja['estado'] === 'en_campo' && $v['estado'] === 'asignada'): ?>
                                    <a class="btn-table"
                                       href="index.php?action=encuesta_nueva&id=<?= (int) $v['id_solicitud'] ?>">
                                        Registrar
                                    </a>
                                <?php else: ?>
                                    <span class="cell-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty-table">
                            Esta hoja no tiene visitas asignadas.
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
