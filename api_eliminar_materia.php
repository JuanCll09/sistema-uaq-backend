<?php
// --- Líneas de depuración ---
ini_set('display_errors', 1);
error_reporting(E_ALL);
// ---------------------------------

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, OPTIONS"); // Usamos POST para eliminar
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

$conexion = new mysqli($servidor, $usuario_db, $contrasena_db, $nombre_db);
$conexion->set_charset("utf8mb4");

if ($conexion->connect_error) {
    http_response_code(500);
    die(json_encode(["success" => false, "message" => "Conexión fallida: " . $conexion->connect_error]));
}

$datos = json_decode(file_get_contents("php://input"));

// 1. Validar datos de entrada
if (!isset($datos->materia_id) || !is_numeric($datos->materia_id)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Se requiere 'materia_id' numérico."]);
    die();
}

// 2. Preparar la consulta
$sql = "DELETE FROM Materias WHERE materia_id = ?";
$stmt = $conexion->prepare($sql);

if ($stmt === false) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Error al preparar la consulta: " . $conexion->error]);
    $conexion->close();
    die();
}

$stmt->bind_param("i", $datos->materia_id);

// 3. Ejecutar y verificar
if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Materia eliminada exitosamente."]);
    } else {
        http_response_code(404); // Not Found
        echo json_encode(["success" => false, "message" => "No se encontró ninguna materia con ese ID."]);
    }
} else {
    // --- MANEJO DE ERROR DE CLAVE FORÁNEA ---
    // (Error 1451: No se puede eliminar porque otra tabla depende de este registro)
    if ($conexion->errno == 1451) {
        http_response_code(409); // Conflict
        echo json_encode(["success" => false, "message" => "Error: No se puede eliminar la materia porque ya está asignada a una o más clases. Elimine las clases asociadas primero."]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Error al eliminar la materia: " . $stmt->error]);
    }
}

$stmt->close();
$conexion->close();
?>