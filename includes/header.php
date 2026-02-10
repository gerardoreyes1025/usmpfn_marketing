<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo_pagina ?? 'Sistema Marketing' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<header class="navbar navbar-expand-md navbar-dark sticky-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <i class="bi <?= $icono_seccion ?? 'bi-speedometer2' ?> me-2"></i>
            <span class="fw-bold"><?= $titulo_header ?? 'Marketing Panel' ?></span>
        </a>
        
        <div class="ms-auto d-flex gap-2">
            <?php if ($pagina_actual !== 'index'): ?>
                <a href="index.php" class="btn btn-sm btn-outline-light border-0">
                    <i class="bi bi-house-door"></i> <span class="d-none d-md-inline fs-5">Inicio</span>
                </a>
            <?php endif; ?>

            <?php if ($pagina_actual !== 'add'): ?>
                <a href="add_request.php" class="btn btn-sm btn-outline-light border-0">
                    <i class="bi bi-plus-lg"></i> <span class="d-none d-md-inline fs-5">Nueva</span>
                </a>
            <?php endif; ?>

            <?php if ($pagina_actual !== 'view'): ?>
                <a href="view_requests.php" class="btn btn-sm btn-outline-light border-0">
                    <i class="bi bi-list-task"></i> <span class="d-none d-md-inline fs-5">Solicitudes</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>