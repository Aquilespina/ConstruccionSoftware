<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel Administrativo - {{ $clinica['nombre'] }}</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body>
  <div class="dashboard-container">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-header">
        <div class="logo">⚙️</div>
        <div class="sidebar-header-text">
          <div class="brand-name">{{ $clinica['nombre'] }}</div>
          <div class="brand-subtitle">Panel Administrativo</div>
        </div>
      </div>

      <nav class="sidebar-nav">
        <button class="nav-item active" data-target="home">
          <span class="nav-icon">🏠</span>
          <span class="nav-label">Inicio</span>
        </button>
        <button class="nav-item" data-target="usuarios">
          <span class="nav-icon">👥</span>
          <span class="nav-label">Gestión de Usuarios</span>
        </button>
        <button class="nav-item" data-target="mascotas">
          <span class="nav-icon">🐾</span>
          <span class="nav-label">Gestión de Mascotas</span>
        </button>
        @foreach ([
          ['propietarios.index', '🧑', 'Propietarios'],
          ['profesionales.index', '🩺', 'Profesionales'],
          ['citas.index', '📅', 'Citas'],
          ['recepcion.expedientes', '📋', 'Historial Médico'],
          ['recepcion.recetas', '💊', 'Recetas'],
          ['honorarios.honorarios.index', '💵', 'Honorarios'],
          ['hospitalizaciones.index', '🏥', 'Hospitalizaciones'],
        ] as [$ruta, $icono, $texto])
          <a class="nav-item" href="{{ route($ruta) }}">
            <span class="nav-icon">{{ $icono }}</span>
            <span class="nav-label">{{ $texto }}</span>
          </a>
        @endforeach
        <button class="nav-item" data-target="finanzas">
          <span class="nav-icon">💰</span>
          <span class="nav-label">Finanzas</span>
        </button>
        <button class="nav-item" data-target="inventario">
          <span class="nav-icon">📦</span>
          <span class="nav-label">Inventario</span>
        </button>
        <button class="nav-item" data-target="configuracion">
          <span class="nav-icon">⚙️</span>
          <span class="nav-label">Configuración</span>
        </button>
        <button class="nav-item" data-target="reportes">
          <span class="nav-icon">📊</span>
          <span class="nav-label">Reportes</span>
        </button>
      </nav>

      <div class="sidebar-footer">
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="logout-btn">
            <span class="nav-icon">↩️</span>
            <span>Cerrar sesión</span>
          </button>
        </form>
      </div>
    </aside>

    <!-- Overlay for mobile -->
    <div class="overlay" id="overlay"></div>

    <!-- Main Content -->
    <main class="main-content">
      <header class="top-header">
        <div class="header-left">
          <button class="toggle-sidebar" id="toggleSidebar">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
          </button>
          <h1 class="page-title" id="pageTitle">Inicio</h1>
        </div>

        <div class="header-right">
          <div class="search-container">
            <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M21 21L16.514 16.506L21 21ZM19 10.5C19 15.194 15.194 19 10.5 19C5.806 19 2 15.194 2 10.5C2 5.806 5.806 2 10.5 2C15.194 2 19 5.806 19 10.5Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <input type="search" id="panelBuscar" class="search-input" placeholder="Buscar mascotas, citas..." autocomplete="off" aria-label="Buscar">
            <div id="panelResultados" class="resultados" hidden></div>
          </div>

          <div class="user-profile">
            <div class="user-avatar">
              {{ mb_strtoupper(mb_substr(Auth::user()->nombre_usuario, 0, 2)) }}
            </div>
            <div class="user-info">
              <div class="user-name">{{ Auth::user()->nombre_usuario }}</div>
              <div class="user-role">Administrador del Sistema</div>
            </div>
          </div>
        </div>
      </header>

      <div class="content-area">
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
                <a class="btn-primary" href="{{ route('citas.index') }}">Ver Todas</a>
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
                  <a class="alert-item" href="{{ route('honorarios.honorarios.index') }}">
                    <div class="alert-icon">💰</div>
                    <div class="alert-content">
                      <div class="alert-title">Honorarios por cobrar: {{ $alertas['honorarios'] }}</div>
                      <div class="alert-description">Saldo pendiente de ${{ number_format($alertas['saldo'], 2) }}</div>
                    </div>
                  </a>
                @endif
                @if ($alertas['citasAtrasadas'] > 0)
                  <a class="alert-item" href="{{ route('citas.index') }}">
                    <div class="alert-icon">⚠️</div>
                    <div class="alert-content">
                      <div class="alert-title">Citas sin cerrar: {{ $alertas['citasAtrasadas'] }}</div>
                      <div class="alert-description">Ya pasó su fecha y siguen como «Programada»</div>
                    </div>
                  </a>
                @endif
                @if ($alertas['hospitalizados'] > 0)
                  <a class="alert-item" href="{{ route('hospitalizaciones.index') }}">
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
      </div>
    </main>
  </div>

<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>

<script src="{{ asset('js/panel-api.js') }}?v={{ filemtime(public_path('js/panel-api.js')) }}"></script>
<script src="{{ asset('js/usuarios.js') }}?v={{ filemtime(public_path('js/usuarios.js')) }}"></script>
<script src="{{ asset('js/panel.js') }}?v={{ filemtime(public_path('js/panel.js')) }}"></script>
</body>
</html>