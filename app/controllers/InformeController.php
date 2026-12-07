<?php
require_once __DIR__ . '/../models/InformeModel.php';
require_once __DIR__ . '/../config/AuthHelper.php';
require_once __DIR__ . '/../libs/fpdf/fpdf.php';

class InformeController {

    // Colores institucionales
    private $morado = [116, 56, 200];
    private $moradoOscuro = [87, 36, 159];
    private $lavanda = [243, 236, 252];
    private $blanco = [255, 255, 255];
    private $texto = [81, 70, 94];

    // Genera el PDF con el resumen de solicitudes de un período
    public function resumenPdf() {
        requerirRol([5]);

        $desde = $_GET['desde'] ?? '';
        $hasta = $_GET['hasta'] ?? '';

        if (
            !$this->fechaValida($desde) ||
            !$this->fechaValida($hasta) ||
            $desde > $hasta
        ) {
            guardarMensaje('error', 'Elige un rango de fechas válido.');
            header('Location: index.php?action=informes');
            exit();
        }

        $modelo = new InformeModel();
        $porEstado = $modelo->solicitudesPorEstado($desde, $hasta);
        $porPunto = $modelo->solicitudesPorPunto($desde, $hasta);

        $pdf = new FPDF();
        $pdf->SetMargins(20, 18, 20);
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->AddPage();

        // Encabezado del informe
        $this->tituloPdf($pdf, 'Resumen de solicitudes');

        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(...$this->texto);
        $pdf->Cell(
            0,
            7,
            $this->t("Período: $desde a $hasta"),
            0,
            1
        );

        $pdf->Cell(
            0,
            7,
            $this->t(
                'Generado el ' . date('d/m/Y H:i') .
                ' por ' . ($_SESSION['nombre_completo'] ?? 'Administrador')
            ),
            0,
            1
        );

        $pdf->Ln(7);

        // Tabla 1: solicitudes por estado
        $this->subtituloPdf($pdf, 'Solicitudes por estado');

        $this->encabezadoTabla($pdf, 'Estado', 'Total');

        $sumaEstado = 0;

        if (empty($porEstado)) {
            $this->filaVacia($pdf, 170, 'No hay solicitudes en este período.');
        } else {
            foreach ($porEstado as $fila) {
                $total = (int) $fila['total'];

                $pdf->Cell(
                    130,
                    8,
                    $this->t(strtoupper($fila['estado'])),
                    1
                );

                $pdf->Cell(40, 8, $total, 1, 1, 'C');

                $sumaEstado += $total;
            }

            $this->filaTotal($pdf, $sumaEstado);
        }

        $pdf->Ln(9);

        // Tabla 2: solicitudes por punto de atención
        $this->subtituloPdf($pdf, 'Solicitudes por punto de atención');

        $this->encabezadoTabla($pdf, 'Punto de atención', 'Total');

        $sumaPunto = 0;

        if (empty($porPunto)) {
            $this->filaVacia($pdf, 170, 'No hay puntos de atención con solicitudes.');
        } else {
            foreach ($porPunto as $fila) {
                $total = (int) $fila['total'];

                $pdf->Cell(
                    130,
                    8,
                    $this->t($fila['nombre']),
                    1
                );

                $pdf->Cell(40, 8, $total, 1, 1, 'C');

                $sumaPunto += $total;
            }

            $this->filaTotal($pdf, $sumaPunto);
        }

        $pdf->Output('I', 'resumen_solicitudes.pdf');
    }

    // Genera el PDF de solicitudes vencidas o próximas a vencer
    public function porVencerPdf() {
        requerirRol([5]);

        $dias = filter_var($_GET['dias'] ?? '', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 30]
        ]);

        if ($dias === false) {
            guardarMensaje('error', 'Los días deben ser un número entre 1 y 30.');
            header('Location: index.php?action=informes');
            exit();
        }

        $modelo = new InformeModel();
        $solicitudes = $modelo->solicitudesPorVencer($dias);

        // Página horizontal
        $pdf = new FPDF('L');
        $pdf->SetMargins(10, 15, 10);
        $pdf->SetAutoPageBreak(true, 15);
        $pdf->AddPage();

        $this->tituloPdf($pdf, 'Solicitudes vencidas o por vencer');

        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(...$this->texto);

        $pdf->Cell(
            0,
            7,
            $this->t("Vencen en los próximos $dias días o ya vencieron"),
            0,
            1
        );

        $pdf->Cell(
            0,
            7,
            $this->t(
                'Generado el ' . date('d/m/Y H:i') .
                ' por ' . ($_SESSION['nombre_completo'] ?? 'Administrador')
            ),
            0,
            1
        );

        $pdf->Ln(7);

        // Encabezado de la tabla
        $this->encabezadoVencimientos($pdf);

        if (empty($solicitudes)) {
            $pdf->SetFont('Helvetica', '', 10);
            $pdf->SetTextColor(...$this->texto);
            $pdf->Cell(
                275,
                12,
                $this->t('No hay solicitudes vencidas o próximas a vencer.'),
                1,
                1,
                'C'
            );
        } else {
            $alternar = false;

            foreach ($solicitudes as $fila) {
                // Repetir encabezado si la tabla pasa a otra página
                if ($pdf->GetY() > 180) {
                    $pdf->AddPage();
                    $this->encabezadoVencimientos($pdf);
                }

                $pdf->SetFont('Helvetica', '', 9);
                $pdf->SetTextColor(...$this->texto);

                if ($alternar) {
                    $pdf->SetFillColor(...$this->lavanda);
                } else {
                    $pdf->SetFillColor(...$this->blanco);
                }

                $pdf->Cell(45, 9, $this->t($fila['radicado']), 1, 0, 'L', true);
                $pdf->Cell(
                    65,
                    9,
                    $this->t($fila['nombres'] . ' ' . $fila['apellidos']),
                    1,
                    0,
                    'L',
                    true
                );
                $pdf->Cell(65, 9, $this->t($fila['punto']), 1, 0, 'L', true);
                $pdf->Cell(30, 9, $this->t($fila['estado']), 1, 0, 'C', true);
                // Interpretar los días restantes
                $diasRestantes = (int) $fila['dias_restantes'];

                if ($diasRestantes < 0) {
                    $textoDias = 'Vencida hace ' . abs($diasRestantes) . ' dias';
                } elseif ($diasRestantes === 0) {
                    $textoDias = 'Vence hoy';
                } else {
                    $unidad = ($diasRestantes === 1) ? 'dia' : 'dias';
                    $textoDias = 'Vence en ' . $diasRestantes . ' ' . $unidad;
                }

                $pdf->Cell(
                    30,
                    9,
                    $this->t($fila['fecha_limite']),
                    1,
                    0,
                    'C',
                    true
                );

                $pdf->Cell(
                    40,
                    9,
                    $this->t($textoDias),
                    1,
                    1,
                    'C',
                    true
                );

                $alternar = !$alternar;
            }
        }

        $pdf->Output('I', 'solicitudes_por_vencer.pdf');
    }

    // Título principal de los PDF
    private function tituloPdf($pdf, $titulo) {
        $pdf->SetFont('Helvetica', 'B', 18);
        $pdf->SetTextColor(...$this->moradoOscuro);
        $pdf->Cell(0, 12, $this->t($titulo), 0, 1);

        $pdf->SetDrawColor(...$this->morado);
        $pdf->SetLineWidth(0.8);
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());

        $pdf->Ln(5);
        $pdf->SetLineWidth(0.2);
    }

    // Subtítulos de las secciones
    private function subtituloPdf($pdf, $titulo) {
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->SetTextColor(...$this->morado);
        $pdf->Cell(0, 9, $this->t($titulo), 0, 1);
    }

    // Encabezado de tablas de dos columnas
    private function encabezadoTabla($pdf, $titulo1, $titulo2) {
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetFillColor(...$this->morado);
        $pdf->SetTextColor(...$this->blanco);

        $pdf->Cell(130, 9, $this->t($titulo1), 1, 0, 'L', true);
        $pdf->Cell(40, 9, $this->t($titulo2), 1, 1, 'C', true);

        $pdf->SetTextColor(...$this->texto);
        $pdf->SetFont('Helvetica', '', 10);
    }

    // Fila de total
    private function filaTotal($pdf, $total) {
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetFillColor(...$this->lavanda);
        $pdf->SetTextColor(...$this->moradoOscuro);

        $pdf->Cell(130, 9, 'TOTAL', 1, 0, 'L', true);
        $pdf->Cell(40, 9, $total, 1, 1, 'C', true);

        $pdf->SetTextColor(...$this->texto);
        $pdf->SetFont('Helvetica', '', 10);
    }

    // Mensaje cuando una consulta no devuelve resultados
    private function filaVacia($pdf, $ancho, $mensaje) {
        $pdf->SetFont('Helvetica', 'I', 10);
        $pdf->SetTextColor(...$this->texto);
        $pdf->Cell($ancho, 10, $this->t($mensaje), 1, 1, 'C');
        $pdf->SetFont('Helvetica', '', 10);
    }

    // Encabezado de la tabla de vencimientos
    private function encabezadoVencimientos($pdf) {
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->SetFillColor(...$this->morado);
        $pdf->SetTextColor(...$this->blanco);

        $pdf->Cell(45, 9, 'Radicado', 1, 0, 'L', true);
        $pdf->Cell(65, 9, 'Ciudadano', 1, 0, 'L', true);
        $pdf->Cell(65, 9, $this->t('Punto de atención'), 1, 0, 'L', true);
        $pdf->Cell(30, 9, 'Estado', 1, 0, 'C', true);
        $pdf->Cell(30, 9, 'Vence', 1, 0, 'C', true);
        $pdf->Cell(40, 9, $this->t('Días restantes'), 1, 1, 'C', true);

        $pdf->SetTextColor(...$this->texto);
        $pdf->SetFont('Helvetica', '', 9);
    }

    // Comprueba que la fecha sea válida
    private function fechaValida($fecha) {
        $d = DateTime::createFromFormat('!Y-m-d', $fecha);
        return $d && $d->format('Y-m-d') === $fecha;
    }

    // Convierte UTF-8 a la codificación que utiliza FPDF
    private function t($texto) {
        return mb_convert_encoding((string) $texto, 'ISO-8859-1', 'UTF-8');
    }

    // Muestra la vista de informes
    public function mostrarInformes() {
        requerirRol([5]);

        $inicioMes = (new DateTime('first day of this month'))->format('Y-m-d');
        $hoy = (new DateTime('today'))->format('Y-m-d');

        require __DIR__ . '/../views/informes/IndexInformes.php';
    }
}
