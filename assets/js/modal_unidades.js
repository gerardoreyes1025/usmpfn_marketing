// ============================================
// SCRIPTS PARA MODAL DE UNIDADES
// ============================================

// --- Abrir / cerrar modal con Bootstrap ---
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('addUnidadBtn');
    if (btn) {
        btn.addEventListener('click', function () {
            cargarUnidades();
            const modal = new bootstrap.Modal(document.getElementById('modalUnidades'));
            modal.show();
        });
    }
});

function cerrarModalUnidades() {
    const modalElement = document.getElementById('modalUnidades');
    if (modalElement) {
        const modal = bootstrap.Modal.getInstance(modalElement);
        if (modal) modal.hide();
    }
}

// --- Cargar lista actual ---
async function cargarUnidades() {
    const res = await fetch('unidades_list.php');
    const data = await res.json();

    const tbody = document.querySelector('#tablaUnidades tbody');
    if (!tbody) return;

    tbody.innerHTML = '';

    data.forEach(u => {
        const tr = document.createElement('tr');
        tr.id = `unidad-row-${u.id}`; // ID de la fila para referencia

        tr.innerHTML = `
            <td class="align-middle"><strong>${u.id}</strong></td>
            
            <td id="nombre-unidad-${u.id}" data-id="${u.id}" data-nombre-original="${u.nombre}" contenteditable="false" class="align-middle">
                ${u.nombre}
            </td>
            
            <td class="text-center align-middle">
                <button onclick="habilitarEdicion(${u.id})" class="btn btn-sm btn-warning me-1" title="Editar Nombre">
                    ✏️
                </button> 
                
                <button id="btn-guardar-${u.id}" 
                        onclick="confirmarEdicion(${u.id})" 
                        class="btn btn-sm btn-success me-1" 
                        title="Guardar Cambios" 
                        style="display:none;">
                    💾
                </button>

                <button class="btn btn-sm btn-danger me-1" onclick="eliminarUnidad(${u.id})" title="Eliminar">
                    🗑️
                </button>
                <button class="btn btn-sm btn-primary" onclick="seleccionarUnidad(${u.id}, '${u.nombre.replace(/'/g, "\\'")}')" title="Seleccionar">
                    ✅
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    // Actualizar contador de unidades
    actualizarContador();
}

// --- Función para actualizar el contador de unidades ---
function actualizarContador() {
    const tbody = document.querySelector('#tablaUnidades tbody');
    if (!tbody) return;

    const totalFilas = tbody.querySelectorAll('tr').length;
    const filasVisibles = tbody.querySelectorAll('tr:not([style*="display: none"])').length;

    const contador = document.getElementById('contadorUnidades');
    if (!contador) return;

    if (filasVisibles === totalFilas) {
        contador.textContent = `Total: ${totalFilas} unidad${totalFilas !== 1 ? 'es' : ''}`;
    } else {
        contador.textContent = `Mostrando: ${filasVisibles} de ${totalFilas} unidades`;
    }
}

// --- Búsqueda en tiempo real de unidades ---
document.addEventListener('DOMContentLoaded', function () {
    const buscarInput = document.getElementById('buscarUnidadInput');
    const limpiarBtn = document.getElementById('limpiarBusqueda');

    if (buscarInput) {
        buscarInput.addEventListener('input', function () {
            filtrarUnidades(this.value);
        });
    }

    if (limpiarBtn) {
        limpiarBtn.addEventListener('click', function () {
            buscarInput.value = '';
            filtrarUnidades('');
            buscarInput.focus();
        });
    }
});

// --- Función para filtrar unidades ---
function filtrarUnidades(termino) {
    const tbody = document.querySelector('#tablaUnidades tbody');
    if (!tbody) return;

    const filas = tbody.querySelectorAll('tr');
    const terminoLower = termino.toLowerCase().trim();

    let contadorVisibles = 0;

    filas.forEach(fila => {
        const id = fila.querySelector('td:first-child')?.textContent || '';
        const nombre = fila.querySelector('td:nth-child(2)')?.textContent || '';

        const coincide = id.toLowerCase().includes(terminoLower) ||
            nombre.toLowerCase().includes(terminoLower);

        if (coincide || terminoLower === '') {
            fila.style.display = '';
            contadorVisibles++;
        } else {
            fila.style.display = 'none';
        }
    });

    // Actualizar contador
    actualizarContador();

    // Mostrar mensaje si no hay resultados
    mostrarMensajeSinResultados(contadorVisibles);
}

// --- Mostrar mensaje cuando no hay resultados ---
function mostrarMensajeSinResultados(cantidad) {
    const tbody = document.querySelector('#tablaUnidades tbody');
    if (!tbody) return;

    let mensajeRow = tbody.querySelector('#sin-resultados-row');

    if (cantidad === 0) {
        if (!mensajeRow) {
            mensajeRow = document.createElement('tr');
            mensajeRow.id = 'sin-resultados-row';
            mensajeRow.innerHTML = `
        <td colspan="3" class="text-center text-muted py-4">
          <i class="bi bi-search"></i>
          <p class="mb-0">No se encontraron unidades que coincidan con la búsqueda</p>
        </td>
      `;
            tbody.appendChild(mensajeRow);
        }
    } else {
        if (mensajeRow) {
            mensajeRow.remove();
        }
    }
}


// --- 1. HABILITAR EDICIÓN ---
function habilitarEdicion(id) {
    const nombreCell = document.getElementById(`nombre-unidad-${id}`);
    const btnGuardar = document.getElementById(`btn-guardar-${id}`);
    const btnLapiz = nombreCell.closest('tr').querySelector('.btn-warning');

    // Habilitar la edición en el TD
    nombreCell.setAttribute('contenteditable', 'true');
    nombreCell.classList.add('border', 'border-primary', 'p-1'); // Estilo para indicar edición

    // Ocultar Lápiz, Mostrar Guardar
    btnGuardar.style.display = 'inline-block';
    btnLapiz.style.display = 'none';

    // Mover el foco al elemento
    nombreCell.focus();
}

// --- 2. CONFIRMAR EDICIÓN (con SweetAlert) ---
async function confirmarEdicion(id) {
    const nombreCell = document.getElementById(`nombre-unidad-${id}`);
    const nuevoNombre = nombreCell.innerText.trim();
    const nombreOriginal = nombreCell.dataset.nombreOriginal; // Nombre original guardado en el TD

    if (nuevoNombre === nombreOriginal) {
        // No hay cambio, simplemente deshabilitar edición
        deshabilitarEdicion(id, nombreOriginal);
        return;
    }

    if (nuevoNombre.length === 0) {
        Swal.fire('Error', 'El nombre de la unidad no puede estar vacío.', 'error');
        nombreCell.innerText = nombreOriginal; // Restaurar valor
        return;
    }

    const result = await Swal.fire({
        title: '¿Confirmar cambio?',
        html: `¿Deseas cambiar el nombre de <strong>${nombreOriginal}</strong> a <strong>${nuevoNombre}</strong>?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, guardar',
        cancelButtonText: 'No, cancelar'
    });

    if (result.isConfirmed) {
        // Llama a la API de edición
        const edicionExitosa = await editarUnidad(id, nuevoNombre);

        if (edicionExitosa) {
            cargarUnidades();
            console.log('Unidad editada exitosamente');
            Swal.fire('¡Actualizado!', 'La unidad fue modificada con éxito.', 'success');
        } else {
            // El error se muestra en 'editarUnidad'. Solo restauramos el valor.
            nombreCell.innerText = nombreOriginal;
            deshabilitarEdicion(id, nombreOriginal);
        }
    } else {
        // Si cancela, restaurar el nombre original
        nombreCell.innerText = nombreOriginal;
        deshabilitarEdicion(id, nombreOriginal);
        Swal.fire('Cancelado', 'La modificación fue cancelada.', 'error');
    }
}

// --- 3. DESHABILITAR EDICIÓN ---
function deshabilitarEdicion(id, nombreFinal) {
    const nombreCell = document.getElementById(`nombre-unidad-${id}`);
    const btnGuardar = document.getElementById(`btn-guardar-${id}`);
    const btnLapiz = nombreCell.closest('tr').querySelector('.btn-warning');

    // Restaurar estado normal
    nombreCell.removeAttribute('contenteditable');
    nombreCell.classList.remove('border', 'border-primary', 'p-1');
    nombreCell.dataset.nombreOriginal = nombreFinal; // Actualizar el nombre original

    // Ocultar Guardar, Mostrar Lápiz
    btnGuardar.style.display = 'none';
    btnLapiz.style.display = 'inline-block';
}

// --- 4. FUNCIÓN EDITAR UNIDAD (Modificada para devolver bool) ---
async function editarUnidad(id, nuevoNombre) {
    try {
        const res = await fetch('edit_unidad.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${id}&nombre=${encodeURIComponent(nuevoNombre)}`
        });

        if (!res.ok) {
            Swal.fire('Error de Conexión', `El servidor devolvió un error: ${res.status} ${res.statusText}`, 'error');
            return false;
        }

        const result = await res.json();

        if (result.success) {
            return true; // Éxito
        } else {
            Swal.fire('Error de Guardado', '⚠️ ' + result.message, 'error');
            return false; // Falla
        }
    } catch (error) {
        console.error('Error al intentar editar la unidad:', error);
        Swal.fire('Error Desconocido', 'Hubo un problema al comunicarse con el servidor.', 'error');
        return false; // Falla por error de red/código
    }
}

// --- Agregar nueva unidad ---
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('btnAgregarUnidad');
    if (btn) {
        btn.addEventListener('click', async () => {
            const nombreInput = document.getElementById('nuevaUnidadInput');
            const nombre = nombreInput.value.trim();
            if (!nombre) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Campo vacío',
                    text: 'Por favor ingrese un nombre para la unidad'
                });
                return;
            }

            const res = await fetch('add_unidad.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'nombre=' + encodeURIComponent(nombre)
            });
            const result = await res.json();

            if (result.success) {
                Swal.fire({
                    icon: 'success',
                    title: '¡Unidad agregada!',
                    text: 'La unidad se ha registrado correctamente',
                    timer: 1500,
                    showConfirmButton: false
                });
                cargarUnidades();
                nombreInput.value = '';
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error al insertar',
                    text: result.message || 'No se pudo agregar la unidad'
                });
            }
        });
    }
});

// --- Eliminar unidad ---
async function eliminarUnidad(id) {
    const confirmation = await Swal.fire({
        title: '¿Estás seguro?',
        text: "¡No podrás revertir esto!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33', // Rojo para eliminar
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    });
    if (!confirmation.isConfirmed) {
        return
    }

    try {
        const res = await fetch('delete_unidad.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + id
        });
        const result = await res.json();

        if (result.success) {
            Swal.fire({
                title: '¡Eliminado!',
                text: 'La unidad ha sido eliminada.',
                icon: 'success'
            });
            cargarUnidades(); // Recarga la tabla
        } else {
            Swal.fire({
                title: 'Error al eliminar',
                text: '⚠️ ' + result.message,
                icon: 'error'
            });
        }
    } catch (error) {
        Swal.fire({
            title: 'Error de Conexión',
            text: 'No se pudo conectar con el servidor para eliminar la unidad.',
            icon: 'error'
        });
    }
}

// --- Seleccionar unidad y cerrar modal ---
function seleccionarUnidad(id, nombre) {
    const select = document.getElementById('unidadSelect');
    if (select) {
        let option = select.querySelector(`option[value="${id}"]`);
        if (!option) {
            option = document.createElement('option');
            option.value = id;
            option.textContent = nombre;
            select.appendChild(option);
        }
        select.value = id;
    }
    cerrarModalUnidades();
}
