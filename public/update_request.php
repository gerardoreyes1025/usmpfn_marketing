<?php
require '../config/db.php';
require '../logic/calculate_dates.php';
require '../logic/responsable_status.php';

$id = $_POST['id'];
$solicitud = $_POST['solicitud'];
$unidad = $_POST['unidad'];
$prioridad = $_POST['prioridad'];
$tipo_material = $_POST['tipo_material'];
$responsable = !empty($_POST['responsable_id']) ? $_POST['responsable_id'] : null;
$estado = $_POST['estado'];

// Calcular fechas
list($tiempo_estimado, $fecha_solicitud, $fecha_entrega) = calcularFechas($mysqli, $tipo_material);

// --- Ajustar estado automático ---
if ($estado == 'PENDIENTE' && $responsable) {
    $estado = 'ASIGNADO';
}

if (!$responsable) {
    $estado = 'PENDIENTE';
}

// --- Validar que el responsable no tenga otra solicitud iniciada ---
if ($estado == 'INICIADO' && $responsable) {
    $stmt = $mysqli->prepare("SELECT COUNT(*) AS activas FROM solicitudes WHERE responsable_id = ? AND estado = 'INICIADO' AND id != ?");
    $stmt->bind_param("ii", $responsable, $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row['activas'] > 0) {
        die("<h3 style='color:red;'>❌ El responsable ya tiene una solicitud en curso. No puede iniciar otra.</h3><a href='view_requests.php'>Volver</a>");
    }
}

$stmt = $mysqli->prepare("UPDATE solicitudes 
SET solicitud=?, unidad=?, prioridad=?, tipo_material=?, tiempo_estimado=?, responsable_id=?, fecha_entrega=?, estado=? 
WHERE id=?");
$stmt->bind_param("ssssisssi", $solicitud, $unidad, $prioridad, $tipo_material, $tiempo_estimado, $responsable, $fecha_entrega, $estado, $id);
$stmt->execute();

echo "<h3>✅ Solicitud actualizada correctamente</h3>";
echo "<a href='view_requests.php'>Volver al listado</a>";
?>
