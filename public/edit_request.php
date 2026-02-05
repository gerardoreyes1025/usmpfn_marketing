<?php
require '../config/db.php';
require '../logic/responsable_status.php';

$id = $_GET['id'] ?? null;
if (!$id) die("ID de solicitud no especificado.");

// Obtener datos de la solicitud
$stmt = $mysqli->prepare("
    SELECT s.*, so.nombre AS solicitante_nombre, so.correo AS solicitante_correo
    FROM solicitudes s
    LEFT JOIN solicitantes so ON s.solicitante_id = so.id
    WHERE s.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$solicitud = $result->fetch_assoc();
if (!$solicitud) die("Solicitud no encontrada.");

// Responsables con conteo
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

// Unidades
$unidades = $mysqli->query("SELECT id, nombre FROM unidades ORDER BY nombre ASC");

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
<title>Editar Solicitud #<?= $id ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Bootstrap CSS y Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<style>
    .time-badge {
        font-size: 0.85rem;
        padding: 4px 10px;
        background: #e9ecef;
        border-radius: 12px;
        color: #495057;
        font-weight: 600;
        margin-left: 10px;
    }
    .list-group-item-action { cursor: pointer; }
</style>
<script>
let existingEmailValid = true; // Inicialmente es válido porque ya existe uno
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
    updateEstimatedTime();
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
});
</script>
</head>
<body>

<div class="navbar">
    <h2><i class="bi bi-pencil-square"></i> Editar Solicitud #<?= $id ?></h2>
    <div>
        <a href="index.php"><i class="bi bi-house-door"></i> Inicio</a>
        <a href="view_requests.php"><i class="bi bi-list-task"></i> Solicitudes</a>       
    </div>
</div>

<div class="container">
    <form id="formEditarSolicitud">
        <input type="hidden" name="id" value="<?= $id ?>">

        <!-- DATOS DEL SOLICITANTE -->
        <fieldset>
            <legend><i class="bi bi-person-badge"></i> Datos del Solicitante</legend>
            
            <div class="d-flex justify-content-between align-items-center mb-3">
                <label for="correo_existente" class="mb-0">Cambiar Solicitante por Correo:</label>
                <button type="button" id="btnMantenimientoSolicitante" class="btn btn-sm btn-success">
                    <i class="bi bi-people-fill"></i> Gestionar Solicitantes
                </button>
            </div>

            <div class="position-relative mb-3">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="email" id="correo_existente" name="correo_existente" 
                           class="form-control" 
                           value="<?= htmlspecialchars($solicitud['solicitante_correo']) ?>"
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
                        $unidades->data_seek(0);
                        while ($u = $unidades->fetch_assoc()):
                            $selected = ($solicitud['unidad'] == $u['id']) ? 'selected' : '';
                        ?>
                            <option value="<?= $u['id'] ?>" <?= $selected ?>><?= htmlspecialchars($u['nombre']) ?></option>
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
                    <input type="text" name="solicitud" value="<?= htmlspecialchars($solicitud['solicitud']) ?>" class="form-control" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label>Prioridad:</label>
                    <select name="prioridad" class="form-select" required>
                        <option value="ALTA" <?= $solicitud['prioridad']=='ALTA'?'selected':'' ?>>🔴 ALTA</option>
                        <option value="MEDIA" <?= $solicitud['prioridad']=='MEDIA'?'selected':'' ?>>🟡 MEDIA</option>
                        <option value="BAJA" <?= $solicitud['prioridad']=='BAJA'?'selected':'' ?>>🟢 BAJA</option>
                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label>Tipo de Material:</label>
                    <select name="tipo_material" id="tipo_material" class="form-select" required onchange="updateEstimatedTime()">
                        <?php foreach ($materiales as $m): 
                            $selected = ($solicitud['tipo_material'] == $m['tipo']) ? 'selected' : '';
                        ?>
                            <option value="<?= $m['tipo'] ?>" data-time="<?= $m['tiempo_estimado'] ?>" <?= $selected ?>>
                                <?= $m['tipo'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span id="estimated_time_display" class="time-badge mt-2" style="display:none;"></span>
                </div>

                <div class="col-md-6 mb-3">
                    <label>Responsable:</label>
                    <select name="responsable_id" id="responsableSelect" class="form-select">
                        <option value="">-- Sin asignar --</option>
                        <?php while ($r = $responsables->fetch_assoc()):
                            $ocupado = $r['activas'] > 0;
                            $label = htmlspecialchars($r['nombre']);
                            if ($r['en_cola'] > 0) $label .= " ({$r['en_cola']} en cola)";
                            if ($ocupado) $label .= " (atendiendo)";
                            $selected = ($solicitud['responsable_id'] == $r['id']) ? 'selected' : '';
                        ?>
                            <option value="<?= $r['id'] ?>" <?= $selected ?> <?= $ocupado ? 'style="color:gray;"' : '' ?>><?= $label ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label>Estado:</label>
                    <select name="estado" class="form-select" required>
                        <?php
                        $estados = ['PENDIENTE','ASIGNADO','INICIADO','ESPERANDO CONFORMIDAD','MODIFICACIONES','COMPLETADO','NO SE ATENDIÓ','FINALIZADO'];
                        foreach ($estados as $e):
                        ?>
                            <option <?= $solicitud['estado']==$e?'selected':'' ?>><?= $e ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </fieldset>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary btn-lg flex-grow-1 shadow-sm">
                <i class="bi bi-save"></i> Guardar Cambios
            </button>
            <a href="view_requests.php" class="btn btn-danger btn-lg shadow-sm">
                <i class="bi bi-x-lg"></i> Cancelar
            </a>
        </div>
    </form>
</div>

<!-- Modales -->
<?php include '../includes/modal_unidades.php'; ?>
<?php include '../includes/modal_solicitantes.php'; ?>

<script>
// Manejar envío del formulario con AJAX
document.getElementById('formEditarSolicitud').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    if (!existingEmailValid) {
        Swal.fire('Error', 'Por favor seleccione un solicitante válido', 'error');
        return;
    }

    const formData = new FormData(this);
    
    try {
        const response = await fetch('update_request_ajax.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            Swal.fire({
                icon: 'success',
                title: '¡Actualizado!',
                text: 'La solicitud se ha actualizado correctamente',
                showConfirmButton: true,
                confirmButtonText: 'Ver solicitudes'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'view_requests.php';
                }
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error al actualizar',
                text: result.message || 'No se pudo actualizar la solicitud'
            });
        }
    } catch (error) {
        Swal.fire({
            icon: 'error',
            title: 'Error de conexión',
            text: 'No se pudo conectar con el servidor'
        });
    }
});
</script>

<!-- Script del modal de unidades y solicitantes -->
<script src="../assets/js/modal_unidades.js"></script>
<script src="../assets/js/modal_solicitantes.js"></script>

</body>
</html>
