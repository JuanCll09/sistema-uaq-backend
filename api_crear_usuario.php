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
    !isset($datos->nombre_completo) || empty(trim($datos->nombre_completo)) ||
    !isset($datos->email) || empty(trim($datos->email)) ||
    !isset($datos->password) || empty(trim($datos->password)) ||
    !isset($datos->rol) || empty(trim($datos->rol))
) {
    http_response_code(400); // Bad Request
    echo json_encode(["success" => false, "message" => "Error: Todos los campos (nombre, email, password, rol) son obligatorios."]);
    die();
}

// 2. ¡SEGURIDAD! Encriptar la contraseña
// Usamos BCRYPT, el algoritmo estándar y seguro
$contrasena_hash = password_hash($datos->password, PASSWORD_BCRYPT);

// 3. Preparar la consulta SQL para INSERTAR de forma segura
$stmt = $conexion->prepare("INSERT INTO Usuarios (nombre_completo, email, contrasena_hash, rol) VALUES (?, ?, ?, ?)");
// "ssss" significa: String, String, String, String
$stmt->bind_param(
    "ssss", 
    $datos->nombre_completo, 
    $datos->email, 
    $contrasena_hash, // ¡Guardamos el hash, NO la contraseña plana!
    $datos->rol
);

// 4. Ejecutar y manejar errores (incluyendo email duplicado)
if ($stmt->execute()) {
    http_response_code(201); // 201 Created
    echo json_encode([
        "success" => true,
        "message" => "Usuario '" . $datos->nombre_completo . "' creado exitosamente.",
        "nuevo_id" => $conexion->insert_id 
    ]);
} else {
    // Revisamos si el error es por "Llave Duplicada" (código 1062)
    if ($conexion->errno == 1062) {
        http_response_code(409); // Conflict
        echo json_encode([
            "success" => false, 
            "message" => "Error: El email '" . $datos->email . "' ya está registrado."
        ]);
    } else {
        // Otro tipo de error
        http_response_code(500);
        echo json_encode([
            "success" => false, 
            "message" => "Error al guardar el usuario: " . $stmt->error
        ]);
    }
}

// 5. Cerrar todo
$stmt->close();
$conexion->close();
?>