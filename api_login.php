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

// --- (NUEVO) Manejo de la Petición "Pre-pregunta" (OPTIONS) ---
// Si el navegador envía un OPTIONS, solo le respondemos que "sí, está bien" y salimos.
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200); // OK
    exit();
}
// --- FIN DE MANEJO DE OPTIONS ---


// Configuración de la Base de Datos (igual que en api_aulas.php)
$servidor = "localhost";
$usuario_db = "root";
$contrasena_db = "";
$nombre_db = "uaq_sistema";
// --- FIN DE CONFIGURACIÓN ---

// 1. Crear la conexión
$conexion = new mysqli($servidor, $usuario_db, $contrasena_db, $nombre_db);

// 2. Verificar conexión
if ($conexion->connect_error) {
    // Morir (die) y enviar un error en JSON
    http_response_code(500); // Internal Server Error
    echo json_encode([
        "success" => false, 
        "message" => "Conexión fallida: " . $conexion->connect_error
    ]);
    die();
}

// 3. Leer los datos JSON enviados desde React
// file_get_contents("php://input") lee el cuerpo (body) de la petición
$datos = json_decode(file_get_contents("php://input"));

// 4. Validar que recibimos los datos esperados (email y password)
if (!isset($datos->email) || !isset($datos->password)) {
    http_response_code(400); // Bad Request
    echo json_encode([
        "success" => false, 
        "message" => "Error: Faltan los campos 'email' o 'password'."
    ]);
    die();
}

$email = $datos->email;
$password_recibida = $datos->password;

// 5. Preparar la consulta SQL para evitar Inyección SQL
// Usamos "?" como marcador de posición
$stmt = $conexion->prepare("SELECT usuario_id, nombre_completo, email, contrasena_hash, rol FROM Usuarios WHERE email = ?");
$stmt->bind_param("s", $email); // "s" significa que la variable es un string (cadena)

// 6. Ejecutar la consulta
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows === 1) {
    // ¡Usuario encontrado! Ahora verificamos la contraseña.
    $usuario = $resultado->fetch_assoc();
    
    // password_verify() compara la contraseña enviada ("123") con el hash guardado
    if (password_verify($password_recibida, $usuario['contrasena_hash'])) {
        
        // ¡ÉXITO! Contraseña correcta.
        // No enviamos el hash de la contraseña de vuelta al frontend por seguridad.
        http_response_code(200); // OK
        echo json_encode([
            "success" => true,
            "message" => "Login exitoso.",
            "usuario" => [
                "id" => $usuario['usuario_id'],
                "nombre" => $usuario['nombre_completo'],
                "email" => $usuario['email'],
                "rol" => $usuario['rol']
            ]
        ]);

    } else {
        // Error: Contraseña incorrecta
        http_response_code(401); // Unauthorized
        echo json_encode([
            "success" => false, 
            "message" => "Contraseña incorrecta."
        ]);
    }

} else {
    // Error: Usuario (email) no encontrado
    http_response_code(404); // Not Found
    echo json_encode([
        "success" => false, 
        "message" => "Usuario no encontrado."
    ]);
}

// 7. Cerrar todo
$stmt->close();
$conexion->close();
?>