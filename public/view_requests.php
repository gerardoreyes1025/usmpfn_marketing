<?php
require '../config/db.php';

// Filtros
$search = $_GET['search'] ?? '';
$unidad_id = $_GET['unidad_id'] ?? '';
$estado = $_GET['estado'] ?? '';
$prioridad = $_GET['prioridad'] ?? '';
$responsable_id = $_GET['responsable_id'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$where = ["1=1"];
if ($search) {
    $s = $mysqli->real_escape_string($search);
    $where[] = "(s.solicitud LIKE '%$s%' OR so.nombre LIKE '%$s%' OR so.correo LIKE '%$s%')";
}
if ($unidad_id) {
    $u = $mysqli->real_escape_string($unidad_id);
    $where[] = "s.unidad = '$u'";
}
if ($estado) {
    $e = $mysqli->real_escape_string($estado);
    $where[] = "s.estado = '$e'";
}
if ($prioridad) {
    $p = $mysqli->real_escape_string($prioridad);
    $where[] = "s.prioridad = '$p'";
}
if ($responsable_id) {
    $r = $mysqli->real_escape_string($responsable_id);
    $where[] = "s.responsable_id = '$r'";
}

$where_sql = implode(" AND ", $where);

// Conteo total para paginación
$count_query = "SELECT COUNT(*) as total FROM solicitudes s LEFT JOIN solicitantes so ON s.solicitante_id = so.id WHERE $where_sql";
$total_res = $mysqli->query($count_query);
$total_records = $total_res->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);

// Consulta principal
$query = "
SELECT 
    s.*, 
    r.nombre AS responsable, 
    so.nombre AS solicitante, 
    so.correo,
    u.nombre AS nombre_unidad,
    (
        SELECT COUNT(*) 
        FROM solicitudes s2 
        WHERE s2.responsable_id = r.id 
        AND s2.estado = 'INICIADO'
    ) AS solicitudes_activas,
    (
        SELECT COUNT(*) FROM solicitudes s3 
        WHERE s3.responsable_id = r.id AND s3.estado = 'ASIGNADO'
    ) AS en_cola
FROM solicitudes s
LEFT JOIN responsables r ON s.responsable_id = r.id
LEFT JOIN solicitantes so ON s.solicitante_id = so.id
LEFT JOIN unidades u ON s.unidad = u.id
WHERE $where_sql
ORDER BY s.id DESC
LIMIT $limit OFFSET $offset
";
$result = $mysqli->query($query);

// Listas para filtros
$unidades = $mysqli->query("SELECT id, nombre FROM unidades ORDER BY nombre ASC");
$responsables = $mysqli->query("SELECT id, nombre FROM responsables ORDER BY nombre ASC");
$estados = ['PENDIENTE','ASIGNADO','INICIADO','ESPERANDO CONFORMIDAD','MODIFICACIONES','COMPLETADO','NO SE ATENDIÓ','FINALIZADO'];

// Fecha actual para comparar
$fechaActual = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Solicitudes Registradas</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Bootstrap CSS y Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<style>
    .table-responsive {
        background: white;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        padding: 20px;
        margin-top: 20px;
    }
    .status-pill {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        display: inline-block;
    }
    .priority-indicator {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        display: inline-block;
        margin-right: 5px;
    }
    .fecha-vencida { color: #dc3545; font-weight: 700; }
    .fecha-proxima { color: #fd7e14; font-weight: 700; }
    .fecha-ok { color: #198754; }
    
    .btn-edit {
        color: #4361ee;
        background: #f0f3ff;
        border: none;
        padding: 6px 12px;
        border-radius: 8px;
        transition: all 0.2s;
    }
    .btn-edit:hover {
        background: #4361ee;
        color: white;
    }
    .filter-section {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        padding: 20px;
        margin-bottom: 20px;
    }
</style>
</head>
<body>

<div class="navbar">
    <h2><i class="bi bi-journal-text"></i> Listado de Solicitudes</h2>
    <div>
        <a href="add_request.php" class="btn btn-light"><i class="bi bi-plus-lg"></i> Nueva Solicitud</a>
        <a href="index.php" class="btn btn-light"><i class="bi bi-house-door"></i> Inicio</a>
    </div>
</div>

<div class="container-fluid px-4">
    
    <!-- Filtros -->
    <div class="filter-section">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-bold">Buscar</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Solicitud, nombre o correo..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Unidad</label>
                <select name="unidad_id" class="form-select">
                    <option value="">Todas</option>
                    <?php while($u = $unidades->fetch_assoc()): ?>
                        <option value="<?= $u['id'] ?>" <?= $unidad_id == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['nombre']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Estado</label>
                <select name="estado" class="form-select">
                    <option value="">Todos</option>
                    <?php foreach($estados as $e): ?>
                        <option value="<?= $e ?>" <?= $estado == $e ? 'selected' : '' ?>><?= $e ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Responsable</label>
                <select name="responsable_id" class="form-select">
                    <option value="">Todos</option>
                    <?php while($r = $responsables->fetch_assoc()): ?>
                        <option value="<?= $r['id'] ?>" <?= $responsable_id == $r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['nombre']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-funnel"></i> Filtrar</button>
                <a href="view_requests.php" class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i> Limpiar</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Solicitud</th>
                    <th>Prioridad</th>
                    <th>Tipo</th>
                    <th>Tiempo</th>
                    <th>Responsable</th>
                    <th>Estado</th>
                    <th>Solicitante</th>
                    <th>Fechas</th>
                    <th class="text-center">Acciones</th>    
                </tr>
            </thead>
            <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): 
                    $fechaEntrega = $row['fecha_entrega'];
                    $est = $row['estado'];
                    $estadosActivos = ['PENDIENTE', 'ASIGNADO', 'INICIADO', 'ESPERANDO CONFORMIDAD', 'MODIFICACIONES'];
                    $claseFecha = 'fecha-ok';
                    $iconFecha = '';
                    
                    if (in_array($est, $estadosActivos) && $fechaEntrega) {
                        $diff = (strtotime($fechaEntrega) - strtotime($fechaActual)) / 86400;
                        if ($diff < 0) {
                            $claseFecha = 'fecha-vencida';
                            $iconFecha = '<i class="bi bi-exclamation-triangle-fill"></i> ';
                        } elseif ($diff <= 2) {
                            $claseFecha = 'fecha-proxima';
                            $iconFecha = '<i class="bi bi-clock-fill"></i> ';
                        }
                    }

                    $prioridadColor = $row['prioridad'] === 'ALTA' ? '#dc3545' : ($row['prioridad'] === 'MEDIA' ? '#ffc107' : '#198754');
                    
                    $estadoClasses = [
                        'PENDIENTE' => 'bg-secondary text-white',
                        'ASIGNADO' => 'bg-info text-dark',
                        'INICIADO' => 'bg-primary text-white',
                        'ESPERANDO CONFORMIDAD' => 'bg-warning text-dark',
                        'MODIFICACIONES' => 'bg-danger text-white',
                        'COMPLETADO' => 'bg-success text-white',
                        'NO SE ATENDIÓ' => 'bg-dark text-white',
                        'FINALIZADO' => 'bg-light text-dark border'
                    ];
                    $estadoClass = $estadoClasses[$est] ?? 'bg-light';
                ?>
                <tr>
                    <td><span class="text-muted fw-bold">#<?= $row['id'] ?></span></td>
                    <td>
                        <div class="fw-bold"><?= htmlspecialchars($row['solicitud']) ?></div>
                        <small class="text-muted"><i class="bi bi-building"></i> <?= htmlspecialchars($row['nombre_unidad'] ?? '—' ) ?></small>
                    </td>
                    <td>
                        <span class="priority-indicator" style="background-color: <?= $prioridadColor ?>"></span>
                        <small class="fw-bold"><?= $row['prioridad'] ?></small>
                    </td>
                    <td><span class="badge bg-light text-dark border"><?= $row['tipo_material'] ?></span></td>
                    <td class="text-center"><small class="text-muted"><?= $row['tiempo_estimado'] ?>d</small></td>
                    <td>
                        <?php if ($row['responsable']): ?>
                            <div class="fw-bold"><?= htmlspecialchars($row['responsable']) ?></div>
                            <?php if ($row['solicitudes_activas'] > 0): ?>
                                <span class="badge bg-danger" style="font-size: 0.6rem;">OCUPADO</span>
                            <?php else: ?>
                                <span class="badge bg-success" style="font-size: 0.6rem;">LIBRE</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted fst-italic">Sin asignar</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="status-pill <?= $estadoClass ?>"><?= $est ?></span>
                    </td>
                    <td>
                        <div class="fw-bold" style="font-size: 0.85rem;"><?= htmlspecialchars($row['solicitante'] ?? '—') ?></div>
                        <div class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($row['correo'] ?? '—') ?></div>
                    </td>
                    <td>
                        <div style="font-size: 0.8rem;">
                            <span class="text-muted">Sol:</span> <?= $row['fecha_solicitud'] ?><br>
                            <span class="text-muted">Ent:</span> <span class="<?= $claseFecha ?>"><?= $iconFecha ?><?= $fechaEntrega ?></span>
                            <?php if ($row['fecha_entrega_real']): ?>
                                <br><span class="text-success fw-bold">Real: <?= $row['fecha_entrega_real'] ?></span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="text-center">
                        <a href="edit_request.php?id=<?= $row['id'] ?>" class="btn-edit" title="Editar Solicitud">
                            <i class="bi bi-pencil-fill"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="10" class="text-center py-5 text-muted">
                        <i class="bi bi-search fs-1 d-block mb-3 opacity-25"></i>
                        No se encontraron solicitudes con los filtros aplicados.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <?php if ($total_pages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <?php 
            $params = $_GET;
            unset($params['page']);
            $query_str = http_build_query($params);
            $query_str = $query_str ? $query_str . '&' : '';
            ?>
            
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="?<?= $query_str ?>page=<?= $page - 1 ?>"><i class="bi bi-chevron-left"></i> Anterior</a>
            </li>

            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                    <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                        <a class="page-link" href="?<?= $query_str ?>page=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                    <li class="page-item disabled"><span class="page-link">...</span></li>
                <?php endif; ?>
            <?php endfor; ?>

            <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                <a class="page-link" href="?<?= $query_str ?>page=<?= $page + 1 ?>">Siguiente <i class="bi bi-chevron-right"></i></a>
            </li>
        </ul>
    </nav>
    <div class="text-center text-muted small mt-2">
        Mostrando <?= $offset + 1 ?> - <?= min($offset + $limit, $total_records) ?> de <?= $total_records ?> resultados
    </div>
    <?php endif; ?>
</div>

<script>
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('success') === '1') {
    Swal.fire({
        icon: 'success',
        title: '¡Operación Exitosa!',
        text: 'La solicitud se ha procesado correctamente',
        timer: 2000,
        showConfirmButton: false,
        background: '#fff',
        color: '#2b2d42'
    });
    window.history.replaceState({}, document.title, window.location.pathname);
}
</script>

</body>
</html>
