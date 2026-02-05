// ============================================
// SCRIPTS PARA MODAL DE SOLICITANTES
// ============================================

let paginaActualSolicitantes = 1;

// --- Abrir modal ---
document.addEventListener('DOMContentLoaded', function () {
    const btnMantenimientoSolicitante = document.getElementById('btnMantenimientoSolicitante');
    if (btnMantenimientoSolicitante) {
        btnMantenimientoSolicitante.addEventListener('click', function () {
            cargarSolicitantes(1);
            const modal = new bootstrap.Modal(document.getElementById('modalSolicitantes'));
            modal.show();
        });
    }
});

// --- Cargar lista con paginación y búsqueda ---
async function cargarSolicitantes(page = 1, search = '') {
    paginaActualSolicitantes = page;
    const res = await fetch(`solicitantes_list.php?page=${page}&search=${encodeURIComponent(search)}`);
    const result = await res.json();

    const tbody = document.querySelector('#tablaSolicitantes tbody');
    if (!tbody) return;

    tbody.innerHTML = '';

    result.data.forEach(s => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="align-middle"><strong>${s.id}</strong></td>
            <td class="align-middle" id="nombre-solicitante-${s.id}" data-original="${s.nombre}">${s.nombre || '<span class="text-muted">Sin nombre</span>'}</td>
            <td class="align-middle" id="correo-solicitante-${s.id}" data-original="${s.correo}">${s.correo}</td>
            <td class="text-center align-middle">
                <button onclick="habilitarEdicionSolicitante(${s.id})" class="btn btn-sm btn-warning me-1" title="Editar">✏️</button>
                <button id="btn-guardar-solicitante-${s.id}" onclick="confirmarEdicionSolicitante(${s.id})" class="btn btn-sm btn-success me-1" title="Guardar" style="display:none;">💾</button>
                <button class="btn btn-sm btn-danger me-1" onclick="eliminarSolicitante(${s.id})" title="Eliminar">🗑️</button>
                <button class="btn btn-sm btn-primary" onclick="seleccionarSolicitante('${s.correo}')" title="Seleccionar">✅</button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    actualizarPaginacionSolicitantes(result.pagination);
    const contador = document.getElementById('contadorSolicitantes');
    if (contador) contador.textContent = `Total: ${result.pagination.total_records}`;
}

// --- Paginación ---
function actualizarPaginacionSolicitantes(pagination) {
    const pagUl = document.getElementById('paginacionSolicitantes');
    if (!pagUl) return;

    pagUl.innerHTML = '';

    if (pagination.total_pages <= 1) return;

    // Botón Anterior
    const prevLi = document.createElement('li');
    prevLi.className = `page-item ${pagination.current_page === 1 ? 'disabled' : ''}`;
    prevLi.innerHTML = `<a class="page-link" href="#" onclick="cargarSolicitantes(${pagination.current_page - 1}, document.getElementById('buscarSolicitanteInput').value)">Anterior</a>`;
    pagUl.appendChild(prevLi);

    // Páginas
    for (let i = 1; i <= pagination.total_pages; i++) {
        if (i === 1 || i === pagination.total_pages || (i >= pagination.current_page - 2 && i <= pagination.current_page + 2)) {
            const li = document.createElement('li');
            li.className = `page-item ${pagination.current_page === i ? 'active' : ''}`;
            li.innerHTML = `<a class="page-link" href="#" onclick="cargarSolicitantes(${i}, document.getElementById('buscarSolicitanteInput').value)">${i}</a>`;
            pagUl.appendChild(li);
        } else if (i === pagination.current_page - 3 || i === pagination.current_page + 3) {
            const li = document.createElement('li');
            li.className = 'page-item disabled';
            li.innerHTML = '<span class="page-link">...</span>';
            pagUl.appendChild(li);
        }
    }

    // Botón Siguiente
    const nextLi = document.createElement('li');
    nextLi.className = `page-item ${pagination.current_page === pagination.total_pages ? 'disabled' : ''}`;
    nextLi.innerHTML = `<a class="page-link" href="#" onclick="cargarSolicitantes(${pagination.current_page + 1}, document.getElementById('buscarSolicitanteInput').value)">Siguiente</a>`;
    pagUl.appendChild(nextLi);
}

// --- Búsqueda ---
document.addEventListener('DOMContentLoaded', function () {
    const buscarInput = document.getElementById('buscarSolicitanteInput');
    if (buscarInput) {
        buscarInput.addEventListener('input', function () {
            cargarSolicitantes(1, this.value);
        });
    }

    const limpiarBtn = document.getElementById('limpiarBusquedaSolicitante');
    if (limpiarBtn) {
        limpiarBtn.addEventListener('click', function () {
            const input = document.getElementById('buscarSolicitanteInput');
            if (input) input.value = '';
            cargarSolicitantes(1, '');
        });
    }
});

// --- Agregar ---
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('btnAgregarSolicitante');
    if (btn) {
        btn.addEventListener('click', async function () {
            const nombreInput = document.getElementById('nuevoSolicitanteNombre');
            const correoInput = document.getElementById('nuevoSolicitanteCorreo');
            const nombre = nombreInput.value.trim();
            const correo = correoInput.value.trim();

            if (!correo) {
                Swal.fire('Error', 'El correo es obligatorio', 'error');
                return;
            }

            // Validar formato de correo
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(correo)) {
                Swal.fire('Error', 'El formato del correo no es válido', 'error');
                return;
            }

            const res = await fetch('add_solicitante.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `nombre=${encodeURIComponent(nombre)}&correo=${encodeURIComponent(correo)}`
            });
            const result = await res.json();

            if (result.success) {
                Swal.fire('¡Éxito!', result.message, 'success');
                nombreInput.value = '';
                correoInput.value = '';
                cargarSolicitantes(1, document.getElementById('buscarSolicitanteInput').value);
            } else {
                Swal.fire('Error', result.message, 'error');
            }
        });
    }
});

// --- Editar ---
function habilitarEdicionSolicitante(id) {
    const nombreCell = document.getElementById(`nombre-solicitante-${id}`);
    const correoCell = document.getElementById(`correo-solicitante-${id}`);
    const btnGuardar = document.getElementById(`btn-guardar-solicitante-${id}`);
    const btnEdit = btnGuardar.previousElementSibling;

    nombreCell.contentEditable = true;
    correoCell.contentEditable = true;
    nombreCell.classList.add('table-primary');
    correoCell.classList.add('table-primary');

    btnGuardar.style.display = 'inline-block';
    btnEdit.style.display = 'none';
    nombreCell.focus();
}

async function confirmarEdicionSolicitante(id) {
    const nombreCell = document.getElementById(`nombre-solicitante-${id}`);
    const correoCell = document.getElementById(`correo-solicitante-${id}`);
    const nuevoNombre = nombreCell.innerText.trim();
    const nuevoCorreo = correoCell.innerText.trim();

    // Validar formato de correo
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(nuevoCorreo)) {
        Swal.fire('Error', 'El formato del correo no es válido', 'error');
        nombreCell.innerText = nombreCell.dataset.original;
        correoCell.innerText = correoCell.dataset.original;
        nombreCell.contentEditable = false;
        correoCell.contentEditable = false;
        nombreCell.classList.remove('table-primary');
        correoCell.classList.remove('table-primary');
        return;
    }

    const res = await fetch('edit_solicitante.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}&nombre=${encodeURIComponent(nuevoNombre)}&correo=${encodeURIComponent(nuevoCorreo)}`
    });
    const result = await res.json();

    if (result.success) {
        Swal.fire('Actualizado', result.message, 'success');
        cargarSolicitantes(paginaActualSolicitantes, document.getElementById('buscarSolicitanteInput').value);
    } else {
        Swal.fire('Error', result.message, 'error');
        nombreCell.innerText = nombreCell.dataset.original;
        correoCell.innerText = correoCell.dataset.original;
    }

    nombreCell.contentEditable = false;
    correoCell.contentEditable = false;
    nombreCell.classList.remove('table-primary');
    correoCell.classList.remove('table-primary');
}

// --- Eliminar ---
async function eliminarSolicitante(id) {
    const confirm = await Swal.fire({
        title: '¿Estás seguro?',
        text: "No podrás revertir esto",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    });

    if (confirm.isConfirmed) {
        const res = await fetch('delete_solicitante.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${id}`
        });
        const result = await res.json();

        if (result.success) {
            Swal.fire('Eliminado', result.message, 'success');
            cargarSolicitantes(paginaActualSolicitantes, document.getElementById('buscarSolicitanteInput').value);
        } else {
            Swal.fire('Error', result.message, 'error');
        }
    }
}

// --- Seleccionar ---
function seleccionarSolicitante(correo) {
    const inputCorreo = document.querySelector('input[name="correo_existente"]');
    if (inputCorreo) {
        inputCorreo.value = correo;
        // Trigger input event to fire existing validation/search logic
        inputCorreo.dispatchEvent(new Event('input'));
    }
    const modalElement = document.getElementById('modalSolicitantes');
    if (modalElement) {
        const modal = bootstrap.Modal.getInstance(modalElement);
        if (modal) modal.hide();
    }
}
