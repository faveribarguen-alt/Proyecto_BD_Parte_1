<?php

require_once __DIR__ . '/../models/PuntoModel.php';
require_once __DIR__ . '/../config/AuthHelper.php';

class PuntoController {

    // Mapa y lista de puntos de atención para todos los perfiles.
    public function mostrarPuntos() {

        requerirRol([1, 2, 3, 4, 5]);

        $modelo = new PuntoModel();
        $puntos = $modelo->obtenerPuntos();

        // Identificar el menú según el rol del usuario.
        $rolUsuario = (int) $_SESSION['id_rol'];

        switch ($rolUsuario) {

            case 5:
                $menuActual = 'menu_admin.php';
                break;

            case 4:
                $menuActual = 'menu_calidad.php';
                break;

            case 3:
                $menuActual = 'menu_encuestador.php';
                break;

            case 2:
            case 1:
            default:
                $menuActual = 'menu.php';
                break;
        }

        require_once __DIR__ . '/../views/puntos/mapa.php';
    }

}

