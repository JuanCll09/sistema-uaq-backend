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
    echo json_encode(["success" => false, "message" => "Conexión fallida: " . $conexion->connect_error]);
    die();
}

// Para las consultas de "hoy"
date_default_timezone_set('America/Mexico_City'); // Asegúrate de que la zona horaria sea correcta
$dia_de_hoy = date('N'); // 1 (Lunes) a 7 (Domingo)
$hora_actual = date('H:i:s');
$dias_semana_es = ["", "Lunes", "Martes", "Miércoles", "Jueves", "Viernes", "Sabado", "Domingo"];
$dia_actual_es = $dias_semana_es[$dia_de_hoy];

// --- 1. Tarjetas KPI ---
$kpi_aulas_totales = $conexion->query("SELECT COUNT(*) AS total FROM Aulas")->fetch_assoc()['total'];
$kpi_estudiantes = $conexion->query("SELECT COUNT(*) AS total FROM Usuarios WHERE rol = 'alumno'")->fetch_assoc()['total'];
$kpi_recursos_en_uso = $conexion->query("SELECT COUNT(*) AS total FROM Recursos WHERE estado = 'en_uso'")->fetch_assoc()['total'];
$kpi_clases_hoy = $conexion->query("SELECT COUNT(*) AS total FROM Clases WHERE dia = '$dia_actual_es'")->fetch_assoc()['total'];

// --- 2. Próximas Clases ---
$proximas_clases = [];
$sql_proximas = $conexion->prepare(
    "SELECT 
        Clases.hora_inicio, 
        Materias.nombre AS materia_nombre, 
        Aulas.nombre AS aula_nombre
    FROM Clases
    JOIN Materias ON Clases.materia_id = Materias.materia_id
    JOIN Aulas ON Clases.aula_id = Aulas.aula_id
    WHERE Clases.dia = ? AND Clases.hora_inicio > ?
    ORDER BY Clases.hora_inicio ASC
    LIMIT 4"
);
$sql_proximas->bind_param("ss", $dia_actual_es, $hora_actual);
$sql_proximas->execute();
$resultado_proximas = $sql_proximas->get_result();
while($fila = $resultado_proximas->fetch_assoc()) {
    $proximas_clases[] = $fila;
}
$sql_proximas->close();


// --- 3. Detección de TODOS los Conflictos ---
$conflictos = [];
// Esta consulta es compleja: busca dos clases (c1 y c2)
// que estén en el mismo DÍA, usen la misma AULA,
// y sus horarios se traslapen (c1.inicio < c2.fin Y c1.fin > c2.inicio)
// Y donde el ID de c1 es menor que el de c2 (para no reportar el mismo conflicto dos veces)
$sql_conflictos_aulas = "
    SELECT 
        c1.dia, c1.hora_inicio AS c1_inicio, c1.hora_fin AS c1_fin,
        m1.nombre AS c1_materia, u1.nombre_completo AS c1_docente,
        c2.hora_inicio AS c2_inicio, c2.hora_fin AS c2_fin,
        m2.nombre AS c2_materia, u2.nombre_completo AS c2_docente,
        a.nombre AS aula_nombre
    FROM Clases c1
    JOIN Clases c2 ON c1.aula_id = c2.aula_id AND c1.dia = c2.dia AND c1.clase_id < c2.clase_id
    JOIN Aulas a ON c1.aula_id = a.aula_id
    JOIN Materias m1 ON c1.materia_id = m1.materia_id
    JOIN Materias m2 ON c2.materia_id = m2.materia_id
    JOIN Usuarios u1 ON c1.docente_id = u1.usuario_id
    JOIN Usuarios u2 ON c2.docente_id = u2.usuario_id
    WHERE 
        c1.hora_inicio < c2.hora_fin AND c1.hora_fin > c2.hora_inicio
";
$resultado_conflictos = $conexion->query($sql_conflictos_aulas);
while($fila = $resultado_conflictos->fetch_assoc()) {
    $conflictos[] = [
        "tipo" => "Aula",
        "recurso" => $fila['aula_nombre'],
        "clase1_desc" => $fila['c1_materia'] . " (" . $fila['c1_docente'] . ")",
        "clase1_horario" => $fila['dia'] . " " . $fila['c1_inicio'] . "-" . $fila['c1_fin'],
        "clase2_desc" => $fila['c2_materia'] . " (" . $fila['c2_docente'] . ")",
        "clase2_horario" => $fila['dia'] . " " . $fila['c2_inicio'] . "-" . $fila['c2_fin']
    ];
}
// (Aquí se podría añadir una segunda consulta para conflictos de DOCENTES,
// pero por ahora nos enfocamos en el de Aulas, que es el más común)


// --- 4. Ensamblar la respuesta final ---
$dashboard_data = [
    "kpi" => [
        "aulas_totales" => (int) $kpi_aulas_totales,
        "clases_hoy" => (int) $kpi_clases_hoy,
        "estudiantes_activos" => (int) $kpi_estudiantes,
        "recursos_en_uso" => (int) $kpi_recursos_en_uso
    ],
    "proximas_clases" => $proximas_clases,
    "conflictos" => $conflictos
];

// 5. Devolver la respuesta en formato JSON
http_response_code(200);
echo json_encode($dashboard_data);

// 6. Cerrar conexión
$conexion->close();
?>