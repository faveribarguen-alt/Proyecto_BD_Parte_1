<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | ENCUESTAS360</title>

    <link rel="stylesheet" href="assets/css/stylesVentanilla.css">
    <link rel="stylesheet" href="assets/css/stylesPanel.css">
    <link rel="stylesheet" href="assets/css/stylesDashboard.css">
</head>
<body>

<?php require __DIR__ . '/../layouts/menu.php'; ?>

<main class="ventanilla-main">

    <header class="dashboard-header">
        <div>
            <span class="dashboard-label">PANEL DE ADMINISTRACIÓN</span>

            <h1>Dashboard</h1>

            <p>Resumen general de solicitudes y actividad del sistema.</p>
        </div>

        <div class="header-date">
            <span>FECHA DE HOY</span>
            <strong><?= date('d/m/Y') ?></strong>
        </div>
    </header>

    <?php if ((int) $totales['vencidas'] > 0): ?>
        <section class="alert-card danger">
            <div class="alert-icon">!</div>

            <div>
                <h3>Solicitudes vencidas</h3>
                <p>
                    Hay <strong><?= (int) $totales['vencidas'] ?></strong>
                    solicitudes con la fecha límite vencida.
                    Revisa la tabla de alertas para darles seguimiento.
                </p>
            </div>
        </section>
    <?php endif; ?>

    <!-- Indicadores principales -->
    <section class="stats-grid">

        <article class="stat-card">
            <div class="stat-icon purple">▤</div>
            <div>
                <span>Solicitudes en total</span>
                <h2><?= (int) $totales['total'] ?></h2>
                <small>Registradas en el sistema</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon orange">◷</div>
            <div>
                <span>Pendientes de asignar</span>
                <h2><?= (int) $totales['pendientes'] ?></h2>
                <small>Requieren asignación</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon red">!</div>
            <div>
                <span>Solicitudes vencidas</span>
                <h2><?= (int) $totales['vencidas'] ?></h2>
                <small>Requieren seguimiento</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon green">➤</div>
            <div>
                <span>Hojas de ruta en campo</span>
                <h2><?= (int) $totales['en_campo'] ?></h2>
                <small>En proceso de atención</small>
            </div>
        </article>

    </section>

    <section class="stats-grid cols-3">

        <article class="stat-card">
            <div class="stat-icon green">✓</div>
            <div>
                <span>Encuestas finalizadas</span>
                <h2><?= (int) $totales['finalizadas'] ?></h2>
                <small>Aptas y no aptas</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon lavender">▦</div>
            <div>
                <span>Hojas de ruta programadas</span>
                <h2><?= (int) $totales['programadas'] ?></h2>
                <small>Pendientes de entrega</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon orange">↩</div>
            <div>
                <span>Solicitudes devueltas</span>
                <h2><?= (int) $totales['devueltas'] ?></h2>
                <small>Devueltas por calidad</small>
            </div>
        </article>

    </section>

    <!-- Alertas prioritarias -->
    <section class="table-section">

        <div class="section-heading">
            <div>
                <h2>Alertas prioritarias</h2>
                <p>Solicitudes que requieren atención inmediata.</p>
            </div>

            <span class="section-pill">
                <?= count($alertas) ?> alertas
            </span>
        </div>

        <div class="table-responsive">

            <table class="requests-table">

                <thead>
                    <tr>
                        <th>Radicado</th>
                        <th>Estado</th>
                        <th>Fecha límite</th>
                        <th>Situación</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($alertas)): ?>

                    <?php foreach ($alertas as $alerta): ?>
                        <?php $dias = (int) $alerta['dias_restantes']; ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($alerta['radicado']) ?></strong>
                            </td>

                            <td>
                                <span class="status-badge st-<?= htmlspecialchars($alerta['estado']) ?>">
                                    <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $alerta['estado']))) ?>
                                </span>
                            </td>

                            <td>
                                <?= date('d/m/Y', strtotime($alerta['fecha_limite'])) ?>
                            </td>

                            <td>
                                <?php if ($dias < 0): ?>
                                    <span class="status-badge status-danger">
                                        Vencida hace <?= abs($dias) ?> días
                                    </span>
                                <?php elseif ($dias === 0): ?>
                                    <span class="status-badge status-warning">
                                        Vence hoy
                                    </span>
                                <?php else: ?>
                                    <span class="status-badge status-success">
                                        Vence en <?= $dias ?> días
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="empty-table">
                            ✓ No hay solicitudes vencidas ni próximas a vencer.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- Rendimiento y actividad -->
    <div class="split-grid" style="margin-top: 23px;">

        <section class="table-section">

            <div class="section-heading">
                <div>
                    <h2>Rendimiento de encuestadores</h2>
                    <p>Encuestas hechas y cómo las calificó calidad.</p>
                </div>

                <a class="btn-mini" href="index.php?action=admin_usuarios&rol=3">Ver equipo</a>
            </div>

            <div class="table-responsive">

                <table class="requests-table">

                    <thead>
                        <tr>
                            <th>Encuestador</th>
                            <th>Hojas</th>
                            <th>Encuestas</th>
                            <th>Resultado</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (!empty($rendimiento)): ?>

                        <?php foreach ($rendimiento as $r): ?>
                            <?php
                                $hechas = (int) $r['encuestas'];
                                $ok = (int) $r['aptas'];
                                $mal = (int) $r['rechazadas'];
                                $enRevision = max(0, $hechas - $ok - $mal);
                                $pct = fn($n) => $hechas > 0 ? round($n * 100 / $hechas, 1) : 0;
                            ?>
                            <tr>
                                <td>
                                    <div class="person-cell">
                                        <div class="avatar-sm"><?= htmlspecialchars(strtoupper(mb_substr($r['nombres'], 0, 1))) ?></div>
                                        <strong><?= htmlspecialchars($r['nombres'] . ' ' . $r['apellidos']) ?></strong>
                                    </div>
                                </td>
                                <td><?= (int) $r['hojas'] ?></td>
                                <td><?= $hechas ?></td>
                                <td style="min-width:160px;">
                                    <div class="stack-bar" title="Aptas: <?= $ok ?> · Rechazadas: <?= $mal ?> · En revisión: <?= $enRevision ?>">
                                        <span class="seg-ok" style="width: <?= $pct($ok) ?>%"></span>
                                        <span class="seg-bad" style="width: <?= $pct($mal) ?>%"></span>
                                    </div>
                                    <span class="rate-label">
                                        <?= $ok ?> aptas · <?= $mal ?> no aptas/devueltas · <?= $enRevision ?> en revisión
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty-table">Todavía no hay actividad de encuestadores.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <section class="table-section">

            <div class="section-heading">
                <div>
                    <h2>Actividad reciente</h2>
                    <p>Últimos cambios de estado.</p>
                </div>
            </div>

            <?php if (!empty($actividad)): ?>
                <ul class="timeline">
                    <?php foreach ($actividad as $a): ?>
                        <li>
                            <strong>
                                <a href="index.php?action=admin_solicitud_ver&id=<?= (int) $a['id_solicitud'] ?>"
                                   style="color:inherit;text-decoration:none;">
                                    <?= htmlspecialchars($a['radicado']) ?>
                                </a>
                                → <?= etiquetaEstado($a['estado']) ?>
                            </strong>
                            <small>
                                <?= formatoFechaHora($a['cambiado_en']) ?> ·
                                <?= htmlspecialchars($a['nombres'] . ' ' . $a['apellidos']) ?>
                                (<?= htmlspecialchars($a['rol']) ?>)
                            </small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state"><span>◷</span>Aún no hay movimientos.</div>
            <?php endif; ?>

        </section>

    </div>

    <!-- Gráficos estadísticos -->
    <section class="charts-grid" style="margin-top: 23px;">

        <article class="chart-card">
            <h3>Solicitudes por estado</h3>
            <p>Distribución actual de todas las solicitudes.</p>
            <div class="chart-body">
                <canvas id="grafico-estado"></canvas>
            </div>
        </article>

        <article class="chart-card">
            <h3>Solicitudes por comuna</h3>
            <p>Comunas con más solicitudes registradas.</p>
            <div class="chart-body">
                <canvas id="grafico-comuna"></canvas>
            </div>
        </article>

        <article class="chart-card wide">
            <h3>Solicitudes de los últimos 7 días</h3>
            <p>Radicaciones diarias, incluido el día de hoy.</p>
            <div class="chart-body">
                <canvas id="grafico-dias"></canvas>
            </div>
        </article>

    </section>

    <footer class="dashboard-footer">
        ENCUESTAS360 © <?= date('Y') ?> · Sistema de gestión de encuestas
    </footer>

</main>

<script>
    window.DASHBOARD = <?= json_encode([
        'estados' => $porEstado,
        'comunas' => $porComuna,
        'dias'    => $ultimosSieteDias
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="assets/js/dashboard.js"></script>

</body>
</html>
