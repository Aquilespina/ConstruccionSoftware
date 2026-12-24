@extends('dash.recepcion')
@section('page-title', 'Historial Médico')
@section('content')
<section id="mod-expedientes" class="module active">
  <x-encabezado titulo="Expedientes Clínicos" texto="Consulta rápida del historial de visitas, recetas y hospitalizaciones por paciente." />

  <div class="stats-grid">
    <x-indicador titulo="Expedientes" icono="clinical_notes" :valor="$indicadores['expedientes']" />
    <x-indicador titulo="Pacientes activos" icono="pets" :valor="$indicadores['activos']" />
    <x-indicador titulo="Consultas atendidas" icono="medical_services" tono="azul" :valor="$indicadores['consultas']" />
  </div>

  <div class="filters-bar">
    <div class="search-filter">
      <input type="text" placeholder="Buscar mascota o propietario..." class="search-input" id="search-mascotas" aria-label="Buscar">
    </div>
    <div class="filter-actions">
      <select class="filter-select" id="filter-especie" aria-label="Especie">
        <option value="">Todas las especies</option>
        @foreach ($mascotas->pluck('especie')->filter()->map(fn ($e) => mb_strtolower($e))->unique()->sort() as $especie)
          <option value="{{ $especie }}">{{ ucfirst($especie) }}</option>
        @endforeach
      </select>
      <select class="filter-select" id="filter-estado" aria-label="Estado">
        <option value="">Todos los estados</option>
        <option value="activo">Activo</option>
        <option value="inactivo">Inactivo</option>
      </select>
    </div>
  </div>

  <div class="mascotas-grid" id="mascotas-container">
    @forelse ($mascotas as $mascota)
      <article class="mascota-card"
           data-name="{{ mb_strtolower($mascota->nombre ?? '') }}"
           data-owner="{{ mb_strtolower($mascota->propietario->nombre ?? '') }}"
           data-especie="{{ mb_strtolower($mascota->especie ?? '') }}"
           data-estado="{{ $mascota->estado }}">
        <div class="mascota-header">
          <span class="pet-avatar"><x-icono :n="\App\Support\Iconos::especie($mascota->especie)" /></span>
          <div>
            <h3>{{ $mascota->nombre }}</h3>
            <p class="panel-texto">{{ implode(' · ', array_filter([ucfirst((string) $mascota->especie), $mascota->raza])) }}</p>
          </div>
          <span class="status-badge {{ $mascota->estado === 'activo' ? 'status-active' : 'status-inactive' }}">{{ $mascota->estado }}</span>
        </div>
        <p class="cita-detalle"><span><x-icono n="person" /> {{ $mascota->propietario->nombre ?? 'Sin propietario' }}</span></p>
        <dl class="mascota-details">
          <div><dt>Última visita</dt><dd>{{ $mascota->citas_max_fecha ? \Carbon\Carbon::parse($mascota->citas_max_fecha)->format('d/m/Y') : '—' }}</dd></div>
          <div><dt>Consultas</dt><dd>{{ $mascota->citas_count }}</dd></div>
          <div><dt>Peso</dt><dd>{{ $mascota->peso ? (float) $mascota->peso.' kg' : '—' }}</dd></div>
        </dl>
        <a class="btn-primary" href="{{ route('recepcion.expedientes.show', $mascota->id_mascota) }}"><x-icono n="clinical_notes" /> Ver Historial</a>
      </article>
    @empty
      <div class="empty-state">No hay mascotas registradas</div>
    @endforelse
    <div id="mascotas-sin-resultados" class="empty-state" style="display:none;">No hay mascotas que coincidan con la búsqueda.</div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/recepcion/expedientes.js') }}?v={{ filemtime(public_path('js/recepcion/expedientes.js')) }}"></script>
@endpush
