@extends('dash.recepcion')
@section('page-title', 'Reporte Diario · '.\Carbon\Carbon::parse($hoy)->locale('es')->isoFormat('D MMM YYYY'))
@section('volver')
  <a class="btn-secondary btn-small" href="{{ route('hospitalizaciones.index') }}"><x-icono n="arrow_back" /> Hospitalizaciones</a>
@endsection
@section('content')
@php($conNota = $activos->where('con_nota_hoy', true)->count())
<section class="module active">
  <x-encabezado titulo="Reporte Diario de Hospitalizaciones" :texto="'Corte actualizado: '.now()->format('H:i').' hrs'">
    <a href="{{ route('hospitalizaciones.reporte-diario-pdf') }}" target="_blank" class="btn-outline"><x-icono n="download" /> Exportar PDF</a>
    <button type="button" class="btn-primary" onclick="window.print()"><x-icono n="print" /> Imprimir reporte</button>
  </x-encabezado>

  <div class="stats-grid">
    <x-indicador titulo="Pacientes activos" icono="pets" :valor="$activos->count()" :nota="$activos->where('estado', 'Tratamiento')->count().' en tratamiento · '.$activos->where('estado', 'Internado')->count().' internados'" />
    <x-indicador titulo="Ingresos de hoy" icono="add_circle" tono="azul" :valor="$ingresosHoy->count()" nota="Nuevas hospitalizaciones" />
    <x-indicador titulo="Con nota de hoy" icono="clinical_notes" :valor="$conNota.' / '.$activos->count()" nota="Pacientes activos revisados" />
    <x-indicador titulo="Altas de hoy" icono="check_circle" tono="ambar" :valor="$altasHoy->count()" nota="Pacientes dados de alta" />
  </div>

  <div class="panels-grid">
    <div class="panel-card">
      <h3 class="panel-title">Días de estancia</h3>
      <p class="panel-texto" style="margin-bottom: 1rem">Pacientes activos con más tiempo hospitalizados</p>
      @forelse ($activos->sortByDesc('dias')->take(5) as $paciente)
        <x-barra :texto="$paciente->mascota.' (#'.$paciente->id_hospitalizacion.')'" :valor="$paciente->dias" :maximo="max(1, $activos->max('dias'))" :cifra="$paciente->dias === 0 ? 'hoy' : $paciente->dias.' d'" />
      @empty
        <p class="empty-state">No hay pacientes activos.</p>
      @endforelse
    </div>
    <div class="panel-card">
      <h3 class="panel-title">Pacientes por especie</h3>
      <p class="panel-texto" style="margin-bottom: 1rem">Distribución de los pacientes activos</p>
      @forelse ($activos->countBy(fn ($p) => ucfirst((string) $p->especie) ?: 'Sin especie')->sortDesc() as $especie => $cantidad)
        <x-barra :texto="$especie" :valor="$cantidad" :maximo="$activos->count()" />
      @empty
        <p class="empty-state">No hay pacientes activos.</p>
      @endforelse
    </div>
  </div>

  <div class="panel-card">
    <h3 class="panel-title">Detalle de Pacientes en Guardia ({{ $activos->count() }})</h3>
    <p class="panel-texto" style="margin-bottom: 1rem">Estado, última nota y contacto del propietario</p>
    <div class="lista">
      @forelse ($activos as $p)
        <a class="fila" href="{{ route('hospitalizaciones.show', $p->id_hospitalizacion) }}">
          <span class="stat-icon tono-{{ $p->estado === 'Tratamiento' ? 'azul' : 'ambar' }}"><x-icono :n="$p->estado === 'Tratamiento' ? 'healing' : 'local_hospital'" /></span>
          <div class="fila-cuerpo">
            <div class="fila-titulo">#{{ $p->id_hospitalizacion }} {{ $p->mascota }} · {{ implode(' ', array_filter([$p->especie, $p->raza])) }} <span class="status-badge status-{{ strtolower($p->estado) }}">{{ $p->estado }}</span></div>
            <p class="fila-texto">Propietario: {{ $p->propietario }}{{ $p->telefono ? " ({$p->telefono})" : '' }}</p>
            @if ($p->ultima)<p class="fila-texto"><strong>Última nota:</strong> {{ $p->ultima['texto'] }}</p>@endif
          </div>
          <div class="fila-dato mono">@if ($p->ultima)Último control<br>{{ $p->ultima['fecha'] }}@else Sin notas @endif</div>
        </a>
      @empty
        <p class="empty-state">No hay pacientes activos en este momento.</p>
      @endforelse
    </div>
  </div>

  <div class="panels-grid">
    @foreach ([['Ingresos de Hoy', $ingresosHoy, 'fecha_ingreso', 'Sin ingresos registrados hoy.'], ['Altas de Hoy', $altasHoy, 'fecha_egreso', 'Sin altas registradas hoy.']] as [$titulo, $pacientes, $campo, $vacio])
      <div class="panel-card">
        <h3 class="panel-title" style="margin-bottom: 1rem">{{ $titulo }} ({{ $pacientes->count() }})</h3>
        <div class="lista">
          @forelse ($pacientes as $p)
            <a class="fila" href="{{ route('hospitalizaciones.show', $p->id_hospitalizacion) }}">
              <div class="fila-cuerpo"><div class="fila-titulo">#{{ $p->id_hospitalizacion }} {{ $p->mascota }}</div><p class="fila-texto">{{ $p->propietario }}{{ $p->telefono ? " · {$p->telefono}" : '' }}</p></div>
              <div class="fila-dato mono">{{ \Carbon\Carbon::parse($p->$campo)->format('H:i') }}</div>
            </a>
          @empty
            <p class="empty-state">{{ $vacio }}</p>
          @endforelse
        </div>
      </div>
    @endforeach
  </div>
</section>
@endsection
