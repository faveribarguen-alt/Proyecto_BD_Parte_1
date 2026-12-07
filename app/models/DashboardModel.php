<?php
require_once __DIR__ . '/../config/conexion.php';

class DashboardModel {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Los cuatro números de las tarjetas, en una sola consulta
    public function totales() {
        $query = "SELECT
                    (SELECT COUNT(*) FROM solicitudes) AS total,

                    (SELECT COUNT(*) FROM solicitudes
                    WHERE estado = 'radicada'
                    AND id_carga IS NULL) AS pendientes,

                    (SELECT COUNT(*) FROM v_solicitudes_por_vencer
                    WHERE dias_restantes < 0) AS vencidas,

                    (SELECT COUNT(*) FROM cargas
                    WHERE estado = 'en_campo') AS en_campo,

                    (SELECT COUNT(*) FROM cargas
                    WHERE estado = 'programada') AS programadas,

                    (SELECT COUNT(*) FROM solicitudes
                    WHERE estado IN ('apto', 'no_apto')) AS finalizadas,

                    (SELECT COUNT(*) FROM solicitudes
                    WHERE estado = 'devuelta') AS devueltas";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Solicitudes radicadas en cada uno de los últimos 7 días
    public function ultimosSieteDias() {
        $query = "SELECT DATE(fecha_radicacion) AS dia, COUNT(*) AS total
                  FROM solicitudes
                  WHERE fecha_radicacion >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                  GROUP BY DATE(fecha_radicacion)
                  ORDER BY dia ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //cuántas solicitudes hay en cada estado (todas las fechas)
    public function porEstado() {
        $query = "SELECT estado, COUNT(*) AS total
                  FROM solicitudes
                  GROUP BY estado";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //cuántas solicitudes hay en cada comuna 
    public function porComuna() {
        $query = "SELECT c.nombre AS comuna, COUNT(*) AS total
                  FROM solicitudes s
                  INNER JOIN solicitantes so ON so.id_solicitante = s.id_solicitante
                  INNER JOIN barrios b ON b.id_barrio = so.id_barrio
                  INNER JOIN comunas c ON c.id_comuna = b.id_comuna
                  GROUP BY c.nombre
                  ORDER BY total DESC;";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Solicitudes que requieren atención prioritaria
    public function alertasPrioritarias() {
        $query = "SELECT
                    id_solicitud,
                    radicado,
                    estado,
                    fecha_limite,
                    dias_restantes,
                    zona
                FROM v_solicitudes_por_vencer
                WHERE dias_restantes <= 3
                ORDER BY dias_restantes ASC
                LIMIT 10";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Últimos movimientos del sistema (cambios de estado de solicitudes)
    public function actividadReciente($limite = 8) {
        $query = "SELECT h.estado, h.cambiado_en, s.id_solicitud, s.radicado,
                         u.nombres, u.apellidos, r.nombre AS rol
                  FROM historial_estados h
                  INNER JOIN solicitudes s ON s.id_solicitud = h.id_solicitud
                  INNER JOIN usuarios u ON u.id_usuario = h.id_usuario
                  INNER JOIN roles r ON r.id_rol = u.id_rol
                  ORDER BY h.cambiado_en DESC, h.id_historial DESC
                  LIMIT " . (int) $limite;
        return $this->conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Cómo va cada encuestador: hojas, encuestas hechas y qué resultado tuvieron
    public function rendimientoEncuestadores($limite = 8) {
        $query = "SELECT u.id_usuario, u.nombres, u.apellidos,
                    (SELECT COUNT(*) FROM cargas c WHERE c.id_encuestador = u.id_usuario) AS hojas,
                    (SELECT COUNT(*) FROM encuestas e WHERE e.id_encuestador = u.id_usuario) AS encuestas,
                    (SELECT COUNT(*) FROM encuestas e INNER JOIN solicitudes s ON s.id_solicitud = e.id_solicitud
                      WHERE e.id_encuestador = u.id_usuario AND s.estado = 'apto') AS aptas,
                    (SELECT COUNT(*) FROM encuestas e INNER JOIN solicitudes s ON s.id_solicitud = e.id_solicitud
                      WHERE e.id_encuestador = u.id_usuario AND s.estado IN ('no_apto','devuelta')) AS rechazadas
                  FROM usuarios u
                  WHERE u.id_rol = 3 AND u.estado = 'activo'
                  HAVING hojas > 0 OR encuestas > 0
                  ORDER BY encuestas DESC, hojas DESC
                  LIMIT " . (int) $limite;
        return $this->conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
