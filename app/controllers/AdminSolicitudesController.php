<?php
require_once __DIR__ . '/../models/SolicitudAdminModel.php';
require_once __DIR__ . '/../config/AuthHelper.php';

// El administrador consulta todas las solicitudes del sistema
class AdminSolicitudesController {

    private const POR_PAGINA = 15;

    private function leerFiltros() {
        $fecha = function ($v) {
            $d = DateTime::createFromFormat('!Y-m-d', (string) $v);
            return ($d && $d->format('Y-m-d') === $v) ? $v : '';
        };
        return [
            'q'        => mb_substr(trim($_GET['q'] ?? ''), 0, 60),
            'estado'   => $_GET['estado'] ?? '',
            'comuna'   => (int) ($_GET['comuna'] ?? 0),
            'punto'    => (int) ($_GET['punto'] ?? 0),
            'desde'    => $fecha($_GET['desde'] ?? ''),
            'hasta'    => $fecha($_GET['hasta'] ?? ''),
            'vencidas' => !empty($_GET['vencidas'])
        ];
    }

    // Los filtros que van en la URL (para paginar y exportar)
    private function parametros(array $f) {
        $p = [];
        foreach (['q', 'estado', 'desde', 'hasta'] as $k) {
            if ($f[$k] !== '') { $p[$k] = $f[$k]; }
        }
        foreach (['comuna', 'punto'] as $k) {
            if ($f[$k] > 0) { $p[$k] = $f[$k]; }
        }
        if ($f['vencidas']) { $p['vencidas'] = 1; }
        return $p;
    }

    public function listar() {
        requerirRol([5]);

        $filtros = $this->leerFiltros();
        $modelo = new SolicitudAdminModel();

        $total = $modelo->contar($filtros);
        $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina = min($pagina, $paginas);

        $solicitudes = $modelo->listar($filtros, self::POR_PAGINA, ($pagina - 1) * self::POR_PAGINA);
        $resumen = $modelo->resumen($filtros);
        $estados = SolicitudAdminModel::estados();
        $comunas = $modelo->comunas();
        $puntos = $modelo->puntos();

        $porPagina = self::POR_PAGINA;
        $parametros = ['action' => 'admin_solicitudes'] + $this->parametros($filtros);
        $enlaceCsv = 'index.php?' . http_build_query(['action' => 'admin_solicitudes_csv'] + $this->parametros($filtros));

        require __DIR__ . '/../views/admin/solicitudes.php';
    }

    public function ver() {
        requerirRol([5]);

        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        $modelo = new SolicitudAdminModel();
        $solicitud = $id ? $modelo->obtener($id) : false;

        if (!$solicitud) {
            guardarMensaje('error', 'Esa solicitud no existe.');
            header("Location: index.php?action=admin_solicitudes");
            exit();
        }

        $historial = $modelo->historial($id);
        $encuesta = $modelo->encuesta($id);
        $menores = [];
        $revisiones = [];

        if ($encuesta) {
            $menores = $modelo->menores((int) $encuesta['id_encuesta']);
            $revisiones = $modelo->revisiones((int) $encuesta['id_encuesta']);
        }

        require __DIR__ . '/../views/admin/solicitud_ver.php';
    }

    // Descarga en CSV las solicitudes que coinciden con los filtros
    public function exportarCsv() {
        requerirRol([5]);

        $filtros = $this->leerFiltros();
        $filas = (new SolicitudAdminModel())->listar($filtros, 0, 0);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="solicitudes_' . date('Ymd_His') . '.csv"');

        $salida = fopen('php://output', 'w');
        fwrite($salida, "\xEF\xBB\xBF"); // para que Excel respete las tildes

        // Evita que una celda que empiece con = + - @ se ejecute como fórmula en Excel
        $seguro = function ($v) {
            $v = (string) $v;
            return ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) ? "'" . $v : $v;
        };

        fputcsv($salida, ['Radicado', 'Estado', 'Fecha radicación', 'Fecha límite', 'Días restantes',
            'Nombres', 'Apellidos', 'Documento', 'Teléfono', 'Dirección', 'Barrio', 'Comuna',
            'Punto de atención', 'Hoja de ruta', 'Encuestador'], ';');

        foreach ($filas as $f) {
            $dias = (int) $f['dias_restantes']; // número: no necesita protección
            $fila = array_map($seguro, [
                $f['radicado'], etiquetaEstado($f['estado']),
                date('d/m/Y H:i', strtotime($f['fecha_radicacion'])),
                date('d/m/Y', strtotime($f['fecha_limite'])), '',
                $f['nombres'], $f['apellidos'], $f['tipo_documento'] . ' ' . $f['numero_documento'],
                $f['telefono'], $f['direccion'], $f['barrio'], $f['comuna'], $f['punto'],
                $f['id_carga'] ?? '', $f['encuestador'] ?? ''
            ]);
            $fila[4] = $dias;
            fputcsv($salida, $fila, ';');
        }
        fclose($salida);
        exit();
    }
}
?>
