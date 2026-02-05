<?php
require '../config/db.php';
require '../logic/calculate_dates.php';

// Obtener datos del formulario
$correo_existente = $_POST['correo_existente'] ?? null;
$solicitud = $_POST['solicitud'] ?? '';
$unidad_id = $_POST['unidad_id'] ?? null;
$prioridad = $_POST['prioridad'] ?? 'MEDIA';
$tipo = $_POST['tipo_material'] ?? '';
$responsable = !empty($_POST['responsable_id']) ? $_POST['responsable_id'] : null;

if (!$correo_existente || !$tipo || !$unidad_id) {
    die("Error: Faltan datos obligatorios.");
}

// Buscar el ID del solicitante por su correo
$stmt_sol = $mysqli->prepare("SELECT id FROM solicitantes WHERE correo = ?");
$stmt_sol->bind_param("s", $correo_existente);
$stmt_sol->execute();
$res_sol = $stmt_sol->get_result();
$solicitante = $res_sol->fetch_assoc();

if (!$solicitante) {
    // Si por alguna razón no existe (no debería pasar con la validación JS), lo creamos
    $stmt_ins = $mysqli->prepare("INSERT INTO solicitantes (nombre, correo) VALUES ('', ?)");
    $stmt_ins->bind_param("s", $correo_existente);
    $stmt_ins->execute();
    $solicitante_id = $stmt_ins->insert_id;
} else {
    $solicitante_id = $solicitante['id'];
}

// Cálculo de fechas basado en el tipo de material
list($tiempo, $fecha_solicitud, $fecha_entrega) = calcularFechas($mysqli, $tipo);

// Determinar estado inicial
$estado = $responsable ? 'ASIGNADO' : 'PENDIENTE';

// Insertar la solicitud
$stmt = $mysqli->prepare("INSERT INTO solicitudes 
    (solicitante_id, solicitud, unidad, prioridad, tipo_material, fecha_solicitud, tiempo_estimado, responsable_id, fecha_entrega, estado)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

if ($stmt === false) {
    die('Error en la preparación SQL: ' . $mysqli->error);
}

$stmt->bind_param("isisssisss", 
    $solicitante_id, 
    $solicitud, 
    $unidad_id, 
    $prioridad, 
    $tipo, 
    $fecha_solicitud, 
    $tiempo, 
    $responsable, 
    $fecha_entrega, 
    $estado
);

if ($stmt->execute()) {
    // Redirigir con éxito
    header('Location: view_requests.php?success=1');
} else {
    die("Error al guardar la solicitud: " . $stmt->error);
}
exit;
?>
