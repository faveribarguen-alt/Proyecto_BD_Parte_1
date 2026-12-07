<?php
// Resumen para las tarjetas de arriba
$totalHojas = count($hojas ?? []);
$hojasEnCampo = 0;
$totalVisitas = 0;
$totalRealizadas = 0;

foreach (($hojas ?? []) as $h) {
    if ($h['estado'] === 'en_campo') {
        $hojasEnCampo++;
    }
    $totalVisitas += (int) $h['total'];
    $totalRealizadas += (int) $h['realizadas'];
}

$visitasPendientes = $totalVisitas - $totalRealizadas;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis hojas de ruta | ENCUESTAS360</title>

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

            <h1>Mis hojas de ruta</h1>

            <p>Consulta tus visitas asignadas y registra las encuestas.</p>
        </div>

        <div class="header-date">
            <span>FECHA DE HOY</span>
            <strong><?= date('d/m/Y') ?></strong>
        </div>
    </header>

    <?php mostrarMensaje(); ?>

    <section class="stats-grid">

        <article class="stat-card">
            <div class="stat-icon purple">▤</div>
            <div>
                <span>Hojas asignadas</span>
                <h2><?= $totalHojas ?></h2>
                <small>En total</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon green">➤</div>
            <div>
                <span>Hojas en campo</span>
                <h2><?= $hojasEnCampo ?></h2>
                <small>Listas para encuestar</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon lavender">✓</div>
            <div>
                <span>Encuestas realizadas</span>
                <h2><?= $totalRealizadas ?></h2>
                <small>De <?= $totalVisitas ?> visitas</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon orange">◷</div>
            <div>
                <span>Visitas pendientes</span>
                <h2><?= $visitasPendientes ?></h2>
                <small>Por registrar</small>
            </div>
        </article>

    </section>

    <section class="alert-card">
        <div class="alert-icon">!</div>

        <div>
            <h3>¿Cuándo puedo registrar encuestas?</h3>
            <p>
                Podrás registrar encuestas cuando ventanilla te entregue la hoja
                y esta quede en estado <strong>En campo</strong>.
            </p>
        </div>
    </section>

    <?php if (!empty($pendientes)): ?>
    <section class="table-section" style="margin-bottom: 23px;">

        <div class="section-heading">
            <div>
                <h2>Próximas visitas</h2>
                <p>Las que vencen primero, de tus hojas que ya están en campo.</p>
            </div>

            <span class="section-pill"><?= $visitasPendientes ?> por hacer</span>
        </div>

        <div class="table-responsive">

            <table class="requests-table">

                <thead>
                    <tr>
                        <th>Radicado</th>
                        <th>Ciudadano</th>
                        <th>Dirección</th>
                        <th>Plazo</th>
                        <th>Acción</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($pendientes as $v): ?>
                        <?php $dias = (int) $v['dias_restantes']; ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($v['radicado']) ?></strong></td>
                            <td><?= htmlspecialchars($v['nombres'] . ' ' . $v['apellidos']) ?></td>
                            <td>
                                <?= htmlspecialchars($v['direccion']) ?>
                                <small><?= htmlspecialchars($v['barrio']) ?></small>
                            </td>
                            <td>
                                <?php if ($dias < 0): ?>
                                    <span class="status-badge status-danger">Vencida hace <?= abs($dias) ?> d</span>
                                <?php elseif ($dias <= 3): ?>
                                    <span class="status-badge status-warning"><?= $dias === 0 ? 'Vence hoy' : 'Vence en ' . $dias . ' d' ?></span>
                                <?php else: ?>
                                    <span class="status-badge status-neutral"><?= $dias ?> d</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a class="btn-table" href="index.php?action=encuesta_nueva&id=<?= (int) $v['id_solicitud'] ?>">Registrar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>

        </div>

    </section>
    <?php endif; ?>

    <section class="table-section">

        <div class="section-heading">
            <div>
                <h2>Hojas de ruta asignadas</h2>
                <p>Abre una hoja para ver sus visitas.</p>
            </div>

            <span class="section-pill"><?= $totalHojas ?> hoja(s)</span>
        </div>

        <div class="table-responsive">

            <table class="requests-table">

                <thead>
                    <tr>
                        <th>N.º de hoja</th>
                        <th>Fecha de visita</th>
                        <th>Avance</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($hojas)): ?>

                    <?php foreach ($hojas as $h): ?>
                        <?php
                            $total = (int) $h['total'];
                            $hechas = (int) $h['realizadas'];
                            $porcentaje = $total > 0 ? round($hechas * 100 / $total) : 0;
                        ?>
                        <tr>
                            <td><strong>#<?= (int) $h['id_carga'] ?></strong></td>

                            <td>
                                <?= !empty($h['fecha_visita'])
                                    ? date('d/m/Y', strtotime($h['fecha_visita']))
                                    : 'Sin fecha' ?>
                            </td>

                            <td class="progress-cell">
                                <div class="progress-bar">
                                    <span style="width: <?= $porcentaje ?>%"></span>
                                </div>
                                <small><?= $hechas ?> de <?= $total ?> visitas</small>
                            </td>

                            <td>
                                <span class="status-badge st-<?= htmlspecialchars($h['estado']) ?>">
                                    <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $h['estado']))) ?>
                                </span>
                            </td>

                            <td>
                                <a class="delivery-view-btn"
                                   href="index.php?action=hoja_encuestador&id=<?= (int) $h['id_carga'] ?>">
                                    Abrir
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty-table">
                            Todavía no tienes hojas de ruta asignadas.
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
