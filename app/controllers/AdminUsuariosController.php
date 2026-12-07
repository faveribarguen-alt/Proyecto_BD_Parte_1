<?php
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../config/AuthHelper.php';

// El administrador gestiona las cuentas del sistema
class AdminUsuariosController {

    public function listar() {
        requerirRol([5]);

        $filtros = [
            'q'      => trim($_GET['q'] ?? ''),
            'rol'    => (int) ($_GET['rol'] ?? 0),
            'estado' => $_GET['estado'] ?? ''
        ];

        $modelo = new UsuarioModel();
        $usuarios = $modelo->listar($filtros);
        $resumen = $modelo->resumen();
        $roles = $modelo->roles();
        $csrf = tokenCsrf();
        $idActual = (int) $_SESSION['id_usuario'];

        require __DIR__ . '/../views/admin/usuarios.php';
    }

    public function nuevo() {
        requerirRol([5]);

        $modelo = new UsuarioModel();
        $usuario = ['id_usuario' => 0, 'id_rol' => 3, 'id_punto' => '', 'nombres' => '', 'apellidos' => '', 'correo' => ''];
        $roles = $modelo->roles();
        $puntos = $modelo->puntos();
        $errores = [];
        $csrf = tokenCsrf();
        $esPropio = false;

        require __DIR__ . '/../views/admin/usuario_form.php';
    }

    public function crear() {
        requerirRol([5]);
        $this->exigirPost();

        $modelo = new UsuarioModel();
        $usuario = $this->leerFormulario();
        $errores = $this->validar($usuario, $modelo, 0);

        if (count($errores) === 0) {
            $temporal = generarPasswordTemporal();
            $resultado = $modelo->crear($usuario, $temporal);
            if ($resultado['ok']) {
                guardarMensaje('ok', 'Usuario creado. Contraseña temporal de ' . $usuario['correo']
                    . ': ' . $temporal . ' — cópiala ahora, no se volverá a mostrar.');
                header("Location: index.php?action=admin_usuarios");
                exit();
            }
            $errores[] = $resultado['error'];
        }

        $usuario['id_usuario'] = 0;
        $roles = $modelo->roles();
        $puntos = $modelo->puntos();
        $csrf = tokenCsrf();
        $esPropio = false;
        require __DIR__ . '/../views/admin/usuario_form.php';
    }

    public function editar() {
        requerirRol([5]);

        $modelo = new UsuarioModel();
        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        $usuario = $id ? $modelo->obtener($id) : false;

        if (!$usuario) {
            guardarMensaje('error', 'Ese usuario no existe.');
            header("Location: index.php?action=admin_usuarios");
            exit();
        }

        $roles = $modelo->roles();
        $puntos = $modelo->puntos();
        $errores = [];
        $csrf = tokenCsrf();
        $esPropio = ((int) $usuario['id_usuario'] === (int) $_SESSION['id_usuario']);

        require __DIR__ . '/../views/admin/usuario_form.php';
    }

    public function actualizar() {
        requerirRol([5]);
        $this->exigirPost();

        $modelo = new UsuarioModel();
        $id = filter_var($_POST['id_usuario'] ?? '', FILTER_VALIDATE_INT);
        $actual = $id ? $modelo->obtener($id) : false;

        if (!$actual) {
            guardarMensaje('error', 'Ese usuario no existe.');
            header("Location: index.php?action=admin_usuarios");
            exit();
        }

        $esPropio = ($id === (int) $_SESSION['id_usuario']);
        $usuario = $this->leerFormulario();
        if ($esPropio) {
            $usuario['id_rol'] = (int) $actual['id_rol']; // no puede quitarse su propio rol
        }
        $errores = $this->validar($usuario, $modelo, $id);

        // No dejar el sistema sin administradores
        if ((int) $actual['id_rol'] === 5 && $usuario['id_rol'] !== 5 && $modelo->contarAdminsActivos($id) === 0) {
            $errores[] = 'Debe quedar al menos un administrador activo.';
        }

        if (count($errores) === 0) {
            $resultado = $modelo->actualizar($id, $usuario);
            if ($resultado['ok']) {
                if ($esPropio) {
                    $_SESSION['nombre_completo'] = $usuario['nombres'] . ' ' . $usuario['apellidos'];
                }
                guardarMensaje('ok', 'Los datos de ' . $usuario['nombres'] . ' ' . $usuario['apellidos'] . ' se guardaron.');
                header("Location: index.php?action=admin_usuarios");
                exit();
            }
            $errores[] = $resultado['error'];
        }

        $usuario['id_usuario'] = $id;
        $roles = $modelo->roles();
        $puntos = $modelo->puntos();
        $csrf = tokenCsrf();
        require __DIR__ . '/../views/admin/usuario_form.php';
    }

    // Activar o desactivar una cuenta
    public function cambiarEstado() {
        requerirRol([5]);
        $this->exigirPost();

        $modelo = new UsuarioModel();
        $id = filter_var($_POST['id_usuario'] ?? '', FILTER_VALIDATE_INT);
        $usuario = $id ? $modelo->obtener($id) : false;
        $nuevo = ($_POST['accion'] ?? '') === 'activar' ? 'activo' : 'inactivo';

        if (!$usuario) {
            guardarMensaje('error', 'Ese usuario no existe.');
        } elseif ($id === (int) $_SESSION['id_usuario']) {
            guardarMensaje('error', 'No puedes desactivar tu propia cuenta.');
        } elseif ($nuevo === 'inactivo' && (int) $usuario['id_rol'] === 5 && $modelo->contarAdminsActivos($id) === 0) {
            guardarMensaje('error', 'Debe quedar al menos un administrador activo.');
        } else {
            $modelo->cambiarEstado($id, $nuevo);
            guardarMensaje('ok', $usuario['nombres'] . ' ' . $usuario['apellidos']
                . ($nuevo === 'activo' ? ' fue activado.' : ' fue desactivado y ya no puede ingresar.'));
        }

        header("Location: index.php?action=admin_usuarios");
        exit();
    }

    // Genera una contraseña temporal nueva para el usuario
    public function restablecer() {
        requerirRol([5]);
        $this->exigirPost();

        $modelo = new UsuarioModel();
        $id = filter_var($_POST['id_usuario'] ?? '', FILTER_VALIDATE_INT);
        $usuario = $id ? $modelo->obtener($id) : false;

        if (!$usuario) {
            guardarMensaje('error', 'Ese usuario no existe.');
        } elseif ($id === (int) $_SESSION['id_usuario']) {
            guardarMensaje('error', 'Para cambiar tu propia contraseña usa "Mi perfil".');
        } else {
            $temporal = generarPasswordTemporal();
            $modelo->restablecerPassword($id, $temporal);
            guardarMensaje('ok', 'Contraseña temporal de ' . $usuario['correo'] . ': ' . $temporal
                . ' — cópiala ahora, no se volverá a mostrar.');
        }

        header("Location: index.php?action=admin_usuarios");
        exit();
    }

    // ---------------- apoyo ----------------

    private function exigirPost() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validarCsrf()) {
            guardarMensaje('error', 'La solicitud no es válida. Intenta de nuevo.');
            header("Location: index.php?action=admin_usuarios");
            exit();
        }
    }

    private function leerFormulario() {
        return [
            'id_rol'    => (int) ($_POST['id_rol'] ?? 0),
            'id_punto'  => (int) ($_POST['id_punto'] ?? 0),
            'nombres'   => trim($_POST['nombres'] ?? ''),
            'apellidos' => trim($_POST['apellidos'] ?? ''),
            'correo'    => mb_strtolower(trim($_POST['correo'] ?? ''))
        ];
    }

    private function validar(array $d, UsuarioModel $modelo, $idActual) {
        $errores = [];

        if (mb_strlen($d['nombres']) < 2 || mb_strlen($d['nombres']) > 80) {
            $errores[] = 'Los nombres deben tener entre 2 y 80 caracteres.';
        }
        if (mb_strlen($d['apellidos']) < 2 || mb_strlen($d['apellidos']) > 80) {
            $errores[] = 'Los apellidos deben tener entre 2 y 80 caracteres.';
        }
        if (!filter_var($d['correo'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['correo']) > 120) {
            $errores[] = 'Escribe un correo electrónico válido.';
        } elseif ($modelo->correoExiste($d['correo'], $idActual)) {
            $errores[] = 'Ya existe un usuario con ese correo.';
        }

        $rolesValidos = array_column($modelo->roles(), 'id_rol');
        if (!in_array($d['id_rol'], array_map('intval', $rolesValidos), true)) {
            $errores[] = 'Elige un rol válido.';
        }
        if ($d['id_punto'] > 0 && !in_array($d['id_punto'], array_map('intval', array_column($modelo->puntos(), 'id_punto')), true)) {
            $errores[] = 'Elige un punto de atención válido.';
        }

        return $errores;
    }
}
?>
