<?php
// --- Líneas de depuración ---
ini_set('display_errors', 1);
error_reporting(E_ALL);
// ---------------------------------

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, OPTIONS");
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
// --- ¡CAMBIO AQUÍ! ---
if (!isset($datos->clave) || !isset($datos->nombre)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Datos incompletos. Se requiere clave y nombre."]);
    die();
}
// (Se eliminó la validación de créditos)


// 2. Preparar la consulta
// --- ¡CAMBIO AQUÍ! ---
$sql = "INSERT INTO Materias (clave, nombre) VALUES (?, ?)";
$stmt = $conexion->prepare($sql);

if ($stmt === false) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Error al preparar la consulta: " . $conexion->error]);
    $conexion->close();
    die();
}

// Asumo que clave=string, nombre=string
// --- ¡CAMBIO AQUÍ! ---
$stmt->bind_param("ss", $datos->clave, $datos->nombre);

// 3. Ejecutar y verificar
if ($stmt->execute()) {
    http_response_code(201); // 201 Created
    echo json_encode(["success" => true, "message" => "Materia creada exitosamente."]);
} else {
    // Manejar error de clave duplicada (ej. clave "123" ya existe)
    if ($conexion->errno == 1062) { 
        http_response_code(409); // 409 Conflict
        echo json_encode(["success" => false, "message" => "Error: La clave de la materia ya existe."]);
    } else {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Error al crear la materia: " . $stmt->error]);
    }
}

$stmt->close();
$conexion->close();
?>