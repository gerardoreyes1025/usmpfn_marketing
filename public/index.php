<?php
require '../config/db.php';

// Totales generales
$totalSolicitudes = $mysqli->query("SELECT COUNT(*) AS total FROM solicitudes")->fetch_assoc()['total'] ?? 0;

// Conteo por estado (ESTANDARIZADO)
$estados = [
    'PENDIENTE',
    'ASIGNADO',
    'INICIADO',
    'ESPERANDO CONFORMIDAD',
    'MODIFICACIONES',
    'COMPLETADO',
    'NO SE ATENDIÓ',
    'FINALIZADO'
];

$conteos = [];
foreach ($estados as $estado) {
    $res = $mysqli->query("SELECT COUNT(*) AS c FROM solicitudes WHERE estado = '$estado'")->fetch_assoc();
    $conteos[$estado] = $res['c'];
}

// Detalle de responsables con sus tickets
$responsablesDetalle = $mysqli->query("
    SELECT 
        r.id,
        r.nombre,
        COUNT(CASE WHEN s.estado IN ('PENDIENTE', 'ASIGNADO', 'INICIADO', 'ESPERANDO CONFORMIDAD', 'MODIFICACIONES') THEN s.id END) AS total_tickets,
        GROUP_CONCAT(CASE WHEN s.estado IN ('PENDIENTE', 'ASIGNADO', 'INICIADO', 'ESPERANDO CONFORMIDAD', 'MODIFICACIONES') THEN s.id END ORDER BY s.id SEPARATOR ', ') AS tickets_ids,
        SUM(CASE WHEN s.estado = 'INICIADO' THEN 1 ELSE 0 END) AS tickets_iniciados,
        SUM(CASE WHEN s.estado = 'ASIGNADO' THEN 1 ELSE 0 END) AS tickets_asignados
    FROM responsables r
    LEFT JOIN solicitudes s ON r.id = s.responsable_id
    GROUP BY r.id, r.nombre
    ORDER BY total_tickets DESC, r.nombre ASC
");

// Control de Tiempos (Tickets Activos)
$tiemposStats = $mysqli->query("
    SELECT 
        SUM(CASE WHEN fecha_entrega < CURDATE() THEN 1 ELSE 0 END) as vencidos_count,
        GROUP_CONCAT(CASE WHEN fecha_entrega < CURDATE() THEN id END SEPARATOR ', ') as vencidos_ids,
        SUM(CASE WHEN fecha_entrega BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 2 DAY) THEN 1 ELSE 0 END) as proximos_count,
        GROUP_CONCAT(CASE WHEN fecha_entrega BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 2 DAY) THEN id END SEPARATOR ', ') as proximos_ids,
        SUM(CASE WHEN fecha_entrega > DATE_ADD(CURDATE(), INTERVAL 2 DAY) THEN 1 ELSE 0 END) as a_tiempo_count,
        GROUP_CONCAT(CASE WHEN fecha_entrega > DATE_ADD(CURDATE(), INTERVAL 2 DAY) THEN id END SEPARATOR ', ') as a_tiempo_ids
    FROM solicitudes
    WHERE estado IN ('PENDIENTE', 'ASIGNADO', 'INICIADO', 'ESPERANDO CONFORMIDAD', 'MODIFICACIONES')
")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Panel de Marketing</title>
<link rel="stylesheet" href="../assets/css/style.css">
<!-- Bootstrap CSS y Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body>


<!-- <div class="navbar">
    <h2><i class="bi bi-speedometer2"></i> Panel de Control Marketing</h2>
    <div>
        <a href="add_request.php" class="btn btn-light"><i class="bi bi-plus-lg"></i> Nueva Solicitud</a>
        <a href="view_requests.php" class="btn btn-light"><i class="bi bi-list-task"></i> Ver Solicitudes</a>
    </div>
</div> -->

    <!-- <header class="navbar navbar-expand-md navbar-dark sticky-top">
        <div class="container-fluid px-4"> <a class="navbar-brand d-flex align-items-center" href="#">
                <i class="bi bi-speedometer2 me-2"></i>
                <span class="fw-bold">Marketing Panel</span>
            </a>
            
            <div class="ms-auto d-flex gap-2">
                <a href="add_request.php" class="btn btn-sm btn-outline-light border-0">
                    <i class="bi bi-plus-lg"></i> <span class="d-none d-md-inline">Nueva Solicitud</span>
                </a>
                <a href="view_requests.php" class="btn btn-sm btn-outline-light border-0">
                    <i class="bi bi-list-task"></i> <span class="d-none d-md-inline">Ver Todas</span>
                </a>
            </div>
        </div>
    </header> -->

<?php
$pagina_actual = 'index';
$titulo_header = 'Panel de Control';
$icono_seccion = 'bi-speedometer2';
require '../includes/header.php';
?>

<div class="main-content">
    <div class="container-fluid px-4 py-4">
        
        <!-- Resumen General -->
        <div class="row g-3 g-md-4 mb-5">
            <div class="col-12 col-lg-4">
                <div class="card stat-card shadow-sm bg-primary text-white">
                    <div class="card-body">
                        <h6 class="text-uppercase opacity-75 small fw-bold">Total Solicitudes</h6>
                        <h2 class="display-5 fw-bold mb-0"><?= $totalSolicitudes ?></h2>
                        <i class="bi bi-collection stat-icon"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-6 col-md-3 col-lg-2">
                <div class="card stat-card shadow-sm bg-secondary text-dark">
                    <div class="card-body">
                        <h6 class="text-uppercase opacity-75 small fw-bold">Pendientes</h6>
                        <h2 class="display-6 fw-bold mb-0"><?= $conteos['PENDIENTE'] ?></h2>
                        <i class="bi bi-clock-history stat-icon"></i>
                    </div>
                </div>
            </div>

            <?php
            $totalDistribuido = ($conteos['ASIGNADO'] ?? 0) + 
                                ($conteos['ESPERANDO CONFORMIDAD'] ?? 0) + 
                                ($conteos['MODIFICACIONES'] ?? 0) + 
                                ($conteos['NO SE ATENDIÓ'] ?? 0);
            ?>

            <div class="col-6 col-md-3 col-lg-2">
                <div class="card stat-card shadow-sm bg-warning text-dark">
                    <div class="card-body">
                        <h6 class="text-uppercase opacity-75 small fw-bold">Distribuido</h6>
                        <h2 class="display-6 fw-bold mb-0"><?= $totalDistribuido ?></h2>
                        <i class="bi bi-diagram-3 stat-icon"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-6 col-md-3 col-lg-2">
                <div class="card stat-card shadow-sm bg-danger text-white">
                    <div class="card-body">
                        <h6 class="text-uppercase opacity-75 small fw-bold">En Proceso</h6>
                        <h2 class="display-6 fw-bold mb-0"><?= $conteos['INICIADO'] ?></h2>
                        <i class="bi bi-play-circle stat-icon"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-6 col-md-3 col-lg-2">
                <div class="card stat-card shadow-sm bg-success text-white">
                    <div class="card-body">
                        <h6 class="text-uppercase opacity-75 small fw-bold">Terminados</h6>
                        <h2 class="display-6 fw-bold mb-0"><?= $conteos['COMPLETADO'] + $conteos['FINALIZADO'] ?></h2>
                        <i class="bi bi-check-circle stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Control de Tiempos -->
        <h5 class="mb-4 fw-bold"><i class="bi bi-alarm"></i> Control de Tiempos (Tickets Activos)</h5>
        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="card shadow-sm border-0 rounded-4 p-3 border-start border-danger border-5">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-danger fw-bold text-uppercase small">Sobre Tiempo</h6>
                            <h3 class="fw-bold mb-0"><?= $tiemposStats['vencidos_count'] ?? 0 ?></h3>
                        </div>
                        <i class="bi bi-exclamation-octagon text-danger fs-1 opacity-25"></i>
                    </div>
                    <div class="mt-2">
                        <?php if ($tiemposStats['vencidos_ids']): ?>
                            <small class="text-muted">Tickets: </small>
                            <?php foreach (explode(', ', $tiemposStats['vencidos_ids']) as $tid): ?>
                                <span class="badge bg-danger-subtle text-danger">#<?= $tid ?></span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <small class="text-muted fst-italic">Sin tickets vencidos</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm border-0 rounded-4 p-3 border-start border-warning border-5">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-warning fw-bold text-uppercase small">Cerca al Límite</h6>
                            <h3 class="fw-bold mb-0"><?= $tiemposStats['proximos_count'] ?? 0 ?></h3>
                        </div>
                        <i class="bi bi-hourglass-split text-warning fs-1 opacity-25"></i>
                    </div>
                    <div class="mt-2">
                        <?php if ($tiemposStats['proximos_ids']): ?>
                            <small class="text-muted">Tickets: </small>
                            <?php foreach (explode(', ', $tiemposStats['proximos_ids']) as $tid): ?>
                                <span class="badge bg-warning-subtle text-warning">#<?= $tid ?></span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <small class="text-muted fst-italic">Sin tickets próximos</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm border-0 rounded-4 p-3 border-start border-success border-5">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-success fw-bold text-uppercase small">Con Tiempo Suficiente</h6>
                            <h3 class="fw-bold mb-0"><?= $tiemposStats['a_tiempo_count'] ?? 0 ?></h3>
                        </div>
                        <i class="bi bi-calendar-check text-success fs-1 opacity-25"></i>
                    </div>
                    <div class="mt-2">
                        <?php if ($tiemposStats['a_tiempo_ids']): ?>
                            <small class="text-muted">Tickets: </small>
                            <?php foreach (explode(', ', $tiemposStats['a_tiempo_ids']) as $tid): ?>
                                <span class="badge bg-success-subtle text-success">#<?= $tid ?></span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <small class="text-muted fst-italic">Sin tickets activos</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Otros Estados -->
            <div class="col-lg-4">
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-body">
                        <h5 class="card-title mb-4 fw-bold">Distribución por Estado</h5>
                        <ul class="list-group list-group-flush">
                            <?php 
                            $estadoIcons = [
                                'ASIGNADO' => 'bi-person-check',
                                'ESPERANDO CONFORMIDAD' => 'bi-eye',
                                'MODIFICACIONES' => 'bi-pencil-square',
                                'NO SE ATENDIÓ' => 'bi-x-circle'
                            ];
                            foreach (['ASIGNADO', 'ESPERANDO CONFORMIDAD', 'MODIFICACIONES', 'NO SE ATENDIÓ'] as $est): 
                            ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                                <span><i class="bi <?= $estadoIcons[$est] ?> me-2"></i> <?= $est ?></span>
                                <span class="badge bg-light text-dark rounded-pill fw-bold"><?= $conteos[$est] ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Responsables -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-body">
                        <h5 class="card-title mb-4 fw-bold">Estatus de Colaboradores</h5>
                        <div class="row g-3">
                            <?php while ($resp = $responsablesDetalle->fetch_assoc()): 
                                $esOcupado = $resp['tickets_iniciados'] > 0;
                                $statusColor = $esOcupado ? '#dc3545' : '#198754';
                            ?>
                            <div class="col-md-6">
                                <div class="resp-card p-3">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($resp['nombre']) ?></div>
                                        <span class="badge <?= $esOcupado ? 'bg-danger' : 'bg-success' ?> rounded-pill" style="font-size: 0.65rem;">
                                            <?= $esOcupado ? 'OCUPADO' : 'LIBRE' ?>
                                        </span>
                                    </div>
                                    <div class="row text-center g-2 mb-2">
                                        <div class="col-4">
                                            <div class="text-muted small">Total</div>
                                            <div class="fw-bold"><?= $resp['total_tickets'] ?></div>
                                        </div>
                                        <div class="col-4 border-start border-end">
                                            <div class="text-muted small">Activos</div>
                                            <div class="fw-bold text-danger"><?= $resp['tickets_iniciados'] ?></div>
                                        </div>
                                        <div class="col-4">
                                            <div class="text-muted small">Cola</div>
                                            <div class="fw-bold text-primary"><?= $resp['tickets_asignados'] ?></div>
                                        </div>
                                    </div>
                                    <?php if ($resp['tickets_ids']): ?>
                                    <div class="mt-2 pt-2 border-top">
                                        <?php 
                                        $ids = explode(', ', $resp['tickets_ids']);
                                        foreach (array_slice($ids, 0, 5) as $ticketId): 
                                        ?>
                                            <span class="ticket-badge">#<?= $ticketId ?></span>
                                        <?php endforeach; ?>
                                        <?php if (count($ids) > 5): ?>
                                            <span class="text-muted small">+<?= count($ids) - 5 ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
