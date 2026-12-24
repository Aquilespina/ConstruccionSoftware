{{-- Menú del administrador: el mismo en /admin y en cada sección de la clínica --}}
@foreach ([
  '' => [
    ['#home', '🏠', 'Inicio'],
  ],
  'Clínica' => [
    ['admin.propietarios.index', '🧑', 'Propietarios', 'admin.propietarios.*'],
    ['#mascotas', '🐾', 'Mascotas'],
    ['admin.citas.index', '📅', 'Citas', 'admin.citas.*'],
    ['admin.profesionales.index', '🩺', 'Profesionales', 'admin.profesionales.*'],
    ['admin.recepcion.expedientes', '📋', 'Historial Médico', 'admin.recepcion.expedientes'],
    ['admin.recepcion.recetas', '💊', 'Recetas', 'admin.recepcion.recetas'],
    ['admin.hospitalizaciones.index', '🏥', 'Hospitalizaciones', 'admin.hospitalizaciones.*'],
    ['admin.honorarios.honorarios.index', '💵', 'Honorarios', 'admin.honorarios.*'],
  ],
  'Administración' => [
    ['#usuarios', '👥', 'Usuarios'],
    ['#finanzas', '💰', 'Finanzas'],
    ['#inventario', '📦', 'Inventario'],
    ['#reportes', '📊', 'Reportes'],
    ['#configuracion', '⚙️', 'Configuración'],
  ],
] as $grupo => $opciones)
  @if ($grupo)
    <div class="nav-group">{{ $grupo }}</div>
  @endif
  @foreach ($opciones as [$destino, $icono, $texto])
    @php($modulo = str_starts_with($destino, '#') ? substr($destino, 1) : null)
    @php($activa = $modulo ? $modulo === 'home' && request()->routeIs('admin.home') : request()->routeIs($opciones[$loop->index][3]))
    <a class="nav-item {{ $activa ? 'active' : '' }}" title="{{ $texto }}"
       href="{{ $modulo ? route('admin.home').$destino : route($destino) }}"
       @if ($modulo) data-target="{{ $modulo }}" @endif
       @if ($activa) aria-current="page" @endif>
      <span class="nav-icon">{{ $icono }}</span>
      <span class="nav-label">{{ $texto }}</span>
    </a>
  @endforeach
@endforeach
