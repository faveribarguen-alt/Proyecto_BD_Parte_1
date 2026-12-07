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
$miPerfil = ['mi_perfil', '☺', 'Mi perfil', ['mi_perfil', 'perfil_guardar']];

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
        'cuenta' => [$miPerfil],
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
        'cuenta' => [$miPerfil],
    ],
    3 => [
        'perfil' => 'Encuestador',
        'enlaces' => [
            ['panel_encuestador', '◷', 'Mis hojas de ruta', ['panel_encuestador', 'hoja_encuestador', 'encuesta_nueva', 'encuesta_guardar']],
            ['encuestador_encuestas', '✎', 'Mis encuestas', ['encuestador_encuestas', 'encuesta_ver']],
            $puntosAtencion,
        ],
        'cuenta' => [$miPerfil],
    ],
    4 => [
        'perfil' => 'Control de calidad',
        'enlaces' => [
            ['panel_calidad', '✓', 'Encuestas por revisar', ['panel_calidad', 'revisar_encuesta', 'revision_guardar']],
            ['calidad_historial', '▥', 'Historial de revisiones', ['calidad_historial', 'calidad_detalle']],
            ['calidad_indicadores', '◉', 'Indicadores', ['calidad_indicadores']],
            $puntosAtencion,
        ],
        'cuenta' => [$miPerfil],
    ],
    5 => [
        'perfil' => 'Administrador',
        'enlaces' => [
            ['panel_admin', '▦', 'Dashboard', ['panel_admin', 'dashboard']],
            ['admin_solicitudes', '▧', 'Solicitudes', ['admin_solicitudes', 'admin_solicitud_ver']],
            ['admin_usuarios', '◍', 'Usuarios', ['admin_usuarios', 'admin_usuario_nuevo', 'admin_usuario_crear', 'admin_usuario_editar', 'admin_usuario_actualizar']],
            ['informes', '▤', 'Informes PDF', ['informes', 'informe_resumen', 'informe_vencer']],
            $puntosAtencion,
        ],
        'cuenta' => [$miPerfil],
    ],
];

$menuRol = $menus[$rolMenu] ?? null;
?>

<?php if ($menuRol !== null): ?>

    <!-- Tema claro / oscuro (se aplica antes de pintar para evitar parpadeos) -->
    <link rel="stylesheet" href="assets/css/stylesTema.css">
    <link rel="stylesheet" href="assets/css/stylesBotones.css">
    <script src="assets/js/tema.js"></script>

    <aside class="sidebar no-imprimir">

        <div class="sidebar-brand">
            <div class="brand-icon">E</div>

            <div>
                <h2>ENCUESTAS360</h2>
                <span>Gestión de encuestas</span>
            </div>
        </div>

        <a href="index.php?action=mi_perfil" class="sidebar-profile" title="Ir a Mi perfil">

            <div class="profile-avatar">
                <?= htmlspecialchars($inicialUsuario) ?>
            </div>

            <div>
                <strong><?= htmlspecialchars($nombreUsuario) ?></strong>
                <span><?= htmlspecialchars($menuRol['perfil']) ?></span>
            </div>

        </a>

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

        <?php if (!empty($menuRol['cuenta'])): ?>
            <span class="sidebar-section">CUENTA</span>

            <nav class="sidebar-nav">
                <?php foreach ($menuRol['cuenta'] as $enlace): ?>
                    <a href="index.php?action=<?= htmlspecialchars($enlace[0]) ?>"
                       class="sidebar-link <?= in_array($accionActual, $enlace[3], true) ? 'active' : '' ?>">
                        <span><?= $enlace[1] ?></span>
                        <?= htmlspecialchars($enlace[2]) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <div class="sidebar-bottom">

            <button type="button" id="theme-toggle" class="theme-toggle"
                    aria-label="Cambiar entre modo claro y oscuro">
                <span id="theme-icon" class="theme-icon">☾</span>
                <span id="theme-text">Modo oscuro</span>
                <span class="theme-switch"></span>
            </button>

            <a href="index.php?action=logout" class="sidebar-logout">
                <span>↪</span>
                Cerrar sesión
            </a>

        </div>

    </aside>

<?php endif; ?>
