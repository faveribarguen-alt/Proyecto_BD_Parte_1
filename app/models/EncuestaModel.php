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
                         e.id_encuesta
                  FROM solicitudes s
                  INNER JOIN solicitantes so ON so.id_solicitante = s.id_solicitante
                  INNER JOIN barrios b ON b.id_barrio = so.id_barrio
                  INNER JOIN comunas cm ON cm.id_comuna = b.id_comuna
                  LEFT JOIN encuestas e ON e.id_solicitud = s.id_solicitud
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
}
?>
