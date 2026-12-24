{{-- Menú del administrador: el mismo en /admin y en cada sección de la clínica --}}
@foreach ([
  '' => [
    ['#home', 'home', 'Inicio'],
  ],
  'Clínica' => [
    ['admin.propietarios.index', 'person', 'Propietarios', 'admin.propietarios.*'],
    ['#mascotas', 'sound_detection_dog_barking', 'Mascotas'],
    ['admin.citas.index', 'calendar_month', 'Citas', 'admin.citas.*'],
    ['admin.profesionales.index', 'stethoscope', 'Profesionales', 'admin.profesionales.*'],
    ['admin.recepcion.expedientes', 'clinical_notes', 'Historial Médico', 'admin.recepcion.expedientes*'],
    ['admin.recepcion.recetas', 'prescriptions', 'Recetas', 'admin.recepcion.recetas'],
    ['admin.hospitalizaciones.index', 'local_hospital', 'Hospitalizaciones', 'admin.hospitalizaciones.*'],
    ['admin.honorarios.honorarios.index', 'receipt_long', 'Honorarios', 'admin.honorarios.*'],
  ],
  'Administración' => [
    ['#usuarios', 'group', 'Usuarios'],
    ['#finanzas', 'payments', 'Finanzas'],
    ['#inventario', 'inventory_2', 'Inventario'],
    ['#reportes', 'bar_chart', 'Reportes'],
    ['#configuracion', 'settings', 'Configuración'],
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
      <x-icono :n="$icono" class="nav-icon" />
      <span class="nav-label">{{ $texto }}</span>
    </a>
  @endforeach
@endforeach
