<?php
require '../config/db.php';
header('Content-Type: application/json');

$id = $_POST['id'] ?? null;
$nombre = $_POST['nombre'] ?? '';
$correo = $_POST['correo'] ?? '';

if (!$id || empty($correo)) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit;
}

// Check if email exists for another applicant
$stmt = $mysqli->prepare("SELECT id FROM solicitantes WHERE correo = ? AND id != ?");
$stmt->bind_param("si", $correo, $id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Ya existe otro solicitante con este correo']);
    exit;
}

$stmt = $mysqli->prepare("UPDATE solicitantes SET nombre = ?, correo = ? WHERE id = ?");
$stmt->bind_param("ssi", $nombre, $correo, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Solicitante actualizado correctamente']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al actualizar: ' . $mysqli->error]);
}
?>
