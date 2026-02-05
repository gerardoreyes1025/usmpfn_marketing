<?php
require '../config/db.php';
header('Content-Type: application/json');

$nombre = $_POST['nombre'] ?? '';
$correo = $_POST['correo'] ?? '';

if (empty($correo)) {
    echo json_encode(['success' => false, 'message' => 'El correo es requerido']);
    exit;
}

// Check if email already exists
$stmt = $mysqli->prepare("SELECT id FROM solicitantes WHERE correo = ?");
$stmt->bind_param("s", $correo);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Ya existe un solicitante con este correo']);
    exit;
}

$stmt = $mysqli->prepare("INSERT INTO solicitantes (nombre, correo) VALUES (?, ?)");
$stmt->bind_param("ss", $nombre, $correo);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'id' => $stmt->insert_id, 'message' => 'Solicitante agregado correctamente']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al insertar: ' . $mysqli->error]);
}
?>
