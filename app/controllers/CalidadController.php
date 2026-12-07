<?php
require_once __DIR__ . '/../models/RevisionModel.php';
require_once __DIR__ . '/../config/AuthHelper.php';

class CalidadController {

    // Pantalla inicial: encuestas por revisar y últimas revisiones
    public function mostrarPanel() {
        requerirRol([4]); // Solo calidad

        $modelo = new RevisionModel();
        $pendientes = $modelo->encuestasPorRevisar();
        $recientes = $modelo->revisionesRecientes();
        $hoy = new DateTime('today');

        require_once __DIR__ . '/../views/calidad/panel.php';
    }

    // Detalle de una encuesta con el formulario de revisión
    public function revisar() {
        requerirRol([4]);

        $idEncuesta = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        $datos = $this->cargarDatos($idEncuesta);

        $encuesta = $datos['encuesta'];
        $menores = $datos['menores'];
        $alertas = $datos['alertas'];
        $historial = $datos['historial'];
        $errores = [];
        $viejo = ['resultado' => '', 'observaciones' => ''];
        $csrf = tokenCsrf();

        require_once __DIR__ . '/../views/calidad/revisar.php';
    }

    // Recibe la revisión, la valida y la guarda
    public function guardarRevision() {
        requerirRol([4]);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validarCsrf()) {
            guardarMensaje('error', 'La solicitud no es válida. Intenta de nuevo.');
            header("Location: index.php?action=panel_calidad");
            exit();
        }

        $idEncuesta = filter_var($_POST['id_encuesta'] ?? '', FILTER_VALIDATE_INT);
        $datos = $this->cargarDatos($idEncuesta);

        $viejo = [
            'resultado'     => $_POST['resultado'] ?? '',
            'observaciones' => trim($_POST['observaciones'] ?? '')
        ];

        $errores = [];
        if (!in_array($viejo['resultado'], ['apto', 'no_apto', 'devuelta'], true)) {
            $errores[] = 'Elige un resultado: apto, no apto o devuelta.';
        } elseif ($viejo['resultado'] !== 'apto' && mb_strlen($viejo['observaciones']) < 5) {
            $errores[] = 'Si la encuesta no es apta o se devuelve, explica el motivo en las observaciones.';
        }
        if (mb_strlen($viejo['observaciones']) > 255) {
            $errores[] = 'Las observaciones no pueden pasar de 255 caracteres.';
        }

        if (count($errores) === 0) {
            $modelo = new RevisionModel();
            $resultado = $modelo->guardarRevision(
                $idEncuesta, (int) $_SESSION['id_usuario'], $viejo['resultado'], $viejo['observaciones']
            );

            if ($resultado['ok']) {
                $nombres = ['apto' => 'APTA', 'no_apto' => 'NO APTA', 'devuelta' => 'DEVUELTA'];
                guardarMensaje('ok', 'Revisión guardada: la encuesta quedó ' . $nombres[$viejo['resultado']] . '.');
                header("Location: index.php?action=panel_calidad");
                exit();
            }
            $errores[] = $resultado['error'];
        }

        $encuesta = $datos['encuesta'];
        $menores = $datos['menores'];
        $alertas = $datos['alertas'];
        $historial = $datos['historial'];
        $csrf = tokenCsrf();

        require_once __DIR__ . '/../views/calidad/revisar.php';
    }

    // Busca la encuesta y calcula las alertas automáticas; si no se puede revisar, vuelve al panel
    private function cargarDatos($idEncuesta) {
        $modelo = new RevisionModel();
        $encuesta = $idEncuesta ? $modelo->obtenerEncuesta($idEncuesta) : false;

        if (!$encuesta) {
            guardarMensaje('error', 'Esa encuesta no existe.');
            header("Location: index.php?action=panel_calidad");
            exit();
        }
        if ($encuesta['estado'] !== 'visitada') {
            guardarMensaje('error', 'Esa encuesta ya fue revisada.');
            header("Location: index.php?action=panel_calidad");
            exit();
        }

        [$menores, $alertas] = $this->calcularEdades($encuesta, $modelo->menoresDeEncuesta($idEncuesta));

        return [
            'encuesta'  => $encuesta,
            'menores'   => $menores,
            'alertas'   => $alertas,
            'historial' => $modelo->historialDeEncuesta($idEncuesta)
        ];
    }

    // Revisión automática: la edad debe corresponder a la fecha de nacimiento el día de la visita
    private function calcularEdades(array $encuesta, array $menores) {
        $alertas = [];
        $fechaVisita = new DateTime($encuesta['fecha_visita']);

        foreach ($menores as $i => $m) {
            $nacimiento = new DateTime($m['fecha_nacimiento']);
            if ($nacimiento > $fechaVisita) {
                $menores[$i]['edad_calculada'] = null;
                $alertas[] = $m['nombre'] . ': la fecha de nacimiento es posterior a la visita.';
                continue;
            }
            $calculada = $nacimiento->diff($fechaVisita)->y;
            $menores[$i]['edad_calculada'] = $calculada;
            if ($calculada !== (int) $m['edad_declarada']) {
                $alertas[] = $m['nombre'] . ': declara ' . (int) $m['edad_declarada']
                           . ' años, pero por su fecha de nacimiento tiene ' . $calculada . '.';
            }
        }

        if (count($menores) === 0) {
            $alertas[] = 'La encuesta no tiene menores registrados.';
        }

        return [$menores, $alertas];
    }

    // Historial completo de revisiones, con filtros y páginas
    public function historial() {
        requerirRol([4]);

        $fecha = function ($v) {
            $d = DateTime::createFromFormat('!Y-m-d', (string) $v);
            return ($d && $d->format('Y-m-d') === $v) ? $v : '';
        };
        $filtros = [
            'q'           => mb_substr(trim($_GET['q'] ?? ''), 0, 60),
            'resultado'   => $_GET['resultado'] ?? '',
            'encuestador' => (int) ($_GET['encuestador'] ?? 0),
            'desde'       => $fecha($_GET['desde'] ?? ''),
            'hasta'       => $fecha($_GET['hasta'] ?? '')
        ];

        $modelo = new RevisionModel();
        $porPagina = 15;
        $total = $modelo->contarHistorial($filtros);
        $pagina = min(max(1, (int) ($_GET['pagina'] ?? 1)), max(1, (int) ceil($total / $porPagina)));
        $revisiones = $modelo->historial($filtros, $porPagina, ($pagina - 1) * $porPagina);
        $encuestadores = $modelo->encuestadores();
        $totales = $modelo->totalesRevisiones();

        $parametros = ['action' => 'calidad_historial'];
        foreach ($filtros as $k => $v) {
            if ($v !== '' && $v !== 0) { $parametros[$k] = $v; }
        }

        require_once __DIR__ . '/../views/calidad/historial.php';
    }

    // Una encuesta en modo lectura (ya revisada o pendiente)
    public function detalle() {
        requerirRol([4]);

        $idEncuesta = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        $modelo = new RevisionModel();
        $encuesta = $idEncuesta ? $modelo->obtenerEncuesta($idEncuesta) : false;

        if (!$encuesta) {
            guardarMensaje('error', 'Esa encuesta no existe.');
            header("Location: index.php?action=calidad_historial");
            exit();
        }

        [$menores, $alertas] = $this->calcularEdades($encuesta, $modelo->menoresDeEncuesta($idEncuesta));
        $historial = $modelo->historialDeEncuesta($idEncuesta);

        require_once __DIR__ . '/../views/calidad/detalle.php';
    }

    // Indicadores de calidad: resultados, tendencia y desempeño por encuestador
    public function indicadores() {
        requerirRol([4]);

        $modelo = new RevisionModel();
        $totales = $modelo->totalesRevisiones();
        $pendientes = count($modelo->encuestasPorRevisar());
        $conEdadIncorrecta = $modelo->pendientesConEdadIncorrecta();
        $porDia = $modelo->revisionesPorDia();
        $porEncuestador = $modelo->calidadPorEncuestador();
        $revisores = $modelo->productividadRevisores();

        require_once __DIR__ . '/../views/calidad/indicadores.php';
    }
}
?>
