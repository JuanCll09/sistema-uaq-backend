<?php
// --- INICIO DE CONFIGURACIÓN ---
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

$servidor = "localhost";
$usuario_db = "root";
$contrasena_db = "";
$nombre_db = "uaq_sistema";
// --- FIN DE CONFIGURACIÓN ---

$conexion = new mysqli($servidor, $usuario_db, $contrasena_db, $nombre_db);

if ($conexion->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Conexión fallida: " . $conexion->connect_error]);
    die();
}

// 1. Validar que recibimos el ID de la CLASE por la URL
if (!isset($_GET['clase_id']) || !is_numeric($_GET['clase_id'])) {
    http_response_code(400); // Bad Request
    echo json_encode(["error" => "Se requiere el 'clase_id'."]);
    die();
}
$clase_id = (int)$_GET['clase_id'];

// 2. Ejecutar la consulta SQL
// Esta consulta:
// 1. Obtiene las Inscripciones para una 'clase_id' específica.
// 2. Une (JOIN) con Usuarios para obtener el nombre del alumno.
// 3. Une (LEFT JOIN) con Calificaciones para obtener la calificación (si existe).
$stmt = $conexion->prepare("
    SELECT 
        u.usuario_id, 
        u.nombre_completo, 
        i.inscripcion_id,
        cal.calificacion_id,
        cal.calificacion,
        cal.comentarios
    FROM Inscripciones i
    JOIN Usuarios u ON i.alumno_id = u.usuario_id
    LEFT JOIN Calificaciones cal ON i.inscripcion_id = cal.inscripcion_id
    WHERE i.clase_id = ? AND u.rol = 'alumno'
    ORDER BY u.nombre_completo ASC
");

$stmt->bind_param("i", $clase_id); // "i" por Integer
$stmt->execute();
$resultado = $stmt->get_result();

// 3. Procesar resultados y devolver JSON
$alumnos = [];
if ($resultado && $resultado->num_rows > 0) {
    while($fila = $resultado->fetch_assoc()) {
        $alumnos[] = $fila;
    }
}

// 4. Devolver la respuesta en formato JSON
echo json_encode($alumnos);

// 5. Cerrar conexión
$stmt->close();
$conexion->close();
?>