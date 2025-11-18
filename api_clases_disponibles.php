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

// 1. Validar que recibimos el ID del alumno por la URL
if (!isset($_GET['alumno_id']) || !is_numeric($_GET['alumno_id'])) {
    http_response_code(400); // Bad Request
    echo json_encode(["error" => "Se requiere el 'alumno_id'."]);
    die();
}
$alumno_id = (int)$_GET['alumno_id'];

// 3. Ejecutar la consulta SQL (¡La más compleja hasta ahora!)
//
// 1. Unimos (JOIN) Clases, Materias, Usuarios, Aulas (como en api_horarios.php)
// 2. PERO, filtramos (WHERE) para mostrar solo las clases
//    cuyo ID NO ESTÁ EN la lista de clases en las que el alumno YA está inscrito.
//
$stmt = $conexion->prepare("
    SELECT 
        c.clase_id,
        c.dia,
        c.hora_inicio,
        c.hora_fin,
        m.nombre AS materia_nombre,
        a.nombre AS aula_nombre,
        u.nombre_completo AS docente_nombre
    FROM 
        Clases c
    JOIN 
        Materias m ON c.materia_id = m.materia_id
    JOIN 
        Aulas a ON c.aula_id = a.aula_id
    JOIN 
        Usuarios u ON c.docente_id = u.usuario_id
    WHERE 
        c.clase_id NOT IN (
            -- Subconsulta: Obtiene todas las clases en las que este alumno YA está
            SELECT clase_id FROM Inscripciones WHERE alumno_id = ?
        )
    ORDER BY 
        c.dia, c.hora_inicio
");

$stmt->bind_param("i", $alumno_id); // "i" por Integer
$stmt->execute();
$resultado = $stmt->get_result();

// 4. Procesar resultados y devolver JSON
$clases_disponibles = [];
if ($resultado && $resultado->num_rows > 0) {
    while($fila = $resultado->fetch_assoc()) {
        $clases_disponibles[] = $fila;
    }
}

// 5. Devolver la respuesta en formato JSON
echo json_encode($clases_disponibles);

// 6. Cerrar conexión
$stmt->close();
$conexion->close();
?>