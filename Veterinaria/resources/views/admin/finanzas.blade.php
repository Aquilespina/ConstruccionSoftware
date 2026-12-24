        <!-- Finanzas Module -->
        <section id="mod-finanzas" class="module">
  <x-encabezado titulo="Finanzas" texto="Pagos de honorarios, otros ingresos y gastos del mes.">
    <input type="month" id="finanzasMes" class="form-control" value="{{ now()->format('Y-m') }}" aria-label="Mes" required>
    <button type="button" class="btn-primary" data-mostrar="finanzasForm"><x-icono n="add_circle" /> Nueva Transacción</button>
  </x-encabezado>

          <form id="finanzasForm" class="form-section" hidden>
            <h3 class="form-section-title">Nueva Transacción</h3>
            <p class="ayuda">Los pagos de honorarios se suman solos; aquí se registran los gastos y otros ingresos.</p>
            <div class="form-row">
              <div class="form-group"><label for="finTipo">Tipo *</label>
                <select id="finTipo" name="tipo" class="form-control" required><option value="gasto">Gasto</option><option value="ingreso">Ingreso</option></select></div>
              <div class="form-group"><label for="finFecha">Fecha *</label>
                <input type="date" id="finFecha" name="fecha" class="form-control" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required></div>
              <div class="form-group"><label for="finMonto">Monto *</label>
                <input type="number" id="finMonto" name="monto" class="form-control" min="0.01" step="0.01" required></div>
            </div>
            <div class="form-row">
              <div class="form-group"><label for="finConcepto">Concepto *</label>
                <input type="text" id="finConcepto" name="concepto" class="form-control" maxlength="150" required></div>
              <div class="form-group"><label for="finCategoria">Categoría *</label>
                <input type="text" id="finCategoria" name="categoria" class="form-control" maxlength="60" list="finCategorias" required>
                <datalist id="finCategorias"><option>Medicamentos</option><option>Nómina</option><option>Renta</option><option>Servicios</option><option>Equipo</option><option>Ventas</option><option>Otros</option></datalist></div>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn-primary">Guardar</button>
              <button type="button" class="btn-secondary" data-ocultar="finanzasForm">Cancelar</button>
            </div>
          </form>
          <div class="stats-grid">
    <x-indicador titulo="Ingresos del mes" icono="trending_up" data-total="ingresos" />
    <x-indicador titulo="Gastos del mes" icono="trending_down" tono="rojo" data-total="gastos" />
    <x-indicador titulo="Balance neto" icono="account_balance_wallet" tono="azul" data-total="balance" />
  </div>
          <div class="table-container">
            <table class="data-table">
              <thead><tr><th>Fecha</th><th>Concepto</th><th>Categoría</th><th class="num">Monto</th><th>Tipo</th><th>Registrado por</th><th>Acciones</th></tr></thead>
              <tbody id="finanzasTabla"></tbody>
            </table>
          </div>
        </section>
