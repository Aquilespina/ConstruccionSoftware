        <!-- Inventario Module -->
        <section id="mod-inventario" class="module">
  <x-encabezado titulo="Gestión de Inventario" texto="Existencias, stock mínimo y precios.">
    <button type="button" class="btn-primary" id="nuevoProducto"><x-icono n="add_circle" /> Nuevo Producto</button>
    <a class="btn-outline" data-reporte="inventario" href="#"><x-icono n="download" /> Exportar</a>
  </x-encabezado>

  <div class="stats-grid">
    <x-indicador titulo="Productos activos" icono="inventory_2" id="inventarioActivos" />
    <x-indicador titulo="Con stock bajo" icono="warning" tono="ambar" id="inventarioBajo" />
    <x-indicador titulo="Valor en stock" icono="payments" tono="azul" id="inventarioValor" />
  </div>

          <form id="productoForm" class="form-section" hidden>
            <h3 class="form-section-title" id="productoTitulo">Nuevo Producto</h3>
            <div class="form-row">
              <div class="form-group"><label for="prodNombre">Producto *</label>
                <input type="text" id="prodNombre" name="nombre" class="form-control" maxlength="120" required></div>
              <div class="form-group"><label for="prodCategoria">Categoría *</label>
                <input type="text" id="prodCategoria" name="categoria" class="form-control" maxlength="60" list="prodCategorias" required>
                <datalist id="prodCategorias"><option>Medicamentos</option><option>Vacunas</option><option>Alimentos</option><option>Accesorios</option><option>Material médico</option></datalist></div>
            </div>
            <div class="form-row">
              <div class="form-group" id="prodStockGrupo"><label for="prodStock">Stock inicial *</label>
                <input type="number" id="prodStock" name="stock" class="form-control" min="0" step="1" value="0" required></div>
              <div class="form-group"><label for="prodMinimo">Stock mínimo *</label>
                <input type="number" id="prodMinimo" name="stock_minimo" class="form-control" min="0" step="1" value="0" required></div>
              <div class="form-group"><label for="prodPrecio">Precio unitario *</label>
                <input type="number" id="prodPrecio" name="precio" class="form-control" min="0" step="0.01" required></div>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn-primary">Guardar</button>
              <button type="button" class="btn-secondary" data-ocultar="productoForm">Cancelar</button>
            </div>
          </form>
          <form id="stockForm" class="form-section" hidden>
            <h3 class="form-section-title" id="stockTitulo">Ajustar stock</h3>
            <div class="form-row">
              <div class="form-group"><label for="stockTipo">Movimiento *</label>
                <select id="stockTipo" name="tipo" class="form-control"><option value="1">Entrada</option><option value="-1">Salida</option></select></div>
              <div class="form-group"><label for="stockCantidad">Cantidad *</label>
                <input type="number" id="stockCantidad" name="cantidad" class="form-control" min="1" step="1" required></div>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn-primary">Guardar</button>
              <button type="button" class="btn-secondary" data-ocultar="stockForm">Cancelar</button>
            </div>
          </form>
          <div class="table-container">
            <table class="data-table">
              <thead><tr><th>Producto</th><th>Categoría</th><th>Stock</th><th>Stock mínimo</th><th>Precio unitario</th><th>Estado</th><th>Acciones</th></tr></thead>
              <tbody id="inventarioTabla"></tbody>
            </table>
          </div>
        </section>
