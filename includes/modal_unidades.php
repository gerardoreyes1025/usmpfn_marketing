<!-- Modal de mantenimiento de Unidades (Bootstrap) -->
<div class="modal fade" id="modalUnidades" tabindex="-1" aria-labelledby="modalUnidadesLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <!-- Modal Header -->
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="modalUnidadesLabel">
          <i class="bi bi-folder2-open"></i> 🗂️ Mantenimiento de Unidades
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      
      <!-- Modal Body -->
      <div class="modal-body">
        <!-- Formulario para agregar nueva unidad -->
        <div class="card mb-4 shadow-sm">
          <div class="card-header bg-light">
            <h6 class="mb-0">➕ Agregar Nueva Unidad</h6>
          </div>
          <div class="card-body">
            <div class="input-group">
              <input type="text" id="nuevaUnidadInput" class="form-control" placeholder="Nombre de la nueva unidad..." aria-label="Nueva unidad">
              <button class="btn btn-success" type="button" id="btnAgregarUnidad">
                <i class="bi bi-plus-circle"></i> Agregar
              </button>
            </div>
          </div>
        </div>

        <!-- Tabla de unidades existentes -->
        <div class="card shadow-sm">
          <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h6 class="mb-0">📋 Unidades Registradas</h6>
            <small class="text-muted" id="contadorUnidades"></small>
          </div>
          <div class="card-body p-3">
            <!-- Barra de búsqueda -->
            <div class="mb-3">
              <div class="input-group">
                <span class="input-group-text bg-white">
                  <i class="bi bi-search"></i> 🔍
                </span>
                <input type="text" 
                       id="buscarUnidadInput" 
                       class="form-control" 
                       placeholder="Buscar unidad por ID o nombre..."
                       autocomplete="off">
                <button class="btn btn-outline-secondary" type="button" id="limpiarBusqueda" title="Limpiar búsqueda">
                  ✖️
                </button>
              </div>
              <small class="text-muted">Escribe para filtrar las unidades en tiempo real</small>
            </div>
            
            <!-- Tabla responsive -->
            <div class="table-responsive">
              <table class="table table-hover table-striped mb-0" id="tablaUnidades">
                <thead class="table-dark">
                  <tr>
                    <th style="width: 80px;">ID</th>
                    <th>Nombre</th>
                    <th style="width: 200px;" class="text-center">Acciones</th>
                  </tr>
                </thead>
                <tbody>
                  <!-- Se llenará dinámicamente -->
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      
      <!-- Modal Footer -->
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
          <i class="bi bi-x-circle"></i> Cerrar
        </button>
      </div>
    </div>
  </div>
</div>
