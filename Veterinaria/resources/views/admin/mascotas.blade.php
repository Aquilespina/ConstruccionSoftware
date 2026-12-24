        <!-- Mascotas Module -->
        <section id="mod-mascotas" class="module">
  <x-encabezado titulo="Gestión de Mascotas" texto="Todas las mascotas y la persona que registró cada una.">
    <button type="button" class="btn-primary" id="nuevaMascota"><x-icono n="add_circle" /> Nueva Mascota</button>
    <a class="btn-outline" data-reporte="mascotas" href="#"><x-icono n="download" /> Exportar</a>
  </x-encabezado>

  <div class="stats-grid">
    <x-indicador titulo="Mascotas" icono="pets" id="mascotasTotal" />
    <x-indicador titulo="Activas" icono="check_circle" id="mascotasActivas" />
    <x-indicador titulo="Nuevas este mes" icono="add_circle" tono="azul" id="mascotasNuevas" />
  </div>

          <form id="mascotaForm" class="form-section" hidden>
            <h3 class="form-section-title" id="mascotaTitulo">Nueva Mascota</h3>
            <div class="form-row">
              <div class="form-group"><label for="mascNombre">Nombre *</label>
                <input type="text" id="mascNombre" name="nombre" class="form-control" minlength="2" maxlength="50" required></div>
              <div class="form-group"><label for="mascPropietario">Propietario *</label>
                <select id="mascPropietario" name="id_propietario" class="form-control" required></select></div>
            </div>
            <div class="form-row">
              <div class="form-group"><label for="mascEspecie">Especie *</label>
                <select id="mascEspecie" name="especie" class="form-control" required>
                  <option value="">Seleccionar especie</option>
                  @foreach (\App\Http\Controllers\Mascota\MascotaController::ESPECIES as $especie)
                    <option value="{{ $especie }}">{{ ucfirst($especie) }}</option>
                  @endforeach
                </select></div>
              <div class="form-group"><label for="mascRaza">Raza *</label>
                <input type="text" id="mascRaza" name="raza" class="form-control" minlength="2" maxlength="50" required></div>
              <div class="form-group"><label for="mascSexo">Sexo</label>
                <select id="mascSexo" name="sexo" class="form-control"><option value="">Sin especificar</option><option value="macho">Macho</option><option value="hembra">Hembra</option></select></div>
            </div>
            <div class="form-row">
              <div class="form-group"><label for="mascEdad">Edad (años)</label>
                <input type="number" id="mascEdad" name="edad" class="form-control" min="0" max="50" step="1"></div>
              <div class="form-group"><label for="mascPeso">Peso (kg)</label>
                <input type="number" id="mascPeso" name="peso" class="form-control" min="0" max="100" step="0.01"></div>
              <div class="form-group"><label for="mascEstado">Estado *</label>
                <select id="mascEstado" name="estado" class="form-control" required><option value="activo">Activa</option><option value="inactivo">Inactiva</option></select></div>
            </div>
            <div class="form-group"><label for="mascHistorial">Historial médico</label>
              <textarea id="mascHistorial" name="historial_medico" class="form-control" rows="3" maxlength="2000"></textarea></div>
            <div class="form-actions">
              <button type="submit" class="btn-primary">Guardar</button>
              <button type="button" class="btn-secondary" data-ocultar="mascotaForm">Cancelar</button>
            </div>
          </form>
          <div id="mascotaDetalle" class="form-section" hidden>
            <h3 class="form-section-title" id="detalleTitulo"></h3>
            <dl id="detalleDatos" class="detalle"></dl>
            <div class="form-actions">
              <button type="button" class="btn-secondary" id="cerrarDetalle">Cerrar</button>
            </div>
          </div>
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
