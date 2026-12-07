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

    // ---------- Historial completo de revisiones ----------

    public function encuestadores() {
        return $this->conn->query(
            "SELECT DISTINCT u.id_usuario, u.nombres, u.apellidos
             FROM encuestas e INNER JOIN usuarios u ON u.id_usuario = e.id_encuestador
             ORDER BY u.nombres"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    private function condicionesHistorial(array $f, array &$p) {
        $donde = [];
        if ($f['q'] !== '') {
            $donde[] = "(s.radicado LIKE :q1 OR so.nombres LIKE :q2 OR so.apellidos LIKE :q3
                         OR CONCAT(so.nombres, ' ', so.apellidos) LIKE :q4)";
            foreach (['q1', 'q2', 'q3', 'q4'] as $k) { $p[$k] = '%' . $f['q'] . '%'; }
        }
        if (in_array($f['resultado'], ['apto', 'no_apto', 'devuelta'], true)) {
            $donde[] = "r.resultado = :resultado";
            $p['resultado'] = $f['resultado'];
        }
        if ($f['encuestador'] > 0) {
            $donde[] = "e.id_encuestador = :encuestador";
            $p['encuestador'] = $f['encuestador'];
        }
        if ($f['desde'] !== '') {
            $donde[] = "r.revisada_en >= :desde";
            $p['desde'] = $f['desde'];
        }
        if ($f['hasta'] !== '') {
            $donde[] = "r.revisada_en < DATE_ADD(:hasta, INTERVAL 1 DAY)";
            $p['hasta'] = $f['hasta'];
        }
        return count($donde) ? " WHERE " . implode(' AND ', $donde) : "";
    }

    private const DESDE_HISTORIAL = " FROM revisiones r
            INNER JOIN encuestas e ON e.id_encuesta = r.id_encuesta
            INNER JOIN solicitudes s ON s.id_solicitud = e.id_solicitud
            INNER JOIN solicitantes so ON so.id_solicitante = s.id_solicitante
            INNER JOIN usuarios ue ON ue.id_usuario = e.id_encuestador
            INNER JOIN usuarios uc ON uc.id_usuario = r.id_usuario_calidad ";

    private function enlazarHistorial($stmt, array $p) {
        foreach ($p as $k => $v) {
            $stmt->bindValue(':' . $k, $v, $k === 'encuestador' ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }

    public function contarHistorial(array $filtros) {
        $p = [];
        $stmt = $this->conn->prepare("SELECT COUNT(*)" . self::DESDE_HISTORIAL . $this->condicionesHistorial($filtros, $p));
        $this->enlazarHistorial($stmt, $p);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function historial(array $filtros, $limite, $desplazamiento) {
        $p = [];
        $sql = "SELECT r.id_revision, r.id_encuesta, r.resultado, r.observaciones, r.revisada_en,
                       s.radicado, s.estado AS estado_solicitud,
                       so.nombres, so.apellidos,
                       ue.nombres AS enc_nombres, ue.apellidos AS enc_apellidos,
                       uc.nombres AS rev_nombres, uc.apellidos AS rev_apellidos"
             . self::DESDE_HISTORIAL . $this->condicionesHistorial($filtros, $p)
             . " ORDER BY r.revisada_en DESC, r.id_revision DESC
                 LIMIT " . (int) $limite . " OFFSET " . (int) $desplazamiento;
        $stmt = $this->conn->prepare($sql);
        $this->enlazarHistorial($stmt, $p);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ---------- Indicadores ----------

    public function totalesRevisiones() {
        $query = "SELECT COUNT(*) AS total,
                         COALESCE(SUM(resultado = 'apto'), 0) AS aptas,
                         COALESCE(SUM(resultado = 'no_apto'), 0) AS no_aptas,
                         COALESCE(SUM(resultado = 'devuelta'), 0) AS devueltas
                  FROM revisiones";
        return $this->conn->query($query)->fetch(PDO::FETCH_ASSOC);
    }

    // Pendientes cuyos menores tienen una edad que no corresponde a su fecha de nacimiento
    public function pendientesConEdadIncorrecta() {
        $query = "SELECT COUNT(DISTINCT e.id_encuesta)
                  FROM encuestas e
                  INNER JOIN solicitudes s ON s.id_solicitud = e.id_solicitud AND s.estado = 'visitada'
                  INNER JOIN menores m ON m.id_encuesta = e.id_encuesta
                  WHERE TIMESTAMPDIFF(YEAR, m.fecha_nacimiento, e.fecha_visita) <> m.edad_declarada";
        return (int) $this->conn->query($query)->fetchColumn();
    }

    // Revisiones por día en los últimos 14 días, separadas por resultado
    public function revisionesPorDia() {
        $query = "SELECT DATE(revisada_en) AS dia,
                         SUM(resultado = 'apto') AS aptas,
                         SUM(resultado = 'no_apto') AS no_aptas,
                         SUM(resultado = 'devuelta') AS devueltas
                  FROM revisiones
                  WHERE revisada_en >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
                  GROUP BY DATE(revisada_en)
                  ORDER BY dia ASC";
        return $this->conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Calidad del trabajo de cada encuestador según las revisiones recibidas
    public function calidadPorEncuestador() {
        $query = "SELECT u.id_usuario, u.nombres, u.apellidos,
                         COUNT(r.id_revision) AS total,
                         SUM(r.resultado = 'apto') AS aptas,
                         SUM(r.resultado = 'no_apto') AS no_aptas,
                         SUM(r.resultado = 'devuelta') AS devueltas
                  FROM revisiones r
                  INNER JOIN encuestas e ON e.id_encuesta = r.id_encuesta
                  INNER JOIN usuarios u ON u.id_usuario = e.id_encuestador
                  GROUP BY u.id_usuario, u.nombres, u.apellidos
                  ORDER BY total DESC, u.nombres ASC";
        return $this->conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Cuántas revisiones hizo cada persona de calidad
    public function productividadRevisores() {
        $query = "SELECT u.nombres, u.apellidos, COUNT(*) AS total
                  FROM revisiones r
                  INNER JOIN usuarios u ON u.id_usuario = r.id_usuario_calidad
                  GROUP BY u.id_usuario, u.nombres, u.apellidos
                  ORDER BY total DESC LIMIT 6";
        return $this->conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
