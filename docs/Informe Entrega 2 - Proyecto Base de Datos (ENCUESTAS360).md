# **Informe de la Entrega 2 — Proyecto Base de Datos (ENCUESTAS360)**

Universidad del Valle · Curso de Base de Datos · Entrega 2 (10 de diciembre de 2026\)

Integrantes: MIGUEL ANGEL ROMERO ARANGO (2565086) \| LUIS FELIPE GALINDO RENGIFO (2564956) \| FAVER ANDRES IBARGÜEN (2564955)

Docente: John Robert Causimanse

Este documento reúne el informe de la Entrega 1 y el de la Entrega 2 en su versión final. Los ajustes que se hicieron fueron los que el propio equipo detectó y se indican en la sección 9\.

## **1\. Contexto y alcance**

Una empresa encuestadora de Cali recibe solicitudes de encuesta en sus puntos de atención y debe responderlas en un máximo de 15 días calendario. El proceso era manual: cerca del 30% de las encuestas se hacían fuera de plazo y los formatos impresos tenían errores frecuentes (barrios o comunas mal asignados, fechas de nacimiento inconsistentes, preguntas sin responder, encuestas sin nombre del encuestador). ENCUESTAS360 es una aplicación web que automatiza la atención, el levantamiento y la revisión de las encuestas.

El proyecto se desarrolló en dos entregas. Todos los puntos del enunciado están implementados:

| Punto | Requerimiento | Entrega | Módulo |
| :---- | :---- | :---- | :---- |
| 1 | Login con los 5 perfiles | 1 | Autenticación y control de acceso por rol |
| 2 | Registro de solicitudes en ventanilla | 1 | Ventanilla |
| 3 | Georreferenciación de cada solicitud | 1 | Ventanilla y georreferenciación del enrutador |
| 4 | Bitácora de solicitudes del día | 1 | Enrutador |
| 5 | Puntos de atención fijos (comunas 1, 6, 7, 13, 14, 20, 21 y 17 como oficina principal) | 2 | Mapa de puntos de atención |
| 6 | Hoja de ruta con carga de 20 encuestas por encuestador | 2 | Enrutador (generación manual y distribución automática) |
| 7 | Entrega de la hoja de ruta por ventanilla | 2 | Ventanilla |
| 8 | Informes en PDF para el administrador | 2 | Administrador |
| 9 | Dashboard | 2 | Administrador |

Además de lo exigido, se desarrollaron los módulos de **encuestador** (registro de encuestas y menores), **calidad** (revisión y resultado apto, no apto o devuelta) y **administración** (usuarios, solicitudes y perfil), que cierran el ciclo completo de una solicitud.

## **2\. Metodología Scrum**

### **2.1 Roles**

| Rol Scrum | Responsabilidad | Integrante |
| :---- | :---- | :---- |
| Product Owner | Define y prioriza los requerimientos según el enunciado del curso | John Robert Causimanse |
| Scrum Master | Facilita el proceso y resuelve impedimentos del equipo | Todo el equipo |
| Equipo de desarrollo | Diseño y script de la base de datos | Todo el equipo |
| Equipo de desarrollo | Backend, interfaces y control de acceso por rol | Todo el equipo |
| Equipo de desarrollo | Tester: realiza pruebas, verifica y valida que el sistema funcione correctamente | Todo el equipo |

### **2.2 Fases y eventos**

| Fase | Aplicación en el proyecto |
| :---- | :---- |
| Product Backlog | Lista priorizada de requerimientos del enunciado, escrita como historias de usuario (sección 3\) |
| Sprint Planning | Al inicio de cada sprint se eligen las historias a desarrollar y se reparten entre los integrantes |
| Sprint | Desarrollo en ramas de Git, una por integrante; al terminar un módulo probado se une a la rama principal mediante Pull Request |
| Daily Scrum | El equipo se comunicaba por WhatsApp y Meet para compartir avances, comentar dificultades y coordinar las tareas pendientes, con seguimiento frecuente para verificar que cada integrante cumpliera con sus actividades |
| Sprint Review | Demostración de lo que funciona al cierre de cada sprint, con el sistema corriendo en XAMPP |
| Sprint Retrospective | Al finalizar cada etapa se revisaban el trabajo, los errores y las dificultades, y se acordaban mejoras: mantener una mejor comunicación, organizar las tareas según las responsabilidades y probar cada módulo antes de continuar con el siguiente |

### **2.3 Sprints**

Las fechas de los sprints 4 a 8 corresponden al historial de commits del repositorio.

| Sprint | Objetivo | Historias | Fechas |
| :---- | :---- | :---- | :---- |
| 1 | Análisis y diseño: backlog, modelo de base de datos y estructura MVC | — | 7/11/2026 |
| 2 | Autenticación, control de acceso y ventanilla | HU-01, HU-02, HU-03 | 9/11/2026 |
| 3 | Georreferenciación, bitácora, pruebas e informe de la Entrega 1 | HU-04, HU-05 | 10/11/2026 |
| 4 | Puntos de atención fijos, hojas de ruta y su entrega (puntos 5, 6 y 7\) | HU-06, HU-07, HU-08 | 8/11/2026 a 11/11/2026 |
| 5 | Informes PDF del administrador (punto 8\) | HU-09 | 17/11/2026 |
| 6 | Dashboard del administrador (punto 9\) | HU-10 | 24/11/2026 |
| 7 | Módulos de encuestador y de calidad | HU-11, HU-12 | 1/12/2026 a 3/12/2026 |
| 8 | Administración, perfil, mejoras de interfaz, programación en la base de datos e informe final | HU-13, HU-14 | 7/12/2026 a 10/12/2026 |

### 

### **2.4 Definición de terminado**

Una historia se considera terminada cuando: cumple sus criterios de aceptación, respeta la arquitectura MVC, usa consultas preparadas, fue probada en el navegador con los usuarios de prueba y está unida a la rama principal.

## 

## 

## **3\. Requerimientos e historias de usuario**

### **3.1 Requerimientos funcionales**

| Código | Requerimiento | Punto |
| :---- | :---- | :---- |
| RF-01 | Iniciar sesión con correo y contraseña para los 5 perfiles | 1 |
| RF-02 | Redirigir a cada perfil a su pantalla y bloquear las pantallas de otros perfiles | 1 |
| RF-03 | Registrar solicitudes con tipo y número de documento, nombres, apellidos, barrio, comuna, celular y dirección | 2 |
| RF-04 | Elegir el barrio desde un catálogo que ya trae su comuna (división sectorial de Cali) | 2 |
| RF-05 | Georreferenciar cada solicitud con latitud y longitud | 3 |
| RF-06 | Mostrar al enrutador la bitácora de las solicitudes del día de todos los puntos de atención | 4 |
| RF-07 | Mostrar los puntos de atención fijos en un mapa de la ciudad | 5 |
| RF-08 | Generar hojas de ruta de hasta 20 solicitudes por encuestador, y distribuir visitas respetando 10 urbanas y 5 rurales por día | 6 |
| RF-09 | Entregar la hoja de ruta al encuestador desde ventanilla y registrar quién y cuándo | 7 |
| RF-10 | Generar informes PDF: resumen del período y solicitudes por vencer | 8 |
| RF-11 | Mostrar un dashboard con indicadores y gráficos | 9 |
| RF-12 | Registrar la encuesta de cada visita con sus menores | Etapa completa |
| RF-13 | Revisar cada encuesta y marcarla como apta, no apta o devuelta | Etapa completa |
| RF-14 | Administrar usuarios y consultar y exportar solicitudes | Etapa completa |

### 

### **3.2 Requerimientos no funcionales**

| Código | Requerimiento | Cómo se cumple |
| :---- | :---- | :---- |
| RNF-01 | Seguridad | password\_hash y password\_verify, consultas preparadas con PDO, sesión renovada al ingresar, control de acceso por rol, protección CSRF en los formularios de acciones y escape de los datos en pantalla |
| RNF-02 | Integridad de los datos | Llaves foráneas, restricciones únicas, transacciones y triggers en la base de datos |
| RNF-03 | Usabilidad (interfaz tipo RIA) | Mapas interactivos, gráficos, captura de coordenadas sin recargar, selección de barrio desde lista y modo oscuro |
| RNF-04 | Mantenibilidad | Arquitectura MVC, un modelo por entidad o módulo y hojas de estilo separadas de las vistas |
| RNF-05 | Portabilidad | Se ejecuta en XAMPP con PHP 8.2 y MariaDB 10.4, compatible con MySQL |
| RNF-06 | Rendimiento | Índices sobre estado, fecha límite y fecha de radicación de las solicitudes |
| RNF-07 | Trazabilidad | Historial de cambios de estado de cada solicitud y registro de quién entregó cada hoja |

### 

### **3.3 Historias de usuario**

| Código | Historia | Criterios de aceptación |
| :---- | :---- | :---- |
| HU-01 | Como usuario del sistema, quiero ingresar con mi correo y contraseña para acceder a las funciones de mi perfil | Con credenciales correctas de un usuario activo se inicia sesión; con credenciales incorrectas se muestra “Usuario o contraseña incorrectos.”; la contraseña nunca se guarda en texto plano |
| HU-02 | Como administrador, quiero que cada perfil solo vea sus pantallas para proteger la información | Cada perfil llega a su pantalla inicial; si abre la dirección de otro perfil ve “No tienes permiso para ver esta página.”; sin sesión se redirige al login |
| HU-03 | Como usuario de ventanilla, quiero registrar los datos del interesado para iniciar el trámite | El barrio se elige de una lista con su comuna; la solicitud queda en el punto de atención del usuario, con fecha límite de 15 días; los datos se guardan completos o no se guardan |
| HU-04 | Como usuario de ventanilla, quiero capturar la ubicación de cada solicitud para que la visita se planee con datos exactos | Un botón captura latitud y longitud; los campos no se editan a mano; las coordenadas quedan guardadas con la solicitud |
| HU-05 | Como enrutador, quiero ver las solicitudes generadas en el día en todos los puntos para planear las cargas | Por defecto se muestra hoy y se puede elegir otro día; cada fila muestra radicado, punto, ciudadano, dirección, barrio, comuna, estado y mapa; solo la ve el enrutador |
| HU-06 | Como usuario del sistema, quiero ver en un mapa los puntos de atención fijos para saber dónde radicar | Se ven los 8 puntos (comunas 1, 6, 7, 13, 14, 20, 21 y 17); la oficina principal está identificada y no puede borrarse |
| HU-07 | Como enrutador, quiero generar hojas de ruta para asignar el trabajo a cada encuestador | Cada hoja lleva hasta 20 solicitudes, las que vencen primero; una solicitud no puede estar en dos hojas; la distribución automática muestra una previsualización y respeta 10 visitas urbanas y 5 rurales por día |
| HU-08 | Como usuario de ventanilla, quiero entregar la hoja de ruta al encuestador para que salga a campo | Solo se entregan hojas del propio punto, desde el día de la visita; queda registrado quién entregó y cuándo; la hoja pasa a EN\_CAMPO |
| HU-09 | Como administrador, quiero informes en PDF para analizar la operación | El resumen por estado y punto de atención se genera para un rango de fechas válido; el informe de solicitudes por vencer permite elegir de 1 a 30 días e incluye las ya vencidas |
| HU-10 | Como administrador, quiero un dashboard para seguir el cumplimiento del plazo de 15 días | Muestra total de solicitudes, pendientes, vencidas y hojas en campo; gráficos por estado, por comuna y de los últimos 7 días; alertas prioritarias, actividad reciente y rendimiento de los encuestadores |
| HU-11 | Como encuestador, quiero registrar la encuesta de cada visita para dejar constancia del trabajo | Solo puede registrar si la hoja fue entregada; la encuesta queda con su nombre; la edad de cada menor debe corresponder a su fecha de nacimiento; al completar la hoja esta se cierra |
| HU-12 | Como usuario de calidad, quiero revisar las encuestas para publicar el resultado oficial | Se listan las encuestas por revisar, las más urgentes primero; el sistema alerta si la edad no coincide con la fecha de nacimiento; el resultado es apta, no apta o devuelta, con observaciones obligatorias si no es apta |
| HU-13 | Como administrador, quiero gestionar usuarios y consultar solicitudes para operar el sistema | Se pueden crear, editar, activar o desactivar usuarios y restablecer contraseñas; se consultan solicitudes con su detalle y se exportan a CSV |
| HU-14 | Como usuario, quiero cambiar mi contraseña y elegir el tema de la interfaz para usar el sistema con comodidad | La contraseña se actualiza con su hash; el modo oscuro puede activarse desde la interfaz |

## **4\. Tecnologías utilizadas**

| Tecnología | Uso | Justificación |
| :---- | :---- | :---- |
| PHP 8.2 | Lógica del servidor (controladores y modelos) | Lenguaje permitido por el enunciado y soportado por XAMPP |
| MariaDB 10.4 (compatible con MySQL) | Gestor de base de datos | Relacional, con transacciones, llaves foráneas, triggers y procedimientos almacenados |
| PDO | Conexión y consultas | Consultas preparadas que previenen la inyección SQL |
| HTML5, CSS3 y JavaScript | Interfaz | Interfaz tipo RIA con modo oscuro y componentes reutilizables |
| API de Geolocalización del navegador | Captura de coordenadas | No requiere servicios de pago |
| Leaflet 1.9 y OpenStreetMap | Mapas de puntos y de hojas de ruta | Mapa interactivo gratuito |
| FPDF 1.9 | Generación de informes en PDF | Librería de un solo archivo, sin dependencias |
| Chart.js 4.4 | Gráficos del dashboard | Gráficos interactivos gratuitos |
| XAMPP y phpMyAdmin | Entorno local y administración de la base de datos | Entorno uniforme para todo el equipo |
| Git y GitHub | Control de versiones | Una rama por integrante e integración con Pull Request |
| Visual Studio Code | Editor de código | Herramienta de desarrollo del equipo |

## **5\. Arquitectura MVC**

La aplicación usa el patrón Modelo-Vista-Controlador con un único punto de entrada (public/index.php), que recibe la acción solicitada y la entrega al controlador correspondiente.

* **Controladores** (app/controllers): AuthController, VentanillaController, EnrutadorController (inicio, bitácora, georreferenciación y distribución de visitas), HojaRutaController, PuntoController, InformeController, DashboardController, EncuestadorController, CalidadController, AdminUsuariosController, AdminSolicitudesController y PerfilController. Cada acción valida el perfil con la función requerirRol antes de hacer nada.  
* **Modelos** (app/models): UsuarioModel, SolicitudModel, BitacoraModel, CargaModel, PuntoModel, InformeModel, DashboardModel, EncuestaModel, RevisionModel y SolicitudAdminModel. Solo ellos contienen consultas SQL, todas preparadas con PDO.  
* **Vistas** (app/views): solo presentación en HTML, organizadas por perfil (ventanilla, enrutador, hojas, encuestador, calidad, admin, informes, dashboard, puntos, perfil) y un menú común por rol.  
* **Configuración** (app/config): conexión a la base de datos y funciones de sesión, permisos, protección CSRF y mensajes.  
* **Librerías** (app/libs): FPDF para los informes en PDF.  
* **Recursos públicos** (public/assets): hojas de estilo y scripts, separados de las vistas.

Flujo de una petición: el navegador llama a index.php con una acción; el controlador valida el perfil, pide o guarda datos mediante el modelo y muestra la vista.

## **6\. Diseño de la base de datos**

La base de datos se llama encuestas\_db y tiene 13 tablas y una vista. Todas usan el motor InnoDB y el juego de caracteres utf8mb4.

### **6.1 Modelo conceptual**

| Entidad | Descripción |
| :---- | :---- |
| Rol | Los 5 perfiles del sistema |
| Usuario | Empleado que ingresa al sistema con un rol y un punto de atención |
| Punto de atención | Sede donde se radican solicitudes, una de ellas principal |
| Comuna | Zona de la ciudad, urbana o rural (incluye los corregimientos) |
| Barrio | Sector que pertenece a una comuna |
| Solicitante | Persona interesada en la encuesta |
| Solicitud | Trámite de encuesta radicado en un punto, con fecha límite y estado |
| Georreferenciación | Ubicación geográfica de una solicitud |
| Carga (hoja de ruta) | Grupo de solicitudes asignado a un encuestador |
| Encuesta y menor | Resultado de la visita y los menores encuestados |
| Revisión | Resultado de la revisión de calidad de una encuesta |
| Historial de estados | Registro de los cambios de estado de cada solicitud |

### **6.2 Modelo lógico**

| Relación | Cardinalidad |
| :---- | :---- |
| Rol – Usuario | 1 a N |
| Punto de atención – Usuario | 1 a N (un usuario trabaja en un punto) |
| Comuna – Barrio | 1 a N |
| Comuna – Punto de atención | 1 a N (cada punto está en una comuna) |
| Barrio – Solicitante | 1 a N |
| Solicitante – Solicitud | 1 a N |
| Punto de atención – Solicitud | 1 a N como punto de radicación, y 1 a N como punto asignado en la distribución |
| Usuario – Solicitud | 1 a N (usuario de ventanilla que la radicó) |
| Solicitud – Georreferenciación | 1 a 0..1 |
| Carga – Solicitud | 1 a N (la solicitud queda sin carga hasta que se asigna) |
| Usuario – Carga | 1 a N, como encuestador y como enrutador, y 1 a N como quien la entregó |
| Solicitud – Encuesta | 1 a 0..1 |
| Encuesta – Menor | 1 a N |
| Encuesta – Revisión | 1 a N (una encuesta devuelta puede revisarse varias veces) |
| Solicitud – Historial de estados | 1 a N |

### **6.3 Normalización**

* **Primera forma normal:** todos los campos guardan un solo valor; el barrio, la comuna y el teléfono van en columnas propias.  
* **Segunda forma normal:** los datos del ciudadano están en solicitantes y los del trámite en solicitudes, así que ningún dato depende de solo una parte de la llave.  
* **Tercera forma normal:** la comuna no se guarda en la solicitud ni en el solicitante, se obtiene a través del barrio, y la zona (urbana o rural) a través de la comuna. Esto evita que un barrio quede asociado a una comuna equivocada, uno de los errores del formato impreso. Los roles y los puntos de atención son catálogos independientes.

### **6.4 Modelo físico**

| Tabla | Columnas principales | Llaves y restricciones |
| :---- | :---- | :---- |
| roles | id\_rol, nombre, descripcion | PK id\_rol; nombre único |
| puntos\_atencion | id\_punto, nombre, direccion, es\_principal, activo, id\_comuna, latitud, longitud | PK id\_punto; FK a comunas |
| usuarios | id\_usuario, id\_rol, id\_punto, nombres, apellidos, correo, password\_hash, estado, creado\_en | PK id\_usuario; correo único; FK a roles y puntos\_atencion; estado activo o inactivo |
| comunas | id\_comuna, nombre, zona | PK id\_comuna; zona urbana o rural |
| barrios | id\_barrio, id\_comuna, nombre, ciudad | PK id\_barrio; FK a comunas; único por comuna, nombre y ciudad |
| solicitantes | id\_solicitante, tipo\_documento, numero\_documento, nombres, apellidos, telefono, correo, direccion, id\_barrio | PK id\_solicitante; FK a barrios |
| solicitudes | id\_solicitud, radicado, id\_solicitante, id\_punto, id\_punto\_asignado, id\_usuario\_radica, id\_carga, fecha\_radicacion, fecha\_limite, estado | PK id\_solicitud; radicado único; FK a solicitantes, puntos\_atencion (dos veces), usuarios y cargas; índices por estado y fecha límite y por fecha de radicación |
| georreferenciacion | id\_geo, id\_solicitud, latitud, longitud, fuente, registrada\_en | PK id\_geo; id\_solicitud único; FK a solicitudes con borrado en cascada |
| cargas | id\_carga, id\_encuestador, id\_enrutador, fecha\_visita, estado, creada\_en, entregada\_en, id\_usuario\_entrega | PK id\_carga; FK a usuarios (encuestador, enrutador y quien entregó); estado programada, en\_campo o cerrada |
| historial\_estados | id\_historial, id\_solicitud, estado, id\_usuario, cambiado\_en | PK id\_historial; FK a solicitudes y usuarios |
| encuestas | id\_encuesta, id\_solicitud, id\_encuestador, fecha\_visita, observaciones | PK id\_encuesta; id\_solicitud único; FK a solicitudes y usuarios |
| menores | id\_menor, id\_encuesta, nombre, fecha\_nacimiento, edad\_declarada | PK id\_menor; FK a encuestas con borrado en cascada |
| revisiones | id\_revision, id\_encuesta, id\_usuario\_calidad, resultado, observaciones, revisada\_en | PK id\_revision; FK a encuestas y usuarios; resultado apto, no\_apto o devuelta |

La vista **v\_solicitudes\_por\_vencer** calcula los días que le quedan a cada solicitud abierta y su zona; la usan el informe de solicitudes por vencer y el dashboard.

El estado de una solicitud recorre este ciclo: radicada, asignada (cuando entra a una hoja de ruta), visitada (cuando el encuestador registra la encuesta) y apto, no\_apto o devuelta (resultado de la revisión de calidad). También existen los estados en\_revision y cancelada.

## **7\. Sentencias DDL, DML, DCL y TCL en los puntos 1 a 4**

### **7.1 Punto 1 — Login**

**DDL.** Se crean las tablas de perfiles y usuarios con llaves y restricciones.

CREATE TABLE roles (  
  id\_rol TINYINT UNSIGNED AUTO\_INCREMENT PRIMARY KEY,  
  nombre VARCHAR(30) NOT NULL UNIQUE,  
  descripcion VARCHAR(120)  
);

CREATE TABLE usuarios (  
  id\_usuario INT UNSIGNED AUTO\_INCREMENT PRIMARY KEY,  
  id\_rol TINYINT UNSIGNED NOT NULL,  
  id\_punto SMALLINT UNSIGNED,  
  nombres VARCHAR(80) NOT NULL,  
  apellidos VARCHAR(80) NOT NULL,  
  correo VARCHAR(120) NOT NULL UNIQUE,  
  password\_hash VARCHAR(255) NOT NULL,  
  estado ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',  
  FOREIGN KEY (id\_rol) REFERENCES roles (id\_rol),  
  FOREIGN KEY (id\_punto) REFERENCES puntos\_atencion (id\_punto)  
);  
Justificación: la llave foránea garantiza que todo usuario tenga uno de los 5 perfiles; el correo único evita cuentas duplicadas y password\_hash guarda solo el hash de la contraseña.

**DML.** Se insertan los perfiles y los usuarios de prueba, y se consulta al usuario en cada ingreso con una consulta preparada.

SELECT id\_usuario, nombres, apellidos, password\_hash, id\_rol, id\_punto  
FROM usuarios  
WHERE correo \= :correo AND estado \= 'activo'  
LIMIT 1;  
Justificación: el parámetro :correo se vincula con PDO, lo que impide la inyección SQL; solo ingresan usuarios activos y la contraseña se compara en PHP con password\_verify.

**DCL.** El script baseDeDatos/encuestas\_db\_sql1\_3\_DCL.sql define usuarios de base de datos con permisos mínimos:

CREATE USER 'encuestas\_app'@'localhost' IDENTIFIED BY 'CLAVE\_SEGURA';  
GRANT SELECT, INSERT, UPDATE ON encuestas\_db.\* TO 'encuestas\_app'@'localhost';  
REVOKE UPDATE ON encuestas\_db.\* FROM 'encuestas\_app'@'localhost';  
Justificación y estado: aplica el principio de mínimo privilegio (la aplicación no debería poder borrar datos ni cambiar la estructura). En el entorno de desarrollo la aplicación se conecta con el usuario root de XAMPP para facilitar las pruebas, por lo que el script queda como **propuesta para el despliegue en producción**; en esa etapa solo hay que cambiar el usuario y la clave en app/config/conexion.php.

**TCL.** No se usa en el login. Justificación: el ingreso es una sola consulta de lectura que no modifica datos.

### **7.2 Punto 2 — Registro en ventanilla**

**DDL.** Tablas de la división sectorial y de la solicitud, con llaves foráneas que impiden barrios inexistentes.

ALTER TABLE barrios  
  ADD CONSTRAINT fk\_barrio\_comuna FOREIGN KEY (id\_comuna) REFERENCES comunas (id\_comuna);

ALTER TABLE solicitudes  
  ADD CONSTRAINT fk\_sol\_solicitante FOREIGN KEY (id\_solicitante) REFERENCES solicitantes (id\_solicitante),  
  ADD CONSTRAINT fk\_sol\_punto FOREIGN KEY (id\_punto) REFERENCES puntos\_atencion (id\_punto);  
Justificación: como el barrio se guarda por su identificador, la comuna siempre es la correcta, lo que elimina el error de barrios mal asignados.

**DML.**

SELECT b.id\_barrio, b.nombre, c.nombre AS comuna  
FROM barrios b INNER JOIN comunas c ON b.id\_comuna \= c.id\_comuna  
ORDER BY c.nombre, b.nombre;

INSERT INTO solicitantes (tipo\_documento, numero\_documento, nombres, apellidos, telefono, direccion, id\_barrio)  
VALUES (:tipo\_doc, :num\_doc, :nombres, :apellidos, :telefono, :direccion, :id\_barrio);

INSERT INTO solicitudes (radicado, id\_solicitante, id\_punto, id\_usuario\_radica, fecha\_limite, estado)  
VALUES (:radicado, :id\_solicitante, :id\_punto, :id\_usuario, :fecha\_limite, 'radicada');  
Justificación: todos los valores entran como parámetros de PDO. El punto de atención sale del usuario que inició sesión y la fecha límite se calcula a 15 días de la radicación.

**DCL.** Con el usuario de la propuesta, el permiso INSERT basta para registrar solicitudes; no necesita DELETE ni permisos de estructura.

**TCL.** El registro es una transacción:

START TRANSACTION;  
  INSERT INTO solicitantes (...) VALUES (...);  
  INSERT INTO solicitudes (...) VALUES (...);  
  INSERT INTO georreferenciacion (...) VALUES (...);  
COMMIT;      \-- si todo salió bien  
\-- ROLLBACK; \-- si algún INSERT falla  
Justificación: sin la transacción podría quedar un solicitante sin solicitud, o una solicitud sin ubicación. En PHP corresponde a beginTransaction, commit y rollBack de PDO.

### **7.3 Punto 3 — Georreferenciación**

**DDL.**

CREATE TABLE georreferenciacion (  
  id\_geo INT UNSIGNED AUTO\_INCREMENT PRIMARY KEY,  
  id\_solicitud INT UNSIGNED NOT NULL UNIQUE,  
  latitud DECIMAL(10,8) NOT NULL,  
  longitud DECIMAL(11,8) NOT NULL,  
  fuente ENUM('ventanilla','encuestador','enrutador') NOT NULL DEFAULT 'ventanilla',  
  registrada\_en TIMESTAMP NOT NULL DEFAULT CURRENT\_TIMESTAMP,  
  FOREIGN KEY (id\_solicitud) REFERENCES solicitudes (id\_solicitud) ON DELETE CASCADE  
);  
Justificación: DECIMAL guarda las coordenadas sin pérdida de precisión; la llave única permite una ubicación por solicitud; el campo fuente deja claro quién la registró; y el borrado en cascada elimina la ubicación si se elimina la solicitud.

**DML.**

INSERT INTO georreferenciacion (id\_solicitud, latitud, longitud, fuente)  
VALUES (:id\_solicitud, :latitud, :longitud, 'ventanilla');  
**DCL.** El permiso INSERT de la propuesta cubre esta operación.

**TCL.** Esta inserción es el tercer paso de la transacción del registro (sección 7.2): si falla, se deshace también la solicitud, por lo que nunca queda una solicitud sin su ubicación.

### **7.4 Punto 4 — Bitácora del enrutador**

**DDL.** Un índice acelera la búsqueda de las solicitudes de un día.

ALTER TABLE solicitudes ADD KEY idx\_fecha\_radicacion (fecha\_radicacion);  
Justificación: la bitácora siempre filtra por fecha de radicación; con el índice la consulta no recorre toda la tabla a medida que crecen las solicitudes.

**DML.**

SELECT s.radicado, s.fecha\_radicacion, p.nombre AS punto, so.nombres, so.apellidos,  
       so.direccion, b.nombre AS barrio, c.nombre AS comuna, s.estado, g.latitud, g.longitud  
FROM solicitudes s  
INNER JOIN solicitantes so ON s.id\_solicitante \= so.id\_solicitante  
INNER JOIN barrios b ON so.id\_barrio \= b.id\_barrio  
INNER JOIN comunas c ON b.id\_comuna \= c.id\_comuna  
INNER JOIN puntos\_atencion p ON s.id\_punto \= p.id\_punto  
LEFT JOIN georreferenciacion g ON s.id\_solicitud \= g.id\_solicitud  
WHERE s.fecha\_radicacion \>= :inicio AND s.fecha\_radicacion \< DATE\_ADD(:fin, INTERVAL 1 DAY)  
ORDER BY s.fecha\_radicacion DESC;  
Justificación: los INNER JOIN reúnen ciudadano, barrio, comuna y punto; el LEFT JOIN mantiene visibles las solicitudes que aún no tengan coordenadas.

**DCL.** Esta pantalla solo lee datos: le basta el permiso SELECT. El acceso del perfil enrutador se controla además en la aplicación con el rol de la sesión.

**TCL.** No se usa. Justificación: es una consulta de solo lectura que no cambia datos.

## **8\. Programación dentro de la base de datos (puntos 5 al 8\)**

Para los puntos 5 al 8 se usaron dos conceptos de programación dentro de la base de datos: **triggers (disparadores)** y **procedimientos almacenados**. Todo está en el script baseDeDatos/encuestas\_db\_sql1\_5\_PROGRAMACION.sql, que se ejecuta después de importar encuestas\_db.sql.

### **8.1 Punto 5 — Trigger que protege la oficina principal**

La oficina principal (comuna 17\) concentra toda la operación de distribución. Este trigger se ejecuta solo, antes de borrar un punto de atención, y cancela el borrado si el punto es la oficina principal.

DELIMITER \$\$  
CREATE TRIGGER trg\_proteger\_oficina\_principal  
BEFORE DELETE ON puntos\_atencion  
FOR EACH ROW  
BEGIN  
    IF OLD.es\_principal \= 1 THEN  
        SIGNAL SQLSTATE '45000'  
        SET MESSAGE\_TEXT \= 'No se puede eliminar la oficina principal';  
    END IF;  
END\$\$  
DELIMITER ;  
Justificación: los puntos de atención son fijos en la ciudad (punto 5\) y la oficina principal no puede faltar. La regla vive en la base de datos, por lo que se cumple sin importar desde dónde se intente borrar el punto.

### **8.2 Punto 6 — Procedimiento almacenado que genera la hoja de ruta**

Crea la carga, toma las solicitudes pendientes más urgentes (hasta el límite, normalmente 20), las asigna y deja el historial. Todo ocurre en una transacción y devuelve el número de la hoja y la cantidad de solicitudes.

CREATE PROCEDURE sp\_generar\_hoja\_ruta(  
    IN  p\_id\_encuestador INT UNSIGNED,  
    IN  p\_id\_enrutador   INT UNSIGNED,  
    IN  p\_fecha\_visita   DATE,  
    IN  p\_limite         INT,  
    OUT p\_id\_carga       INT UNSIGNED,  
    OUT p\_cantidad       INT  
)  
BEGIN  
    DECLARE v\_encuestador\_valido INT DEFAULT 0;  
    DECLARE EXIT HANDLER FOR SQLEXCEPTION  
    BEGIN  
        ROLLBACK;  
        RESIGNAL;  
    END;

    SELECT COUNT(\*) INTO v\_encuestador\_valido  
    FROM usuarios  
    WHERE id\_usuario \= p\_id\_encuestador AND id\_rol \= 3 AND estado \= 'activo';  
    IF v\_encuestador\_valido \= 0 THEN  
        SIGNAL SQLSTATE '45000' SET MESSAGE\_TEXT \= 'El encuestador seleccionado no es válido';  
    END IF;  
    IF p\_limite \< 1 THEN  
        SIGNAL SQLSTATE '45000' SET MESSAGE\_TEXT \= 'El límite de solicitudes debe ser mayor que cero';  
    END IF;

    START TRANSACTION;

    INSERT INTO cargas (id\_encuestador, id\_enrutador, fecha\_visita, estado)  
    VALUES (p\_id\_encuestador, p\_id\_enrutador, p\_fecha\_visita, 'programada');  
    SET p\_id\_carga \= LAST\_INSERT\_ID();

    UPDATE solicitudes s  
    INNER JOIN (  
        SELECT s2.id\_solicitud  
        FROM solicitudes s2  
        INNER JOIN solicitantes so ON so.id\_solicitante \= s2.id\_solicitante  
        INNER JOIN barrios b ON b.id\_barrio \= so.id\_barrio  
        WHERE s2.estado \= 'radicada' AND s2.id\_carga IS NULL  
        ORDER BY s2.fecha\_limite ASC, b.id\_comuna ASC, b.id\_barrio ASC, s2.id\_solicitud ASC  
        LIMIT p\_limite  
    ) elegidas ON elegidas.id\_solicitud \= s.id\_solicitud  
    SET s.id\_carga \= p\_id\_carga, s.estado \= 'asignada'  
    WHERE s.estado \= 'radicada' AND s.id\_carga IS NULL;

    SELECT COUNT(\*) INTO p\_cantidad FROM solicitudes WHERE id\_carga \= p\_id\_carga;  
    IF p\_cantidad \= 0 THEN  
        ROLLBACK;  
        SIGNAL SQLSTATE '45000' SET MESSAGE\_TEXT \= 'No hay solicitudes pendientes para asignar';  
    END IF;

    INSERT INTO historial\_estados (id\_solicitud, estado, id\_usuario)  
    SELECT id\_solicitud, 'asignada', p\_id\_enrutador FROM solicitudes WHERE id\_carga \= p\_id\_carga;

    COMMIT;  
END  
Justificación: generar la hoja implica varios pasos que deben cumplirse todos o ninguno (crear la carga, asignar las solicitudes y dejar el historial). El procedimiento los agrupa en una sola unidad dentro de la base de datos, con un manejador de errores que deshace todo si algo falla. Las solicitudes más urgentes salen primero, lo que ayuda a cumplir el plazo de 15 días.

Cómo la usa la aplicación: el método generarCarga de CargaModel ejecuta CALL sp\_generar\_hoja\_ruta con los datos que elige el enrutador y muestra al usuario los mensajes que lanza el procedimiento.

### **8.3 Punto 7 — Trigger que controla la entrega de la hoja**

La hoja de ruta se entrega la mañana de la visita. Este trigger se ejecuta antes de modificar una hoja y: impide pasarla a en\_campo antes de su fecha de visita, registra automáticamente la fecha y hora de entrega, e impide reabrir una hoja cerrada.

CREATE TRIGGER trg\_validar\_entrega\_hoja  
BEFORE UPDATE ON cargas  
FOR EACH ROW  
BEGIN  
    IF OLD.estado \= 'cerrada' AND NEW.estado \<\> 'cerrada' THEN  
        SIGNAL SQLSTATE '45000'  
        SET MESSAGE\_TEXT \= 'Una hoja de ruta cerrada no se puede reabrir';  
    END IF;

    IF OLD.estado \= 'programada' AND NEW.estado \= 'en\_campo' THEN  
        IF NEW.fecha\_visita \> CURDATE() THEN  
            SIGNAL SQLSTATE '45000'  
            SET MESSAGE\_TEXT \= 'La hoja no se puede entregar antes de su fecha de visita';  
        END IF;  
        IF NEW.entregada\_en IS NULL THEN  
            SET NEW.entregada\_en \= NOW();  
        END IF;  
    END IF;  
END  
Justificación: la regla del punto 7 (entrega a la mañana siguiente) se vuelve parte de la base de datos y no depende de que cada pantalla la valide. Además deja la trazabilidad de la entrega de forma automática.

### **8.4 Punto 8 — Procedimiento almacenado para el informe**

Entrega el resumen de solicitudes por estado en un rango de fechas.

CREATE PROCEDURE sp\_resumen\_por\_estado(IN p\_desde DATE, IN p\_hasta DATE)  
BEGIN  
    SELECT estado, COUNT(\*) AS total  
    FROM solicitudes  
    WHERE fecha\_radicacion \>= p\_desde  
      AND fecha\_radicacion \< DATE\_ADD(p\_hasta, INTERVAL 1 DAY)  
    GROUP BY estado;  
END  
Justificación: el cálculo del informe queda dentro de la base de datos y el PDF solo lo muestra. El método solicitudesPorEstado de InformeModel ejecuta CALL sp\_resumen\_por\_estado con las fechas que elige el administrador.

## **9\. Pruebas**

### **9.1 Estrategia**

Se hicieron pruebas funcionales de caja negra en el navegador con los usuarios de prueba (definidos en el archivo readme.txt) y se verificaron los datos guardados en phpMyAdmin. Los triggers y procedimientos almacenados se probaron ejecutándolos directamente en SQL. Cada caso indica la entrada, el resultado esperado y el resultado obtenido.

### **9.2 Casos de la Entrega 1**

| Id | Módulo | Caso | Resultado esperado | Resultado obtenido |
| :---- | :---- | :---- | :---- | :---- |
| P-01 | Login | Ingresar como ventanilla con credenciales correctas | Entra al formulario de registro | Aprobada |
| P-02 | Login | Ingresar con contraseña incorrecta | Mensaje “Usuario o contraseña incorrectos.” | Aprobada |
| P-03 | Login | Ingresar con cada uno de los 5 perfiles | Cada perfil llega a su pantalla sin volver al login | Aprobada |
| P-04 | Acceso | Ventanilla abre la bitácora del enrutador | Mensaje “No tienes permiso para ver esta página.” | Aprobada |
| P-05 | Acceso | Abrir una pantalla interna sin sesión | Redirige al login | Aprobada |
| P-06 | Ventanilla | Registrar una solicitud completa | Se guardan solicitante, solicitud y ubicación; el punto es el del usuario | Aprobada |
| P-07 | Ventanilla | Enviar el formulario con campos vacíos | El navegador no deja enviar | Aprobada |
| P-08 | Georreferenciación | Pulsar “Capturar Coordenadas Actuales” | Se llenan latitud y longitud | Aprobada |
| P-09 | Georreferenciación | Negar el permiso de ubicación | Aviso de error y campos vacíos | Aprobada |
| P-10 | Puntos de atención | Abrir el mapa de puntos | Se ven 8 marcadores | Aprobada |
| P-11 | Bitácora | Abrir la bitácora como enrutador | Solo solicitudes de hoy, con punto, barrio y comuna | Aprobada |
| P-12 | Bitácora | Elegir otra fecha | Solo solicitudes de ese día | Aprobada |
| P-13 | Seguridad | Escribir ' OR '1'='1 como correo | Acceso rechazado | Aprobada |
| P-14 | Seguridad | Revisar la columna password\_hash en la base | Contiene un hash, no la contraseña | Aprobada |

### 

### **9.3 Casos de la Entrega 2**

| Id | Módulo | Caso | Resultado esperado | Resultado obtenido |
| :---- | :---- | :---- | :---- | :---- |
| P-16 | Hoja de ruta | Generar una hoja para un encuestador | Se crea con hasta 20 solicitudes, que pasan a ASIGNADA | Aprobada |
| P-17 | Hoja de ruta | Generar una hoja sin solicitudes pendientes | Aviso de que no hay pendientes y no se crea la hoja | Aprobada |
| P-18 | Distribución | Previsualizar y confirmar la distribución automática | Respeta 10 visitas urbanas y 5 rurales por encuestador al día | Aprobada |
| P-19 | Entrega | Ventanilla entrega una hoja del día | La hoja pasa a EN\_CAMPO y queda quién y cuándo | Aprobada |
| P-20 | Entrega | Intentar entregar una hoja con fecha futura | No se permite | Aprobada |
| P-21 | Entrega | Ventanilla abre una hoja de otro punto | Acceso denegado | Aprobada |
| P-22 | Informes | Resumen en PDF con un rango válido | PDF con las tablas por estado y por punto | Aprobada |
| P-23 | Informes | Rango con “Desde” posterior a “Hasta” | Aviso en la misma pantalla, sin abrir el PDF | Aprobada |
| P-24 | Informes | Solicitudes por vencer con 15 días | PDF horizontal con las solicitudes y sus días restantes | Aprobada |
| P-25 | Dashboard | Abrir el dashboard como administrador | Tarjetas y gráficos con los datos de la base | Aprobada |
| P-26 | Dashboard | Abrir el dashboard como ventanilla | “No tienes permiso para ver esta página.” | Aprobada |
| P-27 | Encuestador | Registrar una encuesta con la hoja EN\_CAMPO | Se guarda con el nombre del encuestador; la solicitud pasa a VISITADA | Aprobada |
| P-28 | Encuestador | Registrar con la hoja sin entregar | Aviso y no deja registrar | Aprobada |
| P-29 | Encuestador | Edad que no corresponde a la fecha de nacimiento | Error y conserva lo escrito | Aprobada |
| P-30 | Encuestador | Registrar una encuesta sin menores | Se guarda | Aprobada |
| P-31 | Calidad | Revisar una encuesta y marcarla apta | La solicitud pasa a APTO y queda en el historial | Aprobada |
| P-32 | Calidad | Marcar no apta sin observaciones | Se rechaza y pide el motivo | Aprobada |
| P-33 | Calidad | Revisar dos veces la misma encuesta | La segunda vez se rechaza | Aprobada |
| P-34 | Administración | Crear un usuario y luego desactivarlo | El usuario desactivado no puede ingresar | Aprobada |
| P-35 | Administración | Exportar las solicitudes a CSV | Se descarga el archivo | Aprobada |
| P-36 | Base de datos (punto 5\) | DELETE de la oficina principal | Error “No se puede eliminar la oficina principal” | Aprobada |
| P-37 | Base de datos (punto 6\) | CALL sp\_generar\_hoja\_ruta con un encuestador válido | Devuelve la hoja y la cantidad; las solicitudes quedan ASIGNADA | Aprobada |
| P-38 | Base de datos (punto 7\) | Pasar a en\_campo una hoja con fecha futura | Error “La hoja no se puede entregar antes de su fecha de visita” | Aprobada |
| P-39 | Base de datos (punto 8\) | CALL sp\_resumen\_por\_estado con un rango de fechas | Una fila por estado con su total | Aprobada |

### **9.4 Pruebas unitarias**

Las pruebas de esta entrega son funcionales y de caja negra, y las de la base de datos se ejecutan directamente en SQL. Quedan como mejora futura las pruebas automatizadas de los métodos de los modelos.

## **10\. Conclusiones y trabajo futuro**

ENCUESTAS360 automatiza el recorrido completo de una solicitud: se radica en ventanilla con su ubicación, el enrutador la asigna a una hoja de ruta, ventanilla entrega la hoja, el encuestador registra la encuesta y calidad publica el resultado, mientras el administrador sigue la operación con informes y un dashboard centrado en el plazo de 15 días.

La arquitectura MVC separó las responsabilidades y facilitó el trabajo en equipo. La base de datos relacional, con llaves, transacciones, triggers y procedimientos almacenados, protege la integridad de los datos y las reglas del proceso, y el diseño evita los errores del formato impreso, como los barrios mal asignados o las edades que no corresponden a la fecha de nacimiento.

Como trabajo futuro se contempla:

* Permitir que el encuestador corrija y reenvíe las encuestas que calidad devuelve (hoy las ve con el motivo, pero no puede corregirlas desde la aplicación).  
* Agregar pruebas automatizadas de los modelos.  
* Desplegar la aplicación con el usuario de base de datos de permisos mínimos propuesto en el script DCL.  
* Registrar en el sistema la llamada de confirmación que el encuestador hace un día antes de la visita.