<?php
require_once __DIR__ . '/../models/EncuestaModel.php';
require_once __DIR__ . '/../models/RevisionModel.php';
require_once __DIR__ . '/../config/AuthHelper.php';

class EncuestadorController {

    // Pantalla inicial: las hojas de ruta del encuestador
    public function mostrarPanel() {
        requerirRol([3]); // Solo encuestador

        $modelo = new EncuestaModel();
        $hojas = $modelo->hojasDelEncuestador((int) $_SESSION['id_usuario']);
        $pendientes = $modelo->visitasPendientes((int) $_SESSION['id_usuario']);

        require_once __DIR__ . '/../views/encuestador/panel.php';
    }

    // Las visitas de una hoja de ruta
    public function mostrarHoja() {
        requerirRol([3]);

        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        $modelo = new EncuestaModel();
        $hoja = $id ? $modelo->obtenerHoja($id, (int) $_SESSION['id_usuario']) : false;

        if (!$hoja) {
            http_response_code(404);
            echo "<h2>Hoja de ruta no encontrada.</h2><a href='index.php?action=panel_encuestador'>Volver</a>";
            exit();
        }

        $visitas = $modelo->visitasDeHoja($id);
        require_once __DIR__ . '/../views/encuestador/hoja.php';
    }

    // Formulario para registrar la encuesta de una visita
    public function nuevaEncuesta() {
        requerirRol([3]);

        $idSolicitud = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        $visita = $this->visitaDisponible($idSolicitud);

        $errores = [];
        $viejo = [];
        $csrf = tokenCsrf();
        $ahora = (new DateTime('now'))->format('Y-m-d\TH:i');

        require_once __DIR__ . '/../views/encuestador/encuesta_form.php';
    }

    // Recibe el formulario, lo valida y guarda la encuesta
    public function guardarEncuesta() {
        requerirRol([3]);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validarCsrf()) {
            guardarMensaje('error', 'La solicitud no es válida. Intenta de nuevo.');
            header("Location: index.php?action=panel_encuestador");
            exit();
        }

        $idSolicitud = filter_var($_POST['id_solicitud'] ?? '', FILTER_VALIDATE_INT);
        $visita = $this->visitaDisponible($idSolicitud);

        // Lo que escribió el encuestador (para no perderlo si hay errores)
        $viejo = [
            'fecha_visita'  => $_POST['fecha_visita'] ?? '',
            'observaciones' => trim($_POST['observaciones'] ?? ''),
            'menores'       => []
        ];
        $nombres = $_POST['menor_nombre'] ?? [];
        $fechas  = $_POST['menor_fecha'] ?? [];
        $edades  = $_POST['menor_edad'] ?? [];
        if (is_array($nombres) && is_array($fechas) && is_array($edades)) {
            foreach ($nombres as $i => $nombre) {
                $viejo['menores'][] = [
                    'nombre'           => trim((string) $nombre),
                    'fecha_nacimiento' => (string) ($fechas[$i] ?? ''),
                    'edad_declarada'   => (string) ($edades[$i] ?? '')
                ];
            }
        }

        $errores = $this->validar($viejo);

        if (count($errores) === 0) {
            $fechaVisita = DateTime::createFromFormat('Y-m-d\TH:i', $viejo['fecha_visita'])->format('Y-m-d H:i:s');
            $modelo = new EncuestaModel();
            $resultado = $modelo->guardarEncuesta(
                $idSolicitud, (int) $_SESSION['id_usuario'], $fechaVisita, $viejo['observaciones'], $viejo['menores']
            );

            if ($resultado['ok']) {
                $texto = 'Encuesta registrada.';
                if ($resultado['hoja_cerrada']) {
                    $texto .= ' Completaste todas las visitas de la hoja de ruta.';
                }
                guardarMensaje('ok', $texto);
                header("Location: index.php?action=hoja_encuestador&id=" . $resultado['id_carga']);
                exit();
            }
            $errores[] = $resultado['error'];
        }

        // Si hubo errores, se vuelve a mostrar el formulario con lo que ya escribió
        $csrf = tokenCsrf();
        $ahora = (new DateTime('now'))->format('Y-m-d\TH:i');
        require_once __DIR__ . '/../views/encuestador/encuesta_form.php';
    }

    // Comprueba que la visita sea de este encuestador y se pueda registrar; si no, lo devuelve al panel
    private function visitaDisponible($idSolicitud) {
        $visita = $idSolicitud
            ? (new EncuestaModel())->obtenerVisita($idSolicitud, (int) $_SESSION['id_usuario'])
            : false;

        if (!$visita) {
            guardarMensaje('error', 'Esa visita no existe o no es tuya.');
            header("Location: index.php?action=panel_encuestador");
            exit();
        }
        if ($visita['estado_carga'] !== 'en_campo') {
            guardarMensaje('error', 'Todavía no puedes registrar encuestas: ventanilla debe entregarte la hoja de ruta.');
            header("Location: index.php?action=hoja_encuestador&id=" . (int) $visita['id_carga']);
            exit();
        }
        if ($visita['estado'] !== 'asignada') {
            guardarMensaje('error', 'La encuesta de esta visita ya fue registrada.');
            header("Location: index.php?action=hoja_encuestador&id=" . (int) $visita['id_carga']);
            exit();
        }
        return $visita;
    }

    // Revisa los datos del formulario y devuelve la lista de errores (vacía si todo está bien)
    private function validar(array &$datos) {
        $errores = [];

        $fechaVisita = DateTime::createFromFormat('Y-m-d\TH:i', $datos['fecha_visita']);
        if (!$fechaVisita || $fechaVisita->format('Y-m-d\TH:i') !== $datos['fecha_visita']) {
            $errores[] = 'La fecha y hora de la visita no son válidas.';
        } elseif ($fechaVisita > new DateTime('+5 minutes')) {
            $errores[] = 'La fecha de la visita no puede ser futura.';
        }

        if (strlen($datos['observaciones']) > 1000) {
            $errores[] = 'Las observaciones no pueden pasar de 1000 caracteres.';
        }

        if (count($datos['menores']) > 10) {
            $errores[] = 'Máximo 10 menores por encuesta.';
        }

        foreach ($datos['menores'] as $i => &$m) {
            $n = $i + 1;

            if ($m['nombre'] === '' || mb_strlen($m['nombre']) > 100) {
                $errores[] = "Menor $n: escribe el nombre (máximo 100 caracteres).";
            }

            $nacimiento = DateTime::createFromFormat('!Y-m-d', $m['fecha_nacimiento']);
            $nacimientoOk = $nacimiento && $nacimiento->format('Y-m-d') === $m['fecha_nacimiento'];
            if (!$nacimientoOk) {
                $errores[] = "Menor $n: la fecha de nacimiento no es válida.";
            }

            $edad = filter_var($m['edad_declarada'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 17]]);
            if ($edad === false) {
                $errores[] = "Menor $n: la edad debe ser un número entre 0 y 17.";
            }

            // Error típico del formato impreso: la edad no corresponde a la fecha de nacimiento
            if ($nacimientoOk && $edad !== false && $fechaVisita) {
                if ($nacimiento > $fechaVisita) {
                    $errores[] = "Menor $n: la fecha de nacimiento es posterior a la visita.";
                } elseif ($nacimiento->diff($fechaVisita)->y !== $edad) {
                    $errores[] = "Menor $n: la edad declarada no coincide con la fecha de nacimiento.";
                }
            }

            if ($edad !== false) {
                $m['edad_declarada'] = $edad;
            }
        }
        unset($m);

        return $errores;
    }

    // Historial de las encuestas del encuestador y cómo las calificó calidad
    public function misEncuestas() {
        requerirRol([3]);

        $idEncuestador = (int) $_SESSION['id_usuario'];
        $estado = $_GET['estado'] ?? '';
        $texto = mb_substr(trim($_GET['q'] ?? ''), 0, 60);

        $modelo = new EncuestaModel();
        $resumen = $modelo->resumenEncuestas($idEncuestador);
        $encuestas = $modelo->misEncuestas($idEncuestador, $estado, $texto);

        // Porcentaje de aprobación sobre las que ya fueron calificadas
        $calificadas = (int) $resumen['aptas'] + (int) $resumen['no_aptas'] + (int) $resumen['devueltas'];
        $tasa = $calificadas > 0 ? round((int) $resumen['aptas'] * 100 / $calificadas) : null;

        require_once __DIR__ . '/../views/encuestador/mis_encuestas.php';
    }

    // Detalle de una encuesta propia, con lo que respondió calidad
    public function verEncuesta() {
        requerirRol([3]);

        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        $modelo = new EncuestaModel();
        $encuesta = $id ? $modelo->obtenerEncuestaPropia($id, (int) $_SESSION['id_usuario']) : false;

        if (!$encuesta) {
            guardarMensaje('error', 'Esa encuesta no existe o no es tuya.');
            header("Location: index.php?action=encuestador_encuestas");
            exit();
        }

        $calidad = new RevisionModel();
        $menores = $calidad->menoresDeEncuesta($id);
        $historial = $calidad->historialDeEncuesta($id);

        require_once __DIR__ . '/../views/encuestador/encuesta_ver.php';
    }
}
?>
