@extends('dash.recepcion')
@section('page-title', 'Citas')
@section('content')
<section class="module active">
  <x-encabezado titulo="Calendario Semanal de Citas" texto="Haz clic en un espacio libre para agendar.">
    <a class="btn-primary" href="{{ route('citas.index', ['nueva' => 1]) }}"><x-icono n="add_circle" /> Nueva Cita</a>
    <a class="btn-outline" href="{{ route('citas.index') }}"><x-icono n="view_list" /> Vista de Lista</a>
  </x-encabezado>

  <div class="table-container semana">
    <div class="semana-barra">
      <div class="acciones">
        <a class="btn-secondary btn-small" href="{{ route('citas.calendario', ['semana' => $inicio->copy()->subWeek()->toDateString()]) }}" aria-label="Semana anterior"><x-icono n="chevron_left" /></a>
        <a class="btn-secondary btn-small" href="{{ route('citas.calendario') }}">Semana actual</a>
        <a class="btn-secondary btn-small" href="{{ route('citas.calendario', ['semana' => $inicio->copy()->addWeek()->toDateString()]) }}" aria-label="Semana siguiente"><x-icono n="chevron_right" /></a>
        <strong>{{ $inicio->locale('es')->isoFormat($inicio->isSameMonth($fin) ? 'D' : 'D MMM') }} – {{ $fin->locale('es')->isoFormat('D MMM YYYY') }}</strong>
      </div>
      <div class="acciones">
        <span class="status-badge status-pending">Programada</span>
        <span class="status-badge status-completed">Completada</span>
        <select class="filter-select" id="semana-medico" aria-label="Filtrar por médico">
          <option value="">Todos los médicos</option>
          @foreach ($profesionales as $profesional)
            <option value="{{ $profesional->rfc }}">{{ $profesional->nombre }}</option>
          @endforeach
        </select>
      </div>
    </div>
    <div class="semana-tabla">
      <div class="semana-dia">Hora</div>
      @foreach ($dias as $dia)
        <div class="semana-dia {{ $dia->isToday() ? 'hoy' : '' }}">{{ $dia->locale('es')->isoFormat('ddd') }}{{ $dia->isToday() ? ' · hoy' : '' }}<strong>{{ $dia->day }}</strong></div>
      @endforeach
      @foreach ($horas as $hora)
        <div class="semana-hora mono">{{ sprintf('%02d:00', $hora) }}</div>
        @foreach ($dias as $dia)
          @php($delMomento = $citas->get($dia->toDateString().' '.$hora, collect()))
          <div class="semana-celda {{ $dia->isToday() ? 'hoy' : '' }}">
            @if ($delMomento->isEmpty() && $dia->copy()->setTime($hora, 59)->isFuture())
              <a class="semana-libre" href="{{ route('citas.index', ['nueva' => 1, 'fecha' => $dia->toDateString(), 'hora' => sprintf('%02d:00', $hora)]) }}"
                 aria-label="Agendar el {{ $dia->locale('es')->isoFormat('dddd D') }} a las {{ $hora }}:00"><x-icono n="add_circle" /></a>
            @endif
            @foreach ($delMomento as $cita)
              <a class="semana-cita {{ strtolower($cita->estado) }}" data-medico="{{ $cita->rfc_profesional }}" href="{{ route('citas.index', ['ver' => $cita->id_cita]) }}">
                <span class="mono">{{ substr((string) $cita->horario, 0, 5) }}</span>
                <strong>{{ $cita->mascota->nombre ?? 'Mascota' }} · {{ $cita->tipo_cita }}</strong>
                {{ $cita->profesional->nombre ?? '—' }}
              </a>
            @endforeach
          </div>
        @endforeach
      @endforeach
    </div>
  </div>
</section>
@endsection
@push('scripts')
<script>
document.getElementById('semana-medico').addEventListener('change', (ev) => {
  document.querySelectorAll('.semana-cita').forEach((cita) => { cita.hidden = Boolean(ev.target.value) && cita.dataset.medico !== ev.target.value; });
});
</script>
@endpush
