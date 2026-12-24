        <!-- Reportes Module -->
        <section id="mod-reportes" class="module">
          <div class="module-header">
            <h2 class="module-title">Reportes del Sistema</h2>
            <div class="module-actions">
              <label for="repDesde">Desde</label>
              <input type="date" id="repDesde" class="form-control" value="{{ now()->startOfMonth()->toDateString() }}" required>
              <label for="repHasta">Hasta</label>
              <input type="date" id="repHasta" class="form-control" value="{{ now()->endOfMonth()->toDateString() }}" required>
            </div>
          </div>
          <div class="mensajes"></div>
          <div class="reports-grid">
            @foreach ([
              ['consultas', 'Reporte de Consultas', 'Todas las citas del período, con mascota, propietario, profesional y tarifa.'],
              ['financiero', 'Reporte Financiero', 'Ingresos, gastos y balance del período.'],
              ['medicos', 'Reporte de Médicos', 'Citas completadas, programadas y canceladas por profesional en el período.'],
              ['procedimientos', 'Reporte de Procedimientos', 'Cirugías, urgencias y servicios de estética completados en el período.'],
              ['inventario', 'Reporte de Inventario', 'Existencias actuales, valor y productos con stock bajo.'],
              ['usuarios', 'Reporte de Usuarios', 'Cuentas, roles, estado y mascotas que registró cada persona.'],
              ['mascotas', 'Reporte de Mascotas', 'Todas las mascotas y quién las registró.'],
            ] as [$clave, $titulo, $texto])
              <div class="report-card">
                <h3>{{ $titulo }}</h3>
                <p>{{ $texto }}</p>
                <a class="btn-outline" data-reporte="{{ $clave }}" href="#">Descargar Excel</a>
              </div>
            @endforeach
          </div>
        </section>
