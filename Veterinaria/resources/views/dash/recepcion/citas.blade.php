@extends('dash.recepcion')
@section('page-title', 'Citas')
@push('styles')
  <link rel="stylesheet" href="{{ asset('css/recepcion/citas.css') }}?v={{ filemtime(public_path('css/recepcion/citas.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/recepcion/form-validation.css') }}?v={{ filemtime(public_path('css/recepcion/form-validation.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/recepcion/entity-detail.css') }}?v={{ filemtime(public_path('css/recepcion/entity-detail.css')) }}">
@endpush
@section('content')
<section id="mod-citas" class="module active">
  <x-encabezado titulo="Gestión de Citas" texto="Agenda médica diaria, confirmación de asistencia y control de consultas.">
    <button type="button" class="btn-primary" id="btn-nueva-cita"><x-icono n="add_circle" /> Nueva Cita</button>
    <a class="btn-outline" href="{{ route('citas.calendario') }}"><x-icono n="calendar_month" /> Calendario</a>
  </x-encabezado>

  <div class="stats-grid">
    <x-indicador titulo="Citas de hoy" icono="calendar_today" :valor="$indicadores['hoy']" />
    <x-indicador titulo="Próximas programadas" icono="event_upcoming" :valor="$indicadores['proximas']" />
    <x-indicador titulo="Profesionales activos" icono="stethoscope" :valor="$indicadores['profesionales']" />
  </div>

    
    <div class="citas-tabs" data-active-tab="hoy">
    @foreach ($listas as $clave => [$titulo, $icono, $citas])
      <button type="button" class="tab-button {{ $loop->first ? 'active' : '' }}" data-tab="{{ $clave }}"><x-icono :n="$icono" /> {{ $titulo }} ({{ $citas->count() }})</button>
    @endforeach
  </div>
  <div class="filters-bar">
        <div class="search-filter">
            <input type="text" placeholder="Buscar citas..." class="search-input" id="search-citas">
        </div>
        <div class="filter-actions">
                        <select class="filter-select" id="filter-estado-cita">
                                <option value="">Todos los estados</option>
                                <option value="Programada">Programada</option>
                                <option value="Completada">Completada</option>
                                <option value="Cancelada">Cancelada</option>
                        </select>
                        <select class="filter-select" id="filter-medico">
                                <option value="">Todos los médicos</option>
                                @isset($profesionales)
                                    @foreach($profesionales as $pro)
                                        <option value="{{ $pro->rfc }}">{{ $pro->nombre }}</option>
                                    @endforeach
                                @endisset
                        </select>
        </div>
    </div>
  <div class="bloque">
    @foreach ($listas as $clave => [$titulo, $icono, $citas])
      <div class="citas-list-container" id="citas-{{ $clave }}-content" @if (! $loop->first) style="display: none;" @endif>
        @forelse ($citas as $cita)
          <article class="cita-item" data-estado="{{ $cita->estado }}" data-medico-rfc="{{ $cita->rfc_profesional }}">
            <div class="cita-time">{{ substr((string) $cita->horario, 0, 5) }}<small>{{ $cita->fecha->isToday() ? 'Hoy' : $cita->fecha->format('d/m/Y') }}</small></div>
            <div class="cita-info">
              <div class="fila-titulo"><span class="cita-paciente">{{ $cita->mascota->nombre ?? 'Mascota' }}</span> <span class="etiqueta cita-motivo">{{ implode(' · ', array_filter([$cita->tipo_cita, $cita->tipo_servicio])) }}</span></div>
              <div class="cita-detalle">
                <span class="cita-propietario"><x-icono n="person" /> {{ $cita->mascota->propietario->nombre ?? '—' }}</span>
                <span class="cita-medico"><x-icono n="stethoscope" /> {{ $cita->profesional->nombre ?? '—' }}</span>
              </div>
            </div>
            <div class="cita-actions">
              <span class="status-badge {{ ['Completada' => 'status-completed', 'Cancelada' => 'status-cancelled'][$cita->estado] ?? 'status-pending' }}">{{ $cita->estado }}</span>
              @if ($cita->estado === 'Programada' && ! $cita->fecha->isAfter(today()))
                <button type="button" class="btn-primary btn-small" onclick="completarCita({{ $cita->id_cita }})"><x-icono n="check_circle" /> Completar</button>
              @endif
              <button type="button" class="btn-outline btn-small" onclick="verCita({{ $cita->id_cita }})"><x-icono n="visibility" /> Ver / Editar</button>
              @if ($cita->estado === 'Programada')
                <button type="button" class="btn-danger btn-small" onclick="cancelarCita({{ $cita->id_cita }})" title="Cancelar cita" aria-label="Cancelar la cita de {{ $cita->mascota->nombre ?? 'la mascota' }}"><x-icono n="close" /></button>
              @endif
            </div>
          </article>
        @empty
          <div class="empty-state"><x-icono n="calendar_month" /> No hay citas en esta lista</div>
        @endforelse
      </div>
    @endforeach
  </div>

    <!-- Modal para nueva/editar cita -->
    <div id="modal-cita" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modal-cita-titulo">Nueva Cita</h3>
                <button class="modal-close" onclick="cerrarModalCita()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="form-cita" method="POST" action="{{ route('citas.store') }}" novalidate>
                    @csrf
                    <input type="hidden" id="cita-id" name="id">
                    
                    <div class="form-section">
                        <h4 class="form-section-title">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            Información del Paciente
                        </h4>
                        <div class="form-row">
                            <div class="form-group">
                                                                <label for="cita-mascota">Mascota *</label>
                                                                <select id="cita-mascota" name="id_mascota" class="form-control" required>
                                                                        <option value="">Seleccionar mascota</option>
                                                                        @isset($mascotas)
                                                                            @foreach($mascotas as $m)
                                                                                <option value="{{ $m->id_mascota }}">{{ $m->nombre }} — {{ $m->propietario?->nombre ?? 'Sin propietario' }}{{ $m->estado === 'inactivo' ? ' (inactiva)' : '' }}</option>
                                                                            @endforeach
                                                                        @endisset
                                                                </select>
                                                                <small class="field-error" id="error-cita-mascota"></small>
                            </div>
                            <div class="form-group">
                                                                <label for="cita-medico">Profesional *</label>
                                                                <select id="cita-medico" name="rfc_profesional" class="form-control" required>
                                                                        <option value="">Seleccionar profesional</option>
                                                                        @isset($profesionales)
                                                                            @foreach($profesionales as $p)
                                                                                <option value="{{ $p->rfc }}">{{ $p->nombre }}{{ isset($p->activo) && !$p->activo ? ' (inactivo)' : '' }}</option>
                                                                            @endforeach
                                                                        @endisset
                                                                </select>
                                                                <small class="field-error" id="error-cita-medico"></small>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="form-section-title">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            Fecha y Hora
                        </h4>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cita-fecha">Fecha *</label>
                                <input type="date" id="cita-fecha" name="fecha" class="form-control" required>
                                <small class="field-hint">Puedes agendar citas para hoy o fechas futuras.</small>
                                <small class="field-error" id="error-cita-fecha"></small>
                            </div>
                            <div class="form-group">
                                <label for="cita-horario">Hora *</label>
                                <input type="time" id="cita-horario" name="horario" class="form-control" required>
                                <small class="field-hint" id="cita-horario-ayuda"></small>
                                <small class="field-error" id="error-cita-horario" role="alert"></small>
                                <button type="button" class="enlace-campo" id="cita-usar-urgencia" hidden>Es una emergencia: cambiar a «Urgencia»</button>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="form-section-title">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                            </svg>
                            Detalles de la Cita
                        </h4>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cita-tipo_cita">Tipo de cita *</label>
                                <select id="cita-tipo_cita" name="tipo_cita" class="form-control" required>
                                    <option value="">Seleccionar tipo</option>
                                    <option value="Consulta">Consulta</option>
                                    <option value="Urgencia">Urgencia</option>
                                    <option value="Cirugía">Cirugía</option>
                                    <option value="Estética">Estética</option>
                                </select>
                                <small class="field-error" id="error-cita-tipo_cita"></small>
                            </div>
                            <div class="form-group">
                                <label for="cita-estado">Estado *</label>
                                <select id="cita-estado" name="estado" class="form-control" required>
                                    <option value="Programada">Programada</option>
                                    <option value="Completada">Completada</option>
                                    <option value="Cancelada">Cancelada</option>
                                </select>
                                <small class="field-error" id="error-cita-estado"></small>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cita-tipo_servicio">Servicio</label>
                                <input type="text" id="cita-tipo_servicio" name="tipo_servicio" class="form-control" placeholder="Consulta general, vacunación, etc.">
                            </div>
                            <div class="form-group">
                                <label for="cita-tarifa">Tarifa</label>
                                <input type="number" step="0.01" min="0" id="cita-tarifa" name="tarifa" class="form-control" placeholder="0.00">
                                <small class="field-error" id="error-cita-tarifa"></small>
                            </div>
                            <div class="form-group">
                                <label for="cita-peso">Peso de la mascota (kg)</label>
                                <input type="number" step="0.01" min="0" id="cita-peso" name="peso_mascota" class="form-control" placeholder="0.00">
                                <small class="field-error" id="error-cita-peso"></small>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="cita-observaciones">Observaciones</label>
                            <textarea id="cita-observaciones" name="observaciones" class="form-control" rows="3" placeholder="Agregue observaciones adicionales..."></textarea>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer modal-footer-cita">
                <button type="button" id="btn-eliminar-cita" class="btn-danger" style="display: none;" onclick="eliminarCita()">Eliminar</button>
                <div class="modal-footer-actions">
                    <button type="button" class="btn-secondary" onclick="cerrarModalCita()">Cancelar</button>
                    <button type="button" class="btn-primary" id="btn-guardar-cita" onclick="guardarCita()">Guardar Cita</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal ver cita -->
    <div id="modal-ver-cita" class="modal" style="display: none;">
        <div class="modal-content modal-detail-content">
            <div class="modal-header">
                <div>
                    <h3>Detalle de la Cita</h3>
                    <p class="detail-subtitle" id="ver-cita-fecha-hora">—</p>
                </div>
                <button type="button" class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="detail-grid">
                    <div class="detail-card">
                        <span class="detail-label">Mascota</span>
                        <strong class="detail-value" id="ver-cita-mascota">—</strong>
                    </div>
                    <div class="detail-card">
                        <span class="detail-label">Propietario</span>
                        <strong class="detail-value" id="ver-cita-propietario">—</strong>
                    </div>
                    <div class="detail-card">
                        <span class="detail-label">Profesional</span>
                        <strong class="detail-value" id="ver-cita-profesional">—</strong>
                    </div>
                    <div class="detail-card">
                        <span class="detail-label">Fecha</span>
                        <strong class="detail-value" id="ver-cita-fecha">—</strong>
                    </div>
                    <div class="detail-card">
                        <span class="detail-label">Hora</span>
                        <strong class="detail-value" id="ver-cita-horario">—</strong>
                    </div>
                    <div class="detail-card">
                        <span class="detail-label">Tipo</span>
                        <strong class="detail-value" id="ver-cita-tipo">—</strong>
                    </div>
                    <div class="detail-card">
                        <span class="detail-label">Servicio</span>
                        <strong class="detail-value" id="ver-cita-servicio">—</strong>
                    </div>
                    <div class="detail-card">
                        <span class="detail-label">Estado</span>
                        <strong class="detail-value" id="ver-cita-estado">—</strong>
                    </div>
                    <div class="detail-card">
                        <span class="detail-label">Tarifa</span>
                        <strong class="detail-value" id="ver-cita-tarifa">—</strong>
                    </div>
                </div>
                <div class="detail-section">
                    <h4>Observaciones</h4>
                    <p class="detail-text" id="ver-cita-observaciones">—</p>
                </div>
            </div>
            <div class="modal-footer modal-footer-detail">
                <button type="button" class="btn-secondary" id="btn-cerrar-ver-cita">Cerrar</button>
                <button type="button" class="btn-primary" id="btn-editar-desde-ver-cita">Editar Cita</button>
            </div>
        </div>
    </div>

    

</section>

<script>
window.CITAS_CONFIG = {
    baseUrl: @json(url('recepcion/citas')),
    storeUrl: @json(route('citas.store')),
    hoy: @json(now()->format('Y-m-d')),
    horario: @json($horarioClinica)
};
</script>
<script src="{{ asset('js/recepcion/form-validation.js') }}?v={{ filemtime(public_path('js/recepcion/form-validation.js')) }}"></script>
<script src="{{ asset('js/recepcion/citas.js') }}?v={{ filemtime(public_path('js/recepcion/citas.js')) }}"></script>
@endsection