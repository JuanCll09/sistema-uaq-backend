<?php
// --- INICIO DE CONFIGURACIÓN ---
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, OPTIONS");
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
    echo json_encode(["error" => "Conexión fallida: " . $conexion->connect_error]);
    die();
}

// 3. Ejecutar la consulta SQL (Leemos de "Notificaciones" y unimos con "Usuarios")
$sql = "
    SELECT 
        n.notificacion_id,
        n.titulo,
        n.mensaje,
        n.tipo,
        n.destinatarios_desc,
        n.fecha_creacion,
        u.nombre_completo AS creador_nombre 
    FROM Notificaciones n
    JOIN Usuarios u ON n.creador_id = u.usuario_id
    ORDER BY n.fecha_creacion DESC
";

$resultado = $conexion->query($sql);

// 4. Procesar resultados y devolver JSON
$notificaciones = [];
if ($resultado && $resultado->num_rows > 0) {
    while($fila = $resultado->fetch_assoc()) {
        $notificaciones[] = $fila; 
    }
}

// 5. Devolver la respuesta en formato JSON
echo json_encode($notificaciones);

// 6. Cerrar conexión
$conexion->close();
?>