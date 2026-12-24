@extends('dash.recepcion')
@section('page-title', 'Expediente · '.$mascota->nombre)
@section('volver')
  <a class="btn-secondary btn-small" href="{{ route('recepcion.expedientes') }}"><x-icono n="arrow_back" /> Expedientes</a>
@endsection
@section('content')
@php($ultima = $atendidas->first())
<section class="module active">
  <div class="panel-card ficha">
    <span class="stat-icon tono-marca"><x-icono :n="\App\Support\Iconos::especie($mascota->especie)" /></span>
    <div>
      <div class="fila-titulo">
        <h2 class="ficha-nombre">{{ $mascota->nombre }}</h2>
        <span class="status-badge {{ $mascota->estado === 'activo' ? 'status-active' : 'status-inactive' }}">{{ $mascota->estado }}</span>
        <span class="mono panel-texto">EXP-{{ str_pad($mascota->id_mascota, 3, '0', STR_PAD_LEFT) }}</span>
      </div>
      <p class="panel-texto">{{ implode(' · ', array_filter([ucfirst((string) $mascota->especie), $mascota->raza, ucfirst((string) $mascota->sexo), $mascota->edad !== null ? $mascota->edad.' años' : null])) }}</p>
    </div>
    <div class="ficha-lado">
      <div class="rotulo">Propietario responsable</div>
      <strong>{{ $mascota->propietario->nombre ?? 'Sin propietario' }}</strong>
      @if ($mascota->propietario?->telefono)<div class="mono panel-texto">{{ $mascota->propietario->telefono }}</div>@endif
    </div>
    <div class="module-actions"><button type="button" class="btn-outline" onclick="window.print()"><x-icono n="print" /> Imprimir expediente</button></div>
  </div>

  <div class="stats-grid">
    <x-indicador titulo="Peso actual" icono="monitor_weight"
      :valor="$pesos->isNotEmpty() ? $pesos->last()['valor'].' kg' : ($mascota->peso ? (float) $mascota->peso.' kg' : '—')"
      :nota="$pesos->isNotEmpty() ? 'Medido el '.$pesos->last()['fecha'] : 'Según su registro'" />
    <x-indicador titulo="Consultas" icono="medical_services" tono="azul" :valor="$atendidas->count()" :nota="$ultima ? 'Última: '.$ultima->fecha->format('d/m/Y') : 'Sin visitas atendidas'" />
    <x-indicador titulo="Recetas" icono="prescriptions" :valor="$mascota->recetas->count()" :nota="$mascota->recetas->isNotEmpty() ? 'Última: '.$mascota->recetas->max('fecha')->format('d/m/Y') : 'Ninguna emitida'" />
    <x-indicador titulo="Hospitalizaciones" icono="local_hospital" tono="ambar" :valor="$mascota->hospitalizaciones->count()" :nota="$mascota->hospitalizaciones->isNotEmpty() ? 'Última: '.\Carbon\Carbon::parse($mascota->hospitalizaciones->max('fecha_ingreso'))->format('d/m/Y') : 'Ninguna'" />
  </div>

  <div class="panels-grid">
    <div class="panel-card ancho-7">
      <h3 class="panel-title">Evolución de Peso (kg)</h3>
      <p class="panel-texto">Peso anotado en las últimas visitas atendidas</p>
      @if ($pesos->count() > 1)
        <div class="grafica" id="grafica-peso" data-puntos='@json($pesos)'></div>
      @else
        <p class="empty-state">Hacen falta al menos dos visitas con el peso anotado para ver su evolución.</p>
      @endif
    </div>
    <div class="panel-card ancho-5">
      <h3 class="panel-title">Motivos de Atención</h3>
      <p class="panel-texto" style="margin-bottom: 1rem">Distribución de {{ $atendidas->count() }} consultas atendidas</p>
      @forelse ($motivos as $motivo => $veces)
        <x-barra :texto="$motivo" :valor="$veces" :maximo="$atendidas->count()" />
      @empty
        <p class="empty-state">Aún no hay consultas atendidas.</p>
      @endforelse
    </div>
  </div>

  @if ($mascota->historial_medico)
    <div class="panel-card">
      <h3 class="panel-title">Antecedentes</h3>
      <p class="fila-texto">{{ $mascota->historial_medico }}</p>
    </div>
  @endif

  <div class="panel-card">
    <div class="panel-header">
      <div>
        <h3 class="panel-title">Línea de Tiempo Clínica</h3>
        <p class="panel-texto">Eventos médicos del más reciente al más antiguo</p>
      </div>
      <x-filtro-lista lista="linea-tiempo" :total="$eventos->count()" :opciones="['consulta' => 'Consultas', 'receta' => 'Recetas', 'hospitalizacion' => 'Hospitalización']" />
    </div>
    <div class="lista" id="linea-tiempo">
      @forelse ($eventos as $evento)
        <{{ isset($evento['url']) ? 'a href='.$evento['url'] : 'div' }} class="fila" data-tipo="{{ $evento['tipo'] }}">
          <span class="stat-icon tono-{{ $evento['tono'] }}"><x-icono :n="$evento['icono']" /></span>
          <div class="fila-cuerpo">
            <div class="fila-titulo">{{ $evento['titulo'] }} <span class="etiqueta">{{ $evento['etiqueta'] }}</span></div>
            @if ($evento['texto'])<p class="fila-texto">{{ $evento['texto'] }}</p>@endif
          </div>
          <div class="fila-dato mono">{{ $evento['fecha'] }}@if ($evento['dato'])<br>{{ $evento['dato'] }}@endif</div>
        </{{ isset($evento['url']) ? 'a' : 'div' }}>
      @empty
        <p class="empty-state">Esta mascota aún no tiene consultas, recetas ni hospitalizaciones.</p>
      @endforelse
    </div>
  </div>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/graficas.js') }}?v={{ filemtime(public_path('js/graficas.js')) }}"></script>
<script>
const zonaPeso = document.getElementById('grafica-peso');
if (zonaPeso) {
  const puntos = JSON.parse(zonaPeso.dataset.puntos);
  window.graficas.lineas(zonaPeso, puntos.map((p) => p.fecha), [{ nombre: 'Peso', color: 'var(--primary)', valores: puntos.map((p) => p.valor) }], { unidad: ' kg', desdeCero: false });
}
</script>
@endpush
