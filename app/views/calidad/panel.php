<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revisión de calidad</title>
    <link rel="stylesheet" href="assets/css/stylesCalidad.css">
</head>
<body>
<?php require __DIR__ . '/../layouts/menu_calidad.php'; ?>

<main class="contenedor">
    <h2>Encuestas por revisar</h2>
    <?php mostrarMensaje(); ?>
    <p class="ayuda">Las que vencen primero aparecen arriba.</p>

    <table>
        <thead>
            <tr>
                <th>Radicado</th>
                <th>Ciudadano</th>
                <th>Encuestador</th>
                <th>Fecha de visita</th>
                <th>Menores</th>
                <th>Plazo</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($pendientes)): ?>
                <?php foreach ($pendientes as $p): ?>
                    <?php
                        $limite = new DateTime($p['fecha_limite']);
                        $dias = (int) $hoy->diff($limite)->format('%r%a');
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($p['radicado']) ?></strong></td>
                        <td><?= htmlspecialchars($p['nombres'] . ' ' . $p['apellidos']) ?></td>
                        <td><?= htmlspecialchars($p['enc_nombres'] . ' ' . $p['enc_apellidos']) ?></td>
                        <td><?= htmlspecialchars($p['fecha_visita']) ?></td>
                        <td><?= (int) $p['menores'] ?></td>
                        <td>
                            <?php if ($dias < 0): ?>
                                <span class="badge rojo">Vencida hace <?= abs($dias) ?> d</span>
                            <?php else: ?>
                                <span class="badge"><?= $dias ?> d</span>
                            <?php endif; ?>
                        </td>
                        <td><a class="btn-principal" href="index.php?action=revisar_encuesta&id=<?= (int) $p['id_encuesta'] ?>">Revisar</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="7" class="centro">No hay encuestas por revisar.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <h3>Últimas revisiones</h3>
    <table>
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
                        <td><?= htmlspecialchars($r['radicado']) ?></td>
                        <td><?= htmlspecialchars($r['nombres'] . ' ' . $r['apellidos']) ?></td>
                        <td>
                            <?php if ($r['resultado'] === 'apto'): ?>
                                <span class="badge ok">APTA</span>
                            <?php elseif ($r['resultado'] === 'no_apto'): ?>
                                <span class="badge rojo">NO APTA</span>
                            <?php else: ?>
                                <span class="badge">DEVUELTA</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($r['observaciones'] ?? '') ?></td>
                        <td><?= htmlspecialchars($r['rev_nombres'] . ' ' . $r['rev_apellidos']) ?></td>
                        <td><?= htmlspecialchars($r['revisada_en']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6" class="centro">Todavía no hay revisiones.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</main>
</body>
</html>
