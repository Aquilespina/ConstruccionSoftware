@extends('dash.recepcion')
@section('page-title', "Hospitalización #{$h->id_hospitalizacion} · {$h->mascota_nombre}")
@section('volver')
  <a class="btn-secondary btn-small" href="{{ route('hospitalizaciones.index') }}"><x-icono n="arrow_back" /> Hospitalizaciones</a>
@endsection
@section('content')
@php
  $saldo = (float) $honorarios->sum('saldo_pendiente');
  $activa = $h->estado !== 'Alta';
@endphp
<section class="module active">
  <div class="panel-card ficha">
    <span class="stat-icon tono-marca"><x-icono n="local_hospital" /></span>
    <div>
      <div class="fila-titulo">
        <h2 class="ficha-nombre">{{ $h->mascota_nombre }}</h2>
        <span class="status-badge status-{{ strtolower($h->estado) }}">{{ $h->estado }}</span>
      </div>
      <p class="panel-texto">{{ implode(' · ', array_filter([ucfirst((string) $h->especie), $h->raza, $h->edad !== null ? $h->edad.' años' : null])) }}</p>
    </div>
    <div class="ficha-lado">
      <div class="rotulo">Propietario responsable</div>
      <strong>{{ $h->propietario_nombre }}</strong>
      @if ($h->propietario_telefono)<div class="mono panel-texto">{{ $h->propietario_telefono }}</div>@endif
    </div>
    <div class="module-actions">
      @if ($h->propietario_telefono)
        <a class="btn-outline" href="tel:{{ preg_replace('/[^\d+]/', '', $h->propietario_telefono) }}"><x-icono n="call" /> Llamar</a>
      @endif
      @if ($activa)
        <button type="button" class="btn-secondary" onclick="editarHospitalizacion({{ $h->id_hospitalizacion }})"><x-icono n="edit" /> Agregar nota</button>
        <button type="button" class="btn-primary" onclick="editarHospitalizacion({{ $h->id_hospitalizacion }}, 'Alta')"><x-icono n="check_circle" /> Dar de alta</button>
      @endif
    </div>
  </div>

  <div class="stats-grid">
    <x-indicador titulo="Tiempo de estancia" icono="schedule" tono="ambar" :valor="$estancia->days.' d '.$estancia->h.' h'" :nota="'Ingreso: '.\Carbon\Carbon::parse($h->fecha_ingreso)->format('d/m/Y H:i')" />
    <x-indicador titulo="Egreso" icono="check_circle" :valor="$h->fecha_egreso ? \Carbon\Carbon::parse($h->fecha_egreso)->format('d/m/Y') : '—'" :nota="$h->fecha_egreso ? \Carbon\Carbon::parse($h->fecha_egreso)->format('H:i').' hrs' : 'Sigue hospitalizado'" />
    <x-indicador titulo="Último peso" icono="monitor_weight" tono="azul" :valor="$peso ? (float) $peso.' kg' : '—'" nota="Registrado en la clínica" />
    <x-indicador titulo="Saldo pendiente" icono="payments" :tono="$saldo > 0 ? 'ambar' : 'marca'" :valor="'$'.number_format($saldo, 2)" :nota="$honorarios->isEmpty() ? 'Sin honorarios vinculados' : $honorarios->count().' honorario(s) vinculado(s)'" />
  </div>

  <div class="panel-card">
    <div class="panel-header">
      <div>
        <h3 class="panel-title">Bitácora de Turnos y Cuidados</h3>
        <p class="panel-texto">Notas de la hospitalización, de la más reciente a la más antigua</p>
      </div>
      <x-filtro-lista lista="bitacora" :total="count($bitacora)" :opciones="['nota' => 'Observaciones', 'estado' => 'Cambios de estado']" />
    </div>
    <div class="lista" id="bitacora">
      @forelse ($bitacora as $nota)
        <div class="fila" data-tipo="{{ $nota['tipo'] }}">
          <span class="stat-icon tono-{{ $nota['tipo'] === 'estado' ? 'marca' : 'azul' }}"><x-icono :n="$nota['tipo'] === 'estado' ? 'local_hospital' : 'clinical_notes'" /></span>
          <div class="fila-cuerpo">
            <div class="fila-titulo">{{ $nota['tipo'] === 'estado' ? $nota['titulo'] : 'Observación' }} <span class="etiqueta">{{ $nota['tipo'] === 'estado' ? 'Estado' : $nota['titulo'] }}</span></div>
            <p class="fila-texto">{{ $nota['texto'] }}</p>
          </div>
          <div class="fila-dato mono">{{ $nota['fecha'] }}</div>
        </div>
      @empty
        <p class="empty-state">Aún no hay notas registradas.</p>
      @endforelse
    </div>
  </div>

  @if ($honorarios->isNotEmpty())
    <div class="panel-card">
      <h3 class="panel-title" style="margin-bottom: 1rem">Honorarios vinculados</h3>
      <div class="lista">
        @foreach ($honorarios as $honorario)
          <a class="fila" href="{{ route('honorarios.honorarios.show', $honorario->id_honorario) }}">
            <span class="stat-icon tono-marca"><x-icono n="receipt_long" /></span>
            <div class="fila-cuerpo"><div class="fila-titulo">Honorario #{{ $honorario->id_honorario }} <span class="status-badge status-{{ strtolower($honorario->estado) }}">{{ $honorario->estado }}</span></div>
              <p class="fila-texto">Total ${{ number_format($honorario->subtotal, 2) }} · Pagado ${{ number_format($honorario->total_pagado, 2) }}</p></div>
            <div class="fila-dato">Saldo<br><strong>${{ number_format($honorario->saldo_pendiente, 2) }}</strong></div>
          </a>
        @endforeach
      </div>
    </div>
  @endif

  @include('hospitalizaciones.partials.editar')
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/recepcion/hospitalizaciones.js') }}?v={{ filemtime(public_path('js/recepcion/hospitalizaciones.js')) }}"></script>
@endpush
