<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel Administrativo - VetClinic</title>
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
          <div class="brand-name">VetClinic</div>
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
        @foreach ([
          ['propietarios.index', '🧑', 'Propietarios'],
          ['mascotas.index', '🐾', 'Mascotas'],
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
            <input type="text" class="search-input" placeholder="Buscar...">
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
                @if (! $alertas['honorarios'] && ! $alertas['citasAtrasadas'] && ! $alertas['hospitalizados'])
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

        <!-- Finanzas Module -->
        <section id="mod-finanzas" class="module">
          <div class="module-header">
            <h2 class="module-title">Finanzas</h2>
            <div class="module-actions">
              <button class="btn-primary">Nueva Transacción</button>
              <button class="btn-secondary">Exportar Reporte</button>
            </div>
          </div>
          
          <div class="stats-grid" style="margin-bottom: 24px;">
            <div class="stat-card">
              <div class="stat-header">
                <h3 class="stat-title">Ingresos del Mes</h3>
                <div class="stat-icon icon-green">💰</div>
              </div>
              <div class="stat-value">$24,580</div>
            </div>
            <div class="stat-card">
              <div class="stat-header">
                <h3 class="stat-title">Gastos del Mes</h3>
                <div class="stat-icon icon-red">💸</div>
              </div>
              <div class="stat-value">$8,420</div>
            </div>
            <div class="stat-card">
              <div class="stat-header">
                <h3 class="stat-title">Balance Neto</h3>
                <div class="stat-icon icon-blue">📊</div>
              </div>
              <div class="stat-value">$16,160</div>
            </div>
          </div>
          
          <div class="table-container">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Fecha</th>
                  <th>Descripción</th>
                  <th>Categoría</th>
                  <th>Monto</th>
                  <th>Tipo</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>15 Nov 2023</td>
                  <td>Consulta Dra. Laura Méndez</td>
                  <td>Consultas</td>
                  <td>$150</td>
                  <td><span class="status-badge status-active">Ingreso</span></td>
                  <td>
                    <button class="btn-outline" style="padding: 4px 8px; font-size: 12px;">Ver</button>
                  </td>
                </tr>
                <tr>
                  <td>14 Nov 2023</td>
                  <td>Compra de medicamentos</td>
                  <td>Inventario</td>
                  <td>$420</td>
                  <td><span class="status-badge status-inactive">Gasto</span></td>
                  <td>
                    <button class="btn-outline" style="padding: 4px 8px; font-size: 12px;">Ver</button>
                  </td>
                </tr>
                <tr>
                  <td>12 Nov 2023</td>
                  <td>Cirugía Dr. Roberto García</td>
                  <td>Procedimientos</td>
                  <td>$850</td>
                  <td><span class="status-badge status-active">Ingreso</span></td>
                  <td>
                    <button class="btn-outline" style="padding: 4px 8px; font-size: 12px;">Ver</button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <!-- Inventario Module -->
        <section id="mod-inventario" class="module">
          <div class="module-header">
            <h2 class="module-title">Gestión de Inventario</h2>
            <div class="module-actions">
              <button class="btn-primary">Nuevo Producto</button>
              <button class="btn-secondary">Realizar Pedido</button>
            </div>
          </div>
          
          <div class="table-container">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Producto</th>
                  <th>Categoría</th>
                  <th>Stock Actual</th>
                  <th>Stock Mínimo</th>
                  <th>Precio Unitario</th>
                  <th>Estado</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>Antibiótico X - 500mg</td>
                  <td>Medicamentos</td>
                  <td>15</td>
                  <td>20</td>
                  <td>$25</td>
                  <td><span class="status-badge status-inactive">Bajo Stock</span></td>
                  <td>
                    <button class="btn-outline" style="padding: 4px 8px; font-size: 12px;">Editar</button>
                    <button class="btn-secondary" style="padding: 4px 8px; font-size: 12px;">Pedir</button>
                  </td>
                </tr>
                <tr>
                  <td>Vacuna Triple Felina</td>
                  <td>Vacunas</td>
                  <td>42</td>
                  <td>15</td>
                  <td>$35</td>
                  <td><span class="status-badge status-active">Disponible</span></td>
                  <td>
                    <button class="btn-outline" style="padding: 4px 8px; font-size: 12px;">Editar</button>
                    <button class="btn-secondary" style="padding: 4px 8px; font-size: 12px;">Pedir</button>
                  </td>
                </tr>
                <tr>
                  <td>Alimento Premium para Perros</td>
                  <td>Alimentos</td>
                  <td>28</td>
                  <td>10</td>
                  <td>$45</td>
                  <td><span class="status-badge status-active">Disponible</span></td>
                  <td>
                    <button class="btn-outline" style="padding: 4px 8px; font-size: 12px;">Editar</button>
                    <button class="btn-secondary" style="padding: 4px 8px; font-size: 12px;">Pedir</button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <!-- Configuración Module -->
        <section id="mod-configuracion" class="module">
          <div class="module-header">
            <h2 class="module-title">Configuración del Sistema</h2>
          </div>
          
          <div class="form-section">
            <h3 class="form-section-title">Configuración General</h3>
            <div class="form-row">
              <div class="form-group">
                <label>Nombre de la Clínica</label>
                <input type="text" value="VetClinic">
              </div>
              <div class="form-group">
                <label>Teléfono de Contacto</label>
                <input type="text" value="+1 234 567 890">
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Email de Contacto</label>
                <input type="email" value="info@vetclinic.com">
              </div>
              <div class="form-group">
                <label>Dirección</label>
                <input type="text" value="Av. Principal #123">
              </div>
            </div>
          </div>
          
          <div class="form-section">
            <h3 class="form-section-title">Configuración de Horarios</h3>
            <div class="form-row">
              <div class="form-group">
                <label>Horario de Apertura</label>
                <input type="time" value="08:00">
              </div>
              <div class="form-group">
                <label>Horario de Cierre</label>
                <input type="time" value="18:00">
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Duración de Consultas (minutos)</label>
                <input type="number" value="30">
              </div>
              <div class="form-group">
                <label>Días de Trabajo</label>
                <select multiple style="height: 120px;">
                  <option selected>Lunes</option>
                  <option selected>Martes</option>
                  <option selected>Miércoles</option>
                  <option selected>Jueves</option>
                  <option selected>Viernes</option>
                  <option>Sábado</option>
                  <option>Domingo</option>
                </select>
              </div>
            </div>
          </div>
          
          <div class="form-actions">
            <button class="btn-primary">Guardar Cambios</button>
            <button class="btn-outline">Restablecer</button>
          </div>
        </section>

        <!-- Reportes Module -->
        <section id="mod-reportes" class="module">
          <div class="module-header">
            <h2 class="module-title">Reportes del Sistema</h2>
            <div class="module-actions">
              <button class="btn-primary">Generar Reporte Personalizado</button>
            </div>
          </div>
          
          <div class="reports-container">
            <div class="reports-grid">
              <div class="report-card">
                <h3>Reporte de Consultas</h3>
                <p>Genera un reporte detallado de consultas realizadas en un período específico</p>
                <button class="btn-outline">Generar</button>
              </div>
              
              <div class="report-card">
                <h3>Reporte Financiero</h3>
                <p>Resumen de ingresos, gastos y balances por período seleccionado</p>
                <button class="btn-outline">Generar</button>
              </div>
              
              <div class="report-card">
                <h3>Reporte de Inventario</h3>
                <p>Estado actual del inventario y productos con stock bajo</p>
                <button class="btn-outline">Generar</button>
              </div>
              
              <div class="report-card">
                <h3>Reporte de Usuarios</h3>
                <p>Estadísticas de usuarios registrados y actividad en el sistema</p>
                <button class="btn-outline">Generar</button>
              </div>
              
              <div class="report-card">
                <h3>Reporte de Médicos</h3>
                <p>Rendimiento y actividad de los médicos del sistema</p>
                <button class="btn-outline">Generar</button>
              </div>
              
              <div class="report-card">
                <h3>Reporte de Procedimientos</h3>
                <p>Listado y estadísticas de procedimientos realizados</p>
                <button class="btn-outline">Generar</button>
              </div>
            </div>
          </div>
        </section>
      </div>
    </main>
  </div>

<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>

<script src="{{ asset('js/usuarios.js') }}?v={{ filemtime(public_path('js/usuarios.js')) }}"></script>
</body>
</html>