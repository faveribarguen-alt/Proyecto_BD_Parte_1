<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoja de ruta #<?= (int) $hoja['id_carga'] ?></title>
    <link rel="stylesheet" href="assets/css/stylesEncuestador.css">
</head>
<body>
<?php require __DIR__ . '/../layouts/menu_encuestador.php'; ?>

<main class="contenedor">
    <h2>Hoja de ruta #<?= (int) $hoja['id_carga'] ?></h2>
    <?php mostrarMensaje(); ?>

    <p>Fecha de visita: <strong><?= htmlspecialchars($hoja['fecha_visita']) ?></strong>
       · Estado: <span class="badge"><?= htmlspecialchars(strtoupper($hoja['estado'])) ?></span></p>

    <?php if ($hoja['estado'] === 'programada'): ?>
        <p class="aviso">Ventanilla todavía no te ha entregado esta hoja. Cuando lo haga, podrás registrar las encuestas.</p>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Radicado</th>
                <th>Ciudadano</th>
                <th>Teléfono</th>
                <th>Dirección</th>
                <th>Barrio (Comuna)</th>
                <th>Vence</th>
                <th>Encuesta</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($visitas as $i => $v): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($v['radicado']) ?></td>
                    <td><?= htmlspecialchars($v['nombres'] . ' ' . $v['apellidos']) ?></td>
                    <td><?= htmlspecialchars($v['telefono']) ?></td>
                    <td><?= htmlspecialchars($v['direccion']) ?></td>
                    <td><?= htmlspecialchars($v['barrio'] . ' (' . $v['comuna'] . ')') ?></td>
                    <td><?= htmlspecialchars($v['fecha_limite']) ?></td>
                    <td>
                        <?php if ($v['id_encuesta']): ?>
                            <span class="badge ok">Registrada</span>
                        <?php elseif ($hoja['estado'] === 'en_campo' && $v['estado'] === 'asignada'): ?>
                            <a class="btn-principal" href="index.php?action=encuesta_nueva&id=<?= (int) $v['id_solicitud'] ?>">Registrar</a>
                        <?php else: ?>
                            <span class="aviso">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</main>
</body>
</html>
