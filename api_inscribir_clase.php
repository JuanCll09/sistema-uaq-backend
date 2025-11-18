<?php
// --- INICIO DE CONFIGURACIÓN ---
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
// --- FIN DE CONFIGURACIÓN ---

$conexion = new mysqli($servidor, $usuario_db, $contrasena_db, $nombre_db);

if ($conexion->connect_error) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Conexión fallida: " . $conexion->connect_error]);
    die();
}

$datos = json_decode(file_get_contents("php://input"));

// 1. Validar datos de entrada
if (
    !isset($datos->alumno_id) || !is_numeric($datos->alumno_id) ||
    !isset($datos->clase_id) || !is_numeric($datos->clase_id)
) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Error: Se requiere 'alumno_id' y 'clase_id'."]);
    die();
}

// 2. Preparar la consulta SQL para INSERTAR de forma segura
$stmt_insert = $conexion->prepare("INSERT INTO Inscripciones (alumno_id, clase_id) VALUES (?, ?)");
$stmt_insert->bind_param(
    "ii", // Integer, Integer
    $datos->alumno_id,
    $datos->clase_id
);

// 3. Ejecutar y manejar errores (incluyendo duplicados)
if ($stmt_insert->execute()) {
    http_response_code(201); // Created
    echo json_encode([
        "success" => true,
        "message" => "¡Inscripción exitosa!",
        "nuevo_id" => $conexion->insert_id
    ]);
} else {
    // Revisamos si el error es por "Llave Duplicada" (código 1062)
    if ($conexion->errno == 1062) {
        http_response_code(409); // Conflict
        echo json_encode([
            "success" => false, 
            "message" => "Error: Ya estás inscrito en esta clase."
        ]);
    } else {
        // Otro tipo de error
        http_response_code(500);
        echo json_encode([
            "success" => false, 
            "message" => "Error al guardar la inscripción: " . $stmt_insert->error
        ]);
    }
}

$stmt_insert->close();
$conexion->close();
?>