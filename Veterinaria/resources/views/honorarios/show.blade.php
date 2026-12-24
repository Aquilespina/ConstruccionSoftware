@extends('dash.recepcion')
@section('page-title', 'Honorario #'.$honorario->id_honorario)
@section('volver')
  <a class="btn-secondary btn-small" href="{{ route('honorarios.honorarios.index') }}"><x-icono n="arrow_back" /> Honorarios</a>
@endsection
@push('styles')
<link rel="stylesheet" href="{{ asset('css/recepcion/honorarios.css') }}?v={{ filemtime(public_path('css/recepcion/honorarios.css')) }}">
@endpush
@section('content')
@php
  $saldo = max($saldoPendiente, 0);
  $porEstado = $detallesConEstado->countBy('estado_pago');
  $fecha = fn ($valor, $formato = 'd/m/Y') => $valor ? \Carbon\Carbon::parse($valor)->format($formato) : '—';
@endphp
<section id="mod-honorarios" class="module active">
  <div class="panel-card ficha">
    <span class="stat-icon tono-marca"><x-icono n="receipt_long" /></span>
    <div>
      <div class="fila-titulo">
        <h2 class="ficha-nombre">Honorario #{{ $honorario->id_honorario }}</h2>
        <span class="status-badge status-{{ strtolower($honorario->estado) }}">{{ $honorario->estado }}</span>
      </div>
      <p class="panel-texto">Registrado el {{ $fecha($honorario->fecha_ingreso) }} · Corte: {{ $fecha($honorario->fecha_corte) }}</p>
    </div>
    <div class="module-actions" style="margin-left: auto">
      <a href="{{ route('honorarios.honorarios.pdf', $honorario->id_honorario) }}" class="btn-outline" target="_blank"><x-icono n="download" /> Descargar PDF</a>
      @if ($honorario->estado !== 'Pagado')
        <button type="button" class="btn-secondary" onclick="editarHonorario({{ $honorario->id_honorario }})"><x-icono n="edit" /> Editar</button>
        <button type="button" class="btn-primary" onclick="abrirModalPagoShow({{ $honorario->id_honorario }})"><x-icono n="payments" /> Registrar Pago</button>
      @endif
    </div>
  </div>

  <div class="stats-grid">
    <x-indicador titulo="Subtotal" icono="receipt_long" tono="azul" :valor="'$'.number_format($honorario->subtotal, 2)" :nota="$detallesConEstado->count().' concepto(s)'" />
    <x-indicador titulo="Total pagado" icono="check_circle" :valor="'$'.number_format($totalPagadoReal, 2)" :nota="$pagos->count().' pago(s) registrado(s)'" />
    <x-indicador titulo="Saldo pendiente" icono="payments" :tono="$saldo > 0 ? 'ambar' : 'marca'" :valor="'$'.number_format($saldo, 2)" :nota="$saldo > 0 ? 'Por cobrar' : 'Liquidado'" />
  </div>

  <div class="panel-card">
    <x-barra texto="Progreso de pago" :valor="min($porcentajePagado, 100)" :maximo="100" :cifra="number_format($porcentajePagado, 1).'%'" />
  </div>

  <div class="panels-grid">
    @foreach ([
      ['Propietario', 'person', ['Nombre' => $honorario->propietario_nombre, 'Teléfono' => $honorario->propietario_telefono, 'Dirección' => $honorario->propietario_direccion]],
      ['Mascota', 'pets', ['Nombre' => $honorario->mascota_nombre, 'Especie y raza' => implode(' · ', array_filter([$honorario->especie, $honorario->raza])), 'Edad' => $honorario->edad ? $honorario->edad.' años' : null, 'Hospitalización' => $honorario->hospitalizacion_fecha ? 'Ingreso: '.$fecha($honorario->hospitalizacion_fecha, 'd/m/Y H:i') : 'Sin hospitalización asociada']],
    ] as [$titulo, $icono, $datos])
      <div class="panel-card">
        <div class="panel-header"><h3 class="panel-title"><x-icono :n="$icono" /> {{ $titulo }}</h3></div>
        <dl class="datos">
          @foreach ($datos as $campo => $valor)<div><dt>{{ $campo }}</dt><dd>{{ $valor ?: '—' }}</dd></div>@endforeach
        </dl>
      </div>
    @endforeach
  </div>

  <div class="panel-card">
    <div class="panel-header">
      <h3 class="panel-title">Conceptos del Honorario</h3>
      <div class="acciones">
        @foreach ($porEstado as $estado => $cantidad)<span class="status-badge status-{{ strtolower($estado) }}">{{ $cantidad }} {{ $estado }}</span>@endforeach
      </div>
    </div>
    <div class="table-container">
      <table class="data-table">
        <thead><tr><th>Concepto</th><th class="num">Cantidad</th><th class="num">Precio unitario</th><th class="num">Importe</th><th class="num">Pagado</th><th>Estado</th></tr></thead>
        <tbody>
          @foreach ($detallesConEstado as $detalle)
            <tr>
              <td class="dato">{{ $detalle->concepto }}</td>
              <td class="num">{{ $detalle->cantidad }}</td>
              <td class="num">${{ number_format($detalle->precio_unitario, 2) }}</td>
              <td class="num"><strong>${{ number_format($detalle->importe, 2) }}</strong></td>
              <td class="num">${{ number_format($detalle->monto_pagado ?? 0, 2) }}@if ($detalle->saldo_concepto > 0)<br><small>resta ${{ number_format($detalle->saldo_concepto, 2) }}</small>@endif</td>
              <td><span class="status-badge status-{{ strtolower($detalle->estado_pago) }}">{{ $detalle->estado_pago }}</span>@if ($detalle->fecha_pago)<br><small>{{ $fecha($detalle->fecha_pago) }}</small>@endif</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel-card">
    <div class="panel-header"><h3 class="panel-title">Historial de Pagos</h3></div>
    <div class="table-container">
      <table class="data-table">
        <thead><tr><th>Fecha</th><th>Método</th><th>Observaciones</th><th class="num">Monto</th></tr></thead>
        <tbody>
          @forelse ($pagos as $pago)
            <tr>
              <td>{{ $fecha($pago->fecha_pago, 'd/m/Y H:i') }}</td>
              <td>{{ ucfirst($pago->metodo_pago ?? '—') }}</td>
              <td>{{ $pago->observaciones ?? '—' }}</td>
              <td class="num"><strong>${{ number_format($pago->monto, 2) }}</strong></td>
            </tr>
          @empty
            <tr><td colspan="4" class="empty-state">Sin pagos registrados aún</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</section>

<!-- Modal de edición de honorario -->
<div id="modal-honorario" class="modal">
    <div class="modal-overlay" onclick="cerrarModalHonorario()"></div>
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h3>Editar Honorario</h3>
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
                                <option value="{{ $mascota['id'] }}" data-especie="{{ $mascota['especie'] }}">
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

                <div id="honorario-form-alert" style="display:none; margin-bottom:10px;" class="alert alert-warning">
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
                                            onclick="eliminarDetalle(this)">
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
            <button type="button" class="btn-primary" onclick="guardarHonorario()">Actualizar Honorario</button>
        </div>
    </div>
</div>

<!-- Modal de pago (autocontenido, carga datos vía AJAX) -->
<div id="modal-pago-show" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Registrar Pago</h3>
            <button class="modal-close" onclick="cerrarModalPagoShow()">&times;</button>
        </div>
        <div class="modal-body">
            <div id="info-pago-show" class="form-section"></div>
            <form id="form-pago-show">
                @csrf
                <input type="hidden" id="show-pago-id" name="id_honorario">
                <div class="form-row">
                    <div class="form-group">
                        <label for="show-pago-monto">Monto a Pagar *</label>
                        <input type="number" id="show-pago-monto" name="monto"
                               class="form-control" step="0.01" min="0.01" required placeholder="0.00">
                        <small class="form-text text-muted">Máximo: el saldo pendiente</small>
                    </div>
                    <div class="form-group">
                        <label for="show-pago-tipo">Tipo de Pago *</label>
                        <select id="show-pago-tipo" name="tipo_pago" class="form-control" required>
                            <option value="">Seleccionar tipo</option>
                            <option value="Efectivo">Efectivo</option>
                            <option value="Tarjeta">Tarjeta</option>
                            <option value="Transferencia">Transferencia</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="show-pago-notas">Notas (Opcional)</label>
                    <textarea id="show-pago-notas" name="notas" class="form-control" rows="2"
                              maxlength="500" placeholder="Notas adicionales..."></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarModalPagoShow()">Cancelar</button>
            <button type="button" class="btn-primary" id="btn-procesar-pago-show">Registrar Pago</button>
        </div>
    </div>
</div>

<script src="{{ asset('js/recepcion/honorarios.js') }}?v={{ filemtime(public_path('js/recepcion/honorarios.js')) }}"></script>
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    window.abrirModalPagoShow = function(idHonorario) {
        const modal = document.getElementById('modal-pago-show');
        document.getElementById('form-pago-show').reset();
        window.erroresFormulario.limpiar(document.getElementById('form-pago-show'));
        document.getElementById('show-pago-id').value = idHonorario;
        document.getElementById('info-pago-show').innerHTML = '<p class="panel-texto">Cargando información...</p>';

        fetch(`/recepcion/honorarios/${idHonorario}/info-pago`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken }
        })
        .then(window.leerRespuesta)
        .then(data => {
            const h = data.honorario;
            const inputMonto = document.getElementById('show-pago-monto');
            inputMonto.max = h.saldo_pendiente;
            inputMonto.placeholder = `Máx: $${parseFloat(h.saldo_pendiente).toFixed(2)}`;
            document.getElementById('info-pago-show').innerHTML = `
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:13px;">
                    <div><strong>Mascota:</strong> ${escaparHtml(h.mascota_nombre)}<br>
                         <strong>Propietario:</strong> ${escaparHtml(h.propietario_nombre)}</div>
                    <div><strong>Subtotal:</strong> $${parseFloat(h.subtotal).toFixed(2)}<br>
                         <strong>Saldo pendiente:</strong>
                         $${parseFloat(h.saldo_pendiente).toFixed(2)}</div>
                </div>`;
        })
        .catch((error) => { cerrarModalPagoShow(); window.avisar(error.message, 'error'); });

        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    };

    window.cerrarModalPagoShow = function() {
        document.getElementById('modal-pago-show').style.display = 'none';
        document.body.style.overflow = 'auto';
    };

    document.getElementById('btn-procesar-pago-show').addEventListener('click', function() {
        const form = document.getElementById('form-pago-show');
        if (!window.erroresFormulario.validar(form)) return;

        const idHonorario = document.getElementById('show-pago-id').value;
        const formData = new FormData(form);
        const btn = this;
        btn.textContent = 'Procesando...';
        btn.disabled = true;

        fetch(`/recepcion/honorarios/${idHonorario}/pago`, {
            method: 'POST',
            body: formData,
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken }
        })
        .then(window.leerRespuesta)
        .then(data => window.recargarConAviso(data.message))
        .catch(error => {
            window.mostrarErrorGuardar(form, error);
            btn.textContent = 'Registrar Pago';
            btn.disabled = false;
        });
    });

    // Cerrar al click fuera del modal
    document.getElementById('modal-pago-show').addEventListener('click', function(e) {
        if (e.target === this) cerrarModalPagoShow();
    });
</script>
@endsection
