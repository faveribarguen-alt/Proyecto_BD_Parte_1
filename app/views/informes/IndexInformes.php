<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informes | ENCUESTAS360</title>

    <link rel="stylesheet" href="assets/css/stylesVentanilla.css">
    <link rel="stylesheet" href="assets/css/stylesPanel.css">
    <link rel="stylesheet" href="assets/css/stylesInformes.css">
</head>

<body>

<?php require __DIR__ . '/../layouts/menu.php'; ?>

<main class="ventanilla-main">

    <header class="dashboard-header">
        <div>
            <span class="dashboard-label">ADMINISTRACIÓN</span>

            <h1>Informes y reportes</h1>

            <p>Genera documentos PDF para consultar y analizar las solicitudes.</p>
        </div>

        <div class="header-date">
            <span>FECHA DE HOY</span>
            <strong><?= date('d/m/Y') ?></strong>
        </div>
    </header>

    <?php mostrarMensaje(); ?>

    <section class="reports-grid">

        <!-- INFORME RESUMEN -->
        <article class="report-card">

            <div class="stat-icon purple">▤</div>

            <h3>Resumen de solicitudes</h3>

            <p>
                Consulta la cantidad de solicitudes registradas,
                agrupadas por estado y punto de atención.
            </p>

            <form id="form-resumen"
                  action="index.php"
                  method="GET"
                  target="_blank">

                <input type="hidden" name="action" value="informe_resumen">

                <div class="date-fields">

                    <div class="form-group">
                        <label for="desde">Fecha inicial</label>
                        <input
                            type="date"
                            id="desde"
                            name="desde"
                            value="<?= htmlspecialchars($inicioMes) ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="hasta">Fecha final</label>
                        <input
                            type="date"
                            id="hasta"
                            name="hasta"
                            value="<?= htmlspecialchars($hoy) ?>"
                            required>
                    </div>

                </div>

                <div id="aviso-fechas" class="alerta-error" hidden>
                    La fecha inicial no puede ser posterior a la fecha final.
                </div>

                <button type="submit" class="btn-submit">
                    Generar informe PDF
                </button>

            </form>

        </article>

        <!-- INFORME DE VENCIMIENTOS -->
        <article class="report-card">

            <div class="stat-icon orange">◷</div>

            <h3>Solicitudes vencidas o por vencer</h3>

            <p>
                Identifica las solicitudes cuyo plazo ya venció
                o que están próximas a vencer.
            </p>

            <form id="form-vencer"
                  action="index.php"
                  method="GET"
                  target="_blank">

                <input type="hidden" name="action" value="informe_vencer">

                <div class="form-group">
                    <label for="dias">Días de anticipación</label>

                    <input
                        type="number"
                        id="dias"
                        name="dias"
                        min="1"
                        max="30"
                        value="5"
                        required>
                </div>

                <button type="submit" class="btn-submit">
                    Generar informe PDF
                </button>

            </form>

        </article>

    </section>

    <footer class="dashboard-footer">
        ENCUESTAS360 © <?= date('Y') ?> · Sistema de gestión de encuestas
    </footer>

</main>

<script src="assets/js/informes.js"></script>

</body>
</html>
