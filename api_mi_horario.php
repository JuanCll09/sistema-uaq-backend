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

// 1. Validar que recibimos el ID y el ROL del usuario por la URL
if (
    !isset($_GET['usuario_id']) || !is_numeric($_GET['usuario_id']) ||
    !isset($_GET['rol']) || empty($_GET['rol'])
) {
    http_response_code(400); // Bad Request
    echo json_encode(["error" => "Se requiere el 'usuario_id' y el 'rol'."]);
    die();
}
$usuario_id = (int)$_GET['usuario_id'];
$rol = $_GET['rol'];

// 2. Base de la consulta (unir las 4 tablas)
$sql_base = "
    SELECT 
        c.clase_id, c.dia, c.hora_inicio, c.hora_fin,
        m.nombre AS materia_nombre,
        a.nombre AS aula_nombre,
        u.nombre_completo AS docente_nombre
    FROM Clases c
    JOIN Materias m ON c.materia_id = m.materia_id
    JOIN Aulas a ON c.aula_id = a.aula_id
    JOIN Usuarios u ON c.docente_id = u.usuario_id
";

// 3. Modificar la consulta según el ROL
if ($rol === 'docente') {
    // Si es DOCENTE, filtramos Clases por 'docente_id'
    $sql_final = $sql_base . " WHERE c.docente_id = ? ORDER BY c.dia, c.hora_inicio";
    $stmt = $conexion->prepare($sql_final);
    $stmt->bind_param("i", $usuario_id);

} elseif ($rol === 'alumno') {
    // Si es ALUMNO, unimos (JOIN) con Inscripciones
    $sql_final = $sql_base . "
        JOIN Inscripciones i ON c.clase_id = i.clase_id
        WHERE i.alumno_id = ? 
        ORDER BY c.dia, c.hora_inicio
    ";
    $stmt = $conexion->prepare($sql_final);
    $stmt->bind_param("i", $usuario_id);
    
} else {
    // Si es Admin o rol desconocido, no devolvemos nada (o podríamos devolver todo)
    echo json_encode([]);
    $conexion->close();
    die();
}

// 4. Ejecutar la consulta
$stmt->execute();
$resultado = $stmt->get_result();

// 5. Procesar resultados y devolver JSON
$mi_horario = [];
if ($resultado && $resultado->num_rows > 0) {
    while($fila = $resultado->fetch_assoc()) {
        $mi_horario[] = $fila;
    }
}

echo json_encode($mi_horario);

// 6. Cerrar conexión
$stmt->close();
$conexion->close();
?>