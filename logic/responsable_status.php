<?php
function responsableDisponible($mysqli, $responsable_id) {
    // Disponible si NO tiene solicitudes en estado "INICIADO"
    $stmt = $mysqli->prepare("
        SELECT COUNT(*) AS activas 
        FROM solicitudes 
        WHERE responsable_id = ? 
        AND estado = 'INICIADO'
    ");
    $stmt->bind_param("i", $responsable_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return ($result['activas'] == 0);
}

function estadoResponsable($mysqli, $responsable_id) {
    return responsableDisponible($mysqli, $responsable_id) ? 'Disponible' : 'Ocupado';
}
?>
