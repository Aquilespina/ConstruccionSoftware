        <!-- Mascotas Module -->
        <section id="mod-mascotas" class="module">
          <div class="module-header">
            <h2 class="module-title">Gestión de Mascotas</h2>
            <div class="module-actions">
              <a class="btn-primary" href="{{ route('mascotas.index') }}">Registrar o editar mascotas</a>
              <a class="btn-outline" data-reporte="mascotas" href="#">Exportar</a>
            </div>
          </div>
          <div class="mensajes"></div>
          <div class="filtros">
            <input type="search" id="mascotasTexto" class="form-control" placeholder="Buscar por mascota, raza o propietario..." aria-label="Buscar mascotas">
            <select id="mascotasPersona" class="form-control" aria-label="Filtrar por quien registró">
              <option value="">Registradas por cualquier persona</option>
            </select>
          </div>
          <div class="table-container">
            <table class="data-table">
              <thead>
                <tr><th>Mascota</th><th>Especie</th><th>Raza</th><th>Propietario</th><th>Registrada por</th><th>Fecha de registro</th><th>Estado</th><th>Acciones</th></tr>
              </thead>
              <tbody id="mascotasTabla"></tbody>
            </table>
          </div>
        </section>
