<!-- Reportes Module -->
<section id="mod-reportes" class="module">
  <x-encabezado titulo="Reportes del Sistema" texto="Actividad clínica, finanzas, inventario y equipo en el período elegido.">
    <div class="pastillas" id="repPeriodos" role="group" aria-label="Período">
      <button type="button" data-dias="7" aria-pressed="false">7 días</button>
      <button type="button" data-dias="30" aria-pressed="false">30 días</button>
      <button type="button" data-dias="90" aria-pressed="false">Trimestre</button>
    </div>
    <label for="repDesde">Desde</label>
    <input type="date" id="repDesde" class="form-control" value="{{ now()->startOfMonth()->toDateString() }}" required>
    <label for="repHasta">Hasta</label>
    <input type="date" id="repHasta" class="form-control" value="{{ now()->endOfMonth()->toDateString() }}" required>
  </x-encabezado>

  <div class="stats-grid">
    <x-indicador titulo="Citas del período" icono="stethoscope" tono="azul" nota="Sin contar canceladas" data-cifra="consultas" />
    <x-indicador titulo="Balance neto" icono="account_balance_wallet" tono="verde" nota="Ingresos menos gastos" data-cifra="balance" />
    <x-indicador titulo="Alertas de inventario" icono="warning" tono="ambar" nota="En su mínimo o por debajo" data-cifra="alertas" />
    <x-indicador titulo="Atenciones completadas" icono="medical_services" tono="azul" nota="Citas atendidas" data-cifra="procedimientos" />
  </div>

  <div class="panels-grid">
    @foreach ([
      ['consultas', 'Reporte de Consultas', 'Citas por día de la semana, urgencias aparte.', 'repConsultas', 'consultas', 'Incluye mascota, propietario y tarifa', 7],
      ['financiero', 'Reporte Financiero', 'Ingresos y gastos de los últimos cinco meses.', 'repFinanzas', 'ingresos', 'Ingresos del período elegido', 5],
      ['usuarios', 'Reporte de Usuarios', 'Cuentas por rol; las inactivas, aparte.', 'repUsuarios', 'usuarios', 'Incluye mascotas registradas', 5],
      ['inventario', 'Reporte de Inventario', 'Productos más cerca de agotarse.', 'repInventario', null, 'La línea vertical marca el stock mínimo', 7],
      ['medicos', 'Reporte de Médicos', 'Consultas completadas por profesional.', 'repMedicos', 'medicos', 'También detalla programadas y canceladas', 6],
      ['procedimientos', 'Reporte de Procedimientos', 'Atenciones completadas por tipo.', 'repProcedimientos', 'procedimientos', 'El Excel lista cirugías, urgencias y estética', 6],
    ] as [$clave, $titulo, $texto, $zona, $cifra, $pie, $ancho])
      <div class="panel-card ancho-{{ $ancho }} reporte">
        <div class="panel-header">
          <div><h3 class="panel-title">{{ $titulo }}</h3><p class="panel-texto">{{ $texto }}</p></div>
          @if ($cifra)<strong class="reporte-cifra" data-cifra="{{ $cifra }}">—</strong>@endif
        </div>
        <div class="grafica" id="{{ $zona }}"></div>
        <div class="panel-pie"><span>{{ $pie }}</span><a class="btn-outline btn-small" data-reporte="{{ $clave }}" href="#"><x-icono n="download" /> Descargar Excel</a></div>
      </div>
    @endforeach
  </div>
  <div class="fila">
    <span class="stat-icon tono-ambar"><x-icono n="pets" /></span>
    <div class="fila-cuerpo"><div class="fila-titulo">Reporte de Mascotas</div><p class="fila-texto">Todas las mascotas y quién las registró.</p></div>
    <a class="btn-outline btn-small" data-reporte="mascotas" href="#"><x-icono n="download" /> Descargar Excel</a>
  </div>
</section>
