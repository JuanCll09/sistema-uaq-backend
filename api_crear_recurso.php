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

// Configuración de la Base de Datos
$servidor = "localhost";
$usuario_db = "root";
$contrasena_db = "";
$nombre_db = "uaq_sistema";
// --- FIN DE CONFIGURACIÓN ---

// 1. Crear la conexión
$conexion = new mysqli($servidor, $usuario_db, $contrasena_db, $nombre_db);

// 2. Verificar conexión
if ($conexion->connect_error) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Conexión fallida: " . $conexion->connect_error]);
    die();
}

// 3. Leer los datos JSON enviados desde React
$datos = json_decode(file_get_contents("php://input"));

// 4. Validar que recibimos los datos esperados
if (
    !isset($datos->nombre) || empty(trim($datos->nombre)) ||
    !isset($datos->categoria) || empty(trim($datos->categoria)) ||
    !isset($datos->estado) || empty(trim($datos->estado))
) {
    http_response_code(400); // Bad Request
    echo json_encode([
        "success" => false, 
        "message" => "Error: Los campos 'nombre', 'categoria' y 'estado' son obligatorios."
    ]);
    die();
}

// (NUEVO) Manejamos los campos opcionales (responsable y fecha)
$responsable = isset($datos->responsable) ? $datos->responsable : null;
$fecha_adquisicion = isset($datos->fecha_adquisicion) && !empty($datos->fecha_adquisicion) ? $datos->fecha_adquisicion : null;

// 5. Preparar la consulta SQL para INSERTAR de forma segura
$stmt = $conexion->prepare("INSERT INTO Recursos (nombre, categoria, estado, responsable, fecha_adquisicion) VALUES (?, ?, ?, ?, ?)");
// "sssss" significa: String, String, String, String, String
$stmt->bind_param(
    "sssss", 
    $datos->nombre, 
    $datos->categoria, 
    $datos->estado,
    $responsable,
    $fecha_adquisicion
);

// 6. Ejecutar la consulta y verificar si fue exitosa
if ($stmt->execute()) {
    http_response_code(201); // 201 Created
    echo json_encode([
        "success" => true,
        "message" => "Recurso '" . $datos->nombre . "' creado exitosamente.",
        "nuevo_id" => $conexion->insert_id 
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Error al guardar el recurso: " . $stmt->error
    ]);
}

// 7. Cerrar todo
$stmt->close();
$conexion->close();
?>