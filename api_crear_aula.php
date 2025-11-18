<?php
// --- INICIO DE CONFIGURACIÓN ---
// Permitir que React (desde localhost:3000) se conecte a esta API
header("Access-Control-Allow-Origin: http://localhost:3000");
// Permitimos MÁS métodos, incluyendo OPTIONS para la "pre-pregunta"
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
// Permitimos las cabeceras que React envía (Content-Type)
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Indicar que la respuesta es JSON
header("Content-Type: application/json; charset=UTF-8");

// --- Manejo de la Petición "Pre-pregunta" (OPTIONS) ---
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200); // OK
    exit(); // Salimos del script, no necesitamos procesar más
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
    http_response_code(500); // Internal Server Error
    echo json_encode([
        "success" => false, 
        "message" => "Conexión fallida: " . $conexion->connect_error
    ]);
    die();
}

// 3. Leer los datos JSON enviados desde React
$datos = json_decode(file_get_contents("php://input"));

// 4. Validar que recibimos los datos esperados
if (
    !isset($datos->nombre) || empty(trim($datos->nombre)) ||
    !isset($datos->edificio) || empty(trim($datos->edificio)) ||
    !isset($datos->capacidad) || !is_numeric($datos->capacidad) ||
    !isset($datos->tipo) || empty(trim($datos->tipo))
) {
    http_response_code(400); // Bad Request
    echo json_encode([
        "success" => false, 
        "message" => "Error: Todos los campos son obligatorios y la capacidad debe ser un número."
    ]);
    die();
}

// 5. Preparar la consulta SQL para INSERTAR de forma segura
$stmt = $conexion->prepare("INSERT INTO Aulas (nombre, edificio, capacidad, tipo) VALUES (?, ?, ?, ?)");
// "ssis" significa: String, String, Integer (entero), String
$stmt->bind_param(
    "ssis", 
    $datos->nombre, 
    $datos->edificio, 
    $datos->capacidad, 
    $datos->tipo
);

// 6. Ejecutar la consulta y verificar si fue exitosa
if ($stmt->execute()) {
    // ¡Éxito!
    http_response_code(201); // 201 Created - es el código correcto para un POST exitoso
    echo json_encode([
        "success" => true,
        "message" => "Aula '" . $datos->nombre . "' creada exitosamente.",
        // Devolvemos el ID del nuevo registro
        "nuevo_id" => $conexion->insert_id 
    ]);
} else {
    // Error al ejecutar
    http_response_code(500); // Internal Server Error
    echo json_encode([
        "success" => false, 
        "message" => "Error al guardar el aula: " . $stmt->error
    ]);
}

// 7. Cerrar todo
$stmt->close();
$conexion->close();
?>