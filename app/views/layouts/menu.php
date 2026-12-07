<?php
// Menú lateral único de ENCUESTAS360.
// Todos los perfiles usan la misma barra (la de ventanilla y enrutador);
// lo único que cambia es el perfil, los enlaces y cuál queda marcado.

iniciarSesionSegura();

$rolMenu = (int) ($_SESSION['id_rol'] ?? 0);
$accionActual = $_GET['action'] ?? $_POST['action'] ?? '';

$nombreUsuario = $_SESSION['nombre_completo'] ?? 'Usuario';
$inicialUsuario = strtoupper(mb_substr($nombreUsuario, 0, 1));

// Roles: 1 enrutador, 2 ventanilla, 3 encuestador, 4 calidad, 5 administrador
// Cada enlace: [acción, icono, texto, acciones que lo dejan marcado]
$puntosAtencion = ['puntos_atencion', '⌖', 'Puntos de atención', ['puntos_atencion']];

$menus = [
    1 => [
        'perfil' => 'Personal de enrutamiento',
        'enlaces' => [
            ['enrutador_inicio', '⌂', 'Inicio', ['enrutador_inicio']],
            ['bitacora', '▤', 'Bitácora de solicitudes', ['bitacora']],
            ['georreferenciacion', '⌖', 'Georreferenciación', ['georreferenciacion']],
            ['distribucion_visitas', '⇄', 'Distribución de visitas', ['distribucion_visitas', 'confirmar_distribucion']],
            ['hojas_ruta', '◷', 'Hojas de ruta', ['hojas_ruta', 'generar_hoja', 'ver_hoja']],
        ],
    ],
    2 => [
        'perfil' => 'Personal de ventanilla',
        'enlaces' => [
            ['ventanilla_inicio', '⌂', 'Inicio', ['ventanilla_inicio']],
            ['ventanilla_registrar', '＋', 'Registrar solicitud', ['ventanilla_registrar', 'guardar_solicitud']],
            ['ventanilla_consultar', '▤', 'Consultar solicitudes', ['ventanilla_consultar']],
            ['ventanilla_hojas', '◷', 'Consultar entregas', ['ventanilla_hojas', 'ver_hoja']],
            $puntosAtencion,
        ],
    ],
    3 => [
        'perfil' => 'Encuestador',
        'enlaces' => [
            ['panel_encuestador', '◷', 'Mis hojas de ruta', ['panel_encuestador', 'hoja_encuestador', 'encuesta_nueva', 'encuesta_guardar']],
            $puntosAtencion,
        ],
    ],
    4 => [
        'perfil' => 'Control de calidad',
        'enlaces' => [
            ['panel_calidad', '✓', 'Encuestas por revisar', ['panel_calidad', 'revisar_encuesta', 'revision_guardar']],
            $puntosAtencion,
        ],
    ],
    5 => [
        'perfil' => 'Administrador',
        'enlaces' => [
            ['panel_admin', '▦', 'Dashboard', ['panel_admin', 'dashboard']],
            ['informes', '▤', 'Informes PDF', ['informes', 'informe_resumen', 'informe_vencer']],
            $puntosAtencion,
        ],
    ],
];

$menuRol = $menus[$rolMenu] ?? null;
?>

<?php if ($menuRol !== null): ?>

    <aside class="sidebar no-imprimir">

        <div class="sidebar-brand">
            <div class="brand-icon">E</div>

            <div>
                <h2>ENCUESTAS360</h2>
                <span>Gestión de encuestas</span>
            </div>
        </div>

        <div class="sidebar-profile">

            <div class="profile-avatar">
                <?= htmlspecialchars($inicialUsuario) ?>
            </div>

            <div>
                <strong><?= htmlspecialchars($nombreUsuario) ?></strong>
                <span><?= htmlspecialchars($menuRol['perfil']) ?></span>
            </div>

        </div>

        <span class="sidebar-section">MENÚ PRINCIPAL</span>

        <nav class="sidebar-nav">

            <?php foreach ($menuRol['enlaces'] as $enlace): ?>
                <a href="index.php?action=<?= htmlspecialchars($enlace[0]) ?>"
                   class="sidebar-link <?= in_array($accionActual, $enlace[3], true) ? 'active' : '' ?>">
                    <span><?= $enlace[1] ?></span>
                    <?= htmlspecialchars($enlace[2]) ?>
                </a>
            <?php endforeach; ?>

        </nav>

        <div class="sidebar-bottom">

            <a href="index.php?action=logout" class="sidebar-logout">
                <span>↪</span>
                Cerrar sesión
            </a>

        </div>

    </aside>

<?php endif; ?>
