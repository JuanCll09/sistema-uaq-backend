<?php
// --- Líneas de depuración ---
ini_set('display_errors', 1);
error_reporting(E_ALL);
// ---------------------------------

// --- INICIO DE CONFIGURACIÓN ---
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

// Manejo de la Petición "Pre-pregunta" (OPTIONS)
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}
// --- FIN DE MANEJO DE OPTIONS ---

// Configuración de la Base de Datos
$servidor = "localhost";
$usuario_db = "root";
$contrasena_db = "";
$nombre_db = "uaq_sistema";
// --- FIN DE CONFIGURACIÓN ---

// 1. Validar que recibimos el 'alumno_id'
if (!isset($_GET['alumno_id']) || !is_numeric($_GET['alumno_id'])) {
    http_response_code(400); // Bad Request
    echo json_encode([
        "success" => false,
        "message" => "Error: Se requiere el 'alumno_id' y debe ser numérico."
    ]);
    die();
}

$alumno_id = (int)$_GET['alumno_id'];

// 2. Crear la conexión
$conexion = new mysqli($servidor, $usuario_db, $contrasena_db, $nombre_db);
$conexion->set_charset("utf8mb4"); // Aseguramos UTF-8

// 3. Verificar conexión
if ($conexion->connect_error) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Conexión fallida: " . $conexion->connect_error]);
    die();
}

// 4. Preparar la consulta SQL
/*
Esta consulta ahora une:
- Inscripciones (para el filtro de alumno)
- Clases (para materia y docente)
- Materias (para nombre de materia)
- Usuarios (para nombre de docente)
- Calificaciones (¡NUEVO!) para la nota y comentarios.
*/

// --- ¡ESTA ES LA CONSULTA CORREGIDA! ---
// Usamos LEFT JOIN por si el alumno está inscrito pero aún no tiene calificación.
$sql = "SELECT 
            m.clave AS materia_clave,
            m.nombre AS materia_nombre,
            u.nombre_completo AS docente_nombre,
            cal.calificacion,  -- Se obtiene de la tabla Calificaciones
            cal.comentarios    -- Se obtiene de la tabla Calificaciones
        FROM Inscripciones AS i
        JOIN Clases AS c ON i.clase_id = c.clase_id
        JOIN Materias AS m ON c.materia_id = m.materia_id
        JOIN Usuarios AS u ON c.docente_id = u.usuario_id
        LEFT JOIN Calificaciones AS cal ON i.inscripcion_id = cal.inscripcion_id
        WHERE i.alumno_id = ?";

$stmt = $conexion->prepare($sql);

// 4.1. Verificar si la preparación de la consulta falló
if ($stmt === false) {
    http_response_code(500); // Internal Server Error
    echo json_encode([
        "success" => false, 
        "message" => "Error en la consulta SQL (prepare): " . $conexion->error 
    ]);
    $conexion->close();
    die();
}

$stmt->bind_param("i", $alumno_id);

$calificaciones = [];

// 5. Ejecutar la consulta
if ($stmt->execute()) {
    $resultado = $stmt->get_result();
    if ($resultado->num_rows > 0) {
        
        // --- MODIFICADO PARA MANEJAR ACENTO SI EXISTE ---
        while ($fila = $resultado->fetch_assoc()) {
            
            // Verificamos si la columna se llama 'calificacion' o 'calificación'
            $nota = null;
            if (isset($fila['calificacion'])) {
                $nota = $fila['calificacion'];
            } else if (isset($fila['calificación'])) {
                $nota = $fila['calificación'];
            }

            $calificaciones[] = [
                'materia_clave' => $fila['materia_clave'],
                'materia_nombre' => $fila['materia_nombre'],
                'docente_nombre' => $fila['docente_nombre'],
                'calificacion' => $nota, // Asignamos la nota (con o sin acento)
                'comentarios' => $fila['comentarios']
            ];
        }
    }
    http_response_code(200);
    echo json_encode($calificaciones);

} else {
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Error al ejecutar la consulta: " . $stmt->error
    ]);
}

// 6. Cerrar todo
$stmt->close();
$conexion->close();
?>