<?php
require '../config/db.php';

$email = $_GET['email'] ?? '';

// Validar formato de correo
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['valid' => false, 'exists' => false, 'message' => 'Formato de correo inválido']);
    exit;
}

// Verificar si el correo existe en la base de datos
$stmt = $mysqli->prepare("SELECT id, nombre, correo FROM solicitantes WHERE correo = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode([
        'valid' => true, 
        'exists' => true, 
        'message' => 'Correo encontrado',
        'data' => $row
    ]);
} else {
    echo json_encode([
        'valid' => true, 
        'exists' => false, 
        'message' => 'Correo válido pero no registrado'
    ]);
}
?>
