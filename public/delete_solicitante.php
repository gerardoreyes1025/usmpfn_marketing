<?php
require '../config/db.php';
header('Content-Type: application/json');

$id = $_POST['id'] ?? null;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID no especificado']);
    exit;
}

// Check if applicant has requests
$stmt = $mysqli->prepare("SELECT COUNT(*) as total FROM solicitudes WHERE solicitante_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

if ($result['total'] > 0) {
    echo json_encode(['success' => false, 'message' => 'No se puede eliminar. El solicitante tiene ' . $result['total'] . ' solicitud(es) registradas']);
    exit;
}

$stmt = $mysqli->prepare("DELETE FROM solicitantes WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Solicitante eliminado correctamente']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al eliminar: ' . $mysqli->error]);
}
?>
