@extends('dash.recepcion')
@section('page-title', 'Reporte de Honorarios')
@section('volver')
  <a class="btn-secondary btn-small" href="{{ route('honorarios.honorarios.index') }}"><x-icono n="arrow_back" /> Honorarios</a>
@endsection
@section('content')
@php
  $pesos = fn ($monto) => '$'.number_format($monto, 2);
  $fecha = fn ($valor, $formato = 'd/m/Y') => \Carbon\Carbon::parse($valor)->format($formato);
@endphp
<section id="mod-honorarios" class="module active">
  <x-encabezado titulo="Reporte General de Honorarios" texto="Análisis financiero y de cobranza de la clínica.">
    <a href="{{ route('honorarios.honorarios.reporte-pdf', array_filter(['desde' => $desde, 'hasta' => $hasta])) }}" target="_blank" class="btn-outline"><x-icono n="download" /> Exportar PDF</a>
  </x-encabezado>

  <form method="GET" action="{{ route('honorarios.honorarios.reporte') }}" class="filters-bar">
    <div class="module-actions">
      <label for="rpt-desde">Desde</label>
      <input type="date" id="rpt-desde" name="desde" class="form-control" value="{{ $desde }}" max="{{ date('Y-m-d') }}">
      <label for="rpt-hasta">Hasta</label>
      <input type="date" id="rpt-hasta" name="hasta" class="form-control" value="{{ $hasta }}" max="{{ date('Y-m-d') }}">
      <button type="submit" class="btn-primary">Aplicar</button>
      @if ($desde || $hasta)<a href="{{ route('honorarios.honorarios.reporte') }}" class="btn-secondary">Limpiar</a>@endif
    </div>
    <span class="etiqueta">{{ $desde || $hasta ? ($desde ? $fecha($desde) : 'Inicio').' al '.($hasta ? $fecha($hasta) : 'hoy') : 'Todos los registros' }}</span>
  </form>

  <div class="stats-grid">
    <x-indicador titulo="Total honorarios" icono="receipt_long" tono="azul" :valor="number_format($stats->total_honorarios)" :nota="$stats->total_pendiente_count.' pendientes · '.$stats->total_parcial_count.' parciales · '.$stats->total_pagado_count.' pagados'" />
    <x-indicador titulo="Facturado" icono="bar_chart" :valor="$pesos($stats->total_subtotal)" nota="Suma de los subtotales" />
    <x-indicador titulo="Cobrado" icono="check_circle" :valor="$pesos($stats->total_pagado)" :nota="$stats->porcentaje_cobranza.'% de cobranza'" />
    <x-indicador titulo="Por cobrar" icono="payments" tono="ambar" :valor="$pesos($stats->total_pendiente)" nota="Saldo pendiente" />
  </div>

  <div class="panels-grid">
    <div class="panel-card">
      <h3 class="panel-title">Cobranza por estado</h3>
      <p class="panel-texto" style="margin-bottom: 1rem">Lo cobrado de lo facturado en cada estado</p>
      @forelse ($porEstado as $fila)
        <x-barra :texto="$fila->estado.' ('.$fila->cantidad.')'" :valor="$fila->total_pagado" :maximo="$fila->total_subtotal" :cifra="$pesos($fila->total_pagado).' de '.$pesos($fila->total_subtotal)" />
      @empty
        <p class="empty-state">Sin datos en el período</p>
      @endforelse
    </div>
    <div class="panel-card">
      <h3 class="panel-title">Servicios más facturados</h3>
      <p class="panel-texto" style="margin-bottom: 1rem">Importe total y veces que se cobró cada concepto</p>
      @forelse ($topConceptos as $concepto)
        <x-barra :texto="$concepto->concepto.' × '.$concepto->veces" :valor="$concepto->total_facturado" :maximo="$topConceptos->max('total_facturado')" :cifra="$pesos($concepto->total_facturado)" />
      @empty
        <p class="empty-state">Sin datos en el período</p>
      @endforelse
    </div>
  </div>

  <div class="panel-card">
    <div class="panel-header"><h3 class="panel-title">Propietarios con mayor saldo pendiente</h3></div>
    <div class="table-container">
      <table class="data-table">
        <thead><tr><th>Propietario</th><th>Teléfono</th><th class="num">Honorarios</th><th class="num">Saldo pendiente</th></tr></thead>
        <tbody>
          @forelse ($topDeudores as $deudor)
            <tr><td class="dato">{{ $deudor->propietario }}</td><td>{{ $deudor->telefono ?? '—' }}</td><td class="num">{{ $deudor->num_honorarios }}</td><td class="num"><strong>{{ $pesos($deudor->total_pendiente) }}</strong></td></tr>
          @empty
            <tr><td colspan="4" class="empty-state">No hay saldos pendientes en el período</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="panels-grid">
    <div class="panel-card">
      <h3 class="panel-title" style="margin-bottom: 1rem">Deuda más antigua</h3>
      <div class="lista">
        @forelse ($masAntiguos as $h)
          @php($dias = (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($h->fecha_ingreso)->startOfDay(), true))
          <a class="fila" href="{{ route('honorarios.honorarios.show', $h->id_honorario) }}">
            <div class="fila-cuerpo">
              <div class="fila-titulo">#{{ $h->id_honorario }} {{ $h->mascota_nombre }} <span class="status-badge {{ $dias > 60 ? 'status-cancelled' : ($dias > 30 ? 'status-pending' : '') }}">{{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}</span></div>
              <p class="fila-texto">{{ $h->propietario_nombre }}</p>
            </div>
            <strong class="fila-dato">{{ $pesos($h->saldo_pendiente) }}</strong>
          </a>
        @empty
          <p class="empty-state">No hay deuda pendiente</p>
        @endforelse
      </div>
    </div>
    <div class="panel-card">
      <h3 class="panel-title" style="margin-bottom: 1rem">Últimos pagos recibidos</h3>
      <div class="lista">
        @forelse ($pagosRecientes as $pago)
          <a class="fila" href="{{ route('honorarios.honorarios.show', $pago->id_honorario) }}">
            <div class="fila-cuerpo">
              <div class="fila-titulo">{{ $pago->mascota_nombre }} <span class="etiqueta">{{ ucfirst($pago->metodo_pago ?? '—') }}</span></div>
              <p class="fila-texto">{{ $pago->propietario_nombre }}</p>
            </div>
            <div class="fila-dato"><strong>{{ $pesos($pago->monto) }}</strong><br>{{ $fecha($pago->fecha_pago, 'd/m/Y H:i') }}</div>
          </a>
        @empty
          <p class="empty-state">Sin pagos registrados en el período</p>
        @endforelse
      </div>
    </div>
  </div>
</section>
@endsection
