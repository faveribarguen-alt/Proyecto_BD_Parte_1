<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revisar encuesta</title>
    <link rel="stylesheet" href="assets/css/stylesCalidad.css">
</head>
<body>
<?php require __DIR__ . '/../layouts/menu_calidad.php'; ?>

<main class="contenedor">
    <h2>Revisar encuesta <?= htmlspecialchars($encuesta['radicado']) ?></h2>

    <section class="tarjeta">
        <h3>Datos de la solicitud</h3>
        <p><strong>Ciudadano:</strong> <?= htmlspecialchars($encuesta['nombres'] . ' ' . $encuesta['apellidos']) ?>
           · <strong>Teléfono:</strong> <?= htmlspecialchars($encuesta['telefono']) ?></p>
        <p><strong>Dirección:</strong> <?= htmlspecialchars($encuesta['direccion']) ?>
           · <?= htmlspecialchars($encuesta['barrio'] . ' (' . $encuesta['comuna'] . ')') ?></p>
        <p><strong>Encuestador:</strong> <?= htmlspecialchars($encuesta['enc_nombres'] . ' ' . $encuesta['enc_apellidos']) ?>
           · <strong>Visita:</strong> <?= htmlspecialchars($encuesta['fecha_visita']) ?>
           · <strong>Vence:</strong> <?= htmlspecialchars($encuesta['fecha_limite']) ?></p>
        <p><strong>Observaciones del encuestador:</strong>
           <?= $encuesta['observaciones'] !== null && $encuesta['observaciones'] !== ''
                ? htmlspecialchars($encuesta['observaciones']) : '<span class="ayuda">Sin observaciones</span>' ?></p>
    </section>

    <section class="tarjeta">
        <h3>Menores encuestados</h3>
        <?php if (!empty($menores)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Fecha de nacimiento</th>
                        <th>Edad declarada</th>
                        <th>Edad según fecha</th>
                        <th>Revisión</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($menores as $m): ?>
                        <?php $coincide = ($m['edad_calculada'] !== null && $m['edad_calculada'] === (int) $m['edad_declarada']); ?>
                        <tr>
                            <td><?= htmlspecialchars($m['nombre']) ?></td>
                            <td><?= htmlspecialchars($m['fecha_nacimiento']) ?></td>
                            <td><?= (int) $m['edad_declarada'] ?></td>
                            <td><?= $m['edad_calculada'] === null ? '—' : (int) $m['edad_calculada'] ?></td>
                            <td><?= $coincide ? '<span class="badge ok">Coincide</span>' : '<span class="badge rojo">No coincide</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="ayuda">Esta encuesta no tiene menores registrados.</p>
        <?php endif; ?>
    </section>

    <?php if (!empty($alertas)): ?>
        <div class="alerta-aviso">
            <strong>Alertas automáticas:</strong>
            <ul>
                <?php foreach ($alertas as $a): ?>
                    <li><?= htmlspecialchars($a) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($historial)): ?>
        <section class="tarjeta">
            <h3>Revisiones anteriores</h3>
            <?php foreach ($historial as $h): ?>
                <p><span class="badge"><?= htmlspecialchars(strtoupper($h['resultado'])) ?></span>
                   <?= htmlspecialchars($h['nombres'] . ' ' . $h['apellidos']) ?>
                   (<?= htmlspecialchars($h['revisada_en']) ?>): <?= htmlspecialchars($h['observaciones'] ?? '') ?></p>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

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

    <form action="index.php?action=revision_guardar" method="POST" class="tarjeta">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="id_encuesta" value="<?= (int) $encuesta['id_encuesta'] ?>">

        <h3>Resultado de la revisión</h3>

        <div class="opciones">
            <label><input type="radio" name="resultado" value="apto" <?= $viejo['resultado'] === 'apto' ? 'checked' : '' ?> required> Apta</label>
            <label><input type="radio" name="resultado" value="no_apto" <?= $viejo['resultado'] === 'no_apto' ? 'checked' : '' ?>> No apta</label>
            <label><input type="radio" name="resultado" value="devuelta" <?= $viejo['resultado'] === 'devuelta' ? 'checked' : '' ?>> Devolver al encuestador</label>
        </div>

        <div class="campo">
            <label for="observaciones">Observaciones (obligatorias si no es apta o se devuelve)</label>
            <textarea id="observaciones" name="observaciones" rows="3" maxlength="255"><?= htmlspecialchars($viejo['observaciones']) ?></textarea>
        </div>

        <div class="acciones">
            <button type="submit" class="btn-principal">Guardar revisión</button>
            <a href="index.php?action=panel_calidad">Cancelar</a>
        </div>
    </form>
</main>
</body>
</html>
