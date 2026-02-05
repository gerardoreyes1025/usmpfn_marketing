<?php
require '../config/db.php';
header('Content-Type: application/json');

$nombre = trim($_POST['nombre'] ?? '');

if ($nombre === '') {
    echo json_encode(['success' => false, 'message' => 'Nombre vacío']);
    exit;
}

// // Evitar duplicados
// $stmt = $mysqli->prepare("SELECT id FROM unidades WHERE nombre = ?");
// $stmt->bind_param("s", $nombre);
// $stmt->execute();
// $stmt->store_result();

// if ($stmt->num_rows > 0) {
//     echo json_encode(['success' => false, 'message' => 'La unidad ya existe']);
//     exit;
// }

// // Insertar nueva unidad
// $stmt = $mysqli->prepare("INSERT INTO unidades (nombre) VALUES (?)");
// $stmt->bind_param("s", $nombre);
// $stmt->execute();

// echo json_encode(['success' => true, 'id' => $stmt->insert_id]);
$stmt = $mysqli->prepare("INSERT INTO unidades (nombre) VALUES (?)");
$stmt->bind_param("s", $nombre);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'id' => $stmt->insert_id]);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al insertar']);
}