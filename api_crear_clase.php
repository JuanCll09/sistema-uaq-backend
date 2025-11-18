<?php
// --- INICIO DE CONFIGURACIÓN ---
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

// --- Manejo de la Petición "Pre-pregunta" (OPTIONS) ---
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}
// --- FIN DE MANEJO DE OPTIONS ---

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
    !isset($datos->materia_id) || !is_numeric($datos->materia_id) ||
    !isset($datos->docente_id) || !is_numeric($datos->docente_id) ||
    !isset($datos->aula_id) || !is_numeric($datos->aula_id) ||
    !isset($datos->dia) || empty($datos->dia) ||
    !isset($datos->hora_inicio) || empty($datos->hora_inicio) ||
    !isset($datos->hora_fin) || empty($datos->hora_fin)
) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Error: Todos los campos son obligatorios."]);
    die();
}

// 2. --- ¡LÓGICA DE CONFLICTOS! ---
// (Basada en el documento original: "evitar la duplicidad y el cruce de horarios")

if ($datos->hora_inicio >= $datos->hora_fin) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Error: La hora de inicio debe ser anterior a la hora de fin."]);
    die();
}

// Preparamos la consulta para buscar conflictos
// Un conflicto existe si:
// 1. Un AULA está ocupada en ese DÍA y HORA.
// 2. Un DOCENTE ya tiene clase en ese DÍA y HORA.
//
// Lógica de traslape: La nueva clase (A) choca con una existente (B) si:
// (A_inicio < B_fin) Y (A_fin > B_inicio)
//
$stmt_conflicto = $conexion->prepare(
    "SELECT 
        (SELECT COUNT(*) FROM Clases WHERE aula_id = ? AND dia = ? AND hora_fin > ? AND hora_inicio < ?) AS conflicto_aula,
        (SELECT COUNT(*) FROM Clases WHERE docente_id = ? AND dia = ? AND hora_fin > ? AND hora_inicio < ?) AS conflicto_docente"
);

// "isssisss" = Integer, String, String, String, Integer, String, String, String
$stmt_conflicto->bind_param(
    "isssisss",
    // Conflicto de Aula
    $datos->aula_id,
    $datos->dia,
    $datos->hora_inicio, // Nueva clase termina DESPUÉS de que una existente empieza
    $datos->hora_fin,    // Nueva clase empieza ANTES de que una existente termine
    
    // Conflicto de Docente
    $datos->docente_id,
    $datos->dia,
    $datos->hora_inicio,
    $datos->hora_fin
);

$stmt_conflicto->execute();
$resultado = $stmt_conflicto->get_result()->fetch_assoc();
$stmt_conflicto->close();

if ($resultado['conflicto_aula'] > 0) {
    http_response_code(409); // 409 Conflict
    echo json_encode(["success" => false, "message" => "Conflicto de Aula: El aula seleccionada ya está ocupada en ese horario."]);
    die();
}

if ($resultado['conflicto_docente'] > 0) {
    http_response_code(409); // 409 Conflict
    echo json_encode(["success" => false, "message" => "Conflicto de Docente: El docente seleccionado ya tiene una clase en ese horario."]);
    die();
}

// 3. --- FIN DE LÓGICA DE CONFLICTOS ---
// Si llegamos aquí, no hay conflictos. Procedemos a INSERTAR.

$stmt_insert = $conexion->prepare("INSERT INTO Clases (materia_id, docente_id, aula_id, dia, hora_inicio, hora_fin) VALUES (?, ?, ?, ?, ?, ?)");
$stmt_insert->bind_param(
    "iiisss", // Integer, Integer, Integer, String, String, String
    $datos->materia_id,
    $datos->docente_id,
    $datos->aula_id,
    $datos->dia,
    $datos->hora_inicio,
    $datos->hora_fin
);

if ($stmt_insert->execute()) {
    http_response_code(201); // Created
    echo json_encode([
        "success" => true,
        "message" => "Clase creada exitosamente.",
        "nuevo_id" => $conexion->insert_id
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Error al guardar la clase: " . $stmt_insert->error
    ]);
}

$stmt_insert->close();
$conexion->close();
?>