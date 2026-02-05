<?php
require '../config/db.php';

$term = $_GET['term'] ?? '';

if (strlen($term) < 2) {
    echo json_encode([]);
    exit;
}

$stmt = $mysqli->prepare("SELECT correo, nombre FROM solicitantes WHERE correo LIKE CONCAT('%', ?, '%') LIMIT 10");
$stmt->bind_param("s", $term);
$stmt->execute();
$result = $stmt->get_result();

$sugerencias = [];
while ($row = $result->fetch_assoc()) {
    $sugerencias[] = $row;
}

header('Content-Type: application/json');
echo json_encode($sugerencias);
