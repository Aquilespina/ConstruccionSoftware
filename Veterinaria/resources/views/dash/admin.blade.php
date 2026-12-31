@extends('dash.recepcion')
@section('page-title', 'Inicio')
@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
@endpush
@section('content')
<section id="mod-home" class="module active">
  <x-encabezado :titulo="'Bienvenido/a, '.Auth::user()->nombre_usuario"
    :texto="'Panel de control administrativo — Resumen general al '.now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY')">
    <a class="btn-secondary" href="#mascotas"><x-icono n="pets" /> Mascotas</a>
    <a class="btn-primary" href="{{ route('admin.citas.index', ['nueva' => 1]) }}"><x-icono n="add_circle" /> Nueva Cita</a>
  </x-encabezado>

  <div class="stats-grid">
    <x-indicador titulo="Usuarios activos" icono="group" tono="azul" :valor="number_format($totales['usuarios'])" />
    <x-indicador titulo="Mascotas activas" icono="pets" tono="ambar" :valor="number_format($totales['mascotas'])" />
    <x-indicador titulo="Profesionales" icono="stethoscope" tono="verde" :valor="number_format($totales['profesionales'])" nota="Activos" />
    <x-indicador titulo="Ingresos del mes" icono="payments" tono="verde" :valor="'$'.number_format($totales['ingresos'], 2)" :aviso="$alertas['saldo'] > 0 ? '$'.number_format($alertas['saldo'], 2).' por cobrar' : null" />
    <x-indicador titulo="Citas del mes" icono="calendar_month" tono="azul" :valor="number_format($totales['citas'])" :aviso="$alertas['citasAtrasadas'] ? $alertas['citasAtrasadas'].' sin cerrar' : null" />
  </div>

  @php
    $pendientes = array_filter([
      $alertas['honorarios'] ? ['receipt_long', 'ambar', "Honorarios por cobrar: {$alertas['honorarios']}", 'Saldo pendiente de $'.number_format($alertas['saldo'], 2), 'Cobrar', route('admin.honorarios.honorarios.index')] : null,
      $alertas['citasAtrasadas'] ? ['event_busy', 'rojo', "Citas sin cerrar: {$alertas['citasAtrasadas']}", 'Ya pasó su fecha y siguen como «Programada»', 'Revisar', route('admin.citas.index')] : null,
      $alertas['hospitalizados'] ? ['local_hospital', 'azul', "Hospitalizaciones activas: {$alertas['hospitalizados']}", 'Pacientes internados o en tratamiento', 'Ver', route('admin.hospitalizaciones.index')] : null,
      $alertas['stockBajo'] ? ['inventory_2', 'ambar', "Productos con stock bajo: {$alertas['stockBajo']}", 'Están en su stock mínimo o por debajo', 'Ver', '#inventario'] : null,
    ]);
  @endphp
  <div class="panels-grid">
    <div class="panel-card ancho-5">
      <div class="panel-header">
        <h3 class="panel-title">Pendientes</h3>
        @if ($pendientes)<span class="status-badge status-cancelled">{{ count($pendientes) }} {{ count($pendientes) === 1 ? 'alerta' : 'alertas' }}</span>@endif
      </div>
      <div class="lista">
        @forelse ($pendientes as [$icono, $tono, $titulo, $texto, $accion, $url])
          <div class="fila">
            <span class="stat-icon tono-{{ $tono }}"><x-icono :n="$icono" /></span>
            <div class="fila-cuerpo"><div class="fila-titulo">{{ $titulo }}</div><p class="fila-texto">{{ $texto }}</p></div>
            <a class="btn-outline btn-small" href="{{ $url }}">{{ $accion }}</a>
          </div>
        @empty
          <p class="empty-state"><x-icono n="check_circle" /> No hay pendientes</p>
        @endforelse
      </div>
    </div>

    <div class="panel-card ancho-7">
      <div class="panel-header">
        <div><h3 class="panel-title">Próximas Citas</h3><p class="panel-texto">Citas programadas desde hoy.</p></div>
        <a class="btn-primary btn-small" href="{{ route('admin.citas.index') }}">Ver Todas</a>
      </div>
      <div class="lista">
        @forelse ($proximasCitas as $cita)
          <a class="fila" href="{{ route('admin.citas.index', ['ver' => $cita->id_cita]) }}">
            <span class="cita-time">{{ substr((string) $cita->horario, 0, 5) }}<small>{{ $cita->fecha->format('d/m/Y') }}</small></span>
            <span class="fila-cuerpo">
              <span class="fila-titulo">{{ $cita->mascota->nombre ?? 'Sin mascota' }} · {{ $cita->tipo_cita ?? 'Cita' }}</span>
              <span class="panel-texto">Propietario: {{ $cita->mascota->propietario->nombre ?? '—' }} · {{ $cita->profesional->nombre ?? 'Sin profesional' }}</span>
            </span>
          </a>
        @empty
          <p class="empty-state">No hay citas programadas</p>
        @endforelse
      </div>
      <div style="margin-top: 1.25rem">
        <div class="barra-texto"><strong>Ocupación de agenda hoy</strong><span>{{ $agenda->filter()->count() }} de {{ $agenda->count() }} horas con cita</span></div>
        <div class="agenda">
          @foreach ($agenda as $hora => $ocupada)
            <span class="{{ $ocupada ? 'ocupada' : '' }}" title="{{ $hora }}:00 {{ $ocupada ? 'con cita' : 'libre' }}"><i></i>{{ $hora }}h</span>
          @endforeach
        </div>
      </div>
    </div>

    <div class="panel-card ancho-7">
      <div class="panel-header">
        <div><h3 class="panel-title">Usuarios Recientes</h3><p class="panel-texto">Cuentas del personal con acceso al sistema.</p></div>
        <button type="button" class="btn-outline btn-small" data-abrir="usuarios">Ver Todos</button>
      </div>
      <div class="lista">
        @forelse ($usuariosRecientes as $usuario)
          <div class="fila">
            <span class="user-avatar">{{ mb_substr($usuario->nombre_usuario, 0, 2) }}</span>
            <div class="fila-cuerpo"><div class="fila-titulo">{{ $usuario->nombre_usuario }}</div><p class="fila-texto">{{ $usuario->correo_electronico }}</p></div>
            <span class="status-badge {{ $usuario->estado === 'activo' ? 'status-active' : 'status-inactive' }}">{{ $usuario->estado }}</span>
          </div>
        @empty
          <p class="empty-state">No hay usuarios registrados</p>
        @endforelse
      </div>
    </div>

    <div class="panel-card ancho-5">
      <h3 class="panel-title">Accesos Directos</h3>
      <p class="panel-texto" style="margin-bottom: 1rem">Tareas frecuentes de administración y clínica.</p>
      <div class="lista lista-2">
        @foreach ([
          [route('admin.propietarios.index', ['nueva' => 1]), 'person_add', 'azul', 'Nuevo Propietario'],
          [route('admin.recepcion.recetas'), 'prescriptions', 'verde', 'Recetas'],
          ['#finanzas', 'payments', 'verde', 'Finanzas'],
          ['#inventario', 'inventory_2', 'ambar', 'Control de Stock'],
        ] as [$url, $icono, $tono, $titulo])
          <a class="fila" href="{{ $url }}"><span class="stat-icon tono-{{ $tono }}"><x-icono :n="$icono" /></span><span class="fila-titulo">{{ $titulo }}</span></a>
        @endforeach
      </div>
    </div>
  </div>
</section>

<!-- Usuarios Module -->
<section id="mod-usuarios" class="module">
  <x-encabezado titulo="Gestión de Usuarios" texto="Cuentas del personal, su rol y su acceso.">
    <button type="button" class="btn-primary" id="nuevoUsuario"><x-icono n="add_circle" /> Nuevo Usuario</button>
  </x-encabezado>

    
    <!-- Mensajes -->
    
    <!-- Formulario (oculto inicialmente) -->
    <div id="userFormContainer" class="form-section" style="display: none;">
        @include('usuarios.create')
    </div>
    
    <!-- Tabla de usuarios -->
    @include('usuarios.index')
    @include('usuarios.enlace')
</section>

@include('admin.mascotas')
@include('admin.finanzas')
@include('admin.inventario')
@include('admin.configuracion')
@include('admin.reportes')
@endsection
@push('scripts')
  <script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>
  <script src="{{ asset('js/graficas.js') }}?v={{ filemtime(public_path('js/graficas.js')) }}"></script>
  <script src="{{ asset('js/panel-api.js') }}?v={{ filemtime(public_path('js/panel-api.js')) }}"></script>
  <script src="{{ asset('js/usuarios.js') }}?v={{ filemtime(public_path('js/usuarios.js')) }}"></script>
  <script src="{{ asset('js/panel.js') }}?v={{ filemtime(public_path('js/panel.js')) }}"></script>
@endpush
