<!-- Modal de mantenimiento de Solicitantes (Bootstrap) -->
<div class="modal fade" id="modalSolicitantes" tabindex="-1" aria-labelledby="modalSolicitantesLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <!-- Modal Header -->
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title" id="modalSolicitantesLabel">
          <i class="bi bi-people-fill"></i> 👥 Mantenimiento de Solicitantes
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      
      <!-- Modal Body -->
      <div class="modal-body">
        <!-- Formulario para agregar nuevo solicitante -->
        <div class="card mb-4 shadow-sm">
          <div class="card-header bg-light">
            <h6 class="mb-0">➕ Agregar Nuevo Solicitante</h6>
          </div>
          <div class="card-body">
            <div class="row g-2">
              <div class="col-md-5">
                <input type="text" id="nuevoSolicitanteNombre" class="form-control" placeholder="Nombre completo...">
              </div>
              <div class="col-md-5">
                <input type="email" id="nuevoSolicitanteCorreo" class="form-control" placeholder="Correo electrónico...">
              </div>
              <div class="col-md-2">
                <button class="btn btn-success w-100" type="button" id="btnAgregarSolicitante">
                  Agregar
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Tabla de solicitantes existentes -->
        <div class="card shadow-sm">
          <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h6 class="mb-0">📋 Solicitantes Registrados</h6>
            <small class="text-muted" id="contadorSolicitantes"></small>
          </div>
          <div class="card-body p-3">
            <!-- Barra de búsqueda -->
            <div class="mb-3">
              <div class="input-group">
                <span class="input-group-text bg-white">🔍</span>
                <input type="text" 
                       id="buscarSolicitanteInput" 
                       class="form-control" 
                       placeholder="Buscar por nombre o correo..."
                       autocomplete="off">
                <button class="btn btn-outline-secondary" type="button" id="limpiarBusquedaSolicitante">
                  ✖️
                </button>
              </div>
            </div>
            
            <!-- Tabla responsive -->
            <div class="table-responsive">
              <table class="table table-hover table-striped mb-0" id="tablaSolicitantes">
                <thead class="table-dark">
                  <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Correo</th>
                    <th class="text-center">Acciones</th>
                  </tr>
                </thead>
                <tbody>
                  <!-- Se llenará dinámicamente -->
                </tbody>
              </table>
            </div>

            <!-- Paginación -->
            <nav aria-label="Page navigation" class="mt-3">
              <ul class="pagination justify-content-center mb-0" id="paginacionSolicitantes">
                <!-- Se llenará dinámicamente -->
              </ul>
            </nav>
          </div>
        </div>
      </div>
      
      <!-- Modal Footer -->
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>
