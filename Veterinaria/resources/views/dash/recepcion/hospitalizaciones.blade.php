@extends('dash.recepcion')
@section('page-title', 'Hospitalizaciones')
@section('content')
<section id="mod-hospitalizaciones" class="module active">

  <x-encabezado titulo="Gestión de Hospitalizaciones" texto="Seguimiento de pacientes internados, aviso a propietarios y registro de altas.">
    <button type="button" class="btn-primary" id="btn-nueva-hospitalizacion"><x-icono n="add_circle" /> Registrar Ingreso</button>
    <a href="{{ route('hospitalizaciones.reporte-diario') }}" class="btn-outline"><x-icono n="content_paste" /> Reporte Diario</a>
  </x-encabezado>

  <div class="stats-grid">
    <x-indicador titulo="Internados" icono="local_hospital" tono="rojo" :valor="$stats['internados']" nota="Pacientes activos" />
    <x-indicador titulo="En tratamiento" icono="healing" tono="ambar" :valor="$stats['tratamiento']" nota="En observación" />
    <x-indicador titulo="Altas este mes" icono="check_circle" :valor="$stats['alta_mes']" :nota="ucfirst(now()->locale('es')->translatedFormat('F Y'))" />
    <x-indicador titulo="Total registradas" icono="history" tono="azul" :valor="$stats['total']" nota="Histórico clínico" />
  </div>

    {{-- Filtros --}}
    <div class="filters-bar">
        <div class="search-filter">
            <div class="search-wrapper">
                <input type="text" placeholder="Buscar mascota, propietario..." class="search-input" id="search-hospitalizaciones">
            </div>
        </div>
        <div class="filter-actions">
            <select class="filter-select" id="filter-estado-hospitalizacion">
                <option value="">Todos los estados</option>
                <option value="Internado">Internado</option>
                <option value="Tratamiento">Tratamiento</option>
                <option value="Alta">Alta</option>
            </select>
        </div>
    </div>
    <div class="table-container">
      <table class="data-table" id="tabla-hospitalizaciones">
        <thead><tr><th>Folio</th><th>Paciente</th><th>Propietario</th><th>Ingreso</th><th>Egreso</th><th>Estado</th><th>Acciones</th></tr></thead>
        <tbody>
          @foreach ($hospitalizaciones as $hosp)
            <tr data-estado="{{ $hosp->estado }}">
              <td class="dato">#{{ $hosp->id_hospitalizacion }}</td>
              <td><span class="dato">{{ $hosp->mascota_nombre }}</span><br><small>{{ $hosp->especie }}</small></td>
              <td>{{ $hosp->propietario_nombre }}</td>
              <td>{{ $hosp->fecha_ingreso ? \Carbon\Carbon::parse($hosp->fecha_ingreso)->format('d/m/Y H:i') : '—' }}</td>
              <td>{{ $hosp->fecha_egreso ? \Carbon\Carbon::parse($hosp->fecha_egreso)->format('d/m/Y H:i') : '—' }}</td>
              <td><span class="status-badge status-{{ strtolower($hosp->estado) }}">{{ $hosp->estado }}</span></td>
              <td>
                <div class="acciones">
                  @if ($hosp->estado !== 'Alta')
                    <button type="button" class="btn-primary" onclick="editarHospitalizacion({{ $hosp->id_hospitalizacion }}, 'Alta')">Dar alta</button>
                    <button type="button" class="btn-secondary" onclick="editarHospitalizacion({{ $hosp->id_hospitalizacion }})">Editar</button>
                  @endif
                  <a class="btn-outline" href="{{ route('hospitalizaciones.show', $hosp->id_hospitalizacion) }}">Ver</a>
                </div>
              </td>
            </tr>
          @endforeach
          <tr id="hosp-sin-resultados" @if ($hospitalizaciones->isNotEmpty()) style="display:none;" @endif>
            <td colspan="7" class="empty-state">{{ $hospitalizaciones->isEmpty() ? 'Aún no hay hospitalizaciones. Usa «Registrar Ingreso» para crear la primera.' : 'No hay hospitalizaciones que coincidan con los filtros.' }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    {{-- ── Modal: Nueva Hospitalización ─────────────────────────────── --}}
    <div id="modal-hospitalizacion" class="modal">
        <div class="modal-overlay" onclick="cerrarModalHospitalizacion()"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3>Registrar Ingreso</h3>
                <button class="modal-close" onclick="cerrarModalHospitalizacion()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="form-hospitalizacion" action="{{ route('hospitalizaciones.store') }}" method="POST">
                    @csrf
                    <div class="form-row">
                        <div class="form-group">
                            <label for="hospitalizacion-mascota">Mascota *</label>
                            <select id="hospitalizacion-mascota" name="id_mascota" class="form-control" required>
                                <option value="">Seleccionar mascota</option>
                                @forelse($mascotas as $mascota)
                                    <option value="{{ $mascota['id'] }}"
                                            data-especie="{{ $mascota['especie'] }}">
                                        {{ $mascota['display_name'] }}
                                    </option>
                                @empty
                                    <option value="" disabled>No hay mascotas registradas</option>
                                @endforelse
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="hospitalizacion-estado">Estado *</label>
                            <select id="hospitalizacion-estado" name="estado" class="form-control" required>
                                <option value="Internado" selected>Internado</option>
                                <option value="Tratamiento">Tratamiento</option>
                                <option value="Alta">Alta</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="hospitalizacion-fecha-ingreso">Fecha de Ingreso *</label>
                        <input type="datetime-local" id="hospitalizacion-fecha-ingreso"
                               name="fecha_ingreso" class="form-control"
                               
                               title="La fecha se registra automáticamente con el momento actual"
                               readonly required>
                        <small class="form-text text-muted">Se registra automáticamente con la fecha y hora actuales.</small>
                    </div>
                    <div class="form-group">
                        <label for="hospitalizacion-observaciones">Observaciones *</label>
                        <textarea id="hospitalizacion-observaciones" name="observaciones"
                                  class="form-control" rows="4"
                                  maxlength="1000"
                                  placeholder="Motivo de la hospitalización, tratamiento requerido, observaciones médicas..."
                                  required></textarea>
                        <small class="form-text text-muted">Campo obligatorio. Máximo 1000 caracteres.</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="cerrarModalHospitalizacion()">Cancelar</button>
                <button type="button" class="btn-primary" onclick="guardarHospitalizacion()">Registrar Ingreso</button>
            </div>
        </div>
    </div>

    @include('hospitalizaciones.partials.editar')
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/recepcion/hospitalizaciones.js') }}?v={{ filemtime(public_path('js/recepcion/hospitalizaciones.js')) }}"></script>
@endpush
