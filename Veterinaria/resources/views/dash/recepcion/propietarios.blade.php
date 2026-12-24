@extends('dash.recepcion')
@section('page-title', 'Propietarios')
@push('styles')
  <link rel="stylesheet" href="{{ asset('css/recepcion/propietarios.css') }}?v={{ filemtime(public_path('css/recepcion/propietarios.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/recepcion/form-validation.css') }}?v={{ filemtime(public_path('css/recepcion/form-validation.css')) }}">
@endpush
@section('content')
<section id="mod-propietarios" class="module active">
  <x-encabezado titulo="Gestión de Propietarios" texto="Clientes de la clínica, sus datos de contacto y su estado.">
    <button type="button" class="btn-primary" id="btn-nuevo-propietario"><x-icono n="add_circle" /> Nuevo Propietario</button>
    <button type="button" class="btn-outline" onclick="window.location.href='{{ route('propietarios.exportar') }}'"><x-icono n="download" /> Exportar</button>
  </x-encabezado>

  <div class="stats-grid">
    <x-indicador titulo="Propietarios" icono="group" :valor="$propietarios->count()" />
    <x-indicador titulo="Activos" icono="check_circle" :valor="$propietarios->where('estado', 1)->count()" />
    <x-indicador titulo="Nuevos este mes" icono="person_add" tono="azul" :valor="$propietarios->filter(fn ($p) => $p->fecha_registro && \Carbon\Carbon::parse($p->fecha_registro)->isCurrentMonth())->count()" />
  </div>

  
  <div class="filters-bar">
    <div class="search-filter">
      <input type="text" placeholder="Buscar propietario o mascota..." class="search-input" id="search-propietarios">
    </div>
    <div class="filter-actions">
      <select class="filter-select" id="filter-estado-propietarios">
        <option value="">Todos los estados</option>
        <option value="1">Activo</option>
        <option value="0">Inactivo</option>
      </select>
    </div>
  </div>
  
  <div class="table-container">
    <table class="data-table">
      <thead>
        <tr>
          <th>Propietario</th>
          <th>Teléfono</th>
          <th>Email</th>
          <th>Dirección</th>
          <th>Estado</th>
          <th>Fecha Registro</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody id="tabla-propietarios">
        @forelse($propietarios as $propietario)
        <tr>
          <td>
            <div style="display: flex; align-items: center; gap: 12px;">
              <div class="user-avatar">
                {{ substr($propietario->nombre, 0, 2) }}
              </div>
              <div>
                <div style="font-weight: 600;">{{ $propietario->nombre }}</div>
                <div style="font-size: 12px; color: #64748b;">ID: PRO{{ str_pad($propietario->id_propietario, 3, '0', STR_PAD_LEFT) }}</div>
              </div>
            </div>
          </td>
          <td>{{ $propietario->telefono ?? 'N/A' }}</td>
          <td>{{ $propietario->correo_electronico ?? 'N/A' }}</td>
          <td>{{ $propietario->direccion ?? 'N/A' }}</td>
          <td>
            <span class="status-badge {{ $propietario->estado ? 'status-active' : 'status-inactive' }}">
              {{ $propietario->estado ? 'Activo' : 'Inactivo' }}
            </span>
          </td>
          <td>{{ $propietario->fecha_registro ? \Carbon\Carbon::parse($propietario->fecha_registro)->format('d M Y') : 'N/A' }}</td>
          <td>
            <div style="display: flex; gap: 8px;">
              <button class="btn-outline" onclick="verPropietario({{ $propietario->id_propietario }})">Ver</button>
              <button class="btn-secondary" onclick="editarPropietario({{ $propietario->id_propietario }})">Editar</button>
            </div>
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="7" style="text-align: center; padding: 20px;">
            No hay propietarios registrados
          </td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <!-- Modal para nuevo/editar propietario -->
  <div id="modal-propietario" class="modal" style="display: none;">
    <div class="modal-content">
      <div class="modal-header">
        <h3 id="modal-propietario-titulo">Nuevo Propietario</h3>
        <button class="modal-close" onclick="cerrarModalPropietario()">&times;</button>
      </div>
      <div class="modal-body">
        <form id="form-propietario" method="POST" action="{{ route('propietarios.store') }}" novalidate>
          @csrf
          <input type="hidden" id="propietario-id" name="id_propietario">
          <div class="form-row">
            <div class="form-group">
              <label for="propietario-nombre">Nombre completo *</label>
              <input
                type="text"
                id="propietario-nombre"
                name="nombre"
                class="form-control"
                minlength="2"
                maxlength="30"
                pattern="^[A-Za-zÁÉÍÓÚáéíóúÑñÜü][A-Za-zÁÉÍÓÚáéíóúÑñÜü\s]{1,29}$"
                title="Solo letras y espacios (mín. 2 caracteres, máx. 30)."
                placeholder="Ej: María Rodríguez"
                required>
              <small class="field-hint">Solo letras y espacios.</small>
              <small class="field-error" id="error-propietario-nombre"></small>
            </div>
            <div class="form-group">
              <label for="propietario-telefono">Teléfono *</label>
              <input
                type="tel"
                id="propietario-telefono"
                name="telefono"
                class="form-control"
                inputmode="numeric"
                maxlength="10"
                minlength="10"
                pattern="^[0-9]{10}$"
                title="10 dígitos numéricos."
                placeholder="5512345678"
                required>
              <small class="field-hint">Exactamente 10 dígitos.</small>
              <small class="field-error" id="error-propietario-telefono"></small>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="propietario-email">Correo electrónico *</label>
              <input
                type="email"
                id="propietario-email"
                name="correo_electronico"
                class="form-control"
                maxlength="255"
                inputmode="email"
                autocomplete="email"
                placeholder="nombre@correo.com"
                required>
              <small class="field-hint">Formato de correo electrónico válido.</small>
              <small class="field-error" id="error-propietario-email"></small>
            </div>
            <div class="form-group">
              <label for="propietario-direccion">Dirección *</label>
              <textarea
                id="propietario-direccion"
                name="direccion"
                class="form-control"
                rows="2"
                minlength="10"
                maxlength="255"
                title="Mínimo 10 caracteres."
                placeholder="Calle, número, colonia, ciudad..."
                required></textarea>
              <small class="field-hint">Mínimo 10 caracteres.</small>
              <small class="field-error" id="error-propietario-direccion"></small>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="propietario-fecha">Fecha Registro</label>
                <input
        type="text"
        id="propietario-fecha"
        class="form-control"
        readonly>
            </div>
            <div class="form-group">
              <label for="propietario-estado">Estado</label>
              <select id="propietario-estado" name="estado" class="form-control" disabled>
                <option value="1">Activo</option>
                <option value="0">Inactivo</option>
              </select>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
          <button type="button"
              class="btn-danger"
                  id="btn-eliminar-propietario"
                  style="display: none;"
                  onclick="eliminarPropietario(document.getElementById('propietario-id').value)">
            Eliminar
          </button>
          <button type="button" class="btn-secondary" onclick="cerrarModalPropietario()">Cancelar</button>
          <button type="button" class="btn-primary" onclick="guardarPropietario()">Guardar Propietario</button>
      </div>
    </div>
  </div>


  
  <!-- Modal para ver  propietario -->
  <div id="modal-ver-propietario" class="modal" style="display:none;">
    <div class="modal-content">

        <div class="modal-header">
            <h3>Detalle del Propietario</h3>
            <button class="modal-close" onclick="cerrarModalVerPropietario()">
                &times;
            </button>
        </div>

        <div class="modal-body">

<div class="form-row">
    <div class="form-group">
        <label>Nombre</label>
        <input type="text" id="ver-nombre" class="form-control campo-solo-lectura" readonly>
    </div>

    <div class="form-group">
        <label>Teléfono</label>
        <input type="text" id="ver-telefono" class="form-control campo-solo-lectura" readonly>
    </div>
</div>

<div class="form-row">
    <div class="form-group">
        <label>Correo</label>
        <input type="text" id="ver-correo" class="form-control campo-solo-lectura" readonly>
    </div>

    <div class="form-group">
        <label>Fecha Registro</label>
        <input type="text" id="ver-fecha" class="form-control campo-solo-lectura" readonly>
    </div>
</div>

<div class="form-group">
    <label>Dirección</label>
    <textarea
        id="ver-direccion"
        class="form-control campo-solo-lectura"
        rows="2"
        readonly></textarea>
</div>

            <h4 class="section-title" style="margin-top: 1.25rem">Mascotas Registradas</h4>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Especie</th>
                        <th>Citas</th>
                    </tr>
                </thead>

                <tbody id="tabla-mascotas-propietario">
                </tbody>
            </table>

        </div>

        <div class="modal-footer">
            <button class="btn-secondary"
                    onclick="cerrarModalVerPropietario()">
                Cerrar
            </button>
        </div>

    </div>
</div>
</section>

<script src="{{ asset('js/recepcion/form-validation.js') }}?v={{ filemtime(public_path('js/recepcion/form-validation.js')) }}"></script>
<script src="{{ asset('js/recepcion/propietarios.js') }}?v={{ filemtime(public_path('js/recepcion/propietarios.js')) }}"></script>
@endsection