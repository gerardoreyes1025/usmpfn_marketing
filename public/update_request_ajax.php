<?php
require '../config/db.php';
require '../logic/calculate_dates.php';
require '../logic/responsable_status.php';

header('Content-Type: application/json');

try {
    $id = $_POST['id'] ?? null;
    $solicitud = $_POST['solicitud'] ?? '';
    $unidad_id = $_POST['unidad_id'] ?? null;
    $prioridad = $_POST['prioridad'] ?? '';
    $tipo_material = $_POST['tipo_material'] ?? '';
    $responsable = !empty($_POST['responsable_id']) ? $_POST['responsable_id'] : null;
    $estado = $_POST['estado'] ?? '';
    $correo_solicitante = $_POST['correo_existente'] ?? null;

    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'ID de solicitud no especificado']);
        exit;
    }

    // Resolver solicitante_id a partir del correo
    $solicitante_id = null;
    if ($correo_solicitante) {
        $stmt_sol = $mysqli->prepare("SELECT id FROM solicitantes WHERE correo = ?");
        $stmt_sol->bind_param("s", $correo_solicitante);
        $stmt_sol->execute();
        $res_sol = $stmt_sol->get_result();
        if ($row_sol = $res_sol->fetch_assoc()) {
            $solicitante_id = $row_sol['id'];
        }
    }

    // Obtener datos actuales para conservar la fecha de solicitud original
    $stmtCurrent = $mysqli->prepare("SELECT fecha_solicitud, estado, fecha_entrega_real FROM solicitudes WHERE id = ?");
    $stmtCurrent->bind_param("i", $id);
    $stmtCurrent->execute();
    $current = $stmtCurrent->get_result()->fetch_assoc();

    // Calcular fechas usando la fecha de solicitud original
    list($tiempo_estimado, $fecha_solicitud, $fecha_entrega) = calcularFechas($mysqli, $tipo_material, $current['fecha_solicitud']);

    // --- Ajustar estado automático ---
    // Si tiene responsable y está en PENDIENTE, cambiar a ASIGNADO
    if ($responsable && $estado == 'PENDIENTE') {
        $estado = 'ASIGNADO';
    }
    
    // Si no tiene responsable, forzar a PENDIENTE (a menos que sea un estado final)
    $estadosFinales = ['COMPLETADO', 'NO SE ATENDIÓ', 'FINALIZADO'];
    if (!$responsable && !in_array($estado, $estadosFinales)) {
        $estado = 'PENDIENTE';
    }

    // --- Validar que el responsable no tenga otra solicitud iniciada ---
    if ($estado == 'INICIADO' && $responsable) {
        $stmt = $mysqli->prepare("SELECT COUNT(*) AS activas FROM solicitudes WHERE responsable_id = ? AND estado = 'INICIADO' AND id != ?");
        $stmt->bind_param("ii", $responsable, $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if ($row['activas'] > 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'El responsable ya tiene una solicitud en curso. No puede iniciar otra.'
            ]);
            exit;
        }
    }

    // --- Manejo de fecha_entrega_real ---
    $fechaEntregaReal = null;
    
    if ($estado == 'COMPLETADO') {
        // Si cambia a COMPLETADO o ya estaba en COMPLETADO pero no tenía fecha
        $fechaEntregaReal = $current['fecha_entrega_real'] ?: date('Y-m-d');
    } else {
        // Si el estado NO es COMPLETADO, limpiamos la fecha real (opcional, depende de la lógica de negocio)
        // El usuario pidió que se registre cuando se marca como completado.
        // Si se cambia de COMPLETADO a otro estado, ¿deberíamos borrarla? 
        // Por ahora la mantendremos si ya existía, o la limpiaremos si el usuario lo prefiere.
        // Limpiarla parece más lógico si el ticket "vuelve" a un estado activo.
        $fechaEntregaReal = null;
    }

    // Actualizar solicitud
    $stmt = $mysqli->prepare("UPDATE solicitudes 
    SET solicitante_id=?, solicitud=?, unidad=?, prioridad=?, tipo_material=?, tiempo_estimado=?, responsable_id=?, fecha_entrega=?, estado=?, fecha_entrega_real=? 
    WHERE id=?");
    
    $stmt->bind_param("issssissssi", 
        $solicitante_id, 
        $solicitud, 
        $unidad_id, 
        $prioridad, 
        $tipo_material, 
        $tiempo_estimado, 
        $responsable, 
        $fecha_entrega, 
        $estado, 
        $fechaEntregaReal, 
        $id
    );
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true, 
            'message' => 'Solicitud actualizada correctamente'
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Error al actualizar la solicitud: ' . $mysqli->error
        ]);
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error del servidor: ' . $e->getMessage()
    ]);
}
?>
