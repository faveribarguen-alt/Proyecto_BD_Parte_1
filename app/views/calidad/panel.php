<?php
// Resumen para las tarjetas de arriba
$totalPendientes = count($pendientes ?? []);
$vencidas = 0;

foreach (($pendientes ?? []) as $p) {
    $limite = new DateTime($p['fecha_limite']);
    if ((int) $hoy->diff($limite)->format('%r%a') < 0) {
        $vencidas++;
    }
}

$proximas = 0;
foreach (($pendientes ?? []) as $p) {
    $d = (int) $hoy->diff(new DateTime($p['fecha_limite']))->format('%r%a');
    if ($d >= 0 && $d <= 3) {
        $proximas++;
    }
}
$aldia = $totalPendientes - $vencidas - $proximas;

$aptas = 0;
$noAptas = 0;
$devueltas = 0;

foreach (($recientes ?? []) as $r) {
    if ($r['resultado'] === 'apto') {
        $aptas++;
    } elseif ($r['resultado'] === 'no_apto') {
        $noAptas++;
    } else {
        $devueltas++;
    }
}

$formatoFecha = function ($valor) {
    return !empty($valor) ? date('d/m/Y', strtotime($valor)) : 'Sin fecha';
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revisión de calidad | ENCUESTAS360</title>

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

            <h1>Encuestas por revisar</h1>

            <p>Las encuestas que vencen primero aparecen arriba.</p>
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
                <span>Por revisar</span>
                <h2><?= $totalPendientes ?></h2>
                <small>Encuestas en espera</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon red">!</div>
            <div>
                <span>Con plazo vencido</span>
                <h2><?= $vencidas ?></h2>
                <small>Revisar con prioridad</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon green">✓</div>
            <div>
                <span>Aptas recientes</span>
                <h2><?= $aptas ?></h2>
                <small>En las últimas revisiones</small>
            </div>
        </article>

        <article class="stat-card">
            <div class="stat-icon orange">↩</div>
            <div>
                <span>No aptas o devueltas</span>
                <h2><?= $noAptas + $devueltas ?></h2>
                <small>En las últimas revisiones</small>
            </div>
        </article>

    </section>

    <?php if ($vencidas > 0): ?>
        <section class="alert-card danger">
            <div class="alert-icon">!</div>

            <div>
                <h3>Encuestas con plazo vencido</h3>
                <p>
                    Hay <strong><?= $vencidas ?></strong> encuestas por revisar
                    cuya fecha límite ya pasó. Atiéndelas primero.
                </p>
            </div>
        </section>
    <?php endif; ?>

    <!-- ENCUESTAS POR REVISAR -->
    <section class="table-section">

        <div class="section-heading">
            <div>
                <h2>Pendientes de revisión</h2>
                <p>Abre una encuesta para validarla.</p>
            </div>

            <span class="section-pill"><?= $totalPendientes ?> encuesta(s)</span>
        </div>

        <?php if ($totalPendientes > 0): ?>
            <div class="chips" id="chips-pendientes">
                <button type="button" class="chip activo" data-filtro="todas">Todas <small><?= $totalPendientes ?></small></button>
                <button type="button" class="chip" data-filtro="vencidas">Vencidas <small><?= $vencidas ?></small></button>
                <button type="button" class="chip" data-filtro="proximas">Vencen en 3 días <small><?= $proximas ?></small></button>
                <button type="button" class="chip" data-filtro="aldia">Con plazo <small><?= $aldia ?></small></button>
            </div>

            <div class="form-group" style="max-width:380px;">
                <label for="buscar-pendientes">Buscar en la lista</label>
                <input type="search" id="buscar-pendientes" placeholder="Radicado, ciudadano o encuestador">
            </div>
        <?php endif; ?>

        <div class="table-responsive">

            <table class="requests-table">

                <thead>
                    <tr>
                        <th>Radicado</th>
                        <th>Ciudadano</th>
                        <th>Encuestador</th>
                        <th>Fecha de visita</th>
                        <th>Menores</th>
                        <th>Plazo</th>
                        <th>Acción</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($pendientes)): ?>

                    <?php foreach ($pendientes as $p): ?>
                        <?php
                            $limite = new DateTime($p['fecha_limite']);
                            $dias = (int) $hoy->diff($limite)->format('%r%a');
                        ?>
                        <?php $grupo = $dias < 0 ? 'vencidas' : ($dias <= 3 ? 'proximas' : 'aldia'); ?>
                        <tr data-fila="pendiente" data-grupo="<?= $grupo ?>"
                            data-texto="<?= htmlspecialchars(mb_strtolower($p['radicado'] . ' ' . $p['nombres'] . ' ' . $p['apellidos'] . ' ' . $p['enc_nombres'] . ' ' . $p['enc_apellidos'])) ?>">
                            <td><strong><?= htmlspecialchars($p['radicado']) ?></strong></td>

                            <td><?= htmlspecialchars($p['nombres'] . ' ' . $p['apellidos']) ?></td>

                            <td><?= htmlspecialchars($p['enc_nombres'] . ' ' . $p['enc_apellidos']) ?></td>

                            <td><?= $formatoFecha($p['fecha_visita']) ?></td>

                            <td><?= (int) $p['menores'] ?></td>

                            <td>
                                <?php if ($dias < 0): ?>
                                    <span class="status-badge status-danger">
                                        Vencida hace <?= abs($dias) ?> d
                                    </span>
                                <?php elseif ($dias === 0): ?>
                                    <span class="status-badge status-warning">Vence hoy</span>
                                <?php elseif ($dias <= 3): ?>
                                    <span class="status-badge status-warning">
                                        Vence en <?= $dias ?> d
                                    </span>
                                <?php else: ?>
                                    <span class="status-badge status-neutral">
                                        <?= $dias ?> d
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <a class="btn-table"
                                   href="index.php?action=revisar_encuesta&id=<?= (int) $p['id_encuesta'] ?>">
                                    Revisar
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty-table">
                            ✓ No hay encuestas por revisar.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <p class="empty-state" id="sin-coincidencias" hidden>Ninguna encuesta coincide con ese filtro.</p>

    </section>

    <!-- ÚLTIMAS REVISIONES -->
    <section class="table-section">

        <div class="section-heading">
            <div>
                <h2>Últimas revisiones</h2>
                <p>Resultados registrados recientemente.</p>
            </div>

            <a class="btn-mini" href="index.php?action=calidad_historial">Ver historial completo</a>
        </div>

        <div class="table-responsive">

            <table class="requests-table">

                <thead>
                    <tr>
                        <th>Radicado</th>
                        <th>Ciudadano</th>
                        <th>Resultado</th>
                        <th>Observaciones</th>
                        <th>Revisó</th>
                        <th>Fecha</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($recientes)): ?>

                    <?php foreach ($recientes as $r): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($r['radicado']) ?></strong></td>

                            <td><?= htmlspecialchars($r['nombres'] . ' ' . $r['apellidos']) ?></td>

                            <td>
                                <?php if ($r['resultado'] === 'apto'): ?>
                                    <span class="status-badge status-success">Apta</span>
                                <?php elseif ($r['resultado'] === 'no_apto'): ?>
                                    <span class="status-badge status-danger">No apta</span>
                                <?php else: ?>
                                    <span class="status-badge status-warning">Devuelta</span>
                                <?php endif; ?>
                            </td>

                            <td class="cell-wrap">
                                <?= htmlspecialchars($r['observaciones'] ?? '') ?: '<span class="cell-muted">—</span>' ?>
                            </td>

                            <td><?= htmlspecialchars($r['rev_nombres'] . ' ' . $r['rev_apellidos']) ?></td>

                            <td>
                                <?= $formatoFecha($r['revisada_en']) ?>
                                <a class="btn-mini"
                                   href="index.php?action=calidad_detalle&id=<?= (int) $r['id_encuesta'] ?>">Ver</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty-table">
                            Todavía no hay revisiones.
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

<script src="assets/js/calidad.js"></script>

</body>
</html>
