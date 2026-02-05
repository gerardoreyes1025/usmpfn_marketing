<?php
/**
 * Calcula la fecha de entrega estimada excluyendo sábados y domingos.
 */
function calcularFechas($mysqli, $tipo_material, $fecha_inicio = null) {
    $query = $mysqli->prepare("SELECT tiempo_estimado FROM materiales WHERE tipo = ?");
    $query->bind_param("s", $tipo_material);
    $query->execute();
    $result = $query->get_result()->fetch_assoc();

    $dias_habiles = $result['tiempo_estimado'] ?? 3;
    $fecha_solicitud = $fecha_inicio ?? date('Y-m-d');
    
    // Calcular fecha de entrega sumando solo días laborables
    $fecha_entrega = sumarDiasHabiles($fecha_solicitud, $dias_habiles);

    return [$dias_habiles, $fecha_solicitud, $fecha_entrega];
}

/**
 * Función auxiliar para sumar días hábiles (Lunes a Viernes)
 */
function sumarDiasHabiles($fecha_inicio, $dias_a_sumar) {
    $date = new DateTime($fecha_inicio);
    $sumados = 0;
    
    while ($sumados < $dias_a_sumar) {
        $date->modify('+1 day');
        // 'N' devuelve 1 para lunes, 6 para sábado, 7 para domingo
        $w = (int)$date->format('N');
        if ($w < 6) {
            $sumados++;
        }
    }
    
    return $date->format('Y-m-d');
}
?>
