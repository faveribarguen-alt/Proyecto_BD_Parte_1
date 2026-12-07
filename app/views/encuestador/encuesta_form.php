<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar encuesta | ENCUESTAS360</title>

    <link rel="stylesheet" href="assets/css/stylesVentanilla.css">
    <link rel="stylesheet" href="assets/css/stylesPanel.css">
    <link rel="stylesheet" href="assets/css/stylesEncuestador.css">
</head>
<body>

<?php require __DIR__ . '/../layouts/menu.php'; ?>

<main class="ventanilla-main">

    <a href="index.php?action=hoja_encuestador&id=<?= (int) $visita['id_carga'] ?>" class="page-back">
        ← Volver a la hoja de ruta
    </a>

    <header class="dashboard-header">
        <div>
            <span class="dashboard-label">REGISTRO DE VISITA</span>

            <h1>Registrar encuesta</h1>

            <p>Completa los datos de la visita realizada al ciudadano.</p>
        </div>

        <div class="header-date">
            <span>RADICADO</span>
            <strong><?= htmlspecialchars($visita['radicado']) ?></strong>
        </div>
    </header>

    <section class="table-section">

        <div class="section-heading">
            <div>
                <h2>Datos de la visita</h2>
                <p>Información de la solicitud que vas a encuestar.</p>
            </div>
        </div>

        <div class="detail-grid">

            <div class="detail-item">
                <span>Ciudadano</span>
                <strong><?= htmlspecialchars($visita['nombres'] . ' ' . $visita['apellidos']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Teléfono</span>
                <strong><?= htmlspecialchars($visita['telefono']) ?></strong>
            </div>

            <div class="detail-item">
                <span>Barrio y comuna</span>
                <strong><?= htmlspecialchars($visita['barrio'] . ' (' . $visita['comuna'] . ')') ?></strong>
            </div>

            <div class="detail-item full">
                <span>Dirección</span>
                <strong><?= htmlspecialchars($visita['direccion']) ?></strong>
            </div>

        </div>

    </section>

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

    <form action="index.php?action=encuesta_guardar" method="POST" class="form-card">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="id_solicitud" value="<?= (int) $visita['id_solicitud'] ?>">

        <h2>Datos de la encuesta</h2>
        <p class="form-help">Indica cuándo se realizó la visita y los menores encuestados.</p>

        <div class="form-group">
            <label for="fecha_visita">Fecha y hora de la visita</label>
            <input type="datetime-local" id="fecha_visita" name="fecha_visita"
                   value="<?= htmlspecialchars($viejo['fecha_visita'] ?? $ahora) ?>"
                   max="<?= htmlspecialchars($ahora) ?>" required>
        </div>

        <div class="menores-bloque">
            <h3>Menores encuestados</h3>
            <p class="form-help">
                Agrega un menor por cada uno que encuestaste; si en la visita no hubo menores,
                deja la lista vacía. La edad debe corresponder a la fecha de nacimiento el día de la visita.
            </p>

            <div id="lista-menores">
                <?php foreach (($viejo['menores'] ?? []) as $m): ?>
                    <div class="fila-menor">
                        <input type="text" name="menor_nombre[]" placeholder="Nombre completo" maxlength="100"
                               value="<?= htmlspecialchars($m['nombre']) ?>" required>
                        <input type="date" name="menor_fecha[]" value="<?= htmlspecialchars($m['fecha_nacimiento']) ?>" required>
                        <input type="number" name="menor_edad[]" placeholder="Edad" min="0" max="17"
                               value="<?= htmlspecialchars((string) $m['edad_declarada']) ?>" required>
                        <button type="button" class="btn-quitar">Quitar</button>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="button" id="btn-agregar-menor" class="btn-secundario">+ Agregar menor</button>
        </div>

        <div class="form-group">
            <label for="observaciones">Observaciones</label>
            <textarea id="observaciones" name="observaciones" rows="4" maxlength="1000"><?= htmlspecialchars($viejo['observaciones'] ?? '') ?></textarea>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-submit">Guardar encuesta</button>
            <a class="link-cancel" href="index.php?action=hoja_encuestador&id=<?= (int) $visita['id_carga'] ?>">Cancelar</a>
        </div>
    </form>

    <footer class="dashboard-footer">
        ENCUESTAS360 © <?= date('Y') ?> · Sistema de gestión de encuestas
    </footer>

</main>

<template id="plantilla-menor">
    <div class="fila-menor">
        <input type="text" name="menor_nombre[]" placeholder="Nombre completo" maxlength="100" required>
        <input type="date" name="menor_fecha[]" required>
        <input type="number" name="menor_edad[]" placeholder="Edad" min="0" max="17" required>
        <button type="button" class="btn-quitar">Quitar</button>
    </div>
</template>

<script src="assets/js/encuesta.js"></script>
</body>
</html>
