<?php
// Funciones de apoyo: sesión, permisos por rol, protección de formularios y mensajes.

function iniciarSesionSegura() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Roles: 1 enrutador, 2 ventanilla, 3 encuestador, 4 calidad, 5 administrador
function requerirRol(array $rolesPermitidos) {
    iniciarSesionSegura();

    if (!isset($_SESSION['id_usuario'])) {
        header("Location: index.php?action=login");
        exit();
    }

    if (!in_array((int) $_SESSION['id_rol'], $rolesPermitidos, true)) {
        http_response_code(403);
        echo "<h2>No tienes permiso para ver esta página.</h2>";
        echo "<a href='index.php?action=logout'>Cerrar sesión</a>";
        exit();
    }
}

// Protección de formularios (CSRF): cada formulario lleva un código secreto de la sesión
function tokenCsrf() {
    iniciarSesionSegura();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function validarCsrf() {
    iniciarSesionSegura();
    $enviado = $_POST['csrf'] ?? '';
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $enviado);
}

// Mensajes que se muestran una sola vez después de una acción
function guardarMensaje($tipo, $texto) {
    iniciarSesionSegura();
    $_SESSION['mensaje'] = ['tipo' => $tipo, 'texto' => $texto];
}

function mostrarMensaje() {
    iniciarSesionSegura();
    if (!empty($_SESSION['mensaje'])) {
        $m = $_SESSION['mensaje'];
        unset($_SESSION['mensaje']);
        $clase = ($m['tipo'] === 'ok') ? 'alerta-ok' : 'alerta-error';
        echo '<div class="' . $clase . '">' . htmlspecialchars($m['texto']) . '</div>';
    }
}

// ---------------------------------------------------------------------
// Apoyo para las vistas
// ---------------------------------------------------------------------

// Nombre legible de un estado (solicitudes y hojas de ruta)
function etiquetaEstado($estado) {
    $nombres = [
        'radicada'    => 'Radicada',
        'asignada'    => 'Asignada',
        'visitada'    => 'Visitada',
        'en_revision' => 'En revisión',
        'apto'        => 'Apta',
        'no_apto'     => 'No apta',
        'devuelta'    => 'Devuelta',
        'cancelada'   => 'Cancelada',
        'programada'  => 'Programada',
        'en_campo'    => 'En campo',
        'cerrada'     => 'Cerrada',
        'activo'      => 'Activo',
        'inactivo'    => 'Inactivo'
    ];
    return $nombres[$estado] ?? ucfirst(str_replace('_', ' ', (string) $estado));
}

// Fecha dd/mm/aaaa (o un texto si viene vacía)
function formatoFecha($valor, $vacio = 'Sin fecha') {
    return !empty($valor) ? date('d/m/Y', strtotime($valor)) : $vacio;
}

// Fecha y hora dd/mm/aaaa hh:mm
function formatoFechaHora($valor, $vacio = 'Sin fecha') {
    return !empty($valor) ? date('d/m/Y H:i', strtotime($valor)) : $vacio;
}

// Barra de páginas que conserva los filtros de la URL
function paginador($pagina, $totalRegistros, $porPagina, array $parametros) {
    $totalPaginas = (int) ceil($totalRegistros / max(1, $porPagina));
    if ($totalPaginas <= 1) {
        return '';
    }

    unset($parametros['pagina']);
    $enlace = function ($n) use ($parametros) {
        return 'index.php?' . htmlspecialchars(http_build_query($parametros + ['pagina' => $n]));
    };

    $desde = max(1, $pagina - 2);
    $hasta = min($totalPaginas, $pagina + 2);

    $html = '<nav class="pager" aria-label="Paginación">';
    if ($pagina > 1) {
        $html .= '<a href="' . $enlace($pagina - 1) . '">← Anterior</a>';
    }
    if ($desde > 1) {
        $html .= '<a href="' . $enlace(1) . '">1</a>';
        if ($desde > 2) {
            $html .= '<span class="puntos">…</span>';
        }
    }
    for ($i = $desde; $i <= $hasta; $i++) {
        $html .= $i === $pagina
            ? '<span class="actual">' . $i . '</span>'
            : '<a href="' . $enlace($i) . '">' . $i . '</a>';
    }
    if ($hasta < $totalPaginas) {
        if ($hasta < $totalPaginas - 1) {
            $html .= '<span class="puntos">…</span>';
        }
        $html .= '<a href="' . $enlace($totalPaginas) . '">' . $totalPaginas . '</a>';
    }
    if ($pagina < $totalPaginas) {
        $html .= '<a href="' . $enlace($pagina + 1) . '">Siguiente →</a>';
    }
    return $html . '</nav>';
}

// Contraseña temporal fácil de dictar (sin 0/O, 1/l/I)
function generarPasswordTemporal($largo = 10) {
    $letras = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz';
    $numeros = '23456789';
    $todo = $letras . $numeros;
    $clave = $letras[random_int(0, strlen($letras) - 1)] . $numeros[random_int(0, strlen($numeros) - 1)];
    for ($i = strlen($clave); $i < $largo; $i++) {
        $clave .= $todo[random_int(0, strlen($todo) - 1)];
    }
    return str_shuffle($clave);
}

// Una contraseña nueva debe tener 8+ caracteres, con letras y números
function errorDePassword($password) {
    if (strlen($password) < 8) {
        return 'La contraseña debe tener al menos 8 caracteres.';
    }
    if (strlen($password) > 72) {
        return 'La contraseña no puede pasar de 72 caracteres.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'La contraseña debe combinar letras y números.';
    }
    return null;
}
?>