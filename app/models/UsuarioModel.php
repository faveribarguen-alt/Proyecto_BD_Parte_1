<?php
require_once __DIR__ . '/../config/conexion.php';

class UsuarioModel {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Método para validar el login (el "username" del formulario es el correo)
    public function validarAcceso($username, $password) {
        // Consulta preparada para evitar inyección SQL. Solo entran usuarios activos.
        $query = "SELECT id_usuario, nombres, apellidos, password_hash AS password, id_rol, id_punto
                  FROM usuarios
                  WHERE correo = :correo AND estado = 'activo'
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':correo', $username);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verificamos el hash de la contraseña
            if (password_verify($password, $row['password'])) {
                unset($row['password']);
                return $row;
            }
        }
        return false;
    }

    // =====================================================
    // MI PERFIL
    // =====================================================

    // Datos de la cuenta con el nombre del rol y del punto de atención
    public function obtenerPerfil($idUsuario) {
        $query = "SELECT u.id_usuario, u.nombres, u.apellidos, u.correo, u.estado, u.creado_en,
                         r.nombre AS rol, p.nombre AS punto
                  FROM usuarios u
                  INNER JOIN roles r ON r.id_rol = u.id_rol
                  LEFT JOIN puntos_atencion p ON p.id_punto = u.id_punto
                  WHERE u.id_usuario = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Cambia la contraseña solo si la actual es correcta
    public function cambiarPassword($idUsuario, $actual, $nueva) {
        try {
            $stmt = $this->conn->prepare("SELECT password_hash FROM usuarios WHERE id_usuario = :id");
            $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            $hash = $stmt->fetchColumn();

            if (!$hash || !password_verify($actual, $hash)) {
                return ['ok' => false, 'error' => 'La contraseña actual no es correcta.'];
            }

            $stmt = $this->conn->prepare("UPDATE usuarios SET password_hash = :hash WHERE id_usuario = :id");
            $stmt->bindValue(':hash', password_hash($nueva, PASSWORD_DEFAULT));
            $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return ['ok' => true];
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return ['ok' => false, 'error' => 'No se pudo cambiar la contraseña. Intenta de nuevo.'];
        }
    }

    // =====================================================
    // ADMINISTRACIÓN DE USUARIOS
    // =====================================================

    public function roles() {
        return $this->conn->query("SELECT id_rol, nombre FROM roles ORDER BY id_rol")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function puntos() {
        return $this->conn->query("SELECT id_punto, nombre FROM puntos_atencion WHERE activo = 1 ORDER BY id_punto")
                          ->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lista de usuarios con filtros opcionales: texto, rol y estado
    public function listar(array $filtros) {
        $donde = [];
        $parametros = [];

        if ($filtros['q'] !== '') {
            $donde[] = "(u.nombres LIKE :q1 OR u.apellidos LIKE :q2 OR u.correo LIKE :q3
                         OR CONCAT(u.nombres, ' ', u.apellidos) LIKE :q4)";
            foreach (['q1', 'q2', 'q3', 'q4'] as $k) {
                $parametros[$k] = '%' . $filtros['q'] . '%';
            }
        }
        if ($filtros['rol'] > 0) {
            $donde[] = "u.id_rol = :rol";
            $parametros['rol'] = $filtros['rol'];
        }
        if (in_array($filtros['estado'], ['activo', 'inactivo'], true)) {
            $donde[] = "u.estado = :estado";
            $parametros['estado'] = $filtros['estado'];
        }

        $query = "SELECT u.id_usuario, u.id_rol, u.nombres, u.apellidos, u.correo, u.estado, u.creado_en,
                         r.nombre AS rol, p.nombre AS punto
                  FROM usuarios u
                  INNER JOIN roles r ON r.id_rol = u.id_rol
                  LEFT JOIN puntos_atencion p ON p.id_punto = u.id_punto"
               . (count($donde) ? " WHERE " . implode(' AND ', $donde) : "")
               . " ORDER BY u.estado ASC, u.id_rol DESC, u.nombres ASC LIMIT 300";

        $stmt = $this->conn->prepare($query);
        foreach ($parametros as $k => $v) {
            $stmt->bindValue(':' . $k, $v, $k === 'rol' ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Conteo por rol y estado para las tarjetas de arriba
    public function resumen() {
        $query = "SELECT COUNT(*) AS total,
                         SUM(estado = 'activo') AS activos,
                         SUM(estado = 'inactivo') AS inactivos,
                         SUM(id_rol = 3) AS encuestadores
                  FROM usuarios";
        return $this->conn->query($query)->fetch(PDO::FETCH_ASSOC);
    }

    public function obtener($idUsuario) {
        $stmt = $this->conn->prepare(
            "SELECT id_usuario, id_rol, id_punto, nombres, apellidos, correo, estado, creado_en
             FROM usuarios WHERE id_usuario = :id"
        );
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function correoExiste($correo, $exceptoId = 0) {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM usuarios WHERE correo = :correo AND id_usuario <> :id"
        );
        $stmt->bindValue(':correo', $correo);
        $stmt->bindValue(':id', $exceptoId, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn() > 0;
    }

    // Cuántos administradores activos hay (para no dejar el sistema sin ninguno)
    public function contarAdminsActivos($exceptoId = 0) {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM usuarios WHERE id_rol = 5 AND estado = 'activo' AND id_usuario <> :id"
        );
        $stmt->bindValue(':id', $exceptoId, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function crear(array $d, $passwordPlano) {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO usuarios (id_rol, id_punto, nombres, apellidos, correo, password_hash, estado)
                 VALUES (:rol, :punto, :nombres, :apellidos, :correo, :hash, 'activo')"
            );
            $stmt->bindValue(':rol', $d['id_rol'], PDO::PARAM_INT);
            $stmt->bindValue(':punto', $d['id_punto'] ?: null, $d['id_punto'] ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':nombres', $d['nombres']);
            $stmt->bindValue(':apellidos', $d['apellidos']);
            $stmt->bindValue(':correo', $d['correo']);
            $stmt->bindValue(':hash', password_hash($passwordPlano, PASSWORD_DEFAULT));
            $stmt->execute();
            return ['ok' => true, 'id' => (int) $this->conn->lastInsertId()];
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return ['ok' => false, 'error' => 'No se pudo crear el usuario. Revisa que el correo no esté repetido.'];
        }
    }

    public function actualizar($idUsuario, array $d) {
        try {
            $stmt = $this->conn->prepare(
                "UPDATE usuarios
                 SET id_rol = :rol, id_punto = :punto, nombres = :nombres,
                     apellidos = :apellidos, correo = :correo
                 WHERE id_usuario = :id"
            );
            $stmt->bindValue(':rol', $d['id_rol'], PDO::PARAM_INT);
            $stmt->bindValue(':punto', $d['id_punto'] ?: null, $d['id_punto'] ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':nombres', $d['nombres']);
            $stmt->bindValue(':apellidos', $d['apellidos']);
            $stmt->bindValue(':correo', $d['correo']);
            $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
            $stmt->execute();
            return ['ok' => true];
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return ['ok' => false, 'error' => 'No se pudo guardar el usuario. Revisa que el correo no esté repetido.'];
        }
    }

    public function cambiarEstado($idUsuario, $estado) {
        $stmt = $this->conn->prepare("UPDATE usuarios SET estado = :estado WHERE id_usuario = :id");
        $stmt->bindValue(':estado', $estado);
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function restablecerPassword($idUsuario, $passwordPlano) {
        $stmt = $this->conn->prepare("UPDATE usuarios SET password_hash = :hash WHERE id_usuario = :id");
        $stmt->bindValue(':hash', password_hash($passwordPlano, PASSWORD_DEFAULT));
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}
?>
