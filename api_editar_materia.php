<?php
// --- Líneas de depuración ---
ini_set('display_errors', 1);
error_reporting(E_ALL);
// ---------------------------------

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, OPTIONS"); // Usamos POST para editar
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

// 1. Validar datos de entrada (sin 'creditos')
// --- ¡CAMBIO AQUÍ! ---
if (!isset($datos->materia_id) || !is_numeric($datos->materia_id) || !isset($datos->clave) || !isset($datos->nombre)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Datos incompletos. Se requiere ID, clave y nombre."]);
    die();
}
// (Se eliminó la validación de créditos)


// 2. Preparar la consulta (sin 'creditos')
// --- ¡CAMBIO AQUÍ! ---
$sql = "UPDATE Materias SET clave = ?, nombre = ? WHERE materia_id = ?";
$stmt = $conexion->prepare($sql);

if ($stmt === false) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Error al preparar la consulta: " . $conexion->error]);
    $conexion->close();
    die();
}

// Asumo que clave=string, nombre=string, materia_id=integer
// --- ¡CAMBIO AQUÍ! ---
$stmt->bind_param("ssi", $datos->clave, $datos->nombre, $datos->materia_id);

// 3. Ejecutar y verificar
if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Materia actualizada exitosamente."]);
    } else {
        http_response_code(200); // OK, pero no hubo cambios
        echo json_encode(["success" => true, "message" => "No se realizaron cambios (datos iguales)."]);
    }
} else {
    // Manejar error de clave duplicada
    if ($conexion->errno == 1062) {
        http_response_code(409); // Conflict
        echo json_encode(["success" => false, "message" => "Error: La clave de la materia ya existe."]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Error al actualizar la materia: " . $stmt->error]);
    }
}

$stmt->close();
$conexion->close();
?>