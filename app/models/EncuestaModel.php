<?php
require_once __DIR__ . '/../config/conexion.php';

// Consultas del módulo del encuestador: sus hojas de ruta y las encuestas que registra
class EncuestaModel {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Hojas de ruta del encuestador, con cuántas visitas tiene y cuántas ya realizó
    public function hojasDelEncuestador($idEncuestador) {
        $query = "SELECT c.id_carga, c.fecha_visita, c.estado,
                         COUNT(s.id_solicitud) AS total,
                         COUNT(e.id_encuesta) AS realizadas
                  FROM cargas c
                  LEFT JOIN solicitudes s ON s.id_carga = c.id_carga
                  LEFT JOIN encuestas e ON e.id_solicitud = s.id_solicitud
                  WHERE c.id_encuestador = :id
                  GROUP BY c.id_carga, c.fecha_visita, c.estado
                  ORDER BY c.fecha_visita DESC, c.id_carga DESC
                  LIMIT 30";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $idEncuestador, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Una hoja de ruta, solo si es de este encuestador
    public function obtenerHoja($idCarga, $idEncuestador) {
        $query = "SELECT id_carga, fecha_visita, estado
                  FROM cargas
                  WHERE id_carga = :carga AND id_encuestador = :enc";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':carga', $idCarga, PDO::PARAM_INT);
        $stmt->bindValue(':enc', $idEncuestador, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Las visitas de una hoja, indicando si ya tienen encuesta
    public function visitasDeHoja($idCarga) {
        $query = "SELECT s.id_solicitud, s.radicado, s.estado, s.fecha_limite,
                         so.nombres, so.apellidos, so.telefono, so.direccion,
                         b.nombre AS barrio, cm.nombre AS comuna,
                         e.id_encuesta, g.latitud, g.longitud
                  FROM solicitudes s
                  INNER JOIN solicitantes so ON so.id_solicitante = s.id_solicitante
                  INNER JOIN barrios b ON b.id_barrio = so.id_barrio
                  INNER JOIN comunas cm ON cm.id_comuna = b.id_comuna
                  LEFT JOIN encuestas e ON e.id_solicitud = s.id_solicitud
                  LEFT JOIN georreferenciacion g ON g.id_solicitud = s.id_solicitud
                  WHERE s.id_carga = :carga
                  ORDER BY cm.id_comuna, b.nombre, so.direccion";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':carga', $idCarga, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Una visita, solo si pertenece a una hoja de este encuestador
    public function obtenerVisita($idSolicitud, $idEncuestador) {
        $query = "SELECT s.id_solicitud, s.radicado, s.estado, s.id_carga,
                         c.estado AS estado_carga,
                         so.nombres, so.apellidos, so.telefono, so.direccion,
                         b.nombre AS barrio, cm.nombre AS comuna
                  FROM solicitudes s
                  INNER JOIN cargas c ON c.id_carga = s.id_carga
                  INNER JOIN solicitantes so ON so.id_solicitante = s.id_solicitante
                  INNER JOIN barrios b ON b.id_barrio = so.id_barrio
                  INNER JOIN comunas cm ON cm.id_comuna = b.id_comuna
                  WHERE s.id_solicitud = :sol AND c.id_encuestador = :enc";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':sol', $idSolicitud, PDO::PARAM_INT);
        $stmt->bindValue(':enc', $idEncuestador, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Guarda la encuesta con sus menores. Todo ocurre en una transacción:
    // o se guarda completo o no se guarda nada.
    public function guardarEncuesta($idSolicitud, $idEncuestador, $fechaVisita, $observaciones, array $menores) {
        try {
            // TCL: inicio de la transacción
            $this->conn->beginTransaction();

            // La solicitud pasa a "visitada" solo si sigue "asignada" y su hoja es de este encuestador y está en campo
            $stmt = $this->conn->prepare(
                "UPDATE solicitudes SET estado = 'visitada'
                 WHERE id_solicitud = :sol AND estado = 'asignada'
                   AND id_carga IN (SELECT id_carga FROM cargas
                                    WHERE id_encuestador = :enc AND estado = 'en_campo')"
            );
            $stmt->bindValue(':sol', $idSolicitud, PDO::PARAM_INT);
            $stmt->bindValue(':enc', $idEncuestador, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() === 0) {
                $this->conn->rollBack();
                return ['ok' => false, 'error' => 'Esta visita ya fue registrada o no está disponible.'];
            }

            // La encuesta queda con el nombre (id) del encuestador que la hizo
            $stmt = $this->conn->prepare(
                "INSERT INTO encuestas (id_solicitud, id_encuestador, fecha_visita, observaciones)
                 VALUES (:sol, :enc, :fecha, :obs)"
            );
            $stmt->bindValue(':sol', $idSolicitud, PDO::PARAM_INT);
            $stmt->bindValue(':enc', $idEncuestador, PDO::PARAM_INT);
            $stmt->bindValue(':fecha', $fechaVisita);
            $stmt->bindValue(':obs', $observaciones === '' ? null : $observaciones);
            $stmt->execute();
            $idEncuesta = (int) $this->conn->lastInsertId();

            // Un registro por cada menor encuestado
            $stmt = $this->conn->prepare(
                "INSERT INTO menores (id_encuesta, nombre, fecha_nacimiento, edad_declarada)
                 VALUES (:enc, :nombre, :nacimiento, :edad)"
            );
            foreach ($menores as $m) {
                $stmt->bindValue(':enc', $idEncuesta, PDO::PARAM_INT);
                $stmt->bindValue(':nombre', $m['nombre']);
                $stmt->bindValue(':nacimiento', $m['fecha_nacimiento']);
                $stmt->bindValue(':edad', $m['edad_declarada'], PDO::PARAM_INT);
                $stmt->execute();
            }

            // Queda constancia del cambio de estado
            $stmt = $this->conn->prepare(
                "INSERT INTO historial_estados (id_solicitud, estado, id_usuario)
                 VALUES (:sol, 'visitada', :usr)"
            );
            $stmt->bindValue(':sol', $idSolicitud, PDO::PARAM_INT);
            $stmt->bindValue(':usr', $idEncuestador, PDO::PARAM_INT);
            $stmt->execute();

            // Si ya no quedan visitas por hacer en la hoja, la hoja se cierra
            $stmt = $this->conn->prepare("SELECT id_carga FROM solicitudes WHERE id_solicitud = :sol");
            $stmt->bindValue(':sol', $idSolicitud, PDO::PARAM_INT);
            $stmt->execute();
            $idCarga = (int) $stmt->fetchColumn();

            $stmt = $this->conn->prepare(
                "SELECT COUNT(*) FROM solicitudes WHERE id_carga = :carga AND estado = 'asignada'"
            );
            $stmt->bindValue(':carga', $idCarga, PDO::PARAM_INT);
            $stmt->execute();
            $quedan = (int) $stmt->fetchColumn();

            if ($quedan === 0) {
                $stmt = $this->conn->prepare("UPDATE cargas SET estado = 'cerrada' WHERE id_carga = :carga");
                $stmt->bindValue(':carga', $idCarga, PDO::PARAM_INT);
                $stmt->execute();
            }

            // TCL: todo salió bien, se confirma
            $this->conn->commit();
            return ['ok' => true, 'id_carga' => $idCarga, 'hoja_cerrada' => ($quedan === 0)];

        } catch (PDOException $e) {
            // TCL: algo falló, se deshace todo
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log($e->getMessage());
            return ['ok' => false, 'error' => 'No se pudo guardar la encuesta. Intenta de nuevo.'];
        }
    }

    // ---------- Mis encuestas (historial del encuestador) ----------

    // Cuántas encuestas lleva y cómo les fue
    public function resumenEncuestas($idEncuestador) {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(s.estado = 'visitada'), 0) AS en_revision,
                    COALESCE(SUM(s.estado = 'apto'), 0) AS aptas,
                    COALESCE(SUM(s.estado = 'no_apto'), 0) AS no_aptas,
                    COALESCE(SUM(s.estado = 'devuelta'), 0) AS devueltas
             FROM encuestas e
             INNER JOIN solicitudes s ON s.id_solicitud = e.id_solicitud
             WHERE e.id_encuestador = :id"
        );
        $stmt->bindValue(':id', $idEncuestador, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Encuestas del encuestador con su estado y la última observación de calidad
    public function misEncuestas($idEncuestador, $estado, $texto) {
        $donde = "WHERE e.id_encuestador = :id";
        if (in_array($estado, ['visitada', 'apto', 'no_apto', 'devuelta'], true)) {
            $donde .= " AND s.estado = :estado";
        }
        if ($texto !== '') {
            $donde .= " AND (s.radicado LIKE :q1 OR so.nombres LIKE :q2 OR so.apellidos LIKE :q3
                             OR CONCAT(so.nombres, ' ', so.apellidos) LIKE :q4)";
        }

        $sql = "SELECT e.id_encuesta, e.fecha_visita, s.radicado, s.estado,
                       so.nombres, so.apellidos, so.direccion,
                       b.nombre AS barrio, cm.nombre AS comuna,
                       (SELECT COUNT(*) FROM menores m WHERE m.id_encuesta = e.id_encuesta) AS menores,
                       (SELECT r.observaciones FROM revisiones r WHERE r.id_encuesta = e.id_encuesta
                         ORDER BY r.revisada_en DESC, r.id_revision DESC LIMIT 1) AS observacion_calidad
                FROM encuestas e
                INNER JOIN solicitudes s ON s.id_solicitud = e.id_solicitud
                INNER JOIN solicitantes so ON so.id_solicitante = s.id_solicitante
                INNER JOIN barrios b ON b.id_barrio = so.id_barrio
                INNER JOIN comunas cm ON cm.id_comuna = b.id_comuna
                $donde
                ORDER BY e.fecha_visita DESC, e.id_encuesta DESC
                LIMIT 200";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $idEncuestador, PDO::PARAM_INT);
        if (strpos($donde, ':estado') !== false) { $stmt->bindValue(':estado', $estado); }
        if ($texto !== '') {
            foreach (['q1', 'q2', 'q3', 'q4'] as $k) { $stmt->bindValue(':' . $k, '%' . $texto . '%'); }
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Una encuesta, solo si la hizo este encuestador
    public function obtenerEncuestaPropia($idEncuesta, $idEncuestador) {
        $stmt = $this->conn->prepare(
            "SELECT e.id_encuesta, e.fecha_visita, e.observaciones,
                    s.id_solicitud, s.id_carga, s.radicado, s.estado, s.fecha_limite,
                    so.nombres, so.apellidos, so.telefono, so.direccion,
                    b.nombre AS barrio, cm.nombre AS comuna
             FROM encuestas e
             INNER JOIN solicitudes s ON s.id_solicitud = e.id_solicitud
             INNER JOIN solicitantes so ON so.id_solicitante = s.id_solicitante
             INNER JOIN barrios b ON b.id_barrio = so.id_barrio
             INNER JOIN comunas cm ON cm.id_comuna = b.id_comuna
             WHERE e.id_encuesta = :enc AND e.id_encuestador = :usr"
        );
        $stmt->bindValue(':enc', $idEncuesta, PDO::PARAM_INT);
        $stmt->bindValue(':usr', $idEncuestador, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Visitas por hacer en hojas que ya están en campo, las que vencen primero arriba
    public function visitasPendientes($idEncuestador, $limite = 5) {
        $stmt = $this->conn->prepare(
            "SELECT s.id_solicitud, s.radicado, s.fecha_limite, c.id_carga,
                    DATEDIFF(s.fecha_limite, CURDATE()) AS dias_restantes,
                    so.nombres, so.apellidos, so.direccion, b.nombre AS barrio
             FROM solicitudes s
             INNER JOIN cargas c ON c.id_carga = s.id_carga
             INNER JOIN solicitantes so ON so.id_solicitante = s.id_solicitante
             INNER JOIN barrios b ON b.id_barrio = so.id_barrio
             WHERE c.id_encuestador = :id AND c.estado = 'en_campo' AND s.estado = 'asignada'
             ORDER BY s.fecha_limite ASC, s.id_solicitud ASC
             LIMIT " . (int) $limite
        );
        $stmt->bindValue(':id', $idEncuestador, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
