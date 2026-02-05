<?php
require '../config/db.php';
require '../logic/responsable_status.php';

// Cargar lista de responsables con conteo de solicitudes
$responsables = $mysqli->query("
    SELECT r.id, r.nombre,
        (SELECT COUNT(*) FROM solicitudes s 
         WHERE s.responsable_id = r.id 
         AND s.estado = 'ASIGNADO') AS en_cola,
        (SELECT COUNT(*) FROM solicitudes s2 
         WHERE s2.responsable_id = r.id 
         AND s2.estado = 'INICIADO') AS activas
    FROM responsables r
    ORDER BY r.nombre ASC
");

// Cargar materiales y sus tiempos estimados
$materiales_query = $mysqli->query("SELECT tipo, tiempo_estimado FROM materiales ORDER BY tipo ASC");
$materiales = [];
while ($m = $materiales_query->fetch_assoc()) {
    $materiales[] = $m;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Nueva Solicitud</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Bootstrap CSS y Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<style>
    /* Ajustes adicionales para el diseño premium */
    .form-section {
        animation: fadeIn 0.5s ease-out;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .input-group-text {
        background-color: white;
        border-right: none;
    }
    .input-group .form-control {
        border-left: none;
    }
    .time-badge {
        font-size: 0.85rem;
        padding: 4px 10px;
        background: #e9ecef;
        border-radius: 12px;
        color: #495057;
        font-weight: 600;
        margin-left: 10px;
    }
</style>
<script>
let existingEmailValid = false;
let emailValidationTimeout = null;

function clearEmailValidation() {
    const statusIcon = document.getElementById('email_status_icon');
    const message = document.getElementById('email_validation_message');
    
    if (statusIcon) statusIcon.style.display = 'none';
    if (message) {
        message.textContent = '';
        message.style.color = '';
    }
}

async function validateEmail(email) {
    const statusIcon = document.getElementById('email_status_icon');
    const message = document.getElementById('email_validation_message');
    
    if (!statusIcon || !message) return;

    statusIcon.textContent = '⏳';
    statusIcon.style.display = 'inline';
    message.textContent = 'Validando...';
    message.style.color = '#666';
    
    try {
        const response = await fetch(`validate_email.php?email=${encodeURIComponent(email)}`);
        const data = await response.json();
        
        if (!data.valid) {
            statusIcon.textContent = '❌';
            message.textContent = data.message;
            message.style.color = '#e74c3c';
            existingEmailValid = false;
        } else if (data.exists) {
            statusIcon.textContent = '✅';
            message.textContent = `✅ ${data.message}: ${data.data.nombre || 'Sin nombre'}`;
            message.style.color = '#27ae60';
            existingEmailValid = true;
        } else {
            statusIcon.textContent = '⚠️';
            message.textContent = '⚠️ Correo no encontrado. Use el botón "Gestionar" para agregarlo.';
            message.style.color = '#f39c12';
            existingEmailValid = false;
        }
    } catch (error) {
        statusIcon.textContent = '❌';
        message.textContent = 'Error al validar correo';
        message.style.color = '#e74c3c';
        existingEmailValid = false;
    }
}

function updateEstimatedTime() {
    const select = document.getElementById('tipo_material');
    const display = document.getElementById('estimated_time_display');
    const selectedOption = select.options[select.selectedIndex];
    const time = selectedOption.getAttribute('data-time');
    
    if (time) {
        display.textContent = `Tiempo estimado: ${time} días hábiles`;
        display.style.display = 'inline-block';
    } else {
        display.style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const inputCorreo = document.getElementById('correo_existente');
    
    if (inputCorreo) {
        const suggestions = document.createElement('div');
        suggestions.className = 'list-group position-absolute w-100 shadow-sm';
        suggestions.style.zIndex = '1000';
        suggestions.style.display = 'none';
        inputCorreo.insertAdjacentElement('afterend', suggestions);

        inputCorreo.addEventListener('input', function() {
            const term = this.value.trim();
            if (emailValidationTimeout) clearTimeout(emailValidationTimeout);
            
            if (term.length === 0) {
                suggestions.style.display = 'none';
                clearEmailValidation();
                return;
            }
            
            if (term.length >= 2) {
                fetch(`search_solicitante.php?term=${encodeURIComponent(term)}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.length === 0) {
                            suggestions.style.display = 'none';
                        } else {
                            suggestions.innerHTML = '';
                            data.forEach(item => {
                                const btn = document.createElement('button');
                                btn.type = 'button';
                                btn.className = 'list-group-item list-group-item-action py-2';
                                btn.innerHTML = `<i class="bi bi-person"></i> ${item.correo} <small class="text-muted">(${item.nombre || 'sin nombre'})</small>`;
                                btn.onclick = () => {
                                    inputCorreo.value = item.correo;
                                    suggestions.style.display = 'none';
                                    validateEmail(item.correo);
                                };
                                suggestions.appendChild(btn);
                            });
                            suggestions.style.display = 'block';
                        }
                    });
            }
            
            emailValidationTimeout = setTimeout(() => {
                if (term.length > 0) validateEmail(term);
            }, 800);
        });

        document.addEventListener('click', (e) => {
            if (!suggestions.contains(e.target) && e.target !== inputCorreo) {
                suggestions.style.display = 'none';
            }
        });
    }

    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!existingEmailValid) {
                e.preventDefault();
                Swal.fire({
                    icon: "warning",
                    title: "SOLICITANTE REQUERIDO",
                    text: "Por favor seleccione un solicitante válido o regístrelo en el botón 'Gestionar'"
                });
            }
        });
    }
});
</script>
</head>
<body>

<div class="navbar">
    <h2><i class="bi bi-plus-circle-dotted"></i> Nueva Solicitud de Marketing</h2>
    <div>
        <a href="index.php"><i class="bi bi-house-door"></i> Inicio</a>
        <a href="view_requests.php"><i class="bi bi-list-task"></i> Solicitudes</a>       
    </div>
</div>

<div class="container">
    <form action="save_request.php" method="POST" class="form-section">

        <!-- DATOS DEL SOLICITANTE -->
        <fieldset>
            <legend><i class="bi bi-person-badge"></i> Datos del Solicitante</legend>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <label for="correo_existente" class="mb-0">Buscar Solicitante por Correo:</label>
                <button type="button" id="btnMantenimientoSolicitante" class="btn btn-sm btn-success">
                    <i class="bi bi-people-fill"></i> Gestionar Solicitantes
                </button>
            </div>

            <div class="position-relative mb-3">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="email" id="correo_existente" name="correo_existente" 
                           class="form-control form-control-lg" 
                           placeholder="Escriba el correo para buscar..." required>
                    <span id="email_status_icon" class="input-group-text" style="display:none;"></span>
                </div>
                <small id="email_validation_message" class="d-block mt-2"></small>
            </div>

            <div class="mb-3">
                <label>Unidad / Departamento:</label>
                <div class="input-group">
                    <select name="unidad_id" id="unidadSelect" class="form-select" required>
                        <option value="">-- Selecciona unidad --</option>
                        <?php
                        $unidades = $mysqli->query("SELECT id, nombre FROM unidades ORDER BY nombre ASC");
                        while ($u = $unidades->fetch_assoc()):
                        ?>
                            <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['nombre']) ?></option>
                        <?php endwhile; ?>
                    </select>
                    <button type="button" id="addUnidadBtn" class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i></button>
                </div>
            </div>
        </fieldset>

        <!-- DATOS DE LA SOLICITUD -->
        <fieldset>
            <legend><i class="bi bi-file-earmark-text"></i> Detalles de la Solicitud</legend>

            <div class="row g-3">
                <div class="col-12 mb-3">
                    <label>Descripción de la Solicitud:</label>
                    <input type="text" name="solicitud" class="form-control" placeholder="¿Qué necesitas?" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label>Prioridad:</label>
                    <select name="prioridad" class="form-select" required>
                        <option value="ALTA">🔴 ALTA</option>
                        <option value="MEDIA" selected>🟡 MEDIA</option>
                        <option value="BAJA">🟢 BAJA</option>
                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label>Tipo de Material:</label>
                    <select name="tipo_material" id="tipo_material" class="form-select" required onchange="updateEstimatedTime()">
                        <option value="">-- Selecciona tipo --</option>
                        <?php foreach ($materiales as $m): ?>
                            <option value="<?= $m['tipo'] ?>" data-time="<?= $m['tiempo_estimado'] ?>">
                                <?= $m['tipo'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span id="estimated_time_display" class="time-badge mt-2" style="display:none;"></span>
                </div>

                <div class="col-md-6 mb-3">
                    <label>Responsable (Opcional):</label>
                    <select name="responsable_id" class="form-select">
                        <option value="">-- Sin asignar --</option>
                        <?php 
                        $responsables->data_seek(0);
                        while ($r = $responsables->fetch_assoc()):
                            $ocupado = $r['activas'] > 0;
                            $label = htmlspecialchars($r['nombre']);
                            if ($r['en_cola'] > 0) $label .= " ({$r['en_cola']} en cola)";
                            if ($ocupado) $label .= " (atendiendo)";
                        ?>
                            <option value="<?= $r['id'] ?>" <?= $ocupado ? 'style="color:gray;"' : '' ?>>
                                <?= $label ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
        </fieldset>

        <button type="submit" class="btn btn-primary btn-lg w-100 shadow-sm">
            <i class="bi bi-save"></i> Guardar Solicitud
        </button>
    </form>
</div>

<!-- Modales -->
<?php include '../includes/modal_unidades.php'; ?>
<?php include '../includes/modal_solicitantes.php'; ?>

<!-- Scripts de los modales -->
<script src="../assets/js/modal_unidades.js"></script>
<script src="../assets/js/modal_solicitantes.js"></script>

</body>
</html>
