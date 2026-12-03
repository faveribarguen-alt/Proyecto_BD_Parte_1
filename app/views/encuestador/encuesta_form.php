<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar encuesta</title>
    <link rel="stylesheet" href="assets/css/stylesEncuestador.css">
</head>
<body>
<?php require __DIR__ . '/../layouts/menu_encuestador.php'; ?>

<main class="contenedor">
    <h2>Registrar encuesta</h2>

    <section class="tarjeta">
        <h3>Datos de la visita</h3>
        <p><strong>Radicado:</strong> <?= htmlspecialchars($visita['radicado']) ?></p>
        <p><strong>Ciudadano:</strong> <?= htmlspecialchars($visita['nombres'] . ' ' . $visita['apellidos']) ?>
           · <strong>Teléfono:</strong> <?= htmlspecialchars($visita['telefono']) ?></p>
        <p><strong>Dirección:</strong> <?= htmlspecialchars($visita['direccion']) ?>
           · <?= htmlspecialchars($visita['barrio'] . ' (' . $visita['comuna'] . ')') ?></p>
    </section>

    <?php if (!empty($errores)): ?>
        <div class="alerta-error">
            <strong>Revisa lo siguiente:</strong>
            <ul>
                <?php foreach ($errores as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="index.php?action=encuesta_guardar" method="POST" class="tarjeta">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="id_solicitud" value="<?= (int) $visita['id_solicitud'] ?>">

        <div class="campo">
            <label for="fecha_visita">Fecha y hora de la visita</label>
            <input type="datetime-local" id="fecha_visita" name="fecha_visita"
                   value="<?= htmlspecialchars($viejo['fecha_visita'] ?? $ahora) ?>" max="<?= htmlspecialchars($ahora) ?>" required>
        </div>

        <h3>Menores encuestados</h3>
        <p class="ayuda">Agrega un menor por cada uno que encuestaste; si en la visita no hubo menores, deja la lista vacía. La edad debe corresponder a la fecha de nacimiento el día de la visita.</p>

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

        <div class="campo">
            <label for="observaciones">Observaciones</label>
            <textarea id="observaciones" name="observaciones" rows="4" maxlength="1000"><?= htmlspecialchars($viejo['observaciones'] ?? '') ?></textarea>
        </div>

        <div class="acciones">
            <button type="submit" class="btn-principal">Guardar encuesta</button>
            <a href="index.php?action=hoja_encuestador&id=<?= (int) $visita['id_carga'] ?>">Cancelar</a>
        </div>
    </form>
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
