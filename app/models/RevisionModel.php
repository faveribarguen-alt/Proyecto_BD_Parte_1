<?php
require_once __DIR__ . '/../config/conexion.php';

// Consultas del módulo de calidad: encuestas por revisar y su revisión
class RevisionModel {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Encuestas visitadas que todavía no tienen resultado, las más urgentes primero
    public function encuestasPorRevisar() {
        $query = "SELECT e.id_encuesta, e.fecha_visita,
                         s.radicado, s.fecha_limite,
                         so.nombres, so.apellidos,
                         ue.nombres AS enc_nombres, ue.apellidos AS enc_apellidos,
                         (SELECT COUNT(*) FROM menores m WHERE m.id_encuesta = e.id_encuesta) AS menores
                  FROM encuestas e
                  INNER JOIN solicitudes s ON s.id_solicitud = e.id_solicitud
                  INNER JOIN solicitantes so ON so.id_solicitante = s.id_solicitante
                  INNER JOIN usuarios ue ON ue.id_usuario = e.id_encuestador
                  WHERE s.estado = 'visitada'
                  ORDER BY s.fecha_limite ASC, e.id_encuesta ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Las últimas revisiones hechas
    public function revisionesRecientes() {
        $query = "SELECT r.id_revision, r.id_encuesta, r.resultado, r.observaciones, r.revisada_en,
                         s.radicado,
                         so.nombres, so.apellidos,
                         uc.nombres AS rev_nombres, uc.apellidos AS rev_apellidos
                  FROM revisiones r
                  INNER JOIN encuestas e ON e.id_encuesta = r.id_encuesta
                  INNER JOIN solicitudes s ON s.id_solicitud = e.id_solicitud
                  INNER JOIN solicitantes so ON so.id_solicitante = s.id_solicitante
                  INNER JOIN usuarios uc ON uc.id_usuario = r.id_usuario_calidad
                  ORDER BY r.revisada_en DESC, r.id_revision DESC
                  LIMIT 15";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Datos completos de una encuesta para revisarla
    public function obtenerEncuesta($idEncuesta) {
        $query = "SELECT e.id_encuesta, e.fecha_visita, e.observaciones,
                         s.radicado, s.estado, s.fecha_limite,
                         so.nombres, so.apellidos, so.telefono, so.direccion,
                         b.nombre AS barrio, cm.nombre AS comuna,
                         ue.nombres AS enc_nombres, ue.apellidos AS enc_apellidos
                  FROM encuestas e
                  INNER JOIN solicitudes s ON s.id_solicitud = e.id_solicitud
                  INNER JOIN solicitantes so ON so.id_solicitante = s.id_solicitante
                  INNER JOIN barrios b ON b.id_barrio = so.id_barrio
                  INNER JOIN comunas cm ON cm.id_comuna = b.id_comuna
                  INNER JOIN usuarios ue ON ue.id_usuario = e.id_encuestador
                  WHERE e.id_encuesta = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $idEncuesta, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function menoresDeEncuesta($idEncuesta) {
        $query = "SELECT nombre, fecha_nacimiento, edad_declarada
                  FROM menores WHERE id_encuesta = :id ORDER BY id_menor";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $idEncuesta, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Revisiones anteriores de la misma encuesta (si fue devuelta antes)
    public function historialDeEncuesta($idEncuesta) {
        $query = "SELECT r.resultado, r.observaciones, r.revisada_en,
                         uc.nombres, uc.apellidos
                  FROM revisiones r
                  INNER JOIN usuarios uc ON uc.id_usuario = r.id_usuario_calidad
                  WHERE r.id_encuesta = :id
                  ORDER BY r.revisada_en DESC, r.id_revision DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $idEncuesta, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Guarda el resultado de la revisión y actualiza el estado de la solicitud.
    // Todo en una transacción: o se guarda completo o no se guarda nada.
    public function guardarRevision($idEncuesta, $idCalidad, $resultado, $observaciones) {
        // Cada resultado de la revisión deja la solicitud en el mismo estado
        $estadosPermitidos = ['apto', 'no_apto', 'devuelta'];
        if (!in_array($resultado, $estadosPermitidos, true)) {
            return ['ok' => false, 'error' => 'Resultado no válido.'];
        }

        try {
            // TCL: inicio de la transacción
            $this->conn->beginTransaction();

            // Solo se revisa una encuesta cuya solicitud sigue "visitada"
            $stmt = $this->conn->prepare(
                "UPDATE solicitudes SET estado = :nuevo
                 WHERE estado = 'visitada'
                   AND id_solicitud = (SELECT id_solicitud FROM encuestas WHERE id_encuesta = :enc)"
            );
            $stmt->bindValue(':nuevo', $resultado);
            $stmt->bindValue(':enc', $idEncuesta, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() === 0) {
                $this->conn->rollBack();
                return ['ok' => false, 'error' => 'Esta encuesta ya fue revisada o no está disponible.'];
            }

            $stmt = $this->conn->prepare(
                "INSERT INTO revisiones (id_encuesta, id_usuario_calidad, resultado, observaciones)
                 VALUES (:enc, :usr, :res, :obs)"
            );
            $stmt->bindValue(':enc', $idEncuesta, PDO::PARAM_INT);
            $stmt->bindValue(':usr', $idCalidad, PDO::PARAM_INT);
            $stmt->bindValue(':res', $resultado);
            $stmt->bindValue(':obs', $observaciones === '' ? null : $observaciones);
            $stmt->execute();

            // Constancia del cambio de estado
            $stmt = $this->conn->prepare(
                "INSERT INTO historial_estados (id_solicitud, estado, id_usuario)
                 SELECT id_solicitud, :nuevo, :usr FROM encuestas WHERE id_encuesta = :enc"
            );
            $stmt->bindValue(':nuevo', $resultado);
            $stmt->bindValue(':usr', $idCalidad, PDO::PARAM_INT);
            $stmt->bindValue(':enc', $idEncuesta, PDO::PARAM_INT);
            $stmt->execute();

            // TCL: todo salió bien, se confirma
            $this->conn->commit();
            return ['ok' => true];

        } catch (PDOException $e) {
            // TCL: algo falló, se deshace todo
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log($e->getMessage());
            return ['ok' => false, 'error' => 'No se pudo guardar la revisión. Intenta de nuevo.'];
        }
    }
}
?>
