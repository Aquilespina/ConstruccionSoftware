@extends('dash.recepcion')
@section('page-title', 'Mascotas')
@push('styles')
  <link rel="stylesheet" href="{{ asset('css/recepcion/entity-detail.css') }}?v={{ filemtime(public_path('css/recepcion/entity-detail.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/recepcion/form-validation.css') }}?v={{ filemtime(public_path('css/recepcion/form-validation.css')) }}">
@endpush
@section('content')
<section id="mod-mascotas" class="module active">
  <x-encabezado titulo="Gestión de Mascotas" texto="Pacientes registrados y su propietario.">
    <button type="button" class="btn-primary" id="btn-nueva-mascota"><x-icono n="add_circle" /> Nueva Mascota</button>
    <button type="button" class="btn-outline" id="btn-exportar-mascotas"><x-icono n="download" /> Exportar</button>
  </x-encabezado>

  <div class="stats-grid">
    <x-indicador titulo="Mascotas" icono="pets" :valor="$mascotas->count()" />
    <x-indicador titulo="Activas" icono="check_circle" :valor="$mascotas->where('estado', 'activo')->count()" />
    <x-indicador titulo="Especies" icono="sound_detection_dog_barking" tono="ambar" :valor="$mascotas->pluck('especie')->filter()->map(fn ($e) => mb_strtolower($e))->unique()->count()" />
  </div>

  
  <div class="filters-bar">
    <div class="search-filter">
      <input type="text" placeholder="Buscar mascota..." class="search-input" id="search-mascotas" value="{{ $search ?? '' }}">
    </div>
    <div class="filter-actions">
      <select class="filter-select" id="filter-especie">
        <option value="">Todas las especies</option>
        @foreach ($especies ?? [] as $esp)
          <option value="{{ $esp }}">{{ ucfirst($esp) }}</option>
        @endforeach
      </select>
      <select class="filter-select" id="filter-estado-mascota">
        <option value="">Todos los estados</option>
        <option value="activo">Activo</option>
        <option value="inactivo">Inactivo</option>
      </select>
    </div>
  </div>
  
  <div class="table-container">
    <table class="data-table">
      <thead>
        <tr>
          <th>Mascota</th>
          <th>Especie</th>
          <th>Raza</th>
          <th>Propietario</th>
          <th>Edad</th>
          <th>Última Visita</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody id="tabla-mascotas">
        @forelse ($mascotas ?? [] as $mascota)
        <tr
          data-especie="{{ strtolower($mascota->especie ?? '') }}"
          data-estado="{{ strtolower((string) ($mascota->estado ?? ($mascota->color ?? ''))) }}"
          data-nombre="{{ strtolower($mascota->nombre ?? '') }}">
          <td>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
              <div class="pet-avatar"><x-icono :n="\App\Support\Iconos::especie($mascota->especie)" /></div>
              <div>
                <div style="font-weight: 600;">{{ $mascota->nombre ?? '-' }}</div>
                <div style="font-size: 0.75rem; color: var(--gray-500);">ID: {{ $mascota->id_mascota ?? '' }}</div>
              </div>
            </div>
          </td>
          <td>{{ $mascota->especie ?? '-' }}</td>
          <td>{{ $mascota->raza ?? '-' }}</td>
          <td>{{ optional($mascota->propietario)->nombre ?? '-' }}</td>
          <td>{{ $mascota->edad ?? '-' }}</td>
          <td>{{ $mascota->ultima_visita ? \Carbon\Carbon::parse($mascota->ultima_visita)->format('d/m/Y') : '—' }}</td>
          <td>
            <div style="display: flex; gap: 0.5rem;">
              <button class="btn-outline" onclick="verMascota('{{ $mascota->id_mascota }}')">Ver</button>
              <button class="btn-secondary" onclick="editarMascota('{{ $mascota->id_mascota }}')">Editar</button>
            </div>
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="7" style="text-align:center; padding:1.5rem; color:var(--gray-600);">No hay mascotas registradas.</td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <!-- Modal para nueva/editar mascota -->
  <div id="modal-mascota" class="modal" style="display: none;">
    <div class="modal-content">
      <div class="modal-header">
        <h3 id="modal-mascota-titulo">Nueva Mascota</h3>
        <button class="modal-close" onclick="cerrarModalMascota()">&times;</button>
      </div>
      <div class="modal-body">
        <form id="form-mascota" novalidate>
          @csrf
          <div class="form-row">
            <div class="form-group">
              <label for="mascota-nombre">Nombre *</label>
              <input
                type="text"
                id="mascota-nombre"
                name="nombre"
                class="form-control"
                minlength="2"
                maxlength="50"
                pattern="^[A-Za-zÁÉÍÓÚáéíóúÑñÜü0-9][A-Za-zÁÉÍÓÚáéíóúÑñÜü0-9\s\.\-]{1,49}$"
                title="Letras, números, espacios, puntos y guiones (mín. 2 caracteres)."
                placeholder="Ej: Firulais"
                required>
              <small class="field-error" id="error-mascota-nombre"></small>
            </div>
            <div class="form-group">
              <label for="mascota-especie">Especie *</label>
              <select id="mascota-especie" name="especie" class="form-control" required>
                <option value="">Seleccionar especie</option>
                @foreach ($especies ?? [] as $esp)
                  <option value="{{ $esp }}">{{ ucfirst($esp) }}</option>
                @endforeach
              </select>
              <small class="field-error" id="error-mascota-especie"></small>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="mascota-raza">Raza *</label>
              <input
                type="text"
                id="mascota-raza"
                name="raza"
                class="form-control"
                minlength="2"
                maxlength="50"
                pattern="^[A-Za-zÁÉÍÓÚáéíóúÑñÜü][A-Za-zÁÉÍÓÚáéíóúÑñÜü\s\-]{1,49}$"
                title="Solo letras, espacios y guiones (mín. 2 caracteres)."
                placeholder="Ej: Labrador"
                required>
              <small class="field-error" id="error-mascota-raza"></small>
            </div>
            <div class="form-group">
              <label for="mascota-propietario">Propietario *</label>
              <select id="mascota-propietario" name="propietario_id" class="form-control" required>
                <option value="">Seleccionar propietario</option>
              </select>
              <small class="field-error" id="error-mascota-propietario"></small>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="mascota-edad">Edad (años)</label>
              <input
                type="number"
                id="mascota-edad"
                name="edad"
                class="form-control"
                min="0"
                max="50"
                step="1"
                placeholder="Ej: 3">
              <small class="field-hint">Opcional. Máximo 50 años.</small>
              <small class="field-error" id="error-mascota-edad"></small>
            </div>
            <div class="form-group">
              <label for="mascota-peso">Peso (kg)</label>
              <input
                type="number"
                id="mascota-peso"
                name="peso"
                class="form-control"
                step="0.1"
                min="0"
                max="100"
                placeholder="Ej: 12.5">
              <small class="field-hint">Opcional. Entre 0 y 100 kg.</small>
              <small class="field-error" id="error-mascota-peso"></small>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="mascota-sexo">Sexo</label>
              <select id="mascota-sexo" name="sexo" class="form-control">
                <option value="">Seleccionar</option>
                <option value="macho">Macho</option>
                <option value="hembra">Hembra</option>
              </select>
              <small class="field-error" id="error-mascota-sexo"></small>
            </div>
            <div class="form-group">
              <label for="mascota-estado">Estado *</label>
              <select id="mascota-estado" name="estado" class="form-control" required>
                <option value="1">Activo</option>
                <option value="0">Inactivo</option>
              </select>
              <small class="field-error" id="error-mascota-estado"></small>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-danger" id="btn-eliminar-mascota" style="display: none;" onclick="eliminarMascota(document.getElementById('form-mascota').dataset.mascotaId)">Eliminar</button>
        <button type="button" class="btn-secondary" onclick="cerrarModalMascota()">Cancelar</button>
        <button type="button" class="btn-primary" onclick="guardarMascota()">Guardar Mascota</button>
      </div>
    </div>
  </div>

  <!-- Modal de detalle de mascota -->
  <div id="modal-ver-mascota" class="modal" style="display: none;">
    <div class="modal-content modal-detail-content">
      <div class="modal-header">
        <div>
          <h3 id="ver-mascota-nombre">Detalle de Mascota</h3>
          <p id="ver-mascota-id" class="detail-subtitle">ID: -</p>
        </div>
        <button class="modal-close" onclick="cerrarModalVerMascota()">&times;</button>
      </div>
      <div class="modal-body">
        <div class="detail-hero">
          <div class="detail-avatar"><x-icono n="pets" id="ver-mascota-avatar" /></div>
          <div class="detail-summary">
            <div class="detail-badges">
              <span class="detail-badge" id="ver-mascota-especie">Especie: -</span>
              <span class="detail-badge" id="ver-mascota-estado">Estado: -</span>
            </div>
            <p class="detail-text" id="ver-mascota-raza">Raza: -</p>
            <p class="detail-text" id="ver-mascota-propietario">Propietario: -</p>
          </div>
        </div>

        <div class="detail-grid">
          <div class="detail-card">
            <span class="detail-label">Sexo</span>
            <strong class="detail-value" id="ver-mascota-sexo">-</strong>
          </div>
          <div class="detail-card">
            <span class="detail-label">Edad</span>
            <strong class="detail-value" id="ver-mascota-edad">-</strong>
          </div>
          <div class="detail-card">
            <span class="detail-label">Peso</span>
            <strong class="detail-value" id="ver-mascota-peso">-</strong>
          </div>
          <div class="detail-card">
            <span class="detail-label">Última visita</span>
            <strong class="detail-value" id="ver-mascota-ultima-visita">-</strong>
          </div>
          <div class="detail-card">
            <span class="detail-label">Creada</span>
            <strong class="detail-value" id="ver-mascota-created-at">-</strong>
          </div>
          <div class="detail-card">
            <span class="detail-label">Registrada por</span>
            <strong class="detail-value" id="ver-mascota-registrada-por">-</strong>
          </div>
        </div>

        <div class="detail-section">
          <h4>Resumen clínico</h4>
          <p id="ver-mascota-historial" class="detail-text detail-panel">Sin historial médico registrado.</p>
        </div>

        <div class="detail-section detail-stats">
          <div>
            <span class="detail-label">Total de citas</span>
            <strong class="detail-value" id="ver-mascota-total-citas">0</strong>
          </div>
        </div>
      </div>
      <div class="modal-footer modal-footer-detail">
        <button type="button" class="btn-secondary" onclick="cerrarModalVerMascota()">Cerrar</button>
        <button type="button" class="btn-primary" onclick="editarMascotaDesdeDetalle()">Editar Mascota</button>
      </div>
    </div>
  </div>
</section>

@php $especiesJs = $especies ?? ['perro', 'gato', 'ave', 'roedor', 'reptil']; @endphp
<script>
  window.ESPECIES_DISPONIBLES = @json($especiesJs);
</script>
<script src="{{ asset('js/recepcion/form-validation.js') }}?v={{ filemtime(public_path('js/recepcion/form-validation.js')) }}"></script>
<script src="{{ asset('js/recepcion/mascotas.js') }}?v={{ filemtime(public_path('js/recepcion/mascotas.js')) }}"></script>

<script>
  // Exportar mascotas a Excel
  document.getElementById('btn-exportar-mascotas').addEventListener('click', function() {
    const searchInput = document.getElementById('search-mascotas').value;
    const especieFilter = document.getElementById('filter-especie').value;
    const estadoFilter = document.getElementById('filter-estado-mascota').value;

    let url = '{{ route('mascotas.export') }}';
    const params = new URLSearchParams();
    
    if (searchInput) params.append('q', searchInput);
    if (especieFilter) params.append('especie', especieFilter);
    if (estadoFilter) params.append('estado', estadoFilter);

    if (params.toString()) {
      url += '?' + params.toString();
    }

    window.location.href = url;
  });
</script>

@endsection