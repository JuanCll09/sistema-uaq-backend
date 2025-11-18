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

// 1. Validar datos de entrada (¡Ahora también necesitamos el clase_id!)
if (
    !isset($datos->clase_id) || !is_numeric($datos->clase_id) ||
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

// 2. --- ¡LÓGICA DE CONFLICTOS (MODIFICADA)! ---
if ($datos->hora_inicio >= $datos->hora_fin) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Error: La hora de inicio debe ser anterior a la hora de fin."]);
    die();
}

// Preparamos la consulta para buscar conflictos
// La lógica es la misma, PERO excluimos la clase que estamos editando
// (Añadimos "AND clase_id != ?")
$stmt_conflicto = $conexion->prepare(
    "SELECT 
        (SELECT COUNT(*) FROM Clases WHERE aula_id = ? AND dia = ? AND hora_fin > ? AND hora_inicio < ? AND clase_id != ?) AS conflicto_aula,
        (SELECT COUNT(*) FROM Clases WHERE docente_id = ? AND dia = ? AND hora_fin > ? AND hora_inicio < ? AND clase_id != ?) AS conflicto_docente"
);

// "isssi isssi" = Integer, String, String, String, Integer (x2)
$stmt_conflicto->bind_param(
    "isssiisssi",
    // Conflicto de Aula
    $datos->aula_id,
    $datos->dia,
    $datos->hora_inicio, 
    $datos->hora_fin,
    $datos->clase_id, // Excluir esta clase de la revisión
    
    // Conflicto de Docente
    $datos->docente_id,
    $datos->dia,
    $datos->hora_inicio,
    $datos->hora_fin,
    $datos->clase_id // Excluir esta clase de la revisión
);

$stmt_conflicto->execute();
$resultado = $stmt_conflicto->get_result()->fetch_assoc();
$stmt_conflicto->close();

if ($resultado['conflicto_aula'] > 0) {
    http_response_code(409); // Conflict
    echo json_encode(["success" => false, "message" => "Conflicto de Aula: El aula seleccionada ya está ocupada en ese horario."]);
    die();
}

if ($resultado['conflicto_docente'] > 0) {
    http_response_code(409); // Conflict
    echo json_encode(["success" => false, "message" => "Conflicto de Docente: El docente seleccionado ya tiene una clase en ese horario."]);
    die();
}

// 3. --- FIN DE LÓGICA DE CONFLICTOS ---
// Si llegamos aquí, no hay conflictos. Procedemos a ACTUALIZAR.

$stmt_update = $conexion->prepare("UPDATE Clases SET materia_id = ?, docente_id = ?, aula_id = ?, dia = ?, hora_inicio = ?, hora_fin = ? WHERE clase_id = ?");
$stmt_update->bind_param(
    "iiisssi", // Integer, Integer, Integer, String, String, String, Integer
    $datos->materia_id,
    $datos->docente_id,
    $datos->aula_id,
    $datos->dia,
    $datos->hora_inicio,
    $datos->hora_fin,
    $datos->clase_id // El ID para el WHERE
);

if ($stmt_update->execute()) {
    http_response_code(200); // OK
    echo json_encode([
        "success" => true,
        "message" => "Clase actualizada exitosamente."
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Error al actualizar la clase: " . $stmt_update->error
    ]);
}

$stmt_update->close();
$conexion->close();
?>