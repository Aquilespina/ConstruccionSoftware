@extends('dash.recepcion')
@section('page-title', 'Honorarios')
@push('styles')
  <link rel="stylesheet" href="{{ asset('css/recepcion/honorarios.css') }}?v={{ filemtime(public_path('css/recepcion/honorarios.css')) }}">
  <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush
@section('content')
<section id="mod-honorarios" class="module active">
  <x-encabezado titulo="Gestión de Honorarios" texto="Control de cobros, abonos parciales y saldos pendientes.">
    <button type="button" class="btn-primary" id="btn-nuevo-honorario"><x-icono n="add_circle" /> Nuevo Honorario</button>
    <a href="{{ route('honorarios.honorarios.reporte') }}" class="btn-outline"><x-icono n="bar_chart" /> Reporte General</a>
  </x-encabezado>

  <div class="stats-grid">
    <x-indicador titulo="Total pendiente" icono="payments" tono="ambar" :valor="'$'.number_format($indicadores['pendiente'], 2)" :nota="$indicadores['porCobrar'].' con saldo por cobrar'" />
    <x-indicador titulo="Cobrado este mes" icono="check_circle" :valor="'$'.number_format($indicadores['cobradoMes'], 2)" nota="Pagos recibidos" />
    <x-indicador titulo="Pagos parciales" icono="account_balance_wallet" tono="azul" :valor="'$'.number_format($indicadores['parciales'], 2)" :nota="$indicadores['enProceso'].' en proceso'" />
    <x-indicador titulo="Total honorarios" icono="receipt_long" :valor="$honorarios->count()" nota="Registrados en caja" />
  </div>

    <div class="filters-bar">
        <div class="search-filter">
            <div class="search-wrapper">
                <input type="text" placeholder="Buscar folio, mascota o propietario..." class="search-input" id="search-honorarios">
            </div>
        </div>
        <div class="filter-actions">
            <select class="filter-select" id="filter-estado">
                <option value="">Todos los estados</option>
                <option value="Pendiente">Pendiente</option>
                <option value="Parcial">Parcial</option>
                <option value="Pagado">Pagado</option>
            </select>
            <select class="filter-select" id="filter-mascota">
                <option value="">Todas las mascotas</option>
                @foreach($mascotas as $mascota)
                    <option value="{{ $mascota['id'] }}">{{ $mascota['display_name'] }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="table-container">
      <table class="data-table">
        <thead><tr><th>Folio</th><th>Paciente y propietario</th><th>Fecha</th><th class="num">Subtotal</th><th class="num">Pagado</th><th class="num">Saldo</th><th>Estado</th><th>Acciones</th></tr></thead>
        <tbody>
          @foreach ($honorarios as $honorario)
            <tr data-id="{{ $honorario->id_honorario }}" data-mascota="{{ $honorario->id_mascota }}" data-estado="{{ $honorario->estado }}"
                data-texto="{{ mb_strtolower($honorario->id_honorario.' '.$honorario->mascota_nombre.' '.$honorario->propietario_nombre) }}">
              <td class="dato">#{{ $honorario->id_honorario }}</td>
              <td><span class="dato">{{ $honorario->mascota_nombre }}</span> <small>· {{ $honorario->especie }}</small><br><small>{{ $honorario->propietario_nombre }}</small></td>
              <td>{{ $honorario->fecha_ingreso ? \Carbon\Carbon::parse($honorario->fecha_ingreso)->format('d/m/Y') : '—' }}</td>
              <td class="num">${{ number_format($honorario->subtotal, 2) }}</td>
              <td class="num total-pagado">${{ number_format($honorario->total_pagado, 2) }}</td>
              <td class="num saldo-pendiente"><strong>${{ number_format($honorario->saldo_pendiente, 2) }}</strong></td>
              <td><span class="status-badge status-{{ strtolower($honorario->estado) }}">{{ $honorario->estado }}</span></td>
              <td>
                <div class="action-buttons">
                  @if ($honorario->estado !== 'Pagado')
                    <button type="button" class="btn-primary" onclick="abrirModalPago({{ $honorario->id_honorario }})">Cobrar</button>
                    <button type="button" class="btn-secondary" onclick="editarHonorario({{ $honorario->id_honorario }})">Editar</button>
                  @else
                    <a class="btn-secondary" href="{{ route('honorarios.honorarios.pdf', $honorario->id_honorario) }}" target="_blank"><x-icono n="download" /> Recibo</a>
                  @endif
                  <a class="btn-outline" href="{{ route('honorarios.honorarios.show', $honorario->id_honorario) }}">Ver</a>
                </div>
              </td>
            </tr>
          @endforeach
          <tr id="fila-sin-resultados" @if ($honorarios->isNotEmpty()) style="display:none;" @endif>
            <td colspan="8" class="empty-state">{{ $honorarios->isEmpty() ? 'Aún no hay honorarios. Usa «Nuevo Honorario» para registrar el primero.' : 'No hay honorarios que coincidan con los filtros.' }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal para nuevo honorario -->
    <div id="modal-honorario" class="modal">
        <div class="modal-overlay" onclick="cerrarModalHonorario()"></div>
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h3>Nuevo Honorario</h3>
                <button class="modal-close" onclick="cerrarModalHonorario()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="form-honorario" action="{{ route('honorarios.honorarios.store') }}" method="POST">
                    @csrf
                    <div class="form-row">
                        <div class="form-group">
                            <label for="honorario-mascota">Mascota *</label>
                            <select id="honorario-mascota" name="id_mascota" class="form-control" required>
                                <option value="">Seleccionar mascota</option>
                                @foreach($mascotas as $mascota)
                                    <option value="{{ $mascota['id'] }}" 
                                            data-especie="{{ $mascota['especie'] }}">
                                        {{ $mascota['display_name'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="honorario-hospitalizacion">Hospitalización (Opcional)</label>
                            <select id="honorario-hospitalizacion" name="id_hospitalizacion" class="form-control">
                                <option value="">Sin hospitalización relacionada</option>
                                @foreach($hospitalizaciones as $hosp)
                                    <option value="{{ $hosp->id_hospitalizacion }}">
                                        {{ $hosp->mascota_nombre }} - {{ \Carbon\Carbon::parse($hosp->fecha_ingreso)->format('d/m/Y') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="honorario-fecha-ingreso">Fecha de Ingreso *</label>
                            <input type="date" id="honorario-fecha-ingreso" name="fecha_ingreso"
                                   class="form-control" value="{{ date('Y-m-d') }}"
                                   min="{{ date('Y-m-d') }}" readonly tabindex="-1"
                                   onkeydown="return false" onpaste="return false"
                                   style="background-color: #f1f5f9; cursor: not-allowed;"
                                   title="La fecha de ingreso se registra automáticamente con la fecha actual" required>
                            <small class="form-text text-muted">Se registra automáticamente con la fecha actual</small>
                        </div>
                        <div class="form-group">
                            <label for="honorario-fecha-corte">Fecha de Corte</label>
                            <input type="date" id="honorario-fecha-corte" name="fecha_corte"
                                   class="form-control" min="{{ date('Y-m-d') }}"
                                   title="La fecha de corte no puede ser anterior a la fecha de ingreso">
                            <small class="form-text text-muted">Opcional. No puede ser anterior a la fecha de ingreso</small>
                        </div>
                    </div>
                    
                    <div id="honorario-form-alert" style="display:none; margin-bottom: 10px;"
                         class="alert alert-warning">
                        <span id="honorario-form-alert-msg"></span>
                    </div>

                    <div class="form-section">
                        <div class="section-header">
                            <h4>Detalles del Honorario</h4>
                            <button type="button" class="btn-secondary btn-small" onclick="agregarDetalle()">
                                + Agregar Concepto
                            </button>
                        </div>
                        <div id="detalles-container">
                            <div class="detalle-item" data-index="0">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Concepto *</label>
                                        <input type="text" name="detalles[0][concepto]"
                                               class="form-control concepto-input"
                                               placeholder="Descripción del servicio"
                                               maxlength="200" pattern=".*\S.*"
                                               title="El concepto es obligatorio y no puede contener solo espacios" required>
                                        <div class="concepto-suggestions"></div>
                                    </div>
                                    <div class="form-group form-group-small">
                                        <label>Cantidad *</label>
                                        <input type="number" name="detalles[0][cantidad]"
                                               class="form-control cantidad-input"
                                               min="1" max="9999" step="1" value="1" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Precio Unitario *</label>
                                        <input type="number" name="detalles[0][precio_unitario]"
                                               class="form-control precio-input"
                                               step="0.01" min="0.01" max="999999.99" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Importe</label>
                                        <input type="text" class="form-control importe-display" readonly>
                                    </div>
                                    <div class="form-group form-group-actions">
                                        <button type="button" class="btn-danger btn-small" 
                                                onclick="eliminarDetalle(this)" style="margin-top: 25px;">
                                            ×
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="total-section">
                            <div class="total-row">
                                <strong>Subtotal: $<span id="subtotal-display">0.00</span></strong>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="cerrarModalHonorario()">Cancelar</button>
                <button type="button" class="btn-primary" onclick="guardarHonorario()">Registrar Honorario</button>
            </div>
        </div>
    </div>

    <!-- Modal para registrar pago -->
    <div id="modal-pago" class="modal">
        <div class="modal-overlay" onclick="cerrarModalPago()"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3>Registrar Pago</h3>
                <button class="modal-close" onclick="cerrarModalPago()">&times;</button>
            </div>
            <div class="modal-body">
                <div id="info-honorario-pago" class="info-card" style="margin-bottom: 20px;">
                    <!-- Información del honorario se llenará dinámicamente -->
                </div>
                
                <form id="form-pago">
                    @csrf
                    <input type="hidden" id="pago-id-honorario" name="id_honorario">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="pago-monto">Monto a Pagar *</label>
                            <input type="number" id="pago-monto" name="monto" 
                                   class="form-control" step="0.01" min="0.01" required
                                   placeholder="0.00">
                            <small class="form-text text-muted">Ingrese el monto total que pagará el cliente</small>
                        </div>
                        <div class="form-group">
                            <label for="pago-tipo">Tipo de Pago *</label>
                            <select id="pago-tipo" name="tipo_pago" class="form-control" required>
                                <option value="">Seleccionar tipo</option>
                                <option value="Efectivo">Efectivo</option>
                                <option value="Tarjeta">Tarjeta</option>
                                <option value="Transferencia">Transferencia</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="pago-notas">Notas (Opcional)</label>
                        <textarea id="pago-notas" name="notas" class="form-control" rows="3"
                                  maxlength="500"
                                  placeholder="Notas adicionales sobre el pago..."></textarea>
                        <small class="form-text text-muted">Máximo 500 caracteres</small>
                    </div>

                    <div class="pago-preview" id="pago-preview" style="display: none;">
                        <h4>Vista Previa del Pago</h4>
                        <div class="preview-content">
                            <!-- Se llenará dinámicamente -->
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="cerrarModalPago()">Cancelar</button>
                <button type="button" class="btn-primary" onclick="procesarPago()">Registrar Pago</button>
            </div>
        </div>
    </div>
</section>

<script src="{{ asset('js/recepcion/honorarios.js') }}?v={{ filemtime(public_path('js/recepcion/honorarios.js')) }}"></script>
@endsection