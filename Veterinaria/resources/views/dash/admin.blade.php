@extends('dash.recepcion')
@section('page-title', 'Inicio')
@push('styles')
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
@endpush
@section('content')
        <!-- Home Module -->
        <section id="mod-home" class="module active">
          <div class="welcome-section">
            <h1 class="welcome-title">Bienvenido/a, {{ Auth::user()->nombre_usuario }}</h1>
            <p class="welcome-subtitle">Panel de control administrativo - Resumen general del sistema</p>
          </div>

          <div class="stats-grid">
            @foreach ([
              ['Usuarios Activos', '👥', 'icon-blue', number_format($totales['usuarios'])],
              ['Mascotas Activas', '🐕', 'icon-red', number_format($totales['mascotas'])],
              ['Profesionales Activos', '🩺', 'icon-orange', number_format($totales['profesionales'])],
              ['Ingresos del Mes', '💰', 'icon-green', '$'.number_format($totales['ingresos'], 2)],
              ['Citas del Mes', '📅', 'icon-purple', number_format($totales['citas'])],
            ] as [$titulo, $icono, $color, $valor])
              <div class="stat-card">
                <div class="stat-header">
                  <h3 class="stat-title">{{ $titulo }}</h3>
                  <div class="stat-icon {{ $color }}">{{ $icono }}</div>
                </div>
                <div class="stat-value">{{ $valor }}</div>
              </div>
            @endforeach
          </div>

          <div class="panels-grid">
            <div class="panel-card">
              <div class="panel-header">
                <h3 class="panel-title">Usuarios Recientes</h3>
                <button type="button" class="btn-primary" data-abrir="usuarios">Ver Todos</button>
              </div>
              <div class="users-list">
                @forelse ($usuariosRecientes as $usuario)
                  <div class="user-item">
                    <div class="user-avatar" style="width: 32px; height: 32px; font-size: 12px;">{{ mb_strtoupper(mb_substr($usuario->nombre_usuario, 0, 2)) }}</div>
                    <div class="user-content">
                      <div class="user-name">{{ $usuario->nombre_usuario }}</div>
                      <div class="user-email">{{ $usuario->correo_electronico }}</div>
                    </div>
                    <span class="status-badge {{ $usuario->estado === 'activo' ? 'status-active' : 'status-inactive' }}">{{ ucfirst($usuario->estado) }}</span>
                  </div>
                @empty
                  <div class="empty-state">No hay usuarios registrados</div>
                @endforelse
              </div>
            </div>

            <div class="panel-card">
              <div class="panel-header">
                <h3 class="panel-title">Próximas Citas</h3>
                <a class="btn-primary" href="{{ route('admin.citas.index') }}">Ver Todas</a>
              </div>
              <div class="recent-activity">
                @forelse ($proximasCitas as $cita)
                  <div class="activity-item">
                    <div class="activity-icon">📅</div>
                    <div class="activity-content">
                      <div class="activity-title">{{ $cita->mascota->nombre ?? 'Sin mascota' }} · {{ $cita->tipo_cita ?? 'Cita' }}</div>
                      <div class="activity-description">{{ $cita->profesional->nombre ?? 'Sin profesional' }}</div>
                    </div>
                    <span class="activity-time">{{ $cita->fecha->format('d/m/Y') }}, {{ substr((string) $cita->horario, 0, 5) }}</span>
                  </div>
                @empty
                  <div class="empty-state">No hay citas programadas</div>
                @endforelse
              </div>
            </div>

            <div class="panel-card">
              <div class="panel-header">
                <h3 class="panel-title">Pendientes</h3>
              </div>
              <div class="alerts-list">
                @if ($alertas['honorarios'] > 0)
                  <a class="alert-item" href="{{ route('admin.honorarios.honorarios.index') }}">
                    <div class="alert-icon">💰</div>
                    <div class="alert-content">
                      <div class="alert-title">Honorarios por cobrar: {{ $alertas['honorarios'] }}</div>
                      <div class="alert-description">Saldo pendiente de ${{ number_format($alertas['saldo'], 2) }}</div>
                    </div>
                  </a>
                @endif
                @if ($alertas['citasAtrasadas'] > 0)
                  <a class="alert-item" href="{{ route('admin.citas.index') }}">
                    <div class="alert-icon">⚠️</div>
                    <div class="alert-content">
                      <div class="alert-title">Citas sin cerrar: {{ $alertas['citasAtrasadas'] }}</div>
                      <div class="alert-description">Ya pasó su fecha y siguen como «Programada»</div>
                    </div>
                  </a>
                @endif
                @if ($alertas['hospitalizados'] > 0)
                  <a class="alert-item" href="{{ route('admin.hospitalizaciones.index') }}">
                    <div class="alert-icon">🏥</div>
                    <div class="alert-content">
                      <div class="alert-title">Hospitalizaciones activas: {{ $alertas['hospitalizados'] }}</div>
                      <div class="alert-description">Pacientes internados o en tratamiento</div>
                    </div>
                  </a>
                @endif
                @if ($alertas['stockBajo'] > 0)
                  <button type="button" class="alert-item" data-abrir="inventario">
                    <span class="alert-icon">📦</span>
                    <span class="alert-content">
                      <span class="alert-title">Productos con stock bajo: {{ $alertas['stockBajo'] }}</span>
                      <span class="alert-description">Están en su stock mínimo o por debajo</span>
                    </span>
                  </button>
                @endif
                @if (! $alertas['stockBajo'] && ! $alertas['honorarios'] && ! $alertas['citasAtrasadas'] && ! $alertas['hospitalizados'])
                  <div class="empty-state">No hay pendientes</div>
                @endif
              </div>
            </div>
          </div>
        </section>
<!-- Usuarios Module -->
<section id="mod-usuarios" class="module">
    <div class="module-header">
        <h2 class="module-title">Gestión de Usuarios</h2>
        <div class="module-actions">
            <button type="button" class="btn-primary" id="nuevoUsuario">Nuevo Usuario</button>
        </div>
    </div>
    
    <!-- Mensajes -->
    <div id="messageContainer"></div>
    
    <!-- Formulario (oculto inicialmente) -->
    <div id="userFormContainer" style="display: none; margin-bottom: 24px;">
        @include('usuarios.create')
    </div>
    
    <!-- Tabla de usuarios -->
    @include('usuarios.index')
</section>

@include('admin.mascotas')
@include('admin.finanzas')
@include('admin.inventario')
@include('admin.configuracion')
@include('admin.reportes')
@endsection
@push('scripts')
  <script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>
  <script src="{{ asset('js/panel-api.js') }}?v={{ filemtime(public_path('js/panel-api.js')) }}"></script>
  <script src="{{ asset('js/usuarios.js') }}?v={{ filemtime(public_path('js/usuarios.js')) }}"></script>
  <script src="{{ asset('js/panel.js') }}?v={{ filemtime(public_path('js/panel.js')) }}"></script>
@endpush
