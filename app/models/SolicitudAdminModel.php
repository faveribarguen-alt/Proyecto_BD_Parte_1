<?php
require_once __DIR__ . '/../config/conexion.php';

// Consultas del administrador sobre TODAS las solicitudes del sistema
class SolicitudAdminModel {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public static function estados() {
        return ['radicada', 'asignada', 'visitada', 'en_revision', 'apto', 'no_apto', 'devuelta', 'cancelada'];
    }

    public function comunas() {
        return $this->conn->query("SELECT id_comuna, nombre FROM comunas ORDER BY id_comuna")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function puntos() {
        return $this->conn->query("SELECT id_punto, nombre FROM puntos_atencion ORDER BY id_punto")->fetchAll(PDO::FETCH_ASSOC);
    }

    // Arma el WHERE y los parámetros a partir de los filtros de la pantalla
    private function condiciones(array $f, array &$parametros) {
        $donde = [];

        if ($f['q'] !== '') {
            $donde[] = "(s.radicado LIKE :q1 OR so.nombres LIKE :q2 OR so.apellidos LIKE :q3
                         OR so.numero_documento LIKE :q4 OR CONCAT(so.nombres, ' ', so.apellidos) LIKE :q5)";
            foreach (['q1', 'q2', 'q3', 'q4', 'q5'] as $k) {
                $parametros[$k] = '%' . $f['q'] . '%';
            }
        }
        if (in_array($f['estado'], self::estados(), true)) {
            $donde[] = "s.estado = :estado";
            $parametros['estado'] = $f['estado'];
        }
        if ($f['comuna'] > 0) {
            $donde[] = "cm.id_comuna = :comuna";
            $parametros['comuna'] = $f['comuna'];
        }
        if ($f['punto'] > 0) {
            $donde[] = "s.id_punto = :punto";
            $parametros['punto'] = $f['punto'];
        }
        if ($f['desde'] !== '') {
            $donde[] = "s.fecha_radicacion >= :desde";
            $parametros['desde'] = $f['desde'];
        }
        if ($f['hasta'] !== '') {
            $donde[] = "s.fecha_radicacion < DATE_ADD(:hasta, INTERVAL 1 DAY)";
            $parametros['hasta'] = $f['hasta'];
        }
        if ($f['vencidas']) {
            $donde[] = "s.fecha_limite < CURDATE() AND s.estado IN ('radicada','asignada','visitada','en_revision','devuelta')";
        }

        return count($donde) ? " WHERE " . implode(' AND ', $donde) : "";
    }

    private const DESDE = " FROM solicitudes s
            INNER JOIN solicitantes so ON so.id_solicitante = s.id_solicitante
            INNER JOIN barrios b ON b.id_barrio = so.id_barrio
            INNER JOIN comunas cm ON cm.id_comuna = b.id_comuna
            INNER JOIN puntos_atencion p ON p.id_punto = s.id_punto
            LEFT JOIN cargas c ON c.id_carga = s.id_carga
            LEFT JOIN usuarios ue ON ue.id_usuario = c.id_encuestador ";

    private function enlazar($stmt, array $parametros) {
        foreach ($parametros as $k => $v) {
            $stmt->bindValue(':' . $k, $v, in_array($k, ['comuna', 'punto'], true) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }

    public function contar(array $filtros) {
        $parametros = [];
        $sql = "SELECT COUNT(*)" . self::DESDE . $this->condiciones($filtros, $parametros);
        $stmt = $this->conn->prepare($sql);
        $this->enlazar($stmt, $parametros);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    // limite = 0 devuelve todo (para exportar)
    public function listar(array $filtros, $limite = 0, $desplazamiento = 0) {
        $parametros = [];
        $sql = "SELECT s.id_solicitud, s.radicado, s.estado, s.fecha_radicacion, s.fecha_limite,
                       DATEDIFF(s.fecha_limite, CURDATE()) AS dias_restantes,
                       so.nombres, so.apellidos, so.tipo_documento, so.numero_documento, so.telefono,
                       so.direccion, b.nombre AS barrio, cm.nombre AS comuna,
                       p.nombre AS punto, c.id_carga,
                       CONCAT(ue.nombres, ' ', ue.apellidos) AS encuestador"
             . self::DESDE . $this->condiciones($filtros, $parametros)
             . " ORDER BY s.fecha_radicacion DESC, s.id_solicitud DESC";

        if ($limite > 0) {
            $sql .= " LIMIT " . (int) $limite . " OFFSET " . (int) $desplazamiento;
        } else {
            $sql .= " LIMIT 10000";
        }

        $stmt = $this->conn->prepare($sql);
        $this->enlazar($stmt, $parametros);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Conteo por estado de lo que se está filtrando (tarjetas de arriba)
    public function resumen(array $filtros) {
        $parametros = [];
        $sql = "SELECT COUNT(*) AS total,
                       SUM(s.estado = 'radicada') AS radicadas,
                       SUM(s.estado IN ('asignada','visitada','en_revision')) AS en_proceso,
                       SUM(s.estado IN ('apto','no_apto')) AS finalizadas,
                       SUM(s.fecha_limite < CURDATE()
                           AND s.estado IN ('radicada','asignada','visitada','en_revision','devuelta')) AS vencidas"
             . self::DESDE . $this->condiciones($filtros, $parametros);
        $stmt = $this->conn->prepare($sql);
        $this->enlazar($stmt, $parametros);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // ---------- Detalle de una solicitud ----------

    public function obtener($idSolicitud) {
        $sql = "SELECT s.id_solicitud, s.radicado, s.estado, s.fecha_radicacion, s.fecha_limite,
                       DATEDIFF(s.fecha_limite, CURDATE()) AS dias_restantes,
                       so.nombres, so.apellidos, so.tipo_documento, so.numero_documento,
                       so.telefono, so.correo, so.direccion,
                       b.nombre AS barrio, cm.nombre AS comuna, cm.zona,
                       p.nombre AS punto, pa.nombre AS punto_asignado,
                       CONCAT(ur.nombres, ' ', ur.apellidos) AS radicada_por,
                       c.id_carga, c.fecha_visita AS fecha_programada, c.estado AS estado_carga,
                       CONCAT(ue.nombres, ' ', ue.apellidos) AS encuestador,
                       g.latitud, g.longitud
                FROM solicitudes s
                INNER JOIN solicitantes so ON so.id_solicitante = s.id_solicitante
                INNER JOIN barrios b ON b.id_barrio = so.id_barrio
                INNER JOIN comunas cm ON cm.id_comuna = b.id_comuna
                INNER JOIN puntos_atencion p ON p.id_punto = s.id_punto
                LEFT JOIN puntos_atencion pa ON pa.id_punto = s.id_punto_asignado
                INNER JOIN usuarios ur ON ur.id_usuario = s.id_usuario_radica
                LEFT JOIN cargas c ON c.id_carga = s.id_carga
                LEFT JOIN usuarios ue ON ue.id_usuario = c.id_encuestador
                LEFT JOIN georreferenciacion g ON g.id_solicitud = s.id_solicitud
                WHERE s.id_solicitud = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $idSolicitud, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Línea de tiempo: cada cambio de estado con quién lo hizo
    public function historial($idSolicitud) {
        $stmt = $this->conn->prepare(
            "SELECT h.estado, h.cambiado_en, u.nombres, u.apellidos, r.nombre AS rol
             FROM historial_estados h
             INNER JOIN usuarios u ON u.id_usuario = h.id_usuario
             INNER JOIN roles r ON r.id_rol = u.id_rol
             WHERE h.id_solicitud = :id
             ORDER BY h.cambiado_en ASC, h.id_historial ASC"
        );
        $stmt->bindValue(':id', $idSolicitud, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Encuesta de la solicitud (si ya se visitó), con sus menores y revisiones
    public function encuesta($idSolicitud) {
        $stmt = $this->conn->prepare(
            "SELECT e.id_encuesta, e.fecha_visita, e.observaciones,
                    CONCAT(u.nombres, ' ', u.apellidos) AS encuestador
             FROM encuestas e
             INNER JOIN usuarios u ON u.id_usuario = e.id_encuestador
             WHERE e.id_solicitud = :id"
        );
        $stmt->bindValue(':id', $idSolicitud, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function menores($idEncuesta) {
        $stmt = $this->conn->prepare(
            "SELECT nombre, fecha_nacimiento, edad_declarada FROM menores
             WHERE id_encuesta = :id ORDER BY id_menor"
        );
        $stmt->bindValue(':id', $idEncuesta, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function revisiones($idEncuesta) {
        $stmt = $this->conn->prepare(
            "SELECT r.resultado, r.observaciones, r.revisada_en,
                    CONCAT(u.nombres, ' ', u.apellidos) AS revisor
             FROM revisiones r
             INNER JOIN usuarios u ON u.id_usuario = r.id_usuario_calidad
             WHERE r.id_encuesta = :id
             ORDER BY r.revisada_en DESC, r.id_revision DESC"
        );
        $stmt->bindValue(':id', $idEncuesta, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
