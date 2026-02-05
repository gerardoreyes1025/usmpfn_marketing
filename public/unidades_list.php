<?php
require '../config/db.php';

$result = $mysqli->query("SELECT id, nombre FROM unidades ORDER BY nombre ASC");
$unidades = [];
while ($row = $result->fetch_assoc()) {
    $unidades[] = $row;
}

header('Content-Type: application/json');
echo json_encode($unidades);
