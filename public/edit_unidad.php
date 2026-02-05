<?php
require '../config/db.php';
header('Content-Type: application/json');

$id = intval($_POST['id'] ?? 0);
$nombre = trim($_POST['nombre'] ?? '');

if ($id <= 0 || $nombre === '') {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

$stmt = $mysqli->prepare("UPDATE unidades SET nombre=? WHERE id=?");
$stmt->bind_param("si", $nombre, $id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Unidad actualizada correctamente']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al actualizar']);
}
