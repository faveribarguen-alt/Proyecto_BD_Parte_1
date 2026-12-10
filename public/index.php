<?php
// ARCHIVO PRINCIPAL - FRONT CONTROLLER

// Hora de Colombia (si no, PHP usa otra zona y las fechas quedan corridas)
date_default_timezone_set('America/Bogota');

require_once __DIR__ . '/../app/config/AuthHelper.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/VentanillaController.php';
require_once __DIR__ . '/../app/controllers/EnrutadorController.php';
require_once __DIR__ . '/../app/controllers/PuntoController.php';
require_once __DIR__ . '/../app/controllers/HojaRutaController.php';
require_once __DIR__ . '/../app/controllers/InformeController.php';
require_once __DIR__ . '/../app/controllers/DashboardController.php';
require_once __DIR__ . '/../app/controllers/EncuestadorController.php';
require_once __DIR__ . '/../app/controllers/CalidadController.php';
require_once __DIR__ . '/../app/controllers/PerfilController.php';
require_once __DIR__ . '/../app/controllers/AdminUsuariosController.php';
require_once __DIR__ . '/../app/controllers/AdminSolicitudesController.php';

$action = $_GET['action'] ?? $_POST['action'] ?? 'login';

$authController = new AuthController();
$ventanillaController = new VentanillaController();
$enrutadorController = new EnrutadorController();
$puntoController = new PuntoController();
$hojaRutaController = new HojaRutaController();
$informeController = new InformeController();
$dashboardController = new DashboardController();
$encuestadorController = new EncuestadorController();
$calidadController = new CalidadController();
$perfilController = new PerfilController();
$adminUsuariosController = new AdminUsuariosController();
$adminSolicitudesController = new AdminSolicitudesController();

switch ($action) {
    case 'login':
        $authController->mostrarLogin();
        break;
    case 'procesar_login':
        $authController->procesarLogin();
        break;
    case 'inicio':
        header("Location: index.php?action=login");
        break;
    case 'logout':
        $authController->logout();
        break;


    // RUTAS DE VENTANILLA
    case 'ventanilla_inicio':
        $ventanillaController->mostrarInicio();
        break;

    case 'ventanilla_registrar':
        $ventanillaController->mostrarFormulario();
        break;

    case 'ventanilla_consultar':
        $ventanillaController->consultarSolicitudes();
        break;

    case 'guardar_solicitud':
        $ventanillaController->procesarSolicitud();
        break;

    case 'ventanilla_hojas':
        $hojaRutaController->listarEntregas();
        break;
        

    // RUTAS DE ENRUTADOR
    case 'enrutador_inicio':
        $enrutadorController->mostrarInicio();
        break;

    case 'bitacora':
        $enrutadorController->mostrarBitacora();
        break;
        
    case 'georreferenciacion':
        $enrutadorController->mostrarGeorreferenciacion();
        break;

    case 'distribucion_visitas':
        $enrutadorController->mostrarDistribucionVisitas();
        break;

    case 'confirmar_distribucion':
        $enrutadorController->confirmarDistribucion();
        break;

    case 'hojas_ruta':
        $hojaRutaController->listar();
        break;

    case 'entregar_hoja':
        $hojaRutaController->entregar();
        break;

    case 'generar_hoja':
        $hojaRutaController->generar();
        break;
    

    // VER UNA HOJA DE RUTA (enrutador, ventanilla, encuestador y administrador)
    case 'ver_hoja':
        $hojaRutaController->ver();
        break;

    // PUNTOS DE ATENCIÓN (mapa fijo, lo ven todos los perfiles)
    case 'puntos_atencion':
        $puntoController->mostrarPuntos();
        break;


    // RUTAS DE ENCUESTADOR
    case 'panel_encuestador':
        $encuestadorController->mostrarPanel();
        break;

    case 'hoja_encuestador':
        $encuestadorController->mostrarHoja();
        break;

    case 'encuesta_nueva':
        $encuestadorController->nuevaEncuesta();
        break;

    case 'encuesta_guardar':
        $encuestadorController->guardarEncuesta();
        break;

    case 'encuestador_encuestas':
        $encuestadorController->misEncuestas();
        break;

    case 'encuesta_ver':
        $encuestadorController->verEncuesta();
        break;


    // RUTAS DE CALIDAD
    case 'panel_calidad':
        $calidadController->mostrarPanel();
        break;

    case 'revisar_encuesta':
        $calidadController->revisar();
        break;

    case 'revision_guardar':
        $calidadController->guardarRevision();
        break;

    case 'calidad_historial':
        $calidadController->historial();
        break;

    case 'calidad_detalle':
        $calidadController->detalle();
        break;

    case 'calidad_indicadores':
        $calidadController->indicadores();
        break;


   // RUTAS DE ADMINISTRADOR
    case 'panel_admin':
    case 'dashboard':
        $dashboardController->mostrarDashboard();
        break;

    case 'informe_resumen':
        $informeController->resumenPdf();
        break;

    case 'informes':
        $informeController->mostrarInformes();
        break;

    case 'informe_vencer':
        $informeController->porVencerPdf();
        break;

    case 'admin_solicitudes':
        $adminSolicitudesController->listar();
        break;

    case 'admin_solicitud_ver':
        $adminSolicitudesController->ver();
        break;

    case 'admin_solicitudes_csv':
        $adminSolicitudesController->exportarCsv();
        break;

    case 'admin_usuarios':
        $adminUsuariosController->listar();
        break;

    case 'admin_usuario_nuevo':
        $adminUsuariosController->nuevo();
        break;

    case 'admin_usuario_crear':
        $adminUsuariosController->crear();
        break;

    case 'admin_usuario_editar':
        $adminUsuariosController->editar();
        break;

    case 'admin_usuario_actualizar':
        $adminUsuariosController->actualizar();
        break;

    case 'admin_usuario_estado':
        $adminUsuariosController->cambiarEstado();
        break;

    case 'admin_usuario_reset':
        $adminUsuariosController->restablecer();
        break;

    // RUTAS DE CUENTA (cualquier perfil)
    case 'mi_perfil':
        $perfilController->mostrar();
        break;
    case 'perfil_guardar':
        $perfilController->guardarPassword();
        break;

    default:
        $authController->mostrarLogin();
        break;
}
?>
