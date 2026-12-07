<?php
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../config/AuthHelper.php';

// "Mi perfil": datos de la cuenta y cambio de contraseña
class PerfilController {

    public function mostrar() {
        requerirRol([1, 2, 3, 4, 5]);

        $modelo = new UsuarioModel();
        $perfil = $modelo->obtenerPerfil((int) $_SESSION['id_usuario']);
        $errores = [];
        $csrf = tokenCsrf();

        require __DIR__ . '/../views/perfil/index.php';
    }

    public function guardarPassword() {
        requerirRol([1, 2, 3, 4, 5]);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validarCsrf()) {
            guardarMensaje('error', 'La solicitud no es válida. Intenta de nuevo.');
            header("Location: index.php?action=mi_perfil");
            exit();
        }

        $actual = $_POST['password_actual'] ?? '';
        $nueva = $_POST['password_nueva'] ?? '';
        $confirmar = $_POST['password_confirmar'] ?? '';

        $errores = [];
        if ($actual === '') {
            $errores[] = 'Escribe tu contraseña actual.';
        }
        if ($error = errorDePassword($nueva)) {
            $errores[] = $error;
        }
        if ($nueva !== $confirmar) {
            $errores[] = 'La confirmación no coincide con la contraseña nueva.';
        }
        if ($actual !== '' && $nueva === $actual) {
            $errores[] = 'La contraseña nueva debe ser distinta de la actual.';
        }

        $modelo = new UsuarioModel();
        if (count($errores) === 0) {
            $resultado = $modelo->cambiarPassword((int) $_SESSION['id_usuario'], $actual, $nueva);
            if ($resultado['ok']) {
                guardarMensaje('ok', 'Tu contraseña se actualizó correctamente.');
                header("Location: index.php?action=mi_perfil");
                exit();
            }
            $errores[] = $resultado['error'];
        }

        $perfil = $modelo->obtenerPerfil((int) $_SESSION['id_usuario']);
        $csrf = tokenCsrf();
        require __DIR__ . '/../views/perfil/index.php';
    }
}
?>
