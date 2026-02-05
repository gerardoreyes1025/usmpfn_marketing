<?php
require '../config/db.php';
header('Content-Type: application/json');

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? $_GET['search'] : '';

$where = "";
if (!empty($search)) {
    $search = $mysqli->real_escape_string($search);
    $where = " WHERE nombre LIKE '%$search%' OR correo LIKE '%$search%' ";
}

// Total count for pagination
$total_res = $mysqli->query("SELECT COUNT(*) as total FROM solicitantes $where");
$total_row = $total_res->fetch_assoc();
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $limit);

// Fetch records
$query = "SELECT id, nombre, correo FROM solicitantes $where ORDER BY id DESC LIMIT $offset, $limit";
$result = $mysqli->query($query);

$solicitantes = [];
while ($row = $result->fetch_assoc()) {
    $solicitantes[] = $row;
}

echo json_encode([
    'data' => $solicitantes,
    'pagination' => [
        'current_page' => $page,
        'total_pages' => $total_pages,
        'total_records' => $total_records,
        'limit' => $limit
    ]
]);
?>
