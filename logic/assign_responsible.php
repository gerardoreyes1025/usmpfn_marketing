<?php
function asignarResponsable($mysqli, $prioridad)
{
    // 1. Buscar responsable libre
    $res = $mysqli->query("SELECT id FROM responsables WHERE ocupado = 0 LIMIT 1");
    if ($row = $res->fetch_assoc()) {
        $mysqli->query("UPDATE responsables SET ocupado = 1 WHERE id = " . $row['id']);
        return $row['id'];
    }

    // 2. Si no hay libres y prioridad es ALTA, buscar una solicitud de menor prioridad en curso
    if ($prioridad == 'ALTA') {
        $sql = "
        SELECT s.id, s.responsable_id
        FROM solicitudes s
        JOIN responsables r ON s.responsable_id = r.id
        WHERE s.estado IN ('RECIBIDO', 'INICIADO')
        AND s.prioridad IN ('MEDIA', 'BAJA')
        ORDER BY 
            CASE s.prioridad
                WHEN 'BAJA' THEN 1
                WHEN 'MEDIA' THEN 2
                ELSE 3
            END ASC
        LIMIT 1";
        
        $target = $mysqli->query($sql)->fetch_assoc();
        if ($target) {
            // “Pausamos” la solicitud anterior
            $mysqli->query("UPDATE solicitudes SET estado = 'ESPERANDO CONFORMIDAD' WHERE id = " . $target['id']);
            return $target['responsable_id'];
        }
    }

    // 3. Si nada aplica, devolver null (en cola)
    return null;
}
?>
