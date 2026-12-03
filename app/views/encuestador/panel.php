<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis hojas de ruta</title>
    <link rel="stylesheet" href="assets/css/stylesEncuestador.css">
</head>
<body>
<?php require __DIR__ . '/../layouts/menu_encuestador.php'; ?>

<main class="contenedor">
    <h2>Mis hojas de ruta</h2>
    <?php mostrarMensaje(); ?>
    <p class="ayuda">Puedes registrar encuestas cuando ventanilla te entrega la hoja y queda <strong>EN_CAMPO</strong>.</p>

    <table>
        <thead>
            <tr>
                <th>N.º</th>
                <th>Fecha de visita</th>
                <th>Visitas</th>
                <th>Realizadas</th>
                <th>Estado</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($hojas)): ?>
                <?php foreach ($hojas as $h): ?>
                    <tr>
                        <td><?= (int) $h['id_carga'] ?></td>
                        <td><?= htmlspecialchars($h['fecha_visita']) ?></td>
                        <td><?= (int) $h['total'] ?></td>
                        <td><?= (int) $h['realizadas'] ?></td>
                        <td><span class="badge"><?= htmlspecialchars(strtoupper($h['estado'])) ?></span></td>
                        <td><a href="index.php?action=hoja_encuestador&id=<?= (int) $h['id_carga'] ?>">Abrir</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6" class="centro">Todavía no tienes hojas de ruta asignadas.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</main>
</body>
</html>
