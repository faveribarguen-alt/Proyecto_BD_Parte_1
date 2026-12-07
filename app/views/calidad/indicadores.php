<?php
$total = (int) $totales['total'];
$pct = function ($n) use ($total) { return $total > 0 ? round($n * 100 / $total) : 0; };
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Indicadores de calidad | ENCUESTAS360</title>

    <link rel="stylesheet" href="assets/css/stylesVentanilla.css">
    <link rel="stylesheet" href="assets/css/stylesPanel.css">
    <link rel="stylesheet" href="assets/css/stylesDashboard.css">
    <link rel="stylesheet" href="assets/css/stylesCalidad.css">
</head>
<body>

<?php require __DIR__ . '/../layouts/menu.php'; ?>

<main class="ventanilla-main">

    <header class="dashboard-header">
        <div>
            <span class="dashboard-label">CONTROL DE CALIDAD</span>

            <h1>Indicadores</h1>

            <p>Cómo van los resultados de las revisiones y qué tan bien trabaja cada encuestador.</p>
        </div>

        <div class="header-date">
            <span>FECHA DE HOY</span>
            <strong><?= date('d/m/Y') ?></strong>
        </div>
    </header>

    <?php if ($conEdadIncorrecta > 0): ?>
        <section class="alert-card danger">
            <div class="alert-icon">!</div>
            <div>
                <h3>Edades que no coinciden</h3>
                <p>
                    <strong><?= $conEdadIncorrecta ?></strong> encuesta(s) pendiente(s) tienen menores cuya edad
                    no corresponde a la fecha de nacimiento.
                    <a href="index.php?action=panel_calidad" class="page-back" style="margin:0 0 0 6px;">Ir a revisar →</a>
                </p>
            </div>
        </section>
    <?php endif; ?>

    <section class="stats-grid">

        <article class="stat-card">
            <div class="stat-icon purple">▥</div>
            <div>
                <span>Revisiones realizadas</span>
                <h2><?= $total ?></h2>
                <small><?= $pendientes ?> pendiente(s) por revisar</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon green">✓</div>
            <div>
                <span>Aptas</span>
                <h2><?= $pct((int) $totales['aptas']) ?>%</h2>
                <small><?= (int) $totales['aptas'] ?> encuesta(s)</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon red">✕</div>
            <div>
                <span>No aptas</span>
                <h2><?= $pct((int) $totales['no_aptas']) ?>%</h2>
                <small><?= (int) $totales['no_aptas'] ?> encuesta(s)</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon orange">↩</div>
            <div>
                <span>Devueltas</span>
                <h2><?= $pct((int) $totales['devueltas']) ?>%</h2>
                <small><?= (int) $totales['devueltas'] ?> encuesta(s)</small>
            </div>
        </article>

    </section>

    <section class="charts-grid">

        <article class="chart-card">
            <h3>Resultado de las revisiones</h3>
            <p>Proporción de aptas, no aptas y devueltas.</p>
            <div class="chart-body">
                <?php if ($total > 0): ?>
                    <canvas id="grafico-resultados"></canvas>
                <?php else: ?>
                    <div class="empty-state"><span>◉</span>Aún no hay revisiones.</div>
                <?php endif; ?>
            </div>
        </article>

        <article class="chart-card">
            <h3>Revisiones de los últimos 14 días</h3>
            <p>Cuántas se calificaron cada día y con qué resultado.</p>
            <div class="chart-body">
                <canvas id="grafico-tendencia"></canvas>
            </div>
        </article>

    </section>

    <div class="split-grid" style="margin-top:23px;">

        <section class="table-section">
            <div class="section-heading">
                <div>
                    <h2>Calidad por encuestador</h2>
                    <p>Resultado de las revisiones que recibió cada uno.</p>
                </div>
            </div>

            <div class="table-responsive">
                <table class="requests-table">
                    <thead>
                        <tr><th>Encuestador</th><th>Revisiones</th><th>Resultado</th><th>Aprobación</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($porEncuestador)): ?>
                            <?php foreach ($porEncuestador as $e): ?>
                                <?php
                                    $t = (int) $e['total'];
                                    $ok = (int) $e['aptas'];
                                    $mal = (int) $e['no_aptas'];
                                    $dev = (int) $e['devueltas'];
                                    $tasa = $t > 0 ? round($ok * 100 / $t) : 0;
                                ?>
                                <tr>
                                    <td>
                                        <div class="person-cell">
                                            <div class="avatar-sm"><?= htmlspecialchars(strtoupper(mb_substr($e['nombres'], 0, 1))) ?></div>
                                            <strong><?= htmlspecialchars($e['nombres'] . ' ' . $e['apellidos']) ?></strong>
                                        </div>
                                    </td>
                                    <td><?= $t ?></td>
                                    <td style="min-width:150px;">
                                        <div class="stack-bar" title="Aptas <?= $ok ?> · No aptas <?= $mal ?> · Devueltas <?= $dev ?>">
                                            <span class="seg-ok" style="width:<?= $t ? $ok * 100 / $t : 0 ?>%"></span>
                                            <span class="seg-bad" style="width:<?= $t ? $mal * 100 / $t : 0 ?>%"></span>
                                            <span class="seg-warn" style="width:<?= $t ? $dev * 100 / $t : 0 ?>%"></span>
                                        </div>
                                        <span class="rate-label"><?= $ok ?> aptas · <?= $mal ?> no aptas · <?= $dev ?> devueltas</span>
                                    </td>
                                    <td>
                                        <span class="status-badge <?= $tasa >= 80 ? 'status-success' : ($tasa >= 50 ? 'status-warning' : 'status-danger') ?>">
                                            <?= $tasa ?>%
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="empty-table">Todavía no hay revisiones.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="table-section">
            <div class="section-heading">
                <div>
                    <h2>Revisiones por analista</h2>
                    <p>Quién ha calificado más encuestas.</p>
                </div>
            </div>

            <?php if (!empty($revisores)): ?>
                <ul class="timeline">
                    <?php foreach ($revisores as $r): ?>
                        <li>
                            <strong><?= htmlspecialchars($r['nombres'] . ' ' . $r['apellidos']) ?></strong>
                            <small><?= (int) $r['total'] ?> revisión(es)</small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state"><span>◉</span>Sin datos todavía.</div>
            <?php endif; ?>
        </section>

    </div>

    <footer class="dashboard-footer">
        ENCUESTAS360 © <?= date('Y') ?> · Sistema de gestión de encuestas
    </footer>

</main>

<script>
    window.CALIDAD = <?= json_encode([
        'totales' => [
            'aptas'    => (int) $totales['aptas'],
            'no_aptas' => (int) $totales['no_aptas'],
            'devueltas'=> (int) $totales['devueltas']
        ],
        'dias' => $porDia
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="assets/js/calidad-indicadores.js"></script>

</body>
</html>
