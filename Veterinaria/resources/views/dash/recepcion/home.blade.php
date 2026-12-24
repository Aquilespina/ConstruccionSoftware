@extends('dash.recepcion')

@section('content')
<section class="module active">
  <x-encabezado :titulo="'Bienvenido/a, '.Auth::user()->nombre_usuario"
    :texto="'Panel de recepción — Flujo clínico del día · '.now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY')">
    <a class="btn-secondary" href="{{ route('citas.calendario') }}"><x-icono n="calendar_month" /> Calendario</a>
    <a class="btn-primary" href="{{ route('citas.index', ['nueva' => 1]) }}"><x-icono n="add_circle" /> Nueva Cita</a>
  </x-encabezado>

  <div class="stats-grid" aria-label="Indicadores de recepción">
    <x-indicador titulo="Citas de hoy" icono="calendar_today" id="citas-hoy" nota="Sin contar canceladas" />
    <x-indicador titulo="Pacientes nuevos" icono="pets" tono="ambar" id="pacientes-nuevos" nota="Primera cita este mes" />
    <x-indicador titulo="Consultas pendientes" icono="stethoscope" id="consultas-pendientes" nota="Programadas después de hoy" />
    <x-indicador titulo="Hospitalizaciones" icono="local_hospital" tono="azul" id="hospitalizaciones" nota="Pacientes activos" />
  </div>

  <div class="panel-card">
    <div class="panel-header">
      <div>
        <h3 class="panel-title">Flujo clínico del día</h3>
        <p class="panel-texto">Citas de hoy y su estado de atención. Se actualiza solo.</p>
      </div>
      <div class="module-actions">
        <div class="pastillas" id="flujo-filtro">
          <button type="button" data-estado="" aria-pressed="true">Todas <span></span></button>
          <button type="button" data-estado="Programada" aria-pressed="false">En espera <span></span></button>
          <button type="button" data-estado="Completada" aria-pressed="false">Completadas <span></span></button>
        </div>
        <a href="{{ route('citas.index') }}" class="btn-primary btn-small"><x-icono n="calendar_month" /> Ver Agenda</a>
      </div>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead><tr><th>Hora</th><th>Paciente</th><th>Propietario</th><th>Profesional</th><th>Estado</th><th>Acción</th></tr></thead>
        <tbody id="flujo-diario"><tr><td colspan="6" class="empty-state">Cargando flujo del día...</td></tr></tbody>
      </table>
    </div>
  </div>

  <div class="panels-grid">
    <div class="panel-card ancho-5">
      <div class="panel-header">
        <h3 class="panel-title">Profesionales activos</h3>
        <a href="{{ route('profesionales.index') }}" class="btn-outline btn-small">Ver todos</a>
      </div>
      <div class="lista" id="profesionales-hoy"></div>
    </div>
    <div class="panel-card ancho-7">
      <div class="panel-header">
        <div>
          <h3 class="panel-title">Hospitalizaciones activas</h3>
          <p class="panel-texto">Pacientes internados o en tratamiento.</p>
        </div>
        <a href="{{ route('hospitalizaciones.index') }}" class="btn-outline btn-small">Ver todas</a>
      </div>
      <div class="lista lista-2" id="hospitalizaciones-activas"></div>
    </div>
  </div>

  <h3 class="section-title">Accesos rápidos de recepción</h3>
  <div class="lista lista-2">
    @foreach ([
      ['propietarios.index', 'person_add', 'marca', 'Nuevo Propietario', 'Alta de cliente'],
      ['mascotas.index', 'pets', 'ambar', 'Registrar Mascota', 'Vincular a propietario'],
      ['hospitalizaciones.index', 'local_hospital', 'azul', 'Registrar Ingreso', 'Nueva hospitalización'],
      ['honorarios.honorarios.index', 'payments', 'marca', 'Nuevo Honorario', 'Caja y recibos'],
    ] as [$ruta, $icono, $tono, $titulo, $texto])
      <a class="fila" href="{{ route($ruta, ['nueva' => 1]) }}">
        <span class="stat-icon tono-{{ $tono }}"><x-icono :n="$icono" /></span>
        <span class="fila-cuerpo"><span class="fila-titulo">{{ $titulo }}</span><span class="panel-texto">{{ $texto }}</span></span>
      </a>
    @endforeach
  </div>
</section>
@endsection

@push('scripts')
<script>window.INICIO = { citas: @json(url('recepcion/citas')), hospitalizaciones: @json(url('recepcion/hospitalizaciones')) };</script>
<script src="{{ asset('js/recepcion/inicio.js') }}?v={{ filemtime(public_path('js/recepcion/inicio.js')) }}"></script>
@endpush
